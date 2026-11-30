<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
$data = SecurityController::dashboard();
$spaces = $data['spaces'];
$counts = $data['counts'];
$total = (int) ($spaces['total'] ?? 0);
$percent = static fn(int $value): string => ($total > 0 ? round(100 * $value / $total) : 0) . '%';
$states = [
    'available' => 'Disponibles',
    'occupied' => 'Ocupadas',
    'reserved' => 'Reservadas',
    'maintenance' => 'Mantenimiento',
];
$segments = [];
$distributionLabels = ['Total: ' . $total . ' plazas'];
$offset = 0.0;
foreach ($states as $state => $label) {
    $size = $total > 0 ? 100 * (int) ($spaces[$state] ?? 0) / $total : 0;
    $segments[] = "var(--ops-$state) $offset% " . ($offset + $size) . '%';
    $distributionLabels[] = $label . ': ' . (int) ($spaces[$state] ?? 0);
    $offset += $size;
}
$distribution = $total > 0 ? 'conic-gradient(' . implode(',', $segments) . ')' : 'var(--border)';
// The detailed model may return more than one reservation for a space.
$map = [];
foreach ($data['space_map'] as $space) {
    $map[(int) $space['id']] = $space;
}
$now = new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
render_page_start('Centro de control operativo', 'dashboard');
?>
<link rel="stylesheet" href="<?= h(app_url('/frontend/assets/css/security-dashboard.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/security-dashboard.css')) ?>">
<div class="security-dashboard" data-security-dashboard>
    <div class="ops-intro">
        <div><span class="ops-eyebrow">PERSONAL DE SEGURIDAD</span><p>Monitoreo y gestión del estacionamiento</p></div>
        <div class="ops-updated"><span><i class="bi bi-clock" aria-hidden="true"></i> Última consulta</span>
            <time datetime="<?= h($now->format(DATE_ATOM)) ?>"><?= h($now->format('d/m/Y · H:i')) ?> · Lima</time>
        </div>
        <a class="ops-refresh" href="<?= h(app_url('/frontend/security/dashboard.php')) ?>"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Actualizar</a>
    </div>

    <div class="ops-kpis" aria-label="Indicadores de plazas">
        <?php foreach ([
            ['total', 'Plazas totales', 'bi-grid-3x3-gap', 'Capacidad instalada'],
            ['available', 'Disponibles', 'bi-check-circle', $percent((int) ($spaces['available'] ?? 0)) . ' de capacidad'],
            ['occupied', 'Ocupadas', 'bi-car-front-fill', 'Vehículos dentro'],
            ['reserved', 'Reservadas', 'bi-calendar-check', $percent((int) ($spaces['reserved'] ?? 0)) . ' de capacidad'],
        ] as [$key, $label, $icon, $hint]): ?>
            <article class="ops-kpi ops-tone-<?= h($key) ?>">
                <div><span class="ops-kpi-icon"><i class="bi <?= h($icon) ?>" aria-hidden="true"></i></span><span><?= h($label) ?></span></div>
                <strong><?= h((string) ($spaces[$key] ?? 0)) ?></strong><small><?= h($hint) ?></small>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="ops-kpis ops-kpis--compact" aria-label="Actividad del día">
        <?php foreach ([
            ['Ingresos de hoy', 'entries_today', 'entry'], ['Salidas de hoy', 'exits_today', 'exit'],
            ['Reservas vigentes', 'current_reservations', 'total'], ['Pendientes de ingreso', 'pending_entry', 'reserved'],
        ] as [$label, $key, $tone]): ?>
            <article class="ops-kpi ops-tone-<?= h($tone) ?>"><span><?= h($label) ?></span><strong><?= h((string) ($counts[$key] ?? 0)) ?></strong></article>
        <?php endforeach; ?>
    </div>

    <div class="ops-overview">
        <section class="ops-card" aria-labelledby="opsDistributionTitle">
            <header><h2 id="opsDistributionTitle">Distribución de plazas</h2></header>
            <div class="ops-distribution">
                <div class="ops-donut" style="background:<?= h($distribution) ?>" role="img" aria-label="<?= h(implode('. ', $distributionLabels)) ?>">
                    <div><strong><?= h((string) $total) ?></strong><span>Plazas</span></div>
                </div>
                <div class="ops-legend" aria-label="Filtrar mapa por estado">
                    <?php foreach (array_diff_key($states, ['maintenance' => true]) as $state => $label): ?>
                        <button type="button" data-ops-filter="<?= h($state) ?>" aria-pressed="false" aria-controls="opsMap" class="ops-tone-<?= h($state) ?>">
                            <span class="ops-dot" aria-hidden="true"></span><span><?= h($label) ?></span><strong><?= h((string) ($spaces[$state] ?? 0)) ?></strong>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <p class="ops-availability">Disponibilidad actual: <strong><?= h($percent((int) ($spaces['available'] ?? 0))) ?></strong></p>
            <p class="ops-help">Pulsa un estado para filtrar el mapa.</p>
        </section>

        <section class="ops-card ops-map-card" aria-labelledby="opsMapTitle">
            <header><h2 id="opsMapTitle">Mapa de plazas</h2><a href="<?= h(app_url('/frontend/security/espacios.php')) ?>">Ver espacios <span aria-hidden="true">›</span></a></header>
            <div class="ops-map-toolbar"><p data-ops-map-count role="status"><?= count($map) ?> plazas · Todos los estados</p><button type="button" class="ops-reset" data-ops-reset>Mostrar todas</button></div>
            <div class="ops-map" id="opsMap">
                <?php foreach ($map as $space): ?>
                    <?php $state = isset($states[$space['status']]) ? $space['status'] : 'maintenance'; ?>
                    <button type="button" class="ops-space ops-tone-<?= h($state) ?>" data-ops-space
                        data-state="<?= h($state) ?>" data-code="<?= h($space['code']) ?>"
                        data-floor="<?= h((string) $space['floor']) ?>" data-state-label="<?= h(status_label($state)) ?>"
                        aria-pressed="false" aria-controls="opsSpaceDetail"
                        aria-label="<?= h('Plaza ' . $space['code'] . ', ' . status_label($state) . ', piso ' . $space['floor']) ?>">
                        <span><?= h($space['code']) ?></span><small><?= h(status_label($state)) ?></small>
                    </button>
                <?php endforeach; ?>
            </div>
            <p class="ops-empty" data-ops-map-empty <?= $map ? 'hidden' : '' ?>>No hay plazas para mostrar.</p>
            <div class="ops-space-detail" id="opsSpaceDetail" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i><span data-ops-detail>Selecciona una plaza para consultar su estado y piso.</span></div>
        </section>
    </div>

    <section class="ops-card ops-movements" aria-labelledby="opsMovementsTitle">
        <header><h2 id="opsMovementsTitle">Movimientos vehiculares de hoy</h2><a href="<?= h(app_url('/frontend/security/reservas.php')) ?>">Ver reservas y accesos <span aria-hidden="true">›</span></a></header>
        <div class="ops-movement-tools">
            <label for="opsMovementSearch">Buscar en movimientos recientes</label>
            <input type="search" id="opsMovementSearch" data-ops-search placeholder="Placa, plaza, conductor o reserva" autocomplete="off">
            <span class="ops-help">Hasta 10 reservas con movimientos de hoy.</span>
        </div>
        <div class="ops-table-wrap" tabindex="0" role="region" aria-label="Movimientos recientes, tabla desplazable">
            <table class="ops-table"><thead><tr><th scope="col">Reserva</th><th scope="col">Vehículo</th><th scope="col">Plaza</th><th scope="col">Ingreso</th><th scope="col">Salida</th><th scope="col">Estado</th></tr></thead><tbody>
                <?php foreach ($data['movements'] as $row): ?>
                    <tr data-ops-movement>
                        <td><strong>#<?= h((string) $row['id']) ?></strong><small><?= h($row['driver_name']) ?></small></td>
                        <td><?= h($row['plate']) ?></td><td><?= h($row['space_code']) ?></td>
                        <td><?= h($row['check_in_at'] ? format_datetime($row['check_in_at']) : '—') ?></td>
                        <td><?= h($row['check_out_at'] ? format_datetime($row['check_out_at']) : '—') ?></td>
                        <td><span class="ops-status <?= $row['check_out_at'] ? 'ops-tone-available' : 'ops-tone-occupied' ?>"><?= $row['check_out_at'] ? 'Salida registrada' : 'Vehículo dentro' ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody></table>
        </div>
        <p class="ops-empty" data-ops-movements-empty role="status" <?= $data['movements'] ? 'hidden' : '' ?>>No hay movimientos registrados hoy.</p>
    </section>

    <section class="ops-shortcuts" aria-labelledby="opsShortcutsTitle">
        <h2 id="opsShortcutsTitle">Accesos rápidos</h2>
        <div>
            <?php foreach ([
                ['reservas.php', 'bi-box-arrow-in-right', 'Control de accesos'],
                ['espacios.php', 'bi-grid-3x3-gap', 'Consultar plazas'],
                ['vehiculos.php', 'bi-search', 'Buscar vehículo'],
                ['camaras.php', 'bi-camera-video', 'Ver cámaras'],
            ] as [$page, $icon, $label]): ?>
                <a href="<?= h(app_url('/frontend/security/' . $page)) ?>"><i class="bi <?= h($icon) ?>" aria-hidden="true"></i><?= h($label) ?></a>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<script src="<?= h(app_url('/frontend/assets/js/security-dashboard.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/security-dashboard.js')) ?>" defer></script>
<?php render_page_end(); ?>
