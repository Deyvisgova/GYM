<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avisos por parlantes - <?= htmlspecialchars($config['nombre_sistema'] ?? 'Gym System') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/css/gym-theme.css?v=<?= time() ?>">
    <style>
        .audio-hero{background:linear-gradient(135deg,#1e1b4b,#4f46e5 58%,#7c3aed);color:#fff;border-radius:22px}.speaker-orb{width:72px;height:72px;border-radius:50%;background:rgba(255,255,255,.16);display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 9px rgba(255,255,255,.07)}
        .saved-messages{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}.message-card{position:relative;border:2px solid #e5e7eb;border-radius:16px;background:#fff;transition:.18s ease;min-height:116px}.message-card:hover{border-color:#c7d2fe;transform:translateY(-1px)}.message-card.active{border-color:#6366f1;background:linear-gradient(145deg,#eef2ff,#fff);box-shadow:0 9px 24px rgba(79,70,229,.12)}
        .message-choice{width:100%;height:100%;padding:16px;text-align:left;background:transparent;border:0;color:inherit}.message-title{font-weight:800;color:#172554;padding-right:30px}.message-preview{font-size:.79rem;color:#64748b;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.delete-message{position:absolute;right:8px;top:8px;z-index:2}.new-message-card{border-style:dashed}.new-message-card .message-choice{display:flex;align-items:center;justify-content:center;flex-direction:column;text-align:center;color:#4f46e5}
        .voice-lock{background:linear-gradient(145deg,#ecfdf5,#f8fafc);border:1px solid #a7f3d0;border-radius:14px;padding:14px}.audio-status{min-height:48px;border:1px dashed #c7d2fe;background:#f5f7ff}.save-panel{background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px}.range-value{min-width:52px;font-variant-numeric:tabular-nums}
        @media(max-width:576px){.audio-actions .btn{width:100%}.audio-hero{border-radius:16px}.module-container{padding:16px!important}.saved-messages{grid-template-columns:1fr}.message-card{min-height:100px}}
    </style>
</head>
<body class="bg-light">
<?php require_once '../app/views/inc/navbar.php'; ?>
<div class="container-fluid px-2 px-md-4 mt-3 mb-5">
    <div class="audio-hero p-4 p-lg-5 mb-4 shadow-sm">
        <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
            <div class="speaker-orb flex-shrink-0"><i class="fas fa-tower-broadcast fs-1"></i></div>
            <div><span class="badge rounded-pill bg-white text-primary mb-2">Equipo principal</span><h2 class="fw-bold mb-2">Avisos por parlantes</h2><p class="mb-0 text-white-50">Prepare el mensaje y emítalo por el audio principal del gimnasio.</p></div>
        </div>
    </div>

    <?php if (($_GET['success'] ?? '') === 'guardado'): ?><div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i>Mensaje guardado correctamente.</div><?php endif; ?>
    <?php if (($_GET['success'] ?? '') === 'eliminado'): ?><div class="alert alert-success border-0 shadow-sm"><i class="fas fa-trash-check me-2"></i>Mensaje eliminado correctamente.</div><?php endif; ?>
    <?php if (!empty($_GET['error'])): ?><div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-circle-exclamation me-2"></i>Revise el nombre y el mensaje.</div><?php endif; ?>

    <div class="module-container p-4 shadow-sm">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-3 flex-wrap"><div><h4 class="fw-bold mb-1"><i class="fas fa-microphone-lines text-primary me-2"></i>Preparar aviso</h4><small class="text-muted">Elija un mensaje guardado o escriba uno nuevo.</small></div><span class="badge bg-success-subtle text-success px-3 py-2"><i class="fas fa-circle me-1" style="font-size:.55rem"></i>Listo para emitir</span></div>

        <div class="d-flex justify-content-between align-items-center mb-2 gap-2"><label class="form-label fw-bold mb-0">Mensajes guardados</label><button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="mostrarGuardado"><i class="fas fa-plus me-1"></i>Guardar mensaje actual</button></div>
        <div class="saved-messages mb-4" id="mensajesGuardados">
            <?php foreach ($avisos as $indice => $aviso): ?>
                <div class="message-card <?= $indice === 0 ? 'active' : '' ?>">
                    <button type="button" class="message-choice"
                        data-id="<?= (int)$aviso['id'] ?>"
                        data-mensaje="<?= htmlspecialchars($aviso['mensaje'], ENT_QUOTES) ?>"
                        data-tono="<?= htmlspecialchars($aviso['tono']) ?>"
                        data-volumen="<?= htmlspecialchars($aviso['volumen']) ?>">
                        <div class="message-title"><i class="fas <?= (int)$aviso['es_predeterminado']===1?'fa-star text-warning':'fa-message text-primary' ?> me-1"></i><?= htmlspecialchars($aviso['nombre']) ?></div>
                        <div class="message-preview mt-2"><?= htmlspecialchars($aviso['mensaje']) ?></div>
                        <?php if ((int)$aviso['es_predeterminado']===1): ?><span class="badge bg-primary-subtle text-primary mt-2">Recomendado</span><?php endif; ?>
                    </button>
                    <?php if ((int)$aviso['es_predeterminado']!==1): ?><button type="button" class="btn btn-sm btn-light text-danger rounded-circle delete-message request-delete" data-action="/avisosAudio/eliminar/<?= (int)$aviso['id'] ?>" data-name="<?= htmlspecialchars($aviso['nombre'], ENT_QUOTES) ?>" aria-label="Eliminar <?= htmlspecialchars($aviso['nombre']) ?>" title="Eliminar mensaje"><i class="fas fa-trash"></i></button><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="message-card new-message-card">
                <button type="button" class="message-choice" id="mensajeNuevo"><i class="fas fa-pen-to-square fs-4 mb-2"></i><strong>Mensaje nuevo</strong><small>Escribir desde cero</small></button>
            </div>
        </div>

        <div class="save-panel p-3 mb-4 d-none" id="panelGuardado">
            <form method="POST" action="/avisosAudio/guardar" id="formGuardarAviso" class="row g-2 align-items-end">
                <div class="col-md"><label class="form-label fw-bold" for="nombreMensaje">Nombre del mensaje</label><input type="text" class="form-control" id="nombreMensaje" name="nombre" maxlength="80" placeholder="Ej.: Cierre de feriado" required></div>
                <input type="hidden" name="mensaje" id="guardarMensaje"><input type="hidden" name="tono" id="guardarTono"><input type="hidden" name="velocidad" value="1.15"><input type="hidden" name="volumen" id="guardarVolumen">
                <div class="col-md-auto"><button class="btn btn-primary rounded-pill fw-bold px-4 w-100"><i class="fas fa-floppy-disk me-2"></i>Guardar</button></div>
                <div class="col-md-auto"><button type="button" class="btn btn-light border rounded-pill px-4 w-100" id="cancelarGuardado">Cancelar</button></div>
            </form>
        </div>

        <label for="mensaje" class="form-label fw-bold">Mensaje que se escuchará</label>
        <textarea id="mensaje" class="form-control mb-1" rows="6" maxlength="700" aria-describedby="contadorMensaje"></textarea><div class="text-end text-muted small mb-3" id="contadorMensaje">0/700</div>

        <div class="row g-3">
            <div class="col-lg-5"><label class="form-label fw-bold">Voz seleccionada</label><div class="voice-lock"><div class="d-flex align-items-center gap-2"><i class="fas fa-user-tie text-success fs-4"></i><div><strong id="nombreVoz">Paloma · voz neural natural</strong><div class="small text-muted">Español de Estados Unidos · velocidad 1.15×</div></div><i class="fas fa-circle-check text-success ms-auto"></i></div></div></div>
            <div class="col-lg-4"><label for="tono" class="form-label fw-bold">Llamado antes del aviso</label><select id="tono" class="form-select"><option value="suave">Llamado fuerte estilo aeropuerto</option><option value="doble">Campana fuerte de dos tonos</option><option value="ninguno">Sin llamado previo</option></select></div>
            <div class="col-lg-3"><label for="volumen" class="form-label fw-bold d-flex justify-content-between">Volumen <span class="badge bg-light text-dark range-value" id="valorVolumen">100%</span></label><input type="range" class="form-range" id="volumen" min="0" max="1" step="0.05" value="1"></div>
        </div>

        <div id="estadoAudio" class="audio-status rounded-3 p-3 mt-3 d-flex align-items-center text-muted" aria-live="polite"><i class="fas fa-circle-info text-primary me-2"></i>Use “Vista previa” para comprobar el mensaje a volumen moderado.</div>
        <div class="audio-actions d-flex flex-wrap gap-2 mt-4"><button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-bold" id="probarAviso"><i class="fas fa-headphones me-2"></i>Vista previa</button><button type="button" class="btn btn-primary rounded-pill px-4 fw-bold flex-grow-1" id="emitirAviso"><i class="fas fa-tower-broadcast me-2"></i>Emitir ahora por parlantes</button><button type="button" class="btn btn-outline-danger rounded-pill px-4 fw-bold" id="detenerAviso"><i class="fas fa-stop me-2"></i>Detener</button></div>
    </div>
</div>
<div class="modal fade" id="deleteMessageModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 rounded-4 shadow"><div class="modal-body p-4 text-center"><div class="bg-danger-subtle text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:64px;height:64px"><i class="fas fa-trash fs-3"></i></div><h5 class="fw-bold">¿Eliminar mensaje guardado?</h5><p class="text-muted mb-4">Se eliminará <strong id="deleteMessageName"></strong>. El aviso recomendado no será afectado.</p><form method="POST" id="confirmDeleteForm" class="d-flex gap-2"><button type="button" class="btn btn-light border rounded-pill w-100" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-danger rounded-pill w-100 fw-bold">Sí, eliminar</button></form></div></div></div></div>
<?php require_once '../app/views/inc/footer.php'; ?>
<script>
(() => {
    const mensaje=document.getElementById('mensaje'),tono=document.getElementById('tono'),volumen=document.getElementById('volumen'),estado=document.getElementById('estadoAudio'),panelGuardado=document.getElementById('panelGuardado');
    let audioVoz=null,controladorVoz=null,urlVoz=null;
    function actualizar(){document.getElementById('valorVolumen').textContent=Math.round(Number(volumen.value)*100)+'%';document.getElementById('contadorMensaje').textContent=mensaje.value.length+'/700';}
    function activarTarjeta(tarjeta){document.querySelectorAll('.message-card').forEach(c=>c.classList.remove('active'));if(tarjeta)tarjeta.classList.add('active');}
    document.querySelectorAll('.message-choice[data-id]').forEach(btn=>btn.addEventListener('click',()=>{mensaje.value=btn.dataset.mensaje||'';tono.value=btn.dataset.tono||'suave';volumen.value=btn.dataset.volumen||1;activarTarjeta(btn.closest('.message-card'));actualizar();}));
    document.getElementById('mensajeNuevo').addEventListener('click',e=>{mensaje.value='';tono.value='suave';volumen.value=1;activarTarjeta(e.currentTarget.closest('.message-card'));actualizar();mensaje.focus();});
    mensaje.addEventListener('input',()=>{activarTarjeta(null);actualizar();});volumen.addEventListener('input',actualizar);
    document.getElementById('mostrarGuardado').addEventListener('click',()=>{panelGuardado.classList.remove('d-none');document.getElementById('nombreMensaje').focus();});document.getElementById('cancelarGuardado').addEventListener('click',()=>panelGuardado.classList.add('d-none'));
    const deleteModalElement=document.getElementById('deleteMessageModal'),deleteForm=document.getElementById('confirmDeleteForm');document.querySelectorAll('.request-delete').forEach(btn=>btn.addEventListener('click',()=>{deleteForm.action=btn.dataset.action;document.getElementById('deleteMessageName').textContent='“'+btn.dataset.name+'”';bootstrap.Modal.getOrCreateInstance(deleteModalElement).show();}));
    function cambiarEstado(texto,tipo='primary'){estado.className=`audio-status rounded-3 p-3 mt-3 d-flex align-items-center text-${tipo}`;estado.innerHTML=`<i class="fas fa-volume-high me-2"></i>${texto}`;}
    function tocarAviso(tipo){if(tipo==='ninguno')return Promise.resolve();const AudioCtx=window.AudioContext||window.webkitAudioContext;if(!AudioCtx)return Promise.resolve();const ctx=new AudioCtx(),master=ctx.createGain();master.gain.value=Math.min(.72,Number(volumen.value)*.72);master.connect(ctx.destination);
        const notas=tipo==='doble'?[{f:698,t:0,d:.65},{f:932,t:.72,d:.9}]:[{f:523,t:0,d:.55},{f:659,t:.42,d:.6},{f:784,t:.86,d:.65},{f:1047,t:1.32,d:1.05}];
        notas.forEach(n=>{[1,2].forEach((mult,i)=>{const osc=ctx.createOscillator(),gain=ctx.createGain(),start=ctx.currentTime+n.t;osc.type=i===0?'sine':'triangle';osc.frequency.value=n.f*mult;gain.gain.setValueAtTime(.001,start);gain.gain.exponentialRampToValueAtTime(i===0?.85:.16,start+.035);gain.gain.exponentialRampToValueAtTime(.001,start+n.d);osc.connect(gain);gain.connect(master);osc.start(start);osc.stop(start+n.d+.05);});});
        const fin=Math.max(...notas.map(n=>n.t+n.d));return new Promise(resolve=>setTimeout(()=>{ctx.close();resolve();},(fin+.22)*1000));}
    function detenerVoz(){if(controladorVoz)controladorVoz.abort();controladorVoz=null;if(audioVoz){audioVoz.pause();audioVoz.currentTime=0;audioVoz=null;}if(urlVoz){URL.revokeObjectURL(urlVoz);urlVoz=null;}}
    async function hablar(esPrueba){
        const texto=mensaje.value.trim();
        if(!texto){mensaje.focus();cambiarEstado('Escriba el mensaje antes de emitir.','danger');return;}
        detenerVoz();
        cambiarEstado(esPrueba?'Preparando vista previa…':'Preparando aviso para los parlantes…');
        if(!esPrueba)await tocarAviso(tono.value);
        controladorVoz=new AbortController();
        try{
            const respuesta=await fetch('/avisosAudio/voz',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:new URLSearchParams({mensaje:texto}),signal:controladorVoz.signal});
            if(!respuesta.ok)throw new Error('audio');
            const blob=await respuesta.blob();
            urlVoz=URL.createObjectURL(blob);audioVoz=new Audio(urlVoz);audioVoz.playbackRate=1;audioVoz.volume=esPrueba?Math.min(.45,Number(volumen.value)):Number(volumen.value);
            audioVoz.onplay=()=>cambiarEstado(esPrueba?'Vista previa en reproducción.':'Aviso emitiéndose por los parlantes.','success');
            audioVoz.onended=()=>{cambiarEstado('Aviso finalizado correctamente.','success');detenerVoz();};
            audioVoz.onerror=()=>cambiarEstado('No se pudo reproducir el aviso. Revise la salida de audio.','danger');
            await audioVoz.play();
        }catch(error){if(error.name!=='AbortError')cambiarEstado('No se pudo generar la voz neural. Revise la conexión a internet del equipo principal.','danger');}
    }
    document.getElementById('probarAviso').addEventListener('click',()=>hablar(true));document.getElementById('emitirAviso').addEventListener('click',()=>hablar(false));document.getElementById('detenerAviso').addEventListener('click',()=>{detenerVoz();cambiarEstado('Reproducción detenida.','muted');});
    document.getElementById('formGuardarAviso').addEventListener('submit',e=>{if(!mensaje.value.trim()){e.preventDefault();cambiarEstado('Escriba un mensaje antes de guardarlo.','danger');return;}document.getElementById('guardarMensaje').value=mensaje.value.trim();document.getElementById('guardarTono').value=tono.value;document.getElementById('guardarVolumen').value=volumen.value;});
    const inicial=document.querySelector('.message-choice[data-id]');if(inicial)inicial.click();actualizar();
})();
</script>
</body>
</html>
