<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';

try {
    $stmt = db()->query('SELECT NOW() AS now_time');
    $row = $stmt->fetch();

    echo json_encode([
        'ok' => true,
        'app' => APP_NAME,
        'db' => DB_NAME,
        'time' => $row['now_time'] ?? null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}