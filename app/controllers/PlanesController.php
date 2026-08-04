<?php
require_once '../app/lib/Auditoria.php';
require_once '../app/models/Plan.php';
require_once '../app/models/Configuracion.php';
require_once '../app/models/Disciplina.php';
require_once '../app/lib/Auth.php';

class PlanesController {
    
    private function verificarAuth() {
        Auth::requerirRol(['admin']);
    }

    public function index() {
        $this->verificarAuth();
        $config = Configuracion::getInfo();
        $planModel = new Plan();
        $stmt = $planModel->obtenerTodos();
        $planes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require_once '../app/views/planes/index.php';
    }

    public function crear() {
        $this->verificarAuth();
        $config = Configuracion::getInfo();
        $disciplinas = (new Disciplina())->obtenerActivas();
        require_once '../app/views/planes/crear.php';
    }

    public function guardar() {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $datos = $this->datosPlan($_POST);
            if (!$datos) {
                header('Location: /planes/crear?error=datos_invalidos');
                exit;
            }

            $planModel = new Plan();
            if ($planModel->agregar($datos)) {
                header('Location: /planes/index');
            }
        }
    }

    public function editar($id) {
        $this->verificarAuth();
        $config = Configuracion::getInfo();
        $planModel = new Plan();
        $plan = $planModel->obtenerPorId($id);
        $disciplinas = (new Disciplina())->obtenerActivas();
        if ($plan) {
            require_once '../app/views/planes/editar.php';
        } else {
            header('Location: /planes/index');
        }
    }

    public function actualizar() {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $datos = $this->datosPlan($_POST);
            if (!$datos) {
                header('Location: /planes/editar/' . (int) ($_POST['id'] ?? 0) . '?error=datos_invalidos');
                exit;
            }
            $datos['id'] = (int) $_POST['id'];

            $planModel = new Plan();
            if ($planModel->actualizar($datos)) {
                header('Location: /planes/index');
            }
        }
    }

    public function cambiarEstado($id, $estado) {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido'); }
        $planModel = new Plan();
        if ($planModel->cambiarEstado($id, $estado)) {
            Auditoria::registrar('plan_estado_cambiado', 'planes', 'plan', (int)$id,
                'Estado del plan cambiado a ' . $estado . '.', ['estado' => $estado]);
        }
        header('Location: /planes/index');
    }

    private function datosPlan(array $post): ?array {
        $cantidad = (int) ($post['duracion_cantidad'] ?? 0);
        $unidad = $post['duracion_unidad'] ?? '';
        $controlaClases = isset($post['controla_clases']) ? 1 : 0;
        $clases = $controlaClases ? (int) ($post['clases_incluidas'] ?? 0) : null;
        $nombre = trim($post['nombre'] ?? '');
        $precio = (float) ($post['precio'] ?? 0);
        $disciplinaId = (int)($post['disciplina_id'] ?? 0);
        if ($disciplinaId < 1 || $nombre === '' || $precio < 0 || $cantidad < 1 || !in_array($unidad, ['dias', 'semanas', 'meses', 'anios'], true) || ($controlaClases && $clases < 1)) {
            return null;
        }
        $factor = ['dias' => 1, 'semanas' => 7, 'meses' => 30, 'anios' => 365][$unidad];
        return [
            'disciplina_id' => $disciplinaId,
            'nombre' => $nombre,
            'precio' => $precio,
            'duracion_dias' => $cantidad * $factor,
            'duracion_cantidad' => $cantidad,
            'duracion_unidad' => $unidad,
            'controla_clases' => $controlaClases,
            'clases_incluidas' => $clases,
            'descripcion' => trim($post['descripcion'] ?? ''),
        ];
    }
}
