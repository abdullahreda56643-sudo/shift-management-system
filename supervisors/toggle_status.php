<?php
// supervisors/toggle_status.php
require_once '../includes/functions.php';
checkPermission('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$status = isset($_GET['status']) && in_array($_GET['status'], ['active', 'inactive']) ? $_GET['status'] : null;
if (!$id || !$status) {
    header('Location: index.php?error=طلب غير صالح');
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE supervisors SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    logActivity('تغيير حالة المشرف', "تم تغيير حالة المشرف ID=$id إلى $status", 'update', 'supervisors');
    header('Location: index.php?success=' . urlencode('تم تغيير حالة المشرف بنجاح'));
    exit();
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit();
}
?>