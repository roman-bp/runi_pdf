<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('Немає id');
}

$stmt = db()->prepare("
    SELECT p.*, g.item_id
    FROM photos p
    LEFT JOIN galleries g ON g.id = p.gallery_id
    WHERE p.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$photo = $stmt->fetch();

if (!$photo) {
    die('Фото не знайдено');
}

$item_id = (int)$photo['item_id'];
$filePath = (string)$photo['file_path'];

$stmt = db()->prepare("
    DELETE FROM photos
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);

$absolutePath = __DIR__ . $filePath;
if ($filePath !== '' && is_file($absolutePath)) {
    @unlink($absolutePath);
}

header('Location: /item.php?id=' . $item_id);
exit;