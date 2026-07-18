<?php
// leaves/index.php
require_once '../includes/functions.php';
checkPermission('employee');

// الحصول على قائمة الإجازات
 $user_role = $_SESSION['user_role'];
 $user_id = $_SESSION['user_id'];

// Build dynamic query with filters from GET
 $filters = [];
 $params = [];
 $q = trim($_GET['q'] ?? '');
 $from_date = $_GET['from_date'] ?? '';
 $to_date = $_GET['to_date'] ?? '';
 $filter_employee = $_GET['employee_id'] ?? '';
 $filter_type = $_GET['leave_type'] ?? '';
 $filter_status = $_GET['status'] ?? '';

 $baseSql = "SELECT l.*, u.full_name as employee_name, u2.full_name as approved_by_name 
    FROM leaves l 
    JOIN employees e ON l.employee_id = e.id 
    JOIN users u ON e.user_id = u.id 
    LEFT JOIN users u2 ON l.approved_by = u2.id ";

if ($user_role == 'admin' || $user_role == 'supervisor') {
    $where = " WHERE 1=1";
    if ($filter_employee !== '') { $where .= " AND e.id = ?"; $params[] = $filter_employee; }
} else {
    // employee: only their own leaves
    $where = " WHERE e.user_id = ?";
    $params[] = $user_id;
}

if ($filter_type !== '') { $where .= " AND l.leave_type = ?"; $params[] = $filter_type; }
if ($filter_status !== '') { $where .= " AND l.status = ?"; $params[] = $filter_status; }
if ($q !== '') { $where .= " AND (u.full_name LIKE ? OR l.reason LIKE ? )"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($from_date !== '') { $where .= " AND l.start_date >= ?"; $params[] = $from_date; }
if ($to_date !== '') { $where .= " AND l.end_date <= ?"; $params[] = $to_date; }

 $sql = $baseSql . $where . " ORDER BY l.created_at DESC";
 $stmt = $pdo->prepare($sql);
 $stmt->execute($params);
 $leaves = $stmt->fetchAll();

// الحصول على قائمة الموظفين للإضافة
 $employees_stmt = $pdo->query("
    SELECT e.id, u.full_name 
    FROM employees e 
    JOIN users u ON e.user_id = u.id 
    WHERE e.status = 'active'
");
 $employees = $employees_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإجازات - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* ========== ريسبونسف الإجازات ========== */

        /* --- تابلت (991px فأقل) --- */
        @media(max-width:991px){
            .container-fluid.p-4{
                padding-left:16px !important;
                padding-right:16px !important;
                padding-top:20px !important;
                padding-bottom:20px !important;
            }

            /* رأس الصفحة عمودي */
            .d-flex.justify-content-between.align-items-center.mb-4{
                flex-direction:column;
                align-items:stretch;
                gap:12px;
                margin-bottom:16px !important;
            }
            .d-flex.justify-content-between.align-items-center.mb-4 h2{
                margin:0;
                font-size:1.3rem;
            }
            .d-flex.justify-content-between.align-items-center.mb-4 .btn{
                width:100%;
                justify-content:center;
                padding:10px;
            }
        }

        /* --- موبايل كبير (767px فأقل) --- */
        @media(max-width:767px){
            .container-fluid.p-4{
                padding-left:12px !important;
                padding-right:12px !important;
                padding-top:14px !important;
                padding-bottom:14px !important;
            }

            /* تقليل هوامش البطاقات */
            .card{
                border-radius:14px !important;
                margin-bottom:0 !important;
            }
            .card-body{
                padding:14px !important;
            }

            /* فلتر البحث — كل الحقول بعرض كامل */
            .row.g-2 .col-md-3,
            .row.g-2 .col-md-4{
                width:100%;
                flex:0 0 100%;
                margin-bottom:0 !important;
            }

            /* تواريخ الطلب بجانب بعض */
            .row .col-6.mb-3{
                margin-bottom:10px !important;
            }

            /* أزرار الفلتر متساوية */
            .col-12.text-end.mt-2{
                text-align:center !important;
                margin-top:12px !important;
                display:flex;
                gap:8px;
                justify-content:center;
            }
            .col-12.text-end.mt-2 .btn{
                flex:1;
                max-width:180px;
                padding:9px 12px;
            }

            /* بطاقة الإجازة — عمودية */
            .card-body.d-flex{
                flex-direction:column !important;
                align-items:stretch !important;
                gap:12px !important;
            }

            /* منطقة الحالة والأزرار */
            .card-body.d-flex .text-end{
                text-align:right !important;
                display:flex;
                align-items:center;
                justify-content:space-between;
                gap:8px;
                flex-wrap:wrap;
            }

            /* أزرار العمليات داخل البطاقة */
            .card-body.d-flex .mt-2{
                margin-top:0 !important;
                display:flex;
                gap:6px;
                width:100%;
            }
            .card-body.d-flex .mt-2 .btn-sm{
                flex:1;
                justify-content:center;
                padding:8px 6px;
                font-size:13px;
            }
        }

        /* --- موبايل متوسط (576px فأقل) --- */
        @media(max-width:576px){
            .container-fluid.p-4{
                padding-left:8px !important;
                padding-right:8px !important;
                padding-top:10px !important;
                padding-bottom:10px !important;
            }

            .card-body{
                padding:12px !important;
            }

            .row.g-4{
                gap:12px !important;
            }

            /* حجم الخطوط */
            .card-body strong{
                font-size:14px;
            }
            .card-body .text-muted{
                font-size:12px;
            }
            .card-body small{
                font-size:11px;
            }
            .card-body .mt-2:not(.text-end .mt-2){
                font-size:12px;
            }

            /* حقول الإدخال */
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
            textarea.form-control{
                min-height:70px !important;
            }

            /* أزرار الفلتر تمتلئ كلياً */
            .col-12.text-end.mt-2 .btn{
                max-width:none;
                padding:10px;
                font-size:13px;
            }

            /* بادج الحالة أكبر قليلاً للمس */
            .badge{
                font-size:11px !important;
                padding:6px 12px !important;
                font-weight:700;
            }

            /* أزرار العمليات */
            .card-body.d-flex .mt-2 .btn-sm{
                font-size:12px;
                padding:7px 4px;
            }
        }

        /* --- موبايل صغير جداً (400px فأقل) --- */
        @media(max-width:400px){
            .container-fluid.p-4{
                padding-left:6px !important;
                padding-right:6px !important;
            }

            .card{
                border-radius:12px !important;
            }

            .card-body{
                padding:10px !important;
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

            .row .col-6.mb-3{
                padding-left:4px !important;
                padding-right:4px !important;
            }

            .col-12.text-end.mt-2{
                flex-direction:column;
            }
            .col-12.text-end.mt-2 .btn{
                width:100%;
            }

            /* أزرار العمليات تصبح عمودية */
            .card-body.d-flex .text-end{
                flex-direction:column;
                align-items:stretch;
            }
            .card-body.d-flex .mt-2{
                flex-direction:column;
            }
            .card-body.d-flex .mt-2 .btn-sm{
                width:100%;
                padding:9px;
                font-size:13px;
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
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-content full-width">
            <?php include '../includes/header.php'; ?>
            <div class="container-fluid p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">إدارة الإجازات</h2>
                    <?php if ($user_role === 'employee'): ?>
                        <a href="#leaveRequestCard" class="btn btn-primary"><i class="bi bi-plus-circle"></i> طلب إجازة</a>
                    <?php endif; ?>
                </div>

                <div class="row g-4">
                    <?php if ($user_role === 'employee'): ?>
                    <div class="col-lg-4">
                        <!-- بطاقة طلب الإجازة -->
                        <div class="card" id="leaveRequestCard">
                            <div class="card-body">
                                <h5 class="card-title">طلب إجازة جديد</h5>
                                <form action="add.php" method="POST">
                                    <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                                    <?php if ($user_role == 'admin' || $user_role == 'supervisor'): ?>
                                    <div class="mb-3">
                                        <label class="form-label">الموظف</label>
                                        <select name="employee_id" class="form-control" required>
                                            <option value="">اختر الموظف</option>
                                            <?php foreach ($employees as $emp): ?>
                                            <option value="<?php echo $emp['id']; ?>"><?php echo htmlspecialchars($emp['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <?php else: ?>
                                        <input type="hidden" name="employee_id" value="<?php echo $_SESSION['user_id']; ?>">
                                    <?php endif; ?>

                                    <div class="mb-3">
                                        <label class="form-label">نوع الإجازة</label>
                                        <select name="leave_type" class="form-control" required>
                                            <option value="annual">سنوية</option>
                                            <option value="sick">مرضية</option>
                                            <option value="emergency">طارئة</option>
                                            <option value="maternity">أمومة</option>
                                            <option value="paternity">أبوة</option>
                                            <option value="unpaid">غير مدفوعة</option>
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-6 mb-3"><label class="form-label">من</label><input type="date" name="start_date" class="form-control" required></div>
                                        <div class="col-6 mb-3"><label class="form-label">إلى</label><input type="date" name="end_date" class="form-control" required></div>
                                    </div>
                                    <div class="mb-3"><label class="form-label">السبب</label><textarea name="reason" class="form-control" rows="3"></textarea></div>
                                    <div class="d-grid">
                                        <button class="btn btn-primary" type="submit">إرسال الطلب</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-8">
                    <?php else: ?>
                    <div class="col-lg-12">
                    <?php endif; ?>
                        <!-- فلتر البحث -->
                        <div class="card mb-3">
                            <div class="card-body">
                                <form method="GET" class="row g-2 align-items-end">
                                    <?php if ($user_role == 'admin' || $user_role == 'supervisor'): ?>
                                    <div class="col-md-4">
                                        <label class="form-label">الموظف</label>
                                        <select name="employee_id" class="form-control">
                                            <option value="">الجميع</option>
                                            <?php foreach ($employees as $emp): ?>
                                            <option value="<?php echo $emp['id']; ?>" <?php echo isset($_GET['employee_id']) && $_GET['employee_id']==$emp['id']?'selected':''; ?>><?php echo htmlspecialchars($emp['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <?php endif; ?>
                                    <div class="col-md-3">
                                        <label class="form-label">النوع</label>
                                        <select name="leave_type" class="form-control">
                                            <option value="">الكل</option>
                                            <option value="annual" <?php echo (isset($_GET['leave_type']) && $_GET['leave_type']=='annual')?'selected':''; ?>>سنوية</option>
                                            <option value="sick" <?php echo (isset($_GET['leave_type']) && $_GET['leave_type']=='sick')?'selected':''; ?>>مرضية</option>
                                            <option value="emergency" <?php echo (isset($_GET['leave_type']) && $_GET['leave_type']=='emergency')?'selected':''; ?>>طارئة</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">الحالة</label>
                                        <select name="status" class="form-control">
                                            <option value="">الكل</option>
                                            <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status']=='pending')?'selected':''; ?>>معلق</option>
                                            <option value="approved" <?php echo (isset($_GET['status']) && $_GET['status']=='approved')?'selected':''; ?>>موافق</option>
                                            <option value="rejected" <?php echo (isset($_GET['status']) && $_GET['status']=='rejected')?'selected':''; ?>>مرفوض</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">البحث</label>
                                        <input type="text" name="q" value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>" class="form-control" placeholder="اسم الموظف أو السبب">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">من تاريخ</label>
                                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($_GET['from_date'] ?? ''); ?>" class="form-control">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">إلى تاريخ</label>
                                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($_GET['to_date'] ?? ''); ?>" class="form-control">
                                    </div>
                                    <div class="col-12 text-end mt-2">
                                        <button class="btn btn-primary" type="submit">تطبيق</button>
                                        <a href="index.php" class="btn btn-outline-secondary">إعادة تعيين</a>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- سجل الإجازات كبطاقات -->
                        <div class="row g-3" id="leavesList">
                            <?php foreach ($leaves as $leave): ?>
                            <?php
                                $types = ['annual'=>'سنوية','sick'=>'مرضية','emergency'=>'طارئة','maternity'=>'أمومة','paternity'=>'أبوة','unpaid'=>'غير مدفوعة'];
                                $statuses = ['pending'=>'معلق','approved'=>'موافق','rejected'=>'مرفوض','cancelled'=>'ملغي'];
                                $typeLabel = $types[$leave['leave_type']] ?? $leave['leave_type'];
                                $statusLabel = $statuses[$leave['status']] ?? $leave['status'];
                            ?>
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-body d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                        <div>
                                            <div><strong><?php echo htmlspecialchars($leave['employee_name']); ?></strong> <small class="text-muted">(<?php echo $typeLabel; ?>)</small></div>
                                            <div class="text-muted mt-1"><?php echo date('Y-m-d', strtotime($leave['start_date'])); ?> — <?php echo date('Y-m-d', strtotime($leave['end_date'])); ?> (<?php echo $leave['total_days']; ?> أيام)</div>
                                            <div class="mt-2"><?php echo nl2br(htmlspecialchars($leave['reason'])); ?></div>
                                        </div>
                                        <div class="text-end">
                                            <div><span class="badge <?php echo $leave['status']=='approved'?'bg-success':($leave['status']=='pending'?'bg-warning':($leave['status']=='rejected'?'bg-danger':'bg-secondary')); ?>"><?php echo $statusLabel; ?></span></div>
                                            <div class="mt-2">
                                                <?php if ($leave['status'] == 'pending' && ($user_role == 'admin' || $user_role == 'supervisor')): ?>
                                                    <button class="btn btn-sm btn-success" onclick="approveLeave(<?php echo $leave['id']; ?>)"><i class="bi bi-check-circle"></i></button>
                                                    <button class="btn btn-sm btn-danger" onclick="rejectLeave(<?php echo $leave['id']; ?>)"><i class="bi bi-x-circle"></i></button>
                                                <?php endif; ?>
                                                <?php if ($user_role == 'admin' || $user_role == 'supervisor' || $leave['status'] == 'pending'): ?>
                                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteLeave(<?php echo $leave['id']; ?>)"><i class="bi bi-trash"></i></button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        
        function approveLeave(id) {
            if (confirm('هل أنت متأكد من الموافقة على هذه الإجازة؟')) {
                window.location.href = `approve.php?id=${id}&status=approved`;
            }
        }
        
        function rejectLeave(id) {
            if (confirm('هل أنت متأكد من رفض هذه الإجازة؟')) {
                window.location.href = `approve.php?id=${id}&status=rejected`;
            }
        }
        
        function deleteLeave(id) {
            if (confirm('هل أنت متأكد من حذف هذه الإجازة؟')) {
                window.location.href = `delete.php?id=${id}`;
            }
        }
    </script>
</body>
</html>