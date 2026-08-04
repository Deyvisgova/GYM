<?php
require_once __DIR__ . '/Database.php';
$db = (new Database())->getConnection();

$stmt = $db->prepare(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'socios' AND COLUMN_NAME = 'fecha_nacimiento'"
);
$stmt->execute();
if (!(bool) $stmt->fetchColumn()) {
    $db->exec('ALTER TABLE socios ADD COLUMN fecha_nacimiento DATE DEFAULT NULL AFTER dni');
}

echo "Fecha de nacimiento de socios lista\n";
