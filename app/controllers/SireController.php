<?php
require_once __DIR__.'/../models/Sire.php';
class SireController{private Sire $m;public function __construct(){if(session_status()===PHP_SESSION_NONE)session_start();if(($_SESSION['user_rol']??'')!=='admin'){header('Location: /home/index');exit;}$this->m=new Sire();}
 public function index(){$solicitado=str_replace('-','',(string)($_GET['periodo']??''));$periodo=preg_match('/^20\d{4}$/',$solicitado)?$solicitado:date('Ym');$data=$this->m->dashboard($periodo);$compras=$this->m->compras($periodo);require __DIR__.'/../views/sire/index.php';}
 public function guardarConfiguracion(){try{$this->m->guardarConfig($_POST,(int)$_SESSION['user_id']);header('Location: /sire/index?ok=config');}catch(Throwable $e){header('Location: /sire/index?error='.urlencode($e->getMessage()));}exit;}
 public function guardarCompra(){try{$this->m->guardarCompra($_POST,(int)$_SESSION['user_id']);header('Location: /sire/index?periodo='.date('Ym',strtotime($_POST['fecha_emision']??'now')).'&ok=compra');}catch(Throwable $e){header('Location: /sire/index?error='.urlencode($e->getMessage()));}exit;}
 public function conciliar(){try{$this->m->conciliar((string)($_POST['periodo']??''));header('Location: /sire/index?periodo='.urlencode($_POST['periodo']).'&ok=conciliado');}catch(Throwable $e){header('Location: /sire/index?error='.urlencode($e->getMessage()));}exit;}
 public function exportar($tipo='rvie',$periodo=''){try{$this->m->exportar($tipo,$periodo);}catch(Throwable $e){http_response_code(400);echo htmlspecialchars($e->getMessage());}exit;}
 public function consultarSunat(){try{$r=$this->m->consultarPeriodosSunat((int)$_SESSION['user_id']);$_SESSION['sire_consulta']=$r;header('Location: /sire/index?ok=sunat');}catch(Throwable $e){header('Location: /sire/index?error='.urlencode($e->getMessage()));}exit;}
}
