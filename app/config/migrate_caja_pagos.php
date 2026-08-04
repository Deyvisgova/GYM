<?php

require_once __DIR__ . '/Database.php';
$db = (new Database())->getConnection();

function columnExists(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column");
    $stmt->execute(['table' => $table, 'column' => $column]);
    return (bool) $stmt->fetchColumn();
}

foreach ([
    'total_efectivo' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total_ventas",
    'total_tarjeta' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total_efectivo",
] as $column => $definition) {
    if (!columnExists($db, 'cajas', $column)) {
        $db->exec("ALTER TABLE cajas ADD COLUMN `$column` $definition");
    }
}

if (!columnExists($db, 'cajas', 'total_billetera')) {
    if (columnExists($db, 'cajas', 'total_transferencia')) {
        $db->exec('ALTER TABLE cajas CHANGE COLUMN total_transferencia total_billetera DECIMAL(10,2) NOT NULL DEFAULT 0.00');
    } else {
        $db->exec('ALTER TABLE cajas ADD COLUMN total_billetera DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total_tarjeta');
    }
} elseif (columnExists($db, 'cajas', 'total_transferencia')) {
    $db->exec('UPDATE cajas SET total_billetera = total_billetera + total_transferencia');
    $db->exec('ALTER TABLE cajas DROP COLUMN total_transferencia');
}

foreach ([
    'total_productos' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total_billetera",
    'total_suscripciones' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total_productos",
] as $column => $definition) {
    if (!columnExists($db, 'cajas', $column)) {
        $db->exec("ALTER TABLE cajas ADD COLUMN `$column` $definition");
    }
}

if (!columnExists($db, 'gastos', 'caja_id')) {
    $db->exec('ALTER TABLE gastos ADD COLUMN caja_id INT DEFAULT NULL AFTER id, ADD KEY idx_gastos_caja_id (caja_id)');
    $db->exec('ALTER TABLE gastos ADD CONSTRAINT fk_gastos_caja FOREIGN KEY (caja_id) REFERENCES cajas(id) ON DELETE SET NULL');
}
if (!columnExists($db, 'gastos', 'estado')) {
    $db->exec("ALTER TABLE gastos ADD COLUMN estado ENUM('activo','anulado') NOT NULL DEFAULT 'activo' AFTER fecha");
}
if (!columnExists($db, 'gastos', 'motivo_anulacion')) {
    $db->exec('ALTER TABLE gastos ADD COLUMN motivo_anulacion VARCHAR(255) DEFAULT NULL AFTER estado');
}

if (!columnExists($db, 'productos', 'tipo_item')) {
    $db->exec("ALTER TABLE productos ADD COLUMN tipo_item ENUM('producto','servicio') NOT NULL DEFAULT 'producto' AFTER nombre");
}
if (!columnExists($db, 'productos', 'controla_stock')) {
    $db->exec("ALTER TABLE productos ADD COLUMN controla_stock TINYINT(1) NOT NULL DEFAULT 1 AFTER tipo_item");
}

$db->exec(
    "CREATE TABLE IF NOT EXISTS pagos_suscripciones (
        id INT NOT NULL AUTO_INCREMENT,
        suscripcion_id INT NOT NULL,
        caja_id INT NOT NULL,
        socio_id INT NOT NULL,
        cliente_id INT DEFAULT NULL,
        monto DECIMAL(10,2) NOT NULL,
        metodo_pago ENUM('efectivo','tarjeta','billetera') NOT NULL DEFAULT 'efectivo',
        tipo_comprobante ENUM('nota','boleta','factura') NOT NULL DEFAULT 'boleta',
        referencia VARCHAR(100) DEFAULT NULL,
        fecha_pago DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        estado ENUM('pagado','anulado') NOT NULL DEFAULT 'pagado',
        PRIMARY KEY (id),
        UNIQUE KEY uk_pago_suscripcion (suscripcion_id),
        KEY idx_pagos_suscripciones_caja (caja_id),
        KEY idx_pagos_suscripciones_socio (socio_id),
        KEY idx_pagos_suscripciones_cliente (cliente_id),
        CONSTRAINT fk_pago_suscripcion FOREIGN KEY (suscripcion_id) REFERENCES suscripciones(id),
        CONSTRAINT fk_pago_caja FOREIGN KEY (caja_id) REFERENCES cajas(id),
        CONSTRAINT fk_pago_socio FOREIGN KEY (socio_id) REFERENCES socios(id),
        CONSTRAINT fk_pago_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci"
);

// Mantiene los movimientos previos y cambia su clasificación a billetera digital.
$db->exec("ALTER TABLE ventas MODIFY metodo_pago ENUM('efectivo','tarjeta','transferencia','billetera') NOT NULL DEFAULT 'efectivo'");
$db->exec("UPDATE ventas SET metodo_pago = 'billetera' WHERE metodo_pago = 'transferencia'");
$db->exec("ALTER TABLE ventas MODIFY metodo_pago ENUM('efectivo','tarjeta','billetera') NOT NULL DEFAULT 'efectivo'");
$db->exec("ALTER TABLE pagos_suscripciones MODIFY metodo_pago ENUM('efectivo','tarjeta','transferencia','billetera') NOT NULL DEFAULT 'efectivo'");
$db->exec("UPDATE pagos_suscripciones SET metodo_pago = 'billetera' WHERE metodo_pago = 'transferencia'");
$db->exec("ALTER TABLE pagos_suscripciones MODIFY metodo_pago ENUM('efectivo','tarjeta','billetera') NOT NULL DEFAULT 'efectivo'");

echo "Caja, billeteras y pagos de suscripciones listos\n";
