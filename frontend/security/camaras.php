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
<div class="camera-hmi" data-security-recordings data-recordings-source="dvr-pending" data-recordings-endpoint="<?= h(app_url('/frontend/security/grabaciones.php')) ?>" data-parking="<?= h($parking['id'] ?? 0) ?>">
<div class="camera-section-tabs" role="tablist" aria-label="Cámaras y grabaciones">
    <button type="button" id="security-tab-live" role="tab" data-security-tab="live" aria-selected="true" aria-controls="security-panel-live"><i class="bi bi-camera-video" aria-hidden="true"></i> Cámaras en vivo</button>
    <button type="button" id="security-tab-recordings" role="tab" data-security-tab="recordings" aria-selected="false" aria-controls="security-panel-recordings" tabindex="-1"><i class="bi bi-calendar3" aria-hidden="true"></i> Grabaciones</button>
</div>
<section id="security-panel-live" role="tabpanel" aria-labelledby="security-tab-live" data-security-panel="live" tabindex="0">
<section class="panel-card mb-4"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><div><h2 class="h5 mb-1">Vista de cámaras</h2><p class="text-secondary mb-0">Solo Zona A muestra un vídeo de referencia. Las demás zonas usan su fuente configurada del DVR.</p></div><button class="btn btn-outline-primary" type="button" id="reconnect-cameras">Reconectar</button></div>
<div class="row g-3 mt-1" id="security-camera-grid" data-endpoint="<?= h(app_url('/frontend/admin/camera-stream.php')) ?>" data-csrf="<?= h(csrf_token()) ?>" data-reference-url="https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8">
<?php foreach ($cameras as $camera): $referenceAllowed = preg_match('/\bzona\s+a\b/iu', (string) $camera['name']) === 1; ?><div class="col-md-6"><article class="border rounded overflow-hidden h-100"><div class="p-3 d-flex justify-content-between gap-2"><strong><?= h($camera['name']) ?></strong><span class="badge <?= $camera['status']==='active'?'text-bg-success':'text-bg-secondary' ?>"><?= h(status_label($camera['status'])) ?></span></div><div class="ratio ratio-16x9 bg-dark"><video playsinline muted controls preload="metadata" aria-label="<?= h('Vídeo de ' . $camera['name']) ?>" data-camera-reference-allowed="<?= $referenceAllowed ? '1' : '0' ?>" data-camera-id="<?= h($camera['id']) ?>" data-camera-status="<?= h($camera['status']) ?>" data-camera-protocol="<?= h($camera['stream_protocol'] ?? 'hls') ?>" data-camera-url="<?= h($camera['stream_url'] ?? '') ?>" data-camera-quality="<?= h($camera['preferred_quality'] ?: 'sub') ?>"></video></div><p class="small text-secondary p-3 mb-0" data-camera-state role="status">Esperando conexión…</p><?php if ($referenceAllowed): ?><div class="px-3 pb-3"><button type="button" class="btn btn-sm btn-outline-primary" data-camera-reference <?= $camera['status'] === 'active' ? '' : 'disabled' ?>>Ver vídeo de referencia</button></div><?php endif; ?></article></div><?php endforeach; ?>
<?php if (!$cameras): ?><p class="text-secondary">No hay cámaras configuradas.</p><?php endif; ?>
</div></section>
</section>
<?php require __DIR__ . '/../includes/security-recordings.php'; ?>
<noscript>Activa JavaScript para consultar las grabaciones por fecha y hora.</noscript>
</div>
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.6.13/dist/hls.min.js" crossorigin="anonymous" defer></script>
<script src="<?= h(app_url('/frontend/assets/js/camera-webrtc.js')) ?>" defer></script>
<script src="<?= h(app_url('/frontend/assets/js/security-cameras.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/security-cameras.js')) ?>" defer></script>
<script src="<?= h(app_url('/frontend/assets/js/security-recordings.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/security-recordings.js')) ?>" defer></script>
<?php render_page_end(); ?>
