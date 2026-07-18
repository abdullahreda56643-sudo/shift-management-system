<?php
header('Content-Type: text/html; charset=utf-8');

$host = 'localhost';
$user = 'codvida';
$pass = '123456';
$db   = 'shift_management';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    echo '<h2>اتصال قاعدة البيانات ناجح</h2>';

    echo '<h3>إعدادات الترميز</h3>';
    $stmt = $pdo->query("SHOW VARIABLES LIKE 'character_set_%'");
    while ($row = $stmt->fetch()) {
        echo $row['Variable_name'] . ' = ' . $row['Value'] . '<br>';
    }

    echo '<h3>إعدادات collations</h3>';
    $stmt = $pdo->query("SHOW VARIABLES LIKE 'collation_%'");
    while ($row = $stmt->fetch()) {
        echo $row['Variable_name'] . ' = ' . $row['Value'] . '<br>';
    }

    echo '<h3>هيكل الجدول activity_logs</h3>';
    $stmt = $pdo->query("SHOW CREATE TABLE activity_logs");
    $row = $stmt->fetch();
    echo '<pre>' . htmlspecialchars($row['Create Table'], ENT_QUOTES, 'UTF-8') . '</pre>';

    echo '<h3>أحدث 10 سجلات</h3>';
    $stmt = $pdo->query("SELECT id, action, description, created_at FROM activity_logs ORDER BY id DESC LIMIT 10");
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr><th>ID</th><th>Action</th><th>Description</th><th>Created</th></tr>';
    while ($row = $stmt->fetch()) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($row['action'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '</tr>';
    }
    echo '</table>';

    echo '<h3>اختبار نص عربي مباشر</h3>';
    $test = 'المالك';
    echo 'النص: ' . htmlspecialchars($test, ENT_QUOTES, 'UTF-8');

} catch (PDOException $e) {
    echo '<h2 style="color:red;">فشل الاتصال</h2>';
    echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
}
