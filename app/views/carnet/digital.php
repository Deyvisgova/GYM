<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Carnet digital - <?= htmlspecialchars($socio['nombre']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root{--accent:<?= htmlspecialchars($membresia['disciplina_color'] ?? '#6366f1') ?>;--navy:#14245f}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;font-family:Inter,Segoe UI,Arial,sans-serif;background:#eef2f9;color:#fff;display:grid;place-items:center;padding:24px}
        .page{width:min(100%,470px)}.digital-card{position:relative;width:100%;aspect-ratio:9/16;border-radius:32px;overflow:hidden;background:linear-gradient(155deg,#101d4d 0%,#1d347c 55%,#0f172a 100%);box-shadow:0 24px 60px rgba(15,23,42,.25);padding:30px;display:flex;flex-direction:column;isolation:isolate}
        .digital-card:before{content:"";position:absolute;width:360px;height:360px;border-radius:50%;background:var(--accent);opacity:.22;right:-170px;top:-130px;z-index:-1}.digital-card:after{content:"";position:absolute;inset:auto -40% -45% -40%;height:65%;background:radial-gradient(circle,rgba(255,255,255,.14),transparent 65%);z-index:-1}
        .brand{display:flex;align-items:center;gap:11px;font-size:1.1rem;font-weight:900;letter-spacing:.04em}.brand img{width:42px;height:42px;border-radius:50%;object-fit:cover;background:#fff}.tag{margin-left:auto;padding:7px 11px;border-radius:999px;background:rgba(255,255,255,.14);font-size:.68rem;font-weight:800;letter-spacing:.08em}
        .identity{text-align:center;margin-top:18px}.photo{width:112px;height:112px;border-radius:50%;object-fit:cover;border:5px solid rgba(255,255,255,.92);box-shadow:0 12px 30px rgba(0,0,0,.28)}.photo-empty{margin:auto;display:grid;place-items:center;background:rgba(255,255,255,.14);font-size:3.2rem}
        h1{font-size:clamp(1.45rem,6vw,2.05rem);line-height:1.05;margin:12px auto 6px;max-width:100%;overflow-wrap:anywhere}.member-id{font-size:.76rem;opacity:.72;letter-spacing:.11em;font-weight:700}
        .membership{margin:18px 0 14px;padding:13px 15px;border:1px solid rgba(255,255,255,.16);background:rgba(255,255,255,.10);border-radius:18px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:5px 10px}.membership>div{min-width:0}.membership small{display:block;opacity:.68;font-weight:700;text-transform:uppercase;font-size:.61rem;letter-spacing:.07em}.membership strong{display:block;font-size:.9rem;line-height:1.3;overflow-wrap:anywhere}.status{align-self:center;grid-row:1/3;grid-column:2;padding:7px 10px;border-radius:999px;background:#10b981;font-size:.67rem;text-transform:uppercase}.status.congelada{background:#06b6d4}.status.pendiente{background:#f59e0b}
        .bottom{margin-top:auto;display:flex;align-items:center;gap:18px}.qr-box{background:#fff;border-radius:18px;padding:9px;flex:0 0 auto}.qr-box img{display:block;width:128px;height:128px}.scan{flex:1}.scan-label{font-size:.66rem;opacity:.65;text-transform:uppercase;font-weight:800;letter-spacing:.09em}.scan h2{font-size:1.05rem;margin:5px 0}.scan p{font-size:.72rem;line-height:1.4;opacity:.75;margin:0}.valid{display:inline-flex;align-items:center;gap:6px;margin-top:10px;color:#6ee7b7;font-size:.72rem;font-weight:800}
        .actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}.btn{border:0;border-radius:14px;padding:13px 12px;font-weight:800;font-size:.87rem;text-decoration:none;text-align:center;cursor:pointer}.btn-share{background:#25d366;color:#fff}.btn-save{background:#6366f1;color:#fff}.btn-light{grid-column:1/-1;background:#fff;color:#334155;border:1px solid #dbe2ee}.back{display:block;text-align:center;margin-top:14px;color:#64748b;text-decoration:none;font-weight:700;font-size:.85rem}
        .hint{text-align:center;color:#64748b;font-size:.72rem;margin:9px 0 0}@media(max-width:420px){body{padding:14px}.digital-card{aspect-ratio:9/17;padding:22px;border-radius:24px}.brand{font-size:.96rem}.brand img{width:36px;height:36px}.photo{width:96px;height:96px}.identity{margin-top:10px}h1{font-size:1.48rem}.membership{margin:12px 0 10px}.qr-box img{width:108px;height:108px}.bottom{gap:12px}.scan h2{font-size:.94rem}}
    </style>
</head>
<body><main class="page">
    <section class="digital-card" id="digitalCard">
        <header class="brand"><?php if(!empty($config['logo'])): ?><img src="/img/<?= htmlspecialchars($config['logo']) ?>" alt="Logo"><?php endif; ?><span><?= htmlspecialchars($config['nombre_sistema']) ?></span><span class="tag">SOCIO</span></header>
        <div class="identity"><?php if(!empty($socio['foto'])): ?><img class="photo" src="/img/socios/<?= htmlspecialchars($socio['foto']) ?>" alt="Foto del socio"><?php else: ?><div class="photo photo-empty"><i class="fas fa-user"></i></div><?php endif; ?><h1><?= htmlspecialchars($socio['nombre']) ?></h1><div class="member-id">DNI <?= htmlspecialchars($socio['dni']) ?> · ID <?= str_pad((string)$socio['id'],5,'0',STR_PAD_LEFT) ?></div></div>
        <div class="membership"><div><small>Disciplina y plan</small><strong><?= htmlspecialchars(($membresia['disciplina_nombre'] ?? 'Sin disciplina').' · '.($membresia['plan_nombre'] ?? 'Sin membresía')) ?></strong></div><?php if($membresia): ?><span class="status <?= htmlspecialchars($membresia['estado']) ?>"><?= htmlspecialchars($membresia['estado']) ?></span><?php endif; ?><div><small>Vigencia</small><strong><?= !empty($membresia['fecha_fin']) ? 'Hasta '.date('d/m/Y',strtotime($membresia['fecha_fin'])) : 'Desde la primera asistencia' ?></strong></div></div>
        <div class="bottom"><div class="qr-box"><img src="/carnet/qr/<?= (int)$socio['id'] ?>" alt="Código QR"></div><div class="scan"><div class="scan-label">Control de acceso</div><h2>Escanea para ingresar</h2><p>Presenta este código en recepción. Es personal e intransferible.</p><span class="valid"><i class="fas fa-check-circle"></i> CARNET VERIFICADO</span></div></div>
    </section>
    <div class="actions"><button class="btn btn-share" id="shareCard"><i class="fab fa-whatsapp"></i> Compartir por WhatsApp</button><button class="btn btn-save" id="saveCard"><i class="fas fa-image"></i> Guardar imagen</button><a class="btn btn-light" target="_blank" href="/carnet/generar/<?= (int)$socio['id'] ?>"><i class="fas fa-print"></i> Versión para imprimir</a></div>
    <p class="hint">Compartir abre WhatsApp. Guardar imagen es una acción separada.</p><a class="back" href="/socios/index">← Volver a socios</a>
</main>
<script>
const filename=<?= json_encode('carnet-'.preg_replace('/[^a-z0-9]+/i','-',strtolower($socio['nombre'])).'.png') ?>;
const cardData=<?= json_encode([
    'gym'=>$config['nombre_sistema'] ?? 'Gimnasio',
    'logo'=>!empty($config['logo']) ? '/img/'.$config['logo'] : null,
    'foto'=>!empty($socio['foto']) ? '/img/socios/'.$socio['foto'] : null,
    'nombre'=>$socio['nombre'], 'dni'=>$socio['dni'], 'id'=>str_pad((string)$socio['id'],5,'0',STR_PAD_LEFT),
    'disciplina'=>$membresia['disciplina_nombre'] ?? 'Sin disciplina',
    'plan'=>$membresia['plan_nombre'] ?? 'Sin membresía',
    'estado'=>$membresia['estado'] ?? 'sin membresía',
    'vigencia'=>!empty($membresia['fecha_fin']) ? 'Hasta '.date('d/m/Y',strtotime($membresia['fecha_fin'])) : 'Desde la primera asistencia',
    'color'=>$membresia['disciplina_color'] ?? '#6366f1', 'qr'=>'/carnet/qr/'.(int)$socio['id']
], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
function rounded(ctx,x,y,w,h,r){ctx.beginPath();ctx.roundRect(x,y,w,h,r);}
function loadImage(src){return new Promise(resolve=>{if(!src)return resolve(null);const img=new Image();img.onload=()=>resolve(img);img.onerror=()=>resolve(null);img.src=src;});}
function drawCover(ctx,img,x,y,w,h){const scale=Math.max(w/img.width,h/img.height),sw=w/scale,sh=h/scale,sx=(img.width-sw)/2,sy=(img.height-sh)/2;ctx.drawImage(img,sx,sy,sw,sh,x,y,w,h);}
function lines(ctx,text,maxWidth){const words=String(text).trim().split(/\s+/),out=[];let line='';for(const word of words){const test=line?line+' '+word:word;if(ctx.measureText(test).width<=maxWidth||!line)line=test;else{out.push(line);line=word;}}if(line)out.push(line);return out;}
function centeredLines(ctx,text,y,maxWidth,lineHeight){for(const [i,line] of lines(ctx,text,maxWidth).entries())ctx.fillText(line,540,y+i*lineHeight);}
async function imageBlob(){
    const canvas=document.createElement('canvas');canvas.width=1080;canvas.height=1920;const ctx=canvas.getContext('2d');
    const bg=ctx.createLinearGradient(80,0,1000,1920);bg.addColorStop(0,'#101d4d');bg.addColorStop(.56,'#1d347c');bg.addColorStop(1,'#0f172a');ctx.fillStyle=bg;ctx.fillRect(0,0,1080,1920);
    ctx.globalAlpha=.2;ctx.fillStyle=cardData.color;ctx.beginPath();ctx.arc(1050,40,430,0,Math.PI*2);ctx.fill();ctx.globalAlpha=1;
    const [logo,photo,qr]=await Promise.all([loadImage(cardData.logo),loadImage(cardData.foto),loadImage(cardData.qr)]);
    if(logo){ctx.save();ctx.beginPath();ctx.arc(112,112,50,0,Math.PI*2);ctx.clip();drawCover(ctx,logo,62,62,100,100);ctx.restore();}
    ctx.fillStyle='#fff';ctx.textBaseline='middle';ctx.textAlign='left';ctx.font='800 40px Segoe UI,Arial';ctx.fillText(cardData.gym,logo?185:80,112);
    ctx.fillStyle='rgba(255,255,255,.15)';rounded(ctx,810,76,190,72,36);ctx.fill();ctx.fillStyle='#fff';ctx.textAlign='center';ctx.font='800 24px Segoe UI,Arial';ctx.fillText('SOCIO',905,112);
    ctx.save();ctx.beginPath();ctx.arc(540,375,170,0,Math.PI*2);ctx.clip();if(photo)drawCover(ctx,photo,370,205,340,340);else{ctx.fillStyle='rgba(255,255,255,.15)';ctx.fillRect(370,205,340,340);ctx.fillStyle='#fff';ctx.font='700 150px Arial';ctx.textAlign='center';ctx.fillText('👤',540,385);}ctx.restore();ctx.strokeStyle='#fff';ctx.lineWidth=12;ctx.beginPath();ctx.arc(540,375,176,0,Math.PI*2);ctx.stroke();
    ctx.fillStyle='#fff';ctx.textAlign='center';let nameSize=58;ctx.font=`900 ${nameSize}px Segoe UI,Arial`;while(lines(ctx,cardData.nombre,900).length>2&&nameSize>34){nameSize-=2;ctx.font=`900 ${nameSize}px Segoe UI,Arial`;}centeredLines(ctx,cardData.nombre,610,900,nameSize*1.08);
    ctx.fillStyle='rgba(255,255,255,.7)';ctx.font='700 27px Segoe UI,Arial';ctx.fillText(`DNI ${cardData.dni}  ·  ID ${cardData.id}`,540,735);
    ctx.fillStyle='rgba(255,255,255,.1)';ctx.strokeStyle='rgba(255,255,255,.18)';ctx.lineWidth=2;rounded(ctx,80,805,920,300,38);ctx.fill();ctx.stroke();
    ctx.textAlign='left';ctx.fillStyle='rgba(255,255,255,.68)';ctx.font='800 22px Segoe UI,Arial';ctx.fillText('DISCIPLINA Y PLAN',120,855);ctx.fillStyle='#fff';let planSize=35;ctx.font=`800 ${planSize}px Segoe UI,Arial`;let planLines=lines(ctx,`${cardData.disciplina} · ${cardData.plan}`,610);while(planLines.length>2&&planSize>24){planSize-=2;ctx.font=`800 ${planSize}px Segoe UI,Arial`;planLines=lines(ctx,`${cardData.disciplina} · ${cardData.plan}`,610);}planLines.forEach((line,i)=>ctx.fillText(line,120,910+i*44));
    ctx.fillStyle='rgba(255,255,255,.68)';ctx.font='800 22px Segoe UI,Arial';ctx.fillText('VIGENCIA',120,1020);ctx.fillStyle='#fff';ctx.font='800 31px Segoe UI,Arial';ctx.fillText(cardData.vigencia,120,1062);
    const statusColors={activa:'#10b981',congelada:'#06b6d4',pendiente:'#f59e0b'};ctx.fillStyle=statusColors[cardData.estado]||'#64748b';rounded(ctx,745,855,210,70,35);ctx.fill();ctx.fillStyle='#fff';ctx.textAlign='center';ctx.font='800 23px Segoe UI,Arial';ctx.fillText(cardData.estado.toUpperCase(),850,890);
    ctx.fillStyle='#fff';rounded(ctx,80,1230,400,400,38);ctx.fill();if(qr)ctx.drawImage(qr,110,1260,340,340);
    ctx.textAlign='left';ctx.fillStyle='rgba(255,255,255,.68)';ctx.font='800 23px Segoe UI,Arial';ctx.fillText('CONTROL DE ACCESO',530,1300);ctx.fillStyle='#fff';ctx.font='900 38px Segoe UI,Arial';ctx.fillText('Escanea para ingresar',530,1360);ctx.fillStyle='rgba(255,255,255,.75)';ctx.font='500 25px Segoe UI,Arial';['Presenta este código en recepción.','Es personal e intransferible.'].forEach((line,i)=>ctx.fillText(line,530,1420+i*38));ctx.fillStyle='#6ee7b7';ctx.font='800 25px Segoe UI,Arial';ctx.fillText('✓  CARNET VERIFICADO',530,1535);
    ctx.textAlign='center';ctx.fillStyle='rgba(255,255,255,.55)';ctx.font='600 23px Segoe UI,Arial';ctx.fillText('Carnet digital de uso personal',540,1810);
    return await new Promise(resolve=>canvas.toBlob(resolve,'image/png',1));
}
document.getElementById('saveCard').addEventListener('click',async()=>{const blob=await imageBlob(),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download=filename;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000)});
function abrirWhatsApp(pestana=null){
    const mensaje=`Hola, comparto el carnet digital de ${cardData.nombre}.\n${window.location.href}`;
    const destino=`https://wa.me/?text=${encodeURIComponent(mensaje)}`;
    if(pestana&&!pestana.closed)pestana.location.href=destino;else window.location.href=destino;
}
document.getElementById('shareCard').addEventListener('click',async()=>{
    const archivoPrueba=new File([''],filename,{type:'image/png'});
    const compartirArchivo=typeof navigator.share==='function'&&typeof navigator.canShare==='function'&&navigator.canShare({files:[archivoPrueba]});
    if(!compartirArchivo){
        abrirWhatsApp(window.open('about:blank','_blank'));
        return;
    }
    const blob=await imageBlob(),file=new File([blob],filename,{type:'image/png'});
    try{
        await navigator.share({title:`Carnet digital ${cardData.gym}`,text:`Carnet digital de ${cardData.nombre}`,files:[file]});
    }catch(error){
        if(error.name!=='AbortError')abrirWhatsApp();
    }
});
</script></body></html>
