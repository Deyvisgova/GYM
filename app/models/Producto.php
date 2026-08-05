<?php
class Producto {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function obtenerTodos() {
        $stmt = $this->conn->prepare("SELECT p.*, c.nombre as categoria_nombre,
                                      (SELECT MIN(l.fecha_vencimiento) FROM inventario_lotes l WHERE l.producto_id=p.id AND l.cantidad_actual>0 AND l.fecha_vencimiento IS NOT NULL) AS proximo_vencimiento
                                      FROM productos p 
                                      INNER JOIN categorias c ON p.categoria_id = c.id 
                                      ORDER BY p.nombre ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerActivos() {
        $stmt = $this->conn->prepare("SELECT p.*, c.nombre as categoria_nombre,
                                      GREATEST(0,p.stock-COALESCE((SELECT SUM(l.cantidad_actual) FROM inventario_lotes l WHERE l.producto_id=p.id AND l.cantidad_actual>0 AND l.fecha_vencimiento<CURDATE()),0)) AS stock_vendible
                                      FROM productos p 
                                      INNER JOIN categorias c ON p.categoria_id = c.id 
                                      WHERE p.estado = 'activo' AND c.estado = 'activo'
                                      ORDER BY p.nombre ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $stmt = $this->conn->prepare("SELECT p.*,GREATEST(0,p.stock-COALESCE((SELECT SUM(l.cantidad_actual) FROM inventario_lotes l WHERE l.producto_id=p.id AND l.cantidad_actual>0 AND l.fecha_vencimiento<CURDATE()),0)) AS stock_vendible FROM productos p WHERE p.id = :id LIMIT 1");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function agregar($datos) {
        $stmt = $this->conn->prepare("INSERT INTO productos (categoria_id,codigo,nombre,tipo_item,controla_stock,afectacion_igv,unidad_medida_sunat,codigo_sunat,precio_incluye_igv,precio_compra,precio_venta,stock,stock_minimo,foto,estado)
                                      VALUES (:categoria_id,:codigo,:nombre,:tipo_item,:controla_stock,:afectacion_igv,:unidad_medida_sunat,:codigo_sunat,:precio_incluye_igv,:precio_compra,:precio_venta,0,:stock_minimo,:foto,'activo')");
        $stmt->bindParam(':categoria_id', $datos['categoria_id']);
        $stmt->bindParam(':codigo',       $datos['codigo']);
        $stmt->bindParam(':nombre',       $datos['nombre']);
        $stmt->bindParam(':tipo_item',    $datos['tipo_item']);
        $stmt->bindParam(':controla_stock',$datos['controla_stock']);
        $stmt->bindParam(':afectacion_igv',$datos['afectacion_igv']);
        $stmt->bindParam(':unidad_medida_sunat',$datos['unidad_medida_sunat']);
        $stmt->bindParam(':codigo_sunat',$datos['codigo_sunat']);
        $stmt->bindParam(':precio_incluye_igv',$datos['precio_incluye_igv']);
        $stmt->bindParam(':precio_compra',$datos['precio_compra']);
        $stmt->bindParam(':precio_venta', $datos['precio_venta']);
        $stmt->bindParam(':stock_minimo', $datos['stock_minimo']);
        $stmt->bindParam(':foto',         $datos['foto']);
        $stmt->execute();
        return (int)$this->conn->lastInsertId();
    }

    public function actualizar($datos) {
        if (!empty($datos['foto'])) {
            $stmt = $this->conn->prepare("UPDATE productos SET categoria_id=:categoria_id,codigo=:codigo,nombre=:nombre,tipo_item=:tipo_item,controla_stock=:controla_stock,afectacion_igv=:afectacion_igv,unidad_medida_sunat=:unidad_medida_sunat,codigo_sunat=:codigo_sunat,precio_incluye_igv=:precio_incluye_igv,
                                          precio_compra = :precio_compra, precio_venta = :precio_venta, stock_minimo = :stock_minimo, foto = :foto 
                                          WHERE id = :id");
            $stmt->bindParam(':foto', $datos['foto']);
        } else {
            $stmt = $this->conn->prepare("UPDATE productos SET categoria_id=:categoria_id,codigo=:codigo,nombre=:nombre,tipo_item=:tipo_item,controla_stock=:controla_stock,afectacion_igv=:afectacion_igv,unidad_medida_sunat=:unidad_medida_sunat,codigo_sunat=:codigo_sunat,precio_incluye_igv=:precio_incluye_igv,
                                          precio_compra = :precio_compra, precio_venta = :precio_venta, stock_minimo = :stock_minimo 
                                          WHERE id = :id");
        }
        $stmt->bindParam(':id',           $datos['id']);
        $stmt->bindParam(':categoria_id', $datos['categoria_id']);
        $stmt->bindParam(':codigo',       $datos['codigo']);
        $stmt->bindParam(':nombre',       $datos['nombre']);
        $stmt->bindParam(':tipo_item',    $datos['tipo_item']);
        $stmt->bindParam(':controla_stock',$datos['controla_stock']);
        $stmt->bindParam(':afectacion_igv',$datos['afectacion_igv']);
        $stmt->bindParam(':unidad_medida_sunat',$datos['unidad_medida_sunat']);
        $stmt->bindParam(':codigo_sunat',$datos['codigo_sunat']);
        $stmt->bindParam(':precio_incluye_igv',$datos['precio_incluye_igv']);
        $stmt->bindParam(':precio_compra',$datos['precio_compra']);
        $stmt->bindParam(':precio_venta', $datos['precio_venta']);
        $stmt->bindParam(':stock_minimo', $datos['stock_minimo']);
        return $stmt->execute();
    }

    public function cambiarEstado($id, $estado) {
        $stmt = $this->conn->prepare("UPDATE productos SET estado = :estado WHERE id = :id");
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function ajustarStock(int $id, int $cantidad, string $operacion, string $motivo, ?string $lote, ?string $vencimiento, int $usuarioId): array {
        if ($cantidad < 1 || !in_array($operacion, ['sumar','restar'], true)) return ['ok'=>false,'error'=>'datos'];
        try {
            $this->conn->beginTransaction();
            $stmt=$this->conn->prepare("SELECT stock,controla_stock FROM productos WHERE id=:id FOR UPDATE");
            $stmt->execute(['id'=>$id]); $producto=$stmt->fetch(PDO::FETCH_ASSOC);
            if(!$producto || !(int)$producto['controla_stock']) throw new RuntimeException('producto');
            $anterior=(int)$producto['stock']; $nuevo=$operacion==='sumar'?$anterior+$cantidad:$anterior-$cantidad;
            if($nuevo<0){$this->conn->rollBack();return ['ok'=>false,'error'=>'stock_insuficiente'];}
            $this->conn->prepare("UPDATE productos SET stock=:stock WHERE id=:id")->execute(['stock'=>$nuevo,'id'=>$id]);
            $codigoLote=null; $fechaMovimiento=null;
            if($operacion==='sumar'){
                $codigoLote=trim((string)$lote) ?: 'LOTE-'.date('Ymd-His');
                $fecha=$vencimiento && preg_match('/^\d{4}-\d{2}-\d{2}$/',$vencimiento)?$vencimiento:null; $fechaMovimiento=$fecha;
                $this->conn->prepare("INSERT INTO inventario_lotes(producto_id,codigo_lote,fecha_vencimiento,cantidad_inicial,cantidad_actual) VALUES(:producto,:lote,:vence,:cantidad_inicial,:cantidad_actual)")
                    ->execute(['producto'=>$id,'lote'=>$codigoLote,'vence'=>$fecha,'cantidad_inicial'=>$cantidad,'cantidad_actual'=>$cantidad]);
            } else {
                $this->descontarLotes($id,$cantidad);
            }
            $this->conn->prepare("INSERT INTO movimientos_inventario(producto_id,usuario_id,tipo,cantidad,stock_anterior,stock_nuevo,motivo,lote_codigo,fecha_vencimiento) VALUES(:producto,:usuario,:tipo,:cantidad,:anterior,:nuevo,:motivo,:lote,:vence)")
                ->execute(['producto'=>$id,'usuario'=>$usuarioId,'tipo'=>$operacion==='sumar'?'entrada':'salida','cantidad'=>$cantidad,'anterior'=>$anterior,'nuevo'=>$nuevo,'motivo'=>$motivo,'lote'=>$codigoLote,'vence'=>$fechaMovimiento]);
            $this->conn->commit(); return ['ok'=>true,'stock_anterior'=>$anterior,'stock_nuevo'=>$nuevo,'lote'=>$codigoLote];
        } catch(Throwable $e){if($this->conn->inTransaction())$this->conn->rollBack();error_log('Ajuste de inventario fallido: '.$e->getMessage());return ['ok'=>false,'error'=>'no_registrado'];}
    }

    public function resumenInteligente(): array {
        return [
            'stock_bajo'=>(int)$this->conn->query("SELECT COUNT(*) FROM productos WHERE estado='activo' AND controla_stock=1 AND stock<=stock_minimo")->fetchColumn(),
            'por_vencer'=>(int)$this->conn->query("SELECT COUNT(*) FROM inventario_lotes WHERE cantidad_actual>0 AND fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)")->fetchColumn(),
            'vencidos'=>(int)$this->conn->query("SELECT COUNT(*) FROM inventario_lotes WHERE cantidad_actual>0 AND fecha_vencimiento<CURDATE()")->fetchColumn(),
        ];
    }

    public function obtenerMovimientos(int $limite=80): array {
        $limite=max(1,min(200,$limite));
        return $this->conn->query("SELECT m.*,p.nombre producto_nombre,u.nombre usuario_nombre FROM movimientos_inventario m INNER JOIN productos p ON p.id=m.producto_id LEFT JOIN usuarios u ON u.id=m.usuario_id ORDER BY m.id DESC LIMIT {$limite}")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerLotesAlerta(): array {
        return $this->conn->query("SELECT l.*,p.nombre producto_nombre,DATEDIFF(l.fecha_vencimiento,CURDATE()) dias_restantes FROM inventario_lotes l INNER JOIN productos p ON p.id=l.producto_id WHERE l.cantidad_actual>0 AND l.fecha_vencimiento IS NOT NULL AND l.fecha_vencimiento<=DATE_ADD(CURDATE(),INTERVAL 30 DAY) ORDER BY l.fecha_vencimiento ASC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
    }

    private function descontarLotes(int $productoId,int $cantidad): void {
        $stmt=$this->conn->prepare("SELECT id,cantidad_actual FROM inventario_lotes WHERE producto_id=:id AND cantidad_actual>0 ORDER BY fecha_vencimiento IS NULL,fecha_vencimiento,id FOR UPDATE");
        $stmt->execute(['id'=>$productoId]); $pendiente=$cantidad;
        foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $lote){if($pendiente<=0)break;$usar=min($pendiente,(int)$lote['cantidad_actual']);$this->conn->prepare("UPDATE inventario_lotes SET cantidad_actual=cantidad_actual-:usar WHERE id=:id")->execute(['usar'=>$usar,'id'=>$lote['id']]);$pendiente-=$usar;}
    }
}
