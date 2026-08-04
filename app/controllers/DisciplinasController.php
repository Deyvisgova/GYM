<?php
require_once '../app/models/Disciplina.php';
require_once '../app/models/Configuracion.php';
require_once '../app/lib/Auth.php';
require_once '../app/lib/Auditoria.php';
class DisciplinasController {
    private function auth(): void { Auth::requerirRol(['admin']); }
    public function index(): void {
        $this->auth(); $config=Configuracion::getInfo(); $m=new Disciplina();
        $disciplinas=$m->obtenerTodas(); $grupos=$m->obtenerGrupos(); $entrenadores=$m->obtenerEntrenadores();
        require_once '../app/views/disciplinas/index.php';
    }
    public function guardar(): void {
        $this->auth();
        $nombre=trim($_POST['nombre']??''); $tipo=$_POST['tipo']??''; $color=$_POST['color']??'#6366F1';
        if($nombre===''||!in_array($tipo,['libre','grupal'],true)) { header('Location:/disciplinas/index?error=datos'); exit; }
        try {(new Disciplina())->guardar(['nombre'=>$nombre,'tipo'=>$tipo,'color'=>$color,'descripcion'=>trim($_POST['descripcion']??'')]); header('Location:/disciplinas/index?success=disciplina');}
        catch(Throwable $e){header('Location:/disciplinas/index?error=duplicada');} exit;
    }
    public function guardarGrupo(): void {
        $this->auth(); $d=['disciplina_id'=>(int)($_POST['disciplina_id']??0),'entrenador_id'=>(int)($_POST['entrenador_id']??0),'nombre'=>trim($_POST['nombre']??''),'dias_semana'=>implode(', ',(array)($_POST['dias']??[])),'hora_inicio'=>$_POST['hora_inicio']??'','hora_fin'=>$_POST['hora_fin']??'','cupo'=>(int)($_POST['cupo']??0)];
        if(!$d['disciplina_id']||!$d['entrenador_id']||$d['nombre']===''||$d['dias_semana']===''||$d['hora_inicio']===''||$d['hora_fin']===''||$d['cupo']<1){header('Location:/disciplinas/index?error=grupo');exit;}
        (new Disciplina())->guardarGrupo($d); header('Location:/disciplinas/index?success=grupo'); exit;
    }
    public function cambiarEstado($id,$estado): void {
        $this->auth(); if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido'); } if(in_array($estado,['activo','inactivo'],true)){(new Disciplina())->cambiarEstado((int)$id,$estado); Auditoria::registrar('disciplina_estado_cambiado','disciplinas','disciplina',(int)$id,'Estado de la disciplina cambiado a '.$estado.'.',['estado'=>$estado]);} header('Location:/disciplinas/index'); exit;
    }
}
