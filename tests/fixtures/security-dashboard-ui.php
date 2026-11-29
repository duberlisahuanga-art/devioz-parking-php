<?php

declare(strict_types=1);

// CLI-only synthetic rendering: never loads bootstrap, PDO, sessions or lifecycle jobs.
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
    public static function dashboard(): array
    {
        global $argv;
        if (($argv[1] ?? '') === 'empty') {
            return ['spaces' => [], 'counts' => [], 'movements' => [], 'space_map' => []];
        }
        $map = [];
        foreach (range(1, 40) as $id) {
            $map[] = ['id' => $id, 'code' => 'P-' . str_pad((string) $id, 2, '0', STR_PAD_LEFT),
                'floor' => 1, 'status' => $id <= 4 ? 'reserved' : ($id === 5 ? 'occupied' : 'available')];
        }
        // A duplicate model row must not duplicate the map cell.
        $map[] = $map[0];
        return [
            'spaces' => ['total' => 40, 'available' => 35, 'reserved' => 4, 'occupied' => 1, 'maintenance' => 0],
            'counts' => ['entries_today' => 2, 'exits_today' => 1, 'current_reservations' => 5, 'pending_entry' => 4],
            'space_map' => $map,
            'movements' => [
                ['id' => 22, 'plate' => 'DAC-358', 'space_code' => 'P-03', 'driver_name' => 'Conductor <script>alert(1)</script>',
                    'check_in_at' => '2026-11-29 17:54:00', 'check_out_at' => '2026-11-29 18:10:00'],
                ['id' => 23, 'plate' => 'ABC-123', 'space_code' => 'P-05', 'driver_name' => 'José Pérez',
                    'check_in_at' => '2026-11-29 18:00:00', 'check_out_at' => null],
            ],
        ];
    }
}

$root = dirname(__DIR__, 2);
require_once $root . '/frontend/includes/layout.php';
$source = file_get_contents($root . '/frontend/security/dashboard.php');
$source = str_replace("require_once __DIR__ . '/../../backend/bootstrap.php';", '', $source);
$source = str_replace('__DIR__', var_export($root . '/frontend/security', true), $source);
eval(substr($source, strlen('<?php')));
