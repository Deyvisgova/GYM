<?php

require_once __DIR__ . '/Database.php';
$db = (new Database())->getConnection();

function posColumnExists(PDO $db, string $column): bool
{
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas' AND COLUMN_NAME = :column");
    $stmt->execute(['column' => $column]);
    return (bool) $stmt->fetchColumn();
}

$columns = [
    'tipo_comprobante' => "ENUM('nota','boleta','factura') NOT NULL DEFAULT 'boleta' AFTER metodo_pago",
    'referencia_pago' => "VARCHAR(100) DEFAULT NULL AFTER tipo_comprobante",
    'informacion_adicional' => "VARCHAR(500) DEFAULT NULL AFTER referencia_pago",
    'efectivo_recibido' => "DECIMAL(10,2) DEFAULT NULL AFTER informacion_adicional",
    'vuelto' => "DECIMAL(10,2) DEFAULT NULL AFTER efectivo_recibido",
];

foreach ($columns as $column => $definition) {
    if (!posColumnExists($db, $column)) {
        $db->exec("ALTER TABLE ventas ADD COLUMN `$column` $definition");
    }
}

echo "Integridad y trazabilidad del POS listas\n";
