<?php
require_once __DIR__ . '/Facturacion.php';
class Venta {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Registra una venta completa en una sola transacción atómica:
     * 1. Inserta la cabecera en `ventas`
     * 2. Inserta cada línea en `detalle_ventas`
     * 3. Reduce el stock de cada producto vendido
     * 4. Suma el total a `cajas.total_ventas`
     */
    public function registrarVenta($caja_id, $socio_id, $cliente_id, $metodo_pago, $carrito, $descuento = 0, $usuarioId = null, $tipoComprobante = 'boleta', $referenciaPago = '', $efectivoRecibido = null, $informacionAdicional = ''): array {
        try {
            $this->conn->beginTransaction();

            $stmtCajaActiva = $this->conn->prepare("SELECT id FROM cajas WHERE id=:id AND usuario_id=:usuario AND estado='abierta' FOR UPDATE");
            $stmtCajaActiva->execute(['id' => $caja_id, 'usuario' => $usuarioId]);
            if (!$stmtCajaActiva->fetchColumn()) throw new RuntimeException('caja_cerrada');

            $stmtRol = $this->conn->prepare('SELECT rol FROM usuarios WHERE id=:id LIMIT 1');
            $stmtRol->execute(['id' => $usuarioId]);
            if ((float)$descuento > 0 && $stmtRol->fetchColumn() !== 'admin') throw new RuntimeException('descuento_no_autorizado');

            if (!in_array($metodo_pago, ['efectivo','tarjeta','billetera'], true)) throw new RuntimeException('metodo_invalido');
            if (!in_array($tipoComprobante, ['nota','boleta','factura'], true)) throw new RuntimeException('comprobante_invalido');
            if ($metodo_pago !== 'efectivo' && trim((string)$referenciaPago) === '') throw new RuntimeException('referencia_requerida');

            $cliente = null;
            if ($cliente_id) {
                $stmtCliente = $this->conn->prepare('SELECT tipo_documento,numero_documento,nombre_razon_social,estado FROM clientes WHERE id=:id LIMIT 1');
                $stmtCliente->execute(['id' => $cliente_id]);
                $cliente = $stmtCliente->fetch(PDO::FETCH_ASSOC);
                if (!$cliente || $cliente['estado'] !== 'activo') throw new RuntimeException('cliente_invalido');
                if ($tipoComprobante === 'factura' && $cliente['tipo_documento'] !== 'ruc') throw new RuntimeException('ruc_requerido');
            } elseif ($tipoComprobante === 'factura') {
                throw new RuntimeException('ruc_requerido');
            }

            $stmtProducto = $this->conn->prepare("SELECT p.id,p.nombre,p.precio_venta,p.stock,p.controla_stock,p.tipo_item,p.afectacion_igv,p.estado,c.estado categoria_estado FROM productos p INNER JOIN categorias c ON c.id=p.categoria_id WHERE p.id=:id FOR UPDATE");
            $itemsValidados = [];
            $subtotalVenta = 0.0;
            foreach ($carrito as $itemCarrito) {
                $cantidad = (int)($itemCarrito['cantidad'] ?? 0);
                $stmtProducto->execute(['id' => (int)($itemCarrito['id'] ?? 0)]);
                $producto = $stmtProducto->fetch(PDO::FETCH_ASSOC);
                if (!$producto || $producto['estado'] !== 'activo' || $producto['categoria_estado'] !== 'activo' || $cantidad < 1) {
                    throw new RuntimeException('producto_no_disponible');
                }
                $precio = round((float)$producto['precio_venta'], 2);
                $linea = round($precio * $cantidad, 2);
                $subtotalVenta += $linea;
                $itemsValidados[] = $producto + ['cantidad' => $cantidad, 'precio' => $precio, 'subtotal' => $linea];
            }
            $subtotalVenta = round($subtotalVenta, 2);
            $descuento = round((float)$descuento, 2);
            if ($descuento < 0 || $descuento > $subtotalVenta) throw new RuntimeException('descuento_invalido');
            $total = round($subtotalVenta - $descuento, 2);
            if ($tipoComprobante === 'boleta' && $total > 700.00) {
                $dniValido = $cliente
                    && $cliente['estado'] === 'activo'
                    && $cliente['tipo_documento'] === 'dni'
                    && preg_match('/^\d{8}$/', (string)$cliente['numero_documento'])
                    && trim((string)$cliente['nombre_razon_social']) !== '';
                if (!$dniValido) throw new RuntimeException('dni_requerido_boleta');
            }
            if ($metodo_pago === 'efectivo' && ($efectivoRecibido === null || (float)$efectivoRecibido < $total)) throw new RuntimeException('efectivo_insuficiente');
            $efectivoRecibido = $metodo_pago === 'efectivo' ? round((float)$efectivoRecibido, 2) : null;
            $vuelto = $metodo_pago === 'efectivo' ? round($efectivoRecibido - $total, 2) : null;

            // 1. Cabecera de venta
            $stmt = $this->conn->prepare("INSERT INTO ventas (caja_id,socio_id,cliente_id,total,descuento,metodo_pago,tipo_comprobante,referencia_pago,informacion_adicional,efectivo_recibido,vuelto)
                                          VALUES (:caja_id,:socio_id,:cliente_id,:total,:descuento,:metodo_pago,:tipo_comprobante,:referencia_pago,:informacion_adicional,:efectivo_recibido,:vuelto)");
            $stmt->bindParam(':caja_id',     $caja_id,    PDO::PARAM_INT);
            $stmt->bindValue(':socio_id',    $socio_id ?: null, PDO::PARAM_INT);
            $stmt->bindValue(':cliente_id',  $cliente_id ?: null, PDO::PARAM_INT);
            $stmt->bindParam(':total',       $total);
            $stmt->bindParam(':descuento',   $descuento);
            $stmt->bindParam(':metodo_pago', $metodo_pago);
            $stmt->bindParam(':tipo_comprobante', $tipoComprobante);
            $stmt->bindValue(':referencia_pago', $referenciaPago ?: null);
            $stmt->bindValue(':informacion_adicional', trim((string)$informacionAdicional) ?: null);
            $stmt->bindValue(':efectivo_recibido', $efectivoRecibido);
            $stmt->bindValue(':vuelto', $vuelto);
            $stmt->execute();
            $venta_id = $this->conn->lastInsertId();

            // 2 & 3. Detalles y descuento de stock
            $stmtDetalle = $this->conn->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal) 
                                                  VALUES (:venta_id, :producto_id, :cantidad, :precio_unitario, :subtotal)");
            $stmtStockActual = $this->conn->prepare("SELECT p.stock,GREATEST(0,p.stock-COALESCE((SELECT SUM(l.cantidad_actual) FROM inventario_lotes l WHERE l.producto_id=p.id AND l.cantidad_actual>0 AND l.fecha_vencimiento<CURDATE()),0)) disponible FROM productos p WHERE p.id=:producto_id FOR UPDATE");
            $stmtStock = $this->conn->prepare("UPDATE productos SET stock=:stock WHERE id=:producto_id");
            $stmtMovimiento = $this->conn->prepare("INSERT INTO movimientos_inventario(producto_id,usuario_id,tipo,cantidad,stock_anterior,stock_nuevo,motivo,referencia_tipo,referencia_id) VALUES(:producto,:usuario,'venta',:cantidad,:anterior,:nuevo,'Salida automática por venta','venta',:venta)");
            
            foreach ($itemsValidados as $item) {
                $subtotal = $item['subtotal'];
                
                $stmtDetalle->bindParam(':venta_id',       $venta_id,        PDO::PARAM_INT);
                $stmtDetalle->bindParam(':producto_id',    $item['id'],      PDO::PARAM_INT);
                $stmtDetalle->bindParam(':cantidad',       $item['cantidad'],PDO::PARAM_INT);
                $stmtDetalle->bindParam(':precio_unitario',$item['precio']);
                $stmtDetalle->bindParam(':subtotal',       $subtotal);
                $stmtDetalle->execute();

                if ((int) $item['controla_stock'] === 1) {
                    $stmtStockActual->execute(['producto_id'=>$item['id']]);
                    $stockInfo=$stmtStockActual->fetch(PDO::FETCH_ASSOC);$stockAnterior=(int)$stockInfo['stock'];
                    if((int)$stockInfo['disponible']<(int)$item['cantidad']) throw new RuntimeException('stock_insuficiente');
                    $stockNuevo=$stockAnterior-(int)$item['cantidad'];
                    if($stockNuevo<0) throw new RuntimeException('stock_insuficiente');
                    $stmtStock->execute(['stock'=>$stockNuevo,'producto_id'=>$item['id']]);
                    $stmtMovimiento->execute(['producto'=>$item['id'],'usuario'=>$usuarioId?:null,'cantidad'=>$item['cantidad'],'anterior'=>$stockAnterior,'nuevo'=>$stockNuevo,'venta'=>$venta_id]);
                    $this->descontarLotes((int)$item['id'],(int)$item['cantidad']);
                }
            }

            // 4. Sumar al total_ventas de la caja activa
            $stmtCaja = $this->conn->prepare("UPDATE cajas SET total_ventas = total_ventas + :total WHERE id = :caja_id");
            $stmtCaja->bindParam(':total',   $total);
            $stmtCaja->bindParam(':caja_id', $caja_id, PDO::PARAM_INT);
            $stmtCaja->execute();

            $comprobante = Facturacion::registrarVentaPos($this->conn,(int)$venta_id,$tipoComprobante,(int)$cliente_id,(int)$usuarioId,$itemsValidados,(float)$descuento,(float)$total);

            $this->conn->commit();
            $itemsAuditoria = array_map(static fn(array $item): array => [
                'id' => (int)$item['id'], 'nombre' => $item['nombre'], 'cantidad' => (int)$item['cantidad'], 'precio' => (float)$item['precio'],
            ], $itemsValidados);
            return ['ok' => true, 'venta_id' => (int)$venta_id, 'subtotal' => $subtotalVenta, 'total' => $total, 'vuelto' => $vuelto, 'items' => $itemsAuditoria, 'comprobante' => $comprobante];

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            error_log('Venta POS fallida: ' . $e->getMessage());
            $permitidos = ['caja_cerrada','descuento_no_autorizado','metodo_invalido','comprobante_invalido','referencia_requerida','cliente_invalido','ruc_requerido','dni_requerido_boleta','producto_no_disponible','descuento_invalido','efectivo_insuficiente','stock_insuficiente','serie_no_configurada'];
            $error = in_array($e->getMessage(), $permitidos, true) ? $e->getMessage() : 'error_procesar';
            return ['ok' => false, 'error' => $error];
        }
    }

    private function descontarLotes(int $productoId,int $cantidad): void {
        $stmt=$this->conn->prepare("SELECT id,cantidad_actual FROM inventario_lotes WHERE producto_id=:id AND cantidad_actual>0 AND (fecha_vencimiento IS NULL OR fecha_vencimiento>=CURDATE()) ORDER BY fecha_vencimiento IS NULL,fecha_vencimiento,id FOR UPDATE");
        $stmt->execute(['id'=>$productoId]);$pendiente=$cantidad;
        foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $lote){if($pendiente<=0)break;$usar=min($pendiente,(int)$lote['cantidad_actual']);$this->conn->prepare("UPDATE inventario_lotes SET cantidad_actual=cantidad_actual-:usar WHERE id=:id")->execute(['usar'=>$usar,'id'=>$lote['id']]);$pendiente-=$usar;}
    }

    // Historial filtrable con socios y cajero
    public function obtenerHistorialFiltrado($desde, $hasta, $busqueda = '', $usuarioId = null) {
        $sql = "SELECT v.id, v.fecha, v.total, v.descuento, v.metodo_pago, v.tipo_comprobante, v.referencia_pago,
                       c.usuario_id, u.nombre as cajero,
                       COALESCE(cl.nombre_razon_social, s.nombre, 'Cliente General') as cliente
                FROM ventas v
                INNER JOIN cajas c ON v.caja_id = c.id
                INNER JOIN usuarios u ON c.usuario_id = u.id
                LEFT JOIN socios s ON v.socio_id = s.id
                LEFT JOIN clientes cl ON v.cliente_id = cl.id
                WHERE DATE(v.fecha) BETWEEN :desde AND :hasta";
        if ($usuarioId) {
            $sql .= " AND c.usuario_id = :usuario_id";
        }
        if (!empty($busqueda)) {
            $sql .= " AND (s.nombre LIKE :busqueda OR cl.nombre_razon_social LIKE :busqueda2 OR cl.numero_documento LIKE :busqueda3 OR u.nombre LIKE :busqueda4)";
        }
        $sql .= " ORDER BY v.fecha DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':desde', $desde);
        $stmt->bindParam(':hasta', $hasta);
        if ($usuarioId) {
            $stmt->bindValue(':usuario_id', (int) $usuarioId, PDO::PARAM_INT);
        }
        if (!empty($busqueda)) {
            $like = '%' . $busqueda . '%';
            $stmt->bindParam(':busqueda', $like);
            $stmt->bindParam(':busqueda2', $like);
            $stmt->bindParam(':busqueda3', $like);
            $stmt->bindParam(':busqueda4', $like);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerVendedoresConVentas() {
        $stmt = $this->conn->query(
            "SELECT DISTINCT u.id, u.nombre
             FROM usuarios u
             INNER JOIN cajas c ON c.usuario_id = u.id
             INNER JOIN ventas v ON v.caja_id = c.id
             ORDER BY u.nombre"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function perteneceAUsuario($ventaId, $usuarioId) {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM ventas v
             INNER JOIN cajas c ON c.id = v.caja_id
             WHERE v.id = :venta_id AND c.usuario_id = :usuario_id"
        );
        $stmt->execute(['venta_id' => (int) $ventaId, 'usuario_id' => (int) $usuarioId]);
        return (bool) $stmt->fetchColumn();
    }

    // Detalle de ítems de una venta
    public function obtenerDetalle($venta_id) {
        $stmt = $this->conn->prepare(
            "SELECT dv.cantidad, dv.precio_unitario, dv.subtotal, p.nombre
             FROM detalle_ventas dv
             INNER JOIN productos p ON dv.producto_id = p.id
             WHERE dv.venta_id = :id"
        );
        $stmt->bindParam(':id', $venta_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener historial resumido de ventas por fecha
    public function obtenerHistorial($limite = 50) {
        $stmt = $this->conn->prepare("SELECT v.*, u.nombre as cajero 
                                      FROM ventas v 
                                      INNER JOIN cajas c ON v.caja_id = c.id 
                                      INNER JOIN usuarios u ON c.usuario_id = u.id 
                                      ORDER BY v.fecha DESC LIMIT :limite");
        $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
