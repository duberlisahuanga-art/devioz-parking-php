<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function require_auth(): array
{
    return ['id' => 1, 'role' => 'security', 'name' => 'Personal de seguridad', 'email' => 'security@example.invalid'];
}

function require_security(): array
{
    return require_auth();
}

function is_admin(): bool
{
    return false;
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

final class Parking
{
    public static function devioz(): array
    {
        return ['id' => 1];
    }
}

final class CameraController
{
    public static function index(): array
    {
        global $argv;
        if (($argv[1] ?? '') === 'empty') {
            return [];
        }
        $sample = 'https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8';
        return [
            ['id' => 1, 'name' => 'Cámara Zona A', 'status' => 'active', 'preferred_quality' => 'sub', 'stream_protocol' => 'hls', 'stream_url' => $sample],
            ['id' => 2, 'name' => 'Cámara Zona B', 'status' => 'active', 'preferred_quality' => 'sub', 'stream_protocol' => 'hls', 'stream_url' => ''],
            ['id' => 3, 'name' => 'Cámara Zona C', 'status' => 'inactive', 'preferred_quality' => 'sub', 'stream_protocol' => 'hls', 'stream_url' => $sample],
            ['id' => 4, 'name' => 'Cámara Zona D', 'status' => 'active', 'preferred_quality' => 'sub', 'stream_protocol' => 'webrtc', 'stream_url' => ''],
        ];
    }
}

$root = dirname(__DIR__, 2);
require_once $root . '/frontend/includes/layout.php';
$source = file_get_contents($root . '/frontend/security/camaras.php');
$source = str_replace("require_once __DIR__ . '/../../backend/bootstrap.php';", '', $source);
$source = str_replace('__DIR__', var_export($root . '/frontend/security', true), $source);
eval(substr($source, strlen('<?php')));
