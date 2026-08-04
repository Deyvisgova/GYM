<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nuevo Usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php require_once '../app/views/inc/navbar.php'; ?>
    <div class="container mt-5 mb-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="module-container border-0 shadow-sm" style="border-radius: 20px;">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-3" style="width: 70px; height: 70px;">
                            <i class="fas fa-user-plus fa-2x"></i>
                        </div>
                        <h3 class="fw-bold text-dark">Nuevo Usuario</h3>
                        <p class="text-muted">Complete los datos para registrar un nuevo acceso</p>
                    </div>
                    
                    <form action="/usuarios/guardar" method="POST">
                        <?php if(($_GET['error'] ?? '') === 'password'): ?><div class="alert alert-danger">La contraseña debe tener entre 10 y 72 caracteres, mayúscula, minúscula, número y símbolo.</div><?php elseif(!empty($_GET['error'])): ?><div class="alert alert-danger">El DNI, correo o usuario ya está registrado. Revise los datos.</div><?php endif; ?>
                        <div class="form-floating mb-1">
                            <input type="text" name="dni" class="form-control rounded-3" id="dniInput" placeholder="DNI" inputmode="numeric" maxlength="8" required autofocus>
                            <label for="dniInput" class="text-muted"><i class="fas fa-id-card me-2"></i>DNI</label>
                        </div>
                        <small id="dniLookupStatus" class="d-block mb-3 px-1 text-muted"></small>
                        <div class="form-floating mb-3">
                            <input type="text" name="nombre" class="form-control rounded-3" id="nombreInput" placeholder="Nombre Completo" required>
                            <label for="nombreInput" class="text-muted"><i class="fas fa-user me-2"></i>Nombre Completo</label>
                        </div>
                        
                        <div class="form-floating mb-3">
                            <input type="email" name="email" class="form-control rounded-3" id="emailInput" placeholder="Email" required>
                            <label for="emailInput" class="text-muted"><i class="fas fa-envelope me-2"></i>Email (Usuario)</label>
                        </div>
                        
                        <div class="form-floating mb-3">
                            <input type="password" name="password" class="form-control rounded-3 pe-5" id="passwordInput" placeholder="Contraseña" minlength="10" maxlength="72" autocomplete="new-password" required>
                            <label for="passwordInput" class="text-muted"><i class="fas fa-lock me-2"></i>Contraseña</label>
                            <button type="button" class="btn border-0 position-absolute end-0 me-2" style="z-index:5;top:.65rem" data-password-toggle="passwordInput" aria-label="Mostrar contraseña">👁</button>
                            <div class="form-text">Mínimo 10 caracteres con mayúscula, minúscula, número y símbolo.</div>
                        </div>
                        
                        <div class="form-floating mb-4">
                            <select name="rol" class="form-select rounded-3" id="rolSelect">
                                <option value="recepcionista">Recepcionista</option>
                                <option value="entrenador">Entrenador</option>
                                <option value="admin">Administrador</option>
                            </select>
                            <label for="rolSelect" class="text-muted"><i class="fas fa-user-tag me-2"></i>Rol de Acceso</label>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                            <a href="/usuarios/index" class="btn btn-light px-4 py-2 text-muted fw-bold rounded-pill">Cancelar</a>
                            <button type="submit" id="guardarUsuario" class="btn btn-primary px-5 py-2 shadow-sm fw-bold rounded-pill"><i class="fas fa-save me-2"></i>Guardar Usuario</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>
    (()=>{const dni=document.getElementById('dniInput'),nombre=document.getElementById('nombreInput'),status=document.getElementById('dniLookupStatus'),save=document.getElementById('guardarUsuario');let timer,last='';
    async function buscar(documento){last=documento;status.className='d-block mb-3 px-1 text-primary';status.innerHTML='<i class="fas fa-spinner fa-spin me-1"></i>Buscando DNI...';save.disabled=true;try{const response=await fetch('/consultaDocumento/buscar',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({tipo:'dni',documento})});const result=await response.json();if(!response.ok||!result.success)throw new Error();if(dni.value!==documento)return;nombre.value=result.data.nombre||'';status.className='d-block mb-3 px-1 text-success';status.innerHTML='<i class="fas fa-check-circle me-1"></i>Nombre completado automáticamente';}catch(e){if(dni.value!==documento)return;status.className='d-block mb-3 px-1 text-warning';status.innerHTML='<i class="fas fa-pen me-1"></i>No se encontró. Ingrese el nombre manualmente.';nombre.focus();}finally{save.disabled=false;}}
    dni.addEventListener('input',function(){this.value=this.value.replace(/\D/g,'').slice(0,8);clearTimeout(timer);status.textContent=this.value.length?`${this.value.length}/8 dígitos`:'';status.className='d-block mb-3 px-1 text-muted';if(this.value.length===8&&this.value!==last){const d=this.value;timer=setTimeout(()=>buscar(d),350);}});})();
    </script>
    <script src="/js/password-toggle.js"></script>
    </body>
</html>
