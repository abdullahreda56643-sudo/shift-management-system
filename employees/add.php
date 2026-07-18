<?php
// employees/add.php
require_once '../includes/functions.php';
checkPermission('supervisor');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $line1 = isset($_POST['line1']) ? 1 : 0;
    $line2 = isset($_POST['line2']) ? 1 : 0;
    $max_shifts_per_day = in_array($_POST['max_shifts_per_day'], ['1', '2']) ? (int)$_POST['max_shifts_per_day'] : 1;
    $employee_code = 'EMP-' . date('Y') . '-' . rand(1000, 9999);
    $email = $phone . '@shift.local';

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO users (username, email, phone, password, password_text, full_name, role) VALUES (?, ?, ?, ?, ?, ?, 'employee')");
        $stmt->execute([$phone, $email, $phone, $password, $_POST['password'], $full_name]);
        $user_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO employees (user_id, employee_code, line1, line2, max_shifts_per_day, hire_date, status) VALUES (?, ?, ?, ?, ?, CURDATE(), 'active')");
        $stmt->execute([$user_id, $employee_code, $line1, $line2, $max_shifts_per_day]);

        $pdo->commit();

        logActivity('إضافة موظف', "تم إضافة موظف جديد: $full_name", 'create', 'employees');
        header('Location: index.php?success=تم إضافة الموظف بنجاح');
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        header('Location: index.php?error=' . urlencode($e->getMessage()));
        exit();
    }
}
?>