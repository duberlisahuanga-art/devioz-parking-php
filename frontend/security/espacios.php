<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
$data = SecurityController::spaces();
$uniqueSpaces = [];
foreach ($data['spaces'] as $space) {
    $uniqueSpaces[(int) $space['id']] = $space;
}
$spaces = array_values($uniqueSpaces);
$summary = $data['summary'];
$total = (int) ($summary['total'] ?? count($spaces));
$states = ['available' => 'Libres', 'reserved' => 'Reservadas', 'occupied' => 'Ocupadas', 'maintenance' => 'Mantenimiento'];
// Preserve the administrator's 13 / 13 / 14 arrangement, including extra spaces if added later.
$rows = [array_slice($spaces, 0, 13), array_slice($spaces, 13, 13), array_slice($spaces, 26)];
render_page_start('Espacios / Croquis', 'espacios');
?>
<link rel="stylesheet" href="<?= h(app_url('/frontend/assets/css/security-spaces.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/security-spaces.css')) ?>">
<div class="security-spaces" data-security-spaces>
    <p class="small text-secondary" data-live-parking data-live-status role="status">Actualización automática cada 30 segundos.</p>
    <div class="spaces-page-header">
        <div><h2 class="h5 mb-1">Espacios / Croquis</h2><p class="text-secondary mb-0">Estacionamiento Devioz · Planta única · <?= h($total) ?> plazas.</p></div>
        <span class="badge spaces-total-badge"><i class="bi bi-p-square me-1" aria-hidden="true"></i><?= h($total) ?> plazas registradas</span>
    </div>
    <div class="row g-3 mb-4">
        <?php foreach ([['total', 'Total', 'bi-p-square'], ['available', 'Disponibles', 'bi-check-circle'],
            ['reserved', 'Reservadas', 'bi-clock'], ['occupied', 'Ocupadas', 'bi-car-front-fill']] as [$key, $label, $icon]): ?>
            <div class="col-6 col-xl-3"><div class="spaces-kpi-card is-<?= h($key) ?>"><div><span><?= h($label) ?></span><strong><?= h((int) ($summary[$key] ?? 0)) ?></strong></div><i class="bi <?= h($icon) ?>" aria-hidden="true"></i></div></div>
        <?php endforeach; ?>
    </div>

    <div class="spaces-layout">
        <section class="spaces-map-card" aria-labelledby="securityMapTitle">
            <div class="spaces-map-heading">
                <div><h3 id="securityMapTitle">Estacionamiento Devioz — Planta única</h3><p>Lima, Perú · <?= h($total) ?> plazas</p></div>
                <div class="spaces-map-summary"><span class="summary-chip">Total <?= h($total) ?></span>
                    <?php foreach (['available', 'reserved', 'occupied'] as $state): ?>
                        <span class="summary-chip <?= h($state) ?>"><?= h($states[$state]) ?> <?= h((int) ($summary[$state] ?? 0)) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="parking-road"><div class="parking-road-line top"></div><div class="parking-road-title">AV. NICOLÁS AYLLÓN</div><div class="parking-road-line bottom"></div></div>
            <div class="parking-entry"><span>ENTRADA / SALIDA</span><i class="bi bi-chevron-down" aria-hidden="true"></i></div>
            <p class="security-map-help">Selecciona una plaza para consultar su detalle. En pantallas pequeñas, desliza cada fila para ver todas las plazas.</p>
            <?php foreach ($rows as $index => $row): ?>
                <div class="parking-row <?= $index === 2 ? 'parking-row-last' : '' ?>" tabindex="0" role="region" aria-label="Fila <?= $index + 1 ?> de plazas, desplazable">
                    <?php foreach ($row as $space): ?>
                        <?php $status = isset($states[$space['status']]) ? $space['status'] : 'maintenance'; ?>
                        <button type="button" class="parking-slot status-<?= h($status) ?> js-admin-space"
                            data-space-id="<?= h($space['id']) ?>" data-space-code="<?= h($space['code']) ?>" data-space-status="<?= h($status) ?>"
                            <?php foreach (['driver_name', 'driver_email', 'driver_phone', 'vehicle_plate', 'vehicle_brand',
                                'vehicle_model', 'vehicle_color', 'starts_on', 'ends_on', 'payment_status', 'reservation_id'] as $field): ?>
                                data-<?= h(str_replace('_', '-', $field)) ?>="<?= h($space[$field] ?? '') ?>"
                            <?php endforeach; ?>
                            data-amount="<?= h(number_format((float) ($space['amount'] ?? 0), 2, '.', '')) ?>"
                            aria-pressed="false" aria-controls="securitySpaceDetail"
                            aria-label="<?= h('Plaza ' . $space['code'] . ', ' . status_label($status)) ?>">
                            <span class="parking-slot-code"><?= h($space['code']) ?></span>
                            <span class="parking-slot-visual" aria-hidden="true">
                                <?php if ($status === 'occupied' && ($space['vehicle_type'] ?? 'car') === 'moto'): ?>
                                    <svg class="vehicle-motorcycle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                        <circle cx="5" cy="17" r="4"/><circle cx="19" cy="17" r="4"/><path d="M19 17 15.5 6H12M14 6h3M3 9h5l3 7H5l4-6h6M11 16h3l3-5"/><path d="M9 9h4l2 3h-5z" fill="currentColor" stroke="none"/>
                                    </svg>
                                <?php elseif ($status === 'reserved'): ?>
                                    <span class="parking-reserved-circle">R</span>
                                <?php else: ?>
                                    <i class="bi <?= $status === 'occupied' ? 'bi-car-front-fill' : ($status === 'maintenance' ? 'bi-tools' : 'bi-p-square') ?>"></i>
                                <?php endif; ?>
                            </span>
                            <span class="parking-slot-status"><?= h(status_label($status)) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php if ($index < 2): ?>
                    <div class="parking-lane <?= $index === 1 ? 'reverse' : '' ?>" aria-hidden="true"><span></span><i class="bi bi-chevron-<?= $index === 1 ? 'up' : 'down' ?>"></i><span></span><i class="bi bi-chevron-<?= $index === 1 ? 'up' : 'down' ?>"></i><span></span></div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$spaces): ?><p class="text-secondary text-center my-4">No hay plazas registradas.</p><?php endif; ?>
            <div class="spaces-map-legend">
                <?php foreach ($states as $state => $label): ?><span><i class="legend-dot <?= h($state) ?>" aria-hidden="true"></i><?= h($label) ?></span><?php endforeach; ?>
            </div>
        </section>

        <aside class="space-detail-card" id="securitySpaceDetail" aria-label="Detalle de plaza" aria-live="polite" aria-atomic="true">
            <div class="space-detail-header"><div><span class="space-detail-eyebrow">Detalle de plaza</span><h3 id="detailSpaceCode">Selecciona una plaza</h3></div><span class="badge text-bg-secondary" id="detailSpaceStatus">—</span></div>
            <div class="space-detail-empty" id="spaceDetailEmpty"><div class="space-detail-empty-icon"><i class="bi bi-cursor" aria-hidden="true"></i></div><strong>Selecciona una plaza</strong><p>Haz clic sobre cualquier espacio del croquis para consultar su información.</p></div>
            <div class="space-available-message d-none" id="spaceAvailableMessage"><div class="space-available-icon"><i class="bi bi-check-circle" aria-hidden="true"></i></div><div><strong>Plaza disponible</strong><p>Esta plaza se encuentra libre y disponible para una nueva reserva.</p></div></div>
            <div class="space-detail-content d-none" id="spaceDetailContent">
                <div class="space-detail-section"><span class="space-detail-label">Conductor</span><strong id="detailDriverName">—</strong><small id="detailDriverEmail">—</small><small id="detailDriverPhone">—</small></div>
                <div class="space-detail-section"><span class="space-detail-label">Vehículo</span><strong id="detailVehiclePlate">—</strong><small id="detailVehicleModel">—</small><small id="detailVehicleColor">—</small></div>
                <div class="space-detail-section"><span class="space-detail-label">Vigencia</span><div class="space-detail-row"><span>Inicio</span><strong id="detailStartsOn">—</strong></div><div class="space-detail-row"><span>Vencimiento</span><strong id="detailEndsOn">—</strong></div></div>
                <div class="space-detail-section"><div class="space-detail-row"><div><span class="space-detail-label">Pago</span><strong id="detailPaymentStatus" class="badge text-bg-secondary">—</strong></div><div class="text-end"><span class="space-detail-label">Monto</span><strong id="detailAmount">—</strong></div></div></div>
            </div>
            <div class="space-detail-footer d-none" id="spaceDetailFooter"><span>Reserva</span><strong id="detailReservationId">—</strong></div>
        </aside>
    </div>
</div>
<script src="<?= h(app_url('/frontend/assets/js/security-spaces.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/security-spaces.js')) ?>" defer></script>
<script src="<?= h(app_url('/frontend/assets/js/parking-live.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/parking-live.js')) ?>" defer></script>
<?php render_page_end(); ?>
