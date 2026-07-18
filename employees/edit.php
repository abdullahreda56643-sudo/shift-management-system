<?php
// employees/edit.php
require_once '../includes/functions.php';
checkPermission('supervisor');

$id = isset($_GET['id']) ? $_GET['id'] : 0;
if (!$id) {
    header('Location: index.php?error=معرف الموظف مطلوب');
    exit();
}

// جلب بيانات الموظف
$stmt = $pdo->prepare(
    "SELECT e.*, u.id as user_id, u.full_name, u.phone, u.username FROM employees e JOIN users u ON e.user_id = u.id WHERE e.id = ?"
);
$stmt->execute([$id]);
$employee = $stmt->fetch();

if (!$employee) {
    header('Location: index.php?error=الموظف غير موجود');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $line1 = isset($_POST['line1']) ? 1 : 0;
    $line2 = isset($_POST['line2']) ? 1 : 0;
    $max_shifts_per_day = in_array($_POST['max_shifts_per_day'], ['1', '2']) ? (int)$_POST['max_shifts_per_day'] : 1;
    $status = in_array($_POST['status'], ['active', 'inactive', 'on_leave']) ? $_POST['status'] : 'active';

    try {
        $pdo->beginTransaction();

        if ($password !== '') {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, username = ?, password = ?, password_text = ? WHERE id = ?");
            $stmt->execute([$full_name, $phone, $phone, $hashedPassword, $password, $employee['user_id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, username = ? WHERE id = ?");
            $stmt->execute([$full_name, $phone, $phone, $employee['user_id']]);
        }

        $stmt = $pdo->prepare("UPDATE employees SET line1 = ?, line2 = ?, max_shifts_per_day = ?, status = ? WHERE id = ?");
        $stmt->execute([$line1, $line2, $max_shifts_per_day, $status, $id]);

        $pdo->commit();

        logActivity('تعديل موظف', "تم تعديل بيانات الموظف: $full_name", 'update', 'employees');
        header('Location: index.php?success=تم تعديل بيانات الموظف بنجاح');
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل موظف - <?php echo SITE_NAME; ?></title>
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
                                <h5 class="mb-0">تعديل بيانات الموظف</h5>
                            </div>
                            <div class="card-body">
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>

                                <form method="POST" action="">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">الاسم الكامل</label>
                                            <input type="text" name="full_name" class="form-control" 
                                                   value="<?php echo htmlspecialchars($employee['full_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">رقم الهاتف</label>
                                            <input type="text" name="phone" class="form-control" 
                                                   value="<?php echo htmlspecialchars($employee['phone']); ?>" required>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">كلمة المرور الجديدة</label>
                                            <input type="password" name="password" class="form-control" placeholder="اتركها فارغة إذا لم تتغير">
                                        </div>
                                    </div>

                                    <div class="mb-3 d-flex gap-3 align-items-center">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="editLine1" name="line1" value="1" <?php echo !empty($employee['line1']) ? 'checked' : ''; ?> >
                                            <label class="form-check-label" for="editLine1">Line1</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="editLine2" name="line2" value="1" <?php echo !empty($employee['line2']) ? 'checked' : ''; ?> >
                                            <label class="form-check-label" for="editLine2">Line2</label>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">الحد الأقصى للشيفتات في اليوم</label>
                                            <select name="max_shifts_per_day" class="form-select">
                                                <option value="1" <?php echo ($employee['max_shifts_per_day'] ?? 1) == 1 ? 'selected' : ''; ?>>1</option>
                                                <option value="2" <?php echo ($employee['max_shifts_per_day'] ?? 1) == 2 ? 'selected' : ''; ?>>2</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">الحالة</label>
                                            <select name="status" class="form-select">
                                                <option value="active" <?php echo $employee['status'] == 'active' ? 'selected' : ''; ?>>نشط</option>
                                                <option value="inactive" <?php echo $employee['status'] == 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                                                <option value="on_leave" <?php echo $employee['status'] == 'on_leave' ? 'selected' : ''; ?>>في إجازة</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">كود الموظف</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo htmlspecialchars($employee['employee_code']); ?>" disabled>
                                        <small class="text-muted">لا يمكن تعديل كود الموظف</small>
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