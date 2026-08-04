<?php
class Plan {
    private $conn;
    private $table_name = "planes";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function obtenerTodos() {
        $query = "SELECT p.*, d.nombre AS disciplina_nombre, d.tipo AS disciplina_tipo, d.color AS disciplina_color FROM " . $this->table_name . " p LEFT JOIN disciplinas d ON d.id=p.disciplina_id ORDER BY p.precio ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function obtenerPorId($id) {
        $query = "SELECT p.*, d.nombre AS disciplina_nombre, d.tipo AS disciplina_tipo FROM " . $this->table_name . " p LEFT JOIN disciplinas d ON d.id=p.disciplina_id WHERE p.id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function agregar($datos) {
        $query = "INSERT INTO " . $this->table_name . " 
                 (disciplina_id, nombre, precio, duracion_dias, duracion_cantidad, duracion_unidad, controla_clases, clases_incluidas, descripcion, estado) 
                 VALUES (:disciplina_id, :nombre, :precio, :duracion_dias, :duracion_cantidad, :duracion_unidad, :controla_clases, :clases_incluidas, :descripcion, 'activo')";
        
        $stmt = $this->conn->prepare($query);

        return $stmt->execute($datos);
    }

    public function actualizar($datos) {
        $query = "UPDATE " . $this->table_name . " 
                 SET disciplina_id = :disciplina_id, nombre = :nombre, precio = :precio, 
                     duracion_dias = :duracion_dias, duracion_cantidad = :duracion_cantidad,
                     duracion_unidad = :duracion_unidad, controla_clases = :controla_clases,
                     clases_incluidas = :clases_incluidas, descripcion = :descripcion 
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);

        return $stmt->execute($datos);
    }

    // Soft Delete (Activar/Desactivar)
    public function cambiarEstado($id, $estado) {
        $query = "UPDATE " . $this->table_name . " SET estado = :estado WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":estado", $estado);
        $stmt->bindParam(":id", $id);
        return $stmt->execute();
    }
}
