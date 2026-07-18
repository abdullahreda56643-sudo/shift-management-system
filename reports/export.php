<?php
require_once '../includes/functions.php';
checkPermission('supervisor');

$type = isset($_GET['type']) ? $_GET['type'] : 'employees';
$format = isset($_GET['format']) ? $_GET['format'] : 'excel';
$format = $format === 'excel' ? 'excel' : 'excel';

$period = isset($_GET['period']) && in_array($_GET['period'], ['day', 'week', 'month', 'year'], true) ? $_GET['period'] : 'day';
$selectedDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$selectedDate = date('Y-m-d', strtotime($selectedDate)) ?: date('Y-m-d');

$periodLabels = ['day' => 'يومي', 'week' => 'أسبوعي', 'month' => 'شهري', 'year' => 'سنوي'];
$periodLabel = $periodLabels[$period] ?? 'يومي';

function getPeriodRange($period, $selectedDate) {
    $date = new DateTimeImmutable($selectedDate);

    switch ($period) {
        case 'week':
            $start = $date->modify('monday this week');
            $end = $start->modify('+6 days');
            break;
        case 'month':
            $start = $date->modify('first day of this month');
            $end = $date->modify('last day of this month');
            break;
        case 'year':
            $start = $date->modify('first day of january this year');
            $end = $date->modify('last day of december this year');
            break;
        default:
            $start = $date;
            $end = $date;
            break;
    }

    return [$start->format('Y-m-d'), $end->format('Y-m-d')];
}

function formatCellText($value) {
    if ($value === null) {
        return '';
    }

    $value = normalizeTextEncoding((string) $value);
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function formatLeaveText($leave) {
    $parts = [];
    $parts[] = $leave['leave_type'] ?? '';
    $parts[] = 'من ' . ($leave['start_date'] ?? '');
    $parts[] = 'إلى ' . ($leave['end_date'] ?? '');
    $parts[] = 'أيام ' . ($leave['total_days'] ?? 0);
    $parts[] = 'الحالة ' . ($leave['status'] ?? '');
    if (!empty($leave['reason'])) {
        $parts[] = 'السبب: ' . $leave['reason'];
    }

    return implode(' • ', array_filter($parts, fn($part) => $part !== ''));
}

function formatActivityText($activity) {
    $parts = [];
    $parts[] = $activity['action'] ?? '';
    $parts[] = $activity['module'] ?? '';
    $parts[] = date('Y-m-d H:i', strtotime($activity['created_at'] ?? ''));
    $parts[] = $activity['description'] ?? '';

    return implode(' • ', array_filter($parts, fn($part) => $part !== ''));
}

[$startDate, $endDate] = getPeriodRange($period, $selectedDate);

if ($type !== 'employees') {
    header('Location: index.php?error=هذا النوع غير مدعوم في التصدير الجديد');
    exit();
}

$employeeStmt = $pdo->query("SELECT e.id AS employee_id, e.department, e.position, e.status, u.id AS user_id, u.full_name, u.email, u.phone
    FROM employees e
    JOIN users u ON e.user_id = u.id
    WHERE e.status = 'active'
    ORDER BY u.full_name");
$employees = $employeeStmt->fetchAll();

$rows = [];
$assignmentStmt = $pdo->prepare("SELECT sa.employee_id, sa.shift_date, sa.created_at, sa.status, s.shift_name, s.start_time, s.end_time
    FROM shift_assignments sa
    LEFT JOIN shifts s ON s.id = sa.shift_id
    WHERE sa.shift_date BETWEEN ? AND ?
    ORDER BY sa.employee_id, sa.created_at DESC");
$assignmentStmt->execute([$startDate, $endDate]);
$assignmentRows = $assignmentStmt->fetchAll();

$assignmentsByEmployee = [];
foreach ($assignmentRows as $assignment) {
    if (!isset($assignmentsByEmployee[$assignment['employee_id']])) {
        $assignmentsByEmployee[$assignment['employee_id']] = $assignment;
    }
}

foreach ($employees as $employee) {
    $assignment = $assignmentsByEmployee[$employee['employee_id']] ?? null;
    $isRegistered = !empty($assignment);

    $rows[] = [
        'name' => $employee['full_name'] ?? '',
        'status' => $isRegistered ? 'سجل' : 'لم يسجل',
        'shift_name' => $assignment['shift_name'] ?? '',
        'shift_time' => !empty($assignment['start_time']) ? $assignment['start_time'] . ' - ' . $assignment['end_time'] : '',
        'registration_date' => $assignment['shift_date'] ?? '',
        'registration_time' => !empty($assignment['created_at']) ? date('H:i', strtotime($assignment['created_at'])) : '',
    ];
}

$title = 'تقرير الموظفين المتقدم';
$filename = 'employees_report_' . $period . '_' . $selectedDate . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

ob_start();
echo '<html xmlns="http://www.w3.org/1999/xhtml" dir="rtl" lang="ar">';
echo '<head><meta charset="UTF-8"><title>' . $title . '</title>';
echo '<style>body{font-family:Arial,sans-serif;direction:rtl;text-align:right;} table{direction:rtl;text-align:right;border-collapse:collapse;} td,th{vertical-align:top;padding:6px;border:1px solid #cbd5e1;} .title{font-size:16px;font-weight:bold;color:#0f766e;} .subtitle{font-size:12px;color:#334155;} .summary{font-size:12px;color:#0f172a;margin-top:12px;}</style>';
echo '<xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>' . $title . '</x:Name><x:WorksheetOptions><x:DisplayRightToLeft/><x:FitToPage/><x:Print><x:ValidPrinterInfo/><x:HorizontalResolution>300</x:HorizontalResolution><x:VerticalResolution>300</x:VerticalResolution></x:Print></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml>';
echo '</head>';
echo '<body style="font-family: Arial, sans-serif; direction: rtl; text-align: right;">';
echo '<div style="padding:12px; background:#f8fafc; border:1px solid #dbeafe; border-radius:8px; margin-bottom:16px;">';
echo '<div class="title">' . $title . '</div>';
echo '<div class="subtitle">الفترة: ' . $periodLabel . ' · من ' . $startDate . ' إلى ' . $endDate . '</div>';
echo '<div class="subtitle">تاريخ التصدير: ' . date('Y-m-d H:i') . '</div>';
echo '</div>';
echo '<table border="1" cellspacing="0" cellpadding="6" style="border-collapse:collapse; width:100%; font-size:12px;">';
echo '<tr style="background:#0f766e; color:#ffffff; font-weight:bold;">';
echo '<td>اسم الموظف</td><td>الحالة</td><td>اسم الشيفت</td><td>وقت الشيفت</td><td>تاريخ التسجيل</td><td>وقت التسجيل</td>';
echo '</tr>';

foreach ($rows as $row) {
    echo '<tr>';
    echo '<td style="background:#f8fafc; font-weight:bold;">' . formatCellText($row['name']) . '</td>';
    echo '<td>' . formatCellText($row['status']) . '</td>';
    echo '<td>' . formatCellText($row['shift_name']) . '</td>';
    echo '<td>' . formatCellText($row['shift_time']) . '</td>';
    echo '<td>' . formatCellText($row['registration_date']) . '</td>';
    echo '<td>' . formatCellText($row['registration_time']) . '</td>';
    echo '</tr>';
}

echo '</table>';
echo '<div class="summary">';
echo '<strong>الملخص:</strong> إجمالي الموظفين ' . count($rows) . ' · المسجلون ' . count(array_filter($rows, fn($row) => $row['status'] === 'سجل')) . ' · غير المسجلين ' . count(array_filter($rows, fn($row) => $row['status'] !== 'سجل'));
echo '</div>';
echo '</body></html>';
$output = ob_get_clean();
echo $output;
exit();
?>