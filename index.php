<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$stmt = db()->query("
    SELECT id, title, description, created_at
    FROM items
    ORDER BY id DESC
");
$items = $stmt->fetchAll();
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Runi</title>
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
        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }
        h1 {
            margin: 0;
            font-size: 28px;
        }
        .btn {
            display: inline-block;
            padding: 12px 16px;
            border-radius: 12px;
            text-decoration: none;
            background: #111;
            color: #fff;
            font-weight: 700;
        }
        .card {
            display: block;
            background: #fff;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 12px;
            text-decoration: none;
            color: #222;
            box-shadow: 0 2px 10px rgba(0,0,0,.06);
        }
        .card-title {
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 8px;
        }
        .card-meta {
            font-size: 13px;
            color: #666;
        }
        .empty {
            background: #fff;
            border-radius: 16px;
            padding: 20px;
            color: #666;
        }
        .form-box {
            background: #fff;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 18px;
            box-shadow: 0 2px 10px rgba(0,0,0,.06);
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
            min-height: 120px;
            resize: vertical;
        }
        label {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
        }
        button {
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            background: #111;
            color: #fff;
            font: inherit;
            font-weight: 700;
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top">
        <h1>Runi</h1>
    </div>

    <div class="form-box">
        <form action="/api/item_create.php" method="post">
            <label>
                Назва плашки
                <input type="text" name="title" required>
            </label>

            <label>
                Опис
                <textarea name="description"></textarea>
            </label>

            <button type="submit">Створити картку</button>
        </form>
    </div>

    <?php if (!$items): ?>
        <div class="empty">Поки що карток немає.</div>
    <?php else: ?>
        <?php foreach ($items as $item): ?>
            <a class="card" href="/item.php?id=<?= (int)$item['id'] ?>">
                <div class="card-title"><?= htmlspecialchars($item['title']) ?></div>
                <div class="card-meta">
                    ID: <?= (int)$item['id'] ?> · <?= htmlspecialchars((string)$item['created_at']) ?>
                </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>