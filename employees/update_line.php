<?php
// employees/update_line.php
require_once '../includes/functions.php';
checkPermission('supervisor');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?error=طلب غير صالح');
    exit();
}

$line1 = isset($_POST['line1']) ? 1 : 0;
$line2 = isset($_POST['line2']) ? 1 : 0;

try {
    $stmt = $pdo->prepare("UPDATE employees SET line1 = ?, line2 = ? WHERE id = ?");
    $stmt->execute([$line1, $line2, $id]);

    logActivity('تحديث خطوط الموظف', "تم تحديث خطوط الموظف ID=$id", 'update', 'employees');
    header('Location: index.php?success=' . urlencode('تم تحديث خطوط الموظف بنجاح'));
    exit();
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit();
}
?>