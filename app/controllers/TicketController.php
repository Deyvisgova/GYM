<?php
define('FPDF_FONTPATH', '../app/lib/fpdf/font/');
require_once '../app/lib/fpdf/fpdf.php';
require_once '../app/lib/phpqrcode/qrlib.php';
require_once '../app/config/Database.php';
require_once '../app/models/Configuracion.php';

class TicketController {

    private function verificarAuth() {
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') === 'entrenador') {
            header('Location: /auth/index');
            exit;
        }
    }

    private function t($str) {
        return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $str ?? '');
    }

    private function tituloComprobante(array $venta): string {
        return ($venta['tipo_comprobante'] ?? 'nota') === 'factura'
            ? 'FACTURA ELECTRÓNICA'
            : ((($venta['tipo_comprobante'] ?? 'nota') === 'boleta') ? 'BOLETA DE VENTA ELECTRÓNICA' : 'NOTA DE VENTA');
    }

    private function numeroComprobante(array $venta): string {
        return !empty($venta['comprobante_serie'])
            ? $venta['comprobante_serie'] . '-' . str_pad((string)$venta['comprobante_correlativo'], 8, '0', STR_PAD_LEFT)
            : '#' . str_pad((string)$venta['id'], 6, '0', STR_PAD_LEFT);
    }

    private function importeEnLetras(float $total): string {
        $entero = (int)floor($total + 0.00001);
        $centimos = (int)round(($total - $entero) * 100);
        if ($centimos === 100) { $entero++; $centimos = 0; }
        if (class_exists('NumberFormatter')) {
            $fmt = new NumberFormatter('es_PE', NumberFormatter::SPELLOUT);
            $texto = mb_strtoupper((string)$fmt->format($entero), 'UTF-8');
        } else {
            $texto = (string)$entero;
        }
        return 'SON ' . $texto . ' Y ' . str_pad((string)$centimos, 2, '0', STR_PAD_LEFT) . '/100 SOLES';
    }

    private function crearQrTemporal(array $venta, array $empresa): ?string {
        if (empty($venta['comprobante_electronico_id']) || empty($empresa['ruc'])) return null;
        $tipoDoc = ($venta['tipo_comprobante'] ?? '') === 'factura' ? '01' : '03';
        $tipoCliente = strtolower((string)($venta['tipo_documento'] ?? '')) === 'ruc' ? '6' : (strtolower((string)($venta['tipo_documento'] ?? '')) === 'dni' ? '1' : '0');
        $texto = implode('|', [
            $empresa['ruc'], $tipoDoc, $venta['comprobante_serie'], $venta['comprobante_correlativo'],
            number_format((float)$venta['total_igv'], 2, '.', ''), number_format((float)$venta['total'], 2, '.', ''),
            date('Y-m-d', strtotime($venta['fecha'])), $tipoCliente, $venta['numero_documento'] ?? '', $venta['hash_cpe'] ?? '', ''
        ]);
        $archivo = tempnam(sys_get_temp_dir(), 'gym_cpe_');
        if ($archivo === false) return null;
        QRcode::png($texto, $archivo, QR_ECLEVEL_M, 4, 1);
        return $archivo;
    }

    private function separadorTermico(FPDF $pdf, float $espacio = 3.0): void {
        $y = $pdf->GetY() + ($espacio / 2);
        $pdf->SetDrawColor(0);
        $pdf->SetLineWidth(.2);
        for ($x = 4.0; $x < 76.0; $x += 2.4) $pdf->Line($x, $y, min($x + 1.5, 76.0), $y);
        $pdf->Ln($espacio);
    }

    private function obtenerVenta($id) {
        $db = new Database();
        $conn = $db->getConnection();

        // Cabecera de venta
        $qv = "SELECT v.*, 
                      u.nombre as cajero,
                      COALESCE(cl.nombre_razon_social, so.nombre, 'Público General') as cliente,
                      cl.tipo_documento, cl.numero_documento, cl.direccion AS cliente_direccion,
                      c.usuario_id AS cajero_id,
                      ce.id AS comprobante_electronico_id,ce.serie AS comprobante_serie,ce.correlativo AS comprobante_correlativo,
                      ce.estado AS comprobante_estado,ce.total_gravado,ce.total_exonerado,ce.total_inafecto,ce.total_igv,ce.hash_cpe
               FROM ventas v
               INNER JOIN cajas c ON v.caja_id = c.id
               INNER JOIN usuarios u ON c.usuario_id = u.id
               LEFT JOIN socios so ON v.socio_id = so.id
               LEFT JOIN clientes cl ON v.cliente_id = cl.id
               LEFT JOIN comprobantes_electronicos ce ON ce.origen_tipo='pos' AND ce.origen_id=v.id AND ce.tipo IN('boleta','factura')
               WHERE v.id = :id LIMIT 1";
        $st = $conn->prepare($qv);
        $st->bindParam(':id', $id);
        $st->execute();
        $venta = $st->fetch(PDO::FETCH_ASSOC);
        if ($venta && ($_SESSION['user_rol'] ?? '') !== 'admin' && (int)$venta['cajero_id'] !== (int)$_SESSION['user_id']) {
            http_response_code(403);
            exit('No autorizado');
        }

        // Líneas de detalle
        $qd = "SELECT dv.*, p.nombre as producto,p.codigo,p.afectacion_igv,p.unidad_medida_sunat
               FROM detalle_ventas dv
               INNER JOIN productos p ON dv.producto_id = p.id
               WHERE dv.venta_id = :id";
        $std = $conn->prepare($qd);
        $std->bindParam(':id', $id);
        $std->execute();
        $detalle = $std->fetchAll(PDO::FETCH_ASSOC);

        if($venta && $venta['comprobante_electronico_id']===null){$bruto=array_sum(array_map(static fn($d)=>(float)$d['subtotal'],$detalle));$factor=$bruto>0?(float)$venta['total']/$bruto:1;$gravadoFinal=$exonerado=$inafecto=0.0;foreach($detalle as $d){$monto=(float)$d['subtotal']*$factor;$afe=(string)($d['afectacion_igv']??'10');if(str_starts_with($afe,'1'))$gravadoFinal+=$monto;elseif(str_starts_with($afe,'2'))$exonerado+=$monto;else$inafecto+=$monto;}$venta['total_gravado']=round($gravadoFinal/1.18,2);$venta['total_igv']=round($gravadoFinal-$venta['total_gravado'],2);$venta['total_exonerado']=round($exonerado,2);$venta['total_inafecto']=round($inafecto,2);}

        return [$venta, $detalle];
    }

    // ── Vista HTML del ticket (para imprimir desde el navegador)
    public function ver($id) {
        $this->verificarAuth();
        $configModel = new Configuracion();
        $config = $configModel->obtenerDatos();

        [$venta, $detalle] = $this->obtenerVenta($id);
        if (!$venta) {
            header('Location: /pos/index');
            exit;
        }

        require_once '../app/views/pos/ticket.php';
    }

    // ── PDF tipo ticket térmico (80mm)
    public function generar($id) {
        $this->verificarAuth();
        $configModel = new Configuracion();
        $empresa = $configModel->obtenerDatos();
        $moneda = $empresa['moneda'];

        [$venta, $detalle] = $this->obtenerVenta($id);
        if (!$venta) { die("Venta no encontrada."); }

        // 80 mm de ancho y largo ajustado al contenido real, sin cola de papel en blanco.
        $lineasInformacion = !empty($venta['informacion_adicional'])
            ? max(1, (int)ceil(mb_strlen((string)$venta['informacion_adicional']) / 38))
            : 0;
        $alto = 140
            + (!empty($empresa['logo']) ? 20 : 0)
            + count($detalle) * 11
            + ($lineasInformacion > 0 ? 7 + $lineasInformacion * 3.5 : 0)
            + (!empty($venta['comprobante_electronico_id']) ? 34 : 0);
        $alto = max(158, min(500, $alto));
        $pdf = new FPDF('P', 'mm', [80, $alto]);
        $pdf->SetMargins(4, 4, 4);
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(true, 4);

        // Logo (pequeño, centrado)
        if (!empty($empresa['logo'])) {
            $logo = '../public/img/' . $empresa['logo'];
            if (file_exists($logo)) {
                $pdf->Image($logo, 28, 4, 24);
                $pdf->Ln(20);
            }
        }

        // Identidad legal del emisor
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(72, 5, $this->t($empresa['nombre_sistema']), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 7);
        if (!empty($empresa['razon_social']) && $empresa['razon_social'] !== $empresa['nombre_sistema']) {
            $pdf->Cell(72, 4, $this->t($empresa['razon_social']), 0, 1, 'C');
        }
        $pdf->Cell(72, 4, $this->t($empresa['direccion'] ?? ''), 0, 1, 'C');
        $pdf->Cell(72, 4, $this->t('RUC: ' . ($empresa['ruc'] ?? '')), 0, 1, 'C');
        $pdf->Cell(72, 4, $this->t('Tel: ' . ($empresa['telefono'] ?? '')), 0, 1, 'C');

        $this->separadorTermico($pdf, 4);

        // Datos de venta
        $numeroCpe=$this->numeroComprobante($venta);
        $titulo=$this->tituloComprobante($venta);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(72, 5, $this->t($titulo), 0, 1, 'C');
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(72, 6, $numeroCpe, 0, 1, 'C');
        $this->separadorTermico($pdf, 3);
        $pdf->SetFont('Arial', '', 7);
        $pdf->Cell(72, 4, 'Fecha: ' . date('d/m/Y H:i', strtotime($venta['fecha'])), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 7);
        $pdf->Cell(72, 3, 'Cajero: ' . $this->t($venta['cajero']), 0, 1);
        $pdf->Cell(72, 3, 'Cliente: ' . $this->t($venta['cliente']), 0, 1);
        if (!empty($venta['numero_documento'])) {
            $pdf->Cell(72, 3, strtoupper($venta['tipo_documento']) . ': ' . $venta['numero_documento'], 0, 1);
        }
        $this->separadorTermico($pdf, 4);

        // Productos en dos líneas, legibles en el ancho real de 80 mm.
        $pdf->SetFont('Arial', '', 7);
        foreach ($detalle as $d) {
            $pdf->SetFont('Arial', 'B', 7);
            $pdf->MultiCell(72, 4, $this->t($d['cantidad'].' x '.$d['producto']), 0, 'L');
            $pdf->SetFont('Arial', '', 7);
            $unidad = strtoupper((string)($d['unidad_medida_sunat'] ?: 'NIU'));
            $pdf->Cell(40, 4, 'U.M. '.$unidad.'   P.Unit '.$moneda.number_format($d['precio_unitario'], 2), 0, 0, 'L');
            $pdf->Cell(32, 4, $moneda.number_format($d['subtotal'], 2), 0, 1, 'R');
            $this->separadorTermico($pdf, 3);
        }

        // Resumen comercial y tributario completo. Se muestran también los importes en cero.
        $subtotalOriginal = round((float)$venta['total'] + (float)($venta['descuento'] ?? 0), 2);
        $pdf->SetFont('Arial', '', 7);
        $resumenTermico = [
            'Subtotal' => $subtotalOriginal,
            'Descuento total' => -(float)($venta['descuento'] ?? 0),
            'Operaciones gravadas' => (float)($venta['total_gravado'] ?? 0),
            'Operaciones exoneradas' => (float)($venta['total_exonerado'] ?? 0),
            'Operaciones inafectas' => (float)($venta['total_inafecto'] ?? 0),
            'IGV (18%)' => (float)($venta['total_igv'] ?? 0),
        ];
        foreach ($resumenTermico as $etiqueta => $monto) {
            $pdf->Cell(47, 4, $this->t($etiqueta . ':'), 0, 0, 'R');
            $pdf->Cell(25, 4, ($monto < 0 ? '-' : '') . $moneda . number_format(abs($monto), 2), 0, 1, 'R');
        }
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(47, 6, 'IMPORTE TOTAL:', 'T', 0, 'R');
        $pdf->Cell(25, 6, $moneda . number_format($venta['total'], 2), 'T', 1, 'R');
        $pdf->SetFont('Arial', 'B', 6.5);
        $pdf->MultiCell(72, 3.5, $this->t($this->importeEnLetras((float)$venta['total'])), 0, 'C');
        $pdf->SetFont('Arial', '', 7);
        $metodo = ucfirst($venta['metodo_pago'] ?? 'Efectivo');
        $pdf->Cell(72, 4, 'Pago: ' . $metodo, 0, 1, 'C');
        if (!empty($venta['referencia_pago'])) $pdf->Cell(72, 4, 'Operacion: ' . $this->t($venta['referencia_pago']), 0, 1, 'C');
        if (!empty($venta['informacion_adicional'])) {
            $this->separadorTermico($pdf, 3);
            $pdf->SetFont('Arial', 'B', 7);
            $pdf->Cell(72, 4, 'INFORMACION ADICIONAL', 0, 1, 'L');
            $pdf->SetFont('Arial', '', 7);
            $pdf->MultiCell(72, 3.5, $this->t($venta['informacion_adicional']), 0, 'L');
        }
        if (($venta['metodo_pago'] ?? '') === 'efectivo' && $venta['efectivo_recibido'] !== null) {
            $pdf->Cell(36, 4, 'Recibido: ' . $moneda . number_format($venta['efectivo_recibido'], 2), 0, 0);
            $pdf->Cell(36, 4, 'Vuelto: ' . $moneda . number_format($venta['vuelto'], 2), 0, 1, 'R');
        }
        $this->separadorTermico($pdf, 4);

        // QR de la representación impresa del comprobante electrónico.
        $qrArchivo = $this->crearQrTemporal($venta, $empresa);
        if ($qrArchivo !== null) {
            $pdf->Image($qrArchivo, 27, $pdf->GetY() + 1, 26, 26, 'PNG');
            $pdf->Ln(28);
            @unlink($qrArchivo);
            if (!empty($venta['hash_cpe'])) $pdf->Cell(72, 3, 'Hash: ' . $this->t($venta['hash_cpe']), 0, 1, 'C');
        }

        // Pie
        $pdf->SetFont('Arial', 'I', 6);
        $pdf->Cell(72, 4, $this->t('¡Gracias por tu preferencia!'), 0, 1, 'C');
        $pdf->Cell(72, 3, $this->t($empresa['nombre_sistema'] . ' - ' . date('Y')), 0, 1, 'C');

        $pdf->Output('I', 'Ticket_' . str_pad($id, 6, '0', STR_PAD_LEFT) . '.pdf');
    }

    // Representación impresa A4 para entregar o enviar al cliente.
    public function generarA4($id) {
        $this->verificarAuth();
        $empresa = (new Configuracion())->obtenerDatos();
        [$venta, $detalle] = $this->obtenerVenta($id);
        if (!$venta) { http_response_code(404); exit('Venta no encontrada.'); }

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->SetMargins(14, 12, 14);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->AddPage();
        $azul = [15, 64, 130];

        if (!empty($empresa['logo'])) {
            $logo = '../public/img/' . basename($empresa['logo']);
            if (file_exists($logo)) $pdf->Image($logo, 15, 13, 28, 20);
        }
        $pdf->SetXY(46, 14);
        $pdf->SetFont('Arial', 'B', 15);
        $pdf->Cell(92, 7, $this->t($empresa['nombre_sistema'] ?? ''), 0, 1);
        $pdf->SetX(46);$pdf->SetFont('Arial', '', 8);
        if (!empty($empresa['razon_social'])) {$pdf->Cell(92, 4, $this->t($empresa['razon_social']), 0, 1);$pdf->SetX(46);}
        $pdf->Cell(92, 4, $this->t('RUC: ' . ($empresa['ruc'] ?? '')), 0, 1);$pdf->SetX(46);
        $pdf->MultiCell(92, 4, $this->t($empresa['direccion'] ?? ''), 0, 'L');
        $pdf->SetX(46);$pdf->Cell(92, 4, $this->t('Tel: '.($empresa['telefono']??'').'  |  '.($empresa['email']??'')), 0, 1);

        $pdf->SetDrawColor(...$azul);$pdf->SetLineWidth(.5);
        $pdf->Rect(142, 13, 53, 31, 'D');
        $pdf->SetXY(144, 18);$pdf->SetTextColor(...$azul);$pdf->SetFont('Arial','B',10);
        $pdf->MultiCell(49,5,$this->t($this->tituloComprobante($venta)),0,'C');
        $pdf->SetXY(144, 32);$pdf->SetTextColor(0);$pdf->SetFont('Arial','B',12);
        $pdf->Cell(49,6,$this->numeroComprobante($venta),0,1,'C');
        $pdf->SetDrawColor(...$azul);$pdf->Line(14, 49, 196, 49);

        $pdf->SetY(54);$pdf->SetFillColor(241,245,249);$pdf->SetTextColor(...$azul);$pdf->SetFont('Arial','B',9);
        $pdf->Cell(182,7,'DATOS DEL CLIENTE',0,1,'L',true);
        $pdf->SetTextColor(0);$pdf->SetFont('Arial','',8);
        $pdf->Cell(25,5,'Cliente:',0,0);$pdf->SetFont('Arial','B',8);$pdf->Cell(100,5,$this->t($venta['cliente']),0,0);
        $pdf->SetFont('Arial','',8);$pdf->Cell(20,5,'Fecha:',0,0);$pdf->Cell(37,5,date('d/m/Y H:i',strtotime($venta['fecha'])),0,1,'R');
        $pdf->Cell(25,5,strtoupper((string)($venta['tipo_documento']??'Documento')).':',0,0);$pdf->Cell(100,5,$this->t($venta['numero_documento']??'Sin documento'),0,0);
        $pdf->Cell(20,5,'Moneda:',0,0);$pdf->Cell(37,5,'PEN - Soles',0,1,'R');
        $pdf->Cell(25,5,'Direccion:',0,0);$pdf->Cell(100,5,$this->t($venta['cliente_direccion']??''),0,0);
        $pdf->Cell(20,5,'Pago:',0,0);$pdf->Cell(37,5,$this->t(ucfirst($venta['metodo_pago'])),0,1,'R');
        if (!empty($venta['referencia_pago'])) {$pdf->Cell(145,5,'',0,0);$pdf->Cell(37,5,$this->t('Op. '.$venta['referencia_pago']),0,1,'R');}

        $pdf->Ln(3);$pdf->SetFillColor(...$azul);$pdf->SetTextColor(255);$pdf->SetFont('Arial','B',8);
        $anchos=[9,18,12,17,61,24,18,23];
        $titulos=['ITEM','COD','CANT','UNIDAD','DESCRIPCION','P.UNIT','DTO','IMPORTE'];
        foreach($titulos as $k=>$titulo)$pdf->Cell($anchos[$k],7,$this->t($titulo),1,0,'C',true);$pdf->Ln();
        $pdf->SetTextColor(0);$pdf->SetFont('Arial','',8);$pdf->SetDrawColor(210,215,222);
        $brutoDetalle=array_sum(array_map(static fn($fila)=>(float)$fila['subtotal'],$detalle));
        $descuentoTotal=(float)($venta['descuento']??0);$descuentoAsignado=0.0;$ultimoDetalle=count($detalle)-1;
        foreach($detalle as $i=>$d){
            $dto=$i===$ultimoDetalle?round($descuentoTotal-$descuentoAsignado,2):round($brutoDetalle>0?(float)$d['subtotal']/$brutoDetalle*$descuentoTotal:0,2);
            $descuentoAsignado=round($descuentoAsignado+$dto,2);$importe=round((float)$d['subtotal']-$dto,2);
            $pdf->Cell($anchos[0],8,(string)($i+1),1,0,'C');
            $codigo=trim((string)($d['codigo']??''))?:'P'.str_pad((string)$d['producto_id'],4,'0',STR_PAD_LEFT);
            $pdf->Cell($anchos[1],8,$this->t(mb_strimwidth($codigo,0,10,'..')),1,0,'C');
            $pdf->Cell($anchos[2],8,(string)$d['cantidad'],1,0,'C');
            $pdf->Cell($anchos[3],8,strtoupper((string)($d['unidad_medida_sunat']?:'NIU')),1,0,'C');
            $pdf->Cell($anchos[4],8,$this->t(mb_strimwidth($d['producto'],0,35,'...')),1,0,'L');
            $pdf->Cell($anchos[5],8,number_format($d['precio_unitario'],2),1,0,'R');
            $pdf->Cell($anchos[6],8,number_format($dto,2),1,0,'R');
            $pdf->Cell($anchos[7],8,number_format($importe,2),1,1,'R');
        }

        if (!empty($venta['informacion_adicional'])) {
            $pdf->Ln(4);$pdf->SetFillColor(241,245,249);$pdf->SetTextColor(...$azul);$pdf->SetFont('Arial','B',8);$pdf->Cell(182,6,'INFORMACION ADICIONAL',0,1,'L',true);
            $pdf->SetTextColor(0);$pdf->SetFont('Arial','',8);$pdf->MultiCell(182,5,$this->t($venta['informacion_adicional']),1,'L');
        }

        $yResumen=$pdf->GetY()+6;if($yResumen>225){$pdf->AddPage();$yResumen=20;}
        $pdf->SetY($yResumen);$pdf->SetTextColor(...$azul);$pdf->SetFont('Arial','B',8);$pdf->Cell(100,5,'IMPORTE EN LETRAS',0,1);
        $pdf->SetTextColor(0);$pdf->SetFont('Arial','B',8);$pdf->MultiCell(100,5,$this->t($this->importeEnLetras((float)$venta['total'])),1,'C');

        $x=122;$y=$yResumen;$pdf->SetXY($x,$y);$pdf->SetFont('Arial','',8);
        $resumen=[
            'Subtotal'=>(float)$venta['total']+(float)($venta['descuento']??0),
            'Descuento total'=>-(float)($venta['descuento']??0),
            'Operaciones gravadas'=>(float)$venta['total_gravado'], 'Operaciones exoneradas'=>(float)$venta['total_exonerado'],
            'Operaciones inafectas'=>(float)$venta['total_inafecto'], 'IGV 18%'=>(float)$venta['total_igv'],
        ];
        foreach($resumen as $label=>$monto){$pdf->SetX($x);$pdf->Cell(48,6,$this->t($label),0,0);$pdf->Cell(26,6,($monto<0?'-':'').'S/ '.number_format(abs($monto),2),0,1,'R');}
        $pdf->SetX($x);$pdf->SetFillColor(...$azul);$pdf->SetTextColor(255);$pdf->SetFont('Arial','B',10);
        $pdf->Cell(40,9,'IMPORTE TOTAL',0,0,'L',true);$pdf->Cell(34,9,'S/ '.number_format($venta['total'],2),0,1,'R',true);

        $qr=$this->crearQrTemporal($venta,$empresa);$pieY=$pdf->GetY()+6;
        if($pieY>260){$pdf->AddPage();$pieY=25;}
        if($qr!==null){$pdf->Image($qr,16,$pieY,30,30,'PNG');@unlink($qr);}
        $pdf->SetXY(14,$pieY+31);$pdf->SetTextColor(...$azul);$pdf->SetFont('Arial','B',7);$pdf->Cell(70,4,'HASH DEL COMPROBANTE',0,1,'C');
        $pdf->SetX(14);$pdf->SetTextColor(0);$pdf->SetFont('Arial','',6);$pdf->MultiCell(70,3,$this->t($venta['hash_cpe']??'Pendiente de generar'),0,'C');
        $pdf->SetY(max($pdf->GetY()+2,$pieY+43));$pdf->SetDrawColor(...$azul);$pdf->Line(14,$pdf->GetY(),196,$pdf->GetY());$pdf->Ln(3);
        $pdf->SetTextColor(70);$pdf->SetFont('Arial','',7);$pdf->Cell(182,4,$this->t('Representación impresa del comprobante electrónico. Gracias por su compra.'),0,1,'C');

        $nombre = (($venta['tipo_comprobante']??'comprobante') === 'factura' ? 'Factura_' : 'Boleta_') . str_replace('-','_',$this->numeroComprobante($venta)) . '.pdf';
        $pdf->Output('I',$nombre);
    }
}
