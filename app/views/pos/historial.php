<?php
if (!isset($_SESSION['user_id'])) { header('Location: /auth/index'); exit; }
require_once '../app/models/Configuracion.php';
$config = Configuracion::getInfo();
$moneda = $config['moneda'] ?? 'S/';
$mismoDia = $desde === $hasta;
$periodo = $mismoDia ? date('d/m/Y', strtotime($desde)) : date('d/m/Y', strtotime($desde)) . ' al ' . date('d/m/Y', strtotime($hasta));
$metodos = [
    'efectivo' => ['Efectivo', 'fa-money-bill-wave', 'success'],
    'tarjeta' => ['Tarjeta', 'fa-credit-card', 'primary'],
    'billetera' => ['Yape / Plin', 'fa-mobile-screen-button', 'purple'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Ventas - <?= htmlspecialchars($config['nombre_sistema'] ?? 'Gym System') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/gym-theme.css?v=<?= time() ?>">
    <style>
        .sales-page { max-width: 1320px; margin: 0 auto; }
        .summary-main, .method-card, .sale-card { border: 0; border-radius: 18px; background: #fff; box-shadow: 0 8px 28px rgba(30,41,59,.06); }
        .summary-main { background: linear-gradient(135deg,#6366f1,#4f46e5); color:#fff; }
        .method-card { padding: 18px; height:100%; }
        .method-icon { width:42px; height:42px; display:grid; place-items:center; border-radius:13px; }
        .bg-purple-soft { background:#ede9fe; color:#6d28d9; }
        .sale-card { padding:18px 20px; transition:.15s ease; }
        .sale-card:hover { transform:translateY(-2px); box-shadow:0 12px 30px rgba(30,41,59,.1); }
        .method-badge { display:inline-flex; align-items:center; padding:6px 11px; border-radius:999px; font-size:.75rem; font-weight:700; }
        .method-efectivo { background:#d1fae5; color:#065f46; }
        .method-tarjeta { background:#dbeafe; color:#1e40af; }
        .method-billetera { background:#ede9fe; color:#5b21b6; }
        .sale-total { min-width:110px; }
        @media (max-width: 767.98px) {
            .sales-page { padding:12px !important; margin-top:1rem !important; }
            .summary-main { padding:20px !important; }
            .sale-card { padding:16px; }
            .sale-line { align-items:flex-start !important; }
            .sale-total { min-width:0; width:100%; text-align:left !important; border-top:1px solid #eef2f7; padding-top:12px; margin-top:4px; }
        }
    </style>
</head>
<body class="bg-light">
<?php require_once '../app/views/inc/navbar.php'; ?>

<main class="container-fluid px-4 mt-4 mb-5 sales-page">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold text-dark mb-1"><i class="fas fa-chart-column text-primary me-2"></i><?= $esAdmin ? 'Ventas por vendedor' : 'Mis ventas' ?></h1>
            <p class="text-muted mb-0"><?= $esAdmin ? 'Consulta el rendimiento del equipo o de un vendedor.' : 'Solo se muestran las ventas realizadas por tu usuario.' ?></p>
        </div>
        <a href="/pos/index" class="btn btn-outline-primary rounded-pill fw-bold"><i class="fas fa-cash-register me-2"></i>Ir al POS</a>
    </div>

    <section class="summary-main p-4 mb-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div><small class="text-uppercase fw-bold opacity-75">Total del período</small><h2 class="display-6 fw-bold mb-0"><?= $moneda ?><?= number_format($totalVentas, 2) ?></h2></div>
            <div class="text-md-end"><div class="fw-bold fs-5"><?= $cantVentas ?> <?= $cantVentas === 1 ? 'venta' : 'ventas' ?></div><small class="opacity-75"><i class="fas fa-calendar-day me-1"></i><?= $periodo ?></small></div>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <?php foreach ($metodos as $clave => [$titulo, $icono, $color]): ?>
        <div class="col-12 col-md-4">
            <section class="method-card d-flex align-items-center gap-3">
                <span class="method-icon <?= $color === 'purple' ? 'bg-purple-soft' : 'bg-' . $color . ' bg-opacity-10 text-' . $color ?>"><i class="fas <?= $icono ?>"></i></span>
                <div><small class="text-muted fw-semibold"><?= $titulo ?></small><h4 class="fw-bold mb-0 text-dark"><?= $moneda ?><?= number_format($totalesMetodo[$clave], 2) ?></h4></div>
            </section>
        </div>
        <?php endforeach; ?>
    </div>

    <section class="module-container mb-4">
        <form method="GET" action="/pos/historial" class="row g-3 align-items-end">
            <div class="col-6 col-lg-2"><label class="form-label fw-bold small">Desde</label><input type="date" name="desde" class="form-control" value="<?= htmlspecialchars($desde) ?>"></div>
            <div class="col-6 col-lg-2"><label class="form-label fw-bold small">Hasta</label><input type="date" name="hasta" class="form-control" value="<?= htmlspecialchars($hasta) ?>"></div>
            <?php if ($esAdmin): ?>
            <div class="col-12 col-lg-3">
                <label class="form-label fw-bold small">Vendedor</label>
                <select name="vendedor_id" class="form-select">
                    <option value="0">Todos los vendedores</option>
                    <?php foreach ($vendedores as $vendedor): ?><option value="<?= (int) $vendedor['id'] ?>" <?= (int) $vendedorId === (int) $vendedor['id'] ? 'selected' : '' ?>><?= htmlspecialchars($vendedor['nombre']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-12 <?= $esAdmin ? 'col-lg-3' : 'col-lg-6' ?>"><label class="form-label fw-bold small">Buscar cliente</label><input type="search" name="busqueda" class="form-control" placeholder="Nombre del cliente" value="<?= htmlspecialchars($busqueda) ?>"></div>
            <div class="col-12 col-lg-2 d-flex gap-2"><button class="btn btn-primary fw-bold flex-fill"><i class="fas fa-filter me-1"></i>Aplicar</button><a href="/pos/historial" class="btn btn-light border" title="Limpiar filtros"><i class="fas fa-rotate-left"></i></a></div>
        </form>
    </section>

    <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 fw-bold mb-0">Operaciones encontradas</h2><span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2"><?= $cantVentas ?></span></div>
    <section class="d-grid gap-3" id="salesList">
        <?php if (!$ventas): ?>
            <div class="module-container text-center py-5 text-muted"><i class="fas fa-receipt fa-2x mb-3 opacity-50"></i><p class="mb-0">No hay ventas para los filtros seleccionados.</p></div>
        <?php endif; ?>
        <?php foreach ($ventas as $venta): $info = $metodos[$venta['metodo_pago']] ?? ['Otro','fa-circle','secondary']; ?>
            <article class="sale-card">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3 sale-line">
                    <div class="d-flex gap-3">
                        <div class="method-icon bg-primary bg-opacity-10 text-primary flex-shrink-0"><i class="fas fa-receipt"></i></div>
                        <div>
                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1"><strong>Venta #<?= (int) $venta['id'] ?></strong><span class="method-badge method-<?= htmlspecialchars($venta['metodo_pago']) ?>"><i class="fas <?= $info[1] ?> me-1"></i><?= $info[0] ?></span><span class="badge bg-light text-dark border"><?= htmlspecialchars(ucfirst($venta['tipo_comprobante'] ?? 'boleta')) ?></span></div>
                            <div class="fw-semibold text-dark"><?= htmlspecialchars($venta['cliente']) ?></div>
                            <small class="text-muted"><i class="far fa-clock me-1"></i><?= date('d/m/Y H:i', strtotime($venta['fecha'])) ?><?php if ($esAdmin): ?> · <i class="fas fa-user-tie mx-1"></i><?= htmlspecialchars($venta['cajero']) ?><?php endif; ?></small>
                            <?php if ((float) $venta['descuento'] > 0): ?><div class="small text-danger mt-1">Descuento: -<?= $moneda ?><?= number_format($venta['descuento'], 2) ?></div><?php endif; ?>
                            <?php if (!empty($venta['referencia_pago'])): ?><div class="small text-muted mt-1">Operación: <?= htmlspecialchars($venta['referencia_pago']) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="sale-total text-end align-self-center">
                        <small class="text-muted d-block">Total</small>
                        <strong class="fs-4 text-dark"><?= $moneda ?><?= number_format($venta['total'], 2) ?></strong>
                        <div class="d-flex flex-wrap justify-content-md-end gap-1 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill detail-button" data-id="<?= (int) $venta['id'] ?>" data-total="<?= htmlspecialchars($moneda . number_format($venta['total'], 2), ENT_QUOTES) ?>" data-client="<?= htmlspecialchars($venta['cliente'], ENT_QUOTES) ?>"><i class="fas fa-eye me-1"></i>Detalle</button>
                            <a href="/ticket/generar/<?= (int)$venta['id'] ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill" title="Descargar ticket térmico"><i class="fas fa-receipt me-1"></i>80 mm</a>
                            <a href="/ticket/generarA4/<?= (int)$venta['id'] ?>" target="_blank" class="btn btn-sm btn-outline-success rounded-pill" title="Descargar comprobante A4"><i class="fas fa-file-pdf me-1"></i>A4</a>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</main>

<div class="modal fade" id="detalleModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden"><div class="modal-header bg-primary text-white border-0"><div><small class="opacity-75">Detalle de venta</small><h5 class="modal-title fw-bold" id="modalVentaId"></h5></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body p-4"><div class="d-flex justify-content-between mb-3"><div><small class="text-muted">Cliente</small><div class="fw-bold" id="modalCliente"></div></div><div class="text-end"><small class="text-muted">Total</small><div class="fw-bold text-primary fs-5" id="modalTotal"></div></div></div><div id="detalleBody"></div></div></div></div></div>

<?php require_once '../app/views/inc/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const detalleModal = new bootstrap.Modal(document.getElementById('detalleModal'));
const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
document.querySelectorAll('.detail-button').forEach(button => button.addEventListener('click', async () => {
    document.getElementById('modalVentaId').textContent = 'Venta #' + button.dataset.id;
    document.getElementById('modalCliente').textContent = button.dataset.client;
    document.getElementById('modalTotal').textContent = button.dataset.total;
    document.getElementById('detalleBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
    detalleModal.show();
    try {
        const response = await fetch('/pos/detalleVenta/' + button.dataset.id);
        const items = await response.json();
        if (!response.ok || !Array.isArray(items)) throw new Error();
        if (!items.length) { document.getElementById('detalleBody').innerHTML = '<p class="text-muted text-center">Sin productos registrados.</p>'; return; }
        document.getElementById('detalleBody').innerHTML = items.map(item => `<div class="d-flex justify-content-between gap-3 border-bottom py-2"><div><strong>${escapeHtml(item.nombre)}</strong><small class="d-block text-muted">${Number(item.cantidad)} × ${Number(item.precio_unitario).toFixed(2)}</small></div><strong>${Number(item.subtotal).toFixed(2)}</strong></div>`).join('');
    } catch (error) { document.getElementById('detalleBody').innerHTML = '<p class="text-danger text-center">No se pudo cargar el detalle.</p>'; }
}));
</script>
</body>
</html>
