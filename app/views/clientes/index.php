<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes - Gym System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/gym-theme.css?v=<?= time() ?>">
    <style>
        .client-avatar { width: 42px; height: 42px; display: grid; place-items: center; border-radius: 13px; background: #eef2ff; color: #6366f1; }
        .document-pill { background: #f4f5ff; color: #4f46e5; border: 1px solid #e0e3ff; }
        .client-table th { white-space: nowrap; }
        @media (max-width: 767.98px) {
            .clientes-page { padding-left: 12px !important; padding-right: 12px !important; margin-top: 1rem !important; }
            .client-table thead { display: none; }
            .client-table, .client-table tbody, .client-table tr, .client-table td { display: block; width: 100%; }
            .client-table tr { border: 1px solid #e8eaf2; border-radius: 16px; padding: 12px; margin-bottom: 12px; background: #fff; }
            .client-table td { border: 0; padding: 5px 2px; }
            .client-table td[data-label]::before { content: attr(data-label); display: block; color: #94a3b8; font-size: .68rem; font-weight: 800; text-transform: uppercase; margin-bottom: 2px; }
            .client-table .client-actions { display: flex; justify-content: flex-end; border-top: 1px solid #eef0f5; margin-top: 8px; padding-top: 10px; }
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/../inc/navbar.php'; ?>

<main class="container-fluid px-4 mt-5 mb-5 clientes-page">
    <section class="module-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <div class="text-primary fw-bold small text-uppercase mb-1">Datos fiscales</div>
                <h2 class="h4 fw-bold text-dark mb-1"><i class="fas fa-address-book me-2 text-primary"></i>Directorio de Clientes</h2>
                <p class="text-muted mb-0 small">DNI y RUC guardados para boletas y facturas.</p>
            </div>
            <a href="/clientes/crear" class="btn btn-primary rounded-pill fw-bold px-4 shadow-sm">
                <i class="fas fa-user-plus me-2"></i>Nuevo cliente
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success border-0 rounded-3 py-2"><i class="fas fa-check-circle me-2"></i>Los datos del cliente se guardaron correctamente.</div>
        <?php endif; ?>

        <div class="row g-2 mb-4">
            <div class="col-12 col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="searchCliente" class="form-control border-start-0" placeholder="Buscar por nombre, DNI, RUC o socio...">
                </div>
            </div>
            <div class="col-7 col-md-3">
                <select id="filterTipo" class="form-select">
                    <option value="">DNI y RUC</option>
                    <option value="dni">Solo DNI</option>
                    <option value="ruc">Solo RUC</option>
                </select>
            </div>
            <div class="col-5 col-md-2 d-flex align-items-center justify-content-end">
                <span class="badge bg-primary rounded-pill px-3 py-2" id="clienteCount"></span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle client-table mb-0" id="tblClientes">
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>Documento</th>
                        <th>Contacto</th>
                        <th>Socio relacionado</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($clientes as $cliente): ?>
                    <tr data-tipo="<?= htmlspecialchars($cliente['tipo_documento']) ?>">
                        <td data-label="Cliente">
                            <div class="d-flex align-items-center gap-2">
                                <span class="client-avatar"><i class="fas <?= $cliente['tipo_documento'] === 'ruc' ? 'fa-building' : 'fa-user' ?>"></i></span>
                                <div>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($cliente['nombre_razon_social']) ?></div>
                                    <?php if (!empty($cliente['direccion'])): ?><small class="text-muted"><?= htmlspecialchars($cliente['direccion']) ?></small><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td data-label="Documento"><span class="badge document-pill rounded-pill px-3 py-2"><?= strtoupper($cliente['tipo_documento']) ?> <?= htmlspecialchars($cliente['numero_documento']) ?></span></td>
                        <td data-label="Contacto">
                            <div class="small"><?= htmlspecialchars($cliente['telefono'] ?: 'Sin teléfono') ?></div>
                            <div class="small text-muted"><?= htmlspecialchars($cliente['email'] ?: 'Sin correo') ?></div>
                        </td>
                        <td data-label="Socio relacionado">
                            <?php if (!empty($cliente['socios_vinculados'])): ?>
                                <span class="text-success small fw-semibold"><i class="fas fa-link me-1"></i><?= htmlspecialchars($cliente['socios_vinculados']) ?></span>
                            <?php else: ?><span class="text-muted small">Cliente externo</span><?php endif; ?>
                        </td>
                        <td data-label="Estado"><span class="badge rounded-pill <?= $cliente['estado'] === 'activo' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst($cliente['estado']) ?></span></td>
                        <td class="text-end client-actions">
                            <div class="d-inline-flex gap-2">
                                <a href="/clientes/editar/<?= (int) $cliente['id'] ?>" class="btn btn-light border btn-sm rounded-circle" title="Editar"><i class="fas fa-pen text-primary"></i></a>
                                <a href="/clientes/cambiarEstado/<?= (int) $cliente['id'] ?>/<?= $cliente['estado'] === 'activo' ? 'inactivo' : 'activo' ?>" class="btn btn-light border btn-sm rounded-circle btn-confirm" data-title="¿Cambiar el estado de este cliente?" title="<?= $cliente['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?>"><i class="fas <?= $cliente['estado'] === 'activo' ? 'fa-toggle-on text-success' : 'fa-toggle-off text-muted' ?>"></i></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div id="emptyClientes" class="text-center py-5 d-none">
            <i class="fas fa-search fs-2 text-muted mb-2"></i>
            <p class="text-muted mb-0">No se encontraron clientes.</p>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
<script>
(() => {
    const search = document.getElementById('searchCliente');
    const type = document.getElementById('filterTipo');
    const rows = Array.from(document.querySelectorAll('#tblClientes tbody tr'));
    const count = document.getElementById('clienteCount');
    const empty = document.getElementById('emptyClientes');
    function filterClients() {
        const term = search.value.toLowerCase().trim();
        let visible = 0;
        rows.forEach(row => {
            const show = (!term || row.textContent.toLowerCase().includes(term)) && (!type.value || row.dataset.tipo === type.value);
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        count.textContent = visible + (visible === 1 ? ' cliente' : ' clientes');
        empty.classList.toggle('d-none', visible !== 0);
    }
    search.addEventListener('input', filterClients);
    type.addEventListener('change', filterClients);
    filterClients();
})();
</script>
</body>
</html>
