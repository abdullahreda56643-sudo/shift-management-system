<?php
// employees/delete.php
require_once '../includes/functions.php';
checkPermission('admin');

$id = isset($_GET['id']) ? $_GET['id'] : 0;
if (!$id) {
    header('Location: index.php?error=معرف الموظف مطلوب');
    exit();
}

// جلب بيانات الموظف للتسجيل
$stmt = $pdo->prepare("SELECT e.*, u.full_name FROM employees e JOIN users u ON e.user_id = u.id WHERE e.id = ?");
$stmt->execute([$id]);
$employee = $stmt->fetch();

if (!$employee) {
    header('Location: index.php?error=الموظف غير موجود');
    exit();
}

try {
    $pdo->beginTransaction();
    
    // حذف الموظف
    $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->execute([$id]);
    
    // حذف حساب المستخدم
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$employee['user_id']]);
    
    $pdo->commit();
    
    logActivity('حذف موظف', "تم حذف الموظف: {$employee['full_name']}", 'delete', 'employees');
    header('Location: index.php?success=تم حذف الموظف بنجاح');
    exit();
} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit();
}
?>