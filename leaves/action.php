<?php
// leaves/action.php
require_once '../includes/functions.php';

// Allow only supervisors and admins to perform approve/reject actions
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['supervisor','admin'])) {
    $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    header('Location: ' . $redirect . '?error=' . urlencode('غير مصرح لك بإجراء هذه العملية'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?error=Invalid%20method');
    exit();
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
action_input:
$action = isset($_POST['action']) ? $_POST['action'] : '';

if (!$id || !in_array($action, ['approve','reject'])) {
    $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    header('Location: ' . $redirect . '?error=' . urlencode('بيانات غير صالحة'));
    exit();
}

$status = $action === 'approve' ? 'approved' : 'rejected';

try {
    $stmt = $pdo->prepare("UPDATE leaves SET status = ?, approved_by = ?, approved_date = CURDATE() WHERE id = ?");
    $stmt->execute([$status, $_SESSION['user_id'], $id]);
    logActivity('معالجة إجازة', "تم " . ($status=='approved'?'الموافقة':'الرفض') . " على طلب الإجازة ID: $id", 'update', 'leaves');
    $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    header('Location: ' . $redirect . '?success=' . urlencode('تمت العملية بنجاح'));
    exit();
} catch (Exception $e) {
    $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    header('Location: ' . $redirect . '?error=' . urlencode($e->getMessage()));
    exit();
}
