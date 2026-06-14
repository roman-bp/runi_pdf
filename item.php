<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('Немає ID');
}

// Картка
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

// Каруселі
$stmt = db()->prepare("
    SELECT *
    FROM galleries
    WHERE item_id = :id
    ORDER BY sort_order ASC, id ASC
");
$stmt->execute([':id' => $id]);
$galleries = $stmt->fetchAll();

// Фото
$galleryIds = array_map(static fn($g) => (int)$g['id'], $galleries);
$photosByGallery = [];

if ($galleryIds) {
    $in = implode(',', array_fill(0, count($galleryIds), '?'));
    $stmt = db()->prepare("
        SELECT *
        FROM photos
        WHERE gallery_id IN ($in)
        ORDER BY sort_order ASC, id ASC
    ");
    $stmt->execute($galleryIds);
    $allPhotos = $stmt->fetchAll();

    foreach ($allPhotos as $photo) {
        $gid = (int)$photo['gallery_id'];
        if (!isset($photosByGallery[$gid])) {
            $photosByGallery[$gid] = [];
        }
        $photosByGallery[$gid][] = $photo;
    }
}
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($item['title']) ?></title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            color: #222;
        }

        .wrap {
            max-width: 760px;
            margin: 0 auto;
            padding: 16px;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 16px;
        }

        h1 {
            margin: 0 0 10px;
            font-size: 28px;
            line-height: 1.15;
        }

        .desc {
            white-space: pre-line;
            color: #333;
            font-size: 18px;
            line-height: 1.45;
        }

        .btn {
            display: inline-block;
            margin-top: 12px;
            padding: 10px 14px;
            border-radius: 10px;
            background: #111;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
        }

        .btn-light {
            background: #e9e9e9;
            color: #111;
        }

        .btn-danger {
            background: #c62828;
            color: #fff;
        }

        .gallery {
            background: #fff;
            border-radius: 16px;
            padding: 12px;
            margin-bottom: 12px;
        }

        .gallery-title {
            font-weight: 700;
            font-size: 20px;
            margin-bottom: 10px;
        }

        .empty {
            color: #777;
            font-size: 14px;
        }

        .photos-row {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding-bottom: 4px;
            -webkit-overflow-scrolling: touch;
        }

        .photo-card {
            flex: 0 0 auto;
            width: 180px;
        }

        .photo-card img {
            display: block;
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 12px;
            background: #eee;
        }

        .top-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .photo-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 8px;
        }

        .photo-actions .btn {
            margin-top: 0;
            padding: 8px 10px;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="wrap">

    <div class="top-actions">
        <a href="/" class="btn btn-light">← Назад</a>
        <a href="/add_gallery.php?item_id=<?= $id ?>" class="btn">+ Додати карусель</a>
        <a href="/document_pdf.php?id=<?= $id ?>" class="btn btn-light">Скачати PDF</a>

        <a
            href="/item_delete.php?id=<?= $id ?>"
            class="btn btn-danger"
            onclick="return confirm('Видалити всю картку разом з усіма фото?');"
        >
            Видалити картку
        </a>
    </div>

    <div class="card">
        <h1><?= htmlspecialchars($item['title']) ?></h1>

        <div class="desc"><?= htmlspecialchars($item['description'] ?? '') ?></div>

        <a href="/edit_item.php?id=<?= $id ?>" class="btn">Редагувати</a>
    </div>

    <?php if (!$galleries): ?>
        <div class="empty">Поки що немає каруселей</div>
    <?php else: ?>
        <?php foreach ($galleries as $g): ?>
            <?php $gid = (int)$g['id']; ?>
            <div class="gallery">
                <div class="gallery-title">
                    <?= htmlspecialchars($g['title'] ?: 'Без назви') ?>
                </div>

                <div class="top-actions">
                    <a href="/upload_photo.php?gallery_id=<?= $gid ?>" class="btn">+ Додати фото</a>
                    <a href="/edit_gallery.php?id=<?= $gid ?>" class="btn btn-light">Редагувати назву</a>

                    <a
                        href="/gallery_delete.php?id=<?= $gid ?>"
                        class="btn btn-danger"
                        onclick="return confirm('Видалити карусель і всі фото в ній?');"
                    >
                        Видалити карусель
                    </a>
                </div>

                <?php if (empty($photosByGallery[$gid])): ?>
                    <div class="empty">(поки що немає фото)</div>
                <?php else: ?>
                    <div class="photos-row">
                        <?php foreach ($photosByGallery[$gid] as $photo): ?>
                            <div class="photo-card">
                                <img src="<?= htmlspecialchars($photo['file_path']) ?>" alt="">

                                <div class="photo-actions">
                                    <a
                                        href="/photo_delete.php?id=<?= (int)$photo['id'] ?>"
                                        class="btn btn-danger"
                                        onclick="return confirm('Видалити фото?');"
                                    >
                                        Видалити
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

</body>
</html>