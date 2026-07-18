<?php
// reports/index.php
header('Content-Type: text/html; charset=UTF-8');
require_once '../includes/functions.php';
checkPermission('supervisor');

$selectedPeriod = isset($_GET['period']) && in_array($_GET['period'], ['day','week','month','year'], true) ? $_GET['period'] : 'day';
$selectedDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$selectedDate = date('Y-m-d', strtotime($selectedDate)) ?: date('Y-m-d');
$periodLabels = ['day' => 'يومي', 'week' => 'أسبوعي', 'month' => 'شهري', 'year' => 'سنوي'];
$periodLabel = $periodLabels[$selectedPeriod] ?? 'يومي';

// الحصول على إحصائيات للتقارير
 $stmt = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE status = 'active'");
 $total_employees = $stmt->fetch()['total'];

 $stmt = $pdo->query("SELECT COUNT(*) as total FROM shift_assignments WHERE shift_date = CURDATE()");
 $today_shifts = $stmt->fetch()['total'];

 $stmt = $pdo->query("
    SELECT DATE(shift_date) as date, COUNT(*) as count 
    FROM shift_assignments 
    WHERE shift_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
    GROUP BY DATE(shift_date) 
    ORDER BY date DESC
");
 $weekly_shifts = $stmt->fetchAll();

// الحصول على تقرير الإجازات
 $stmt = $pdo->query("
    SELECT leave_type, COUNT(*) as count 
    FROM leaves 
    WHERE status = 'approved' 
    AND YEAR(created_at) = YEAR(CURDATE()) 
    GROUP BY leave_type
");
 $leave_stats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* ========== ريسبونسف التقارير ========== */

        /* --- تابلت (991px فأقل) --- */
        @media(max-width:991px){
            .container-fluid.p-4{
                padding:16px 14px !important;
            }

            /* رأس الصفحة */
            h2.fw-bold.mb-4{
                font-size:1.2rem;
                margin-bottom:14px !important;
            }

            /* فلتر الفلاتر يصبح مرن */
            #reportsFilter{
                align-items:flex-start !important;
            }
            #reportsFilter .col-auto,
            #reportsFilter .col{
                width:100%;
                flex:0 0 100%;
                max-width:100%;
            }

            /* زر التصدير يمتلئ العرض */
            #reportsFilter .col-auto.ms-auto{
                margin-right:0 !important;
                margin-left:0 !important;
            }
            #reportsFilter .col-auto.ms-auto .btn{
                width:100%;
                justify-content:center;
                display:flex;
            }

            /* ملخص النتيجة */
            .card-body.d-flex.justify-content-between.align-items-center{
                flex-direction:column;
                align-items:flex-start !important;
                gap:4px;
            }
        }

        /* --- موبايل كبير (767px فأقل) --- */
        @media(max-width:767px){
            .container-fluid.p-4{
                padding:12px 10px !important;
            }

            h2.fw-bold.mb-4{
                font-size:1.1rem;
                margin-bottom:12px !important;
            }

            .card{
                border-radius:14px !important;
                margin-bottom:10px !important;
            }
            .card-body{
                padding:12px !important;
            }

            /* حقول الفلتر */
            .form-control,
            .form-select{
                font-size:14px !important;
                padding:9px 12px !important;
                border-radius:10px !important;
                min-height:42px;
            }
            .form-label{
                font-size:12px !important;
                margin-bottom:4px !important;
                font-weight:600;
            }

            /* مجموعة التاريخ مع الزر */
            .input-group{
                flex-direction:column;
            }
            .input-group .form-control{
                border-radius:10px !important;
                margin-bottom:6px;
            }
            .input-group .btn{
                border-radius:10px !important;
                width:100%;
                justify-content:center;
                display:flex;
            }

            /* تشيكلات الخطوط بجانب بعض */
            .form-check-inline{
                margin-left:12px !important;
                margin-right:0 !important;
            }

            /* ملخص النتيجة خط أصغر */
            .card-body.d-flex .text-muted{
                font-size:12px;
            }

            /* تحسينات الجدول */
            .table{
                font-size:12px;
            }
            .table th{
                font-size:11px;
                padding:8px 6px !important;
                white-space:nowrap;
            }
            .table td{
                padding:8px 6px !important;
                white-space:nowrap;
            }
            .btn-sm{
                font-size:11px;
                padding:4px 8px !important;
                white-space:nowrap;
            }

            /* إخفاء أعمدة غير أساسية على الموبايل */
            #employeesTable th:nth-child(2),
            #employeesTable td:nth-child(2),
            #employeesTable th:nth-child(4),
            #employeesTable td:nth-child(4),
            #employeesTable th:nth-child(5),
            #employeesTable td:nth-child(5){
                display:none;
            }
        }

        /* --- موبايل متوسط (576px فأقل) --- */
        @media(max-width:576px){
            .container-fluid.p-4{
                padding:10px 8px !important;
            }

            .card-body{
                padding:10px !important;
            }

            h2.fw-bold.mb-4{
                font-size:1rem;
            }

            .table{
                font-size:11px;
            }
            .table th,
            .table td{
                padding:6px 4px !important;
            }

            /* إخفاء المزيد من الأعمدة */
            #employeesTable th:nth-child(6),
            #employeesTable td:nth-child(6),
            #employeesTable th:nth-child(7),
            #employeesTable td:nth-child(7){
                display:none;
            }

            /* أزرار عرض التفاصيل تتكدس */
            #employeesTable .text-center{
                display:flex;
                flex-direction:column;
                gap:4px;
                align-items:stretch;
            }
            #employeesTable .text-center .btn{
                width:100%;
                justify-content:center;
                display:flex;
                font-size:11px;
                padding:6px !important;
            }
        }

        /* --- موبايل صغير جداً (400px فأقل) --- */
        @media(max-width:400px){
            .container-fluid.p-4{
                padding:8px 6px !important;
            }

            .card-body{
                padding:8px !important;
            }

            .form-control,
            .form-select{
                font-size:13px !important;
                padding:8px 10px !important;
                min-height:40px;
            }
            .form-label{
                font-size:11px !important;
            }

            .table{
                font-size:10px;
            }
            .table th,
            #employeesTable td:not(.text-center){
                padding:5px 3px !important;
            }
            #employeesTable td.text-center{
                padding:4px 3px !important;
            }

            /* إظهار اسم الموظف فقط في أول عمود */
            #employeesTable td:first-child{
                max-width:90px;
                overflow:hidden;
                text-overflow:ellipsis;
            }
            #employeesTable td:first-child,
            #employeesTable th:first-child{
                white-space:normal;
                word-break:break-all;
            }
        }

        /* --- تحسينات عامة للمس على الموبايل --- */
        @media(max-width:767px){
            /* منع التكبير عند الضغط على الحقول */
            input[type="text"],
            input[type="date"],
            input[type="search"],
            select,
            textarea{
                font-size:16px !important;
            }

            /* تحسين مساحة اللمس للأزرار */
            .btn{
                min-height:40px;
            }

            /* المودال يمتلئ الشاشة */
            .modal-dialog.modal-lg{
                margin:8px;
                max-width:calc(100% - 16px);
            }
            .modal-body{
                padding:12px !important;
            }
            .modal-header{
                padding:12px 14px !important;
            }
            .modal-footer{
                padding:10px 14px !important;
            }
            .modal-title{
                font-size:14px;
            }
            .list-group-item{
                padding:10px 12px !important;
                font-size:12px;
            }
            .alert{
                font-size:12px;
                padding:10px 12px !important;
            }

            /* سكرولبار الجدول */
            .table-responsive{
                overflow-x:auto;
                -webkit-overflow-scrolling:touch;
                margin:0 -8px;
                padding:0 8px;
            }
            .table-responsive::-webkit-scrollbar{
                height:4px;
            }
            .table-responsive::-webkit-scrollbar-thumb{
                background:#cbd5e1;
                border-radius:99px;
            }
        }

        /* --- تابلت صغير: إظهار عمود الهاتف فقط (بين 576 و 767) --- */
        @media(min-width:577px) and (max-width:767px){
            /* إظهار عمود الهاتف */
            #employeesTable th:nth-child(3),
            #employeesTable td:nth-child(3){
                display:table-cell;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-content full-width">
            <?php include '../includes/header.php'; ?>
            <div class="container-fluid p-4">
                <h2 class="fw-bold mb-4">التقارير المتطورة</h2>

                <!-- شريط الفلاتر المشابه للصورة -->
                <div class="card mb-3">
                    <div class="card-body">
                        <form id="reportsFilter" class="row g-3 align-items-center" method="get" action="index.php">
                            <div class="col-auto">
                                <label class="form-label">نوع الفلتر</label>
                                <select id="filterType" class="form-control" name="filterType">
                                    <option value="all">جميع الموظفين</option>
                                    <option value="active">الموظفين النشطين</option>
                                    <option value="inactive">الموظفين المتوقفين</option>
                                </select>
                            </div>
                            <div class="col-auto text-center">
                                <label class="form-label d-block">خط التشغيل</label>
                                <div class="form-check form-check-inline"><input class="form-check-input line-filter" type="checkbox" id="line2" value="line2"><label class="form-check-label" for="line2">Line 2</label></div>
                                <div class="form-check form-check-inline"><input class="form-check-input line-filter" type="checkbox" id="line1" value="line1"><label class="form-check-label" for="line1">Line 1</label></div>
                            </div>
                            <div class="col">
                                <label class="form-label">بحث</label>
                                <input id="filterSearch" type="text" class="form-control" placeholder="ابحث عن اسم الموظف أو القسم" name="search">
                            </div>
                            <div class="col-auto">
                                <label class="form-label">الفترة</label>
                                <select id="reportPeriod" class="form-select" name="period">
                                    <option value="day" <?php echo $selectedPeriod === 'day' ? 'selected' : ''; ?>>يومي</option>
                                    <option value="week" <?php echo $selectedPeriod === 'week' ? 'selected' : ''; ?>>أسبوعي</option>
                                    <option value="month" <?php echo $selectedPeriod === 'month' ? 'selected' : ''; ?>>شهري</option>
                                    <option value="year" <?php echo $selectedPeriod === 'year' ? 'selected' : ''; ?>>سنوي</option>
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="form-label">تاريخ محدد</label>
                                <div class="input-group">
                                    <input id="filterDate" type="date" class="form-control" name="date" value="<?php echo htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8'); ?>">
                                    <button id="applyFilter" type="submit" class="btn btn-primary">عرض</button>
                                </div>
                            </div>
                            <div class="col-auto ms-auto">
                                <a id="exportExcelBtn" href="export.php?type=employees&format=excel&period=<?php echo $selectedPeriod; ?>&date=<?php echo $selectedDate; ?>" class="btn btn-success"><i class="bi bi-file-excel"></i> تصدير Excel</a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- ملخص ونص النتيجة -->
                <div class="card mb-3">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <strong id="reportTitle">تقرير <?php echo $periodLabel; ?>: <?php echo $selectedDate; ?></strong>
                            <div class="text-muted">(<?php echo $total_employees; ?> موظف)</div>
                        </div>
                        <div class="text-muted">الفترة المختارة: <span id="selectedPeriodLabel"><?php echo $periodLabel; ?></span> · <span id="selectedDate"><?php echo $selectedDate; ?></span></div>
                    </div>
                </div>

                <!-- جدول التسجيلات -->
                <?php
                    $reportStartDate = $selectedDate;
                    $reportEndDate = $selectedDate;

                    if ($selectedPeriod === 'week') {
                        $reportStartDate = date('Y-m-d', strtotime('monday this week', strtotime($selectedDate)));
                        $reportEndDate = date('Y-m-d', strtotime('sunday this week', strtotime($selectedDate)));
                    } elseif ($selectedPeriod === 'month') {
                        $reportStartDate = date('Y-m-01', strtotime($selectedDate));
                        $reportEndDate = date('Y-m-t', strtotime($selectedDate));
                    } elseif ($selectedPeriod === 'year') {
                        $reportStartDate = date('Y-01-01', strtotime($selectedDate));
                        $reportEndDate = date('Y-12-31', strtotime($selectedDate));
                    }

                    $empSql = "SELECT e.id AS employee_id, u.full_name, u.phone
                        FROM employees e
                        JOIN users u ON e.user_id = u.id
                        WHERE e.status = 'active'
                        ORDER BY u.full_name";
                    $empStmt = $pdo->query($empSql);
                    $employees = $empStmt->fetchAll();

                    $assignmentSql = "SELECT sa.employee_id, sa.shift_date, sa.created_at, sa.status, s.shift_name, s.start_time, s.end_time
                        FROM shift_assignments sa
                        LEFT JOIN shifts s ON s.id = sa.shift_id
                        WHERE sa.shift_date BETWEEN ? AND ?
                        ORDER BY sa.employee_id, sa.created_at DESC";
                    $assignmentStmt = $pdo->prepare($assignmentSql);
                    $assignmentStmt->execute([$reportStartDate, $reportEndDate]);
                    $assignmentRows = $assignmentStmt->fetchAll();

                    $assignmentsByEmployee = [];
                    foreach ($assignmentRows as $assignment) {
                        if (!isset($assignmentsByEmployee[$assignment['employee_id']])) {
                            $assignmentsByEmployee[$assignment['employee_id']] = $assignment;
                        }
                    }
                ?>
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0" id="employeesTable">
                                <thead>
                                    <tr>
                                        <th>اسم الموظف</th>
                                        <th>الحالة</th>
                                        <th>اسم الشيفت</th>
                                        <th>وقت الشيفت</th>
                                        <th>تاريخ التسجيل</th>
                                        <th>وقت التسجيل</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($employees as $emp): ?>
                                        <?php $assignment = $assignmentsByEmployee[$emp['employee_id']] ?? null; ?>
                                        <?php $isRegistered = !empty($assignment); ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(normalizeTextEncoding($emp['full_name']), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <span class="badge <?php echo $isRegistered ? 'bg-success' : 'bg-secondary'; ?>">
                                                    <?php echo $isRegistered ? 'سجل' : 'لم يسجل'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars(normalizeTextEncoding($assignment['shift_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars(normalizeTextEncoding(!empty($assignment['start_time']) ? $assignment['start_time'] . ' - ' . $assignment['end_time'] : ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars(normalizeTextEncoding($assignment['shift_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars(normalizeTextEncoding(!empty($assignment['created_at']) ? date('H:i', strtotime($assignment['created_at'])) : ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Client-side filtering for employees table
        document.addEventListener('DOMContentLoaded', function(){
            const search = document.getElementById('filterSearch');
            const lineChecks = Array.from(document.querySelectorAll('.line-filter'));
            const table = document.getElementById('employeesTable');
            const applyBtn = document.getElementById('applyFilter');
            const selectedDate = document.getElementById('selectedDate');
            const selectedPeriodLabel = document.getElementById('selectedPeriodLabel');
            const reportTitle = document.getElementById('reportTitle');
            const filterDate = document.getElementById('filterDate');
            const reportPeriod = document.getElementById('reportPeriod');
            const exportBtn = document.getElementById('exportExcelBtn');

            const periodLabels = {day:'يومي', week:'أسبوعي', month:'شهري', year:'سنوي'};

            function applyFilters(){
                const q = (search.value || '').trim().toLowerCase();
                Array.from(table.querySelectorAll('tbody tr')).forEach(row=>{
                    const text = row.innerText.toLowerCase();
                    row.style.display = (q && !text.includes(q)) ? 'none' : '';
                });
            }

            function updateReportSummary() {
                const dateValue = filterDate.value || '<?php echo $selectedDate; ?>';
                const periodValue = reportPeriod.value || 'day';
                selectedDate.innerText = dateValue;
                selectedPeriodLabel.innerText = periodLabels[periodValue] || 'يومي';
                reportTitle.innerText = 'تقرير ' + (periodLabels[periodValue] || 'يومي') + ': ' + dateValue;
                const exportUrl = new URL('export.php', window.location.href);
                exportUrl.searchParams.set('type', 'employees');
                exportUrl.searchParams.set('format', 'excel');
                exportUrl.searchParams.set('period', periodValue);
                exportUrl.searchParams.set('date', dateValue);
                exportBtn.href = exportUrl.toString();
            }

            search.addEventListener('input', applyFilters);
            lineChecks.forEach(cb=>cb.addEventListener('change', applyFilters));
            applyBtn.addEventListener('click', function(){ updateReportSummary(); applyFilters(); });
            reportPeriod.addEventListener('change', updateReportSummary);
            filterDate.addEventListener('change', updateReportSummary);
            updateReportSummary();
        });
    </script>
</body>
</html>