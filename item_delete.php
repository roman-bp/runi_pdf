<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('Немає ID');
}

// перевірка картки
$stmt = db()->prepare("
    SELECT *
    FROM items
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    die('Картку не знайдено');
}

// знайти всі фото через join
$stmt = db()->prepare("
    SELECT p.file_path
    FROM photos p
    JOIN galleries g ON g.id = p.gallery_id
    WHERE g.item_id = :id
");
$stmt->execute([':id' => $id]);
$photos = $stmt->fetchAll();

// видалити файли
foreach ($photos as $p) {
    $filePath = (string)$p['file_path'];
    $absolute = __DIR__ . $filePath;

    if ($filePath !== '' && is_file($absolute)) {
        @unlink($absolute);
    }
}

// видалити фото
$stmt = db()->prepare("
    DELETE p
    FROM photos p
    JOIN galleries g ON g.id = p.gallery_id
    WHERE g.item_id = :id
");
$stmt->execute([':id' => $id]);

// видалити каруселі
$stmt = db()->prepare("
    DELETE FROM galleries
    WHERE item_id = :id
");
$stmt->execute([':id' => $id]);

// видалити саму картку
$stmt = db()->prepare("
    DELETE FROM items
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);

header('Location: /');
exit;