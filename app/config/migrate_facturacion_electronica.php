<?php
require_once __DIR__ . '/Database.php';
$db = (new Database())->getConnection();

function feColumnExists(PDO $db, string $table, string $column): bool {
    $stmt=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table AND COLUMN_NAME=:column');
    $stmt->execute(['table'=>$table,'column'=>$column]); return (bool)$stmt->fetchColumn();
}

$db->exec("CREATE TABLE IF NOT EXISTS facturacion_configuracion (
 id TINYINT NOT NULL DEFAULT 1, habilitada TINYINT(1) NOT NULL DEFAULT 0,
 ambiente ENUM('beta','produccion') NOT NULL DEFAULT 'beta', proveedor ENUM('sunat','ose','pse') NOT NULL DEFAULT 'sunat',
 razon_social VARCHAR(255) DEFAULT NULL, nombre_comercial VARCHAR(255) DEFAULT NULL, ruc VARCHAR(11) DEFAULT NULL,
 ubigeo VARCHAR(6) DEFAULT NULL, direccion_fiscal VARCHAR(500) DEFAULT NULL, codigo_establecimiento VARCHAR(4) NOT NULL DEFAULT '0000',
 igv_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 18.00, endpoint VARCHAR(500) DEFAULT NULL,
 certificado_nombre VARCHAR(255) DEFAULT NULL, certificado_vencimiento DATE DEFAULT NULL,
 actualizado_por INT DEFAULT NULL, actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(id), CONSTRAINT fk_fe_config_usuario FOREIGN KEY(actualizado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$db->exec("INSERT IGNORE INTO facturacion_configuracion(id) VALUES(1)");

$db->exec("CREATE TABLE IF NOT EXISTS facturacion_series (
 id INT AUTO_INCREMENT PRIMARY KEY, tipo ENUM('boleta','factura','nota_credito_boleta','nota_credito_factura','nota_debito_boleta','nota_debito_factura') NOT NULL,
 serie VARCHAR(4) NOT NULL, correlativo_actual BIGINT UNSIGNED NOT NULL DEFAULT 0, activo TINYINT(1) NOT NULL DEFAULT 1,
 creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uk_fe_serie(tipo,serie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$series=[['boleta','B001'],['factura','F001'],['nota_credito_boleta','BC01'],['nota_credito_factura','FC01'],['nota_debito_boleta','BD01'],['nota_debito_factura','FD01']];
$stmt=$db->prepare('INSERT IGNORE INTO facturacion_series(tipo,serie) VALUES(?,?)'); foreach($series as $serie)$stmt->execute($serie);

$db->exec("CREATE TABLE IF NOT EXISTS comprobantes_electronicos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, origen_tipo ENUM('pos','suscripcion','promocion') NOT NULL, origen_id BIGINT NOT NULL,
 tipo ENUM('boleta','factura','nota_credito','nota_debito') NOT NULL, serie VARCHAR(4) NOT NULL, correlativo BIGINT UNSIGNED NOT NULL,
 fecha_emision DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, cliente_id INT DEFAULT NULL, cliente_tipo_documento VARCHAR(3) DEFAULT NULL,
 cliente_numero_documento VARCHAR(15) DEFAULT NULL, cliente_nombre VARCHAR(255) NOT NULL DEFAULT 'Público General', cliente_direccion VARCHAR(500) DEFAULT NULL,
 moneda CHAR(3) NOT NULL DEFAULT 'PEN', total_gravado DECIMAL(12,2) NOT NULL DEFAULT 0, total_exonerado DECIMAL(12,2) NOT NULL DEFAULT 0,
 total_inafecto DECIMAL(12,2) NOT NULL DEFAULT 0, total_igv DECIMAL(12,2) NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL,
 estado ENUM('pendiente','generado','enviado','aceptado','observado','rechazado','anulado','error') NOT NULL DEFAULT 'pendiente',
 comprobante_referencia_id BIGINT UNSIGNED DEFAULT NULL, motivo_nota VARCHAR(255) DEFAULT NULL,
 xml_path VARCHAR(500) DEFAULT NULL, cdr_path VARCHAR(500) DEFAULT NULL, pdf_path VARCHAR(500) DEFAULT NULL, hash_cpe VARCHAR(128) DEFAULT NULL,
 codigo_respuesta VARCHAR(20) DEFAULT NULL, mensaje_respuesta TEXT DEFAULT NULL, intentos INT NOT NULL DEFAULT 0,
 creado_por INT DEFAULT NULL, creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uk_fe_origen(origen_tipo,origen_id), UNIQUE KEY uk_fe_numero(tipo,serie,correlativo), KEY idx_fe_estado_fecha(estado,fecha_emision),
 CONSTRAINT fk_fe_cliente FOREIGN KEY(cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
 CONSTRAINT fk_fe_usuario FOREIGN KEY(creado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
 CONSTRAINT fk_fe_referencia FOREIGN KEY(comprobante_referencia_id) REFERENCES comprobantes_electronicos(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$db->exec("CREATE TABLE IF NOT EXISTS facturacion_intentos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, comprobante_id BIGINT UNSIGNED NOT NULL, accion VARCHAR(40) NOT NULL,
 exitoso TINYINT(1) NOT NULL DEFAULT 0, codigo VARCHAR(30) DEFAULT NULL, mensaje TEXT DEFAULT NULL, respuesta TEXT DEFAULT NULL,
 creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_fe_intento(comprobante_id,creado_en),
 CONSTRAINT fk_fe_intento_comprobante FOREIGN KEY(comprobante_id) REFERENCES comprobantes_electronicos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$db->exec("CREATE TABLE IF NOT EXISTS facturacion_comunicaciones (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, comprobante_id BIGINT UNSIGNED NOT NULL,
 tipo ENUM('baja_factura','anulacion_boleta') NOT NULL, correlativo VARCHAR(8) NOT NULL,
 motivo VARCHAR(255) NOT NULL, fecha_generacion DATE NOT NULL, ticket VARCHAR(100) DEFAULT NULL,
 estado ENUM('pendiente','enviado','aceptado','rechazado','error') NOT NULL DEFAULT 'pendiente',
 xml_path VARCHAR(500) DEFAULT NULL, cdr_path VARCHAR(500) DEFAULT NULL, codigo_respuesta VARCHAR(30) DEFAULT NULL,
 mensaje_respuesta TEXT DEFAULT NULL, creado_por INT DEFAULT NULL, creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uk_fe_comunicacion(comprobante_id,tipo), UNIQUE KEY uk_fe_comunicacion_correlativo(tipo,fecha_generacion,correlativo),
 CONSTRAINT fk_fe_comunicacion_cpe FOREIGN KEY(comprobante_id) REFERENCES comprobantes_electronicos(id) ON DELETE RESTRICT,
 CONSTRAINT fk_fe_comunicacion_usuario FOREIGN KEY(creado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$db->exec("CREATE TABLE IF NOT EXISTS facturacion_series_ajustes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, serie_id INT NOT NULL, serie VARCHAR(4) NOT NULL,
 correlativo_anterior BIGINT UNSIGNED NOT NULL, correlativo_nuevo BIGINT UNSIGNED NOT NULL,
 motivo VARCHAR(255) NOT NULL, usuario_id INT DEFAULT NULL, creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_fe_serie_ajuste(serie_id,creado_en),
 CONSTRAINT fk_fe_ajuste_serie FOREIGN KEY(serie_id) REFERENCES facturacion_series(id) ON DELETE RESTRICT,
 CONSTRAINT fk_fe_ajuste_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$productColumns=[
 'afectacion_igv'=>"VARCHAR(2) NOT NULL DEFAULT '10' AFTER controla_stock",
 'unidad_medida_sunat'=>"VARCHAR(3) NOT NULL DEFAULT 'NIU' AFTER afectacion_igv",
 'codigo_sunat'=>"VARCHAR(20) DEFAULT NULL AFTER unidad_medida_sunat",
 'precio_incluye_igv'=>"TINYINT(1) NOT NULL DEFAULT 1 AFTER codigo_sunat",
];
foreach($productColumns as $column=>$definition) if(!feColumnExists($db,'productos',$column)) $db->exec("ALTER TABLE productos ADD COLUMN `$column` $definition");
$db->exec("ALTER TABLE productos MODIFY COLUMN afectacion_igv VARCHAR(2) NOT NULL DEFAULT '10'");

$configColumns=[
 'sol_usuario'=>"VARCHAR(50) DEFAULT NULL AFTER endpoint",
 'sol_clave_cifrada'=>"TEXT DEFAULT NULL AFTER sol_usuario",
 'certificado_path'=>"VARCHAR(500) DEFAULT NULL AFTER certificado_nombre",
 'certificado_clave_cifrada'=>"TEXT DEFAULT NULL AFTER certificado_path",
 'certificado_sujeto'=>"VARCHAR(500) DEFAULT NULL AFTER certificado_vencimiento",
];
foreach($configColumns as $column=>$definition) if(!feColumnExists($db,'facturacion_configuracion',$column)) $db->exec("ALTER TABLE facturacion_configuracion ADD COLUMN `$column` $definition");
if(!feColumnExists($db,'comprobantes_electronicos','codigo_motivo_nota')) $db->exec("ALTER TABLE comprobantes_electronicos ADD COLUMN codigo_motivo_nota VARCHAR(2) DEFAULT NULL AFTER motivo_nota");
if(!feColumnExists($db,'configuracion','razon_social')) $db->exec("ALTER TABLE configuracion ADD COLUMN razon_social VARCHAR(255) DEFAULT NULL AFTER nombre_sistema");
if(!feColumnExists($db,'configuracion','ubigeo')) $db->exec("ALTER TABLE configuracion ADD COLUMN ubigeo VARCHAR(6) DEFAULT NULL AFTER direccion");
$db->exec("UPDATE configuracion c JOIN facturacion_configuracion f ON f.id=1 SET c.ruc=COALESCE(NULLIF(c.ruc,''),f.ruc),c.razon_social=COALESCE(NULLIF(c.razon_social,''),f.razon_social,NULLIF(c.nombre_sistema,'')),c.direccion=COALESCE(NULLIF(c.direccion,''),f.direccion_fiscal),c.ubigeo=COALESCE(NULLIF(c.ubigeo,''),f.ubigeo) WHERE c.id=1");
$db->exec("UPDATE facturacion_configuracion f JOIN configuracion c ON c.id=1 SET f.ruc=c.ruc,f.razon_social=COALESCE(NULLIF(c.razon_social,''),c.nombre_sistema),f.nombre_comercial=c.nombre_sistema,f.direccion_fiscal=c.direccion,f.ubigeo=c.ubigeo,f.igv_porcentaje=18 WHERE f.id=1");

echo "Base de facturación electrónica lista\n";
