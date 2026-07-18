<?php
// leaves/add.php
require_once '../includes/functions.php';
checkPermission('employee');
// Allow only employees to create leave requests
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'employee') {
    $redirect = isset($_POST['redirect_to']) && $_POST['redirect_to'] ? $_POST['redirect_to'] : 'index.php';
    header('Location: ' . $redirect . '?error=' . urlencode('غير مسموح بتقديم طلب إجازة لهذا الدور'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'];
    $leave_type = $_POST['leave_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = trim($_POST['reason']);
    
    // حساب عدد الأيام
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $total_days = $start->diff($end)->days + 1;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO leaves (employee_id, leave_type, start_date, end_date, total_days, reason, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$employee_id, $leave_type, $start_date, $end_date, $total_days, $reason, $_SESSION['user_id']]);
        
        logActivity('طلب إجازة', "تم تقديم طلب إجازة للموظف ID: $employee_id", 'create', 'leaves');
        // Redirect back to caller if provided, otherwise to leaves index
        $redirect = isset($_POST['redirect_to']) && $_POST['redirect_to'] ? $_POST['redirect_to'] : 'index.php?success=' . urlencode('تم تقديم طلب الإجازة بنجاح');
        // Prevent open redirect by allowing only internal paths
        if (strpos($redirect, '/') === 0 || strpos($redirect, 'index.php') === 0 || strpos($redirect, '../') === 0) {
            header('Location: ' . $redirect);
        } else {
            header('Location: index.php?success=' . urlencode('تم تقديم طلب الإجازة بنجاح'));
        }
        exit();
    } catch (Exception $e) {
        header('Location: index.php?error=' . urlencode($e->getMessage()));
        exit();
    }
}
?>