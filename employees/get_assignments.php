<?php
// employees/get_assignments.php
require_once __DIR__ . '/../includes/functions.php';
checkPermission('supervisor');

$employee_id = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : 0;
header('Content-Type: application/json; charset=utf-8');
if (!$employee_id) {
    echo json_encode(['success' => false, 'message' => 'معرف الموظف ناقص']);
    exit;
}

$stmt = $pdo->prepare("SELECT sa.id, sa.shift_id, sa.shift_date, s.shift_name FROM shift_assignments sa JOIN shifts s ON sa.shift_id = s.id WHERE sa.employee_id = ? AND sa.shift_date = CURDATE()");
$stmt->execute([$employee_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'data' => $rows]);
exit;
