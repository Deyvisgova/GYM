<?php
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Categoria.php';
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../models/Caja.php';
require_once __DIR__ . '/../lib/Auditoria.php';

class PosController {
    private $productoModel;
    private $categoriaModel;
    private $ventaModel;
    private $cajaModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] == 'entrenador') {
            header('Location: /auth/index');
            exit();
        }
        $this->productoModel = new Producto();
        $this->categoriaModel = new Categoria();
        $this->ventaModel = new Venta();
        $this->cajaModel = new Caja();

        // Inicializar carrito si no existe
        if (!isset($_SESSION['pos_cart'])) {
            $_SESSION['pos_cart'] = [];
        }
    }

    // Mostrar interfaz POS
    public function index() {
        // Verificar si hay caja abierta
        $cajaAbierta = $this->cajaModel->obtenerCajaAbierta($_SESSION['user_id']);
        if (!$cajaAbierta) {
            $_SESSION['error_message'] = "Debes abrir caja antes de realizar ventas.";
            header('Location: /caja/index');
            exit();
        }

        $productos = $this->productoModel->obtenerActivos();
        $categorias = $this->categoriaModel->obtenerActivos();
        $carrito = $_SESSION['pos_cart'];
        $totalCarrito = $this->calcularTotalCarrito();

        require_once __DIR__ . '/../views/pos/index.php';
    }

    // Operaciones AJAX para el Carrito
    public function agregarAlCarrito() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $id = $_POST['id'];
            $producto = $this->productoModel->obtenerPorId($id);

            $controlaStock = $producto && (int) ($producto['controla_stock'] ?? 1) === 1;
            $stockVendible = (int)($producto['stock_vendible'] ?? $producto['stock'] ?? 0);
            if ($producto && (!$controlaStock || $stockVendible > 0)) {
                if (isset($_SESSION['pos_cart'][$id])) {
                    // Verificamos si no excede el stock
                    if(!$controlaStock || $_SESSION['pos_cart'][$id]['cantidad'] < $stockVendible) {
                        $_SESSION['pos_cart'][$id]['cantidad']++;
                    } else {
                        echo json_encode(['status' => 'error', 'message' => 'Stock insuficiente']);
                        exit;
                    }
                } else {
                    $_SESSION['pos_cart'][$id] = [
                        'id' => $producto['id'],
                        'nombre' => $producto['nombre'],
                        'precio' => $producto['precio_venta'],
                        'cantidad' => 1,
                        'foto' => $producto['foto'],
                        'controla_stock' => $controlaStock ? 1 : 0,
                        'tipo_item' => $producto['tipo_item'] ?? 'producto'
                    ];
                }
                echo json_encode(['status' => 'success', 'carrito' => $_SESSION['pos_cart'], 'total' => $this->calcularTotalCarrito()]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Producto agotado o no encontrado']);
            }
        }
    }

    public function eliminarDelCarrito() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
            $id = $_POST['id'];
            if (isset($_SESSION['pos_cart'][$id])) {
                unset($_SESSION['pos_cart'][$id]);
                echo json_encode(['status' => 'success', 'carrito' => $_SESSION['pos_cart'], 'total' => $this->calcularTotalCarrito()]);
            } else {
                echo json_encode(['status' => 'error']);
            }
        }
    }

    public function vaciarCarrito() {
        $_SESSION['pos_cart'] = [];
        echo json_encode(['status' => 'success']);
        if(!isset($_POST['ajax'])) {
            header('Location: /pos/index');
        }
    }

    public function actualizarCantidad() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $id = $_POST['id'];
            $cantidad = (int) $_POST['cantidad'];
            
            if($cantidad <= 0) {
                unset($_SESSION['pos_cart'][$id]);
            } else {
                $producto = $this->productoModel->obtenerPorId($id);
                if(!(int) ($producto['controla_stock'] ?? 1) || $cantidad <= (int)($producto['stock_vendible'] ?? $producto['stock'])) {
                    $_SESSION['pos_cart'][$id]['cantidad'] = $cantidad;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Stock insuficiente']);
                    exit;
                }
            }
            echo json_encode(['status' => 'success', 'carrito' => $_SESSION['pos_cart'], 'total' => $this->calcularTotalCarrito()]);
        }
    }

    private function calcularTotalCarrito() {
        $total = 0;
        foreach ($_SESSION['pos_cart'] as $item) {
            $total += $item['precio'] * $item['cantidad'];
        }
        return $total;
    }

    // Procesar la venta final (Checkout)
    public function procesarVenta() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            
            if (empty($_SESSION['pos_cart'])) {
                header('Location: /pos/index?error=carrito_vacio');
                exit();
            }

            $cajaAbierta = $this->cajaModel->obtenerCajaAbierta($_SESSION['user_id']);
            if (!$cajaAbierta) {
                header('Location: /caja/index?error=caja_cerrada');
                exit();
            }

            $socio_id = !empty($_POST['socio_id']) ? $_POST['socio_id'] : null;
            $cliente_id = !empty($_POST['cliente_id']) ? (int) $_POST['cliente_id'] : null;
            $metodo_pago = $_POST['metodo_pago'] ?? 'efectivo';
            if (!in_array($metodo_pago, ['efectivo', 'tarjeta', 'billetera'], true)) {
                $metodo_pago = 'efectivo';
            }
            $descuento   = floatval($_POST['descuento'] ?? 0);
            $totalBruto  = $this->calcularTotalCarrito();
            $total       = max(0, $totalBruto - $descuento);
            
            // Llamar al modelo pasando la caja actual, socio, total y el carrito
            $venta_id = $this->ventaModel->registrarVenta($cajaAbierta['id'], $socio_id, $cliente_id, $total, $metodo_pago, $_SESSION['pos_cart'], $descuento, (int)$_SESSION['user_id']);
            
            if ($venta_id) {
                $itemsAudit = array_map(static fn($item) => [
                    'id' => (int)$item['id'], 'nombre' => $item['nombre'],
                    'cantidad' => (int)$item['cantidad'], 'precio' => (float)$item['precio']
                ], array_values($_SESSION['pos_cart']));
                Auditoria::registrar('venta_registrada', 'ventas', 'venta', $venta_id,
                    'Venta registrada por S/' . number_format($total, 2) . ' mediante ' . $metodo_pago . '.', [
                        'caja_id' => (int)$cajaAbierta['id'], 'total_bruto' => $totalBruto,
                        'descuento' => $descuento, 'total' => $total, 'metodo_pago' => $metodo_pago,
                        'socio_id' => $socio_id, 'cliente_id' => $cliente_id, 'items' => $itemsAudit,
                    ]);
                // Venta exitosa, limpiar carrito
                $_SESSION['pos_cart'] = [];
                // Redirigir a impresión de comprobante o mensaje de éxito
                header('Location: /ticket/ver/' . $venta_id);
                exit();
            } else {
                header('Location: /pos/index?error=error_procesar');
                exit();
            }
        }
    }

    // Vista de Historial de Ventas
    public function historial() {
        $desde = $_GET['desde'] ?? date('Y-m-d');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) || $desde > $hasta) {
            $desde = $hasta = date('Y-m-d');
        }
        $busqueda = mb_substr(trim($_GET['busqueda'] ?? ''), 0, 80);
        $esAdmin = ($_SESSION['user_rol'] ?? '') === 'admin';
        $vendedorId = $esAdmin ? (int) ($_GET['vendedor_id'] ?? 0) : (int) $_SESSION['user_id'];
        $vendedorId = $vendedorId ?: null;

        $ventas = $this->ventaModel->obtenerHistorialFiltrado($desde, $hasta, $busqueda, $vendedorId);
        $vendedores = $esAdmin ? $this->ventaModel->obtenerVendedoresConVentas() : [];

        $totalVentas  = array_sum(array_column($ventas, 'total'));
        $cantVentas   = count($ventas);
        $totalesMetodo = ['efectivo' => 0.0, 'tarjeta' => 0.0, 'billetera' => 0.0];
        foreach ($ventas as $venta) {
            if (isset($totalesMetodo[$venta['metodo_pago']])) {
                $totalesMetodo[$venta['metodo_pago']] += (float) $venta['total'];
            }
        }

        require_once __DIR__ . '/../views/pos/historial.php';
    }

    // AJAX: detalle de una venta
    public function detalleVenta($venta_id) {
        header('Content-Type: application/json');
        $esAdmin = ($_SESSION['user_rol'] ?? '') === 'admin';
        if (!$esAdmin && !$this->ventaModel->perteneceAUsuario($venta_id, $_SESSION['user_id'])) {
            http_response_code(403);
            echo json_encode(['error' => 'No autorizado']);
            exit;
        }
        $detalle = $this->ventaModel->obtenerDetalle($venta_id);
        echo json_encode($detalle);
        exit;
    }
}
