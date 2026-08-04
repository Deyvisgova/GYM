<?php
require_once __DIR__ . '/Database.php';
$db = (new Database())->getConnection();

$db->exec(
    "CREATE TABLE IF NOT EXISTS avisos_audio (
        id INT NOT NULL AUTO_INCREMENT,
        nombre VARCHAR(80) NOT NULL,
        mensaje VARCHAR(700) NOT NULL,
        tono ENUM('suave','doble','ninguno') NOT NULL DEFAULT 'suave',
        velocidad DECIMAL(3,2) NOT NULL DEFAULT 1.15,
        volumen DECIMAL(3,2) NOT NULL DEFAULT 1.00,
        creado_por INT DEFAULT NULL,
        es_predeterminado TINYINT(1) NOT NULL DEFAULT 0,
        estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_avisos_audio_creado_por (creado_por),
        CONSTRAINT fk_avisos_audio_usuario FOREIGN KEY (creado_por) REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$mensaje = 'Atención, estimados socios. Estamos próximos a finalizar nuestra jornada. Les agradecemos ordenar las pesas y colocar cada implemento en su lugar. Gracias por entrenar con nosotros. Que tengan una excelente noche.';
$stmt = $db->prepare("SELECT id FROM avisos_audio WHERE es_predeterminado = 1 LIMIT 1");
$stmt->execute();
if (!$stmt->fetchColumn()) {
    $insert = $db->prepare("INSERT INTO avisos_audio (nombre, mensaje, tono, velocidad, volumen, es_predeterminado) VALUES ('Cierre del gimnasio', :mensaje, 'suave', 1.15, 1.00, 1)");
    $insert->execute(['mensaje' => $mensaje]);
}
$db->exec("UPDATE avisos_audio SET velocidad = 1.15");
$db->exec("ALTER TABLE avisos_audio MODIFY velocidad DECIMAL(3,2) NOT NULL DEFAULT 1.15");

echo "Módulo de avisos por parlantes listo\n";
