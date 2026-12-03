<?php
declare(strict_types=1);

define('APP_SKIP_SESSION', true);

require_once dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

try {
    db()->query('SELECT 1');
    $status = ['status' => 'ok', 'database' => 'ok', 'time' => gmdate('c')];
    http_response_code(200);
} catch (Throwable $exception) {
    error_log('[MediTrack] Health check failed: ' . $exception->getMessage());
    $status = ['status' => 'error', 'database' => 'unavailable', 'time' => gmdate('c')];
    http_response_code(503);
}

echo json_encode($status, JSON_UNESCAPED_SLASHES);
