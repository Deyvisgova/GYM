<?php
require_once '../app/models/Usuario.php';
require_once '../app/lib/Auditoria.php';

class AuthController
{
    public function index(): void
    {
        if (isset($_SESSION['user_id'])) {
            header('Location: /home/index');
            exit;
        }
        require_once '../app/views/auth/login.php';
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /auth/index');
            exit;
        }

        $email = mb_strtolower(trim($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $ip = Security::clientIp();
        $usuarioModel = new Usuario();

        if (!$usuarioModel->accesoPermitido($email, $ip)) {
            http_response_code(429);
            $error = 'Demasiados intentos. Espere 15 minutos antes de volver a intentar.';
            require_once '../app/views/auth/login.php';
            return;
        }

        $usuario = $usuarioModel->login($email, $password);
        if (is_array($usuario)) {
            $usuarioModel->registrarIntento($email, $ip, true);
            Security::markLoginSession();
            $_SESSION['user_id'] = $usuario['id'];
            $_SESSION['user_name'] = $usuario['nombre'];
            $_SESSION['user_rol'] = $usuario['rol'];
            Auditoria::registrar('inicio_sesion', 'seguridad', 'usuario', (int)$usuario['id'],
                'Inicio de sesión correcto.', ['rol' => $usuario['rol']]);
            header('Location: /home/index');
            exit;
        }

        $usuarioModel->registrarIntento($email, $ip, false);
        usleep(random_int(180000, 350000));
        $error = 'No se pudo iniciar sesión. Revise sus datos o contacte al administrador.';
        require_once '../app/views/auth/login.php';
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido');
        }
        Auditoria::registrar('cierre_sesion', 'seguridad', 'usuario', $_SESSION['user_id'] ?? null,
            'Cierre de sesión correcto.');
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: /auth/index');
        exit;
    }
}
