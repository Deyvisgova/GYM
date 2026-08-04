<?php
require_once __DIR__ . '/Database.php';
$db = (new Database())->getConnection();

$db->exec("ALTER TABLE suscripciones MODIFY estado ENUM('pendiente','activa','congelada','vencida') NOT NULL DEFAULT 'pendiente'");
$db->exec(
    "CREATE TABLE IF NOT EXISTS congelaciones_suscripciones (
        id INT NOT NULL AUTO_INCREMENT,
        suscripcion_id INT NOT NULL,
        fecha_inicio DATE NOT NULL,
        fecha_fin_programada DATE NOT NULL,
        fecha_fin_real DATE DEFAULT NULL,
        fecha_retorno DATE NOT NULL,
        dias_programados INT NOT NULL,
        dias_aplicados INT DEFAULT NULL,
        vencimiento_original DATE NOT NULL,
        vencimiento_extendido DATE NOT NULL,
        motivo VARCHAR(255) DEFAULT NULL,
        registrado_por INT DEFAULT NULL,
        estado ENUM('activa','finalizada','cancelada') NOT NULL DEFAULT 'activa',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_congelacion_suscripcion (suscripcion_id),
        KEY idx_congelacion_estado (estado, fecha_fin_programada),
        KEY idx_congelacion_usuario (registrado_por),
        CONSTRAINT fk_congelacion_suscripcion FOREIGN KEY (suscripcion_id) REFERENCES suscripciones(id) ON DELETE CASCADE,
        CONSTRAINT fk_congelacion_usuario FOREIGN KEY (registrado_por) REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

echo "Congelación de membresías lista\n";
