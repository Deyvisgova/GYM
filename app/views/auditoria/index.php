<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Bitácora de auditoría - <?= htmlspecialchars($config['nombre_sistema'] ?? 'LAGOSFIT') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .audit-hero{background:linear-gradient(135deg,#111827,#1e3a8a);color:#fff;border-radius:22px}.audit-card{border:1px solid #e2e8f0;border-radius:16px}.audit-time{font-variant-numeric:tabular-nums;white-space:nowrap}.audit-description{max-width:460px}.badge-module{background:#eef2ff;color:#4f46e5}.audit-meta{font-size:.75rem;color:#64748b;word-break:break-word}
        @media(max-width:767px){.audit-table thead{display:none}.audit-table,.audit-table tbody,.audit-table tr,.audit-table td{display:block;width:100%}.audit-table tr{border:1px solid #e2e8f0;border-radius:16px;padding:14px;margin-bottom:12px;background:#fff}.audit-table td{border:0!important;padding:4px 0}.audit-table td:before{content:attr(data-label);display:block;font-size:.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase}.audit-description{max-width:none}}
    </style>
</head>
<body class="bg-light">
<?php require_once __DIR__ . '/../inc/navbar.php'; ?>
<div class="container-fluid px-2 px-md-4 mt-3 mb-5">
    <section class="audit-hero p-4 mb-4 shadow-sm"><div class="d-flex align-items-center gap-3"><div class="rounded-circle bg-white bg-opacity-10 p-3"><i class="fas fa-shield-halved fs-2"></i></div><div><h3 class="fw-bold mb-1">Bitácora de auditoría</h3><p class="mb-0 text-white-50">Registro de operaciones críticas. Los registros no pueden editarse ni eliminarse desde el sistema.</p></div></div></section>
    <div class="module-container p-3 p-md-4 shadow-sm">
        <form method="GET" class="row g-2 align-items-end mb-4">
            <div class="col-6 col-md-2"><label class="form-label small fw-bold">Desde</label><input type="date" class="form-control" name="desde" value="<?= htmlspecialchars($filtros['desde']) ?>"></div>
            <div class="col-6 col-md-2"><label class="form-label small fw-bold">Hasta</label><input type="date" class="form-control" name="hasta" value="<?= htmlspecialchars($filtros['hasta']) ?>"></div>
            <div class="col-6 col-md-2"><label class="form-label small fw-bold">Módulo</label><select class="form-select" name="modulo"><option value="">Todos</option><?php foreach($opciones['modulos'] as $modulo): ?><option value="<?= htmlspecialchars($modulo) ?>" <?= $filtros['modulo']===$modulo?'selected':'' ?>><?= htmlspecialchars(ucfirst($modulo)) ?></option><?php endforeach; ?></select></div>
            <div class="col-6 col-md-2"><label class="form-label small fw-bold">Usuario</label><select class="form-select" name="usuario_id"><option value="0">Todos</option><?php foreach($opciones['usuarios'] as $usuario): ?><option value="<?= (int)$usuario['usuario_id'] ?>" <?= (int)$filtros['usuario_id']===(int)$usuario['usuario_id']?'selected':'' ?>><?= htmlspecialchars($usuario['usuario_nombre']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md"><label class="form-label small fw-bold">Buscar</label><input class="form-control" name="buscar" value="<?= htmlspecialchars($filtros['buscar']) ?>" placeholder="Acción, detalle o ID"></div>
            <div class="col-md-auto"><button class="btn btn-primary fw-bold w-100"><i class="fas fa-filter me-1"></i>Filtrar</button></div>
        </form>
        <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0">Movimientos encontrados</h5><span class="badge rounded-pill bg-primary"><?= count($registros) ?> registros</span></div>
        <div class="table-responsive"><table class="table align-middle audit-table"><thead class="table-light"><tr><th>Fecha y hora</th><th>Usuario</th><th>Módulo</th><th>Acción</th><th>Detalle</th><th>Origen</th></tr></thead><tbody>
        <?php if(!$registros): ?><tr><td colspan="6" class="text-center text-muted py-5"><i class="fas fa-shield-check fs-2 d-block mb-2"></i>No hay movimientos para estos filtros.</td></tr><?php endif; ?>
        <?php foreach($registros as $registro): $datos=$registro['datos_json']?json_decode($registro['datos_json'],true):[]; ?>
            <tr>
                <td data-label="Fecha" class="audit-time"><strong><?= date('d/m/Y',strtotime($registro['creado_en'])) ?></strong><small class="d-block text-muted"><?= date('H:i:s',strtotime($registro['creado_en'])) ?></small></td>
                <td data-label="Usuario"><strong><?= htmlspecialchars($registro['usuario_nombre']) ?></strong><small class="d-block text-muted">ID <?= $registro['usuario_id'] ? (int)$registro['usuario_id'] : 'Sistema' ?></small></td>
                <td data-label="Módulo"><span class="badge badge-module rounded-pill"><?= htmlspecialchars(ucfirst($registro['modulo'])) ?></span></td>
                <td data-label="Acción"><code><?= htmlspecialchars($registro['accion']) ?></code><?php if($registro['entidad_id']): ?><small class="d-block text-muted"><?= htmlspecialchars($registro['entidad_tipo'] ?? 'registro') ?> #<?= htmlspecialchars($registro['entidad_id']) ?></small><?php endif; ?></td>
                <td data-label="Detalle" class="audit-description"><?= htmlspecialchars($registro['descripcion']) ?><?php if($datos): ?><details class="mt-1"><summary class="audit-meta">Ver datos técnicos</summary><div class="audit-meta mt-1"><?= htmlspecialchars(json_encode($datos,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)) ?></div></details><?php endif; ?></td>
                <td data-label="Origen"><span class="audit-meta"><i class="fas fa-network-wired me-1"></i><?= htmlspecialchars($registro['ip']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
</div>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>
