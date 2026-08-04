<?php

require_once '../app/models/Promocion.php';
require_once '../app/models/Plan.php';
require_once '../app/models/Socio.php';
require_once '../app/models/Caja.php';
require_once '../app/models/Cliente.php';
require_once '../app/models/Disciplina.php';
require_once '../app/models/Configuracion.php';
require_once '../app/lib/Auditoria.php';

class PromocionesController
{
    private function auth(bool $soloAdmin=false): void
    {
        if(!isset($_SESSION['user_id']) || ($_SESSION['user_rol']??'')==='entrenador' || ($soloAdmin && ($_SESSION['user_rol']??'')!=='admin')){
            header('Location: /home/index');exit;
        }
    }

    public function index(): void
    {
        $this->auth();
        $promocionModel=new Promocion();
        $promociones=$promocionModel->obtenerTodas();
        $planes=(new Plan())->obtenerTodos()->fetchAll(PDO::FETCH_ASSOC);
        $config=(new Configuracion())->obtenerDatos();
        require_once '../app/views/promociones/index.php';
    }

    public function guardar(): void
    {
        $this->auth(true);
        if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: /promociones/index');exit;}
        $planId=(int)($_POST['plan_id']??0);$nombre=trim($_POST['nombre']??'');$precio=(float)($_POST['precio_total']??0);
        $cantidad=(int)($_POST['cantidad_beneficiarios']??0);$inicio=$_POST['fecha_inicio']??'';$fin=$_POST['fecha_fin']??'';
        $plan=(new Plan())->obtenerPorId($planId);
        if(!$plan || $plan['estado']!=='activo' || $nombre==='' || $precio<=0 || $cantidad<2 || $cantidad>20 || !$this->fecha($inicio) || !$this->fecha($fin) || $fin<$inicio){
            header('Location: /promociones/index?error=datos_invalidos');exit;
        }
        $id=(new Promocion())->crear(['plan'=>$planId,'nombre'=>$nombre,'precio'=>$precio,'cantidad'=>$cantidad,'inicio'=>$inicio,'fin'=>$fin,'descripcion'=>trim($_POST['descripcion']??'')?:null,'usuario'=>(int)$_SESSION['user_id']]);
        Auditoria::registrar('promocion_creada','promociones','promocion',$id,'Promoción grupal creada: '.$nombre.'.',['plan_id'=>$planId,'precio_total'=>$precio,'beneficiarios'=>$cantidad,'vigencia'=>[$inicio,$fin]]);
        header('Location: /promociones/index?success=creada');exit;
    }

    public function estado($id): void
    {
        $this->auth(true);
        if($_SERVER['REQUEST_METHOD']==='POST'){
            $estado=($_POST['estado']??'')==='activo'?'activo':'inactivo';
            (new Promocion())->cambiarEstado((int)$id,$estado);
            Auditoria::registrar('promocion_estado','promociones','promocion',(int)$id,'Estado de promoción cambiado a '.$estado.'.');
        }
        header('Location: /promociones/index');exit;
    }

    public function vender($id): void
    {
        $this->auth();
        $promocion=(new Promocion())->obtenerPorId((int)$id);
        if(!$promocion){header('Location: /promociones/index?error=no_encontrada');exit;}
        $socios=(new Socio())->obtenerTodos()->fetchAll(PDO::FETCH_ASSOC);
        $grupos=(new Disciplina())->obtenerGruposActivos();
        $cajaAbierta=(new Caja())->obtenerCajaAbierta($_SESSION['user_id']);
        $config=(new Configuracion())->obtenerDatos();
        require_once '../app/views/promociones/vender.php';
    }

    public function cobrar($id): void
    {
        $this->auth();
        if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: /promociones/index');exit;}
        $promo=(new Promocion())->obtenerPorId((int)$id);$caja=(new Caja())->obtenerCajaAbierta($_SESSION['user_id']);
        $metodo=$_POST['metodo_pago']??'';$comprobante=$_POST['tipo_comprobante']??'';$socios=$_POST['socios']??[];
        if(!$promo || !$caja || !is_array($socios) || !in_array($metodo,['efectivo','tarjeta','billetera'],true) || !in_array($comprobante,['nota','boleta','factura'],true)){
            header('Location: /promociones/vender/'.(int)$id.'?error=datos_invalidos');exit;
        }
        $socios=array_values(array_filter(array_map('intval',$socios)));$pagador=(int)($_POST['pagador_socio_id']??($socios[0]??0));
        if(!in_array($pagador,$socios,true)){header('Location: /promociones/vender/'.(int)$id.'?error=pagador_invalido');exit;}
        $efectivo=trim($_POST['efectivo_recibido']??'');
        if($metodo==='efectivo' && $efectivo!=='' && (float)$efectivo<(float)$promo['precio_total']){header('Location: /promociones/vender/'.(int)$id.'?error=efectivo_insuficiente');exit;}
        $clienteModel=new Cliente();$clienteId=null;
        if($comprobante==='boleta')$clienteId=$clienteModel->sincronizarSocio($pagador);
        if($comprobante==='factura'){
            $clienteId=(int)($_POST['cliente_id']??0);$cliente=$clienteModel->obtenerPorId($clienteId);
            if(!$cliente || $cliente['tipo_documento']!=='ruc'){header('Location: /promociones/vender/'.(int)$id.'?error=ruc_requerido');exit;}
        }
        $resultado=(new Promocion())->registrarVenta((int)$id,$socios,['caja_id'=>(int)$caja['id'],'cliente_id'=>$clienteId,'pagador_socio_id'=>$pagador,'metodo_pago'=>$metodo,'tipo_comprobante'=>$comprobante,'referencia'=>trim($_POST['referencia']??''),'grupos'=>is_array($_POST['grupos']??null)?$_POST['grupos']:[]],(int)$_SESSION['user_id']);
        if(empty($resultado['ok'])){header('Location: /promociones/vender/'.(int)$id.'?error='.urlencode($resultado['error']??'no_registrada'));exit;}
        Auditoria::registrar('promocion_vendida','promocion_ventas','venta',(int)$resultado['venta_id'],'Promoción '.$promo['nombre'].' vendida a '.count($socios).' socios.',['promocion_id'=>(int)$id,'socios'=>$socios,'suscripciones'=>$resultado['suscripciones'],'monto'=>$resultado['monto'],'metodo'=>$metodo,'caja_id'=>(int)$caja['id']]);
        header('Location: /promociones/index?success=vendida');exit;
    }

    private function fecha(string $fecha): bool
    {
        $d=DateTime::createFromFormat('Y-m-d',$fecha);return $d && $d->format('Y-m-d')===$fecha;
    }
}
