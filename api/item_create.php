<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'error' => 'Method not allowed',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));

    if ($title === '') {
        http_response_code(422);
        echo json_encode([
            'ok' => false,
            'error' => 'Вкажи назву',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $stmt = db()->prepare("
        INSERT INTO items (title, description, created_at, updated_at)
        VALUES (:title, :description, NOW(), NOW())
    ");
    $stmt->execute([
        ':title' => $title,
        ':description' => $description !== '' ? $description : null,
    ]);

    $id = (int)db()->lastInsertId();

    echo json_encode([
        'ok' => true,
        'id' => $id,
        'message' => 'Картку створено',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}