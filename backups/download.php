<?php
// backups/download.php
require_once '../includes/functions.php';
checkPermission('admin');

$filename = isset($_GET['file']) ? $_GET['file'] : '';
if (empty($filename)) {
    header('Location: index.php?error=اسم الملف مطلوب');
    exit();
}

$filepath = '../backups/' . $filename;
if (!file_exists($filepath)) {
    header('Location: index.php?error=الملف غير موجود');
    exit();
}

// إعداد رأس التحميل
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filepath));

// قراءة الملف وإرساله للمتصفح
readfile($filepath);
logActivity('تحميل نسخة احتياطية', "تم تحميل الملف: $filename", 'export', 'backups');
exit();
?>