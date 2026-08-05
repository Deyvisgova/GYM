<?php
$estados = ['pendiente'=>'warning','generado'=>'info','enviado'=>'primary','aceptado'=>'success','observado'=>'warning','rechazado'=>'danger','anulado'=>'secondary','error'=>'danger'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Facturación electrónica</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/gym-theme.css">
</head>
<body class="bg-light">
<?php require __DIR__.'/../inc/navbar.php'; ?>
<main class="container-fluid p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 fw-bold mb-1"><i class="fas fa-file-invoice text-primary me-2"></i>Facturación electrónica</h1><p class="text-muted mb-0">Emisión local y directa a SUNAT mediante Greenter.</p></div>
        <a href="/facturacion/configuracion" class="btn btn-dark rounded-pill"><i class="fas fa-sliders me-2"></i>Configuración</a>
    </div>
    <?php if(isset($_GET['envio'])):?><div class="alert alert-success">SUNAT procesó el comprobante. Estado: <?= htmlspecialchars($_GET['envio']) ?>.</div><?php endif;?>
    <?php if(isset($_GET['nota'])):?><div class="alert alert-success">Nota electrónica creada. Revísela y use Enviar.</div><?php endif;?>
    <?php if(isset($_GET['anulacion'])):?><div class="alert alert-info">Comunicación de anulación: <?= htmlspecialchars($_GET['anulacion']) ?>.</div><?php endif;?>
    <?php if(isset($_GET['error'])):?><div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div><?php endif;?>

    <div class="row g-3 mb-4">
        <?php foreach(['pendiente','aceptado','observado','rechazado'] as $e):$r=$resumen[$e]??['cantidad'=>0,'total'=>0];?>
        <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body"><span class="badge text-bg-<?= $estados[$e] ?> mb-2"><?= ucfirst($e) ?></span><div class="display-6 fw-bold"><?= (int)$r['cantidad'] ?></div><small class="text-muted">S/<?= number_format((float)$r['total'],2) ?></small></div></div></div>
        <?php endforeach;?>
    </div>

    <section class="card border-0 shadow-sm rounded-4"><div class="card-body">
        <form class="row g-2 mb-3">
            <div class="col-md-5"><input name="buscar" class="form-control" value="<?= htmlspecialchars($buscar) ?>" placeholder="Cliente, documento o comprobante"></div>
            <div class="col-md-3"><select name="estado" class="form-select"><option value="">Todos los estados</option><?php foreach($estados as $e=>$color):?><option value="<?= $e ?>" <?= $estado===$e?'selected':'' ?>><?= ucfirst($e) ?></option><?php endforeach;?></select></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Buscar</button></div>
        </form>
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Comprobante</th><th>Fecha</th><th>Cliente</th><th>Origen</th><th>Total</th><th>Estado y formatos</th><th>Respuesta</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php if(!$comprobantes):?><tr><td colspan="8" class="text-center text-muted py-5">Todavía no hay comprobantes electrónicos registrados.</td></tr><?php endif;?>
            <?php foreach($comprobantes as $c):
                $esVentaPos = $c['origen_tipo'] === 'pos' && (int)$c['origen_id'] > 0 && in_array($c['tipo'], ['boleta','factura'], true);
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($c['serie'].'-'.str_pad($c['correlativo'],8,'0',STR_PAD_LEFT)) ?></strong><small class="d-block text-muted"><?= htmlspecialchars(ucfirst(str_replace('_',' ',$c['tipo']))) ?></small></td>
                <td><?= date('d/m/Y H:i',strtotime($c['fecha_emision'])) ?></td>
                <td><?= htmlspecialchars($c['cliente_nombre']) ?><small class="d-block text-muted"><?= htmlspecialchars($c['cliente_numero_documento']??'Sin documento') ?></small></td>
                <td><?= htmlspecialchars(strtoupper($c['origen_tipo']).' #'.$c['origen_id']) ?></td>
                <td class="fw-bold">S/<?= number_format($c['total'],2) ?></td>
                <td>
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        <span class="badge text-bg-<?= $estados[$c['estado']]??'secondary' ?>"><?= ucfirst($c['estado']) ?></span>
                        <?php if($esVentaPos): ?>
                            <a href="/ticket/generar/<?= (int)$c['origen_id'] ?>" target="_blank" class="badge rounded-pill text-bg-danger text-decoration-none px-2 py-2" title="PDF térmico de 80 mm"><i class="fas fa-receipt me-1"></i>80 mm</a>
                            <a href="/ticket/generarA4/<?= (int)$c['origen_id'] ?>" target="_blank" class="badge rounded-pill text-bg-success text-decoration-none px-2 py-2" title="PDF formato A4"><i class="fas fa-file-pdf me-1"></i>A4</a>
                        <?php endif; ?>
                    </div>
                    <?php if(!empty($c['comunicacion_estado'])):?><small class="d-block mt-1">Anulación: <?= htmlspecialchars($c['comunicacion_estado']) ?></small><?php endif;?>
                </td>
                <td class="small text-muted"><?= htmlspecialchars($c['mensaje_respuesta']??'Pendiente') ?></td>
                <td><div class="d-grid gap-1" style="min-width:190px">
                    <?php if(!in_array($c['estado'],['aceptado','anulado'],true)):?><form method="post" action="/facturacion/enviar/<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-primary w-100"><i class="fas fa-paper-plane me-1"></i><?= in_array($c['estado'],['error','rechazado'],true)?'Reintentar':'Enviar' ?></button></form><?php endif;?>
                    <?php if(in_array($c['tipo'],['boleta','factura'],true)&&in_array($c['estado'],['aceptado','observado'],true)&&empty($c['comunicacion_id'])):?><details><summary class="btn btn-sm btn-outline-secondary w-100">Crear nota</summary><form method="post" action="/facturacion/crearNota/<?= (int)$c['id'] ?>" class="border rounded p-2 mt-1"><select name="tipo_nota" class="form-select form-select-sm mb-1"><option value="nota_credito">Nota de crédito</option><option value="nota_debito">Nota de débito</option></select><input name="codigo_motivo" value="01" pattern="\d{2}" maxlength="2" class="form-control form-control-sm mb-1" title="Código catálogo SUNAT" required><input name="motivo" class="form-control form-control-sm mb-1" placeholder="Motivo" required><button class="btn btn-sm btn-primary w-100">Crear</button></form></details><details><summary class="btn btn-sm btn-outline-danger w-100">Anular</summary><form method="post" action="/facturacion/anular/<?= (int)$c['id'] ?>" class="border rounded p-2 mt-1"><input name="motivo" minlength="3" class="form-control form-control-sm mb-1" placeholder="Motivo de anulación" required><button class="btn btn-sm btn-danger w-100">Solicitar anulación</button></form></details><?php endif;?>
                    <?php if(!empty($c['comunicacion_id'])&&!in_array($c['comunicacion_estado'],['aceptado','rechazado'],true)):?><form method="post" action="/facturacion/procesarAnulacion/<?= (int)$c['comunicacion_id'] ?>"><button class="btn btn-sm btn-warning w-100"><?= empty($c['comunicacion_ticket'])?'Enviar anulación':'Consultar ticket' ?></button></form><?php endif;?>
                </div></td>
            </tr>
            <?php endforeach;?>
            </tbody>
        </table></div>
    </div></section>
</main>
<?php require __DIR__.'/../inc/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('form[action*="/facturacion/crearNota/"]').forEach(form=>{const total=Number(form.closest('tr').cells[4].textContent.replace(/[^0-9.]/g,''));const input=document.createElement('input');input.type='number';input.name='monto';input.min='0.01';input.step='0.01';input.value=total.toFixed(2);input.className='form-control form-control-sm mb-1';input.placeholder='Monto de la nota';form.querySelector('[name="motivo"]').before(input);}));
</script>
</body></html>
