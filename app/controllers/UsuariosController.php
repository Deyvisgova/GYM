<?php
require_once '../app/models/Usuario.php';
require_once '../app/lib/Auth.php';
require_once '../app/lib/Auditoria.php';

class UsuariosController {

    // Seguridad: Solo el ADMIN puede gestionar usuarios
    private function verificarAuth() {
        Auth::requerirRol(['admin']);
    }

    public function index() {
        $this->verificarAuth();
        $usuarioModel = new Usuario();
        $usuarios = $usuarioModel->obtenerTodos();
        require_once '../app/views/usuarios/index.php';
    }

    public function crear() {
        $this->verificarAuth();
        require_once '../app/views/usuarios/crear.php';
    }

    public function guardar() {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $dni = preg_replace('/\D+/', '', $_POST['dni'] ?? '');
            if (strlen($dni) !== 8) { header('Location: /usuarios/crear?error=dni'); exit; }
            $password = (string) ($_POST['password'] ?? '');
            if (!Security::passwordIsStrong($password)) {
                header('Location: /usuarios/crear?error=password');
                exit;
            }
            $datos = [
                'dni' => $dni,
                'nombre' => $_POST['nombre'],
                'email' => $_POST['email'],
                'password' => $password,
                'rol' => $_POST['rol']
            ];

            $usuarioModel = new Usuario();
            try { $creado = $usuarioModel->crear($datos); } catch (Throwable $e) { $creado = false; }
            if ($creado) {
                Auditoria::registrar('usuario_creado', 'usuarios', 'usuario', null,
                    'Usuario creado: ' . $datos['nombre'] . ' con rol ' . $datos['rol'] . '.', [
                        'dni' => $datos['dni'], 'email' => $datos['email'], 'rol' => $datos['rol']
                    ]);
                header('Location: /usuarios/index');
            } else {
                header('Location: /usuarios/crear?error=duplicado');
            }
        }
    }

    public function editar($id) {
        $this->verificarAuth();
        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->obtenerPorId($id);
        require_once '../app/views/usuarios/editar.php';
    }

    public function actualizar() {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $password = (string) ($_POST['password'] ?? '');
            if ($password !== '' && !Security::passwordIsStrong($password)) {
                header('Location: /usuarios/editar/' . (int)($_POST['id'] ?? 0) . '?error=password');
                exit;
            }
            $datos = [
                'id' => $_POST['id'],
                'dni' => preg_replace('/\D+/', '', $_POST['dni'] ?? '') ?: null,
                'nombre' => $_POST['nombre'],
                'email' => $_POST['email'],
                'password' => $password,
                'rol' => $_POST['rol']
            ];

            $usuarioModel = new Usuario();
            if ($usuarioModel->actualizar($datos)) {
                Auditoria::registrar('usuario_actualizado', 'usuarios', 'usuario', (int)$datos['id'],
                    'Datos del usuario actualizados.', ['dni' => $datos['dni'], 'email' => $datos['email'], 'rol' => $datos['rol']]);
                header('Location: /usuarios/index');
            }
        }
    }

    // --- CAMBIO DE ESTADO (En vez de eliminar) ---
    public function cambiarEstado($id, $estado) {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido'); }
        
        // Protección: No puedes desactivarte a ti mismo
        if ($id == $_SESSION['user_id']) {
            echo "<script>
                    alert('Seguridad: No puedes desactivar tu propia cuenta.'); 
                    window.location.href='/usuarios/index';
                  </script>";
            return;
        }

        $usuarioModel = new Usuario();
        if ($usuarioModel->cambiarEstado($id, $estado)) {
            Auditoria::registrar('usuario_estado_cambiado', 'usuarios', 'usuario', (int)$id,
                'Estado del usuario cambiado a ' . $estado . '.', ['estado' => $estado]);
        }
        header('Location: /usuarios/index');
    }
}
