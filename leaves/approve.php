<?php
// leaves/approve.php
require_once '../includes/functions.php';
checkPermission('supervisor');

$id = isset($_GET['id']) ? $_GET['id'] : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';

if (!$id || !in_array($status, ['approved', 'rejected'])) {
    header('Location: index.php?error=بيانات غير صالحة');
    exit();
}

try {
    $stmt = $pdo->prepare("
        UPDATE leaves 
        SET status = ?, approved_by = ?, approved_date = CURDATE() 
        WHERE id = ?
    ");
    $stmt->execute([$status, $_SESSION['user_id'], $id]);
    
    $status_text = $status == 'approved' ? 'تمت الموافقة' : 'تم الرفض';
    logActivity('معالجة إجازة', "تم $status_text على طلب الإجازة ID: $id", 'update', 'leaves');
    header('Location: index.php?success=تم ' . ($status == 'approved' ? 'الموافقة' : 'الرفض') . ' على الإجازة بنجاح');
    exit();
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit();
}
?>