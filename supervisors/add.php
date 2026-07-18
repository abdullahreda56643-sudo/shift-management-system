<?php
// supervisors/add.php
require_once '../includes/functions.php';
checkPermission('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $supervisor_code = 'SUP-' . date('Y') . '-' . rand(1000, 9999);
    $email = $phone . '@shift.local';
    
    try {
        $pdo->beginTransaction();
        
        // إنشاء حساب مستخدم
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, phone, password, full_name, role) 
            VALUES (?, ?, ?, ?, ?, 'supervisor')
        ");
        $stmt->execute([$phone, $email, $phone, $password, $full_name]);
        $user_id = $pdo->lastInsertId();
        
        // إنشاء سجل مشرف
        $stmt = $pdo->prepare("
            INSERT INTO supervisors (user_id, supervisor_code, hire_date) 
            VALUES (?, ?, CURDATE())
        ");
        $stmt->execute([$user_id, $supervisor_code]);
        
        $pdo->commit();
        
        logActivity('إضافة مشرف', "تم إضافة مشرف جديد: $full_name", 'create', 'supervisors');
        header('Location: index.php?success=تم إضافة المشرف بنجاح');
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        header('Location: index.php?error=' . urlencode($e->getMessage()));
        exit();
    }
}
?>