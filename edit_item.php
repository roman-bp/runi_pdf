<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    die('Немає id');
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));

    if ($title === '') {
        die('Назва не може бути пустою');
    }

    $stmt = db()->prepare("
        UPDATE items
        SET title = :title,
            description = :description,
            updated_at = NOW()
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute([
        ':title' => $title,
        ':description' => $description,
        ':id' => $id,
    ]);

    header('Location: /item.php?id=' . $id);
    exit;
}
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Редагувати картку</title>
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
        }

        .btn-back {
            display: inline-block;
            margin-bottom: 12px;
            color: #111;
            text-decoration: none;
            font-weight: 600;
        }

        label {
            display: block;
            font-weight: 700;
            margin-bottom: 10px;
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d8d8d8;
            border-radius: 12px;
            font: inherit;
        }

        textarea {
            min-height: 220px;
            resize: vertical;
        }

        button {
            margin-top: 14px;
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
    <a class="btn-back" href="/item.php?id=<?= $id ?>">← Назад</a>

    <div class="card">
        <form method="post">
            <input type="hidden" name="id" value="<?= $id ?>">

            <label>
                Назва плашки
                <input
                    type="text"
                    name="title"
                    value="<?= htmlspecialchars((string)$item['title']) ?>"
                    required
                >
            </label>

            <label>
                Опис
                <textarea name="description"><?= htmlspecialchars((string)($item['description'] ?? '')) ?></textarea>
            </label>

            <button type="submit">Зберегти</button>
        </form>
    </div>
</div>
</body>
</html>