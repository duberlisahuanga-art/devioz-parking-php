<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
$data = SecurityController::spaces();
render_page_start('Estado de plazas', 'espacios');
?>
<div class="row g-3 mb-4"><?php foreach (['total'=>'Total','available'=>'Disponibles','reserved'=>'Reservadas','occupied'=>'Ocupadas'] as $key=>$label): ?><div class="col-6 col-lg-3"><div class="mini-stat"><span><?= h($label) ?></span><strong><?= h($data['summary'][$key] ?? 0) ?></strong></div></div><?php endforeach; ?></div>
<section class="panel-card"><div class="row g-3">
<?php foreach ($data['spaces'] as $space): ?><div class="col-6 col-md-4 col-xl-3"><article class="border rounded p-3 h-100"><div class="d-flex justify-content-between"><strong><?= h($space['code']) ?></strong><span class="badge <?= h(badge_class($space['status'])) ?>"><?= h(status_label($space['status'])) ?></span></div><?php if ($space['reservation_id']): ?><hr><p class="mb-1"><strong><?= h($space['vehicle_plate']) ?></strong></p><p class="small text-secondary mb-0"><?= h($space['driver_name']) ?></p><p class="small text-secondary mb-0">Reserva #<?= h($space['reservation_id']) ?></p><?php endif; ?></article></div><?php endforeach; ?>
</div></section>
<?php render_page_end(); ?>
