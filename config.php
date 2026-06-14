<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('APP_NAME', 'Runi');
define('BASE_URL', 'https://runi.zzz.com.ua');

/*
 |------------------------------------------------------------
 | DB CONFIG
 |------------------------------------------------------------
 | DB_HOST і DB_USER підстав свої реальні з zzz.com.ua
 | DB_NAME і DB_PASS я вже поставив з твоїх даних
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'rudycc_7');
define('DB_USER', 'rudycc');
define('DB_PASS', 'GHJnjrjk24');

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}