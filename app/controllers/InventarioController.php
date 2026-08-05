<?php
require_once __DIR__ . '/../models/Categoria.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/Auditoria.php';

class InventarioController {
    private $categoriaModel;
    private $productoModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        Auth::requerirRol(['admin']);
        $this->categoriaModel = new Categoria();
        $this->productoModel = new Producto();
    }

    /* ==============================================
             GESTIÓN DE CATEGORÍAS
       ============================================== */
    public function categorias() {
        $categorias = $this->categoriaModel->obtenerTodos();
        require_once __DIR__ . '/../views/inventario/categorias.php';
    }

    public function guardarCategoria() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $nombre = trim($_POST['nombre']);
            
            if(empty($nombre)) {
                // Manejo de error básico
                header('Location: /inventario/categorias?error=vacío');
                exit();
            }

            if(isset($_POST['id']) && !empty($_POST['id'])) {
                // Editar
                $this->categoriaModel->actualizar($_POST['id'], $nombre);
            } else {
                // Nuevo
                $this->categoriaModel->agregar($nombre);
            }
            
            header('Location: /inventario/categorias?success=1');
            exit();
        }
    }

    public function cambiarEstadoCategoria($id, $estado = 'inactivo') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido'); }
        if ($this->categoriaModel->cambiarEstado($id, $estado)) {
            Auditoria::registrar('categoria_estado_cambiado', 'inventario', 'categoria', (int)$id,
                'Estado de la categoría cambiado a ' . $estado . '.', ['estado' => $estado]);
        }
        header('Location: /inventario/categorias');
        exit();
    }

    public function guardarCategoriaAjax() {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
            exit;
        }

        $nombre = trim($_POST['nombre'] ?? '');
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Ingrese un nombre válido.']);
            exit;
        }

        $existente = $this->categoriaModel->obtenerPorNombre($nombre);
        if ($existente) {
            echo json_encode(['success' => true, 'data' => [
                'id' => (int) $existente['id'],
                'nombre' => $existente['nombre'],
            ]], JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $id = $this->categoriaModel->agregar($nombre);
            echo json_encode(['success' => true, 'data' => ['id' => $id, 'nombre' => $nombre]], JSON_UNESCAPED_UNICODE);
        } catch (PDOException $exception) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo guardar la categoría.']);
        }
        exit;
    }

    /* ==============================================
             GESTIÓN DE PRODUCTOS
       ============================================== */
    public function productos() {
        $productos = $this->productoModel->obtenerTodos();
        $categorias = $this->categoriaModel->obtenerActivos();
        $resumenInventario = $this->productoModel->resumenInteligente();
        $movimientosInventario = $this->productoModel->obtenerMovimientos();
        $lotesAlerta = $this->productoModel->obtenerLotesAlerta();
        require_once __DIR__ . '/../views/inventario/productos.php';
    }

    public function guardarProducto() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $datos = [
                'id' => $_POST['id'] ?? null,
                'categoria_id' => $_POST['categoria_id'],
                'codigo' => trim($_POST['codigo']),
                'nombre' => trim($_POST['nombre']),
                'tipo_item' => ($_POST['tipo_item'] ?? 'producto') === 'servicio' ? 'servicio' : 'producto',
                'controla_stock' => !empty($_POST['controla_stock']) ? 1 : 0,
                'afectacion_igv' => in_array($_POST['afectacion_igv'] ?? '', ['10','20','30'], true) ? $_POST['afectacion_igv'] : '10',
                'unidad_medida_sunat' => preg_match('/^[A-Z0-9]{3}$/', $_POST['unidad_medida_sunat'] ?? '') ? $_POST['unidad_medida_sunat'] : 'NIU',
                'codigo_sunat' => mb_substr(trim($_POST['codigo_sunat'] ?? ''), 0, 20) ?: null,
                'precio_incluye_igv' => 1,
                'precio_compra' => $_POST['precio_compra'] ?: 0,
                'precio_venta' => $_POST['precio_venta'],
                'stock' => max(0, (int)($_POST['stock'] ?? 0)),
                'stock_minimo' => max(0, (int)($_POST['stock_minimo'] ?? 5)),
                'foto' => ''
            ];
            if (!$datos['controla_stock']) {
                $datos['stock'] = 0;
                $datos['stock_minimo'] = 0;
            }

            // Manejo de la imagen (Foto)
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['foto']['tmp_name'];
                $fileName = $_FILES['foto']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowedfileExtensions = ['jpg', 'jpeg', 'png', 'webp'];

                if (in_array($fileExtension, $allowedfileExtensions)) {
                    // Generar un nombre único
                    $newFileName = 'prod_' . time() . '_' . rand(100, 999) . '.' . $fileExtension;
                    // Ruta de subida
                    $uploadFileDir = __DIR__ . '/../../public/img/productos/';
                    
                    // Asegurar que el directorio existe
                    if (!is_dir($uploadFileDir)) {
                        mkdir($uploadFileDir, 0755, true);
                    }

                    $dest_path = $uploadFileDir . $newFileName;

                    if(move_uploaded_file($fileTmpPath, $dest_path)) {
                        $datos['foto'] = $newFileName;
                    }
                }
            }

            if(!empty($datos['id'])) {
                // Editar
                $this->productoModel->actualizar($datos);
            } else {
                $productoId = $this->productoModel->agregar($datos);
                if ($productoId && $datos['controla_stock'] && $datos['stock'] > 0) {
                    $this->productoModel->ajustarStock($productoId, $datos['stock'], 'sumar', 'Stock inicial',
                        trim($_POST['lote'] ?? ''), trim($_POST['fecha_vencimiento'] ?? ''), (int)$_SESSION['user_id']);
                }
                Auditoria::registrar('producto_creado', 'inventario', 'producto', $productoId,
                    'Producto creado: ' . $datos['nombre'] . '.', ['stock_inicial'=>$datos['stock'],'stock_minimo'=>$datos['stock_minimo']]);
            }
            
            header('Location: /inventario/productos?success=1');
            exit();
        }
    }

    public function cambiarEstadoProducto($id, $estado = 'inactivo') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido'); }
        if ($this->productoModel->cambiarEstado($id, $estado)) {
            Auditoria::registrar('producto_estado_cambiado', 'inventario', 'producto', (int)$id,
                'Estado del producto o servicio cambiado a ' . $estado . '.', ['estado' => $estado]);
        }
        header('Location: /inventario/productos');
        exit();
    }

    public function ajusteStock() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $id = (int)($_POST['producto_id'] ?? 0);
            $cantidad = max(0,(int)($_POST['cantidad'] ?? 0));
            $operacion = $_POST['operacion'] ?? '';
            $motivo = mb_substr(trim($_POST['motivo'] ?? ''),0,255);
            if(!$id||!$cantidad||$motivo===''||!in_array($operacion,['sumar','restar'],true)){header('Location: /inventario/productos?error=ajuste');exit;}
            $resultado=$this->productoModel->ajustarStock($id,$cantidad,$operacion,$motivo,trim($_POST['lote']??''),trim($_POST['fecha_vencimiento']??''),(int)$_SESSION['user_id']);
            if(!empty($resultado['ok'])){
                Auditoria::registrar('stock_ajustado', 'inventario', 'producto', $id,
                    'Stock ajustado manualmente: ' . $operacion . ' ' . $cantidad . ' unidades. Motivo: '.$motivo.'.', array_merge($resultado,['operacion'=>$operacion,'cantidad'=>$cantidad,'motivo'=>$motivo]));
                header('Location: /inventario/productos?success=stock');
            }else header('Location: /inventario/productos?error='.urlencode($resultado['error']??'ajuste'));
            exit();
        }
    }
}
