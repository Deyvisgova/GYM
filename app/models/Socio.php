<?php
class Socio {
    private $conn;
    private $table_name = "socios";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Listar todos los socios
    public function obtenerTodos() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Obtener un socio por ID (para editar)
    public function obtenerPorId($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Insertar nuevo socio (Incluye Foto)
    public function agregar($datos) {
        $query = "INSERT INTO " . $this->table_name . " 
                 (nombre, dni, fecha_nacimiento, email, telefono, estado, foto) 
                 VALUES (:nombre, :dni, :fecha_nacimiento, :email, :telefono, :estado, :foto)";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":nombre", $datos['nombre']);
        $stmt->bindParam(":dni", $datos['dni']);
        $stmt->bindValue(":fecha_nacimiento", $datos['fecha_nacimiento'] ?: null);
        $stmt->bindParam(":email", $datos['email']);
        $stmt->bindParam(":telefono", $datos['telefono']);
        $stmt->bindParam(":estado", $datos['estado']);
        $stmt->bindParam(":foto", $datos['foto']); 

        if (!$stmt->execute()) {
            return false;
        }

        return (int) $this->conn->lastInsertId();
    }

    // --- CORRECCIÓN IMPORTANTE AQUÍ ---
    // Actualizar datos del socio (Incluyendo la Foto)
    public function actualizar($datos) {
        $query = "UPDATE " . $this->table_name . " 
                 SET nombre = :nombre, dni = :dni, fecha_nacimiento = :fecha_nacimiento, email = :email, 
                     telefono = :telefono, estado = :estado, foto = :foto 
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":nombre", $datos['nombre']);
        $stmt->bindParam(":dni", $datos['dni']);
        $stmt->bindValue(":fecha_nacimiento", $datos['fecha_nacimiento'] ?: null);
        $stmt->bindParam(":email", $datos['email']);
        $stmt->bindParam(":telefono", $datos['telefono']);
        $stmt->bindParam(":estado", $datos['estado']);
        $stmt->bindParam(":foto", $datos['foto']); // <--- ¡Esto faltaba para guardar el cambio!
        $stmt->bindParam(":id", $datos['id']);

        return $stmt->execute();
    }

    // Cambiar estado (Activar/Desactivar)
    public function cambiarEstado($id, $estado) {
        $query = "UPDATE " . $this->table_name . " SET estado = :estado WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":estado", $estado);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }

    // Obtener socios cuya suscripción vence en los próximos N días
    public function obtenerVencimientosProximos($dias = 7) {
        $query = "SELECT s.id, s.nombre, s.telefono, s.whatsapp_api_key,
                         sus.fecha_fin, p.nombre as nombre_plan,
                         DATEDIFF(sus.fecha_fin, CURDATE()) as dias_restantes
                  FROM socios s
                  INNER JOIN suscripciones sus ON sus.socio_id = s.id
                  INNER JOIN planes p ON sus.plan_id = p.id
                  WHERE sus.estado = 'activa'
                    AND sus.fecha_fin >= CURDATE()
                    AND sus.fecha_fin <= DATE_ADD(CURDATE(), INTERVAL :dias DAY)
                    AND s.estado = 'activo'
                  ORDER BY sus.fecha_fin ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':dias', $dias, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerVencimientosEntre($desde = 1, $hasta = 5) {
        $query = "SELECT s.id, s.nombre, s.telefono,
                         sus.fecha_fin, p.nombre AS nombre_plan,
                         DATEDIFF(sus.fecha_fin, CURDATE()) AS dias_restantes
                  FROM socios s
                  INNER JOIN suscripciones sus ON sus.socio_id = s.id
                  INNER JOIN planes p ON sus.plan_id = p.id
                  WHERE sus.estado = 'activa'
                    AND DATEDIFF(sus.fecha_fin, CURDATE()) BETWEEN :desde AND :hasta
                    AND s.estado = 'activo'
                  ORDER BY sus.fecha_fin ASC, s.nombre ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':desde', (int) $desde, PDO::PARAM_INT);
        $stmt->bindValue(':hasta', (int) $hasta, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerCumpleaniosHoy() {
        $stmt = $this->conn->prepare(
            "SELECT id, nombre, telefono, fecha_nacimiento,
                    TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) AS edad
             FROM socios
             WHERE estado = 'activo'
               AND fecha_nacimiento IS NOT NULL
               AND DATE_FORMAT(fecha_nacimiento, '%m-%d') = DATE_FORMAT(CURDATE(), '%m-%d')
             ORDER BY nombre"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Guardar la WhatsApp API Key de un socio
    public function guardarApiKey($id, $apikey) {
        $stmt = $this->conn->prepare("UPDATE socios SET whatsapp_api_key = :apikey WHERE id = :id");
        $stmt->bindParam(':apikey', $apikey);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
