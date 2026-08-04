<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avisos automáticos - LAGOSFIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/gym-theme.css?v=<?= time() ?>">
    <style>
        .notice-stat{border:0;border-radius:18px;box-shadow:0 8px 25px rgba(30,64,175,.08)}
        .notice-icon{width:48px;height:48px;border-radius:15px;display:grid;place-items:center;font-size:1.25rem}
        .notice-card{border:1px solid #e5e7eb;border-radius:16px;padding:16px;background:#fff}
        .notice-message{color:#64748b;font-size:.86rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .status-enviado{background:#dcfce7;color:#15803d}.status-pendiente{background:#e0e7ff;color:#4f46e5}
        .status-sin_configurar{background:#fef3c7;color:#b45309}.status-error{background:#fee2e2;color:#dc2626}
        @media(max-width:767px){.notice-table thead{display:none}.notice-table,.notice-table tbody,.notice-table tr,.notice-table td{display:block;width:100%}.notice-table tr{margin-bottom:14px;border:1px solid #e5e7eb;border-radius:16px;padding:14px}.notice-table td{border:0;padding:5px 0}.notice-table td:last-child{text-align:left!important;padding-top:10px}}
    </style>
</head>
<body>
<?php require_once '../app/views/inc/navbar.php'; ?>
<main class="container-fluid fade-in py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="text-primary fw-bold small text-uppercase">Comunicación con socios</div>
            <h2 class="fw-bold text-dark mb-1"><i class="fab fa-whatsapp text-success me-2"></i>Avisos automáticos</h2>
            <p class="text-muted mb-0">Cumpleaños, vencimientos próximos y recordatorios de renovación, sin mensajes duplicados.</p>
        </div>
        <form action="/notificaciones/procesar" method="POST">
            <button class="btn btn-success rounded-pill px-4 fw-bold"><i class="fab fa-whatsapp me-2"></i>Procesar avisos ahora</button>
        </form>
    </div>

    <?php if(isset($_SESSION['notif_mensaje'])): ?><div class="alert alert-<?= $_SESSION['notif_mensaje']['tipo'] ?> border-0 shadow-sm"><?= $_SESSION['notif_mensaje']['texto'] ?></div><?php unset($_SESSION['notif_mensaje']); endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="card notice-stat h-100"><div class="card-body d-flex gap-3 align-items-center"><span class="notice-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-cake-candles"></i></span><div><div class="fs-3 fw-bold"><?= (int)$resumen['cumpleanios'] ?></div><small class="text-muted">Cumpleaños hoy</small></div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card notice-stat h-100"><div class="card-body d-flex gap-3 align-items-center"><span class="notice-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-hourglass-half"></i></span><div><div class="fs-3 fw-bold"><?= (int)$resumen['vencimiento'] ?></div><small class="text-muted">Por vencer</small></div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card notice-stat h-100"><div class="card-body d-flex gap-3 align-items-center"><span class="notice-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-rotate"></i></span><div><div class="fs-3 fw-bold"><?= (int)$resumen['renovacion'] ?></div><small class="text-muted">Para renovar</small></div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card notice-stat h-100"><div class="card-body d-flex gap-3 align-items-center"><span class="notice-icon bg-success bg-opacity-10 text-success"><i class="fas fa-check-double"></i></span><div><div class="fs-3 fw-bold"><?= (int)$resumen['enviados'] ?></div><small class="text-muted">Enviados hoy</small></div></div></div></div>
    </div>

    <section class="module-container p-0 overflow-hidden">
        <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center"><strong>Historial de avisos</strong><span class="badge bg-primary rounded-pill"><?= count($listaAvisos) ?></span></div>
        <div class="table-responsive p-3">
            <table class="table align-middle notice-table mb-0">
                <thead><tr><th>Socio</th><th>Tipo</th><th>Mensaje</th><th>Fecha</th><th>Estado</th><th class="text-end">Acción</th></tr></thead>
                <tbody>
                <?php if(empty($listaAvisos)): ?><tr><td colspan="6" class="text-center text-muted py-5">No existen avisos para mostrar.</td></tr><?php endif; ?>
                <?php foreach($listaAvisos as $aviso):
                    $telefono=(string)($aviso['telefono']??'');
                    $enlace=$telefono!==''?AvisoWhatsApp::enlaceChat($telefono,$aviso['mensaje']):'';
                    $tipoIcon=['cumpleanios'=>'fa-cake-candles','vencimiento'=>'fa-hourglass-half','renovacion'=>'fa-rotate'][$aviso['tipo']]??'fa-bell';
                ?>
                    <tr>
                        <td><div class="fw-bold text-dark"><?= htmlspecialchars($aviso['nombre']) ?></div><small class="text-muted"><?= htmlspecialchars($telefono ?: 'Sin teléfono') ?></small></td>
                        <td><span class="badge bg-light text-dark border rounded-pill"><i class="fas <?= $tipoIcon ?> me-1"></i><?= ucfirst($aviso['tipo']) ?></span></td>
                        <td style="max-width:360px"><div class="notice-message" title="<?= htmlspecialchars($aviso['mensaje']) ?>"><?= htmlspecialchars($aviso['mensaje']) ?></div></td>
                        <td><?= date('d/m/Y',strtotime($aviso['fecha_evento'])) ?></td>
                        <td><span class="badge rounded-pill status-<?= $aviso['estado'] ?>"><?= str_replace('_',' ',ucfirst($aviso['estado'])) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if($enlace): ?><a href="<?= htmlspecialchars($enlace) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success rounded-pill" title="Abrir WhatsApp"><i class="fab fa-whatsapp"></i> Abrir</a><?php endif; ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle config-wa" data-bs-toggle="modal" data-bs-target="#configWhatsApp" data-id="<?= (int)$aviso['socio_id'] ?>" data-nombre="<?= htmlspecialchars($aviso['nombre']) ?>" data-key="<?= htmlspecialchars($aviso['whatsapp_api_key'] ?? '') ?>" title="Configurar envío automático"><i class="fas fa-key"></i></button>
                            <?php if(in_array($aviso['estado'],['error','sin_configurar'],true)): ?><form action="/notificaciones/reintentar/<?= (int)$aviso['id'] ?>" method="POST" class="d-inline"><button class="btn btn-sm btn-outline-primary rounded-circle" title="Reintentar"><i class="fas fa-rotate"></i></button></form><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <div class="alert alert-info border-0 mt-3 small"><i class="fas fa-circle-info me-2"></i>El sistema evita enviar dos veces el mismo aviso. Si falta la configuración automática, use <strong>Abrir</strong> para enviar el mensaje directamente por WhatsApp.</div>
</main>
<div class="modal fade" id="configWhatsApp" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 rounded-4 shadow"><form action="/notificaciones/guardarConfiguracion" method="POST"><div class="modal-header"><h5 class="modal-title fw-bold"><i class="fab fa-whatsapp text-success me-2"></i>Envío automático</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="socio_id" id="waSocioId"><p class="text-muted">Socio: <strong id="waSocioNombre" class="text-dark"></strong></p><label class="form-label fw-bold">API Key de WhatsApp</label><input class="form-control" name="whatsapp_api_key" id="waApiKey" autocomplete="off" placeholder="Clave asignada al número del socio"><div class="form-text">Sin clave, el botón Abrir seguirá funcionando para el envío manual.</div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-success"><i class="fas fa-save me-1"></i>Guardar</button></div></form></div></div></div>
<?php require_once '../app/views/inc/footer.php'; ?>
<script>document.querySelectorAll('.config-wa').forEach(btn=>btn.addEventListener('click',()=>{document.getElementById('waSocioId').value=btn.dataset.id;document.getElementById('waSocioNombre').textContent=btn.dataset.nombre;document.getElementById('waApiKey').value=btn.dataset.key||'';}));</script>
</body>
</html>
