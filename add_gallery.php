<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$item_id = (int)($_GET['item_id'] ?? 0);

if ($item_id <= 0) {
    die('Немає item_id');
}

// якщо форма відправлена
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));

    $stmt = db()->prepare("
        INSERT INTO galleries (item_id, title, sort_order, created_at)
        VALUES (:item_id, :title, 0, NOW())
    ");
    $stmt->execute([
        ':item_id' => $item_id,
        ':title' => $title !== '' ? $title : null,
    ]);

    header("Location: /item.php?id=" . $item_id);
    exit;
}
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Нова карусель</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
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
        label {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
        }
        input {
            width: 100%;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid #ccc;
        }
        button {
            margin-top: 12px;
            padding: 12px 16px;
            border-radius: 12px;
            border: 0;
            background: #111;
            color: #fff;
            font-weight: 700;
        }
        .btn {
            display: inline-block;
            margin-bottom: 12px;
            text-decoration: none;
            color: #000;
        }
    </style>
</head>
<body>

<div class="wrap">

    <a href="/item.php?id=<?= $item_id ?>" class="btn">← Назад</a>

    <div class="card">
        <form method="post">
            <label>
                Назва каруселі (необов’язково)
                <input type="text" name="title" placeholder="Наприклад: Документи">
            </label>

            <button type="submit">Створити</button>
        </form>
    </div>

</div>

</body>
</html>