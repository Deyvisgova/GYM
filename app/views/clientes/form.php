<?php
$editing = isset($cliente);
$value = static fn(string $key, string $default = ''): string => htmlspecialchars((string) ($cliente[$key] ?? $default));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $editing ? 'Editar' : 'Nuevo' ?> cliente - Gym System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/gym-theme.css?v=<?= time() ?>">
    <style>
        .client-form-card { max-width: 850px; margin: 0 auto; }
        .lookup-box { background: linear-gradient(135deg, #f4f5ff, #f8fafc); border: 1px solid #e5e7ff; }
        @media (max-width: 575.98px) { .client-form-page { padding: 12px !important; margin-top: 1rem !important; } .client-form-card .card-body { padding: 18px !important; } }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/../inc/navbar.php'; ?>

<main class="container-fluid px-4 mt-5 mb-5 client-form-page">
    <div class="card module-container border-0 client-form-card">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="client-avatar bg-primary bg-opacity-10 text-primary rounded-circle d-grid" style="width:58px;height:58px;place-items:center"><i class="fas <?= $editing ? 'fa-user-edit' : 'fa-user-plus' ?> fs-4"></i></span>
                <div>
                    <h1 class="h4 fw-bold text-dark mb-1"><?= $editing ? 'Editar cliente' : 'Registrar cliente' ?></h1>
                    <p class="text-muted small mb-0">Datos que se utilizarán en boletas y facturas.</p>
                </div>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-warning border-0 rounded-3"><?= ($_GET['error'] ?? '') === 'telefono' ? 'El teléfono debe contener exactamente 9 números.' : 'Revise el documento y los datos ingresados. El DNI o RUC podría estar registrado.' ?></div>
            <?php endif; ?>

            <form action="/clientes/<?= $editing ? 'actualizar' : 'guardar' ?>" method="POST" id="clienteForm">
                <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $cliente['id'] ?>"><?php endif; ?>

                <div class="lookup-box rounded-4 p-3 mb-4">
                    <label class="form-label fw-bold small text-uppercase text-muted">Documento fiscal</label>
                    <div class="row g-2">
                        <div class="col-4 col-md-3">
                            <select class="form-select" name="tipo" id="tipoDocumento" aria-label="Tipo de documento">
                                <option value="dni" <?= $value('tipo_documento', 'dni') === 'dni' ? 'selected' : '' ?>>DNI</option>
                                <option value="ruc" <?= $value('tipo_documento') === 'ruc' ? 'selected' : '' ?>>RUC</option>
                            </select>
                        </div>
                        <div class="col-8 col-md-6">
                            <input type="text" inputmode="numeric" class="form-control" name="documento" id="numeroDocumento" value="<?= $value('numero_documento') ?>" required aria-label="Número de documento">
                        </div>
                        <div class="col-12 col-md-3 d-grid">
                            <button type="button" class="btn btn-primary fw-bold" id="consultarDocumento"><i class="fas fa-search me-1"></i>Consultar</button>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label for="nombre" class="form-label fw-bold">Nombre o razón social</label>
                        <input type="text" class="form-control" name="nombre" id="nombre" value="<?= $value('nombre_razon_social') ?>" required>
                    </div>
                    <div class="col-12">
                        <label for="direccion" class="form-label fw-bold">Dirección fiscal</label>
                        <input type="text" class="form-control" name="direccion" id="direccion" value="<?= $value('direccion') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="telefono" class="form-label fw-bold">Teléfono</label>
                        <input type="tel" inputmode="numeric" maxlength="9" pattern="[0-9]{9}" title="Ingrese exactamente 9 números" class="form-control" name="telefono" id="telefono" value="<?= $value('telefono') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label fw-bold">Correo electrónico</label>
                        <input type="email" class="form-control" name="email" id="email" value="<?= $value('email') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="estado" class="form-label fw-bold">Estado</label>
                        <select class="form-select" name="estado" id="estado">
                            <option value="activo" <?= $value('estado', 'activo') === 'activo' ? 'selected' : '' ?>>Activo</option>
                            <option value="inactivo" <?= $value('estado') === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 mt-5">
                    <a href="/clientes/index" class="btn btn-light border rounded-pill fw-bold px-4">Cancelar</a>
                    <button type="submit" class="btn btn-success rounded-pill fw-bold px-4"><i class="fas fa-save me-2"></i><?= $editing ? 'Actualizar' : 'Guardar' ?> cliente</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
<script>
(() => {
    const type = document.getElementById('tipoDocumento');
    const documentInput = document.getElementById('numeroDocumento');
    const lookup = document.getElementById('consultarDocumento');
    const phoneInput = document.getElementById('telefono');
    function syncType() {
        const length = type.value === 'ruc' ? 11 : 8;
        documentInput.maxLength = length;
        documentInput.placeholder = `Ingrese ${length} dígitos`;
        documentInput.value = documentInput.value.replace(/\D/g, '').slice(0, length);
    }
    type.addEventListener('change', syncType);
    documentInput.addEventListener('input', () => documentInput.value = documentInput.value.replace(/\D/g, ''));
    phoneInput.addEventListener('input', () => phoneInput.value = phoneInput.value.replace(/\D/g, '').slice(0, 9));
    lookup.addEventListener('click', async () => {
        const length = type.value === 'ruc' ? 11 : 8;
        if (documentInput.value.length !== length) {
            documentInput.classList.add('is-invalid');
            documentInput.focus();
            return;
        }
        documentInput.classList.remove('is-invalid');
        lookup.disabled = true;
        try {
            const response = await fetch('/consultaDocumento/buscar', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({tipo: type.value, documento: documentInput.value})
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error();
            document.getElementById('nombre').value = result.data.nombre || '';
            document.getElementById('direccion').value = result.data.direccion || '';
        } catch (error) {
            document.getElementById('nombre').focus();
        } finally {
            lookup.disabled = false;
        }
    });
    syncType();
})();
</script>
</body>
</html>
