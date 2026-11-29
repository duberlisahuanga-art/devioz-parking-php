<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/bootstrap.php';
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

try {
    require_security();
    $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'list';
    if (in_array($action, ['play', 'download'], true)) {
        CameraRecordingService::stream((string) ($_GET['id'] ?? ''), $action === 'download');
    }
    $parking = filter_var($_GET['parking_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($parking === false) {
        throw new ValidationException('Selecciona un estacionamiento válido.');
    }
    if ($action === 'calendar') {
        json_response(CameraRecordingService::calendar($parking, is_string($_GET['month'] ?? null) ? $_GET['month'] : null));
    }
    if ($action !== 'list') {
        throw new ValidationException('Acción de consulta no permitida.');
    }
    if (is_string($_GET['date'] ?? null)) {
        json_response(CameraRecordingService::library(
            $parking,
            $_GET['date'],
            is_string($_GET['hour'] ?? null) ? $_GET['hour'] : null,
            is_string($_GET['page'] ?? null) ? $_GET['page'] : '1'
        ));
    }
    json_response(['items' => CameraRecordingService::recent($parking)]);
} catch (CameraRecordingNotFound $error) {
    json_response(['error' => $error->getMessage()], 404);
} catch (ValidationException $error) {
    json_response(['error' => $error->getMessage()], 400);
} catch (Throwable $error) {
    json_response(['error' => public_error_message($error)], http_response_code() === 403 ? 403 : 500);
}
