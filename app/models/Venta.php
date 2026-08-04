<?php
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
    public function registrarVenta($caja_id, $socio_id, $cliente_id, $total, $metodo_pago, $carrito, $descuento = 0, $usuarioId = null) {
        try {
            $this->conn->beginTransaction();

            // 1. Cabecera de venta
            $stmt = $this->conn->prepare("INSERT INTO ventas (caja_id, socio_id, cliente_id, total, descuento, metodo_pago) 
                                          VALUES (:caja_id, :socio_id, :cliente_id, :total, :descuento, :metodo_pago)");
            $stmt->bindParam(':caja_id',     $caja_id,    PDO::PARAM_INT);
            $stmt->bindValue(':socio_id',    $socio_id ?: null, PDO::PARAM_INT);
            $stmt->bindValue(':cliente_id',  $cliente_id ?: null, PDO::PARAM_INT);
            $stmt->bindParam(':total',       $total);
            $stmt->bindParam(':descuento',   $descuento);
            $stmt->bindParam(':metodo_pago', $metodo_pago);
            $stmt->execute();
            $venta_id = $this->conn->lastInsertId();

            // 2 & 3. Detalles y descuento de stock
            $stmtDetalle = $this->conn->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal) 
                                                  VALUES (:venta_id, :producto_id, :cantidad, :precio_unitario, :subtotal)");
            $stmtStockActual = $this->conn->prepare("SELECT p.stock,GREATEST(0,p.stock-COALESCE((SELECT SUM(l.cantidad_actual) FROM inventario_lotes l WHERE l.producto_id=p.id AND l.cantidad_actual>0 AND l.fecha_vencimiento<CURDATE()),0)) disponible FROM productos p WHERE p.id=:producto_id FOR UPDATE");
            $stmtStock = $this->conn->prepare("UPDATE productos SET stock=:stock WHERE id=:producto_id");
            $stmtMovimiento = $this->conn->prepare("INSERT INTO movimientos_inventario(producto_id,usuario_id,tipo,cantidad,stock_anterior,stock_nuevo,motivo,referencia_tipo,referencia_id) VALUES(:producto,:usuario,'venta',:cantidad,:anterior,:nuevo,'Salida automática por venta','venta',:venta)");
            
            foreach ($carrito as $item) {
                $subtotal = $item['precio'] * $item['cantidad'];
                
                $stmtDetalle->bindParam(':venta_id',       $venta_id,        PDO::PARAM_INT);
                $stmtDetalle->bindParam(':producto_id',    $item['id'],      PDO::PARAM_INT);
                $stmtDetalle->bindParam(':cantidad',       $item['cantidad'],PDO::PARAM_INT);
                $stmtDetalle->bindParam(':precio_unitario',$item['precio']);
                $stmtDetalle->bindParam(':subtotal',       $subtotal);
                $stmtDetalle->execute();

                if ((int) ($item['controla_stock'] ?? 1) === 1) {
                    $stmtStockActual->execute(['producto_id'=>$item['id']]);
                    $stockInfo=$stmtStockActual->fetch(PDO::FETCH_ASSOC);$stockAnterior=(int)$stockInfo['stock'];
                    if((int)$stockInfo['disponible']<(int)$item['cantidad']) throw new RuntimeException('Stock vendible insuficiente');
                    $stockNuevo=$stockAnterior-(int)$item['cantidad'];
                    if($stockNuevo<0) throw new RuntimeException('Stock insuficiente');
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

            $this->conn->commit();
            return $venta_id;

        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    private function descontarLotes(int $productoId,int $cantidad): void {
        $stmt=$this->conn->prepare("SELECT id,cantidad_actual FROM inventario_lotes WHERE producto_id=:id AND cantidad_actual>0 AND (fecha_vencimiento IS NULL OR fecha_vencimiento>=CURDATE()) ORDER BY fecha_vencimiento IS NULL,fecha_vencimiento,id FOR UPDATE");
        $stmt->execute(['id'=>$productoId]);$pendiente=$cantidad;
        foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $lote){if($pendiente<=0)break;$usar=min($pendiente,(int)$lote['cantidad_actual']);$this->conn->prepare("UPDATE inventario_lotes SET cantidad_actual=cantidad_actual-:usar WHERE id=:id")->execute(['usar'=>$usar,'id'=>$lote['id']]);$pendiente-=$usar;}
    }

    // Historial filtrable con socios y cajero
    public function obtenerHistorialFiltrado($desde, $hasta, $busqueda = '', $usuarioId = null) {
        $sql = "SELECT v.id, v.fecha, v.total, v.descuento, v.metodo_pago,
                       c.usuario_id, u.nombre as cajero,
                       IFNULL(s.nombre, 'Cliente General') as cliente
                FROM ventas v
                INNER JOIN cajas c ON v.caja_id = c.id
                INNER JOIN usuarios u ON c.usuario_id = u.id
                LEFT JOIN socios s ON v.socio_id = s.id
                WHERE DATE(v.fecha) BETWEEN :desde AND :hasta";
        if ($usuarioId) {
            $sql .= " AND c.usuario_id = :usuario_id";
        }
        if (!empty($busqueda)) {
            $sql .= " AND (s.nombre LIKE :busqueda OR u.nombre LIKE :busqueda2)";
        }
        $sql .= " ORDER BY v.fecha DESC LIMIT 200";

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
