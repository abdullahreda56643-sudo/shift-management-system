<?php
// leaves/delete.php
require_once '../includes/functions.php';
checkPermission('employee');

$id = isset($_GET['id']) ? $_GET['id'] : 0;
if (!$id) {
    header('Location: index.php?error=معرف الإجازة مطلوب');
    exit();
}

// التحقق من صلاحية الحذف
$stmt = $pdo->prepare("SELECT * FROM leaves WHERE id = ?");
$stmt->execute([$id]);
$leave = $stmt->fetch();

if (!$leave) {
    header('Location: index.php?error=الإجازة غير موجودة');
    exit();
}

// فقط المدير أو المشرف أو صاحب الإجازة يمكنه الحذف
if ($_SESSION['user_role'] != 'admin' && 
    $_SESSION['user_role'] != 'supervisor' && 
    $leave['created_by'] != $_SESSION['user_id']) {
    header('Location: index.php?error=غير مصرح لك بحذف هذه الإجازة');
    exit();
}

try {
    $stmt = $pdo->prepare("DELETE FROM leaves WHERE id = ?");
    $stmt->execute([$id]);
    
    logActivity('حذف إجازة', "تم حذف طلب الإجازة ID: $id", 'delete', 'leaves');
    header('Location: index.php?success=تم حذف الإجازة بنجاح');
    exit();
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit();
}
?>