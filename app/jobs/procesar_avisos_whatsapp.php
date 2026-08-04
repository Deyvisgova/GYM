<?php

// Ejecución programable: php app/jobs/procesar_avisos_whatsapp.php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/AvisoWhatsApp.php';

try {
    $motor = new AvisoWhatsApp();
    $creados = $motor->generarAvisosDelDia();
    $resultado = $motor->procesarPendientes(50);
    echo json_encode(['ok'=>true,'creados'=>$creados,'resultado'=>$resultado], JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error al procesar avisos: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
