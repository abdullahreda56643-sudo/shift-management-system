<?php
// shifts/edit.php
require_once '../includes/functions.php';
checkPermission('supervisor');

$id = isset($_GET['id']) ? $_GET['id'] : 0;
if (!$id) {
    header('Location: index.php?error=معرف الشيفت مطلوب');
    exit();
}

// جلب بيانات الشيفت
$stmt = $pdo->prepare("SELECT * FROM shifts WHERE id = ?");
$stmt->execute([$id]);
$shift = $stmt->fetch();

if (!$shift) {
    header('Location: index.php?error=الشيفت غير موجود');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ensureShiftOpenColumn();

    $shift_name = trim($_POST['shift_name']);
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $shift_type = $_POST['shift_type'];
    $line = $_POST['line'];
    $capacity = isset($_POST['capacity']) ? (int) $_POST['capacity'] : 5;
    $availableDays = isset($_POST['days_off']) && is_array($_POST['days_off']) ? array_filter(array_map('trim', $_POST['days_off'])) : [];
    $days_off = implode(',', $availableDays);
    $today = date('l');
    $is_open = in_array($today, $availableDays) ? 1 : 0;
    $reg_open_time = $_POST['reg_open_time'] ?: null;
    $reg_close_time = $_POST['reg_close_time'] ?: null;
    $color = trim($_POST['color']) ?: '#2563eb';
    
    try {
        $stmt = $pdo->prepare("
            UPDATE shifts 
            SET shift_name = ?, start_time = ?, end_time = ?, 
                shift_type = ?, line = ?, capacity = ?, days_off = ?, reg_open_time = ?, reg_close_time = ?, color = ?, is_open = ? 
            WHERE id = ?
        ");
        $stmt->execute([$shift_name, $start_time, $end_time, $shift_type, $line, $capacity, $days_off, $reg_open_time, $reg_close_time, $color, $is_open, $id]);
        
        logActivity('تعديل شيفت', "تم تعديل الشيفت: $shift_name", 'update', 'shifts');
        header('Location: index.php?success=تم تعديل الشيفت بنجاح');
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل شيفت - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>
        <div class="main-content">
            <?php include '../includes/header.php'; ?>
            <div class="container-fluid p-4">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">تعديل الشيفت</h5>
                            </div>
                            <div class="card-body">
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>
                                
                                <form method="POST" action="">
                                    <div class="row">
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">اسم الشيفت</label>
                                            <input type="text" name="shift_name" class="form-control" 
                                                   value="<?php echo htmlspecialchars($shift['shift_name']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">وقت البداية</label>
                                            <input type="time" name="start_time" class="form-control" 
                                                   value="<?php echo $shift['start_time']; ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">وقت النهاية</label>
                                            <input type="time" name="end_time" class="form-control" 
                                                   value="<?php echo $shift['end_time']; ?>" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">نوع الشيفت</label>
                                            <select name="shift_type" class="form-control">
                                                <option value="morning" <?php echo $shift['shift_type'] == 'morning' ? 'selected' : ''; ?>>صباحي</option>
                                                <option value="evening" <?php echo $shift['shift_type'] == 'evening' ? 'selected' : ''; ?>>مسائي</option>
                                                <option value="night" <?php echo $shift['shift_type'] == 'night' ? 'selected' : ''; ?>>ليلي</option>
                                                <option value="flexible" <?php echo $shift['shift_type'] == 'flexible' ? 'selected' : ''; ?>>مرن</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">الخط المتاح</label>
                                            <select name="line" class="form-control">
                                                <option value="line1" <?php echo $shift['line'] == 'line1' ? 'selected' : ''; ?>>Line 1</option>
                                                <option value="line2" <?php echo $shift['line'] == 'line2' ? 'selected' : ''; ?>>Line 2</option>
                                                <option value="both" <?php echo $shift['line'] == 'both' ? 'selected' : ''; ?>>كلاهما</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">أيام الراحة</label>
                                            <input type="text" name="days_off" class="form-control" 
                                                   value="<?php echo htmlspecialchars($shift['days_off']); ?>">
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
                                    <a href="index.php" class="btn btn-secondary">إلغاء</a>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>