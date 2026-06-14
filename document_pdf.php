<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/dompdf/autoload.inc.php';

use Dompdf\Dompdf;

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

function pdfImageDataUri(string $absolutePath): string
{
    if (!is_file($absolutePath)) {
        return '';
    }

    $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
    $mime = 'image/jpeg';

    if ($ext === 'png') {
        $mime = 'image/png';
    } elseif ($ext === 'webp') {
        $mime = 'image/webp';
    } elseif ($ext === 'jpg' || $ext === 'jpeg') {
        $mime = 'image/jpeg';
    }

    $data = @file_get_contents($absolutePath);
    if ($data === false) {
        return '';
    }

    return 'data:' . $mime . ';base64,' . base64_encode($data);
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$title = e((string)$item['title']);
$description = nl2br(e((string)($item['description'] ?? '')));
$createdAt = e((string)$item['created_at']);
$updatedAt = e((string)$item['updated_at']);
$itemId = (int)$item['id'];

$html = '
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 22px 20px 24px 20px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #222;
            line-height: 1.45;
        }

        .doc-header {
            border-bottom: 2px solid #222;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }

        .doc-title {
            font-size: 26px;
            font-weight: bold;
            line-height: 1.15;
            margin: 0 0 12px 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-box {
            width: 31%;
            border: 1px solid #d6d6d6;
            background: #f6f6f6;
            border-radius: 8px;
            padding: 8px 10px;
            vertical-align: top;
        }

        .meta-gap {
            width: 3.5%;
        }

        .meta-label {
            font-size: 10px;
            color: #666;
            margin-bottom: 4px;
        }

        .meta-value {
            font-size: 12px;
            font-weight: bold;
            color: #111;
        }

        .section {
            margin-bottom: 18px;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            padding: 7px 10px;
            background: #111;
            color: #fff;
            margin: 0 0 10px 0;
        }

        .desc-box {
            border: 1px solid #dcdcdc;
            background: #fafafa;
            padding: 12px;
            min-height: 60px;
        }

        .gallery {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }

        .gallery-title {
            font-size: 14px;
            font-weight: bold;
            border-left: 5px solid #222;
            padding-left: 8px;
            margin: 0 0 10px 0;
        }

        .empty {
            color: #777;
            font-style: italic;
        }

        .photo-table {
            width: 100%;
            border-collapse: collapse;
        }

        .photo-cell {
            width: 48%;
            vertical-align: top;
            padding-bottom: 12px;
        }

        .photo-gap {
            width: 4%;
        }

        .photo-card {
            border: 1px solid #d8d8d8;
            background: #fbfbfb;
            padding: 8px;
        }

        .photo-img {
            width: 100%;
            height: 240px;
            object-fit: contain;
            display: block;
            background: #fff;
            border: 1px solid #e2e2e2;
        }

        .photo-caption {
            margin-top: 6px;
            font-size: 10px;
            color: #666;
            text-align: center;
        }

        .footer-note {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #777;
            text-align: right;
        }
    </style>
</head>
<body>
';

$html .= '
<div class="doc-header">
    <div class="doc-title">' . $title . '</div>

    <table class="meta-table">
        <tr>
            <td class="meta-box">
                <div class="meta-label">ID картки</div>
                <div class="meta-value">' . $itemId . '</div>
            </td>
            <td class="meta-gap"></td>
            <td class="meta-box">
                <div class="meta-label">Створено</div>
                <div class="meta-value">' . $createdAt . '</div>
            </td>
            <td class="meta-gap"></td>
            <td class="meta-box">
                <div class="meta-label">Оновлено</div>
                <div class="meta-value">' . $updatedAt . '</div>
            </td>
        </tr>
    </table>
</div>
';

$html .= '
<div class="section">
    <div class="section-title">Опис</div>
    <div class="desc-box">' . ($description !== '' ? $description : '<span class="empty">Опис відсутній</span>') . '</div>
</div>
';

$html .= '
<div class="section">
    <div class="section-title">Фото</div>
</div>
';

if (!$galleries) {
    $html .= '<div class="empty">Поки що немає каруселей.</div>';
} else {
    foreach ($galleries as $gallery) {
        $gid = (int)$gallery['id'];
        $galleryTitle = e((string)($gallery['title'] ?: 'Без назви'));

        $html .= '<div class="gallery">';
        $html .= '<div class="gallery-title">' . $galleryTitle . '</div>';

        $photos = $photosByGallery[$gid] ?? [];

        if (!$photos) {
            $html .= '<div class="empty">У цій каруселі поки що немає фото.</div>';
            $html .= '</div>';
            continue;
        }

        $html .= '<table class="photo-table">';

        $count = count($photos);
        for ($i = 0; $i < $count; $i += 2) {
            $html .= '<tr>';

            // Ліве фото
            $photo1 = $photos[$i];
            $path1 = __DIR__ . $photo1['file_path'];
            $img1 = pdfImageDataUri($path1);

            $html .= '<td class="photo-cell">';
            if ($img1 !== '') {
                $html .= '
                    <div class="photo-card">
                        <img class="photo-img" src="' . $img1 . '" alt="">
                        <div class="photo-caption">Фото ' . ($i + 1) . '</div>
                    </div>
                ';
            }
            $html .= '</td>';

            $html .= '<td class="photo-gap"></td>';

            // Праве фото
            $html .= '<td class="photo-cell">';
            if (isset($photos[$i + 1])) {
                $photo2 = $photos[$i + 1];
                $path2 = __DIR__ . $photo2['file_path'];
                $img2 = pdfImageDataUri($path2);

                if ($img2 !== '') {
                    $html .= '
                        <div class="photo-card">
                            <img class="photo-img" src="' . $img2 . '" alt="">
                            <div class="photo-caption">Фото ' . ($i + 2) . '</div>
                        </div>
                    ';
                }
            }
            $html .= '</td>';

            $html .= '</tr>';
        }

        $html .= '</table>';
        $html .= '</div>';
    }
}

$html .= '
<div class="footer-note">
    Документ сформовано системою Runi
</div>
';

$html .= '
</body>
</html>
';

$dompdf = new Dompdf();
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'document_' . $id . '.pdf';

$dompdf->stream($filename, [
    'Attachment' => true
]);