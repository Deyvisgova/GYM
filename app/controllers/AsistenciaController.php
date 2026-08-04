<?php
require_once '../app/models/Asistencia.php';
require_once '../app/models/Socio.php';
require_once '../app/models/Suscripcion.php';
require_once '../app/models/Configuracion.php';
define('FPDF_FONTPATH', '../app/lib/fpdf/font/');
require_once '../app/lib/fpdf/fpdf.php';

class AsistenciaController {

    private function sociosParaBusqueda(): array {
        $conn = (new Database())->getConnection();
        return $conn->query("SELECT id,nombre,dni FROM socios WHERE estado='activo' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    }

    private function verificarAuth() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /auth/index');
            exit;
        }
    }

    public function index() {
        $this->verificarAuth();
        // Cargar historial del día para la tabla inferior
        $asistenciaModel = new Asistencia();
        $historial = $asistenciaModel->obtenerDeHoy();
        $sociosBusqueda = $this->sociosParaBusqueda();
        require_once '../app/views/asistencia/index.php';
    }

    // PASO 1: VALIDAR Y MOSTRAR PERFIL (SIN GUARDAR)
    public function validar() {
        $this->verificarAuth();

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $socioId = (int)($_POST['socio_id'] ?? 0);
            
            $perfil_validacion = null; // Datos para la vista
            $error_busqueda = "";

            $db = new Database();
            $conn = $db->getConnection();

            // 1. Buscar socio (ID, Nombre, Estado, Foto)
            $querySocio = "SELECT id, nombre, estado, foto FROM socios WHERE id = :id LIMIT 1";
            $stmt = $conn->prepare($querySocio);
            $stmt->bindParam(':id', $socioId, PDO::PARAM_INT);
            $stmt->execute();
            $socio = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$socio) {
                $error_busqueda = "Seleccione un socio de la lista.";
            } else {
                $modoEscaneo = ($_POST['modo'] ?? 'manual') === 'qr';
                if ($modoEscaneo) {
                    $asistenciaModel = new Asistencia();
                    $registrada = $socio['estado'] === 'activo' && $asistenciaModel->registrar($socio['id'], 'qr');
                    $resultado = $asistenciaModel->obtenerUltimoResultado();
                    $tipo = 'success'; $titulo = 'INGRESO REGISTRADO'; $mensaje = 'Bienvenido al gimnasio.';
                    if ($socio['estado'] !== 'activo') {
                        $tipo='danger'; $titulo='ACCESO DENEGADO'; $mensaje='El socio se encuentra inactivo.';
                    } elseif (!$registrada) {
                        $tipo='danger'; $titulo='ACCESO DENEGADO'; $mensaje=$resultado['mensaje'] ?? 'No tiene una membresía disponible.';
                    } elseif (!empty($resultado['duplicada'])) {
                        $tipo='warning'; $titulo='ASISTENCIA YA REGISTRADA'; $mensaje='Este socio ya registró su ingreso hoy.';
                    } elseif (!empty($resultado['reactivada_anticipadamente'])) {
                        $tipo='info'; $titulo='MEMBRESÍA REACTIVADA'; $mensaje='Ingreso registrado y vencimiento ajustado al '.date('d/m/Y',strtotime($resultado['fecha_fin'])).'.';
                    } elseif (!empty($resultado['activada'])) {
                        $titulo='MEMBRESÍA ACTIVADA'; $mensaje='Primer ingreso registrado. Vigencia hasta '.date('d/m/Y',strtotime($resultado['fecha_fin'])).'.';
                    } elseif ($resultado['clases_incluidas'] !== null) {
                        $mensaje='Clase '.(int)$resultado['clases_usadas'].' de '.(int)$resultado['clases_incluidas'].' registrada.';
                    }
                    $perfil_automatico=['nombre'=>$socio['nombre'],'foto'=>$socio['foto'],'tipo'=>$tipo,'titulo'=>$titulo,'mensaje'=>$mensaje];
                    $historial=$asistenciaModel->obtenerDeHoy();
                    $sociosBusqueda=$this->sociosParaBusqueda();
                    require_once '../app/views/asistencia/index.php';
                    return;
                }
                // 2. Verificar suscripción activa
                $hoy = date('Y-m-d');
                $asistenciaModel = new Asistencia();
                $sub = $asistenciaModel->obtenerAcceso($socio['id']);
                $tiene_acceso = false;
                $dias_restantes = 0;
                $vencimiento = "";
                $pendiente_activacion = false;
                $clases_restantes = null;
                $congelada = false;
                $fecha_retorno = '';

                if ($sub) {
                    $congelada = !empty($sub['bloqueada']);
                    $tiene_acceso = true;
                    $fecha_retorno = $congelada ? date('d/m/Y', strtotime($sub['fecha_retorno'])) : '';
                    $pendiente_activacion = $sub['estado'] === 'pendiente';
                    if (!$pendiente_activacion) {
                        $dias_restantes = max(0, (int) floor((strtotime($sub['fecha_fin']) - strtotime($hoy)) / 86400));
                        $vencimiento = date('d/m/Y', strtotime($sub['fecha_fin']));
                    }
                    if ($sub['clases_incluidas'] !== null) {
                        $clases_restantes = max(0, (int) $sub['clases_incluidas'] - (int) $sub['clases_usadas']);
                    }
                }

                // Preparamos los datos para que la Vista los muestre (NO GUARDAMOS AÚN)
                $perfil_validacion = [
                    'id' => $socio['id'],
                    'nombre' => $socio['nombre'],
                    'foto' => $socio['foto'],
                    'estado_socio' => $socio['estado'],
                    'tiene_acceso' => $tiene_acceso, // Booleano (True/False)
                    'dias_restantes' => $dias_restantes,
                    'fecha_vence' => $vencimiento,
                    'pendiente_activacion' => $pendiente_activacion,
                    'clases_restantes' => $clases_restantes,
                    'nombre_plan' => $sub['nombre_plan'] ?? ''
                    ,'congelada' => $congelada
                    ,'fecha_retorno' => $fecha_retorno
                ];
            }

            // Mantenemos el historial visible
            $asistenciaModel = new Asistencia();
            $historial = $asistenciaModel->obtenerDeHoy();
            $sociosBusqueda = $this->sociosParaBusqueda();
            
            require_once '../app/views/asistencia/index.php';
        }
    }

    // PASO 2: REGISTRAR EL INGRESO (ACCIÓN DEL OPERADOR)
    public function registrar() {
        $this->verificarAuth();

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $socio_id = $_POST['socio_id'];
            
            // AHORA SÍ: Guardar en la base de datos
            $asistenciaModel = new Asistencia();
            if($asistenciaModel->registrar($socio_id, 'manual')) {
                $mensaje_exito = "✅ Ingreso registrado correctamente.";
            } else {
                $error_busqueda = "Error al guardar la asistencia.";
            }

            $resultado = $asistenciaModel->obtenerUltimoResultado();
            if (!empty($resultado['ok'])) {
                if (!empty($resultado['duplicada'])) {
                    $mensaje_exito = "La asistencia de hoy ya estaba registrada.";
                } elseif (!empty($resultado['reactivada_anticipadamente'])) {
                    $mensaje_exito = "Membresía reactivada e ingreso registrado. Se compensaron " . (int)$resultado['dias_pausa_aplicados'] . " día(s) de pausa y ahora vence el " . date('d/m/Y', strtotime($resultado['fecha_fin'])) . ".";
                } elseif (!empty($resultado['activada'])) {
                    $mensaje_exito = "Ingreso registrado. La suscripción quedó activa hasta " . date('d/m/Y', strtotime($resultado['fecha_fin'])) . ".";
                } elseif ($resultado['clases_incluidas'] !== null) {
                    $mensaje_exito = "Ingreso registrado. Clase " . $resultado['clases_usadas'] . " de " . $resultado['clases_incluidas'] . ".";
                }
            } elseif (!empty($resultado['mensaje'])) {
                $error_busqueda = $resultado['mensaje'];
            }

            // Recargar historial actualizado
            $historial = $asistenciaModel->obtenerDeHoy();
            $sociosBusqueda = $this->sociosParaBusqueda();
            
            require_once '../app/views/asistencia/index.php';
        }
    }

    // Reporte de asistencias
    public function reporte() {
        $this->verificarAuth();

        $desde    = $_GET['desde']    ?? date('Y-m-01');
        $hasta    = $_GET['hasta']    ?? date('Y-m-d');
        $socio_id = $_GET['socio_id'] ?? null;

        $asistenciaModel = new Asistencia();
        $socioModel      = new Socio();
        $config          = Configuracion::getInfo();

        $registros = $asistenciaModel->obtenerReporte($desde, $hasta, $socio_id);
        $ranking   = $asistenciaModel->rankingSocios($desde, $hasta);
        $socios    = $socioModel->obtenerTodos()->fetchAll(PDO::FETCH_ASSOC);

        $totalVisitas  = count($registros);
        $diasPeriodo   = max(1, (strtotime($hasta) - strtotime($desde)) / 86400 + 1);
        $promDiario    = round($totalVisitas / $diasPeriodo, 1);
        $liderr        = !empty($ranking) ? $ranking[0]['nombre'] : 'N/A';

        require_once '../app/views/asistencia/reporte.php';
    }

    // Exportar PDF de asistencias
    public function exportarPDF() {
        $this->verificarAuth();

        $desde    = $_GET['desde']    ?? date('Y-m-01');
        $hasta    = $_GET['hasta']    ?? date('Y-m-d');
        $socio_id = $_GET['socio_id'] ?? null;

        $asistenciaModel = new Asistencia();
        $config          = Configuracion::getInfo();
        $registros       = $asistenciaModel->obtenerReporte($desde, $hasta, $socio_id);

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();

        // Header
        $pdf->SetFont('Arial', 'B', 16);
        $text = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $config['nombre_sistema'] ?? 'Gym System');
        $pdf->Cell(0, 10, $text, 0, 1, 'C');
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(0, 5, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Reporte de Asistencias: ' . date('d/m/Y', strtotime($desde)) . ' al ' . date('d/m/Y', strtotime($hasta))), 0, 1, 'C');
        $pdf->Ln(6);

        // Table header
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor(99, 102, 241);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(55, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Fecha y Hora'), 1, 0, 'C', true);
        $pdf->Cell(85, 8, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', 'Nombre del Socio'), 1, 0, 'L', true);
        $pdf->Cell(50, 8, 'DNI', 1, 1, 'C', true);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Arial', '', 9);

        foreach ($registros as $i => $r) {
            $pdf->SetFillColor($i % 2 === 0 ? 245 : 255, $i % 2 === 0 ? 247 : 255, $i % 2 === 0 ? 250 : 255);
            $pdf->Cell(55, 7, date('d/m/Y H:i', strtotime($r['fecha_hora'])), 1, 0, 'C', true);
            $pdf->Cell(85, 7, iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $r['nombre']), 1, 0, 'L', true);
            $pdf->Cell(50, 7, $r['dni'], 1, 1, 'C', true);
        }

        $pdf->Output('I', 'Reporte_Asistencias_' . $desde . '_' . $hasta . '.pdf');
    }
}
