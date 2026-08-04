<?php

require_once __DIR__ . '/Database.php';

$db = (new Database())->getConnection();

$db->exec(
    "CREATE TABLE IF NOT EXISTS clientes (
        id INT NOT NULL AUTO_INCREMENT,
        tipo_documento ENUM('dni','ruc') NOT NULL,
        numero_documento VARCHAR(11) NOT NULL,
        nombre_razon_social VARCHAR(255) NOT NULL,
        direccion VARCHAR(500) DEFAULT NULL,
        email VARCHAR(150) DEFAULT NULL,
        telefono VARCHAR(30) DEFAULT NULL,
        origen ENUM('socio','api','manual') NOT NULL DEFAULT 'manual',
        estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uk_clientes_documento (tipo_documento, numero_documento)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci"
);

$clientesCollation = $db->query(
    "SELECT TABLE_COLLATION FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes'"
)->fetchColumn();
if ($clientesCollation !== 'utf8mb4_0900_ai_ci') {
    $db->exec('ALTER TABLE clientes CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');
}

$db->exec(
    "CREATE TABLE IF NOT EXISTS socio_clientes (
        socio_id INT NOT NULL,
        cliente_id INT NOT NULL,
        es_principal TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (socio_id, cliente_id),
        KEY idx_socio_clientes_cliente (cliente_id),
        CONSTRAINT fk_socio_clientes_socio FOREIGN KEY (socio_id) REFERENCES socios(id) ON DELETE CASCADE,
        CONSTRAINT fk_socio_clientes_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$column = $db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas' AND COLUMN_NAME = 'cliente_id'"
)->fetchColumn();
if (!(int) $column) {
    $db->exec('ALTER TABLE ventas ADD COLUMN cliente_id INT DEFAULT NULL AFTER socio_id');
    $db->exec('ALTER TABLE ventas ADD KEY idx_ventas_cliente_id (cliente_id)');
}

$foreignKey = $db->query(
    "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas'
       AND CONSTRAINT_NAME = 'fk_ventas_cliente' AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
)->fetchColumn();
if (!(int) $foreignKey) {
    $db->exec('ALTER TABLE ventas ADD CONSTRAINT fk_ventas_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id)');
}

$db->exec(
    "INSERT INTO clientes (tipo_documento, numero_documento, nombre_razon_social, email, telefono, origen)
     SELECT 'dni', s.dni, s.nombre, NULLIF(s.email, ''), NULLIF(s.telefono, ''), 'socio'
     FROM socios s
     WHERE s.dni REGEXP '^[0-9]{8}$'
     ON DUPLICATE KEY UPDATE
        nombre_razon_social = VALUES(nombre_razon_social),
        email = COALESCE(VALUES(email), clientes.email),
        telefono = COALESCE(VALUES(telefono), clientes.telefono),
        updated_at = CURRENT_TIMESTAMP"
);

$db->exec(
    "INSERT INTO clientes (tipo_documento, numero_documento, nombre_razon_social, direccion, origen)
     SELECT d.tipo, d.documento, d.nombre, d.direccion, 'api'
     FROM documento_consultas d
     WHERE d.nombre IS NOT NULL AND d.nombre <> ''
     ON DUPLICATE KEY UPDATE
        nombre_razon_social = VALUES(nombre_razon_social),
        direccion = COALESCE(NULLIF(VALUES(direccion), ''), clientes.direccion),
        updated_at = CURRENT_TIMESTAMP"
);

$db->exec(
    "INSERT INTO socio_clientes (socio_id, cliente_id, es_principal)
     SELECT s.id, c.id, 1
     FROM socios s
     INNER JOIN clientes c
       ON c.tipo_documento = 'dni' AND c.numero_documento = s.dni
     ON DUPLICATE KEY UPDATE es_principal = 1"
);

echo "clientes, socio_clientes and ventas.cliente_id ready\n";
