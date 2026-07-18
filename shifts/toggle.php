<?php
// shifts/toggle.php
require_once '../includes/functions.php';
checkPermission('supervisor');
ensureShiftOpenColumn();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$action = isset($_GET['action']) ? strtolower(trim($_GET['action'])) : '';

if (!$id || !in_array($action, ['open', 'close'], true)) {
    header('Location: index.php?error=' . urlencode('طلب غير صالح'));
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM shifts WHERE id = ?");
$stmt->execute([$id]);
$shift = $stmt->fetch();

if (!$shift) {
    header('Location: index.php?error=الشيفت غير موجود');
    exit();
}

$is_open = $action === 'open' ? 1 : 0;

try {
    $stmt = $pdo->prepare("UPDATE shifts SET is_open = ? WHERE id = ?");
    $stmt->execute([$is_open, $id]);

    logActivity(
        $action === 'open' ? 'فتح التسجيل' : 'إغلاق التسجيل',
        ($action === 'open' ? 'تم فتح التسجيل للشيفت: ' : 'تم إغلاق التسجيل للشيفت: ') . $shift['shift_name'],
        'update',
        'shifts'
    );

    header('Location: index.php?success=' . urlencode('تم ' . ($action === 'open' ? 'فتح' : 'إغلاق') . ' الشيفت بنجاح'));
    exit();
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit();
}
