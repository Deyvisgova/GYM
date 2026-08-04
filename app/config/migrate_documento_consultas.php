<?php

require_once __DIR__ . '/Database.php';

$database = new Database();
$connection = $database->getConnection();

$connection->exec(
    "CREATE TABLE IF NOT EXISTS documento_consultas (
        id BIGINT NOT NULL AUTO_INCREMENT,
        tipo ENUM('dni', 'ruc') NOT NULL,
        documento VARCHAR(11) NOT NULL,
        nombre VARCHAR(255) NOT NULL,
        direccion VARCHAR(500) NULL,
        estado VARCHAR(50) NULL,
        condicion VARCHAR(50) NULL,
        proveedor VARCHAR(80) NULL,
        consultado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
        actualizado_en DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uk_documento_consultas_tipo_documento (tipo, documento)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

echo "documento_consultas ready\n";
