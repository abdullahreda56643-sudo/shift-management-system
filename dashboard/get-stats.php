<?php
// dashboard/get-stats.php
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'غير مصرح']);
    exit();
}

header('Content-Type: application/json');

$stats = [];

// إجمالي الموظفين
$stmt = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE status = 'active'");
$stats['إجمالي الموظفين'] = $stmt->fetch()['total'];

// إجمالي المشرفين
$stmt = $pdo->query("SELECT COUNT(*) as total FROM supervisors WHERE status = 'active'");
$stats['المشرفين'] = $stmt->fetch()['total'];

// شيفتات اليوم
$stmt = $pdo->query("SELECT COUNT(*) as total FROM shift_assignments WHERE shift_date = CURDATE()");
$stats['شيفتات اليوم'] = $stmt->fetch()['total'];

// إجازات معلقة
$stmt = $pdo->query("SELECT COUNT(*) as total FROM leaves WHERE status = 'pending'");
$stats['إجازات معلقة'] = $stmt->fetch()['total'];

// الحضور اليوم
$stmt = $pdo->query("
    SELECT 
        COUNT(CASE WHEN status = 'attended' THEN 1 END) as attended,
        COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent
    FROM shift_assignments 
    WHERE shift_date = CURDATE()
");
$attendance = $stmt->fetch();
$stats['حضر اليوم'] = $attendance['attended'] ?? 0;
$stats['غاب اليوم'] = $attendance['absent'] ?? 0;

echo json_encode($stats);
?>