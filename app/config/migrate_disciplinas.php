<?php
require_once __DIR__ . '/Database.php';
$db = (new Database())->getConnection();

$db->exec("CREATE TABLE IF NOT EXISTS disciplinas (
    id INT NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(80) NOT NULL,
    tipo ENUM('libre','grupal') NOT NULL DEFAULT 'libre',
    color VARCHAR(7) NOT NULL DEFAULT '#6366F1',
    descripcion VARCHAR(255) DEFAULT NULL,
    estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uk_disciplina_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$db->exec("INSERT IGNORE INTO disciplinas (nombre,tipo,color,descripcion) VALUES
    ('Sala de máquinas','libre','#6366F1','Entrenamiento libre con pesas y máquinas'),
    ('Entrenamiento funcional','grupal','#10B981','Clases funcionales dirigidas por un entrenador')");

$hasColumn = $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='planes' AND COLUMN_NAME='disciplina_id'")->fetchColumn();
if (!$hasColumn) $db->exec("ALTER TABLE planes ADD disciplina_id INT NULL AFTER id");
$defaultId = (int)$db->query("SELECT id FROM disciplinas WHERE nombre='Sala de máquinas' LIMIT 1")->fetchColumn();
$db->exec("UPDATE planes SET disciplina_id=$defaultId WHERE disciplina_id IS NULL");
$hasFk = $db->query("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='planes' AND CONSTRAINT_NAME='fk_plan_disciplina'")->fetchColumn();
if (!$hasFk) $db->exec("ALTER TABLE planes ADD CONSTRAINT fk_plan_disciplina FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id)");

$db->exec("CREATE TABLE IF NOT EXISTS grupos_disciplina (
    id INT NOT NULL AUTO_INCREMENT,
    disciplina_id INT NOT NULL,
    entrenador_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    dias_semana VARCHAR(100) NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    cupo INT NOT NULL DEFAULT 20,
    estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_grupo_disciplina (disciplina_id), KEY idx_grupo_entrenador (entrenador_id),
    CONSTRAINT fk_grupo_disciplina FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id),
    CONSTRAINT fk_grupo_entrenador FOREIGN KEY (entrenador_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$db->exec("CREATE TABLE IF NOT EXISTS inscripciones_grupo (
    id INT NOT NULL AUTO_INCREMENT,
    suscripcion_id INT NOT NULL,
    grupo_id INT NOT NULL,
    fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('activa','finalizada') NOT NULL DEFAULT 'activa',
    PRIMARY KEY (id), UNIQUE KEY uk_inscripcion_suscripcion (suscripcion_id),
    KEY idx_inscripcion_grupo (grupo_id),
    CONSTRAINT fk_inscripcion_suscripcion FOREIGN KEY (suscripcion_id) REFERENCES suscripciones(id) ON DELETE CASCADE,
    CONSTRAINT fk_inscripcion_grupo FOREIGN KEY (grupo_id) REFERENCES grupos_disciplina(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

echo "Migración de disciplinas completada.\n";
