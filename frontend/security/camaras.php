<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_security();
$cameras = CameraController::index();
$parking = Parking::devioz();
render_page_start('Monitoreo de cámaras', 'camaras');
?>
<div class="alert alert-info">Acceso de solo lectura. La configuración de cámaras y del DVR corresponde al administrador.</div>
<section class="panel-card mb-4"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><div><h2 class="h5 mb-1">Vista de cámaras</h2><p class="text-secondary mb-0">Las fuentes sin configurar muestran un vídeo de referencia; no corresponde al estacionamiento.</p></div><button class="btn btn-outline-primary" type="button" id="reconnect-cameras">Reconectar</button></div>
<div class="row g-3 mt-1" id="security-camera-grid" data-endpoint="<?= h(app_url('/frontend/admin/camera-stream.php')) ?>" data-csrf="<?= h(csrf_token()) ?>" data-reference-url="https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8">
<?php foreach ($cameras as $camera): ?><div class="col-md-6"><article class="border rounded overflow-hidden h-100"><div class="p-3 d-flex justify-content-between gap-2"><strong><?= h($camera['name']) ?></strong><span class="badge <?= $camera['status']==='active'?'text-bg-success':'text-bg-secondary' ?>"><?= h(status_label($camera['status'])) ?></span></div><div class="ratio ratio-16x9 bg-dark"><video playsinline muted controls preload="metadata" aria-label="<?= h('Vídeo de ' . $camera['name']) ?>" data-camera-id="<?= h($camera['id']) ?>" data-camera-status="<?= h($camera['status']) ?>" data-camera-protocol="<?= h($camera['stream_protocol'] ?? 'hls') ?>" data-camera-url="<?= h($camera['stream_url'] ?? '') ?>" data-camera-quality="<?= h($camera['preferred_quality'] ?: 'sub') ?>"></video></div><p class="small text-secondary p-3 mb-0" data-camera-state role="status">Esperando conexión…</p><div class="px-3 pb-3"><button type="button" class="btn btn-sm btn-outline-primary" data-camera-reference <?= $camera['status'] === 'active' ? '' : 'disabled' ?>>Ver vídeo de referencia</button></div></article></div><?php endforeach; ?>
<?php if (!$cameras): ?><p class="text-secondary">No hay cámaras configuradas.</p><?php endif; ?>
</div></section>
<section class="panel-card"><h2 class="h5">Grabaciones autorizadas</h2><p class="text-secondary">Consulta las grabaciones locales disponibles. El historial propio del DVR todavía no está integrado.</p><div id="security-recordings" data-endpoint="<?= h(app_url('/frontend/security/grabaciones.php')) ?>" data-parking="<?= h($parking['id'] ?? 0) ?>"><button class="btn btn-outline-primary" type="button" id="load-recordings">Consultar grabaciones recientes</button><div class="table-responsive mt-3"><table class="table"><thead><tr><th>Inicio</th><th>Duración</th><th>Acción</th></tr></thead><tbody></tbody></table></div><p class="text-secondary" data-recording-feedback></p></div></section>
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.6.13/dist/hls.min.js" crossorigin="anonymous" defer></script>
<script src="<?= h(app_url('/frontend/assets/js/camera-webrtc.js')) ?>" defer></script>
<script src="<?= h(app_url('/frontend/assets/js/security-cameras.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/security-cameras.js')) ?>" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const root=document.getElementById('security-recordings'),body=root.querySelector('tbody'),feedback=root.querySelector('[data-recording-feedback]');
  document.getElementById('load-recordings').addEventListener('click',async()=>{feedback.textContent='Consultando…';body.replaceChildren();try{const response=await fetch(`${root.dataset.endpoint}?action=list&parking_id=${encodeURIComponent(root.dataset.parking)}`,{credentials:'same-origin',cache:'no-store'});const data=await response.json();if(!response.ok)throw new Error(data.error||'No se pudieron consultar las grabaciones.');for(const item of data.items||[]){const row=document.createElement('tr');const started=document.createElement('td');started.textContent=item.started_at||'—';const duration=document.createElement('td');duration.textContent=Math.round((item.duration_ms||0)/1000)+' s';const action=document.createElement('td');const link=document.createElement('a');link.className='btn btn-sm btn-outline-primary';link.textContent='Reproducir';link.href=`${root.dataset.endpoint}?action=play&id=${encodeURIComponent(item.public_id)}`;link.target='_blank';link.rel='noopener';action.append(link);row.append(started,duration,action);body.append(row);}feedback.textContent=(data.items||[]).length?'':'No hay grabaciones disponibles.';}catch(error){feedback.textContent=error.message;feedback.classList.add('text-danger');}});
});
</script>
<?php render_page_end(); ?>
