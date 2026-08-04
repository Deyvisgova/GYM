<?php
require_once __DIR__ . '/Database.php';
$db = (new Database())->getConnection();

function membershipColumnExists(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column");
    $stmt->execute(['table' => $table, 'column' => $column]);
    return (bool) $stmt->fetchColumn();
}

$planDurationAdded = !membershipColumnExists($db, 'planes', 'duracion_cantidad');
foreach ([
    'duracion_cantidad' => "INT NOT NULL DEFAULT 1 AFTER duracion_dias",
    'duracion_unidad' => "ENUM('dias','semanas','meses','anios') NOT NULL DEFAULT 'dias' AFTER duracion_cantidad",
    'controla_clases' => "TINYINT(1) NOT NULL DEFAULT 0 AFTER duracion_unidad",
    'clases_incluidas' => "INT DEFAULT NULL AFTER controla_clases",
] as $column => $definition) {
    if (!membershipColumnExists($db, 'planes', $column)) {
        $db->exec("ALTER TABLE planes ADD COLUMN `$column` $definition");
    }
}
if ($planDurationAdded) {
    $db->exec("UPDATE planes SET duracion_cantidad = duracion_dias, duracion_unidad = 'dias'");
}
$db->exec("UPDATE planes SET duracion_cantidad = 1, duracion_unidad = 'meses' WHERE LOWER(nombre) LIKE '%mensual%' AND duracion_unidad = 'dias' AND duracion_dias BETWEEN 28 AND 31");

$db->exec("ALTER TABLE suscripciones MODIFY estado ENUM('pendiente','activa','vencida') NOT NULL DEFAULT 'pendiente'");
$subscriptionDurationAdded = !membershipColumnExists($db, 'suscripciones', 'duracion_cantidad');
foreach ([
    'duracion_cantidad' => "INT NOT NULL DEFAULT 1 AFTER estado",
    'duracion_unidad' => "ENUM('dias','semanas','meses','anios') NOT NULL DEFAULT 'dias' AFTER duracion_cantidad",
    'clases_incluidas' => "INT DEFAULT NULL AFTER duracion_unidad",
    'clases_usadas' => "INT NOT NULL DEFAULT 0 AFTER clases_incluidas",
] as $column => $definition) {
    if (!membershipColumnExists($db, 'suscripciones', $column)) {
        $db->exec("ALTER TABLE suscripciones ADD COLUMN `$column` $definition");
    }
}
if ($subscriptionDurationAdded) {
    $db->exec("UPDATE suscripciones s INNER JOIN planes p ON p.id = s.plan_id SET s.duracion_cantidad = p.duracion_cantidad, s.duracion_unidad = p.duracion_unidad");
}

if (!membershipColumnExists($db, 'asistencias', 'suscripcion_id')) {
    $db->exec('ALTER TABLE asistencias ADD COLUMN suscripcion_id INT DEFAULT NULL AFTER socio_id, ADD KEY idx_asistencias_suscripcion (suscripcion_id)');
    $db->exec('ALTER TABLE asistencias ADD CONSTRAINT fk_asistencia_suscripcion FOREIGN KEY (suscripcion_id) REFERENCES suscripciones(id) ON DELETE SET NULL');
}

echo "Vigencia por calendario y control de clases listos\n";
