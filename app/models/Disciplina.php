<?php
class Disciplina {
    private PDO $conn;
    public function __construct() { $this->conn = (new Database())->getConnection(); }

    public function obtenerTodas(): array {
        return $this->conn->query("SELECT d.*, COUNT(DISTINCT p.id) total_planes, COUNT(DISTINCT g.id) total_grupos
            FROM disciplinas d LEFT JOIN planes p ON p.disciplina_id=d.id LEFT JOIN grupos_disciplina g ON g.disciplina_id=d.id
            GROUP BY d.id ORDER BY d.nombre")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function obtenerActivas(): array {
        return $this->conn->query("SELECT * FROM disciplinas WHERE estado='activo' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function obtenerGrupos(): array {
        return $this->conn->query("SELECT g.*, d.nombre disciplina, u.nombre entrenador,
            (SELECT COUNT(*) FROM inscripciones_grupo i WHERE i.grupo_id=g.id AND i.estado='activa') inscritos
            FROM grupos_disciplina g INNER JOIN disciplinas d ON d.id=g.disciplina_id
            INNER JOIN usuarios u ON u.id=g.entrenador_id ORDER BY d.nombre,g.hora_inicio")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function obtenerGruposActivos(): array {
        return $this->conn->query("SELECT g.*, d.nombre disciplina FROM grupos_disciplina g INNER JOIN disciplinas d ON d.id=g.disciplina_id WHERE g.estado='activo' AND d.estado='activo' ORDER BY d.nombre,g.hora_inicio")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function obtenerGrupoPorId(int $id): ?array {
        $st=$this->conn->prepare("SELECT g.*,d.tipo disciplina_tipo FROM grupos_disciplina g INNER JOIN disciplinas d ON d.id=g.disciplina_id WHERE g.id=:id AND g.estado='activo' LIMIT 1");
        $st->execute(['id'=>$id]); return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function obtenerEntrenadores(): array {
        return $this->conn->query("SELECT id,nombre FROM usuarios WHERE rol='entrenador' AND estado='activo' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function guardar(array $d): bool {
        $st=$this->conn->prepare("INSERT INTO disciplinas(nombre,tipo,color,descripcion) VALUES(:nombre,:tipo,:color,:descripcion)");
        return $st->execute($d);
    }
    public function cambiarEstado(int $id,string $estado): bool {
        $st=$this->conn->prepare("UPDATE disciplinas SET estado=:estado WHERE id=:id");
        return $st->execute(['id'=>$id,'estado'=>$estado]);
    }
    public function guardarGrupo(array $d): bool {
        $st=$this->conn->prepare("INSERT INTO grupos_disciplina(disciplina_id,entrenador_id,nombre,dias_semana,hora_inicio,hora_fin,cupo) VALUES(:disciplina_id,:entrenador_id,:nombre,:dias_semana,:hora_inicio,:hora_fin,:cupo)");
        return $st->execute($d);
    }
}
