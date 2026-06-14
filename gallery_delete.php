<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('Немає id');
}

$stmt = db()->prepare("
    SELECT *
    FROM galleries
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$gallery = $stmt->fetch();

if (!$gallery) {
    die('Карусель не знайдена');
}

$item_id = (int)$gallery['item_id'];

// знайти всі фото каруселі
$stmt = db()->prepare("
    SELECT *
    FROM photos
    WHERE gallery_id = :gallery_id
");
$stmt->execute([':gallery_id' => $id]);
$photos = $stmt->fetchAll();

// видалити файли з диска
foreach ($photos as $photo) {
    $filePath = (string)$photo['file_path'];
    $absolutePath = __DIR__ . $filePath;

    if ($filePath !== '' && is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

// видалити фото з БД
$stmt = db()->prepare("
    DELETE FROM photos
    WHERE gallery_id = :gallery_id
");
$stmt->execute([':gallery_id' => $id]);

// видалити карусель
$stmt = db()->prepare("
    DELETE FROM galleries
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);

header('Location: /item.php?id=' . $item_id);
exit;