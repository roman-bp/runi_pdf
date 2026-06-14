<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('Немає ID');
}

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

$stmt = db()->prepare("
    SELECT *
    FROM galleries
    WHERE item_id = :id
    ORDER BY sort_order ASC, id ASC
");
$stmt->execute([':id' => $id]);
$galleries = $stmt->fetchAll();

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

$printMode = isset($_GET['print']) && $_GET['print'] === '1';
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($item['title']) ?> — документ</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #ececec;
            color: #222;
        }

        .page {
            max-width: 1000px;
            margin: 20px auto;
            background: #fff;
            padding: 28px;
            box-shadow: 0 4px 24px rgba(0,0,0,.08);
        }

        .topbar {
            max-width: 1000px;
            margin: 16px auto 0;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 10px 14px;
            border-radius: 10px;
            background: #111;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
        }

        .btn-light {
            background: #ddd;
            color: #111;
        }

        .header {
            border-bottom: 2px solid #111;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }

        .title {
            margin: 0 0 10px;
            font-size: 34px;
            line-height: 1.15;
        }

        .meta {
            color: #555;
            font-size: 15px;
            line-height: 1.5;
        }

        .section {
            margin-bottom: 28px;
        }

        .section-title {
            margin: 0 0 12px;
            font-size: 24px;
            border-left: 6px solid #111;
            padding-left: 10px;
        }

        .desc {
            font-size: 17px;
            line-height: 1.6;
            white-space: pre-line;
            color: #222;
        }

        .gallery {
            margin-bottom: 28px;
            page-break-inside: avoid;
        }

        .gallery-name {
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 14px;
        }

        .photos-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .photo-box {
            border: 1px solid #d8d8d8;
            border-radius: 12px;
            padding: 10px;
            background: #fafafa;
            page-break-inside: avoid;
        }

        .photo-box img {
            display: block;
            width: 100%;
            height: auto;
            max-height: 420px;
            object-fit: contain;
            border-radius: 8px;
            background: #fff;
        }

        .photo-caption {
            margin-top: 8px;
            font-size: 13px;
            color: #666;
        }

        .empty {
            color: #777;
            font-size: 15px;
        }

        @media (max-width: 700px) {
            .page {
                margin: 0;
                padding: 16px;
                box-shadow: none;
            }

            .topbar {
                margin: 10px 10px 0;
            }

            .title {
                font-size: 28px;
            }

            .photos-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            body {
                background: #fff;
            }

            .topbar {
                display: none;
            }

            .page {
                max-width: none;
                margin: 0;
                box-shadow: none;
                padding: 0;
            }

            .photo-box {
                break-inside: avoid;
            }

            .gallery {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<?php if (!$printMode): ?>
    <div class="topbar">
        <a href="/item.php?id=<?= $id ?>" class="btn btn-light">← Назад</a>
        <a href="/document.php?id=<?= $id ?>&print=1" class="btn">Версія для друку</a>
    </div>
<?php endif; ?>

<div class="page">
    <div class="header">
        <h1 class="title"><?= htmlspecialchars($item['title']) ?></h1>
        <div class="meta">
            <div><strong>ID картки:</strong> <?= (int)$item['id'] ?></div>
            <div><strong>Створено:</strong> <?= htmlspecialchars((string)$item['created_at']) ?></div>
            <div><strong>Оновлено:</strong> <?= htmlspecialchars((string)$item['updated_at']) ?></div>
        </div>
    </div>

    <div class="section">
        <h2 class="section-title">Опис</h2>
        <div class="desc"><?= htmlspecialchars((string)($item['description'] ?? '')) ?></div>
    </div>

    <div class="section">
        <h2 class="section-title">Фото</h2>

        <?php if (!$galleries): ?>
            <div class="empty">Поки що немає каруселей.</div>
        <?php else: ?>
            <?php foreach ($galleries as $g): ?>
                <?php $gid = (int)$g['id']; ?>
                <div class="gallery">
                    <div class="gallery-name">
                        <?= htmlspecialchars($g['title'] ?: 'Без назви') ?>
                    </div>

                    <?php if (empty($photosByGallery[$gid])): ?>
                        <div class="empty">У цій каруселі поки що немає фото.</div>
                    <?php else: ?>
                        <div class="photos-grid">
                            <?php foreach ($photosByGallery[$gid] as $index => $photo): ?>
                                <div class="photo-box">
                                    <img src="<?= htmlspecialchars($photo['file_path']) ?>" alt="">
                                    <div class="photo-caption">
                                        Фото <?= $index + 1 ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>