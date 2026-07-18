<?php
// shifts/add.php
require_once '../includes/functions.php';
checkPermission('supervisor');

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
    $shift_code = 'SFT_' . strtoupper(substr(preg_replace('/[^A-Z0-9]+/', '', $shift_name), 0, 20)) . '_' . substr(uniqid(), -6);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO shifts (shift_code, shift_name, start_time, end_time, shift_type, line, capacity, days_off, reg_open_time, reg_close_time, color, is_open) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$shift_code, $shift_name, $start_time, $end_time, $shift_type, $line, $capacity, $days_off, $reg_open_time, $reg_close_time, $color, $is_open]);
        
        logActivity('إضافة شيفت', "تم إضافة شيفت جديد: $shift_name", 'create', 'shifts');
        header('Location: index.php?success=تم إضافة الشيفت بنجاح');
        exit();
    } catch (Exception $e) {
        header('Location: index.php?error=' . urlencode($e->getMessage()));
        exit();
    }
}
?>