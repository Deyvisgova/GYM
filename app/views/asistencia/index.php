<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Control de Acceso - Iron Gym</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .big-input { font-size: 2rem; text-align: center; letter-spacing: 5px; }
        .name-results { max-height: 260px; overflow-y: auto; }
        /* Estilo para la foto gigante */
        .foto-validacion { 
            width: 220px; height: 220px; object-fit: cover; 
            border: 6px solid #fff; 
            box-shadow: 0 8px 20px rgba(0,0,0,0.2); 
        }
        .card-verificacion { transform: scale(1.02); transition: all 0.3s; }
    </style>
</head>
<body class="bg-light">

    <?php require_once '../app/views/inc/navbar.php'; ?>

    <div class="container mt-4">
        
        <?php if(!empty($mensaje_exito)): ?>
            <div class="alert alert-success text-center shadow fs-4 mb-4 border-0">
                <?= $mensaje_exito ?>
                <script>
                    setTimeout(function() { window.location.href = '/asistencia/index'; }, 1500);
                </script>
            </div>
        <?php endif; ?>

        <?php if(!empty($error_busqueda)): ?>
            <div class="alert alert-danger text-center shadow fw-bold mb-4">
                <?= $error_busqueda ?>
            </div>
        <?php endif; ?>

        <div class="row justify-content-center">
            <div class="col-md-8">
                
                <?php if(!empty($perfil_automatico)): ?>
                    <div class="module-container mb-4 text-center border-top border-5 border-<?= $perfil_automatico['tipo'] ?>">
                        <?php if(!empty($perfil_automatico['foto'])): ?><img src="/img/socios/<?= htmlspecialchars($perfil_automatico['foto']) ?>" class="rounded-circle foto-validacion mb-3"><?php else: ?><div class="rounded-circle bg-light d-flex align-items-center justify-content-center mx-auto foto-validacion mb-3"><i class="fas fa-user fa-6x text-muted"></i></div><?php endif; ?>
                        <h2 class="fw-bold"><?= htmlspecialchars($perfil_automatico['nombre']) ?></h2>
                        <div class="alert alert-<?= $perfil_automatico['tipo'] ?> mt-3 mb-0"><h4 class="fw-bold mb-1"><?= htmlspecialchars($perfil_automatico['titulo']) ?></h4><div><?= htmlspecialchars($perfil_automatico['mensaje']) ?></div><small class="d-block mt-2">Lectura automática por carnet QR</small></div>
                        <script>setTimeout(()=>location.href='/asistencia/index',3000);</script>
                    </div>
                <?php elseif(isset($perfil_validacion)): ?>
                    
                    <div class="module-container mb-4 text-center">
                        <div class="mb-3">
                            <h5 class="fw-bold text-warning"><i class="fas fa-eye me-2"></i> VERIFICACIÓN VISUAL REQUERIDA</h5>
                        </div>
                        
                        <div class="p-2">
                            
                            <?php if(!empty($perfil_validacion['foto'])): ?>
                                <img src="/img/socios/<?= $perfil_validacion['foto'] ?>" class="rounded-circle foto-validacion mb-3">
                            <?php else: ?>
                                <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto foto-validacion mb-3">
                                    <i class="fas fa-user fa-6x"></i>
                                </div>
                            <?php endif; ?>

                            <h2 class="fw-bold display-6"><?= $perfil_validacion['nombre'] ?></h2>
                            
                            <?php if($perfil_validacion['estado_socio'] != 'activo'): ?>
                                <div class="alert alert-danger mt-3 fw-bold">
                                    ⛔ ACCESO DENEGADO: SOCIO INACTIVO
                                </div>
                            
                            <?php elseif(!empty($perfil_validacion['congelada'])): ?>
                                <div class="alert alert-info mt-3 fw-bold">
                                    <i class="fas fa-snowflake me-1"></i> MEMBRESÍA CONGELADA
                                    <br><small>Retorno previsto: <?= htmlspecialchars($perfil_validacion['fecha_retorno']) ?>. Al confirmar se reactivará ahora y se ajustará el vencimiento.</small>
                                </div>
                            <?php elseif(!$perfil_validacion['tiene_acceso']): ?>
                                <div class="alert alert-danger mt-3 fw-bold">
                                    ⚠️ MEMBRESÍA VENCIDA O NO EXISTENTE
                                </div>
                            
                            <?php else: ?>
                                <?php if (!empty($perfil_validacion['pendiente_activacion'])): ?>
                                    <div class="alert alert-primary mt-3"><i class="fas fa-play-circle"></i> <?= htmlspecialchars($perfil_validacion['nombre_plan']) ?> lista para iniciar<br><small>La vigencia comienza al confirmar este primer ingreso.</small></div>
                                <?php else: ?>
                                    <div class="alert alert-success mt-3"><i class="fas fa-check-circle"></i> PLAN ACTIVO<br><small>Vence: <?= $perfil_validacion['fecha_vence'] ?> (Quedan <?= $perfil_validacion['dias_restantes'] ?> días)</small></div>
                                <?php endif; ?>
                                <?php if ($perfil_validacion['clases_restantes'] !== null): ?><div class="badge bg-info text-dark fs-6">Quedan <?= $perfil_validacion['clases_restantes'] ?> clases</div><?php endif; ?>
                            <?php endif; ?>

                            <hr>
                            <h5 class="text-muted mb-3">¿Es la persona de la foto?</h5>

                            <div class="row gx-2">
                                <div class="col-6">
                                    <a href="/asistencia/index" class="btn btn-secondary btn-lg w-100 py-3">
                                        <i class="fas fa-times"></i> RECHAZAR
                                    </a>
                                </div>
                                <div class="col-6">
                                    <?php if($perfil_validacion['tiene_acceso'] && $perfil_validacion['estado_socio'] == 'activo'): ?>
                                        <form action="/asistencia/registrar" method="POST">
                                            <input type="hidden" name="socio_id" value="<?= $perfil_validacion['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-lg w-100 py-3 fw-bold shadow">
                                                <i class="fas <?= !empty($perfil_validacion['congelada']) ? 'fa-snowflake' : 'fa-check' ?>"></i> <?= !empty($perfil_validacion['congelada']) ? 'REACTIVAR E INGRESAR' : 'CONFIRMAR' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-danger btn-lg w-100 py-3 disabled" disabled>
                                            NO HABILITADO
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>
                    </div>

                <?php else: ?>

                    <div class="module-container mb-4 text-center pb-5 pt-5">
                        <div class="mb-4">
                                <i class="fas fa-wifi fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Esperando lectura de DNI...</h5>
                            </div>

                            <form action="/asistencia/validar" method="POST" id="formBuscarSocio">
                                <input type="hidden" name="socio_id" id="socio_id_busqueda">
                                <input type="hidden" name="modo" id="modo_busqueda" value="manual">
                                <input type="search" id="buscar_nombre" class="form-control big-input rounded-3 border-light shadow-sm" style="background:#F9FAFB;"
                                       placeholder="DNI o nombre..." autocomplete="off" autofocus required>
                                <div id="resultados_nombre" class="name-results list-group text-start mt-2 mb-3 d-none"></div>
                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-primary btn-lg rounded-pill py-3 fw-bold shadow-sm">BUSCAR SOCIO</button>
                                </div>
                            </form>
                        </div>

                <?php endif; ?>

            </div>
        </div>

        <div class="module-container mt-3">
            <div class="mb-4">
                <h5 class="text-secondary fw-bold"><i class="fas fa-history me-2"></i> Ingresos Confirmados Hoy</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle table-data border-0">
                    <thead>
                        <tr>
                            <th class="border-0 bg-transparent text-muted">Hora</th>
                            <th class="border-0 bg-transparent text-muted">Estado</th>
                            <th class="border-0 bg-transparent text-muted">Socio</th>
                            <th class="border-0 bg-transparent text-muted">DNI</th>
                            <th class="border-0 bg-transparent text-muted">Origen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($historial as $h): ?>
                            <tr>
                                <td class="fw-bold text-primary align-middle"><?= date('H:i:s', strtotime($h['fecha_hora'])) ?></td>
                                <td class="align-middle"><span class="badge bg-success">Ingresó</span></td>
                                <td class="align-middle"><?= $h['nombre'] ?></td>
                                <td class="align-middle"><?= $h['dni'] ?></td>
                                <td class="align-middle"><span class="badge <?= ($h['origen'] ?? 'manual') === 'qr' ? 'bg-primary' : 'bg-secondary' ?>"><?= ($h['origen'] ?? 'manual') === 'qr' ? 'QR automático' : 'Manual' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <?php require_once '../app/views/inc/footer.php'; ?>
    <script>
    (() => {
        const socios = <?= json_encode($sociosBusqueda ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
        const input = document.getElementById('buscar_nombre');
        const hidden = document.getElementById('socio_id_busqueda');
        const modo = document.getElementById('modo_busqueda');
        const results = document.getElementById('resultados_nombre');
        const form = document.getElementById('formBuscarSocio');
        let scanTimer, enviado = false;
        if (!input) return;
        const render = () => {
            hidden.value = '';
            modo.value = 'manual';
            const term = input.value.trim().toLocaleLowerCase('es');
            const exactDni = socios.find(s => String(s.dni) === input.value.trim());
            if (exactDni) {
                hidden.value = exactDni.id;
                modo.value = 'qr';
                clearTimeout(scanTimer);
                scanTimer = setTimeout(() => { if (!enviado) { enviado = true; form.requestSubmit(); } }, 250);
            }
            const matches = term.length < 2 ? [] : socios.filter(s => s.nombre.toLocaleLowerCase('es').includes(term) || String(s.dni).includes(term)).slice(0, 8);
            results.innerHTML = '';
            matches.forEach(s => {
                const button = document.createElement('button');
                button.type = 'button'; button.className = 'list-group-item list-group-item-action py-3';
                button.innerHTML = '<i class="fas fa-user-circle text-primary me-2"></i><strong></strong><small class="d-block text-muted ms-4"></small>';
                button.querySelector('strong').textContent = s.nombre;
                button.querySelector('small').textContent = 'DNI ' + s.dni;
                button.addEventListener('click', () => { clearTimeout(scanTimer); input.value = s.nombre; hidden.value = s.id; modo.value = 'manual'; results.classList.add('d-none'); });
                results.appendChild(button);
            });
            results.classList.toggle('d-none', matches.length === 0);
        };
        input.addEventListener('input', render);
        form.addEventListener('submit', e => {
            if (!hidden.value) { e.preventDefault(); alert('Busque por nombre y seleccione al socio, o ingrese su DNI completo.'); }
        });
    })();
    </script>
</body>
</html>
