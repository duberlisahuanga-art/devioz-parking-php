<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
$data = SecurityController::dashboard();
$spaces = $data['spaces'];
$counts = $data['counts'];
render_page_start('Dashboard operativo', 'dashboard');
?>
<div class="row g-3 mb-4">
<?php foreach ([
    ['Plazas totales', $spaces['total'] ?? 0, 'bi-grid-3x3-gap'],
    ['Disponibles', $spaces['available'] ?? 0, 'bi-check-circle'],
    ['Ocupadas', $spaces['occupied'] ?? 0, 'bi-car-front-fill'],
    ['Reservadas', $spaces['reserved'] ?? 0, 'bi-calendar-check'],
    ['Ingresos de hoy', $counts['entries_today'] ?? 0, 'bi-box-arrow-in-right'],
    ['Salidas de hoy', $counts['exits_today'] ?? 0, 'bi-box-arrow-right'],
    ['Reservas vigentes', $counts['current_reservations'] ?? 0, 'bi-calendar2-check'],
    ['Pendientes de ingreso', $counts['pending_entry'] ?? 0, 'bi-hourglass-split'],
] as [$label,$value,$icon]): ?>
<div class="col-6 col-xl-3"><div class="mini-stat h-100"><i class="bi <?= h($icon) ?>" aria-hidden="true"></i><span><?= h($label) ?></span><strong><?= h($value) ?></strong></div></div>
<?php endforeach; ?>
</div>
<div class="row g-4">
<div class="col-xl-5"><section class="panel-card h-100"><h2 class="h5">Estado actual de plazas</h2><div class="d-flex flex-column gap-3 mt-3">
<?php foreach (['available'=>'Disponibles','occupied'=>'Ocupadas','reserved'=>'Reservadas','maintenance'=>'Mantenimiento'] as $key=>$label): ?><div class="d-flex justify-content-between border-bottom pb-2"><span><?= h($label) ?></span><strong><?= h($spaces[$key] ?? 0) ?></strong></div><?php endforeach; ?>
</div><div class="d-flex flex-wrap gap-2 mt-4"><a class="btn btn-primary" href="<?= h(app_url('/frontend/security/reservas.php')) ?>">Control de accesos</a><a class="btn btn-outline-primary" href="<?= h(app_url('/frontend/security/espacios.php')) ?>">Ver plazas</a></div></section></div>
<div class="col-xl-7"><section class="panel-card h-100"><h2 class="h5">Movimientos vehiculares de hoy</h2><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Reserva</th><th>Vehículo</th><th>Plaza</th><th>Ingreso</th><th>Salida</th></tr></thead><tbody>
<?php if (!$data['movements']): ?><tr><td colspan="5" class="text-center text-secondary">No hay movimientos registrados hoy.</td></tr><?php endif; ?>
<?php foreach ($data['movements'] as $row): ?><tr><td>#<?= h($row['id']) ?><div class="small text-secondary"><?= h($row['driver_name']) ?></div></td><td><?= h($row['plate']) ?></td><td><?= h($row['space_code']) ?></td><td><?= h($row['check_in_at'] ? format_datetime($row['check_in_at']) : '—') ?></td><td><?= h($row['check_out_at'] ? format_datetime($row['check_out_at']) : '—') ?></td></tr><?php endforeach; ?>
</tbody></table></div></section></div>
</div>
<?php render_page_end(); ?>
