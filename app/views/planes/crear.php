<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Plan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php require_once '../app/views/inc/navbar.php'; ?>
    <div class="container container-form mt-5 mb-5 fade-in">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="module-container p-0 shadow-lg">
                    <div class="border-bottom px-4 py-4 mb-2 text-center" style="background: var(--gym-bg-light); border-top-left-radius: 20px; border-top-right-radius: 20px;">
                        <div class="d-inline-flex bg-primary bg-opacity-10 p-3 rounded-circle mb-3 align-items-center justify-content-center" style="width: 60px; height: 60px;">
                            <i class="fas fa-id-card text-primary fs-3"></i>
                        </div>
                        <h4 class="fw-bold text-dark m-0">Registrar Nuevo Plan</h4>
                        <p class="text-muted small mt-1 mb-0">Completa los datos del nuevo plan de membresía</p>
                    </div>

                    <form action="/planes/guardar" method="POST" class="p-4 pt-2">
                        <div class="form-floating mb-3"><select class="form-select" name="disciplina_id" id="disciplina_id" required><option value="">Seleccione</option><?php foreach($disciplinas as $d): ?><option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['nombre']) ?> · <?= $d['tipo']==='grupal'?'Clases dirigidas':'Acceso libre' ?></option><?php endforeach; ?></select><label for="disciplina_id"><i class="fas fa-dumbbell me-2"></i>Disciplina *</label></div>
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control rounded-3" name="nombre" id="plan_nombre" placeholder="Ej: Mensual VIP" required>
                            <label for="plan_nombre" class="text-muted"><i class="fas fa-tag me-2"></i>Nombre del Plan *</label>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-floating">
                                    <input type="number" step="0.01" class="form-control rounded-3" name="precio" id="plan_precio" placeholder="0.00" required>
                                    <label for="plan_precio" class="text-muted"><span class="me-1 fw-bold"><?= $config['moneda'] ?></span> Precio *</label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-floating">
                                    <input type="number" min="1" class="form-control rounded-3" name="duracion_cantidad" id="plan_duracion" value="1" required>
                                    <label for="plan_duracion" class="text-muted"><i class="fas fa-calendar-alt me-2"></i>Cantidad *</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-floating mb-3">
                            <select class="form-select" name="duracion_unidad" id="plan_unidad" required>
                                <option value="dias">Días</option><option value="semanas">Semanas</option><option value="meses" selected>Meses</option><option value="anios">Años</option>
                            </select>
                            <label for="plan_unidad">Unidad de duración *</label>
                        </div>

                        <div class="border rounded-3 p-3 mb-3 bg-light">
                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="controla_clases" id="controla_clases"><label class="form-check-label fw-bold" for="controla_clases">Limitar cantidad de clases</label></div>
                            <small class="text-muted">Para Interdiario: seleccione un mes y coloque 13 clases.</small>
                            <div class="form-floating mt-3 d-none" id="panel_clases"><input type="number" min="1" class="form-control" name="clases_incluidas" id="clases_incluidas" value="13"><label for="clases_incluidas">Clases incluidas</label></div>
                        </div>

                        <div class="form-floating mb-4">
                            <textarea class="form-control rounded-3" name="descripcion" id="plan_desc" style="height: 100px" placeholder="Detalles del plan..."></textarea>
                            <label for="plan_desc" class="text-muted"><i class="fas fa-align-left me-2"></i>Descripción</label>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill shadow-sm fw-bold">
                                <i class="fas fa-save me-2"></i>Guardar Plan
                            </button>
                            <a href="/planes/index" class="btn btn-light btn-lg rounded-pill text-muted fw-bold border">
                                Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <?php require_once '../app/views/inc/footer.php'; ?>
    <script>const control=document.getElementById('controla_clases'),panel=document.getElementById('panel_clases'),clases=document.getElementById('clases_incluidas');function toggleClases(){panel.classList.toggle('d-none',!control.checked);clases.required=control.checked;}control.addEventListener('change',toggleClases);toggleClases();</script>
</body>
</html>
