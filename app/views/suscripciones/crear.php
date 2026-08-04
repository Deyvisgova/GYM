<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cobrar suscripción</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-light">
<?php require_once '../app/views/inc/navbar.php'; ?>
<div class="container-fluid px-3 px-md-4 mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-9">
            <div class="card module-container border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 text-center">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex justify-content-center align-items-center mb-2" style="width:56px;height:56px"><i class="fas fa-file-invoice-dollar fs-3"></i></div>
                    <h4 class="fw-bold text-secondary mb-1">Cobrar suscripción</h4>
                    <p class="text-muted small">El pago se registra ahora; la vigencia inicia con la primera asistencia.</p>
                </div>
                <div class="card-body px-3 px-md-5 pb-5">
                    <?php if (!$cajaAbierta): ?>
                        <div class="alert alert-warning"><i class="fas fa-lock me-2"></i>Debe abrir caja antes de cobrar una suscripción. <a href="/caja/index" class="alert-link">Abrir caja</a></div>
                    <?php endif; ?>
                    <?php if (!empty($_GET['error'])): ?>
                        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= $_GET['error'] === 'renovacion_pendiente' ? 'Este socio ya tiene una renovación pagada y pendiente de activación. No se realizó otro cobro.' : 'No se pudo registrar el cobro. Revise los datos e inténtelo nuevamente.' ?></div>
                    <?php endif; ?>
                    <?php if (!empty($_GET['socio_id'])): ?>
                        <div class="alert alert-success border-0"><i class="fas fa-user-check me-2"></i>Socio registrado y seleccionado. Ahora elija su plan.</div>
                    <?php endif; ?>
                    <form action="/suscripciones/guardar" method="POST" id="formSuscripcion">
                        <div class="row g-4">
                            <div class="col-lg-6">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <label for="buscar_socio" class="form-label fw-bold mb-0">Buscar socio</label>
                                    <a href="/socios/crear?return_to=%2Fsuscripciones%2Fcrear" class="btn btn-sm btn-outline-primary rounded-pill fw-bold px-3" title="Registrar un socio nuevo y volver aquí"><i class="fas fa-user-plus me-1"></i>Nuevo socio</a>
                                </div>
                                <input type="search" class="form-control mb-2" id="buscar_socio" placeholder="Nombre o DNI" autocomplete="off">
                                <select class="form-select" id="socio_id" name="socio_id" required>
                                    <option value="">-- Elija un socio --</option>
                                    <?php foreach ($socios as $socio): if ($socio['estado'] === 'activo'): ?>
                                        <option value="<?= $socio['id'] ?>" data-dni="<?= htmlspecialchars($socio['dni']) ?>" <?= (int) ($_GET['socio_id'] ?? 0) === (int) $socio['id'] ? 'selected' : '' ?>><?= htmlspecialchars($socio['nombre']) ?> (DNI: <?= htmlspecialchars($socio['dni']) ?>)</option>
                                    <?php endif; endforeach; ?>
                                </select>
                                <small class="text-muted" id="resultado_socio"></small>
                            </div>
                            <div class="col-lg-6">
                                <label for="buscar_plan" class="form-label fw-bold">Buscar plan</label>
                                <input type="search" class="form-control mb-2" id="buscar_plan" placeholder="Nombre, precio o duración" autocomplete="off">
                                <select class="form-select" id="plan_id" name="plan_id" required>
                                    <option value="">-- Elija un plan --</option>
                                    <?php foreach ($planes as $plan): if ($plan['estado'] === 'activo'): $cantidadPlan=(int)$plan['duracion_cantidad']; $unidadPlan=$cantidadPlan===1 ? ['dias'=>'día','semanas'=>'semana','meses'=>'mes','anios'=>'año'][$plan['duracion_unidad']] : ['dias'=>'días','semanas'=>'semanas','meses'=>'meses','anios'=>'años'][$plan['duracion_unidad']]; ?>
                                        <option value="<?= $plan['id'] ?>" data-precio="<?= $plan['precio'] ?>" data-disciplina="<?= (int)$plan['disciplina_id'] ?>" data-tipo="<?= htmlspecialchars($plan['disciplina_tipo'] ?? 'libre') ?>"><?= htmlspecialchars($plan['disciplina_nombre'] ?? 'General') ?> · <?= htmlspecialchars($plan['nombre']) ?> - <?= $config['moneda'] ?><?= number_format($plan['precio'], 2) ?> (<?= $cantidadPlan ?> <?= $unidadPlan ?><?= (int) $plan['controla_clases'] === 1 ? ' · ' . (int) $plan['clases_incluidas'] . ' clases' : '' ?>)</option>
                                    <?php endif; endforeach; ?>
                                </select>
                                <small class="text-muted" id="resultado_plan"></small>
                            </div>
                            <div class="col-12 d-none" id="panelGrupo"><label for="grupo_id" class="form-label fw-bold"><i class="fas fa-people-group me-1"></i>Grupo, horario y entrenador</label><select class="form-select" id="grupo_id" name="grupo_id"><option value="">Seleccione un grupo</option><?php foreach($grupos as $g): ?><option value="<?= (int)$g['id'] ?>" data-disciplina="<?= (int)$g['disciplina_id'] ?>"><?= htmlspecialchars($g['nombre']) ?> · <?= htmlspecialchars($g['dias_semana']) ?> · <?= substr($g['hora_inicio'],0,5) ?>-<?= substr($g['hora_fin'],0,5) ?></option><?php endforeach; ?></select><small class="text-muted">El entrenador asignado pertenece a este grupo.</small></div>
                            <div class="col-12 d-none" id="estadoMembresia"></div>
                            <div class="col-12"><div class="alert alert-info border-0 mb-0"><i class="fas fa-person-walking-arrow-right me-2"></i><strong>Inicio automático:</strong> se calculará desde el primer ingreso del socio.</div></div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Comprobante</label>
                                <select class="form-select" name="tipo_comprobante" id="tipo_comprobante">
                                    <option value="boleta">Boleta</option>
                                    <option value="nota">Nota de venta</option>
                                    <option value="factura">Factura</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Método de pago</label>
                                <select class="form-select" name="metodo_pago" id="metodo_pago">
                                    <option value="efectivo">Efectivo</option>
                                    <option value="tarjeta">Tarjeta</option>
                                    <option value="billetera">Billetera digital (Yape / Plin)</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mt-1 d-none" id="panelFactura">
                            <div class="col-md-5"><label class="form-label fw-bold">RUC</label><div class="input-group"><input class="form-control" id="ruc" maxlength="11" inputmode="numeric" placeholder="11 dígitos"><button type="button" class="btn btn-primary" id="consultarRuc"><i class="fas fa-search me-1"></i>Consultar</button></div></div>
                            <div class="col-md-7"><label class="form-label fw-bold">Razón social</label><input class="form-control" id="razonSocial" readonly placeholder="Consulte el RUC"><input type="hidden" name="cliente_id" id="cliente_id"></div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-md-6 d-none" id="panelReferencia"><label class="form-label fw-bold">N.º de operación (opcional)</label><input class="form-control" name="referencia" maxlength="80"></div>
                            <div class="col-md-6" id="panelEfectivo"><label class="form-label fw-bold">Efectivo recibido <span class="text-muted fw-normal">(opcional)</span></label><input type="number" min="0" step="0.01" class="form-control" id="efectivo_recibido" name="efectivo_recibido" placeholder="0.00"><small class="text-muted">Vuelto: <strong id="vuelto"><?= $config['moneda'] ?>0.00</strong></small></div>
                        </div>

                        <div class="alert alert-primary border-0 mt-4 d-flex justify-content-between align-items-center"><span><i class="fas fa-tag me-2"></i>Total de la membresía</span><strong class="fs-4" id="totalPlan"><?= $config['moneda'] ?>0.00</strong></div>
                        <div class="d-flex flex-column-reverse flex-md-row gap-3 mt-4">
                            <a href="/suscripciones/index" class="btn btn-light border rounded-pill fw-bold w-100">Cancelar</a>
                            <button type="submit" id="btnCobrar" class="btn btn-primary rounded-pill fw-bold w-100" <?= !$cajaAbierta ? 'disabled' : '' ?> data-caja-abierta="<?= $cajaAbierta ? '1' : '0' ?>"><i class="fas fa-cash-register me-2"></i>Cobrar suscripción</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once '../app/views/inc/footer.php'; ?>
<script>
function activarBuscador(inputId, selectId, resultId, singular, plural) {
    const input = document.getElementById(inputId), select = document.getElementById(selectId), result = document.getElementById(resultId);
    const base = Array.from(select.options).slice(1).map(o => ({value:o.value,text:o.textContent.trim(),data:{...o.dataset}}));
    const filtrar = () => {
        const term = input.value.toLowerCase().trim(), selected = select.value;
        const matches = base.filter(o => o.text.toLowerCase().includes(term));
        select.innerHTML = '<option value="">-- Elija una opción --</option>';
        matches.forEach(o => { const el = new Option(o.text, o.value, false, o.value === selected); Object.assign(el.dataset, o.data); select.add(el); });
        result.textContent = `${matches.length} ${matches.length === 1 ? singular : plural}`;
        select.dispatchEvent(new Event('change'));
    };
    input.addEventListener('input', filtrar); filtrar();
}
activarBuscador('buscar_socio','socio_id','resultado_socio','socio encontrado','socios encontrados');
activarBuscador('buscar_plan','plan_id','resultado_plan','plan encontrado','planes encontrados');

const moneda = <?= json_encode($config['moneda']) ?>;
const plan = document.getElementById('plan_id'), socio = document.getElementById('socio_id'), metodo = document.getElementById('metodo_pago'), comprobante = document.getElementById('tipo_comprobante');
const panelEstado = document.getElementById('estadoMembresia'), btnCobrar = document.getElementById('btnCobrar');
const fechaPe = valor => valor ? new Date(valor + 'T00:00:00').toLocaleDateString('es-PE') : 'Por calcular';
async function cargarEstadoSocio() {
    panelEstado.classList.add('d-none');
    panelEstado.innerHTML = '';
    btnCobrar.disabled = btnCobrar.dataset.cajaAbierta !== '1';
    const disciplina = plan.selectedOptions[0]?.dataset.disciplina || '';
    if (!socio.value || !disciplina) return;
    panelEstado.classList.remove('d-none');
    panelEstado.innerHTML = '<div class="alert alert-light border mb-0"><i class="fas fa-spinner fa-spin me-2"></i>Revisando membresías...</div>';
    try {
        const response = await fetch('/suscripciones/estadoSocio/' + encodeURIComponent(socio.value) + '/' + encodeURIComponent(disciplina));
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error();
        const actual = result.data.actual, pendiente = result.data.pendiente;
        let html = '';
        if (actual) {
            const clases = actual.clases_incluidas ? `<span class="ms-2"><i class="fas fa-ticket me-1"></i>${actual.clases_usadas}/${actual.clases_incluidas} clases</span>` : '';
            html += `<div class="alert alert-primary border-0 mb-2"><div class="d-flex flex-wrap justify-content-between gap-2"><strong><i class="fas fa-dumbbell me-2"></i>Membresía actual: ${actual.plan_nombre}</strong><span class="badge bg-primary">${actual.estado}</span></div><div class="small mt-2">Vence: <strong>${fechaPe(actual.fecha_fin)}</strong> · ${actual.dias_restantes} días restantes ${clases}</div></div>`;
        }
        if (pendiente) {
            html += `<div class="alert alert-warning border-warning mb-0"><strong><i class="fas fa-clock me-2"></i>Próxima membresía ya pagada: ${pendiente.plan_nombre}</strong><div class="small mt-1">Pago: ${fechaPe((pendiente.fecha_pago || '').slice(0,10))}. Se activará en la primera asistencia cuando termine la actual.</div></div>`;
            btnCobrar.disabled = true;
        } else if (actual) {
            html += `<div class="alert alert-success border-0 mb-0"><i class="fas fa-shield-heart me-2"></i><strong>Puede renovar hoy sin perder días.</strong> El nuevo plan quedará reservado desde el ${fechaPe(actual.disponible_desde)} y se activará con la primera asistencia posterior.</div>`;
        } else {
            html += '<div class="alert alert-success border-0 mb-0"><i class="fas fa-person-walking-arrow-right me-2"></i>No tiene una membresía vigente. El plan iniciará con su primera asistencia.</div>';
        }
        panelEstado.innerHTML = html;
    } catch (_) {
        panelEstado.innerHTML = '<div class="alert alert-warning mb-0">No se pudo verificar el estado. Vuelva a seleccionar al socio.</div>';
        btnCobrar.disabled = true;
    }
}
function total() { return parseFloat(plan.selectedOptions[0]?.dataset.precio || 0); }
function actualizarPago() {
    document.getElementById('totalPlan').textContent = moneda + total().toFixed(2);
    const efectivo = metodo.value === 'efectivo';
    document.getElementById('panelEfectivo').classList.toggle('d-none', !efectivo);
    document.getElementById('panelReferencia').classList.toggle('d-none', efectivo);
    calcularVuelto();
    actualizarGrupos();
}
function actualizarGrupos() {
    const option=plan.selectedOptions[0], panel=document.getElementById('panelGrupo'), select=document.getElementById('grupo_id');
    const grupal=option?.dataset.tipo==='grupal', disciplina=option?.dataset.disciplina;
    panel.classList.toggle('d-none',!grupal); select.required=grupal;
    Array.from(select.options).forEach((o,i)=>{if(i)o.hidden=o.dataset.disciplina!==disciplina;});
    if(!grupal || select.selectedOptions[0]?.dataset.disciplina!==disciplina) select.value='';
}
function calcularVuelto() { const recibido = parseFloat(document.getElementById('efectivo_recibido').value || 0); document.getElementById('vuelto').textContent = moneda + Math.max(0, recibido - total()).toFixed(2); }
plan.addEventListener('change', () => { actualizarPago(); cargarEstadoSocio(); }); metodo.addEventListener('change', actualizarPago); document.getElementById('efectivo_recibido').addEventListener('input', calcularVuelto);
socio.addEventListener('change', cargarEstadoSocio);
comprobante.addEventListener('change', () => { document.getElementById('panelFactura').classList.toggle('d-none', comprobante.value !== 'factura'); if (comprobante.value !== 'factura') document.getElementById('cliente_id').value = ''; });
document.getElementById('consultarRuc').addEventListener('click', async function() {
    const ruc = document.getElementById('ruc').value.trim();
    if (!/^\d{11}$/.test(ruc)) return alert('Ingrese un RUC de 11 dígitos.');
    this.disabled = true;
    try {
        const response = await fetch('/consultaDocumento/buscar', {method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({tipo:'ruc',documento:ruc})});
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'No se pudo consultar el RUC.');
        document.getElementById('cliente_id').value = result.data.cliente_id || '';
        document.getElementById('razonSocial').value = result.data.nombre || '';
    } catch (error) { alert(error.message); } finally { this.disabled = false; }
});
document.getElementById('formSuscripcion').addEventListener('submit', e => {
    if (comprobante.value === 'factura' && !document.getElementById('cliente_id').value) { e.preventDefault(); alert('Consulte y seleccione un RUC válido.'); return; }
    const efectivoValor = document.getElementById('efectivo_recibido').value.trim();
    if (metodo.value === 'efectivo' && efectivoValor !== '' && parseFloat(efectivoValor) < total()) { e.preventDefault(); alert('El efectivo recibido es menor al total.'); }
});
actualizarPago();
cargarEstadoSocio();
</script>
</body>
</html>
