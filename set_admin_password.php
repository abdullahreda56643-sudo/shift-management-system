<?php
require_once __DIR__ . '/config/database.php';

try {
    $newPassword = 'admin123';
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin' AND role = 'admin' LIMIT 1");
    $stmt->execute();
    $adminUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($adminUser) {
        $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$hashedPassword, $adminUser['id']]);
        $message = 'تم تحديث كلمة المرور لحساب الأدمن بنجاح إلى admin123.';
    } else {
        $insert = $pdo->prepare(
            "INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, 'admin')"
        );
        $insert->execute(['admin', 'admin@system.com', $hashedPassword, 'مدير النظام']);
        $message = 'تم إنشاء حساب الأدمن الافتراضي وكلمة المرور هي admin123.';
    }
} catch (Exception $e) {
    $message = 'حدث خطأ: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعيين كلمة مرور الأدمن</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
</head>
<body>
    <div class="container py-5">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h1 class="h4 mb-4">إعداد كلمة مرور الأدمن</h1>
                <div class="alert alert-info">هذه الصفحة تقوم بتعيين كلمة المرور لحساب الأدمن إلى <strong>admin123</strong>.</div>
                <div class="alert alert-secondary text-start">
                    <?php echo htmlspecialchars($message); ?>
                </div>
                <a href="index.php" class="btn btn-primary mt-3">العودة إلى النظام</a>
            </div>
        </div>
    </div>
</body>
</html>
