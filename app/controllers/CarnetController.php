<?php
define('FPDF_FONTPATH', '../app/lib/fpdf/font/');
// CAMBIO 1: Cargamos la nueva librería de QR
require_once '../app/lib/fpdf/qrcode.php'; 
require_once '../app/config/Database.php';
require_once '../app/models/Configuracion.php';
require_once '../app/models/Socio.php';

class CarnetController {
    
    private function verificarAuth() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /auth/index');
            exit;
        }
    }

    private function texto($str) {
        return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $str);
    }

    private function obtenerMembresiaCarnet($socioId) {
        $db = (new Database())->getConnection();
        $stmt = $db->prepare("SELECT s.estado, s.fecha_inicio, s.fecha_fin,
                p.nombre plan_nombre, d.nombre disciplina_nombre
            FROM suscripciones s
            INNER JOIN planes p ON p.id = s.plan_id
            LEFT JOIN disciplinas d ON d.id = p.disciplina_id
            WHERE s.socio_id = :id
              AND s.estado IN ('activa', 'congelada', 'pendiente')
            ORDER BY FIELD(s.estado, 'activa', 'congelada', 'pendiente'), s.id DESC
            LIMIT 1");
        $stmt->execute(['id' => (int)$socioId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function lineasPdf($pdf, $texto, $ancho) {
        $palabras = preg_split('/\s+/', trim($texto));
        $lineas = [];
        $linea = '';
        foreach ($palabras as $palabra) {
            $prueba = $linea === '' ? $palabra : $linea . ' ' . $palabra;
            if ($linea === '' || $pdf->GetStringWidth($prueba) <= $ancho) {
                $linea = $prueba;
            } else {
                $lineas[] = $linea;
                $linea = $palabra;
            }
        }
        if ($linea !== '') $lineas[] = $linea;
        return $lineas;
    }

    public function generar($id) {
        $this->verificarAuth();
        $socio = (new Socio())->obtenerPorId((int)$id);
        if (!$socio) { die('Socio no encontrado'); }

        $config = (new Configuracion())->obtenerDatos();
        $membresia = $this->obtenerMembresiaCarnet((int)$id);
        $pdf = new PDF_QR('L', 'mm', [85, 55]);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        // Fondo compacto para impresión en tarjeta física de 85 x 55 mm.
        $pdf->SetFillColor(16, 29, 77);
        $pdf->Rect(0, 0, 85, 55, 'F');
        $pdf->SetFillColor(99, 102, 241);
        $pdf->Rect(0, 0, 85, 3, 'F');
        $pdf->Rect(0, 52, 85, 3, 'F');

        if (!empty($config['logo'])) {
            $rutaLogo = '../public/img/' . $config['logo'];
            if (file_exists($rutaLogo)) $pdf->Image($rutaLogo, 5, 5, 8, 8);
        }
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetXY(15, 5);
        $pdf->Cell(45, 4, $this->texto($config['nombre_sistema'] ?? 'Gimnasio'), 0, 1);
        $pdf->SetTextColor(190, 200, 230);
        $pdf->SetFont('Arial', '', 5.5);
        $pdf->SetXY(15, 9.3);
        $pdf->Cell(45, 3, 'CARNET DE SOCIO', 0, 1);

        $rutaFoto = !empty($socio['foto']) ? '../public/img/socios/' . $socio['foto'] : null;
        $pdf->SetDrawColor(255, 255, 255);
        $pdf->SetLineWidth(0.5);
        if ($rutaFoto && file_exists($rutaFoto)) {
            $pdf->Image($rutaFoto, 5, 16, 20, 22);
            $pdf->Rect(5, 16, 20, 22);
        } else {
            $pdf->SetFillColor(35, 55, 115);
            $pdf->Rect(5, 16, 20, 22, 'DF');
            $pdf->SetXY(5, 25);
            $pdf->SetFont('Arial', '', 6);
            $pdf->SetTextColor(190, 200, 230);
            $pdf->Cell(20, 4, 'SIN FOTO', 0, 0, 'C');
        }

        // El nombre ya no se recorta: el tamaño baja hasta ocupar como máximo dos líneas.
        $nombre = $this->texto($socio['nombre']);
        $tamanoNombre = 9;
        do {
            $pdf->SetFont('Arial', 'B', $tamanoNombre);
            $lineasNombre = $this->lineasPdf($pdf, $nombre, 33);
            if (count($lineasNombre) <= 2) break;
            $tamanoNombre -= 0.5;
        } while ($tamanoNombre >= 5.5);

        $pdf->SetTextColor(150, 165, 215);
        $pdf->SetFont('Arial', 'B', 5.5);
        $pdf->SetXY(28, 15);
        $pdf->Cell(33, 3, 'NOMBRE COMPLETO', 0, 1);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', $tamanoNombre);
        $pdf->SetXY(28, 18.5);
        $pdf->MultiCell(33, 4, $nombre, 0, 'L');

        $pdf->SetTextColor(150, 165, 215);
        $pdf->SetFont('Arial', 'B', 5.5);
        $pdf->SetXY(28, 29);
        $pdf->Cell(33, 3, 'DOCUMENTO', 0, 1);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetXY(28, 32);
        $pdf->Cell(33, 4, 'DNI ' . $socio['dni'], 0, 1);

        $plan = $this->texto(($membresia['disciplina_nombre'] ?? 'Sin disciplina') . ' - ' . ($membresia['plan_nombre'] ?? 'Sin membresia'));
        $pdf->SetTextColor(150, 165, 215);
        $pdf->SetFont('Arial', 'B', 5.5);
        $pdf->SetXY(28, 38);
        $pdf->Cell(33, 3, 'DISCIPLINA / PLAN', 0, 1);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', '', 6.2);
        $pdf->SetXY(28, 41);
        $pdf->MultiCell(33, 3, $plan, 0, 'L');

        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect(64, 15, 17, 17, 'F');
        $pdf->ImageQR($socio['dni'], 64.7, 15.7, 15.6, 15.6);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 5.5);
        $pdf->SetXY(63, 34);
        $pdf->Cell(19, 3, 'ESCANEAR', 0, 1, 'C');
        $pdf->SetTextColor(150, 165, 215);
        $pdf->SetFont('Arial', '', 4.8);
        $pdf->SetXY(63, 37);
        $pdf->MultiCell(19, 2.5, 'Personal e intransferible', 0, 'C');

        $vigencia = !empty($membresia['fecha_fin'])
            ? 'Vigente hasta ' . date('d/m/Y', strtotime($membresia['fecha_fin']))
            : 'Inicia con la primera asistencia';
        $pdf->SetTextColor(190, 200, 230);
        $pdf->SetFont('Arial', 'I', 5.2);
        $pdf->SetXY(5, 47);
        $pdf->Cell(76, 3, $this->texto($vigencia) . '  |  ID ' . str_pad((string)$socio['id'], 5, '0', STR_PAD_LEFT), 0, 0, 'C');

        $pdf->Output('I', 'Carnet_QR_' . $socio['dni'] . '.pdf');
    }

    private function generarAnterior($id) {
        $this->verificarAuth();
        $socioModel = new Socio();
        $socio = $socioModel->obtenerPorId($id);
        if (!$socio) { die("Socio no encontrado"); }

        $configModel = new Configuracion();
        $config = $configModel->obtenerDatos();

        // CAMBIO 2: Usamos la clase PDF_QR
        // Tamaño Tarjeta: 85mm x 55mm
        $pdf = new PDF_QR('L', 'mm', [85, 55]);
        $pdf->SetMargins(2, 2, 2);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        // --- MARCO PRINCIPAL ---
        $pdf->SetLineWidth(0.3);
        $pdf->SetDrawColor(200, 200, 200); // Lighter, softer border
        $pdf->Rect(2, 2, 81, 51); // Inner bounds softly padded
        
        // --- FRANJA DECORATIVA SUPERIOR ---
        $pdf->SetFillColor(99, 102, 241); // Primary Theme Color
        $pdf->Rect(2, 2, 81, 4, 'F'); // Top colored strip

        // --- ENCABEZADO ---
        if (!empty($config['logo'])) {
            $ruta_logo = '../public/img/' . $config['logo'];
            if (file_exists($ruta_logo)) {
                $pdf->Image($ruta_logo, 4, 8, 12); 
            }
        }

        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetTextColor(40, 40, 40);
        $pdf->SetXY(16, 9);
        $pdf->Cell(66, 6, $this->texto($config['nombre_sistema']), 0, 1, 'C');
        
        $pdf->SetFont('Arial', '', 7);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->SetXY(16, 14);
        $pdf->Cell(66, 4, 'CARNET DIGITAL DE SOCIO', 0, 1, 'C');

        // --- LÍNEA DIVISORIA ENCABEZADO ---
        $pdf->SetDrawColor(230, 230, 230);
        $pdf->Line(4, 20, 81, 20);

        // --- SECCIÓN IZQUIERDA: FOTO ---
        $y_elementos = 23;
        $tamano_foto = 22; 

        $pdf->SetDrawColor(220, 220, 220); // Soft box around photo
        $pdf->SetLineWidth(0.2);

        if (!empty($socio['foto'])) {
            $ruta_foto = '../public/img/socios/' . $socio['foto'];
            if (file_exists($ruta_foto)) {
                $pdf->Image($ruta_foto, 5, $y_elementos, $tamano_foto, $tamano_foto);
                $pdf->Rect(5, $y_elementos, $tamano_foto, $tamano_foto);
            }
        } else {
            $pdf->SetFillColor(245, 245, 245);
            $pdf->Rect(5, $y_elementos, $tamano_foto, $tamano_foto, 'DF');
            $pdf->SetXY(5, $y_elementos + 9);
            $pdf->SetFont('Arial', '', 6);
            $pdf->SetTextColor(150, 150, 150);
            $pdf->Cell($tamano_foto, 4, 'SIN FOTO', 0, 0, 'C');
        }

        // --- SECCIÓN CENTRAL: DATOS ---
        $x_datos = 30;
        
        $pdf->SetXY($x_datos, $y_elementos + 2);
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->SetTextColor(120, 120, 120);
        $pdf->Cell(30, 4, 'SOCIO:', 0, 1);
        
        $pdf->SetXY($x_datos, $y_elementos + 6);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(50, 50, 50);
        $nombre_corto = substr($socio['nombre'], 0, 18);
        $pdf->Cell(30, 4, $this->texto($nombre_corto), 0, 1);

        $pdf->SetXY($x_datos, $y_elementos + 12);
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->SetTextColor(120, 120, 120);
        $pdf->Cell(30, 4, 'DNI / ID:', 0, 1);

        $pdf->SetXY($x_datos, $y_elementos + 16);
        $pdf->SetFont('Arial', '', 10);
        $pdf->SetTextColor(60, 60, 60);
        $pdf->Cell(30, 4, $socio['dni'], 0, 1);

        // --- SECCIÓN DERECHA: CÓDIGO QR ---
        $x_qr = 58;
        $t_qr = 22;
        $pdf->SetDrawColor(220, 220, 220); // Soft box for QR
        $pdf->Rect($x_qr, $y_elementos, $t_qr, $t_qr);
        $pdf->ImageQR($socio['dni'], $x_qr + 0.5, $y_elementos + 0.5, $t_qr - 1, $t_qr - 1);

        // LÍNEA DIVISORIA INFERIOR
        $pdf->SetDrawColor(230, 230, 230);
        $pdf->Line(4, 48, 81, 48);

        // Pie de página pequeño
        $pdf->SetXY(0, 49.5);
        $pdf->SetFont('Arial', 'I', 6);
        $pdf->SetTextColor(160, 160, 160);
        $pdf->Cell(85, 3, 'ID Interno de Sistema: ' . $socio['id'] . ' - Valide en Recepcion', 0, 0, 'C');

        $pdf->Output('I', 'Carnet_QR_'.$socio['dni'].'.pdf');
    }

    public function digital($id) {
        $this->verificarAuth();
        $socio = (new Socio())->obtenerPorId((int)$id);
        if (!$socio) { header('Location: /socios/index'); exit; }
        $config = (new Configuracion())->obtenerDatos();
        $db = (new Database())->getConnection();
        $stmt = $db->prepare("SELECT s.estado,s.fecha_inicio,s.fecha_fin,p.nombre plan_nombre,d.nombre disciplina_nombre,d.color disciplina_color
            FROM suscripciones s INNER JOIN planes p ON p.id=s.plan_id
            LEFT JOIN disciplinas d ON d.id=p.disciplina_id
            WHERE s.socio_id=:id AND s.estado IN ('activa','congelada','pendiente')
            ORDER BY FIELD(s.estado,'activa','congelada','pendiente'),s.id DESC LIMIT 1");
        $stmt->execute(['id'=>(int)$id]);
        $membresia = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        require_once '../app/views/carnet/digital.php';
    }

    public function qr($id) {
        $this->verificarAuth();
        $socio = (new Socio())->obtenerPorId((int)$id);
        if (!$socio) { http_response_code(404); exit; }
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: image/png');
        header('Cache-Control: private, max-age=86400');
        QRcode::png($socio['dni'], false, QR_ECLEVEL_M, 8, 1);
        exit;
    }
}
