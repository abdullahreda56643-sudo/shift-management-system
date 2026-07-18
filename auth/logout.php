<?php
// auth/logout.php
session_start();
require_once '../includes/functions.php';

// تسجيل الخروج في سجل النشاط
if (isset($_SESSION['user_id'])) {
    logActivity('تم تسجيل الخروج', "قام {$_SESSION['user_name']} بتسجيل الخروج", 'logout');
}

// حذف جميع بيانات الجلسة
$_SESSION = [];
session_destroy();

// إعادة التوجيه إلى صفحة تسجيل الدخول
header('Location: login.php');
exit();
?>