<?php

require_once __DIR__ . '/../models/AvisoWhatsApp.php';

class NotificacionesController
{
    private AvisoWhatsApp $avisos;

    public function __construct()
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') === 'entrenador') {
            header('Location: /auth/index');
            exit;
        }
        $this->avisos = new AvisoWhatsApp();
    }

    public function index(): void
    {
        $this->avisos->generarAvisosDelDia();
        $resumen = $this->avisos->obtenerResumen();
        $listaAvisos = $this->avisos->obtenerAvisos();
        require_once __DIR__ . '/../views/notificaciones/index.php';
    }

    public function procesar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /notificaciones/index');
            exit;
        }
        $this->avisos->generarAvisosDelDia();
        $resultado = $this->avisos->procesarPendientes(50);
        $_SESSION['notif_mensaje'] = [
            'tipo' => $resultado['errores'] > 0 ? 'warning' : 'success',
            'texto' => "Enviados: <strong>{$resultado['enviados']}</strong> · Sin configuración: <strong>{$resultado['sin_configurar']}</strong> · Errores: <strong>{$resultado['errores']}</strong>",
        ];
        header('Location: /notificaciones/index');
        exit;
    }

    public function reintentar($id): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->avisos->reintentar((int)$id);
        }
        header('Location: /notificaciones/index');
        exit;
    }

    public function guardarConfiguracion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->avisos->guardarConfiguracionSocio((int)($_POST['socio_id'] ?? 0), trim($_POST['whatsapp_api_key'] ?? ''));
            $_SESSION['notif_mensaje']=['tipo'=>'success','texto'=>'Configuración automática actualizada.'];
        }
        header('Location: /notificaciones/index');
        exit;
    }
}
