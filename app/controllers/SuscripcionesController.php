<?php
require_once '../app/models/Suscripcion.php';
require_once '../app/models/Socio.php';
require_once '../app/models/Plan.php';
require_once '../app/models/Configuracion.php';
require_once '../app/models/PagoSuscripcion.php';
require_once '../app/models/Caja.php';
require_once '../app/models/Cliente.php';
require_once '../app/models/Disciplina.php';
require_once '../app/lib/Auditoria.php';

class SuscripcionesController {

    private function verificarAuth() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /auth/index');
            exit;
        }
        if ($_SESSION['user_rol'] == 'entrenador') {
            header('Location: /home/index');
            exit;
        }
    }

    public function index() {
        $this->verificarAuth();
        
        // Cargar configuración para la moneda en el listado
        $configModel = new Configuracion();
        $config = $configModel->obtenerDatos();

        $suscripcionModel = new Suscripcion();
        $stmt = $suscripcionModel->obtenerTodas();
        $suscripciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $sociosSuscripciones = [];
        foreach ($suscripciones as $sub) {
            $socioId = (int)$sub['socio_id'];
            if (!isset($sociosSuscripciones[$socioId])) {
                $sociosSuscripciones[$socioId] = [
                    'socio_id' => $socioId,
                    'nombre_socio' => $sub['nombre_socio'],
                    'dni_socio' => $sub['dni_socio'],
                    'total_membresias' => 0,
                    'total_pagado' => 0.0,
                    'actual' => null,
                    'pendiente' => null,
                    'actuales' => [],
                    'pendientes' => [],
                    'ultima' => $sub,
                ];
            }
            $sociosSuscripciones[$socioId]['total_membresias']++;
            $sociosSuscripciones[$socioId]['total_pagado'] += (float)($sub['monto_pagado'] ?? 0);
            if ($sub['estado'] === 'pendiente' && $sociosSuscripciones[$socioId]['pendiente'] === null) {
                $sociosSuscripciones[$socioId]['pendiente'] = $sub;
            }
            if ($sub['estado'] === 'pendiente') $sociosSuscripciones[$socioId]['pendientes'][] = $sub;
            if (in_array($sub['estado'], ['activa', 'congelada'], true) && $sociosSuscripciones[$socioId]['actual'] === null) {
                $sociosSuscripciones[$socioId]['actual'] = $sub;
            }
            if (in_array($sub['estado'], ['activa', 'congelada'], true)) $sociosSuscripciones[$socioId]['actuales'][] = $sub;
        }
        $sociosSuscripciones = array_values($sociosSuscripciones);
        require_once '../app/views/suscripciones/index.php';
    }

    public function crear() {
        $this->verificarAuth();
        
        $socioModel = new Socio();
        $planModel = new Plan();
        // NUEVO: Cargar configuración para saber la moneda en el formulario
        $configModel = new Configuracion();
        $config = $configModel->obtenerDatos(); // Esto nos da $config['moneda']
        
        $stmtSocios = $socioModel->obtenerTodos();
        $socios = $stmtSocios->fetchAll(PDO::FETCH_ASSOC);
        
        $stmtPlanes = $planModel->obtenerTodos();
        $planes = $stmtPlanes->fetchAll(PDO::FETCH_ASSOC);
        $cajaAbierta = (new Caja())->obtenerCajaAbierta($_SESSION['user_id']);
        $grupos = (new Disciplina())->obtenerGruposActivos();

        require_once '../app/views/suscripciones/crear.php';
    }

    public function guardar() {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            
            $socio_id = (int) ($_POST['socio_id'] ?? 0);
            $plan_id = (int) ($_POST['plan_id'] ?? 0);
            $metodo = $_POST['metodo_pago'] ?? 'efectivo';
            $comprobante = $_POST['tipo_comprobante'] ?? 'boleta';
            $referencia = trim($_POST['referencia'] ?? '');

            if (!in_array($metodo, ['efectivo', 'tarjeta', 'billetera'], true)
                || !in_array($comprobante, ['nota', 'boleta', 'factura'], true)) {
                header('Location: /suscripciones/crear?error=datos_invalidos');
                exit;
            }

            $caja = (new Caja())->obtenerCajaAbierta($_SESSION['user_id']);
            $socio = (new Socio())->obtenerPorId($socio_id);
            if (!$caja || !$socio) {
                header('Location: /suscripciones/crear?error=' . (!$caja ? 'caja_cerrada' : 'socio_invalido'));
                exit;
            }

            $planModel = new Plan();
            $plan = $planModel->obtenerPorId($plan_id);
            if (!$plan || $plan['estado'] !== 'activo') {
                header('Location: /suscripciones/crear?error=plan_invalido');
                exit;
            }
            if ((new Suscripcion())->tienePendiente($socio_id, (int)$plan['disciplina_id'])) {
                header('Location: /suscripciones/crear?socio_id=' . $socio_id . '&error=renovacion_pendiente');
                exit;
            }
            $resumenAnterior = (new Suscripcion())->obtenerResumenSocio($socio_id, (int)$plan['disciplina_id']);
            $esRenovacion = !empty($resumenAnterior['actual']);
            $efectivoIngresado = trim((string)($_POST['efectivo_recibido'] ?? ''));
            if ($metodo === 'efectivo' && $efectivoIngresado !== '' && (float)$efectivoIngresado < (float) $plan['precio']) {
                header('Location: /suscripciones/crear?error=efectivo_insuficiente');
                exit;
            }
            $grupoId = (int)($_POST['grupo_id'] ?? 0);
            if ($plan['disciplina_tipo'] === 'grupal') {
                $grupo = (new Disciplina())->obtenerGrupoPorId($grupoId);
                if (!$grupo || (int)$grupo['disciplina_id'] !== (int)$plan['disciplina_id']) {
                    header('Location: /suscripciones/crear?socio_id='.$socio_id.'&error=grupo_requerido'); exit;
                }
            } else { $grupoId = 0; }
            $clienteModel = new Cliente();
            $clienteId = null;
            if ($comprobante === 'boleta') {
                $clienteId = $clienteModel->sincronizarSocio($socio_id);
            } elseif ($comprobante === 'factura') {
                $clienteId = (int) ($_POST['cliente_id'] ?? 0);
                $cliente = $clienteModel->obtenerPorId($clienteId);
                if (!$cliente || $cliente['tipo_documento'] !== 'ruc') {
                    header('Location: /suscripciones/crear?error=ruc_requerido');
                    exit;
                }
            }

            $datos = [
                'socio_id' => $socio_id,
                'plan_id' => $plan_id,
                'duracion_cantidad' => (int) $plan['duracion_cantidad'],
                'duracion_unidad' => $plan['duracion_unidad'],
                'disciplina_id' => (int)$plan['disciplina_id'],
                'clases_incluidas' => (int) $plan['controla_clases'] === 1 ? (int) $plan['clases_incluidas'] : null,
                'caja_id' => $caja['id'],
                'cliente_id' => $clienteId,
                'monto' => (float) $plan['precio'],
                'metodo_pago' => $metodo,
                'tipo_comprobante' => $comprobante,
                'referencia' => $referencia,
                'grupo_id' => $grupoId,
            ];

            $suscripcionId = (new PagoSuscripcion())->registrar($datos);
            if ($suscripcionId) {
                Auditoria::registrar($esRenovacion ? 'renovacion_registrada' : 'suscripcion_registrada', 'suscripciones', 'suscripcion', $suscripcionId,
                    ($esRenovacion ? 'Renovación' : 'Suscripción') . ' cobrada para ' . $socio['nombre'] . ' con el plan ' . $plan['nombre'] . '.', [
                        'socio_id' => $socio_id, 'plan_id' => $plan_id, 'disciplina_id' => (int)$plan['disciplina_id'],
                        'monto' => (float)$plan['precio'], 'metodo_pago' => $metodo,
                        'tipo_comprobante' => $comprobante, 'caja_id' => (int)$caja['id'], 'grupo_id' => $grupoId ?: null,
                    ]);
                header('Location: /suscripciones/index?success=cobro_registrado');
            } else {
                header('Location: /suscripciones/crear?error=no_registrado');
            }
            exit;
        }
    }

    public function cancelar($id) {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido'); }
        $suscripcionModel = new Suscripcion();
        if ($suscripcionModel->cancelar($id)) {
            Auditoria::registrar('suscripcion_cancelada', 'suscripciones', 'suscripcion', (int)$id,
                'Suscripción cancelada manualmente.');
        }
        header('Location: /suscripciones/index');
    }

    public function estadoSocio($id, $disciplinaId = 0) {
        $this->verificarAuth();
        header('Content-Type: application/json; charset=utf-8');
        $socioId = (int) $id;
        if ($socioId < 1 || !(new Socio())->obtenerPorId($socioId)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Socio no encontrado.']);
            exit;
        }
        echo json_encode(['success' => true, 'data' => (new Suscripcion())->obtenerResumenSocio($socioId, (int)$disciplinaId)]);
        exit;
    }

    public function congelar($id) {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /suscripciones/index');
            exit;
        }
        $dias = (int) ($_POST['dias'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        $resultado = (new Suscripcion())->congelar((int)$id, $dias, $motivo, (int)$_SESSION['user_id']);
        if (!empty($resultado['ok'])) {
            Auditoria::registrar('suscripcion_congelada', 'suscripciones', 'suscripcion', (int)$id,
                'Membresía congelada por ' . $dias . ' días. Motivo: ' . ($motivo ?: 'No indicado') . '.', [
                    'dias' => $dias, 'motivo' => $motivo, 'retorno_programado' => $resultado['retorno'] ?? null,
                ]);
            header('Location: /suscripciones/index?success=congelada&retorno=' . urlencode($resultado['retorno']));
        } else {
            header('Location: /suscripciones/index?error=' . urlencode($resultado['error'] ?? 'no_registrada'));
        }
        exit;
    }

    public function reactivar($id) {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /suscripciones/index');
            exit;
        }
        $resultado = (new Suscripcion())->reactivar((int)$id);
        if (!empty($resultado['ok'])) {
            Auditoria::registrar('suscripcion_reactivada', 'suscripciones', 'suscripcion', (int)$id,
                'Membresía reactivada antes o al finalizar su congelamiento.', $resultado);
            header('Location: /suscripciones/index?success=reactivada');
        } else {
            header('Location: /suscripciones/index?error=' . urlencode($resultado['error'] ?? 'no_reactivada'));
        }
        exit;
    }

    public function exportarExcel() {
        $this->verificarAuth();

        $configModel = new Configuracion();
        $config = $configModel->obtenerDatos();
        $moneda = $config['moneda'];

        $suscripcionModel = new Suscripcion();
        $stmt = $suscripcionModel->obtenerTodas();
        $suscripciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filename = "Reporte_Suscripciones_" . date('Y-m-d') . ".xls";
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=$filename");
        header("Pragma: no-cache");
        header("Expires: 0");

        echo "<meta http-equiv='Content-Type' content='text/html; charset=utf-8' />";
        echo "<table border='1'>";
        echo "<tr style='background-color: #2E7D32; color: white;'><th>ID</th><th>SOCIO</th><th>PLAN</th><th>PRECIO ($moneda)</th><th>INICIO</th><th>FIN</th><th>ESTADO</th></tr>";

        foreach ($suscripciones as $row) {
            $bg = ($row['estado'] == 'activa') ? '#ffffff' : '#ffcdd2';
            echo "<tr style='background-color: $bg;'>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['nombre_socio'] . "</td>";
            echo "<td>" . $row['nombre_plan'] . "</td>";
            echo "<td>" . $moneda . " " . number_format($row['precio'], 2) . "</td>";
            echo "<td>" . ($row['fecha_inicio'] ? date('d/m/Y', strtotime($row['fecha_inicio'])) : 'Primera asistencia') . "</td>";
            echo "<td>" . ($row['fecha_fin'] ? date('d/m/Y', strtotime($row['fecha_fin'])) : 'Por calcular') . "</td>";
            echo "<td>" . strtoupper($row['estado']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        exit;
    }
}
