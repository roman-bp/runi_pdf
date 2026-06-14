<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$gallery_id = (int)($_GET['gallery_id'] ?? $_POST['gallery_id'] ?? 0);

if ($gallery_id <= 0) {
    die('Немає gallery_id');
}

$stmt = db()->prepare("
    SELECT g.*, i.id AS item_id
    FROM galleries g
    LEFT JOIN items i ON i.id = g.item_id
    WHERE g.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $gallery_id]);
$gallery = $stmt->fetch();

if (!$gallery) {
    die('Карусель не знайдена');
}

$item_id = (int)$gallery['item_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    $fileGroups = [];

    if (isset($_FILES['photos'])) {
        $fileGroups[] = $_FILES['photos'];
    }

    if (isset($_FILES['photos_camera'])) {
        $fileGroups[] = $_FILES['photos_camera'];
    }

    if (!$fileGroups) {
        die('Немає файлів');
    }

    foreach ($fileGroups as $group) {
        $names = $group['name'] ?? [];
        $tmpNames = $group['tmp_name'] ?? [];
        $errors = $group['error'] ?? [];

        if (!is_array($names)) {
            $names = [$names];
            $tmpNames = [$tmpNames];
            $errors = [$errors];
        }

        foreach ($names as $i => $originalName) {
            $error = $errors[$i] ?? UPLOAD_ERR_NO_FILE;
            if ($error !== UPLOAD_ERR_OK) {
                continue;
            }

            $tmp = $tmpNames[$i] ?? '';
            if (!$tmp || !is_uploaded_file($tmp)) {
                continue;
            }

            $ext = strtolower(pathinfo((string)$originalName, PATHINFO_EXTENSION));
            if ($ext === '') {
                $ext = 'jpg';
            }

            if (!in_array($ext, $allowed, true)) {
                continue;
            }

            $newName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $relativePath = '/uploads/' . $newName;
            $absolutePath = __DIR__ . $relativePath;

            if (!move_uploaded_file($tmp, $absolutePath)) {
                continue;
            }

            $stmt = db()->prepare("
                INSERT INTO photos (gallery_id, file_path, sort_order, created_at)
                VALUES (:gallery_id, :file_path, 0, NOW())
            ");
            $stmt->execute([
                ':gallery_id' => $gallery_id,
                ':file_path' => $relativePath,
            ]);
        }
    }

    header('Location: /item.php?id=' . $item_id);
    exit;
}
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Завантаження фото</title>
    <style>
        * {
            box-sizing: border-box;
        }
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
        }
        .btn-back {
            display: inline-block;
            margin-bottom: 12px;
            color: #111;
            text-decoration: none;
            font-weight: 600;
        }
        h1 {
            margin-top: 0;
            margin-bottom: 12px;
        }
        .muted {
            color: #666;
            margin-bottom: 16px;
        }
        .block {
            margin-bottom: 18px;
            padding: 14px;
            border: 1px solid #e3e3e3;
            border-radius: 14px;
            background: #fafafa;
        }
        .block-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .block-text {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
            line-height: 1.4;
        }
        input[type="file"] {
            display: block;
            width: 100%;
        }
        button {
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            background: #111;
            color: #fff;
            font-weight: 700;
            font-size: 16px;
        }
    </style>
</head>
<body>
<div class="wrap">
    <a class="btn-back" href="/item.php?id=<?= $item_id ?>">← Назад</a>

    <div class="card">
        <h1>Додати фото</h1>
        <div class="muted">
            <strong>Карусель:</strong>
            <?= htmlspecialchars($gallery['title'] ?: 'Без назви') ?>
        </div>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="gallery_id" value="<?= $gallery_id ?>">

            <div class="block">
                <div class="block-title">З галереї</div>
                <div class="block-text">
                    Можна вибрати одразу багато фото.
                </div>
                <input
                    type="file"
                    name="photos[]"
                    accept="image/*"
                    multiple
                >
            </div>

            <div class="block">
                <div class="block-title">Зняти з камери</div>
                <div class="block-text">
                    На iPhone зазвичай додається по одному фото за раз.
                </div>
                <input
                    type="file"
                    name="photos_camera[]"
                    accept="image/*"
                    capture="environment"
                >
            </div>

            <button type="submit">Завантажити</button>
        </form>
    </div>
</div>
</body>
</html>