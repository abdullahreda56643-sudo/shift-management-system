<?php
// config/database.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'codvida');
define('DB_PASS', '123456');
define('DB_NAME', 'shift_management');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ]
    );
    $pdo->exec("SET NAMES utf8mb4");
    $pdo->exec("SET CHARACTER SET utf8mb4");
    $pdo->exec("SET collation_connection = utf8mb4_unicode_ci");

    try {
        $pdo->exec("SET time_zone = 'Asia/Riyadh'");
    } catch (PDOException $e) {
        $pdo->exec("SET time_zone = '+03:00'");
    }
} catch(PDOException $e) {
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// تعريف الثوابت
define('SITE_NAME', 'نظام إدارة الشفتات');
define('TIMEZONE', 'Asia/Riyadh');
date_default_timezone_set(TIMEZONE);
