<?php
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/Auditoria.php';
require_once __DIR__ . '/../models/Configuracion.php';

class AuditoriaController
{
    public function index(): void
    {
        Auth::requerirRol(['admin']);
        $desde = $_GET['desde'] ?? date('Y-m-d');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) || $desde > $hasta) {
            $desde = $hasta = date('Y-m-d');
        }
        $filtros = [
            'desde' => $desde,
            'hasta' => $hasta,
            'modulo' => mb_substr(trim($_GET['modulo'] ?? ''), 0, 80),
            'usuario_id' => (int)($_GET['usuario_id'] ?? 0),
            'buscar' => mb_substr(trim($_GET['buscar'] ?? ''), 0, 80),
        ];
        $registros = Auditoria::listar($filtros);
        $opciones = Auditoria::filtros();
        $config = Configuracion::getInfo();
        require_once __DIR__ . '/../views/auditoria/index.php';
    }
}
