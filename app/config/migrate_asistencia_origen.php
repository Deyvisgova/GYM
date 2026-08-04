<?php
require_once __DIR__ . '/Database.php';
$db=(new Database())->getConnection();
$existe=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='asistencias' AND COLUMN_NAME='origen'")->fetchColumn();
if(!$existe) $db->exec("ALTER TABLE asistencias ADD origen ENUM('manual','qr') NOT NULL DEFAULT 'manual' AFTER suscripcion_id");
echo "Origen de asistencia listo.\n";
