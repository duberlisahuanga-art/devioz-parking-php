<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_security();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['reservation_id'] ?? 0);
    run_post_action(function () use ($action, $id): void {
        match ($action) {
            'checkin' => ReservationController::checkin($id),
            'checkout' => ReservationController::checkout($id),
            default => throw new ValidationException('Acción operativa no permitida.'),
        };
    }, $action === 'checkin' ? 'Ingreso registrado.' : 'Salida registrada.', '/frontend/security/reservas.php');
}
$data = ReservationController::adminData($_GET);
render_page_start('Reservas y accesos', 'reservas');
?>
<section class="panel-card">
<form class="row g-2 mb-4" method="get"><div class="col-md-8"><label class="form-label" for="reservation-search">Buscar conductor, placa o reserva</label><input class="form-control" id="reservation-search" name="search" value="<?= h($data['filters']['search'] ?? '') ?>"></div><div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary w-100">Buscar</button></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Reserva</th><th>Conductor / vehículo</th><th>Plaza</th><th>Vigencia</th><th>Pago</th><th>Estado</th><th>Control</th></tr></thead><tbody>
<?php if (!$data['reservations']): ?><tr><td colspan="7" class="text-center text-secondary">No se encontraron reservas.</td></tr><?php endif; ?>
<?php foreach ($data['reservations'] as $r): $block=ReservationController::entryBlockReason($r); ?><tr><td>#<?= h($r['id']) ?></td><td><strong><?= h($r['user_name']) ?></strong><div class="small text-secondary"><?= h($r['vehicle_plate']) ?></div></td><td><?= h($r['space_code']) ?></td><td><?= h($r['starts_on']) ?><br><?= h($r['ends_on']) ?></td><td><?= h(status_label($r['payment_status'])) ?></td><td><?= h(status_label($r['status'])) ?></td><td>
<?php if ($r['status']==='active'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="checkout"><input type="hidden" name="reservation_id" value="<?= h($r['id']) ?>"><button class="btn btn-sm btn-outline-danger">Registrar salida</button></form>
<?php elseif ($block===null): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="checkin"><input type="hidden" name="reservation_id" value="<?= h($r['id']) ?>"><button class="btn btn-sm btn-success">Registrar ingreso</button></form>
<?php else: ?><span class="small text-secondary" title="<?= h($block) ?>">No habilitada: <?= h($block) ?></span><?php endif; ?>
</td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php render_page_end(); ?>
