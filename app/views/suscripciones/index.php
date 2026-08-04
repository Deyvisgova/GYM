<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suscripciones - <?= $config['nombre_sistema'] ?? 'Gym System' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/gym-theme.css?v=<?= time() ?>">
</head>
<body class="bg-light">

    <?php require_once '../app/views/inc/navbar.php'; ?>

    <div class="container-fluid px-4 mt-5 mb-5">
        <div class="module-container">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                <h2 class="h4 mb-0 text-secondary fw-bold">
                    <i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Suscripciones
                </h2>
                <div class="d-flex gap-2 align-items-center flex-wrap">
                    <a href="/promociones/index" class="btn btn-warning btn-sm rounded-pill fw-bold px-3 shadow-sm">
                        <i class="fas fa-gift me-1"></i> Promociones
                    </a>
                    <button onclick="ExportHelper.toExcel('tblSuscripciones', 'Suscripciones', 'Listado de Suscripciones')" class="btn btn-success btn-sm rounded-pill fw-bold px-3 shadow-sm">
                        <i class="fas fa-file-excel me-1"></i> Excel
                    </button>
                    <button onclick="ExportHelper.toPDF('tblSuscripciones', 'Suscripciones', 'Listado de Suscripciones')" class="btn btn-danger btn-sm rounded-pill fw-bold px-3 shadow-sm">
                        <i class="fas fa-file-pdf me-1"></i> PDF
                    </button>
                    <button onclick="ExportHelper.print('tblSuscripciones', 'Listado de Suscripciones')" class="btn btn-secondary btn-sm rounded-pill fw-bold px-3 shadow-sm">
                        <i class="fas fa-print me-1"></i> Imprimir
                    </button>
                    <a href="/suscripciones/crear" class="btn btn-primary btn-sm rounded-pill fw-bold px-3 shadow-sm">
                        <i class="fas fa-plus me-1"></i> Nueva Suscripción
                    </a>
                </div>
            </div>
            <?php if (($_GET['success'] ?? '') === 'cobro_registrado'): ?>
                <div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i>Pago registrado. La suscripción iniciará con la primera asistencia.</div>
            <?php endif; ?>
            <?php if (($_GET['success'] ?? '') === 'congelada'): ?><div class="alert alert-info border-0 shadow-sm"><i class="fas fa-snowflake me-2"></i>Membresía congelada. El acceso se reanudará el <strong><?= !empty($_GET['retorno']) ? date('d/m/Y', strtotime($_GET['retorno'])) : '' ?></strong>.</div><?php endif; ?>
            <?php if (($_GET['success'] ?? '') === 'reactivada'): ?><div class="alert alert-success border-0 shadow-sm"><i class="fas fa-play-circle me-2"></i>Membresía reactivada y vencimiento ajustado.</div><?php endif; ?>
            <?php if (!empty($_GET['error'])): ?><div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-circle-exclamation me-2"></i>No se pudo procesar la pausa. La membresía debe estar activa.</div><?php endif; ?>

            <div class="alert alert-light border d-flex align-items-center gap-2 mb-3">
                <i class="fas fa-circle-info text-primary"></i>
                <span>Cada socio aparece una sola vez. Abra su perfil para revisar todos sus planes, pagos, pausas y comprobantes.</span>
            </div>
            <div class="table-responsive">
                <table id="tblSuscripciones" class="table table-hover align-middle table-data border-0">
                    <thead><tr>
                        <th class="border-0 bg-transparent text-muted">Socio</th>
                        <th class="border-0 bg-transparent text-muted">Membresía actual</th>
                        <th class="border-0 bg-transparent text-muted">Próxima membresía</th>
                        <th class="border-0 bg-transparent text-muted">Historial</th>
                        <th class="border-0 bg-transparent text-muted">Estado</th>
                        <th class="border-0 bg-transparent text-muted">Acciones</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($sociosSuscripciones as $fila):
                        $actual = $fila['actual'];
                        $proxima = $fila['pendiente'];
                        $referencia = $actual ?: ($proxima ?: $fila['ultima']);
                        $estado = $actual ? $actual['estado'] : ($proxima ? 'pendiente' : 'vencida');
                    ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex justify-content-center align-items-center flex-shrink-0" style="width:38px;height:38px"><i class="fas fa-user"></i></div>
                                    <div><strong><?= htmlspecialchars($fila['nombre_socio']) ?></strong><small class="d-block text-muted">DNI <?= htmlspecialchars($fila['dni_socio']) ?></small></div>
                                </div>
                            </td>
                            <td>
                                <?php if ($actual): foreach($fila['actuales'] as $membresiaActual): ?>
                                    <div class="<?= $membresiaActual !== end($fila['actuales']) ? 'border-bottom pb-2 mb-2' : '' ?>"><span class="badge text-white mb-1" style="background:<?= htmlspecialchars($membresiaActual['disciplina_color'] ?? '#6366F1') ?>"><?= htmlspecialchars($membresiaActual['disciplina_nombre'] ?? 'General') ?></span><strong class="d-block text-dark"><?= htmlspecialchars($membresiaActual['nombre_plan']) ?></strong>
                                    <small class="d-block text-muted"><?= $membresiaActual['fecha_inicio'] ? date('d/m/Y', strtotime($membresiaActual['fecha_inicio'])) : 'Primera asistencia' ?> — <?= $membresiaActual['fecha_fin'] ? date('d/m/Y', strtotime($membresiaActual['fecha_fin'])) : 'Por calcular' ?></small></div>
                                <?php endforeach; else: ?><span class="text-muted">Sin plan vigente</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($proxima): foreach($fila['pendientes'] as $membresiaPendiente): ?>
                                    <div class="mb-2"><small class="d-block text-muted"><?= htmlspecialchars($membresiaPendiente['disciplina_nombre'] ?? 'General') ?></small><strong class="text-primary"><?= htmlspecialchars($membresiaPendiente['nombre_plan']) ?></strong><small class="d-block text-muted">Pagada · pendiente de inicio</small></div>
                                <?php endforeach; else: ?><span class="text-muted">Sin renovación pendiente</span><?php endif; ?>
                            </td>
                            <td>
                                <strong><?= (int)$fila['total_membresias'] ?> plan<?= (int)$fila['total_membresias'] === 1 ? '' : 'es' ?></strong>
                                <small class="d-block text-muted">Pagos registrados: <?= $config['moneda'] ?><?= number_format($fila['total_pagado'], 2) ?></small>
                            </td>
                            <td>
                                <?php if ($estado === 'activa'): ?><span class="badge badge-soft-success rounded-pill px-3 py-2"><i class="fas fa-check-circle me-1"></i>Activa</span>
                                <?php elseif ($estado === 'congelada'): ?><span class="badge bg-info-subtle text-info-emphasis rounded-pill px-3 py-2"><i class="fas fa-snowflake me-1"></i>Congelada</span>
                                <?php elseif ($estado === 'pendiente'): ?><span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2"><i class="fas fa-hourglass-start me-1"></i>Pendiente</span>
                                <?php else: ?><span class="badge badge-soft-danger rounded-pill px-3 py-2"><i class="fas fa-circle-xmark me-1"></i>Sin vigencia</span><?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="/progreso/ver/<?= (int)$fila['socio_id'] ?>?tab=membresias" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" title="Ver perfil completo"><i class="fas fa-eye me-1"></i>Perfil</a>
                                    <a href="/suscripciones/crear?socio_id=<?= (int)$fila['socio_id'] ?>" class="btn btn-outline-primary btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width:32px;height:32px" title="Renovar"><i class="fas fa-rotate"></i></a>
                                    <?php if ($actual && $actual['estado'] === 'activa'): ?>
                                        <button type="button" class="btn btn-outline-info btn-sm rounded-circle freeze-subscription d-flex align-items-center justify-content-center" style="width:32px;height:32px" title="Congelar membresía" data-id="<?= (int)$actual['id'] ?>" data-socio="<?= htmlspecialchars($fila['nombre_socio'], ENT_QUOTES) ?>" data-plan="<?= htmlspecialchars($actual['nombre_plan'], ENT_QUOTES) ?>" data-vencimiento="<?= htmlspecialchars($actual['fecha_fin']) ?>"><i class="fas fa-snowflake"></i></button>
                                    <?php elseif ($actual && $actual['estado'] === 'congelada'): ?>
                                        <button type="button" class="btn btn-outline-success btn-sm rounded-circle reactivate-subscription d-flex align-items-center justify-content-center" style="width:32px;height:32px" title="Reactivar ahora" data-action="/suscripciones/reactivar/<?= (int)$actual['id'] ?>" data-socio="<?= htmlspecialchars($fila['nombre_socio'], ENT_QUOTES) ?>"><i class="fas fa-play"></i></button>
                                    <?php endif; ?>
                                    <?php if ($referencia && !empty($referencia['metodo_pago'])): ?><a href="/comprobante/generar/<?= (int)$referencia['id'] ?>" target="_blank" class="btn btn-outline-secondary btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width:32px;height:32px" title="Último comprobante"><i class="fas fa-print"></i></a><?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="freezeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 px-4 pt-4"><div><span class="badge bg-info-subtle text-info-emphasis mb-2"><i class="fas fa-snowflake me-1"></i>Pausa temporal</span><h5 class="modal-title fw-bold">Congelar membresía</h5></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" id="freezeForm"><div class="modal-body px-4">
                <div class="p-3 bg-light rounded-3 mb-3"><strong id="freezeSocio"></strong><br><small class="text-muted" id="freezePlan"></small></div>
                <label class="form-label fw-bold" for="freezeDays">¿Cuántos días estará ausente?</label><input type="number" class="form-control form-control-lg" id="freezeDays" name="dias" min="1" max="365" value="7" required>
                <div class="d-flex gap-2 flex-wrap mt-2"><button type="button" class="btn btn-sm btn-outline-info quick-days" data-days="3">3 días</button><button type="button" class="btn btn-sm btn-outline-info quick-days" data-days="7">1 semana</button><button type="button" class="btn btn-sm btn-outline-info quick-days" data-days="14">2 semanas</button><button type="button" class="btn btn-sm btn-outline-info quick-days" data-days="30">30 días</button></div>
                <label class="form-label fw-bold mt-3" for="freezeReason">Motivo <span class="text-muted fw-normal">(opcional)</span></label><textarea class="form-control" id="freezeReason" name="motivo" rows="2" maxlength="255" placeholder="Viaje, emergencia, salud..."></textarea>
                <div class="alert alert-info mt-3 mb-0"><div><i class="fas fa-calendar-xmark me-2"></i>Pausa: <strong id="freezeRange"></strong></div><div class="mt-1"><i class="fas fa-calendar-check me-2"></i>Nuevo vencimiento: <strong id="freezeNewEnd"></strong></div></div>
            </div><div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-info text-white rounded-pill px-4 fw-bold"><i class="fas fa-snowflake me-2"></i>Confirmar pausa</button></div></form>
        </div></div>
    </div>

    <div class="modal fade" id="reactivateModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 rounded-4 shadow"><div class="modal-body p-4 text-center"><div class="bg-success-subtle text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:64px;height:64px"><i class="fas fa-play fs-3"></i></div><h5 class="fw-bold">¿Reactivar la membresía ahora?</h5><p class="text-muted">Se habilitará el ingreso de <strong id="reactivateSocio"></strong> y solo se compensarán los días realmente pausados.</p><form method="POST" id="reactivateForm" class="d-flex gap-2"><button type="button" class="btn btn-light border rounded-pill w-100" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-success rounded-pill w-100 fw-bold">Sí, reactivar</button></form></div></div></div></div>
    
    <?php require_once '../app/views/inc/footer.php'; ?>
    <script>
    (()=>{const modalEl=document.getElementById('freezeModal'),form=document.getElementById('freezeForm'),days=document.getElementById('freezeDays');let currentEnd='';
    const format=d=>new Intl.DateTimeFormat('es-PE',{day:'2-digit',month:'2-digit',year:'numeric'}).format(d);const parse=s=>{const [y,m,d]=s.split('-').map(Number);return new Date(y,m-1,d)};
    function preview(){const n=Math.max(1,parseInt(days.value||1,10)),today=new Date(),pauseEnd=new Date(today),newEnd=parse(currentEnd),returnDate=new Date(today);pauseEnd.setDate(today.getDate()+n-1);returnDate.setDate(today.getDate()+n);newEnd.setDate(newEnd.getDate()+n);document.getElementById('freezeRange').textContent=`${format(today)} al ${format(pauseEnd)} · retorna ${format(returnDate)}`;document.getElementById('freezeNewEnd').textContent=format(newEnd);}
    document.querySelectorAll('.freeze-subscription').forEach(btn=>btn.addEventListener('click',()=>{form.action='/suscripciones/congelar/'+btn.dataset.id;currentEnd=btn.dataset.vencimiento;document.getElementById('freezeSocio').textContent=btn.dataset.socio;document.getElementById('freezePlan').textContent=btn.dataset.plan+' · vence '+format(parse(currentEnd));days.value=7;document.getElementById('freezeReason').value='';preview();bootstrap.Modal.getOrCreateInstance(modalEl).show();}));days.addEventListener('input',preview);document.querySelectorAll('.quick-days').forEach(btn=>btn.addEventListener('click',()=>{days.value=btn.dataset.days;preview();}));
    const reactivateEl=document.getElementById('reactivateModal'),reactivateForm=document.getElementById('reactivateForm');document.querySelectorAll('.reactivate-subscription').forEach(btn=>btn.addEventListener('click',()=>{reactivateForm.action=btn.dataset.action;document.getElementById('reactivateSocio').textContent=btn.dataset.socio;bootstrap.Modal.getOrCreateInstance(reactivateEl).show();}));})();
    </script>
</body>
</html>
