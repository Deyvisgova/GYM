<?php

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once __DIR__ . '/FacturacionSecrets.php';

use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
use Greenter\See;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Voided\Voided;
use Greenter\Model\Voided\VoidedDetail;

final class SunatGreenterService
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    public function process(int $id): array
    {
        $data = $this->load($id); $config = $data['config'];
        if (empty($config['habilitada'])) throw new RuntimeException('La facturacion electronica esta desactivada.');
        $this->validateConfig($config);
        $invoice = in_array($data['voucher']['tipo'],['nota_credito','nota_debito'],true)?$this->makeNote($data):$this->makeInvoice($data); $see = $this->makeSee($config);
        $name = $config['ruc'].'-'.$invoice->getTipoDoc().'-'.$invoice->getSerie().'-'.$invoice->getCorrelativo();
        $dir = FacturacionSecrets::storagePath(date('Y/m', strtotime($data['voucher']['fecha_emision'])));
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('No se pudo crear el directorio del comprobante.');
        $xmlPath = $dir.DIRECTORY_SEPARATOR.$name.'.xml';
        try {
            $xml = $see->getXmlSigned($invoice);
            if (file_put_contents($xmlPath, $xml, LOCK_EX) === false) throw new RuntimeException('No se pudo guardar el XML firmado.');
            $this->db->prepare("UPDATE comprobantes_electronicos SET estado='generado',xml_path=:xml,hash_cpe=:hash,intentos=intentos+1,mensaje_respuesta='XML UBL 2.1 firmado; enviando a SUNAT' WHERE id=:id")
                ->execute(['xml'=>$xmlPath,'hash'=>$this->xmlHash($xml),'id'=>$id]);
            $result = $see->send($invoice);
            if (!$result->isSuccess()) {
                $error=$result->getError();$code=(string)($error?->getCode()??'SUNAT');$message=(string)($error?->getMessage()??'SUNAT no devolvio una respuesta valida.');
                $this->finish($id,'error',$code,$message,null,false);return ['ok'=>false,'estado'=>'error','codigo'=>$code,'mensaje'=>$message];
            }
            $cdr=$result->getCdrResponse();$code=(string)($cdr?->getCode()??'');$notes=$cdr?->getNotes()?:[];
            $message=trim((string)($cdr?->getDescription()??'Aceptado por SUNAT').($notes?' | '.implode(' | ',$notes):''));
            $state=$code==='0'?($notes?'observado':'aceptado'):(((int)$code>=4000)?'observado':'rechazado');
            $cdrPath=$dir.DIRECTORY_SEPARATOR.'R-'.$name.'.zip';$zip=$result->getCdrZip();
            if($zip!==null&&file_put_contents($cdrPath,$zip,LOCK_EX)===false)throw new RuntimeException('No se pudo guardar el CDR.');
            $this->finish($id,$state,$code,$message,$zip!==null?$cdrPath:null,true);
            return ['ok'=>in_array($state,['aceptado','observado'],true),'estado'=>$state,'codigo'=>$code,'mensaje'=>$message];
        } catch(Throwable $e) { $this->finish($id,'error','LOCAL',$e->getMessage(),null,false); throw $e; }
    }

    public function processCommunication(int $id): array
    {
        $st=$this->db->prepare('SELECT fc.*,ce.* ,fc.id comunicacion_id,fc.tipo comunicacion_tipo,fc.estado comunicacion_estado,fc.correlativo comunicacion_correlativo,fc.motivo comunicacion_motivo,fc.fecha_generacion comunicacion_fecha,fc.xml_path comunicacion_xml_path,fc.cdr_path comunicacion_cdr_path FROM facturacion_comunicaciones fc INNER JOIN comprobantes_electronicos ce ON ce.id=fc.comprobante_id WHERE fc.id=:id');$st->execute(['id'=>$id]);$row=$st->fetch(PDO::FETCH_ASSOC);if(!$row)throw new RuntimeException('Solicitud de anulacion no encontrada.');
        $config=$this->loadConfig();$this->validateConfig($config);$see=$this->makeSee($config);
        if(!empty($row['ticket']))return $this->consultCommunication($row,$see);
        $company=$this->makeCompany($config);$date=new DateTime($row['comunicacion_fecha']);
        if($row['comunicacion_tipo']==='baja_factura'){$detail=(new VoidedDetail())->setTipoDoc('01')->setSerie($row['serie'])->setCorrelativo((string)$row['correlativo'])->setDesMotivoBaja($row['comunicacion_motivo']);$doc=(new Voided())->setCorrelativo($row['comunicacion_correlativo'])->setFecGeneracion(new DateTime($row['fecha_emision']))->setFecComunicacion($date)->setCompany($company)->setDetails([$detail]);}
        else{$client=$this->clientDocument($row);$detail=(new SummaryDetail())->setTipoDoc('03')->setSerieNro($row['serie'].'-'.$row['correlativo'])->setEstado('3')->setClienteTipo($client['tipo'])->setClienteNro($client['numero'])->setTotal((float)$row['total'])->setMtoOperGravadas((float)$row['total_gravado'])->setMtoOperExoneradas((float)$row['total_exonerado'])->setMtoOperInafectas((float)$row['total_inafecto'])->setPorcentajeIgv((float)$config['igv_porcentaje'])->setMtoIGV((float)$row['total_igv']);$doc=(new Summary())->setFecGeneracion(new DateTime($row['fecha_emision']))->setFecResumen($date)->setCorrelativo($row['comunicacion_correlativo'])->setCompany($company)->setDetails([$detail]);}
        $name=$doc->getName();$dir=FacturacionSecrets::storagePath(date('Y/m'));if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('No se pudo crear el almacenamiento.');$xmlPath=$dir.DIRECTORY_SEPARATOR.$name.'.xml';$xml=$see->getXmlSigned($doc);if(file_put_contents($xmlPath,$xml,LOCK_EX)===false)throw new RuntimeException('No se pudo guardar el XML de anulacion.');$result=$see->send($doc);
        if(!$result->isSuccess()){$e=$result->getError();$message=(string)($e?->getMessage()??'SUNAT rechazo la comunicacion.');$this->updateCommunication($id,'error',null,(string)($e?->getCode()??'SUNAT'),$message,$xmlPath,null);return ['estado'=>'error','mensaje'=>$message];}
        $ticket=(string)$result->getTicket();$this->updateCommunication($id,'enviado',$ticket,null,'Ticket recibido; pendiente de consulta.',$xmlPath,null);return ['estado'=>'enviado','ticket'=>$ticket];
    }

    private function consultCommunication(array $row,See $see): array
    {
        $result=$see->getStatus($row['ticket']);if(!$result->isSuccess()){$e=$result->getError();$message=(string)($e?->getMessage()??'No se pudo consultar el ticket.');$this->updateCommunication((int)$row['comunicacion_id'],'error',$row['ticket'],(string)($e?->getCode()??'SUNAT'),$message,$row['comunicacion_xml_path']??null,null);return ['estado'=>'error','mensaje'=>$message];}
        if($result->getCode()==='98')return ['estado'=>'enviado','mensaje'=>'SUNAT aun esta procesando el ticket.'];$cdr=$result->getCdrResponse();$code=(string)($cdr?->getCode()??$result->getCode());$message=(string)($cdr?->getDescription()??'Respuesta de SUNAT');$accepted=$result->getCode()==='0'&&$cdr?->isAccepted();$state=$accepted?'aceptado':'rechazado';$dir=FacturacionSecrets::storagePath(date('Y/m'));$cdrPath=$dir.DIRECTORY_SEPARATOR.'R-COM-'.$row['comunicacion_id'].'.zip';$zip=$result->getCdrZip();if($zip!==null)file_put_contents($cdrPath,$zip,LOCK_EX);$this->updateCommunication((int)$row['comunicacion_id'],$state,$row['ticket'],$code,$message,$row['comunicacion_xml_path']??null,$zip!==null?$cdrPath:null);if($accepted)$this->db->prepare("UPDATE comprobantes_electronicos SET estado='anulado',mensaje_respuesta=:mensaje WHERE id=:id")->execute(['mensaje'=>'Anulado por SUNAT: '.$message,'id'=>$row['comprobante_id']]);return ['estado'=>$state,'mensaje'=>$message];
    }

    private function updateCommunication(int $id,string $state,?string $ticket,?string $code,string $message,?string $xml,?string $cdr): void
    { $this->db->prepare('UPDATE facturacion_comunicaciones SET estado=:estado,ticket=COALESCE(:ticket,ticket),codigo_respuesta=:codigo,mensaje_respuesta=:mensaje,xml_path=COALESCE(:xml,xml_path),cdr_path=COALESCE(:cdr,cdr_path) WHERE id=:id')->execute(['estado'=>$state,'ticket'=>$ticket,'codigo'=>$code,'mensaje'=>$message,'xml'=>$xml,'cdr'=>$cdr,'id'=>$id]); }

    private function makeCompany(array $c): Company
    { $address=(new Address())->setUbigueo($c['ubigeo']?:null)->setDireccion($c['direccion_fiscal'])->setCodLocal($c['codigo_establecimiento']?:'0000')->setCodigoPais('PE');return (new Company())->setRuc($c['ruc'])->setRazonSocial($c['razon_social'])->setNombreComercial($c['nombre_comercial']?:$c['razon_social'])->setAddress($address); }

    private function load(int $id): array
    {
        $config=$this->loadConfig();
        $st=$this->db->prepare("SELECT * FROM comprobantes_electronicos WHERE id=:id AND tipo IN ('boleta','factura','nota_credito','nota_debito') LIMIT 1");$st->execute(['id'=>$id]);$voucher=$st->fetch(PDO::FETCH_ASSOC);
        if(!$voucher)throw new RuntimeException('Comprobante no encontrado.');
        if(in_array($voucher['estado'],['aceptado','anulado'],true))throw new RuntimeException('El comprobante ya fue procesado.');
        if($voucher['origen_tipo']!=='pos')throw new RuntimeException('Este origen aun no esta habilitado.');
        $ventaId=$voucher['origen_id'];$original=null;if(in_array($voucher['tipo'],['nota_credito','nota_debito'],true)){$x=$this->db->prepare("SELECT * FROM comprobantes_electronicos WHERE id=:id AND tipo IN ('boleta','factura')");$x->execute(['id'=>$voucher['comprobante_referencia_id']]);$original=$x->fetch(PDO::FETCH_ASSOC);if(!$original)throw new RuntimeException('No existe el comprobante afectado.');$ventaId=$original['origen_id'];}
        $st=$this->db->prepare('SELECT dv.*,p.nombre,p.afectacion_igv,p.unidad_medida_sunat,p.codigo_sunat FROM detalle_ventas dv INNER JOIN productos p ON p.id=dv.producto_id WHERE dv.venta_id=:id ORDER BY dv.id');$st->execute(['id'=>$ventaId]);$items=$st->fetchAll(PDO::FETCH_ASSOC);
        if(!$items)throw new RuntimeException('La venta no contiene productos.');return compact('config','voucher','items','original');
    }

    private function validateConfig(array $c): void
    {
        if(($c['proveedor']??'')!=='sunat')throw new RuntimeException('Seleccione SUNAT directo como proveedor.');
        if(!preg_match('/^\d{11}$/',(string)($c['ruc']??''))||empty($c['razon_social'])||empty($c['direccion_fiscal']))throw new RuntimeException('Complete los datos fiscales.');
        if(empty($c['sol_usuario'])||empty($c['sol_clave_cifrada']))throw new RuntimeException('Configure el usuario y la clave SOL.');
        if(empty($c['certificado_path'])||!is_file($c['certificado_path']))throw new RuntimeException('Cargue un certificado digital vigente.');
        if(!empty($c['certificado_vencimiento'])&&$c['certificado_vencimiento']<date('Y-m-d'))throw new RuntimeException('El certificado digital esta vencido.');
    }

    private function loadConfig(): array
    { return $this->db->query("SELECT f.*,c.ruc ruc,c.razon_social razon_social,c.nombre_sistema nombre_comercial,c.direccion direccion_fiscal,c.ubigeo ubigeo FROM facturacion_configuracion f JOIN configuracion c ON c.id=1 WHERE f.id=1")->fetch(PDO::FETCH_ASSOC)?:[]; }

    private function makeSee(array $c): See
    {
        $certs=[];$pfx=(string)file_get_contents($c['certificado_path']);
        if(!openssl_pkcs12_read($pfx,$certs,FacturacionSecrets::decrypt($c['certificado_clave_cifrada']??'')))throw new RuntimeException('No se pudo abrir el certificado digital.');
        $see=new See();$see->setCertificate($certs['cert'].$certs['pkey']);$see->setClaveSOL($c['ruc'],$c['sol_usuario'],FacturacionSecrets::decrypt($c['sol_clave_cifrada']));
        $endpoint=trim((string)($c['endpoint']??''));if($endpoint==='')$endpoint=$c['ambiente']==='produccion'?'https://e-factura.sunat.gob.pe/ol-ti-itcpfegem/billService?wsdl':'https://e-beta.sunat.gob.pe/ol-ti-itcpfegem-beta/billService?wsdl';
        $see->setService($endpoint); return $see;
    }

    private function makeInvoice(array $data): Invoice
    {
        $c=$data['config'];$v=$data['voucher'];$rate=(float)$c['igv_porcentaje'];
        $company=$this->makeCompany($c);
        $doc=$this->clientDocument($v);$client=(new Client())->setTipoDoc($doc['tipo'])->setNumDoc($doc['numero'])->setRznSocial($v['cliente_nombre']?:'PUBLICO EN GENERAL');
        if(!empty($v['cliente_direccion']))$client->setAddress((new Address())->setDireccion($v['cliente_direccion'])->setCodigoPais('PE'));
        $gross=array_sum(array_map(static fn($i)=>(float)$i['subtotal'],$data['items']));$factor=$gross>0?(float)$v['total']/$gross:1;$details=[];$grav=$exo=$ina=$tax=$allocated=0.0;$last=count($data['items'])-1;
        foreach($data['items'] as $index=>$row){$line=$index===$last?round((float)$v['total']-$allocated,2):round((float)$row['subtotal']*$factor,2);$allocated=round($allocated+$line,2);$afe=(string)($row['afectacion_igv']?:'10');$base=$line;$igv=0.0;
            if(str_starts_with($afe,'1')){$base=round($line/(1+$rate/100),2);$igv=round($line-$base,2);$grav+=$base;$tax+=$igv;}elseif(str_starts_with($afe,'2'))$exo+=$base;else$ina+=$base;
            $qty=(float)$row['cantidad'];$details[]=(new SaleDetail())->setCodProducto((string)$row['producto_id'])->setCodProdSunat($row['codigo_sunat']?:null)->setUnidad($row['unidad_medida_sunat']?:'NIU')->setCantidad($qty)->setDescripcion($row['nombre'])->setMtoBaseIgv($base)->setPorcentajeIgv(str_starts_with($afe,'1')?$rate:0)->setIgv($igv)->setTipAfeIgv($afe)->setTotalImpuestos($igv)->setMtoValorVenta($base)->setMtoValorUnitario(round($base/$qty,10))->setMtoPrecioUnitario(round($line/$qty,10));
        }
        $value=round($grav+$exo+$ina,2);$total=round((float)$v['total'],2);
        return (new Invoice())->setUblVersion('2.1')->setTipoOperacion('0101')->setTipoDoc($v['tipo']==='factura'?'01':'03')->setSerie($v['serie'])->setCorrelativo((string)$v['correlativo'])->setFechaEmision(new DateTime($v['fecha_emision']))->setFormaPago(new FormaPagoContado())->setTipoMoneda($v['moneda'])->setCompany($company)->setClient($client)->setMtoOperGravadas(round($grav,2))->setMtoOperExoneradas(round($exo,2))->setMtoOperInafectas(round($ina,2))->setMtoIGV(round($tax,2))->setTotalImpuestos(round($tax,2))->setValorVenta($value)->setSubTotal($total)->setMtoImpVenta($total)->setDetails($details)->setLegends([(new Legend())->setCode('1000')->setValue($this->amountLegend($total))]);
    }

    private function makeNote(array $data): Note
    {
        $v=$data['voucher'];$original=$data['original'];$invoiceData=$data;$invoiceData['voucher']=$v;$invoiceData['voucher']['tipo']=$original['tipo'];
        $base=$this->makeInvoice($invoiceData);
        return (new Note())->setUblVersion('2.1')->setTipDocAfectado($original['tipo']==='factura'?'01':'03')->setNumDocfectado($original['serie'].'-'.$original['correlativo'])->setCodMotivo($v['codigo_motivo_nota'])->setDesMotivo($v['motivo_nota'])->setTipoDoc($v['tipo']==='nota_credito'?'07':'08')->setSerie($v['serie'])->setCorrelativo((string)$v['correlativo'])->setFechaEmision(new DateTime($v['fecha_emision']))->setFormaPago(new FormaPagoContado())->setTipoMoneda($v['moneda'])->setCompany($base->getCompany())->setClient($base->getClient())->setMtoOperGravadas($base->getMtoOperGravadas())->setMtoOperExoneradas($base->getMtoOperExoneradas())->setMtoOperInafectas($base->getMtoOperInafectas())->setMtoIGV($base->getMtoIGV())->setTotalImpuestos($base->getTotalImpuestos())->setValorVenta($base->getValorVenta())->setSubTotal($base->getSubTotal())->setMtoImpVenta($base->getMtoImpVenta())->setDetails($base->getDetails())->setLegends($base->getLegends());
    }

    private function clientDocument(array $v): array
    {
        $type=strtolower((string)($v['cliente_tipo_documento']??''));$number=preg_replace('/\D/','',(string)($v['cliente_numero_documento']??''));
        if($v['tipo']==='factura'){if($type!=='ruc'||strlen($number)!==11)throw new RuntimeException('La factura requiere RUC valido.');return ['tipo'=>'6','numero'=>$number];}
        if($type==='dni'&&strlen($number)===8)return ['tipo'=>'1','numero'=>$number];if($type==='ruc'&&strlen($number)===11)return ['tipo'=>'6','numero'=>$number];
        if((float)$v['total']>700)throw new RuntimeException('La boleta mayor a S/ 700 requiere DNI valido.');return ['tipo'=>'0','numero'=>'-'];
    }
    private function amountLegend(float $amount): string
    {
        $whole=(int)floor($amount);$cents=(int)round(($amount-$whole)*100);
        if($cents===100){$whole++;$cents=0;}
        $formatter=new NumberFormatter('es_PE',NumberFormatter::SPELLOUT);
        $words=mb_strtoupper((string)$formatter->format($whole),'UTF-8');
        return 'SON '.$words.' CON '.str_pad((string)$cents,2,'0',STR_PAD_LEFT).'/100 SOLES';
    }
    private function xmlHash(string $xml): ?string { $dom=new DOMDocument();if(!$dom->loadXML($xml))return null;$nodes=$dom->getElementsByTagName('DigestValue');return $nodes->length?(string)$nodes->item(0)->nodeValue:null; }
    private function finish(int $id,string $state,string $code,string $message,?string $cdr,bool $success): void
    { $this->db->prepare('UPDATE comprobantes_electronicos SET estado=:estado,codigo_respuesta=:codigo,mensaje_respuesta=:mensaje,cdr_path=COALESCE(:cdr,cdr_path) WHERE id=:id')->execute(['estado'=>$state,'codigo'=>$code,'mensaje'=>$message,'cdr'=>$cdr,'id'=>$id]);$this->db->prepare("INSERT INTO facturacion_intentos(comprobante_id,accion,exitoso,codigo,mensaje) VALUES(:id,'enviar_sunat',:ok,:codigo,:mensaje)")->execute(['id'=>$id,'ok'=>$success?1:0,'codigo'=>$code,'mensaje'=>$message]); }
}
