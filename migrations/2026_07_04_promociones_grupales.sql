CREATE TABLE promociones (
    id INT NOT NULL AUTO_INCREMENT,
    plan_id INT NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    precio_total DECIMAL(10,2) NOT NULL,
    cantidad_beneficiarios SMALLINT UNSIGNED NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    descripcion VARCHAR(500) NULL,
    estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
    creado_por INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_promocion_vigencia (estado,fecha_inicio,fecha_fin),
    CONSTRAINT fk_promocion_plan FOREIGN KEY (plan_id) REFERENCES planes(id),
    CONSTRAINT fk_promocion_usuario FOREIGN KEY (creado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE promocion_ventas (
    id INT NOT NULL AUTO_INCREMENT,
    promocion_id INT NOT NULL,
    caja_id INT NOT NULL,
    cliente_id INT NULL,
    pagador_socio_id INT NOT NULL,
    monto_total DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('efectivo','tarjeta','billetera') NOT NULL,
    tipo_comprobante ENUM('nota','boleta','factura') NOT NULL,
    referencia VARCHAR(100) NULL,
    registrado_por INT NULL,
    fecha_venta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('pagado','anulado') NOT NULL DEFAULT 'pagado',
    PRIMARY KEY (id),
    KEY idx_promo_venta_fecha (fecha_venta),
    KEY idx_promo_venta_caja (caja_id),
    CONSTRAINT fk_promo_venta_promocion FOREIGN KEY (promocion_id) REFERENCES promociones(id),
    CONSTRAINT fk_promo_venta_caja FOREIGN KEY (caja_id) REFERENCES cajas(id),
    CONSTRAINT fk_promo_venta_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
    CONSTRAINT fk_promo_venta_pagador FOREIGN KEY (pagador_socio_id) REFERENCES socios(id),
    CONSTRAINT fk_promo_venta_usuario FOREIGN KEY (registrado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE promocion_venta_beneficiarios (
    id INT NOT NULL AUTO_INCREMENT,
    promocion_venta_id INT NOT NULL,
    socio_id INT NOT NULL,
    suscripcion_id INT NOT NULL,
    monto_asignado DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_promo_venta_socio (promocion_venta_id,socio_id),
    UNIQUE KEY uq_promo_venta_suscripcion (suscripcion_id),
    CONSTRAINT fk_promo_beneficiario_venta FOREIGN KEY (promocion_venta_id) REFERENCES promocion_ventas(id) ON DELETE CASCADE,
    CONSTRAINT fk_promo_beneficiario_socio FOREIGN KEY (socio_id) REFERENCES socios(id),
    CONSTRAINT fk_promo_beneficiario_suscripcion FOREIGN KEY (suscripcion_id) REFERENCES suscripciones(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE pagos_suscripciones ADD COLUMN promocion_venta_id INT NULL AFTER referencia;
ALTER TABLE pagos_suscripciones ADD KEY idx_pago_promocion_venta (promocion_venta_id);
ALTER TABLE pagos_suscripciones ADD CONSTRAINT fk_pago_promocion_venta FOREIGN KEY (promocion_venta_id) REFERENCES promocion_ventas(id) ON DELETE SET NULL;
