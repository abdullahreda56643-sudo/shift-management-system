<?php
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$user = 'codvida';
$pass = '123456';
$db   = 'shift_management';

function dumpValue($value) {
    if ($value === null) {
        return '[NULL]';
    }
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function bytesToHex($value) {
    if ($value === null) {
        return '';
    }
    $bytes = unpack('C*', (string)$value);
    if (!$bytes) {
        return '';
    }
    return implode(' ', array_map(function($b){ return sprintf('%02X', $b); }, $bytes));
}

function isLikelyUtf8($value) {
    if ($value === null || $value === '') {
        return true;
    }
    return preg_match('//u', (string)$value) === 1;
}

function containsArabic($value) {
    if ($value === null || $value === '') {
        return false;
    }
    return preg_match('/[\p{Arabic}]/u', (string)$value) === 1;
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET NAMES utf8mb4");

    echo '<h2>تشخيص مشكلة ترميز سجل النشاط</h2>';

    echo '<h3>1) إعدادات الخادم والاتصال</h3>';
    $stmt = $pdo->query("SHOW VARIABLES LIKE 'character_set_%'");
    while ($row = $stmt->fetch()) {
        echo $row['Variable_name'] . ' = ' . dumpValue($row['Value']) . '<br>';
    }
    $stmt = $pdo->query("SHOW VARIABLES LIKE 'collation_%'");
    while ($row = $stmt->fetch()) {
        echo $row['Variable_name'] . ' = ' . dumpValue($row['Value']) . '<br>';
    }

    echo '<h3>2) معلومات الجدول</h3>';
    $stmt = $pdo->query("SHOW CREATE TABLE activity_logs");
    $row = $stmt->fetch();
    echo '<pre>' . htmlspecialchars($row['Create Table'], ENT_QUOTES, 'UTF-8') . '</pre>';

    echo '<h3>3) أحدث 5 سجلات مع تحليل مفصل</h3>';
    $stmt = $pdo->query("SELECT id, action, description, module, created_at FROM activity_logs ORDER BY id DESC LIMIT 5");
    $rows = $stmt->fetchAll();

    echo '<table border="1" cellpadding="6" cellspacing="0">';
    echo '<tr><th>ID</th><th>الحقل</th><th>القيمة</th><th>UTF-8؟</th><th>يحتوي على عربي؟</th><th>Bytes Hex</th></tr>';

    foreach ($rows as $row) {
        foreach (['action', 'description', 'module'] as $field) {
            $value = $row[$field];
            echo '<tr>';
            echo '<td>' . dumpValue($row['id']) . '</td>';
            echo '<td>' . dumpValue($field) . '</td>';
            echo '<td>' . dumpValue($value) . '</td>';
            echo '<td>' . (isLikelyUtf8($value) ? 'نعم' : 'لا') . '</td>';
            echo '<td>' . (containsArabic($value) ? 'نعم' : 'لا') . '</td>';
            echo '<td><code>' . htmlspecialchars(bytesToHex($value), ENT_QUOTES, 'UTF-8') . '</code></td>';
            echo '</tr>';
        }
    }
    echo '</table>';

    echo '<h3>4) اختبار إدراج/قراءة نص عربي مباشر</h3>';
    $testText = 'المالك';
    $stmt = $pdo->prepare("INSERT INTO activity_logs (action, description, module) VALUES (?, ?, ?)");
    $stmt->execute([$testText, $testText, 'diagnose']);
    $lastId = $pdo->lastInsertId();
    echo 'تم إدراج سجل اختبار برقم: ' . dumpValue($lastId) . '<br>';

    $stmt = $pdo->prepare("SELECT action, description, module FROM activity_logs WHERE id = ?");
    $stmt->execute([$lastId]);
    $testRow = $stmt->fetch();
    echo 'تمت قراءة القيمة مرة أخرى: ' . dumpValue($testRow['action']) . '<br>';

    echo '<h3>5) النتيجة</h3>';
    echo 'إذا ظهر النص العربي بصيغة مشوشة أو كان UTF-8؟ = لا، فهذا يعني أن المشكلة في البيانات القديمة أو في عملية الإدراج من التطبيق نفسه.<br>';
    echo 'إذا ظهر النص العربي صحيحًا هنا لكن الصفحة على السيرفر لا تعرضه، فالمشكلة في العرض أو في صفحة سجل النشاط.<br>';

} catch (PDOException $e) {
    echo '<h2 style="color:red;">فشل الاتصال بقاعدة البيانات</h2>';
    echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
}
