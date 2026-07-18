<?php
// employees/transfer_shift.php
require_once __DIR__ . '/../includes/functions.php';
checkPermission('supervisor');

$employee_id = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : 0;
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$employee_id) {
        $_SESSION['flash_error'] = 'معرف الموظف غير صالح.';
        header('Location: index.php'); exit;
    }
    // fetch employee
    $est = $pdo->prepare("SELECT e.*, u.id as user_id, u.full_name FROM employees e JOIN users u ON e.user_id = u.id WHERE e.id = ? LIMIT 1");
    $est->execute([$employee_id]);
    $emp = $est->fetch(PDO::FETCH_ASSOC);
    if (!$emp) { $_SESSION['flash_error'] = 'الموظف غير موجود.'; header('Location: index.php'); exit; }

    // today's assignments
    $ast = $pdo->prepare("SELECT sa.*, s.shift_name FROM shift_assignments sa JOIN shifts s ON sa.shift_id = s.id WHERE sa.employee_id = ? AND sa.shift_date = CURDATE()");
    $ast->execute([$employee_id]);
    $assignments = $ast->fetchAll(PDO::FETCH_ASSOC);

    // all shifts
    $sst = $pdo->query("SELECT * FROM shifts ORDER BY start_time ASC");
    $shifts = $sst->fetchAll(PDO::FETCH_ASSOC);

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // perform transfer
    $assignment_id = isset($_POST['assignment_id']) ? (int)$_POST['assignment_id'] : 0;
    $new_shift_id = isset($_POST['new_shift_id']) ? (int)$_POST['new_shift_id'] : 0;
    if (!$assignment_id || !$new_shift_id) { $_SESSION['flash_error']='المعطيات ناقصة.'; header('Location: index.php'); exit; }

    try {
$ast = $pdo->prepare("SELECT sa.*, e.user_id, s.shift_name as old_shift_name FROM shift_assignments sa JOIN employees e ON sa.employee_id = e.id JOIN shifts s ON sa.shift_id = s.id WHERE sa.id = ? LIMIT 1");
        $ast->execute([$assignment_id]);
        $ass = $ast->fetch(PDO::FETCH_ASSOC);
        if (!$ass) { $_SESSION['flash_error']='تسجيل الشيفت غير موجود.'; header('Location: index.php'); exit; }
 
        $sst = $pdo->prepare("SELECT * FROM shifts WHERE id = ? LIMIT 1");
        $sst->execute([$new_shift_id]);
        $newShift = $sst->fetch(PDO::FETCH_ASSOC);
        if (!$newShift) { $_SESSION['flash_error']='الشيفت الهدف غير موجود.'; header('Location: index.php'); exit; }
 
        // update assignment
        $upd = $pdo->prepare("UPDATE shift_assignments SET shift_id = ?, start_time = ?, end_time = ?, updated_at = NOW() WHERE id = ? LIMIT 1");
        $upd->execute([$new_shift_id, $newShift['start_time'], $newShift['end_time'], $assignment_id]);
 
        // log admin action
        logActivity('نقل موظف', "نُقل سجل ID={$assignment_id} من {$ass['old_shift_name']} إلى {$newShift['shift_name']}", 'update', 'shifts');
 
        // push notification to employee (user_id from ass)
        $to_user_id = $ass['user_id'];
        $title = 'تم نقلك لشيفت جديد';
        $message = "تم نقلك من الشيفت {$ass['old_shift_name']} إلى الشيفت {$newShift['shift_name']} بتاريخ " . date('Y-m-d H:i');
        pushNotification($to_user_id, $title, $message);

        // If AJAX, return JSON
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'message' => 'تم نقل الموظف بنجاح.']);
            exit;
        }

        $_SESSION['flash_success'] = 'تم نقل الموظف بنجاح.';
        header('Location: index.php'); exit;

    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'خطأ أثناء النقل: ' . $e->getMessage();
        header('Location: index.php'); exit;
    }
}

?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>نقل شيفت - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <style>body{font-family:Tahoma,Arial;background:#f8fafc;padding:20px}</style>
</head>
<body>
<div class="container">
    <h3>نقل شيفت للموظف: <?php echo htmlspecialchars($emp['full_name'] ?? ''); ?></h3>
    <?php if (!empty($assignments)): ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">اختر التسجيل الحالي</label>
                <select name="assignment_id" class="form-select" required>
                    <?php foreach ($assignments as $a): ?>
                        <option value="<?php echo $a['id']; ?>">#<?php echo $a['id']; ?> - <?php echo htmlspecialchars($a['shift_name']); ?> (<?php echo $a['shift_date']; ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">اختر الشيفت الجديد</label>
                <select name="new_shift_id" class="form-select" required>
                    <?php foreach ($shifts as $s): ?>
                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['shift_name']); ?> - <?php echo date('h:i A', strtotime($s['start_time'])); ?> </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary">نقل</button>
            <a href="index.php" class="btn btn-light">إلغاء</a>
        </form>
    <?php else: ?>
        <div class="alert alert-info">لا توجد تسجيلات لهذا الموظف اليوم.</div>
        <a href="index.php" class="btn btn-light">عودة</a>
    <?php endif; ?>
</div>
</body>
</html>
