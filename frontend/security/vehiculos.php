<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
$vehicles = SecurityController::vehicles($_GET);
render_page_start('Consulta de vehículos', 'vehiculos');
?>
<section class="panel-card"><form method="get" class="row g-2 mb-4"><div class="col-md-9"><label class="form-label" for="vehicle-search">Buscar por placa, marca o modelo</label><input class="form-control" id="vehicle-search" name="search" value="<?= h($_GET['search'] ?? '') ?>"></div><div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100">Buscar</button></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Placa</th><th>Vehículo</th><th>Conductor</th><th>Reserva</th><th>Plaza</th><th>Autorización</th></tr></thead><tbody>
<?php if (!$vehicles): ?><tr><td colspan="6" class="text-center text-secondary">No se encontraron vehículos.</td></tr><?php endif; ?>
<?php foreach ($vehicles as $v): $eligible=$v['reservation_id'] && $v['reservation_status']==='confirmed' && $v['payment_status']==='paid' && $v['starts_on']<=ReservationController::today() && $v['ends_on']>=ReservationController::today(); ?><tr><td><strong><?= h($v['plate']) ?></strong></td><td><?= h(trim($v['brand'].' '.$v['model'])) ?><div class="small text-secondary"><?= h($v['color'] ?: 'Sin color') ?> · <?= h($v['type']) ?></div></td><td><?= h($v['driver_name']) ?></td><td><?= $v['reservation_id'] ? '#'.h($v['reservation_id']) : '—' ?></td><td><?= h($v['space_code'] ?: '—') ?></td><td><span class="badge <?= $eligible ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $eligible ? 'Habilitado' : 'No habilitado' ?></span></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php render_page_end(); ?>
