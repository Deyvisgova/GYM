<?php
require_once __DIR__.'/../services/FacturacionSecrets.php';
class Facturacion {
    private PDO $conn;
    public function __construct(){ $this->conn=(new Database())->getConnection(); }

    public function resumen(): array {
        $rows=$this->conn->query("SELECT estado,COUNT(*) cantidad,COALESCE(SUM(total),0) total FROM comprobantes_electronicos GROUP BY estado")->fetchAll();
        $result=[]; foreach($rows as $row)$result[$row['estado']]=$row; return $result;
    }
    public function listar(string $estado='',string $buscar=''): array {
        $sql="SELECT ce.*,u.nombre usuario_nombre,fc.id comunicacion_id,fc.estado comunicacion_estado,fc.tipo comunicacion_tipo,fc.ticket comunicacion_ticket FROM comprobantes_electronicos ce LEFT JOIN usuarios u ON u.id=ce.creado_por LEFT JOIN facturacion_comunicaciones fc ON fc.comprobante_id=ce.id WHERE 1=1";$params=[];
        if($estado!==''){$sql.=' AND ce.estado=:estado';$params['estado']=$estado;}
        if($buscar!==''){$sql.=' AND (ce.cliente_nombre LIKE :q OR ce.cliente_numero_documento LIKE :q2 OR CONCAT(ce.serie,\'-\',LPAD(ce.correlativo,8,\'0\')) LIKE :q3)';$params['q']=$params['q2']=$params['q3']='%'.$buscar.'%';}
        $sql.=' ORDER BY ce.id DESC LIMIT 300';$stmt=$this->conn->prepare($sql);$stmt->execute($params);return $stmt->fetchAll();
    }
    public function configuracion(): array { return $this->conn->query("SELECT f.*,c.ruc ruc,c.razon_social razon_social,c.nombre_sistema nombre_comercial,c.direccion direccion_fiscal,c.ubigeo ubigeo FROM facturacion_configuracion f JOIN configuracion c ON c.id=1 WHERE f.id=1")->fetch() ?: []; }
    public function series(): array { return $this->conn->query("SELECT fs.*,(SELECT COUNT(*) FROM comprobantes_electronicos ce WHERE ce.serie=fs.serie AND ((fs.tipo='boleta' AND ce.tipo='boleta') OR (fs.tipo='factura' AND ce.tipo='factura') OR (fs.tipo LIKE 'nota_credito_%' AND ce.tipo='nota_credito') OR (fs.tipo LIKE 'nota_debito_%' AND ce.tipo='nota_debito'))) comprobantes_emitidos FROM facturacion_series fs ORDER BY FIELD(fs.tipo,'boleta','factura','nota_credito_boleta','nota_credito_factura','nota_debito_boleta','nota_debito_factura')")->fetchAll(); }
    public function guardarConfiguracion(array $d,int $usuario): void {
        $empresa=$this->conn->query('SELECT ruc,razon_social,nombre_sistema,direccion,ubigeo FROM configuracion WHERE id=1')->fetch();$ruc=preg_replace('/\D/','',$empresa['ruc']??'');$ubigeo=preg_replace('/\D/','',$empresa['ubigeo']??'');
        if(!preg_match('/^\d{11}$/',$ruc) || ($ubigeo!=='' && !preg_match('/^\d{6}$/',$ubigeo)) || trim($empresa['razon_social']??'')==='' || trim($empresa['direccion']??'')==='') throw new InvalidArgumentException('datos_fiscales_invalidos');
        $stmt=$this->conn->prepare("UPDATE facturacion_configuracion SET habilitada=:habilitada,ambiente=:ambiente,proveedor=:proveedor,razon_social=:razon,nombre_comercial=:comercial,ruc=:ruc,ubigeo=:ubigeo,direccion_fiscal=:direccion,codigo_establecimiento=:establecimiento,igv_porcentaje=:igv,endpoint=:endpoint,actualizado_por=:usuario WHERE id=1");
        $stmt->execute(['habilitada'=>!empty($d['habilitada'])?1:0,'ambiente'=>in_array($d['ambiente']??'', ['beta','produccion'],true)?$d['ambiente']:'beta','proveedor'=>'sunat','razon'=>trim($empresa['razon_social']),'comercial'=>trim($empresa['nombre_sistema'])?:null,'ruc'=>$ruc,'ubigeo'=>$ubigeo?:null,'direccion'=>trim($empresa['direccion']),'establecimiento'=>str_pad(substr(preg_replace('/\D/','',$d['codigo_establecimiento']??'0000'),0,4),4,'0',STR_PAD_LEFT),'igv'=>18,'endpoint'=>trim($d['endpoint']??'')?:null,'usuario'=>$usuario]);
    }
    public function guardarSeries(array $series,int $usuario): void {
        $this->conn->beginTransaction();try{$select=$this->conn->prepare("SELECT fs.*,(SELECT COUNT(*) FROM comprobantes_electronicos ce WHERE ce.serie=fs.serie AND ((fs.tipo='boleta' AND ce.tipo='boleta') OR (fs.tipo='factura' AND ce.tipo='factura') OR (fs.tipo LIKE 'nota_credito_%' AND ce.tipo='nota_credito') OR (fs.tipo LIKE 'nota_debito_%' AND ce.tipo='nota_debito'))) emitidos FROM facturacion_series fs WHERE fs.id=:id FOR UPDATE");$update=$this->conn->prepare('UPDATE facturacion_series SET serie=:serie,correlativo_actual=:correlativo,activo=:activo WHERE id=:id');$audit=$this->conn->prepare('INSERT INTO facturacion_series_ajustes(serie_id,serie,correlativo_anterior,correlativo_nuevo,motivo,usuario_id) VALUES(:id,:serie,:anterior,:nuevo,:motivo,:usuario)');
        foreach($series as $id=>$data){$select->execute(['id'=>(int)$id]);$actual=$select->fetch();if(!$actual)continue;$serie=strtoupper(trim($data['serie']??''));if(!preg_match('/^[A-Z0-9]{4}$/',$serie))throw new InvalidArgumentException('serie_invalida');$valor=trim((string)($data['correlativo_actual']??''));$nuevo=$valor===''?0:filter_var($valor,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($nuevo===false)throw new InvalidArgumentException('correlativo_invalido');$emitidos=(int)$actual['emitidos'];if($emitidos>0&&($serie!==$actual['serie']||(int)$nuevo!==(int)$actual['correlativo_actual']))throw new RuntimeException('serie_con_comprobantes');if((int)$nuevo<(int)$actual['correlativo_actual'])throw new RuntimeException('correlativo_no_puede_retroceder');$update->execute(['serie'=>$serie,'correlativo'=>(int)$nuevo,'activo'=>!empty($data['activo'])?1:0,'id'=>(int)$id]);if((int)$nuevo!==(int)$actual['correlativo_actual'])$audit->execute(['id'=>(int)$id,'serie'=>$serie,'anterior'=>(int)$actual['correlativo_actual'],'nuevo'=>(int)$nuevo,'motivo'=>'Configuracion inicial del ultimo correlativo emitido en sistema anterior','usuario'=>$usuario]);}
        $this->conn->commit();}catch(Throwable $e){if($this->conn->inTransaction())$this->conn->rollBack();throw $e;}
    }

    public function guardarCredenciales(string $usuario,string $clave): void {
        $usuario=strtoupper(trim($usuario));
        if(!preg_match('/^[A-Z0-9]{3,50}$/',$usuario)) throw new InvalidArgumentException('usuario_sol_invalido');
        $params=['usuario'=>$usuario];$sql='UPDATE facturacion_configuracion SET sol_usuario=:usuario';
        if($clave!==''){$sql.=',sol_clave_cifrada=:clave';$params['clave']=FacturacionSecrets::encrypt($clave);}
        $this->conn->prepare($sql.' WHERE id=1')->execute($params);
    }

    public function guardarCertificado(array $file,string $password): void {
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||($file['size']??0)<1||($file['size']??0)>5242880) throw new InvalidArgumentException('certificado_archivo_invalido');
        $extension=strtolower(pathinfo((string)($file['name']??''),PATHINFO_EXTENSION));if(!in_array($extension,['pfx','p12'],true))throw new InvalidArgumentException('certificado_extension_invalida');
        $content=file_get_contents($file['tmp_name']);$certs=[];if($content===false||!openssl_pkcs12_read($content,$certs,$password))throw new InvalidArgumentException('certificado_clave_invalida');
        $info=openssl_x509_parse($certs['cert']);if(!$info||empty($info['validTo_time_t']))throw new InvalidArgumentException('certificado_invalido');
        $path=FacturacionSecrets::storagePath('certificado-'.bin2hex(random_bytes(12)).'.p12');if(file_put_contents($path,$content,LOCK_EX)===false)throw new RuntimeException('No se pudo almacenar el certificado.');@chmod($path,0600);
        $subject=is_array($info['subject']??null)?implode(', ',array_map(static fn($k,$v)=>$k.'='.$v,array_keys($info['subject']),$info['subject'])):'';
        $this->conn->prepare('UPDATE facturacion_configuracion SET certificado_nombre=:nombre,certificado_path=:path,certificado_clave_cifrada=:clave,certificado_vencimiento=:vence,certificado_sujeto=:sujeto WHERE id=1')->execute(['nombre'=>basename((string)$file['name']),'path'=>$path,'clave'=>FacturacionSecrets::encrypt($password),'vence'=>date('Y-m-d',$info['validTo_time_t']),'sujeto'=>$subject]);
    }

    public function procesar(int $id): array { require_once __DIR__.'/../services/SunatGreenterService.php';return (new SunatGreenterService($this->conn))->process($id); }

    public function crearNota(int $originalId,string $tipo,string $motivo,string $codigo,float $monto,int $usuario): int {
        $catalogo=['nota_credito'=>['01','02','03','04','05','06','07','08','09','10','11','12','13'],'nota_debito'=>['01','02','03']];
        if(!isset($catalogo[$tipo])||!in_array($codigo,$catalogo[$tipo],true)||trim($motivo)==='')throw new InvalidArgumentException('nota_invalida');
        $this->conn->beginTransaction();try{
            $st=$this->conn->prepare("SELECT * FROM comprobantes_electronicos WHERE id=:id AND tipo IN ('boleta','factura') AND estado IN ('aceptado','observado') FOR UPDATE");$st->execute(['id'=>$originalId]);$o=$st->fetch();if(!$o)throw new RuntimeException('El comprobante original debe estar aceptado.');$monto=round($monto>0?$monto:(float)$o['total'],2);if($tipo==='nota_credito'&&$monto>(float)$o['total'])throw new InvalidArgumentException('monto_nota_invalido');$factor=$monto/(float)$o['total'];$gravado=round((float)$o['total_gravado']*$factor,2);$exo=round((float)$o['total_exonerado']*$factor,2);$ina=round((float)$o['total_inafecto']*$factor,2);$igv=round((float)$o['total_igv']*$factor,2);
            $serieTipo=($tipo==='nota_credito'?'nota_credito_':'nota_debito_').$o['tipo'];$st=$this->conn->prepare('SELECT * FROM facturacion_series WHERE tipo=:tipo AND activo=1 ORDER BY id LIMIT 1 FOR UPDATE');$st->execute(['tipo'=>$serieTipo]);$s=$st->fetch();if(!$s)throw new RuntimeException('No existe una serie activa para la nota.');$n=(int)$s['correlativo_actual']+1;$this->conn->prepare('UPDATE facturacion_series SET correlativo_actual=:n WHERE id=:id')->execute(['n'=>$n,'id'=>$s['id']]);
            $st=$this->conn->prepare("INSERT INTO comprobantes_electronicos(origen_tipo,origen_id,tipo,serie,correlativo,cliente_id,cliente_tipo_documento,cliente_numero_documento,cliente_nombre,cliente_direccion,moneda,total_gravado,total_exonerado,total_inafecto,total_igv,total,estado,comprobante_referencia_id,motivo_nota,codigo_motivo_nota,creado_por,mensaje_respuesta) VALUES('pos',:origen,:tipo,:serie,:numero,:cliente,:td,:nd,:nombre,:direccion,:moneda,:gravado,:exo,:ina,:igv,:total,'pendiente',:referencia,:motivo,:codigo,:usuario,'Pendiente de generacion y envio')");
            /* origen negativo evita colisionar con la venta original y conserva trazabilidad. */
            $origenNota=-($originalId*10+($tipo==='nota_credito'?1:2));$st->execute(['origen'=>$origenNota,'tipo'=>$tipo,'serie'=>$s['serie'],'numero'=>$n,'cliente'=>$o['cliente_id'],'td'=>$o['cliente_tipo_documento'],'nd'=>$o['cliente_numero_documento'],'nombre'=>$o['cliente_nombre'],'direccion'=>$o['cliente_direccion'],'moneda'=>$o['moneda'],'gravado'=>$gravado,'exo'=>$exo,'ina'=>$ina,'igv'=>$igv,'total'=>$monto,'referencia'=>$originalId,'motivo'=>trim($motivo),'usuario'=>$usuario,'codigo'=>$codigo]);$id=(int)$this->conn->lastInsertId();$this->conn->commit();return $id;
        }catch(Throwable $e){if($this->conn->inTransaction())$this->conn->rollBack();throw $e;}
    }

    public function solicitarAnulacion(int $id,string $motivo,int $usuario): int {
        $motivo=trim($motivo);if(mb_strlen($motivo)<3)throw new InvalidArgumentException('motivo_invalido');
        $this->conn->beginTransaction();try{$st=$this->conn->prepare("SELECT * FROM comprobantes_electronicos WHERE id=:id AND tipo IN ('boleta','factura') AND estado IN ('aceptado','observado') FOR UPDATE");$st->execute(['id'=>$id]);$c=$st->fetch();if(!$c)throw new RuntimeException('Solo puede anular comprobantes aceptados.');$tipo=$c['tipo']==='factura'?'baja_factura':'anulacion_boleta';$fecha=date('Y-m-d');$st=$this->conn->prepare('SELECT LPAD(COALESCE(MAX(CAST(correlativo AS UNSIGNED)),0)+1,3,\'0\') FROM facturacion_comunicaciones WHERE tipo=:tipo AND fecha_generacion=:fecha FOR UPDATE');$st->execute(['tipo'=>$tipo,'fecha'=>$fecha]);$corr=$st->fetchColumn();$st=$this->conn->prepare("INSERT INTO facturacion_comunicaciones(comprobante_id,tipo,correlativo,motivo,fecha_generacion,creado_por) VALUES(:id,:tipo,:corr,:motivo,:fecha,:usuario)");$st->execute(['id'=>$id,'tipo'=>$tipo,'corr'=>$corr,'motivo'=>$motivo,'fecha'=>$fecha,'usuario'=>$usuario]);$newId=(int)$this->conn->lastInsertId();$this->conn->commit();return $newId;}catch(Throwable $e){if($this->conn->inTransaction())$this->conn->rollBack();throw $e;}
    }
    public function procesarComunicacion(int $id): array { require_once __DIR__.'/../services/SunatGreenterService.php';return (new SunatGreenterService($this->conn))->processCommunication($id); }

    public static function registrarVentaPos(PDO $conn,int $ventaId,string $tipo,int $clienteId=0,int $usuarioId=0,array $items=[],float $descuento=0,float $total=0): ?array {
        if(!in_array($tipo,['boleta','factura'],true)) return null;
        $config=$conn->query('SELECT habilitada,igv_porcentaje FROM facturacion_configuracion WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        $serieStmt=$conn->prepare('SELECT id,serie,correlativo_actual FROM facturacion_series WHERE tipo=:tipo AND activo=1 ORDER BY id LIMIT 1 FOR UPDATE');
        $serieStmt->execute(['tipo'=>$tipo]);$serie=$serieStmt->fetch(PDO::FETCH_ASSOC);
        if(!$serie) throw new RuntimeException('serie_no_configurada');
        $correlativo=(int)$serie['correlativo_actual']+1;
        $conn->prepare('UPDATE facturacion_series SET correlativo_actual=:numero WHERE id=:id')->execute(['numero'=>$correlativo,'id'=>$serie['id']]);

        $cliente=['tipo_documento'=>null,'numero_documento'=>null,'nombre_razon_social'=>'Público General','direccion'=>null];
        if($clienteId){$st=$conn->prepare('SELECT tipo_documento,numero_documento,nombre_razon_social,direccion FROM clientes WHERE id=:id');$st->execute(['id'=>$clienteId]);$cliente=$st->fetch(PDO::FETCH_ASSOC)?:$cliente;}
        $bruto=array_sum(array_column($items,'subtotal'));$factor=$bruto>0?max(0,($bruto-$descuento)/$bruto):1;
        $gravado=$exonerado=$inafecto=$asignado=0.0;$ultimo=count($items)-1;
        foreach($items as $indice=>$item){$monto=$indice===$ultimo?round($total-$asignado,2):round((float)$item['subtotal']*$factor,2);$asignado=round($asignado+$monto,2);$afectacion=(string)($item['afectacion_igv']??'10');if(str_starts_with($afectacion,'1'))$gravado+=$monto;elseif(str_starts_with($afectacion,'2'))$exonerado+=$monto;else$inafecto+=$monto;}
        $igvPct=(float)($config['igv_porcentaje']??18);$baseGravada=$igvPct>0?round($gravado/(1+$igvPct/100),2):$gravado;$igv=round($gravado-$baseGravada,2);
        $ajuste=round($total-($baseGravada+$igv+$exonerado+$inafecto),2);
        if($ajuste!==0.0){if($inafecto>0)$inafecto=round($inafecto+$ajuste,2);elseif($exonerado>0)$exonerado=round($exonerado+$ajuste,2);else{$baseGravada=round($baseGravada+$ajuste,2);$igv=round($gravado-$baseGravada,2);}}
        $stmt=$conn->prepare("INSERT INTO comprobantes_electronicos(origen_tipo,origen_id,tipo,serie,correlativo,cliente_id,cliente_tipo_documento,cliente_numero_documento,cliente_nombre,cliente_direccion,total_gravado,total_exonerado,total_inafecto,total_igv,total,estado,creado_por,mensaje_respuesta) VALUES('pos',:origen,:tipo,:serie,:correlativo,:cliente,:cliente_tipo,:cliente_numero,:cliente_nombre,:cliente_direccion,:gravado,:exonerado,:inafecto,:igv,:total,'pendiente',:usuario,:mensaje)");
        $stmt->execute(['origen'=>$ventaId,'tipo'=>$tipo,'serie'=>$serie['serie'],'correlativo'=>$correlativo,'cliente'=>$clienteId?:null,'cliente_tipo'=>$cliente['tipo_documento'],'cliente_numero'=>$cliente['numero_documento'],'cliente_nombre'=>$cliente['nombre_razon_social'],'cliente_direccion'=>$cliente['direccion'],'gravado'=>$baseGravada,'exonerado'=>$exonerado,'inafecto'=>$inafecto,'igv'=>$igv,'total'=>$total,'usuario'=>$usuarioId?:null,'mensaje'=>!empty($config['habilitada'])?'Pendiente de generación y envío':'Emisión electrónica desactivada en configuración']);
        return ['id'=>(int)$conn->lastInsertId(),'serie'=>$serie['serie'],'correlativo'=>$correlativo];
    }
}
