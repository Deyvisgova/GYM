<?php

class AvisoAudio
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = (new Database())->getConnection();
    }

    public function obtenerTodos(): array
    {
        $stmt = $this->conn->query(
            "SELECT a.*, u.nombre AS autor
             FROM avisos_audio a
             LEFT JOIN usuarios u ON u.id = a.creado_por
             WHERE a.estado = 'activo'
             ORDER BY a.es_predeterminado DESC, a.nombre ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function guardar(array $datos): bool
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO avisos_audio (nombre, mensaje, tono, velocidad, volumen, creado_por)
             VALUES (:nombre, :mensaje, :tono, :velocidad, :volumen, :creado_por)"
        );
        return $stmt->execute($datos);
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->conn->prepare("UPDATE avisos_audio SET estado = 'inactivo' WHERE id = :id AND es_predeterminado = 0");
        return $stmt->execute(['id' => $id]);
    }
}
