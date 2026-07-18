<?php
// employees/toggle_status.php
require_once '../includes/functions.php';
checkPermission('supervisor');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$status = isset($_GET['status']) && in_array($_GET['status'], ['active', 'inactive', 'on_leave']) ? $_GET['status'] : null;
if (!$id || !$status) {
    header('Location: index.php?error=طلب غير صالح');
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE employees SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    logActivity('تغيير حالة الموظف', "تم تغيير حالة الموظف ID=$id إلى $status", 'update', 'employees');
    header('Location: index.php?success=' . urlencode('تم تغيير حالة الموظف بنجاح'));
    exit();
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit();
}
?>