<?php
// supervisors/edit.php
require_once '../includes/functions.php';
checkPermission('admin');

$id = isset($_GET['id']) ? $_GET['id'] : 0;
if (!$id) {
    header('Location: index.php?error=معرف المشرف مطلوب');
    exit();
}

// جلب بيانات المشرف
$stmt = $pdo->prepare("
    SELECT s.*, u.id as user_id, u.full_name, u.email, u.phone, u.username 
    FROM supervisors s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.id = ?
");
$stmt->execute([$id]);
$supervisor = $stmt->fetch();

if (!$supervisor) {
    header('Location: index.php?error=المشرف غير موجود');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    
    try {
        $pdo->beginTransaction();
        
        // تحديث بيانات المستخدم
        if ($password !== '') {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                UPDATE users 
                SET full_name = ?, phone = ?, username = ?, password = ? 
                WHERE id = ?
            ");
            $stmt->execute([$full_name, $phone, $phone, $hashedPassword, $supervisor['user_id']]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET full_name = ?, phone = ?, username = ? 
                WHERE id = ?
            ");
            $stmt->execute([$full_name, $phone, $phone, $supervisor['user_id']]);
        }
        
        $pdo->commit();
        
        logActivity('تعديل مشرف', "تم تعديل بيانات المشرف: $full_name", 'update', 'supervisors');
        header('Location: index.php?success=تم تعديل بيانات المشرف بنجاح');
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
    <title>تعديل مشرف - <?php echo SITE_NAME; ?></title>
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
                                <h5 class="mb-0">تعديل بيانات المشرف</h5>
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
                                                   value="<?php echo htmlspecialchars($supervisor['full_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">البريد الإلكتروني</label>
                                            <input type="email" name="email" class="form-control" 
                                                   value="<?php echo htmlspecialchars($supervisor['email']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">رقم الهاتف</label>
                                            <input type="text" name="phone" class="form-control" 
                                                   value="<?php echo htmlspecialchars($supervisor['phone']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">القسم</label>
                                            <input type="text" name="department" class="form-control" 
                                                   value="<?php echo htmlspecialchars($supervisor['department']); ?>">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">الوظيفة</label>
                                            <input type="text" name="position" class="form-control" 
                                                   value="<?php echo htmlspecialchars($supervisor['position']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">الحالة</label>
                                            <select name="status" class="form-control">
                                                <option value="active" <?php echo $supervisor['status'] == 'active' ? 'selected' : ''; ?>>نشط</option>
                                                <option value="inactive" <?php echo $supervisor['status'] == 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                                            </select>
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