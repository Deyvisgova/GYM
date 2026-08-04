<?php
require_once __DIR__ . '/Database.php';
$db=(new Database())->getConnection();
$existe=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME='dni'")->fetchColumn();
if(!$existe) $db->exec("ALTER TABLE usuarios ADD dni VARCHAR(8) NULL AFTER id, ADD UNIQUE KEY uk_usuarios_dni (dni)");
echo "DNI de usuarios listo.\n";
