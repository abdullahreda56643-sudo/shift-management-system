<?php
// reports/generate.php
require_once '../includes/functions.php';
checkPermission('supervisor');

// الحصول على التقارير
$type = isset($_GET['type']) ? $_GET['type'] : 'full';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// تقرير الموظفين
$employees_report = $pdo->query("
    SELECT e.*, u.full_name, u.email, u.phone, 
           COUNT(sa.id) as total_shifts,
           COUNT(CASE WHEN sa.status = 'attended' THEN 1 END) as attended_shifts,
           COUNT(CASE WHEN sa.status = 'absent' THEN 1 END) as absent_shifts
    FROM employees e
    JOIN users u ON e.user_id = u.id
    LEFT JOIN shift_assignments sa ON e.id = sa.employee_id 
        AND sa.shift_date BETWEEN '$start_date' AND '$end_date'
    WHERE e.status = 'active'
    GROUP BY e.id
    ORDER BY e.created_at DESC
")->fetchAll();

// تقرير الشيفتات
$shifts_report = $pdo->query("
    SELECT s.shift_name, COUNT(sa.id) as total_assignments,
           COUNT(CASE WHEN sa.status = 'attended' THEN 1 END) as attended,
           COUNT(CASE WHEN sa.status = 'absent' THEN 1 END) as absent,
           COUNT(CASE WHEN sa.status = 'leave' THEN 1 END) as on_leave
    FROM shifts s
    LEFT JOIN shift_assignments sa ON s.id = sa.shift_id 
        AND sa.shift_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY s.id
")->fetchAll();

// تقرير الإجازات
$leaves_report = $pdo->query("
    SELECT l.leave_type, COUNT(*) as total,
           SUM(l.total_days) as total_days
    FROM leaves l
    WHERE l.status = 'approved'
        AND l.created_at BETWEEN '$start_date' AND '$end_date'
    GROUP BY l.leave_type
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير شامل - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none; }
            .table { font-size: 12px; }
        }
        .report-header {
            border-bottom: 3px solid #667eea;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .report-header h1 {
            color: #2c3e50;
            font-weight: bold;
        }
        .report-header .subtitle {
            color: #7f8c8d;
        }
        .section-title {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            margin-top: 30px;
            margin-bottom: 20px;
        }
        .stat-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            border: 1px solid #dee2e6;
        }
        .stat-box .number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-box .label {
            color: #7f8c8d;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <!-- زر الطباعة -->
        <div class="no-print mb-4">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer"></i> طباعة التقرير
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-right"></i> العودة
            </a>
        </div>

        <!-- رأس التقرير -->
        <div class="report-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><?php echo SITE_NAME; ?></h1>
                    <p class="subtitle">تقرير شامل للفترة من <?php echo date('Y-m-d', strtotime($start_date)); ?> إلى <?php echo date('Y-m-d', strtotime($end_date)); ?></p>
                </div>
                <div class="col-md-4 text-md-start">
                    <p class="mb-1"><strong>تاريخ التقرير:</strong> <?php echo date('Y-m-d H:i'); ?></p>
                    <p class="mb-1"><strong>تم إنشاؤه بواسطة:</strong> <?php echo $_SESSION['user_name']; ?></p>
                </div>
            </div>
        </div>

        <!-- إحصائيات سريعة -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-box">
                    <div class="number"><?php echo count($employees_report); ?></div>
                    <div class="label">إجمالي الموظفين</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box">
                    <div class="number"><?php echo array_sum(array_column($shifts_report, 'total_assignments')); ?></div>
                    <div class="label">إجمالي الشيفتات</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box">
                    <div class="number"><?php echo array_sum(array_column($leaves_report, 'total')); ?></div>
                    <div class="label">الإجازات المعتمدة</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box">
                    <div class="number"><?php echo array_sum(array_column($leaves_report, 'total_days')); ?></div>
                    <div class="label">إجمالي أيام الإجازات</div>
                </div>
            </div>
        </div>

        <!-- تقرير الموظفين -->
        <h4 class="section-title">تقرير أداء الموظفين</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-primary">
                    <tr>
                        <th>#</th>
                        <th>الاسم</th>
                        <th>القسم</th>
                        <th>الوظيفة</th>
                        <th>إجمالي الشيفتات</th>
                        <th>حضر</th>
                        <th>غاب</th>
                        <th>نسبة الحضور</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees_report as $index => $emp): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($emp['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($emp['department']); ?></td>
                        <td><?php echo htmlspecialchars($emp['position']); ?></td>
                        <td><?php echo $emp['total_shifts']; ?></td>
                        <td class="text-success"><?php echo $emp['attended_shifts']; ?></td>
                        <td class="text-danger"><?php echo $emp['absent_shifts']; ?></td>
                        <td>
                            <?php 
                            $attendance_rate = $emp['total_shifts'] > 0 
                                ? round(($emp['attended_shifts'] / $emp['total_shifts']) * 100, 1) 
                                : 0;
                            ?>
                            <div class="progress">
                                <div class="progress-bar <?php echo $attendance_rate >= 80 ? 'bg-success' : ($attendance_rate >= 60 ? 'bg-warning' : 'bg-danger'); ?>" 
                                     style="width: <?php echo $attendance_rate; ?>%">
                                    <?php echo $attendance_rate; ?>%
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- تقرير الشيفتات -->
        <h4 class="section-title">توزيع الشيفتات</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-success">
                    <tr>
                        <th>نوع الشيفت</th>
                        <th>إجمالي التوزيعات</th>
                        <th>حضر</th>
                        <th>غاب</th>
                        <th>في إجازة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($shifts_report as $shift): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($shift['shift_name']); ?></td>
                        <td><?php echo $shift['total_assignments']; ?></td>
                        <td class="text-success"><?php echo $shift['attended']; ?></td>
                        <td class="text-danger"><?php echo $shift['absent']; ?></td>
                        <td class="text-warning"><?php echo $shift['on_leave']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- تقرير الإجازات -->
        <h4 class="section-title">تقرير الإجازات</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-info">
                    <tr>
                        <th>نوع الإجازة</th>
                        <th>عدد الطلبات</th>
                        <th>إجمالي الأيام</th>
                        <th>متوسط الأيام</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leaves_report as $leave): ?>
                    <tr>
                        <td>
                            <?php 
                                $types = [
                                    'annual' => 'سنوية',
                                    'sick' => 'مرضية',
                                    'emergency' => 'طارئة',
                                    'maternity' => 'أمومة',
                                    'paternity' => 'أبوة',
                                    'unpaid' => 'غير مدفوعة'
                                ];
                                echo $types[$leave['leave_type']] ?? $leave['leave_type'];
                            ?>
                        </td>
                        <td><?php echo $leave['total']; ?></td>
                        <td><?php echo $leave['total_days']; ?></td>
                        <td><?php echo round($leave['total_days'] / $leave['total'], 1); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- تذييل التقرير -->
        <div class="text-center text-muted mt-5 pt-3 border-top">
            <p>تم إنشاء هذا التقرير بواسطة نظام إدارة الشفتات - <?php echo date('Y'); ?></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>