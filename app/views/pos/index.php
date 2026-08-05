<?php
require_once '../app/models/Configuracion.php';
$config = Configuracion::getInfo();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Venta - Iron Gym</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/gym-theme.css?v=<?= time() ?>">
    <style>
        body { background: #F3F4F6; }

        /* POS Layout */
        .pos-wrapper { 
            height: calc(100vh - 76px); 
            display: flex; 
            padding: 1.5rem;
            gap: 1.5rem;
            overflow: hidden;
        }
        
        /* Left product grid panel */
        .pos-products-panel {
            flex: 1;
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .product-grid-container {
            flex: 1;
            overflow-y: auto;
            padding-right: 0.5rem;
            padding-bottom: 1rem;
        }

        /* Right cart panel */
        .pos-cart-panel {
            width: 460px;
            min-width: 460px;
            background: white;
            border-radius: 24px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 40px rgba(0,0,0,0.06);
            border: 1px solid rgba(0,0,0,0.03);
            overflow: hidden;
        }

        .pos-cart-header {
            padding: 0.8rem 1rem;
            background: linear-gradient(135deg, var(--gym-primary), #7c3aed);
            color: white;
            position: relative;
        }
        
        /* Decorative element in header */
        .pos-cart-header::after {
            content: '';
            position: absolute;
            top: 0; right: 0; bottom: 0; left: 0;
            background: url('data:image/svg+xml;utf8,<svg width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><circle cx="100" cy="0" r="50" fill="white" fill-opacity="0.1"/></svg>') no-repeat top right;
            pointer-events: none;
        }

        .pos-cart-items {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: 1.2rem;
            background: #FAFAFA;
            scrollbar-width: thin;
            scrollbar-color: #C7D2FE transparent;
        }
        .pos-cart-items::-webkit-scrollbar { width: 7px; }
        .pos-cart-items::-webkit-scrollbar-track { background: transparent; }
        .pos-cart-items::-webkit-scrollbar-thumb { background: #C7D2FE; border-radius: 999px; }

        .pos-cart-footer {
            padding: 0.9rem 1rem;
            background: white;
            border-top: 1px solid #F3F4F6;
            z-index: 10;
            box-shadow: 0 -10px 20px rgba(0,0,0,0.02);
        }

        /* Product Cards in Grid */
        .product-card {
            cursor: pointer;
            border: 2px solid #F3F4F6 !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 16px !important;
            background: white;
            overflow: hidden;
        }
        .product-card:hover {
            border-color: var(--gym-primary) !important;
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(99,102,241,0.15) !important;
        }
        .product-card.out-of-stock {
            opacity: 0.5;
            cursor: not-allowed;
            filter: grayscale(100%);
        }
        .product-card .card-img-top {
            height: 140px;
            object-fit: cover;
        }
        .product-placeholder-img {
            height: 140px;
            background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Cart Item row */
        .cart-item {
            flex-shrink: 0;
            background: white;
            border-radius: 14px;
            padding: 1rem 1.2rem;
            margin-bottom: 0.8rem;
            border: 1px solid #E5E7EB;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
            transition: all 0.2s;
        }
        .cart-item:hover {
            border-color: var(--gym-primary);
            box-shadow: 0 4px 12px rgba(99,102,241,0.1);
        }
        .cart-item .item-name { font-weight: 700; font-size: 0.95rem; color: #1F2937; }
        .cart-item .item-price { color: var(--gym-primary); font-weight: 800; font-size: 1.1rem; }

        /* Quantity Buttons in Cart */
        .qty-btn {
            background: #F3F4F6;
            color: #4B5563;
            border: none;
            border-radius: 6px;
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            transition: all 0.2s;
        }
        .qty-btn:hover {
            background: var(--gym-primary);
            color: white;
        }
        .hover-danger:hover { color: #DC2626 !important; }

        /* Category filter pills */
        .cat-pill {
            border-radius: 30px;
            padding: 8px 18px;
            font-size: 0.9rem;
            font-weight: 700;
            cursor: pointer;
            background: white;
            border: 2px solid #E5E7EB;
            color: var(--gym-text-muted);
            transition: all 0.2s;
            white-space: nowrap;
        }
        .cat-pill.active, .cat-pill:hover {
            background: var(--gym-primary);
            border-color: var(--gym-primary);
            color: white;
            box-shadow: 0 4px 12px rgba(99,102,241,0.2);
        }

        /* Total amount */
        .pos-total {
            font-size: 2.2rem;
            font-weight: 900;
            color: var(--gym-primary);
            line-height: 1;
            letter-spacing: -1px;
        }

        /* Success notification bar */
        .pos-notification {
            position: fixed;
            top: 20px;
            right: 50%;
            transform: translateX(50%);
            z-index: 9999;
            min-width: 350px;
        }

        /* Numpad for cash */
        .cash-input-wrap input {
            font-size: 1rem;
            font-weight: 700;
            height: 36px;
            border-radius: 9px;
            border: 2px solid #E5E7EB;
            text-align: right;
            padding: 0.3rem 0.65rem;
            background: white;
        }
        .cash-input-wrap input:focus {
            border-color: var(--gym-primary);
            box-shadow: 0 0 0 4px rgba(99,102,241,0.1);
        }

        .numpad-display {
            background: white;
            border-radius: 9px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding: 0 0.65rem;
            font-size: 1rem;
            font-weight: 800;
            color: #1F2937;
            border: 2px solid #E5E7EB;
        }
        #cashCalculator { padding: 0.65rem !important; margin-bottom: 0.65rem !important; }
        #cashCalculator label { font-size: 0.62rem !important; }

        /* Method Buttons */
        .metodo-btn { 
            background: #F3F4F6; 
            color: #6B7280; 
            border: 2px solid transparent; 
            border-radius: 12px; 
            padding: 0.55rem;
            transition: all 0.2s;
            font-size: 0.95rem;
        }
        .metodo-btn:hover { background: #E5E7EB; color: #1F2937; }
        .metodo-btn.active-metodo { 
            background: rgba(99,102,241,0.1); 
            color: var(--gym-primary); 
            border-color: var(--gym-primary); 
            box-shadow: 0 4px 12px rgba(99,102,241,0.1);
        }

        /* Electronic invoicing preview */
        .document-type-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.4rem;
            position: relative;
            z-index: 2;
        }
        .document-type-btn {
            border: 1px solid rgba(255,255,255,0.24);
            background: rgba(255,255,255,0.12);
            color: rgba(255,255,255,0.82);
            border-radius: 12px;
            padding: 0.42rem 0.3rem;
            font-size: 0.7rem;
            font-weight: 800;
            transition: all 0.2s ease;
        }
        .document-type-btn.active {
            background: white;
            color: var(--gym-primary);
            border-color: white;
            box-shadow: 0 6px 18px rgba(31,41,55,0.16);
        }
        .billing-customer-panel {
            background: #F8FAFC;
            border-bottom: 1px solid #E5E7EB;
            padding: 0.65rem 0.9rem;
            flex-shrink: 0;
        }
        .billing-section-title {
            color: #1F2937;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .lookup-control {
            border: 1px solid #DDE3EE;
            border-radius: 12px;
            background: white;
            overflow: hidden;
        }
        .lookup-control .form-select,
        .lookup-control .form-control,
        .lookup-control .btn {
            border: 0;
            border-radius: 0;
            box-shadow: none !important;
        }
        .lookup-control .form-select { max-width: 92px; background-color: #EEF2FF; color: var(--gym-primary); }
        .customer-summary {
            background: white;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            height: 42px;
            margin-top: 0.45rem;
            padding: 0.35rem 0.65rem;
            display: flex;
            align-items: center;
            gap: 0.55rem;
        }
        .customer-summary-icon {
            width: 28px;
            height: 28px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--gym-primary);
            background: #EEF2FF;
            flex-shrink: 0;
        }
        .customer-summary-data { min-width: 0; flex: 1; line-height: 1.1; }
        .customer-summary-name {
            color: #1F2937;
            font-size: 0.75rem;
            font-weight: 800;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .customer-summary-document { color: #6B7280; font-size: 0.64rem; }
        .customer-edit-btn {
            width: 28px;
            height: 28px;
            border-radius: 9px;
            border: 0;
            color: #6B7280;
            background: #F3F4F6;
            flex-shrink: 0;
        }
        .customer-edit-btn:hover { color: var(--gym-primary); background: #E0E7FF; }
        .customer-modal-input { min-height: 46px; border-radius: 12px; }
        .tax-preview {
            background: #F8FAFF;
            border: 1px dashed #C7D2FE;
            border-radius: 12px;
            padding: 0.55rem 0.7rem;
        }
        .tax-preview-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.72rem;
            color: #6B7280;
            margin-bottom: 0.2rem;
        }
        .tax-preview-row:last-child { margin-bottom: 0; }
        .pos-cart-footer .mb-3 { margin-bottom: 0.65rem !important; }
        .pos-cart-header > .d-flex:first-child { margin-bottom: 0.45rem !important; }
        .pos-cart-header > .d-flex:first-child p { display: none; }
        .pos-cart-header > .d-flex:first-child h4 { font-size: 1.05rem; }
        .pos-cart-header > label { margin-bottom: 0.3rem !important; font-size: 0.68rem; }
        .pos-cart-header .document-type-grid { margin-bottom: 0 !important; }
        .billing-customer-panel > .d-flex:first-child { margin-bottom: 0.4rem !important; }

        @media (max-width: 1200px) {
            .pos-wrapper { height: auto; min-height: calc(100vh - 76px); overflow: visible; flex-direction: column; }
            .pos-products-panel { min-height: 620px; }
            .pos-cart-panel { width: 100%; min-width: 0; }
            .pos-cart-items { min-height: 260px; }
        }
    </style>
</head>
<body>

    <?php require_once '../app/views/inc/navbar.php'; ?>

    <!-- Alert Notifications -->
    <div class="pos-notification" id="posNotification" style="display:none;"></div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mx-4 mt-3" role="alert">
            <i class="fas fa-check-circle me-2"></i> ¡Venta registrada exitosamente! N° <?= $_GET['venta_id'] ?? '' ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php elseif(isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mx-4 mt-3" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php
                $errors = [
                    'carrito_vacio' => 'El carrito está vacío.', 'error_procesar' => 'Error al procesar la venta.',
                    'descuento_invalido' => 'El descuento no es válido.', 'descuento_no_autorizado' => 'No tiene permiso para aplicar descuentos.',
                    'efectivo_requerido' => 'Ingrese el efectivo recibido.', 'efectivo_insuficiente' => 'El efectivo recibido no cubre el total.',
                    'referencia_requerida' => 'Ingrese la referencia del pago.', 'ruc_requerido' => 'La factura requiere un cliente con RUC.',
                    'dni_requerido_boleta' => 'Las boletas mayores a S/700.00 requieren DNI y nombre del cliente.',
                    'cliente_invalido' => 'El cliente seleccionado no es válido.', 'producto_no_disponible' => 'Un producto cambió o ya no está disponible.',
                    'caja_cerrada' => 'La caja ya no se encuentra abierta.', 'stock_insuficiente' => 'El stock disponible cambió. Revise el carrito.',
                    'serie_no_configurada' => 'No existe una serie activa para el comprobante seleccionado.',
                ];
                echo $errors[$_GET['error']] ?? 'Error desconocido.';
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="pos-wrapper">
        <!-- LEFT: Products Panel -->
        <div class="pos-products-panel">
            <!-- Search + Category Filters -->
            <div class="d-flex flex-wrap gap-2 align-items-center mb-4 pb-2 border-bottom">
                <div class="input-group input-group-lg" style="max-width: 350px; flex-shrink: 0;">
                    <span class="input-group-text bg-light border-0 rounded-start-pill"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" id="searchProducto" class="form-control bg-light border-0 rounded-end-pill fw-bold text-dark px-2" placeholder="Buscar producto...">
                </div>
                <!-- Categories scrollable wrapper -->
                <div class="d-flex gap-2 ms-2 overflow-auto py-1" style="scrollbar-width: none;">
                    <button class="cat-pill active" data-cat="all">Todos</button>
                    <?php foreach ($categorias as $cat): ?>
                        <button class="cat-pill" data-cat="<?= $cat['id'] ?>"><?= $cat['nombre'] ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Product Cards Container -->
            <div class="product-grid-container">
                <div class="row g-3" id="productGrid">
                    <?php foreach ($productos as $p): ?>
                    <div class="col-6 col-md-4 col-xl-3 product-item" data-cat="<?= (int)$p['categoria_id'] ?>" data-nombre="<?= htmlspecialchars(mb_strtolower($p['nombre']), ENT_QUOTES, 'UTF-8') ?>">
                        <?php
                            $stockVendible = (int) ($p['stock_vendible'] ?? $p['stock'] ?? 0);
                            $disponible = empty($p['controla_stock']) || $stockVendible > 0;
                        ?>
                        <div class="card product-card h-100 <?= !$disponible ? 'out-of-stock' : '' ?>"
                             onclick="<?= $disponible ? 'agregarAlCarrito(' . $p['id'] . ')' : '' ?>">
                            <?php if(!empty($p['foto'])): ?>
                                <img src="/img/productos/<?= rawurlencode(basename($p['foto'])) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <div class="product-placeholder-img">
                                    <i class="fas fa-box fa-2x text-muted opacity-50"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body p-3">
                                <p class="card-title fw-bold text-dark mb-1 small"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bolder text-primary fs-5"><?= $config['moneda'] ?><?= number_format($p['precio_venta'], 2) ?></span>
                                    <?php if(empty($p['controla_stock'])): ?>
                                        <span class="badge fw-bold rounded-pill badge-soft-primary px-3 py-2"><i class="fas fa-concierge-bell me-1"></i>Servicio</span>
                                    <?php elseif($stockVendible > 0): ?>
                                        <span class="badge fw-bold rounded-pill badge-soft-success px-3 py-2"><?= $stockVendible ?> uds</span>
                                    <?php else: ?>
                                        <span class="badge fw-bold rounded-pill badge-soft-danger px-3 py-2">Agotado</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- RIGHT: Cart Panel -->
        <div class="pos-cart-panel">
            <!-- Cart Header -->
            <div class="pos-cart-header" style="z-index: 1;">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="position-relative">
                        <p class="mb-0 small text-white-50 fw-semibold text-uppercase">Punto de venta</p>
                        <h4 class="m-0 fw-bold"><i class="fas fa-file-invoice me-2 opacity-75"></i> Nueva venta</h4>
                    </div>
                    <button class="btn btn-light text-danger rounded-circle p-0 shadow-sm position-relative d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" onclick="vaciarCarrito()" title="Vaciar carrito">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>

                <label class="text-white-50 fw-semibold small mb-2 position-relative">Tipo de comprobante</label>
                <div class="document-type-grid mb-3" id="documentTypeSelector">
                    <button type="button" class="document-type-btn" data-type="nota" onclick="setTipoComprobante('nota')">
                        <i class="fas fa-receipt me-1"></i> Nota
                    </button>
                    <button type="button" class="document-type-btn active" data-type="boleta" onclick="setTipoComprobante('boleta')">
                        <i class="fas fa-ticket me-1"></i> Boleta
                    </button>
                    <button type="button" class="document-type-btn" data-type="factura" onclick="setTipoComprobante('factura')">
                        <i class="fas fa-file-invoice-dollar me-1"></i> Factura
                    </button>
                </div>

            </div>

            <!-- Compact customer lookup. Details open separately so cart space stays stable. -->
            <div class="billing-customer-panel" id="billingCustomerPanel">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="billing-section-title"><i class="fas fa-user text-primary me-1"></i> Cliente</span>
                </div>

                <div class="input-group lookup-control">
                    <select class="form-select fw-bold" id="documentType" aria-label="Tipo de documento">
                        <option value="dni">DNI</option>
                        <option value="ruc">RUC</option>
                    </select>
                    <input type="text" inputmode="numeric" class="form-control fw-bold" id="documentNumber" maxlength="8" placeholder="Ingrese 8 dígitos">
                    <button type="button" class="btn btn-primary px-3" id="lookupDocumentButton">
                        <i class="fas fa-search me-1"></i> Consultar
                    </button>
                </div>

                <div class="customer-summary" id="customerSummary">
                    <span class="customer-summary-icon"><i class="fas fa-user"></i></span>
                    <div class="customer-summary-data">
                        <div class="customer-summary-name" id="customerSummaryName">Público general</div>
                        <div class="customer-summary-document" id="customerSummaryDocument">Sin documento</div>
                    </div>
                    <button type="button" class="customer-edit-btn" id="editCustomerButton" title="Editar datos del cliente" aria-label="Editar datos del cliente">
                        <i class="fas fa-pen"></i>
                    </button>
                </div>
            </div>

            <!-- Cart Items -->
            <div class="pos-cart-items d-flex flex-column" id="cartItems">
                <div class="text-center py-5 d-flex flex-column align-items-center justify-content-center m-auto opacity-50" id="emptyCartMsg">
                    <div style="background: rgba(0,0,0,0.04); width: 100px; height: 100px; display: flex; align-items: center; justify-content: center; border-radius: 50%; margin-bottom: 1rem;">
                        <i class="fas fa-shopping-basket fa-3x text-secondary"></i>
                    </div>
                    <span class="fw-bold fs-5 d-block text-dark">Carrito vacío</span>
                    <span class="text-muted mt-1 small">Selecciona productos del catálogo izquierdo</span>
                </div>
            </div>

            <!-- Cart Footer: Total + Checkout -->
            <div class="pos-cart-footer">
                <!-- Total Bruto -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Subtotal productos</span>
                    <span class="fw-bold text-muted" id="subtotalAmount"><?= $config['moneda'] ?>0.00</span>
                </div>

                <!-- Discount -->
                <?php if (($_SESSION['user_rol'] ?? '') === 'admin'): ?>
                <div class="d-flex align-items-center gap-2 mb-2 p-2 bg-light rounded-3 border">
                    <label class="text-muted fw-semibold small text-uppercase mb-0 flex-shrink-0"><i class="fas fa-tag me-1"></i>Descuento</label>
                    <input type="number" id="discountInput" min="0" step="0.01" class="form-control form-control-sm text-end fw-bold border-0 bg-transparent" style="max-width:100px;" placeholder="0.00" oninput="recalcularTotal()">
                    <span class="text-muted small"><?= $config['moneda'] ?></span>
                </div>
                <?php endif; ?>

                <div class="tax-preview mb-3" id="taxPreview">
                    <div class="d-flex justify-content-between small"><span>Base gravada</span><strong id="taxableAmount"><?= $config['moneda'] ?>0.00</strong></div>
                    <div class="d-flex justify-content-between small"><span>IGV incluido (18%)</span><strong id="igvAmount"><?= $config['moneda'] ?>0.00</strong></div>
                    <div class="d-flex justify-content-between small" id="exoneratedRow"><span>Exonerado</span><strong id="exoneratedAmount"><?= $config['moneda'] ?>0.00</strong></div>
                    <div class="d-flex justify-content-between small" id="unaffectedRow"><span>Inafecto</span><strong id="unaffectedAmount"><?= $config['moneda'] ?>0.00</strong></div>
                </div>

                <!-- Total a Pagar -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted fw-bold text-uppercase fs-6">Total a Pagar</span>
                    <span class="pos-total" id="totalAmount"><?= $config['moneda'] ?>0.00</span>
                </div>

                <!-- Cash calculator -->
                <div class="mb-3 p-3 bg-light rounded-4 border" id="cashCalculator">
                    <div class="row g-2 align-items-center">
                        <div class="col-6 text-center">
                            <label class="text-muted fw-bold small text-uppercase mb-1">Efectivo recibido</label>
                            <div class="cash-input-wrap">
                                <input type="number" min="0" step="0.01" class="form-control" id="cashReceived" placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-6 text-center">
                            <label class="text-muted fw-bold small text-uppercase mb-1">Vuelto / Faltante</label>
                            <div class="numpad-display justify-content-center" id="cambioDisplay">0.00</div>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="d-flex gap-2 mb-3">
                    <button type="button" class="btn btn-sm flex-fill metodo-btn active-metodo fw-bold" data-metodo="efectivo" id="btnEfectivo">
                        <i class="fas fa-money-bill me-1"></i> Efectivo
                    </button>
                    <button type="button" class="btn btn-sm flex-fill fw-bold metodo-btn" data-metodo="tarjeta" id="btnTarjeta">
                        <i class="fas fa-credit-card me-1"></i> Tarjeta
                    </button>
                    <button type="button" class="btn btn-sm flex-fill fw-bold metodo-btn" data-metodo="billetera" id="btnBilletera">
                        <i class="fas fa-mobile-alt me-1"></i> Yape / Plin
                    </button>
                </div>

                <div class="mb-3 d-none" id="paymentReferencePanel">
                    <label class="form-label small fw-bold mb-1" id="paymentReferenceLabel">Referencia de pago</label>
                    <input type="text" maxlength="100" class="form-control" id="paymentReference" placeholder="Número de operación">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold mb-1" for="additionalInformation">Información</label>
                    <textarea class="form-control" id="additionalInformation" name="informacion_adicional" form="checkoutForm" maxlength="500" rows="2" placeholder="Ej.: atención a Administración, orden de compra, sede o indicación para el cliente"></textarea>
                    <div class="form-text">Opcional. Se imprimirá en los formatos A4 y térmico.</div>
                </div>

                <!-- Checkout Button -->
                <form id="checkoutForm" action="/pos/procesarVenta" method="POST">
                    <input type="hidden" name="metodo_pago" id="metodoPago" value="efectivo">
                    <input type="hidden" name="socio_id" id="socioId">
                    <input type="hidden" name="cliente_id" id="clienteId">
                    <input type="hidden" name="descuento" id="descuentoHidden" value="0">
                    <input type="hidden" name="tipo_comprobante" id="previewDocumentType" value="boleta">
                    <input type="hidden" name="referencia_pago" id="referenciaPagoHidden">
                    <input type="hidden" name="efectivo_recibido" id="efectivoRecibidoHidden">
                    <input type="hidden" id="previewFiscalDocument">
                    <input type="hidden" id="previewFiscalName">
                    <button type="button" id="btnCobrar" class="btn btn-primary py-2 fw-bolder fs-5 w-100 rounded-4 shadow-sm mt-1 d-flex align-items-center justify-content-center" onclick="confirmarVenta()">
                        <i class="fas fa-cash-register me-2"></i> <span id="checkoutButtonText">COBRAR Y PREPARAR</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Customer data modal -->
    <div class="modal fade" id="customerDataModal" tabindex="-1" aria-labelledby="customerDataModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 px-4 pt-4 pb-2">
                    <div>
                        <h5 class="modal-title fw-bold" id="customerDataModalLabel">Datos del cliente</h5>
                        <div class="small text-muted" id="customerModalDocument"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="mb-3">
                        <label for="fiscalName" class="form-label small fw-bold text-muted">Nombre o razón social</label>
                        <input type="text" class="form-control customer-modal-input fw-bold" id="fiscalName" placeholder="Nombre completo o razón social">
                    </div>
                    <div id="fiscalAddressRow">
                        <label for="fiscalAddress" class="form-label small fw-bold text-muted">Dirección fiscal</label>
                        <input type="text" class="form-control customer-modal-input" id="fiscalAddress" placeholder="Dirección fiscal">
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-1">
                    <button type="button" class="btn btn-light fw-bold rounded-3 px-4" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary fw-bold rounded-3 px-4" id="saveCustomerButton">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirm Sale Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg overflow-hidden rounded-4">
                <div class="modal-header pb-4 px-4" style="background: linear-gradient(135deg, var(--gym-primary), #7c3aed); color: white; border: none;">
                    <div>
                        <p class="mb-0 opacity-75 fw-semibold text-uppercase small">Resumen de Venta</p>
                        <h4 class="modal-title fw-bold m-0"><i class="fas fa-cash-register me-2"></i> Confirmar Cobro</h4>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="border rounded-3 p-3 mb-3">
                        <div>
                            <small class="text-muted text-uppercase fw-bold">Comprobante preparado</small>
                            <div class="fw-bold text-dark" id="confirmDocumentType">Boleta electrónica</div>
                        </div>
                    </div>
                    <div class="text-center mb-4 p-3 bg-light rounded-4">
                        <p class="text-muted fw-semibold small text-uppercase mb-1">Total a Cobrar</p>
                        <p class="fw-bolder m-0" style="font-size: 3rem; color: var(--gym-primary); line-height: 1; letter-spacing: -1px;" id="confirmTotal"></p>
                    </div>
                    <div id="confirmFiscalCustomer" class="small border rounded-3 p-3 mb-3"></div>
                    <div id="confirmDetalles" class="text-muted small bg-light rounded-3 p-3"></div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                    <button type="button" class="btn btn-light fw-bold px-4 rounded-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary fw-bolder px-5 py-2 rounded-3 flex-grow-1" onclick="document.getElementById('checkoutForm').submit()">
                        <i class="fas fa-check me-2"></i> Confirmar cobro
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php require_once '../app/views/inc/footer.php'; ?>

    <script>
    // Cart state
    let cart = <?= json_encode($carrito, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    let moneda = <?= json_encode($config['moneda'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    let metodoPagoActual = 'efectivo';
    let totalBruto = <?= $totalCarrito ?>;
    let totalActual = <?= $totalCarrito ?>;
    let tipoComprobanteActual = 'boleta';
    let clienteFiscal = {
        clienteId: null,
        tipo: 'dni',
        documento: '',
        nombre: '',
        direccion: '',
        verificado: false
    };

    function recalcularTotal() {
        const descuentoInput = document.getElementById('discountInput');
        const descuento = descuentoInput ? (parseFloat(descuentoInput.value) || 0) : 0;
        totalActual = Math.max(0, totalBruto - descuento);
        document.getElementById('totalAmount').textContent = moneda + totalActual.toFixed(2);
        document.getElementById('subtotalAmount').textContent = moneda + totalBruto.toFixed(2);
        const factor = totalBruto > 0 ? totalActual / totalBruto : 0;
        let gravadoFinal = 0, exonerado = 0, inafecto = 0;
        Object.values(cart).forEach(item => {
            const monto = Number(item.precio) * Number(item.cantidad) * factor;
            const afectacion = String(item.afectacion_igv || '10');
            if (afectacion.startsWith('1')) gravadoFinal += monto;
            else if (afectacion.startsWith('2')) exonerado += monto;
            else inafecto += monto;
        });
        const baseGravada = gravadoFinal / 1.18;
        const igv = gravadoFinal - baseGravada;
        document.getElementById('taxableAmount').textContent = moneda + baseGravada.toFixed(2);
        document.getElementById('igvAmount').textContent = moneda + igv.toFixed(2);
        document.getElementById('exoneratedAmount').textContent = moneda + exonerado.toFixed(2);
        document.getElementById('unaffectedAmount').textContent = moneda + inafecto.toFixed(2);
        document.getElementById('exoneratedRow').classList.toggle('d-none', exonerado < 0.005);
        document.getElementById('unaffectedRow').classList.toggle('d-none', inafecto < 0.005);
        document.getElementById('descuentoHidden').value = Math.min(Math.max(0, descuento), totalBruto).toFixed(2);
        calcularVuelto();
    }

    function setTipoComprobante(tipo) {
        tipoComprobanteActual = tipo;
        document.getElementById('previewDocumentType').value = tipo;
        document.querySelectorAll('.document-type-btn').forEach(button => {
            button.classList.toggle('active', button.dataset.type === tipo);
        });

        const billingPanel = document.getElementById('billingCustomerPanel');
        const taxPreview = document.getElementById('taxPreview');
        const buttonText = document.getElementById('checkoutButtonText');
        const documentType = document.getElementById('documentType');

        if (tipo === 'nota') {
            billingPanel.style.display = 'none';
            taxPreview.classList.add('d-none');
            buttonText.textContent = 'COBRAR AHORA';
            return;
        }

        billingPanel.style.display = 'block';
        taxPreview.classList.remove('d-none');
        buttonText.textContent = 'COBRAR Y PREPARAR';
        documentType.value = tipo === 'factura' ? 'ruc' : 'dni';
        syncLookupType();
    }

    function syncLookupType() {
        const type = document.getElementById('documentType').value;
        const input = document.getElementById('documentNumber');
        const isRuc = type === 'ruc';

        if (clienteFiscal.tipo !== type) {
            clienteFiscal = {clienteId: null, tipo: type, documento: '', nombre: '', direccion: '', verificado: false};
            document.getElementById('clienteId').value = '';
            input.value = '';
            document.getElementById('fiscalName').value = '';
            document.getElementById('fiscalAddress').value = '';
        }

        input.maxLength = isRuc ? 11 : 8;
        input.placeholder = isRuc ? 'Ingrese 11 dígitos' : 'Ingrese 8 dígitos';
        input.classList.remove('is-invalid');
        document.getElementById('fiscalAddressRow').style.display = isRuc ? 'block' : 'none';
        syncFiscalPreview();
    }

    function syncFiscalPreview() {
        const type = document.getElementById('documentType').value;
        clienteFiscal.documento = document.getElementById('documentNumber').value.trim();
        clienteFiscal.nombre = document.getElementById('fiscalName').value.trim();
        clienteFiscal.direccion = document.getElementById('fiscalAddress').value.trim();
        document.getElementById('previewFiscalDocument').value = clienteFiscal.documento;
        document.getElementById('previewFiscalName').value = clienteFiscal.nombre;
        document.getElementById('customerSummaryName').textContent = clienteFiscal.nombre || 'Público general';
        document.getElementById('customerSummaryDocument').textContent = clienteFiscal.documento
            ? `${type.toUpperCase()} ${clienteFiscal.documento}`
            : 'Sin documento';
    }

    function openCustomerEditor() {
        const type = document.getElementById('documentType').value.toUpperCase();
        const documentNumber = document.getElementById('documentNumber').value.trim();
        document.getElementById('customerModalDocument').textContent = documentNumber ? `${type} ${documentNumber}` : '';
        document.getElementById('fiscalAddressRow').style.display = type === 'RUC' ? 'block' : 'none';
        new bootstrap.Modal(document.getElementById('customerDataModal')).show();
    }

    async function persistirClienteFiscal() {
        syncFiscalPreview();
        const expectedLength = clienteFiscal.tipo === 'ruc' ? 11 : 8;
        if (clienteFiscal.documento.length !== expectedLength || !clienteFiscal.nombre) {
            throw new Error('Complete un documento y nombre válidos.');
        }

        const response = await fetch('/consultaDocumento/guardar', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({
                tipo: clienteFiscal.tipo,
                documento: clienteFiscal.documento,
                nombre: clienteFiscal.nombre,
                direccion: clienteFiscal.direccion
            })
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'No se pudo guardar el cliente.');
        }

        clienteFiscal.clienteId = result.data.cliente_id;
        document.getElementById('clienteId').value = result.data.cliente_id;
        return result.data;
    }

    async function saveCustomerData() {
        const button = document.getElementById('saveCustomerButton');
        button.disabled = true;
        try {
            await persistirClienteFiscal();
            clienteFiscal.verificado = false;
            syncFiscalPreview();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('customerDataModal')).hide();
        } catch (error) {
            showNotification(error.message, 'warning');
        } finally {
            button.disabled = false;
        }
    }

    async function consultarDocumento() {
        const type = document.getElementById('documentType').value;
        const documentNumber = document.getElementById('documentNumber').value.replace(/\D/g, '');
        const expectedLength = type === 'ruc' ? 11 : 8;
        const button = document.getElementById('lookupDocumentButton');

        if (documentNumber.length !== expectedLength) {
            document.getElementById('documentNumber').classList.add('is-invalid');
            document.getElementById('documentNumber').focus();
            return;
        }

        document.getElementById('documentNumber').classList.remove('is-invalid');
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        try {
            const response = await fetch('/consultaDocumento/buscar', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({tipo: type, documento: documentNumber})
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'No se pudo consultar el documento.');
            }

            const data = result.data;
            document.getElementById('fiscalName').value = data.nombre || '';
            document.getElementById('fiscalAddress').value = data.direccion || '';
            clienteFiscal.clienteId = data.cliente_id || null;
            document.getElementById('clienteId').value = data.cliente_id || '';
            clienteFiscal.verificado = true;
            syncFiscalPreview();
        } catch (error) {
            clienteFiscal.verificado = false;
            syncFiscalPreview();
            openCustomerEditor();
        } finally {
            button.disabled = false;
            button.innerHTML = '<i class="fas fa-search me-1"></i> Consultar';
        }
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>'"]/g, character => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
        })[character]);
    }

    function agregarAlCarrito(id) {
        fetch('/pos/agregarAlCarrito', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id=' + id
        })
        .then(r => r.json())
        .then(data => {
            if(data.status === 'success') {
                cart = data.carrito;
                totalActual = parseFloat(data.total);
                renderCart(true);
                showNotification('Producto añadido al carrito', 'success');
            } else {
                showNotification(data.message || 'Error al agregar', 'danger');
            }
        });
    }

    function eliminarDelCarrito(id) {
        fetch('/pos/eliminarDelCarrito', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id=' + id
        })
        .then(r => r.json())
        .then(data => {
            if(data.status === 'success') {
                cart = data.carrito;
                totalActual = parseFloat(data.total);
                renderCart();
            }
        });
    }

    function actualizarCantidad(id, cantidad) {
        fetch('/pos/actualizarCantidad', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id=' + id + '&cantidad=' + cantidad
        })
        .then(r => r.json())
        .then(data => {
            if(data.status === 'success') {
                cart = data.carrito;
                totalActual = parseFloat(data.total);
                renderCart();
            } else {
                showNotification(data.message || 'Error de stock', 'warning');
            }
        });
    }

    function vaciarCarrito() {
        fetch('/pos/vaciarCarrito', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'ajax=1'
        })
        .then(r => r.json())
        .then(() => {
            cart = {};
            totalActual = 0;
            renderCart();
        });
    }

    function renderCart(scrollToEnd = false) {
        const cartDiv = document.getElementById('cartItems');
        const totalEl = document.getElementById('subtotalAmount');

        totalBruto = parseFloat(Object.values(cart).reduce((s, i) => s + i.precio * i.cantidad, 0));
        totalEl.textContent = moneda + totalBruto.toFixed(2);
        recalcularTotal();

        const items = Object.values(cart);
        if(items.length === 0) {
            cartDiv.innerHTML = `
                <div class="text-center py-5 d-flex flex-column align-items-center justify-content-center m-auto opacity-50" id="emptyCartMsg">
                    <div style="background: rgba(0,0,0,0.04); width: 100px; height: 100px; display: flex; align-items: center; justify-content: center; border-radius: 50%; margin-bottom: 1rem;">
                        <i class="fas fa-shopping-basket fa-3x text-secondary"></i>
                    </div>
                    <span class="fw-bold fs-5 d-block text-dark">Carrito vacío</span>
                    <span class="text-muted mt-1 small">Selecciona productos del catálogo izquierdo</span>
                </div>
            `;
            return;
        }

        cartDiv.innerHTML = items.map(item => `
            <div class="cart-item">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="item-name">${escapeHtml(item.nombre)}</span>
                    <button class="btn btn-sm p-0 text-muted ms-2 border-0 bg-transparent hover-danger" onclick="eliminarDelCarrito(${item.id})">
                        <i class="fas fa-times fs-5"></i>
                    </button>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <div class="d-flex align-items-center gap-1">
                        <button class="qty-btn" onclick="actualizarCantidad(${item.id}, ${item.cantidad - 1})">−</button>
                        <span class="fw-bolder px-2 fs-5 text-dark">${item.cantidad}</span>
                        <button class="qty-btn" onclick="actualizarCantidad(${item.id}, ${item.cantidad + 1})">+</button>
                    </div>
                    <span class="item-price">${moneda}${(item.precio * item.cantidad).toFixed(2)}</span>
                </div>
            </div>
        `).join('');

        if (scrollToEnd) {
            requestAnimationFrame(() => {
                cartDiv.scrollTop = cartDiv.scrollHeight;
            });
        }
    }

    function setMetodo(metodo) {
        metodoPagoActual = metodo;
        document.getElementById('metodoPago').value = metodo;
        document.querySelectorAll('.metodo-btn').forEach(b => b.classList.remove('active-metodo'));
        document.getElementById('btn' + metodo.charAt(0).toUpperCase() + metodo.slice(1)).classList.add('active-metodo');
        document.getElementById('cashCalculator').style.display = metodo === 'efectivo' ? 'block' : 'none';
        document.getElementById('paymentReferencePanel').classList.toggle('d-none', metodo === 'efectivo');
        document.getElementById('paymentReferenceLabel').textContent = metodo === 'tarjeta' ? 'Número de operación / voucher' : 'Número de operación Yape / Plin';
        calcularVuelto();
    }

    function calcularVuelto() {
        const cashInput = document.getElementById('cashReceived');
        const display = document.getElementById('cambioDisplay');
        const recibido = parseFloat(cashInput.value);

        if (!Number.isFinite(recibido)) {
            display.textContent = moneda + '0.00';
            display.style.color = '#6B7280';
            return;
        }

        if (recibido < totalActual) {
            display.textContent = 'Falta ' + moneda + (totalActual - recibido).toFixed(2);
            display.style.color = '#EF4444';
            return;
        }

        display.textContent = moneda + (recibido - totalActual).toFixed(2);
        display.style.color = '#10B981';
    }

    async function confirmarVenta() {
        if(Object.keys(cart).length === 0) {
            showNotification('El carrito está vacío', 'warning');
            return;
        }

        if (metodoPagoActual === 'efectivo') {
            const cashInput = document.getElementById('cashReceived');
            const valorIngresado = cashInput.value.trim();
            const recibido = parseFloat(cashInput.value);
            if (valorIngresado === '' || !Number.isFinite(recibido) || recibido < totalActual) {
                cashInput.classList.add('is-invalid');
                cashInput.focus();
                calcularVuelto();
                return;
            }
            cashInput.classList.remove('is-invalid');
            document.getElementById('efectivoRecibidoHidden').value = recibido.toFixed(2);
            document.getElementById('referenciaPagoHidden').value = '';
        } else {
            const referencia = document.getElementById('paymentReference').value.trim();
            if (!referencia) {
                showNotification('Ingrese el número de operación del pago.', 'warning');
                document.getElementById('paymentReference').focus();
                return;
            }
            document.getElementById('referenciaPagoHidden').value = referencia;
            document.getElementById('efectivoRecibidoHidden').value = '';
        }

        syncFiscalPreview();
        if (tipoComprobanteActual === 'factura') {
            const isValidRuc = document.getElementById('documentType').value === 'ruc' && clienteFiscal.documento.length === 11;
            if (!isValidRuc || !clienteFiscal.nombre) {
                showNotification('Para preparar una factura ingrese un RUC de 11 dígitos y la razón social.', 'warning');
                return;
            }
        }
        if (tipoComprobanteActual === 'boleta' && totalActual > 700) {
            const isValidDni = document.getElementById('documentType').value === 'dni'
                && /^\d{8}$/.test(clienteFiscal.documento)
                && clienteFiscal.nombre.trim() !== '';
            if (!isValidDni) {
                showNotification('Para una boleta mayor a S/700.00 ingrese el DNI y nombre del cliente.', 'warning');
                document.getElementById('documentType').value = 'dni';
                syncLookupType();
                document.getElementById('documentNumber').focus();
                return;
            }
        }

        if (clienteFiscal.documento && clienteFiscal.nombre && !clienteFiscal.clienteId) {
            try {
                await persistirClienteFiscal();
            } catch (error) {
                showNotification(error.message, 'warning');
                return;
            }
        }

        const descuentoInput = document.getElementById('discountInput');
        const descuento = descuentoInput ? (parseFloat(descuentoInput.value) || 0) : 0;
        if (descuento < 0 || descuento > totalBruto) {
            showNotification('El descuento debe estar entre 0 y el subtotal.', 'warning');
            descuentoInput.focus();
            return;
        }
        document.getElementById('descuentoHidden').value = descuento.toFixed(2);

        // Set confirm modal details
        document.getElementById('confirmTotal').textContent = moneda + totalActual.toFixed(2);
        const documentLabels = {
            nota: 'Nota de venta',
            boleta: 'Boleta',
            factura: 'Factura'
        };
        document.getElementById('confirmDocumentType').textContent = documentLabels[tipoComprobanteActual];

        const fiscalCustomer = document.getElementById('confirmFiscalCustomer');
        if (tipoComprobanteActual === 'nota') {
            fiscalCustomer.innerHTML = '<span class="text-muted">Venta interna con nota de venta.</span>';
        } else {
            const customerName = clienteFiscal.nombre || 'Público general';
            const customerDocument = clienteFiscal.documento || 'Sin documento';
            fiscalCustomer.innerHTML = `
                <div class="fw-bold text-dark mb-1"><i class="fas fa-user me-1 text-primary"></i>${escapeHtml(customerName)}</div>
                <div class="text-muted">${escapeHtml(document.getElementById('documentType').value.toUpperCase())}: ${escapeHtml(customerDocument)}</div>
                ${clienteFiscal.direccion ? `<div class="text-muted"><i class="fas fa-map-marker-alt me-1"></i>${escapeHtml(clienteFiscal.direccion)}</div>` : ''}
                <div class="text-success fw-semibold mt-1">El precio final incluye los impuestos aplicables según cada producto.</div>
            `;
        }

        let detalles = Object.values(cart).map(i => `• ${escapeHtml(i.nombre)} x${Number(i.cantidad)} = ${escapeHtml(moneda)}${(Number(i.precio) * Number(i.cantidad)).toFixed(2)}`).join('<br>');
        if (descuento > 0) detalles += `<br><strong class="text-danger">Descuento aplicado: -${moneda}${descuento.toFixed(2)}</strong>`;
        const informacionAdicional = document.getElementById('additionalInformation').value.trim();
        if (informacionAdicional) detalles += `<hr class="my-2"><strong>Información:</strong><br>${escapeHtml(informacionAdicional)}`;
        document.getElementById('confirmDetalles').innerHTML = detalles;

        new bootstrap.Modal(document.getElementById('confirmModal')).show();
    }

    function showNotification(msg, type) {
        const el = document.getElementById('posNotification');
        el.innerHTML = `<div class="alert alert-${type} shadow-lg border-0 fw-semibold"><i class="fas fa-info-circle me-2"></i>${escapeHtml(msg)}</div>`;
        el.style.display = 'block';
        setTimeout(() => { el.style.display = 'none'; }, 2500);
    }

    // Category filter
    document.querySelectorAll('.cat-pill').forEach(pill => {
        pill.addEventListener('click', function() {
            document.querySelectorAll('.cat-pill').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            const cat = this.dataset.cat;
            document.querySelectorAll('.product-item').forEach(item => {
                item.style.display = (cat === 'all' || item.dataset.cat === cat) ? '' : 'none';
            });
        });
    });

    // Search filter
    document.getElementById('searchProducto').addEventListener('input', function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('.product-item').forEach(item => {
            item.style.display = item.dataset.nombre.includes(term) ? '' : 'none';
        });
    });

    // Init
    setMetodo('efectivo');
    setTipoComprobante('boleta');
    document.getElementById('documentType').addEventListener('change', syncLookupType);
    document.getElementById('lookupDocumentButton').addEventListener('click', consultarDocumento);
    document.getElementById('editCustomerButton').addEventListener('click', openCustomerEditor);
    document.getElementById('saveCustomerButton').addEventListener('click', saveCustomerData);
    document.querySelectorAll('.metodo-btn').forEach(button => {
        button.addEventListener('click', () => setMetodo(button.dataset.metodo));
    });
    document.getElementById('cashReceived').addEventListener('input', function() {
        this.classList.remove('is-invalid');
        calcularVuelto();
    });
    document.getElementById('documentNumber').addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '');
        this.classList.remove('is-invalid');
        if (this.value !== clienteFiscal.documento) {
            document.getElementById('fiscalName').value = '';
            document.getElementById('fiscalAddress').value = '';
            clienteFiscal.clienteId = null;
            document.getElementById('clienteId').value = '';
        }
        clienteFiscal.verificado = false;
        syncFiscalPreview();
    });
    renderCart();
    </script>
</body>
</html>
