<?php

require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../lib/Auditoria.php';

class ClientesController
{
    private Cliente $clienteModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') === 'entrenador') {
            header('Location: /auth/index');
            exit;
        }
        $this->clienteModel = new Cliente();
    }

    public function index(): void
    {
        $clientes = $this->clienteModel->obtenerTodos();
        require_once __DIR__ . '/../views/clientes/index.php';
    }

    public function crear(): void
    {
        require_once __DIR__ . '/../views/clientes/form.php';
    }

    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /clientes/index');
            exit;
        }

        if (!$this->telefonoValido()) {
            header('Location: /clientes/crear?error=telefono');
            exit;
        }
        $datos = $this->validarDatos();
        if ($datos === null) {
            header('Location: /clientes/crear?error=datos');
            exit;
        }

        try {
            $clienteId = $this->clienteModel->guardar($datos + ['origen' => 'manual']);
            $this->clienteModel->actualizar($clienteId, $datos);
            $this->vincularSocioDni($datos, $clienteId);
            header('Location: /clientes/index?success=creado');
        } catch (PDOException $exception) {
            header('Location: /clientes/crear?error=duplicado');
        }
        exit;
    }

    public function editar($id): void
    {
        $cliente = $this->clienteModel->obtenerPorId((int) $id);
        if (!$cliente) {
            header('Location: /clientes/index?error=no_encontrado');
            exit;
        }
        require_once __DIR__ . '/../views/clientes/form.php';
    }

    public function actualizar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /clientes/index');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if (!$this->telefonoValido()) {
            header('Location: /clientes/editar/' . $id . '?error=telefono');
            exit;
        }
        $datos = $this->validarDatos();
        if (!$id || $datos === null) {
            header('Location: /clientes/index?error=datos');
            exit;
        }

        try {
            $this->clienteModel->actualizar($id, $datos);
            $this->vincularSocioDni($datos, $id);
            header('Location: /clientes/index?success=actualizado');
        } catch (PDOException $exception) {
            header('Location: /clientes/editar/' . $id . '?error=duplicado');
        }
        exit;
    }

    public function cambiarEstado($id, $estado): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido'); }
        $estado = $estado === 'activo' ? 'activo' : 'inactivo';
        if ($this->clienteModel->cambiarEstado((int) $id, $estado)) {
            Auditoria::registrar('cliente_estado_cambiado', 'clientes', 'cliente', (int)$id,
                'Estado del cliente cambiado a ' . $estado . '.', ['estado' => $estado]);
        }
        header('Location: /clientes/index?success=estado');
        exit;
    }

    private function validarDatos(): ?array
    {
        $tipo = strtolower(trim($_POST['tipo'] ?? ''));
        $documento = preg_replace('/\D+/', '', $_POST['documento'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $longitud = $tipo === 'dni' ? 8 : ($tipo === 'ruc' ? 11 : 0);

        if (!$longitud || strlen($documento) !== $longitud || $nombre === '') {
            return null;
        }

        return [
            'tipo' => $tipo,
            'documento' => $documento,
            'nombre' => $nombre,
            'direccion' => trim($_POST['direccion'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telefono' => trim($_POST['telefono'] ?? ''),
            'estado' => ($_POST['estado'] ?? 'activo') === 'inactivo' ? 'inactivo' : 'activo',
        ];
    }

    private function vincularSocioDni(array $datos, int $clienteId): void
    {
        if ($datos['tipo'] !== 'dni') {
            return;
        }
        $socio = $this->clienteModel->buscarSocioPorDni($datos['documento']);
        if ($socio) {
            $this->clienteModel->vincularSocio((int) $socio['id'], $clienteId, true);
        }
    }

    private function telefonoValido(): bool
    {
        $telefono = trim($_POST['telefono'] ?? '');
        return $telefono === '' || preg_match('/^\d{9}$/', $telefono) === 1;
    }
}
