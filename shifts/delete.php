<?php
// shifts/delete.php
require_once '../includes/functions.php';
checkPermission('admin');

$id = isset($_GET['id']) ? $_GET['id'] : 0;
if (!$id) {
    header('Location: index.php?error=معرف الشيفت مطلوب');
    exit();
}

// جلب بيانات الشيفت للتسجيل
$stmt = $pdo->prepare("SELECT * FROM shifts WHERE id = ?");
$stmt->execute([$id]);
$shift = $stmt->fetch();

if (!$shift) {
    header('Location: index.php?error=الشيفت غير موجود');
    exit();
}

try {
    // حذف الشيفت
    $stmt = $pdo->prepare("DELETE FROM shifts WHERE id = ?");
    $stmt->execute([$id]);
    
    logActivity('حذف شيفت', "تم حذف الشيفت: {$shift['shift_name']}", 'delete', 'shifts');
    header('Location: index.php?success=تم حذف الشيفت بنجاح');
    exit();
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit();
}
?>