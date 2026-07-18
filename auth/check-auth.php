<?php
// auth/check-auth.php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// التحقق من صلاحية المستخدم
function requireRole($role) {
    if ($_SESSION['user_role'] != $role && $_SESSION['user_role'] != 'admin') {
        header('Location: ../dashboard/index.php?error=unauthorized');
        exit();
    }
}
?>