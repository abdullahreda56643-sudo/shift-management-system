<?php
// supervisors/delete.php
require_once '../includes/functions.php';
checkPermission('admin');

$id = isset($_GET['id']) ? $_GET['id'] : 0;
if (!$id) {
    header('Location: index.php?error=معرف المشرف مطلوب');
    exit();
}

// جلب بيانات المشرف للتسجيل
$stmt = $pdo->prepare("SELECT s.*, u.full_name FROM supervisors s JOIN users u ON s.user_id = u.id WHERE s.id = ?");
$stmt->execute([$id]);
$supervisor = $stmt->fetch();

if (!$supervisor) {
    header('Location: index.php?error=المشرف غير موجود');
    exit();
}

try {
    $pdo->beginTransaction();
    
    // حذف المشرف
    $stmt = $pdo->prepare("DELETE FROM supervisors WHERE id = ?");
    $stmt->execute([$id]);
    
    // حذف حساب المستخدم
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$supervisor['user_id']]);
    
    $pdo->commit();
    
    logActivity('حذف مشرف', "تم حذف المشرف: {$supervisor['full_name']}", 'delete', 'supervisors');
    header('Location: index.php?success=تم حذف المشرف بنجاح');
    exit();
} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit();
}
?>