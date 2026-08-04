<?php
require_once '../app/models/Caja.php';
require_once '../app/models/Configuracion.php';
require_once '../app/lib/Auditoria.php';

class CajaController {

    private function verificarAuth() {
        // 1. Verificar Login
        if (!isset($_SESSION['user_id'])) {
            header('Location: /auth/index');
            exit;
        }
        // 2. SEGURIDAD: Si es entrenador, lo expulsamos
        if ($_SESSION['user_rol'] == 'entrenador') {
            header('Location: /home/index');
            exit;
        }
    }

    public function index() {
        $this->verificarAuth();
        
        $cajaModel = new Caja();
        $usuario_id = $_SESSION['user_id'];
        
        // Obtenemos la moneda
        $config = Configuracion::getInfo();
        
        $cajaAbierta = $cajaModel->obtenerCajaAbierta($usuario_id);

        if ($cajaAbierta) {
            // Pantalla de Cierre
            $totales = $cajaModel->obtenerTotalesCaja($cajaAbierta['id']);
            
            $monto_inicial = $cajaAbierta['monto_inicial'];
            $total_ventas = $totales['ingresos'];
            $total_gastos = $totales['gastos'];
            $saldo_esperado = $monto_inicial + $totales['efectivo'] - $total_gastos;

            require_once '../app/views/caja/cierre.php';
        } else {
            // Pantalla de Apertura
            $historial = $cajaModel->historial();
            require_once '../app/views/caja/apertura.php';
        }
    }

    public function abrir() {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $monto = $_POST['monto_inicial'];
            $cajaModel = new Caja();
            if ($cajaModel->abrir($_SESSION['user_id'], $monto)) {
                $caja = $cajaModel->obtenerCajaAbierta($_SESSION['user_id']);
                Auditoria::registrar('caja_abierta', 'caja', 'caja', $caja['id'] ?? null,
                    'Caja abierta con una base inicial de S/' . number_format((float)$monto, 2) . '.',
                    ['monto_inicial' => (float)$monto]);
                header('Location: /caja/index');
            }
        }
    }

    public function cerrar() {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $caja_id = $_POST['caja_id'];
            $monto_fisico = $_POST['monto_fisico'];
            
            $cajaModel = new Caja();
            $cajaAbierta = $cajaModel->obtenerCajaAbierta($_SESSION['user_id']);
            if (!$cajaAbierta || (int) $cajaAbierta['id'] !== (int) $caja_id) {
                header('Location: /caja/index?error=caja_invalida');
                exit;
            }
            $totales = $cajaModel->obtenerTotalesCaja($caja_id);
            $saldo_esperado = (float) $cajaAbierta['monto_inicial'] + $totales['efectivo'] - $totales['gastos'];
            $diferencia = $monto_fisico - $saldo_esperado;

            if ($cajaModel->cerrar($caja_id, $monto_fisico, $totales, $diferencia)) {
                Auditoria::registrar('caja_cerrada', 'caja', 'caja', (int)$caja_id,
                    'Caja cerrada con una diferencia de S/' . number_format((float)$diferencia, 2) . '.', [
                        'monto_fisico' => (float)$monto_fisico, 'saldo_esperado' => $saldo_esperado,
                        'diferencia' => (float)$diferencia, 'totales' => $totales,
                    ]);
                header('Location: /caja/index?msg=cerrado');
            }
        }
    }
}
