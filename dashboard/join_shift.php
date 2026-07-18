<?php
// dashboard/join_shift.php
require_once __DIR__ . '/../includes/functions.php';

// Only logged-in users can join shifts
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'] ?? 'employee';

// Only employees can join via this endpoint
if ($role !== 'employee') {
    $_SESSION['flash_error'] = 'ليس لديك صلاحية الانضمام إلى الشيفتات.';
    header('Location: ../dashboard/index.php');
    exit();
}

$shift_id = isset($_REQUEST['shift_id']) ? (int)$_REQUEST['shift_id'] : 0;
$line = isset($_REQUEST['line']) ? trim($_REQUEST['line']) : null;

if (!$shift_id) {
    $_SESSION['flash_error'] = 'معرف الشيفت غير صالح.';
    header('Location: ../dashboard/index.php');
    exit();
}

try {
    // find employee record
    $est = $pdo->prepare("SELECT * FROM employees WHERE user_id = ? LIMIT 1");
    $est->execute([$user_id]);
    $employee = $est->fetch(PDO::FETCH_ASSOC);
    if (!$employee) {
        $_SESSION['flash_error'] = 'سجل الموظف غير موجود أو غير مفعل.';
        header('Location: ../dashboard/index.php');
        exit();
    }

    $today = date('Y-m-d');

    // check if already assigned today
    $chk = $pdo->prepare("SELECT id FROM shift_assignments WHERE employee_id = ? AND shift_id = ? AND shift_date = ? LIMIT 1");
    $chk->execute([$employee['id'], $shift_id, $today]);
    if ($chk->fetch()) {
        $_SESSION['flash_error'] = 'أنت مسجل بالفعل في هذا الشيفت اليوم.';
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

    // check registration window if set
    $now = date('H:i');
    if (!empty($shift['reg_open_time']) && !empty($shift['reg_close_time'])) {
        if ($now < $shift['reg_open_time'] || $now > $shift['reg_close_time']) {
            $_SESSION['flash_error'] = 'خارج فترة التسجيل للشيفت.';
            header('Location: ../dashboard/index.php');
            exit();
        }
    }

    // check capacity
    $cst = $pdo->prepare("SELECT COUNT(*) as cnt FROM shift_assignments WHERE shift_id = ? AND shift_date = ?");
    $cst->execute([$shift_id, $today]);
    $cnt = (int)$cst->fetchColumn();
    if ($cnt >= (int)$shift['capacity']) {
        $_SESSION['flash_error'] = 'الشيفت ممتلئ.';
        header('Location: ../dashboard/index.php');
        exit();
    }

    // check employee max shifts per day
    $mst = $pdo->prepare("SELECT COUNT(*) FROM shift_assignments WHERE employee_id = ? AND shift_date = ?");
    $mst->execute([$employee['id'], $today]);
    $todayCount = (int)$mst->fetchColumn();
    $maxPerDay = (int)($employee['max_shifts_per_day'] ?? 1);
    if ($todayCount >= $maxPerDay) {
        $_SESSION['flash_error'] = 'وصلت إلى الحد الأقصى للشيفتات اليوم.';
        header('Location: ../dashboard/index.php');
        exit();
    }

    // check approved leave
    $lv = $pdo->prepare("SELECT id FROM leaves WHERE employee_id = ? AND status = 'approved' AND start_date <= ? AND end_date >= ? LIMIT 1");
    $today = date('Y-m-d');
    $lv->execute([$employee['id'], $today, $today]);
    if ($lv->fetch()) {
        $_SESSION['flash_error'] = 'أنت في إجازة معتمدة ولا يمكنك التسجيل.';
        header('Location: ../dashboard/index.php');
        exit();
    }

    // insert assignment
    $ist = $pdo->prepare("INSERT INTO shift_assignments (employee_id, shift_id, shift_date, start_time, end_time, status, created_by) VALUES (?, ?, ?, ?, ?, 'scheduled', ?)");
    $ist->execute([
        $employee['id'],
        $shift_id,
        $today,
        $shift['start_time'],
        $shift['end_time'],
        $user_id
    ]);

    logActivity('تسجيل شيفت', "الموظف ID={$employee['id']} انضم إلى الشيفت ID=$shift_id", 'create', 'shifts');
    $_SESSION['flash_success'] = 'تم تسجيلك في الشيفت بنجاح.';
    header('Location: ../dashboard/index.php');
    exit();

} catch (Exception $e) {
    $_SESSION['flash_error'] = 'خطأ أثناء تسجيل الشيفت: ' . $e->getMessage();
    header('Location: ../dashboard/index.php');
    exit();
}
