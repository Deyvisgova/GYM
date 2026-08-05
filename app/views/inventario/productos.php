<?php
require_once '../app/models/Configuracion.php';
$config = Configuracion::getInfo();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - Iron Gym</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/gym-theme.css?v=<?= time() ?>">
</head>
<body>

    <?php require_once '../app/views/inc/navbar.php'; ?>

    <div class="container-fluid px-4 fade-in mt-5 mb-5">
        <div class="module-container">
            <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <h3 class="fw-bold text-dark m-0">
                <i class="fas fa-box-open text-primary me-2"></i> Gestión de Productos
            </h3>
            <div class="d-flex gap-2 flex-wrap">
                <button onclick="ExportHelper.toExcel('tblProductos', 'Productos_Inventario', 'Inventario de Productos')" class="btn btn-success btn-sm rounded-pill fw-bold px-3 shadow-sm">
                    <i class="fas fa-file-excel me-1"></i> Excel
                </button>
                <button onclick="ExportHelper.toPDF('tblProductos', 'Productos_Inventario', 'Inventario de Productos')" class="btn btn-danger btn-sm rounded-pill fw-bold px-3 shadow-sm">
                    <i class="fas fa-file-pdf me-1"></i> PDF
                </button>
                <button onclick="ExportHelper.print('tblProductos', 'Inventario de Productos')" class="btn btn-secondary btn-sm rounded-pill fw-bold px-3 shadow-sm">
                    <i class="fas fa-print me-1"></i> Imprimir
                </button>
                <button class="btn btn-primary px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalProducto">
                    <i class="fas fa-plus me-2"></i> Nuevo Producto
                </button>
            </div>
        </div>

        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm">
                <i class="fas fa-check-circle me-2"></i> Operación realizada con éxito.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if(isset($_GET['error'])): ?><div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-circle-exclamation me-2"></i>No se pudo realizar el ajuste. Revise la cantidad y el stock disponible.</div><?php endif; ?>

        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="card border-0 bg-danger-subtle h-100"><div class="card-body d-flex align-items-center gap-3"><i class="fas fa-boxes-stacked fs-2 text-danger"></i><div><small class="fw-bold text-danger">STOCK BAJO</small><div class="fs-3 fw-bold"><?= (int)$resumenInventario['stock_bajo'] ?></div><span class="small text-muted">Productos en el mínimo o por debajo</span></div></div></div></div>
            <div class="col-md-4"><div class="card border-0 bg-warning-subtle h-100"><div class="card-body d-flex align-items-center gap-3"><i class="fas fa-clock fs-2 text-warning"></i><div><small class="fw-bold text-warning-emphasis">VENCEN EN 30 DÍAS</small><div class="fs-3 fw-bold"><?= (int)$resumenInventario['por_vencer'] ?></div><span class="small text-muted">Lotes que requieren atención</span></div></div></div></div>
            <div class="col-md-4"><div class="card border-0 bg-dark-subtle h-100"><div class="card-body d-flex align-items-center gap-3"><i class="fas fa-triangle-exclamation fs-2 text-dark"></i><div><small class="fw-bold">PRODUCTOS VENCIDOS</small><div class="fs-3 fw-bold"><?= (int)$resumenInventario['vencidos'] ?></div><span class="small text-muted">No deben venderse</span></div></div></div></div>
        </div>

        <!-- Products Table -->
        <div class="table-responsive mt-2">
            <table id="tblProductos" class="table table-hover align-middle table-data w-100 border-0">
                <thead>
                    <tr>
                        <th class="border-0 bg-transparent text-muted">Foto</th>
                        <th class="border-0 bg-transparent text-muted">Producto</th>
                        <th class="border-0 bg-transparent text-muted">Categoría</th>
                        <th class="border-0 bg-transparent text-muted">Costo</th>
                        <th class="border-0 bg-transparent text-muted">Precio Venta</th>
                        <th class="border-0 bg-transparent text-muted">Stock</th>
                        <th class="border-0 bg-transparent text-muted">Alerta / Vencimiento</th>
                        <th class="border-0 bg-transparent text-muted">Estado</th>
                        <th class="border-0 bg-transparent text-muted text-end">Acciones</th>
                    </tr>
                </thead>
                        <tbody>
                            <?php foreach ($productos as $p): ?>
                            <tr>
                                <td>
                                    <?php if(!empty($p['foto'])): ?>
                                        <img src="/img/productos/<?= $p['foto'] ?>" class="rounded-circle border" width="45" height="45" style="object-fit:cover;">
                                    <?php else: ?>
                                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center border" style="width:45px;height:45px;">
                                            <i class="fas fa-box text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= $p['nombre'] ?></div>
                                    <?php if(!empty($p['codigo'])): ?>
                                        <small class="text-muted">Cód: <?= $p['codigo'] ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-soft-primary rounded-pill px-3 py-2"><?= htmlspecialchars($p['categoria_nombre'] ?? '—') ?></span></td>
                                <td class="text-muted"><?= empty($p['controla_stock']) ? '—' : $config['moneda'] . number_format($p['precio_compra'], 2) ?></td>
                                <td class="fw-bold text-success"><?= $config['moneda'] ?><?= number_format($p['precio_venta'], 2) ?></td>
                                <td>
                                    <?php if (empty($p['controla_stock'])): ?>
                                    <span class="badge badge-soft-primary px-3 py-2 fw-bold">Sin control de stock</span>
                                    <?php else: ?>
                                    <?php
                                        $stockClass = 'bg-success text-white';
                                        if ($p['stock'] <= $p['stock_minimo']) $stockClass = 'bg-danger text-white';
                                        elseif ($p['stock'] <= $p['stock_minimo'] * 2) $stockClass = 'bg-warning text-dark';
                                    ?>
                                    <span class="badge <?= $stockClass ?> px-3 py-2 fw-bold shadow-sm" style="font-size: 0.75rem;">
                                        <?= $p['stock'] ?> uds
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td><?php if(empty($p['controla_stock'])): ?><span class="text-muted">—</span><?php else: ?>
                                    <small class="d-block">Mínimo: <strong><?= (int)$p['stock_minimo'] ?></strong></small>
                                    <?php if(!empty($p['proximo_vencimiento'])): $dias=(int)((strtotime($p['proximo_vencimiento'])-strtotime(date('Y-m-d')))/86400); ?><span class="badge <?= $dias<0?'bg-dark':($dias<=30?'bg-warning text-dark':'bg-light text-dark border') ?> mt-1"><?= $dias<0?'Vencido':('Vence '.date('d/m/Y',strtotime($p['proximo_vencimiento']))) ?></span><?php else: ?><small class="text-muted">Sin vencimiento registrado</small><?php endif; ?>
                                <?php endif; ?></td>
                                <td>
                                    <?php if($p['estado'] == 'activo'): ?>
                                        <span class="badge bg-success text-white px-3 py-2 rounded-pill shadow-sm" style="font-size: 0.7rem; font-weight: 700;"><i class="fas fa-circle me-1" style="font-size: 0.5rem; vertical-align: middle;"></i> Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary text-white px-3 py-2 rounded-pill shadow-sm" style="font-size: 0.7rem; font-weight: 700;"><i class="fas fa-circle me-1" style="font-size: 0.5rem; vertical-align: middle;"></i> Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <!-- Ajustar Stock -->
                                    <?php if (!empty($p['controla_stock'])): ?>
                                    <button class="btn btn-sm btn-outline-info me-1 stock-btn" 
                                            data-id="<?= $p['id'] ?>" 
                                            data-nombre="<?= $p['nombre'] ?>"
                                            data-bs-toggle="modal" data-bs-target="#modalStock" title="Ajustar Stock">
                                        <i class="fas fa-cubes"></i>
                                    </button>
                                    <?php endif; ?>
                                    <!-- Editar -->
                                    <button class="btn btn-sm btn-outline-warning me-1 edit-btn"
                                            data-id="<?= $p['id'] ?>"
                                            data-categoria="<?= $p['categoria_id'] ?>"
                                            data-codigo="<?= $p['codigo'] ?>"
                                            data-nombre="<?= $p['nombre'] ?>"
                                            data-compra="<?= $p['precio_compra'] ?>"
                                            data-venta="<?= $p['precio_venta'] ?>"
                                            data-stock="<?= $p['stock'] ?>"
                                            data-minimo="<?= (int)$p['stock_minimo'] ?>"
                                            data-tipo="<?= htmlspecialchars($p['tipo_item'] ?? 'producto') ?>"
                                            data-controla-stock="<?= !empty($p['controla_stock']) ? '1' : '0' ?>"
                                            data-afectacion="<?= htmlspecialchars($p['afectacion_igv'] ?? '10') ?>"
                                            data-unidad-sunat="<?= htmlspecialchars($p['unidad_medida_sunat'] ?? 'NIU') ?>"
                                            data-codigo-sunat="<?= htmlspecialchars($p['codigo_sunat'] ?? '') ?>"
                                            data-incluye-igv="<?= !empty($p['precio_incluye_igv']) ? '1' : '0' ?>"
                                            data-bs-toggle="modal" data-bs-target="#modalProducto" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <!-- Estado -->
                                    <?php if($p['estado'] == 'activo'): ?>
                                        <a href="/inventario/cambiarEstadoProducto/<?= $p['id'] ?>/inactivo" class="btn btn-sm btn-outline-danger btn-confirm" data-title="¿Desactivar producto?" title="Desactivar"><i class="fas fa-ban"></i></a>
                                    <?php else: ?>
                                        <a href="/inventario/cambiarEstadoProducto/<?= $p['id'] ?>/activo" class="btn btn-sm btn-outline-success btn-confirm" data-title="¿Reactivar producto?" title="Activar"><i class="fas fa-check"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Producto -->
    <div class="modal fade" id="modalProducto" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-bottom px-4 py-3" style="background: var(--gym-bg-light); border-top-left-radius: 20px; border-top-right-radius: 20px;">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center" id="modalProdTitle">
                        <div class="bg-primary bg-opacity-10 p-2 rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" id="modalProdIconContainer">
                            <i class="fas fa-box text-primary" id="modalProdIcon"></i>
                        </div>
                        <span id="modalProdTitleText">Nuevo Producto</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="/inventario/guardarProducto" method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <input type="hidden" name="id" id="prod_id">
                        <div class="row g-3">
                            <div class="col-md-6 form-floating mb-2">
                                <select name="tipo_item" id="prod_tipo" class="form-select rounded-3">
                                    <option value="producto">Producto físico</option>
                                    <option value="servicio">Servicio</option>
                                </select>
                                <label for="prod_tipo" class="text-muted ms-2"><i class="fas fa-layer-group me-2"></i>Tipo de artículo</label>
                            </div>
                            <div class="col-md-6 d-flex align-items-center mb-2">
                                <div class="form-check form-switch ms-2">
                                    <input class="form-check-input" type="checkbox" name="controla_stock" value="1" id="prod_controla_stock" checked>
                                    <label class="form-check-label fw-semibold" for="prod_controla_stock">Controlar existencias</label>
                                    <div class="small text-muted">Desactívelo para batidos por vaso u otros servicios.</div>
                                </div>
                            </div>
                            <div class="col-md-6 form-floating mb-2">
                                <select name="categoria_id" id="prod_cat" class="form-select rounded-3" required>
                                    <option value="">-- Seleccionar --</option>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?= $cat['id'] ?>"><?= $cat['nombre'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <label for="prod_cat" class="text-muted ms-2"><i class="fas fa-tag me-2"></i>Categoría *</label>
                            </div>
                            <div class="col-12 mt-0">
                                <button type="button" class="btn btn-outline-primary btn-sm fw-bold" id="btnNuevaCategoria" aria-label="Agregar nueva categoría">
                                    <i class="fas fa-plus me-1"></i>Nueva categoría
                                </button>
                                <div class="mt-2 p-2 bg-light rounded-3 border d-none" id="nuevaCategoriaPanel">
                                    <label for="nuevaCategoriaNombre" class="form-label small fw-bold mb-1">Nueva categoría</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control" id="nuevaCategoriaNombre" maxlength="100" placeholder="Ej. Ropa deportiva">
                                        <button type="button" class="btn btn-success fw-bold" id="guardarNuevaCategoria"><i class="fas fa-check me-1"></i>Agregar</button>
                                    </div>
                                    <small class="text-danger d-none" id="categoriaError"></small>
                                </div>
                            </div>
                            <div class="col-md-6 form-floating mb-2">
                                <input type="text" class="form-control rounded-3" name="codigo" id="prod_codigo" placeholder="Ej: PROT-001">
                                <label for="prod_codigo" class="text-muted ms-2"><i class="fas fa-barcode me-2"></i>Código (opcional)</label>
                            </div>
                            <div class="col-12 form-floating mb-2">
                                <input type="text" class="form-control rounded-3" name="nombre" id="prod_nombre" required placeholder="Ej: Proteína Whey 1kg">
                                <label for="prod_nombre" class="text-muted ms-2"><i class="fas fa-box-open me-2"></i>Nombre del Producto *</label>
                            </div>
                            <div class="col-md-4 form-floating mb-2" id="grupo_compra">
                                <input type="number" step="0.01" class="form-control rounded-3" name="precio_compra" id="prod_compra" required placeholder="0.00">
                                <label for="prod_compra" class="text-muted ms-2"><span class="me-1 fw-bold"><?= $config['moneda'] ?></span> Precio Compra *</label>
                            </div>
                            <div class="col-md-4 form-floating mb-2">
                                <input type="number" step="0.01" class="form-control rounded-3" name="precio_venta" id="prod_venta" required placeholder="0.00">
                                <label for="prod_venta" class="text-muted ms-2"><i class="fas fa-tag me-2"></i>Precio Venta *</label>
                            </div>
                            <div class="col-md-4 form-floating mb-3" id="grupo_stock">
                                <input type="number" class="form-control rounded-3" name="stock" id="prod_stock" placeholder="0" value="0">
                                <label for="prod_stock" class="text-muted ms-2"><i class="fas fa-cubes me-2"></i>Stock Inicial</label>
                            </div>
                            <div class="col-md-4 form-floating mb-3" id="grupo_stock_minimo">
                                <input type="number" min="0" class="form-control rounded-3" name="stock_minimo" id="prod_stock_minimo" placeholder="5" value="5">
                                <label for="prod_stock_minimo" class="text-muted ms-2"><i class="fas fa-bell me-2"></i>Stock Mínimo</label>
                            </div>
                            <div class="col-12"><div class="alert alert-light border mb-0"><strong><i class="fas fa-receipt me-2"></i>Configuración tributaria SUNAT</strong></div></div>
                            <div class="col-md-4 form-floating mb-3"><select name="afectacion_igv" id="prod_afectacion" class="form-select"><option value="10" selected>Gravado con IGV</option><option value="20">Exonerado</option><option value="30">Inafecto</option></select><label for="prod_afectacion" class="ms-2">Afectación IGV</label></div>
                            <div class="col-md-4 form-floating mb-3"><select name="unidad_medida_sunat" id="prod_unidad_sunat" class="form-select"><option value="NIU">Unidad (NIU)</option><option value="ZZ">Servicio (ZZ)</option></select><label for="prod_unidad_sunat" class="ms-2">Unidad SUNAT</label></div>
                            <div class="col-md-4 form-floating mb-3"><input name="codigo_sunat" id="prod_codigo_sunat" maxlength="20" class="form-control" placeholder="Código"><label for="prod_codigo_sunat" class="ms-2">Código SUNAT (opcional)</label></div>
                            <div class="col-12 form-check form-switch ms-2 mb-2"><input type="checkbox" id="prod_incluye_igv" class="form-check-input" checked disabled><label for="prod_incluye_igv" class="form-check-label">El precio de venta incluye IGV</label><div class="small text-muted">El POS trabaja siempre con precios finales para evitar diferencias al cobrar.</div></div>
                            <div class="col-md-4 form-floating mb-3 grupo-lote-inicial">
                                <input type="text" maxlength="80" class="form-control rounded-3" name="lote" id="prod_lote" placeholder="Lote">
                                <label for="prod_lote" class="text-muted ms-2"><i class="fas fa-barcode me-2"></i>Lote inicial</label>
                            </div>
                            <div class="col-md-4 form-floating mb-3 grupo-lote-inicial">
                                <input type="date" class="form-control rounded-3" name="fecha_vencimiento" id="prod_vencimiento">
                                <label for="prod_vencimiento" class="text-muted ms-2"><i class="fas fa-calendar-xmark me-2"></i>Vencimiento</label>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-muted fw-bold ms-1" style="font-size: 0.9rem;"><i class="fas fa-image me-2"></i>Foto del Producto</label>
                                <input type="file" class="form-control form-control-lg rounded-3 border-light shadow-sm" name="foto" accept="image/*">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top bg-light px-4 py-3" style="border-bottom-left-radius: 20px; border-bottom-right-radius: 20px;">
                        <button type="button" class="btn btn-light px-4 py-2 text-muted fw-bold rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary px-5 py-2 shadow-sm fw-bold rounded-pill"><i class="fas fa-save me-2"></i>Guardar Producto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Ajuste de Stock -->
    <div class="modal fade" id="modalStock" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-bottom px-4 py-3" style="background: var(--gym-bg-light); border-top-left-radius: 20px; border-top-right-radius: 20px;">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center">
                        <div class="bg-info bg-opacity-10 p-2 rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="fas fa-cubes text-info"></i>
                        </div>
                        Ajustar Stock
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="/inventario/ajusteStock" method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="producto_id" id="stock_prod_id">
                        
                        <div class="d-flex align-items-center mb-4 p-3 rounded-3" style="background: rgba(14, 165, 233, 0.05); border: 1px dashed rgba(14, 165, 233, 0.3);">
                            <div class="me-3">
                                <i class="fas fa-box-open text-info fa-2x"></i>
                            </div>
                            <div>
                                <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.5px;">Producto Seleccionado</small>
                                <div class="fw-bold text-dark fs-5" id="stock_prod_nombre"></div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7 form-floating mb-2">
                                <input type="number" min="1" class="form-control rounded-3" name="cantidad" id="stock_cantidad" required placeholder="Ej: 10">
                                <label for="stock_cantidad" class="text-muted ms-2"><i class="fas fa-sort-numeric-up me-2"></i>Cantidad</label>
                            </div>
                            <div class="col-md-5 form-floating mb-2">
                                <select name="operacion" id="stock_operacion" class="form-select rounded-3">
                                    <option value="sumar">➕ Entrada</option>
                                    <option value="restar">➖ Salida</option>
                                </select>
                                <label for="stock_operacion" class="text-muted ms-2">Operación</label>
                            </div>
                        </div>
                        <div class="form-floating mt-3"><input type="text" maxlength="255" class="form-control" name="motivo" id="stock_motivo" placeholder="Motivo" required><label for="stock_motivo">Motivo del movimiento *</label></div>
                        <div class="row g-3 mt-1" id="datosEntradaLote">
                            <div class="col-md-6 form-floating"><input type="text" maxlength="80" class="form-control" name="lote" id="stock_lote" placeholder="Lote"><label for="stock_lote" class="ms-2">Código de lote</label></div>
                            <div class="col-md-6 form-floating"><input type="date" class="form-control" name="fecha_vencimiento" id="stock_vencimiento"><label for="stock_vencimiento" class="ms-2">Fecha de vencimiento</label></div>
                        </div>
                    </div>
                    <div class="modal-footer border-top bg-light px-4 py-3" style="border-bottom-left-radius: 20px; border-bottom-right-radius: 20px;">
                        <button type="button" class="btn btn-light px-4 py-2 text-muted fw-bold rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-info text-white px-4 py-2 shadow-sm fw-bold rounded-pill"><i class="fas fa-check-circle me-2"></i>Confirmar Ajuste</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="container-fluid px-4 mb-4">
        <div class="row g-4">
            <div class="col-xl-5"><div class="module-container h-100"><h5 class="fw-bold mb-3"><i class="fas fa-calendar-times text-warning me-2"></i>Lotes próximos a vencer</h5>
                <?php if(!$lotesAlerta): ?><div class="text-center text-muted py-4"><i class="fas fa-circle-check text-success fs-2 d-block mb-2"></i>Sin lotes vencidos o próximos a vencer.</div><?php else: ?><div class="list-group list-group-flush"><?php foreach($lotesAlerta as $lote): ?><div class="list-group-item px-0 d-flex justify-content-between gap-2"><div><strong><?= htmlspecialchars($lote['producto_nombre']) ?></strong><small class="d-block text-muted">Lote <?= htmlspecialchars($lote['codigo_lote']) ?> · <?= (int)$lote['cantidad_actual'] ?> uds</small></div><span class="badge <?= (int)$lote['dias_restantes']<0?'bg-dark':'bg-warning text-dark' ?> align-self-center"><?= (int)$lote['dias_restantes']<0?'Vencido':((int)$lote['dias_restantes'].' días') ?></span></div><?php endforeach; ?></div><?php endif; ?>
            </div></div>
            <div class="col-xl-7"><div class="module-container h-100"><h5 class="fw-bold mb-3"><i class="fas fa-clock-rotate-left text-primary me-2"></i>Últimos movimientos</h5><div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Fecha</th><th>Producto</th><th>Movimiento</th><th>Stock</th><th>Responsable</th></tr></thead><tbody><?php if(!$movimientosInventario): ?><tr><td colspan="5" class="text-center text-muted py-4">Todavía no hay movimientos registrados.</td></tr><?php endif; ?><?php foreach($movimientosInventario as $mov): ?><tr><td><small><?= date('d/m/Y H:i',strtotime($mov['creado_en'])) ?></small></td><td><strong><?= htmlspecialchars($mov['producto_nombre']) ?></strong><small class="d-block text-muted"><?= htmlspecialchars($mov['motivo']) ?></small></td><td><span class="badge <?= in_array($mov['tipo'],['entrada'],true)?'bg-success':($mov['tipo']==='venta'?'bg-primary':'bg-danger') ?>"><?= htmlspecialchars(ucfirst($mov['tipo'])) ?> <?= (int)$mov['cantidad'] ?></span></td><td><?= (int)$mov['stock_anterior'] ?> → <strong><?= (int)$mov['stock_nuevo'] ?></strong></td><td><small><?= htmlspecialchars($mov['usuario_nombre'] ?? 'Sistema') ?></small></td></tr><?php endforeach; ?></tbody></table></div></div></div>
        </div>
    </div>

    <?php require_once '../app/views/inc/footer.php'; ?>

    <script>
        $(document).ready(function() {
            // Editar producto - llenar modal
            $('.edit-btn').click(function() {
                $('#modalProdTitleText').text('Editar Producto');
                $('#modalProdIconContainer').removeClass('bg-primary text-primary').addClass('bg-warning text-warning');
                $('#modalProdIcon').removeClass('fa-box text-primary').addClass('fa-edit text-warning');
                $('#prod_id').val($(this).data('id'));
                $('#prod_cat').val($(this).data('categoria'));
                $('#prod_codigo').val($(this).data('codigo'));
                $('#prod_nombre').val($(this).data('nombre'));
                $('#prod_compra').val($(this).data('compra'));
                $('#prod_venta').val($(this).data('venta'));
                $('#prod_stock').val($(this).data('stock'));
                $('#prod_stock_minimo').val($(this).data('minimo'));
                $('#prod_stock').prop('readonly', true);
                $('.grupo-lote-inicial').hide();
                $('#prod_tipo').val($(this).data('tipo') || 'producto');
                $('#prod_controla_stock').prop('checked', $(this).attr('data-controla-stock') === '1');
                $('#prod_afectacion').val($(this).data('afectacion') || '10');
                $('#prod_unidad_sunat').val($(this).attr('data-unidad-sunat') || 'NIU');
                $('#prod_codigo_sunat').val($(this).attr('data-codigo-sunat') || '');
                $('#prod_incluye_igv').prop('checked', $(this).attr('data-incluye-igv') === '1');
                actualizarTipoArticulo();
            });

            // Limpiar al cerrar
            $('#modalProducto').on('hidden.bs.modal', function() {
                $('#modalProdTitleText').text('Nuevo Producto');
                $('#modalProdIconContainer').removeClass('bg-warning text-warning').addClass('bg-primary text-primary');
                $('#modalProdIcon').removeClass('fa-edit text-warning').addClass('fa-box text-primary');
                this.querySelector('form').reset();
                $('#prod_id').val('');
                $('#prod_stock').prop('readonly', false);
                $('.grupo-lote-inicial').show();
                $('#prod_tipo').val('producto');
                $('#prod_controla_stock').prop('checked', true);
                $('#prod_afectacion').val('10'); $('#prod_unidad_sunat').val('NIU'); $('#prod_codigo_sunat').val(''); $('#prod_incluye_igv').prop('checked', true);
                actualizarTipoArticulo();
                document.getElementById('nuevaCategoriaPanel').classList.add('d-none');
                document.getElementById('categoriaError').classList.add('d-none');
            });

            function actualizarTipoArticulo() {
                const esServicio = $('#prod_tipo').val() === 'servicio';
                if (esServicio) $('#prod_controla_stock').prop('checked', false);
                const controla = $('#prod_controla_stock').is(':checked');
                $('#grupo_stock, #grupo_stock_minimo, #grupo_compra').toggle(controla);
                if (!controla) {
                    $('#prod_stock').val(0);
                    $('#prod_compra').val(0).prop('required', false);
                } else {
                    $('#prod_compra').prop('required', true);
                }
            }
            $('#prod_tipo, #prod_controla_stock').on('change', actualizarTipoArticulo);
            actualizarTipoArticulo();

            // Ajuste de stock
            $('.stock-btn').click(function() {
                $('#stock_prod_id').val($(this).data('id'));
                $('#stock_prod_nombre').text($(this).data('nombre'));
            });
            function actualizarCamposLote(){ $('#datosEntradaLote').toggle($('#stock_operacion').val()==='sumar'); }
            $('#stock_operacion').on('change',actualizarCamposLote);actualizarCamposLote();
            $('#modalStock').on('hidden.bs.modal',function(){this.querySelector('form').reset();actualizarCamposLote();});

            const panelCategoria = document.getElementById('nuevaCategoriaPanel');
            const inputCategoria = document.getElementById('nuevaCategoriaNombre');
            const errorCategoria = document.getElementById('categoriaError');

            document.getElementById('btnNuevaCategoria').addEventListener('click', function() {
                panelCategoria.classList.toggle('d-none');
                if (!panelCategoria.classList.contains('d-none')) inputCategoria.focus();
            });

            document.getElementById('guardarNuevaCategoria').addEventListener('click', async function() {
                const nombre = inputCategoria.value.trim();
                errorCategoria.classList.add('d-none');
                if (!nombre) {
                    errorCategoria.textContent = 'Ingrese el nombre de la categoría.';
                    errorCategoria.classList.remove('d-none');
                    return;
                }

                this.disabled = true;
                try {
                    const response = await fetch('/inventario/guardarCategoriaAjax', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: new URLSearchParams({nombre})
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.message || 'No se pudo agregar.');

                    const selectCategoria = document.getElementById('prod_cat');
                    let option = Array.from(selectCategoria.options).find(item => item.value == result.data.id);
                    if (!option) {
                        option = new Option(result.data.nombre, result.data.id);
                        selectCategoria.add(option);
                    }
                    selectCategoria.value = String(result.data.id);
                    inputCategoria.value = '';
                    panelCategoria.classList.add('d-none');
                } catch (error) {
                    errorCategoria.textContent = error.message;
                    errorCategoria.classList.remove('d-none');
                } finally {
                    this.disabled = false;
                }
            });
        });
    </script>
</body>
</html>
