<?php
// dashboard/withdraw_shift.php
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'] ?? 'employee';

if ($role !== 'employee') {
    $_SESSION['flash_error'] = 'ليس لديك صلاحية إلغاء الشيفت.';
    header('Location: ../dashboard/index.php');
    exit();
}

$shift_id = isset($_REQUEST['shift_id']) ? (int)$_REQUEST['shift_id'] : 0;

if (!$shift_id) {
    $_SESSION['flash_error'] = 'معرف الشيفت غير صالح.';
    header('Location: ../dashboard/index.php');
    exit();
}

try {
    $est = $pdo->prepare("SELECT * FROM employees WHERE user_id = ? LIMIT 1");
    $est->execute([$user_id]);
    $employee = $est->fetch(PDO::FETCH_ASSOC);
    if (!$employee) {
        $_SESSION['flash_error'] = 'سجل الموظف غير موجود.';
        header('Location: ../dashboard/index.php');
        exit();
    }

    // find assignment for today
    $ast = $pdo->prepare("SELECT sa.* FROM shift_assignments sa WHERE sa.employee_id = ? AND sa.shift_id = ? AND sa.shift_date = CURDATE() LIMIT 1");
    $ast->execute([$employee['id'], $shift_id]);
    $assignment = $ast->fetch(PDO::FETCH_ASSOC);
    if (!$assignment) {
        $_SESSION['flash_error'] = 'لم يتم العثور على تسجيل لهذا الشيفت اليوم.';
        header('Location: ../dashboard/index.php');
        exit();
    }

    // get shift info
    $sst = $pdo->prepare("SELECT * FROM shifts WHERE id = ? LIMIT 1");
    $sst->execute([$shift_id]);
    $shift = $sst->fetch(PDO::FETCH_ASSOC);
    if (!$shift) {
        $_SESSION['flash_error'] = 'الشيفت غير موجود.';
        header('Location: ../dashboard/index.php');
        exit();
    }

    // check registration window
    $now = date('H:i');
    if (!empty($shift['reg_open_time']) && !empty($shift['reg_close_time'])) {
        if ($now < $shift['reg_open_time'] || $now > $shift['reg_close_time']) {
            $_SESSION['flash_error'] = 'انتهت فترة التسجيل، لا يمكنك الإلغاء الآن.';
            header('Location: ../dashboard/index.php');
            exit();
        }
    }

    // delete assignment
    $dst = $pdo->prepare("DELETE FROM shift_assignments WHERE id = ? LIMIT 1");
    $dst->execute([$assignment['id']]);

    logActivity('إلغاء شيفت', "الموظف ID={$employee['id']} ألغى الشيفت ID=$shift_id", 'delete', 'shifts');
    $_SESSION['flash_success'] = 'تم إلغاء تسجيلك في الشيفت.';
    header('Location: ../dashboard/index.php');
    exit();

} catch (Exception $e) {
    $_SESSION['flash_error'] = 'خطأ أثناء إلغاء الشيفت: ' . $e->getMessage();
    header('Location: ../dashboard/index.php');
    exit();
}
