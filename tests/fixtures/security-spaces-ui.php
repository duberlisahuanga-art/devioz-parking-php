<?php

declare(strict_types=1);

// Render synthetic spaces with the real layout; no bootstrap, database or maintenance.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function require_auth(): array
{
    return ['id' => 1, 'role' => 'security', 'name' => 'Personal de seguridad', 'email' => 'security@example.invalid'];
}

function app_url(string $path): string
{
    return '/devioz-parking-php' . $path;
}

function csrf_token(): string
{
    return 'synthetic-token';
}

function csrf_field(): string
{
    return '';
}

function consume_flash(): ?array
{
    return null;
}

final class DriverContext
{
    public static function managed(): ?array
    {
        return null;
    }

    public static function url(string $path): string
    {
        return app_url($path);
    }
}

final class Notification
{
    public static function unreadCount(int $id): int
    {
        return 0;
    }
}

final class SecurityController
{
    public static function spaces(): array
    {
        global $argv;
        $scenario = $argv[1] ?? '';
        if ($scenario === 'empty') {
            return ['spaces' => [], 'summary' => []];
        }
        $spaces = [];
        foreach (range(1, 40) as $id) {
            $state = [1 => 'reserved', 2 => 'occupied', 3 => 'maintenance', 14 => 'reserved', 27 => 'occupied'][$id] ?? 'available';
            if ($scenario === 'refresh' && $id === 1) {
                $state = 'occupied';
            }
            $hasReservation = in_array($state, ['reserved', 'occupied'], true);
            $spaces[] = ['id' => $id, 'code' => sprintf('P-%02d', $id), 'status' => $state,
                'driver_name' => $hasReservation ? 'Conductor <script>alert(1)</script>' : null,
                'driver_email' => $hasReservation ? 'driver@example.invalid' : null,
                'driver_phone' => $hasReservation ? '+51 999 999 999' : null,
                'vehicle_plate' => $hasReservation ? 'DAC-358' : null,
                'vehicle_brand' => 'KIA', 'vehicle_model' => 'Amanti', 'vehicle_color' => 'Gris',
                'vehicle_type' => $id === 27 ? 'moto' : 'car',
                'starts_on' => $hasReservation ? '2026-11-29' : null,
                'ends_on' => $hasReservation ? '2026-12-28' : null,
                'payment_status' => $id === 14 ? 'pending' : 'paid', 'amount' => '100.00',
                'reservation_id' => $hasReservation ? $id + 20 : null];
        }
        $spaces[] = $spaces[0];
        return ['spaces' => $spaces, 'summary' => ['total' => 40, 'available' => 35,
            'reserved' => $scenario === 'refresh' ? 1 : 2, 'occupied' => $scenario === 'refresh' ? 3 : 2, 'maintenance' => 1]];
    }
}

$root = dirname(__DIR__, 2);
require_once $root . '/frontend/includes/layout.php';
$source = file_get_contents($root . '/frontend/security/espacios.php');
$source = str_replace("require_once __DIR__ . '/../../backend/bootstrap.php';", '', $source);
$source = str_replace('__DIR__', var_export($root . '/frontend/security', true), $source);
eval(substr($source, strlen('<?php')));
