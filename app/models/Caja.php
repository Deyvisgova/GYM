<?php
class Caja {
    private $conn;
    private $table_name = "cajas";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // 1. Verificar si el usuario ya tiene una caja abierta
    public function obtenerCajaAbierta($usuario_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE usuario_id = :uid AND estado = 'abierta' 
                  LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":uid", $usuario_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $stmt = $this->conn->prepare("SELECT * FROM cajas WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // 2. Abrir una nueva caja
    public function abrir($usuario_id, $monto_inicial) {
        $query = "INSERT INTO " . $this->table_name . " 
                 (usuario_id, monto_inicial, fecha_apertura, estado) 
                 VALUES (:uid, :monto, NOW(), 'abierta')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":uid", $usuario_id);
        $stmt->bindParam(":monto", $monto_inicial);
        return $stmt->execute();
    }

    // 3. Calcular totales (Ventas y Gastos) de la sesión actual
    // CORREGIDO: Hacemos JOIN con planes para obtener el precio
    public function obtenerTotalesCaja($caja_id) {
        $totales = [
            'productos' => 0.0,
            'suscripciones' => 0.0,
            'efectivo' => 0.0,
            'tarjeta' => 0.0,
            'billetera' => 0.0,
            'ingresos' => 0.0,
            'gastos' => 0.0,
        ];

        $stmt = $this->conn->prepare(
            "SELECT metodo_pago, COALESCE(SUM(total), 0) AS total
             FROM ventas WHERE caja_id = :caja_id GROUP BY metodo_pago"
        );
        $stmt->execute(['caja_id' => $caja_id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $monto = (float) $row['total'];
            $totales['productos'] += $monto;
            if (isset($totales[$row['metodo_pago']])) $totales[$row['metodo_pago']] += $monto;
        }

        $stmt = $this->conn->prepare(
            "SELECT metodo_pago, COALESCE(SUM(monto), 0) AS total
             FROM pagos_suscripciones
             WHERE caja_id = :caja_id AND estado = 'pagado'
             GROUP BY metodo_pago"
        );
        $stmt->execute(['caja_id' => $caja_id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $monto = (float) $row['total'];
            $totales['suscripciones'] += $monto;
            if (isset($totales[$row['metodo_pago']])) $totales[$row['metodo_pago']] += $monto;
        }

        $stmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(monto), 0) FROM gastos
             WHERE caja_id = :caja_id AND (estado IS NULL OR estado <> 'anulado')"
        );
        $stmt->execute(['caja_id' => $caja_id]);
        $totales['gastos'] = (float) $stmt->fetchColumn();
        $totales['ingresos'] = $totales['productos'] + $totales['suscripciones'];

        return $totales;
    }

    // 4. Cerrar Caja
    public function cerrar($id, $monto_final, array $totales, $diferencia) {
        $query = "UPDATE " . $this->table_name . " 
                 SET monto_final = :m_final,
                     total_ventas = :ventas,
                     total_efectivo = :efectivo,
                     total_tarjeta = :tarjeta,
                     total_billetera = :billetera,
                     total_productos = :productos,
                     total_suscripciones = :suscripciones,
                     total_gastos = :gastos,
                     diferencia = :dif,
                     fecha_cierre = NOW(),
                     estado = 'cerrada'
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":m_final", $monto_final);
        $stmt->bindValue(":ventas", $totales['ingresos']);
        $stmt->bindValue(":efectivo", $totales['efectivo']);
        $stmt->bindValue(":tarjeta", $totales['tarjeta']);
        $stmt->bindValue(":billetera", $totales['billetera']);
        $stmt->bindValue(":productos", $totales['productos']);
        $stmt->bindValue(":suscripciones", $totales['suscripciones']);
        $stmt->bindValue(":gastos", $totales['gastos']);
        $stmt->bindParam(":dif", $diferencia);
        $stmt->bindParam(":id", $id);
        return $stmt->execute();
    }

    // 5. Historial de Cajas Cerradas
    public function historial() {
        $query = "SELECT c.*, u.nombre as cajero 
                  FROM cajas c 
                  INNER JOIN usuarios u ON c.usuario_id = u.id 
                  ORDER BY c.id DESC LIMIT 50";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
