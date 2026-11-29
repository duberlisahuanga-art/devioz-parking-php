<?php

declare(strict_types=1);

function require_admin(): array
{
    $user = require_auth();
    if (($user['role'] ?? null) !== 'admin') {
        AuditService::denied('admin_required');
        http_response_code(403);
        throw new RuntimeException('Solo el administrador puede realizar esta accion.');
    }
    return $user;
}

function require_driver(): array
{
    $user = require_auth();
    if (($user['role'] ?? null) !== 'driver') {
        AuditService::denied('driver_required');
        http_response_code(403);
        throw new RuntimeException('Esta accion solo esta disponible para conductores.');
    }
    return $user;
}

function require_security(): array
{
    $user = require_auth();
    if (($user['role'] ?? null) !== 'security') {
        AuditService::denied('security_required');
        http_response_code(403);
        throw new RuntimeException('Esta acción solo está disponible para el personal de seguridad.');
    }
    return $user;
}

function require_operational_staff(): array
{
    $user = require_auth();
    if (!in_array($user['role'] ?? null, ['admin', 'security'], true)) {
        AuditService::denied('operational_staff_required');
        http_response_code(403);
        throw new RuntimeException('No tienes permiso para realizar esta operación.');
    }
    return $user;
}

function require_camera_viewer(): array
{
    return require_operational_staff();
}

function require_reservation_owner(array $reservation): array
{
    $user = require_auth();
    if (($user['role'] ?? null) === 'admin') {
        return $user;
    }

    if ((int) $reservation['user_id'] !== (int) $user['id']) {
        AuditService::denied('reservation_owner_required');
        http_response_code(403);
        throw new RuntimeException('No tienes permiso para acceder a esta reserva.');
    }

    return $user;
}
