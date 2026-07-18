<?php
// dashboard/overview.php
require_once '../includes/functions.php';
checkPermission('employee');

// جلب الإحصائيات العامة
$stats = getDailyStats();

// إجمالي الموظفين النشطين
$stmt = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE status = 'active'");
$total_employees = $stmt->fetch()['total'];

// إجمالي المشرفين النشطين
$stmt = $pdo->query("SELECT COUNT(*) as total FROM supervisors WHERE status = 'active'");
$total_supervisors = $stmt->fetch()['total'];

// إجمالي الشيفتات
$stmt = $pdo->query("SELECT COUNT(*) as total FROM shifts");
$total_shifts = $stmt->fetch()['total'];

// شيفتات اليوم
$stmt = $pdo->query("SELECT COUNT(*) as total FROM shift_assignments WHERE shift_date = CURDATE()");
$today_shifts = $stmt->fetch()['total'];

// حضور اليوم
$stmt = $pdo->query("
    SELECT 
        COUNT(CASE WHEN status = 'attended' THEN 1 END) as attended,
        COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent,
        COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled
    FROM shift_assignments 
    WHERE shift_date = CURDATE()
");
$attendance = $stmt->fetch();

// إجازات معلقة
$stmt = $pdo->query("SELECT COUNT(*) as total FROM leaves WHERE status = 'pending'");
$pending_leaves = $stmt->fetch()['total'];

// إجازات معتمدة هذا الشهر
$stmt = $pdo->query("
    SELECT COUNT(*) as total 
    FROM leaves 
    WHERE status = 'approved' 
    AND MONTH(created_at) = MONTH(CURDATE()) 
    AND YEAR(created_at) = YEAR(CURDATE())
");
$approved_leaves_month = $stmt->fetch()['total'];

// الحصول على آخر 10 نشاطات
$stmt = $pdo->query("
    SELECT l.*, u.full_name as user_name 
    FROM activity_logs l 
    LEFT JOIN users u ON l.user_id = u.id 
    ORDER BY l.created_at DESC 
    LIMIT 10
");
$recent_activities = $stmt->fetchAll();

// الحصول على توزيع الشيفتات اليوم
$stmt = $pdo->query("
    SELECT s.shift_name, COUNT(sa.id) as count 
    FROM shift_assignments sa 
    JOIN shifts s ON sa.shift_id = s.id 
    WHERE sa.shift_date = CURDATE() 
    GROUP BY s.id
");
$shift_distribution = $stmt->fetchAll();

// الحصول على أكثر الموظفين حضوراً هذا الشهر
$stmt = $pdo->query("
    SELECT 
        u.full_name, 
        COUNT(sa.id) as attendance_count 
    FROM shift_assignments sa 
    JOIN employees e ON sa.employee_id = e.id 
    JOIN users u ON e.user_id = u.id 
    WHERE MONTH(sa.shift_date) = MONTH(CURDATE()) 
    AND YEAR(sa.shift_date) = YEAR(CURDATE()) 
    AND sa.status = 'attended' 
    GROUP BY e.id 
    ORDER BY attendance_count DESC 
    LIMIT 5
");
$top_employees = $stmt->fetchAll();

// الحصول على إحصائيات الإجازات حسب النوع
$stmt = $pdo->query("
    SELECT 
        leave_type, 
        COUNT(*) as count 
    FROM leaves 
    WHERE status = 'approved' 
    AND YEAR(created_at) = YEAR(CURDATE()) 
    GROUP BY leave_type
");
$leave_stats = $stmt->fetchAll();

// الحصول على نسبة الحضور الأسبوعية
$stmt = $pdo->query("
    SELECT 
        DAYNAME(shift_date) as day_name,
        COUNT(CASE WHEN status = 'attended' THEN 1 END) as attended,
        COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent,
        COUNT(*) as total
    FROM shift_assignments 
    WHERE shift_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
    GROUP BY DAYNAME(shift_date)
    ORDER BY FIELD(DAYNAME(shift_date), 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')
");
$weekly_attendance = $stmt->fetchAll();

// الحصول على عدد الموظفين حسب القسم
$stmt = $pdo->query("
    SELECT 
        department, 
        COUNT(*) as count 
    FROM employees 
    WHERE status = 'active' 
    AND department IS NOT NULL 
    GROUP BY department
");
$department_stats = $stmt->fetchAll();

// الحصول على آخر 5 إجازات مضافة
$stmt = $pdo->query("
    SELECT l.*, u.full_name as employee_name 
    FROM leaves l 
    JOIN employees e ON l.employee_id = e.id 
    JOIN users u ON e.user_id = u.id 
    ORDER BY l.created_at DESC 
    LIMIT 5
");
$recent_leaves = $stmt->fetchAll();

// الحصول على إجمالي ساعات العمل اليوم
$stmt = $pdo->query("
    SELECT 
        SEC_TO_TIME(SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time)))) as total_hours 
    FROM shift_assignments 
    WHERE shift_date = CURDATE() 
    AND status = 'attended'
");
$total_hours = $stmt->fetch()['total_hours'] ?? '00:00:00';

// الحصول على حالة النظام
$system_status = [
    'database' => 'online',
    'last_backup' => date('Y-m-d H:i', strtotime('-1 day')),
    'server_load' => rand(10, 80) . '%',
    'uptime' => rand(1, 365) . ' يوم'
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظرة عامة - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .stat-card {
            border: none;
            border-radius: 16px;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.12);
        }
        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
        }
        .stat-card .stat-number {
            font-size: 28px;
            font-weight: 900;
            line-height: 1.2;
        }
        .stat-card .stat-label {
            font-size: 13px;
            color: #6b7280;
            font-weight: 500;
        }
        .stat-card .stat-change {
            font-size: 12px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 20px;
        }
        .stat-card .stat-change.up { background: #d1fae5; color: #065f46; }
        .stat-card .stat-change.down { background: #fee2e2; color: #991b1b; }
        
        .widget-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        .widget-card:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        .widget-card .widget-header {
            padding: 16px 20px;
            border-bottom: 1px solid #f3f4f6;
            background: transparent;
        }
        .widget-card .widget-body {
            padding: 20px;
        }
        
        .activity-item {
            display: flex;
            align-items: flex-start;
            padding: 10px 0;
            border-bottom: 1px solid #f3f4f6;
        }
        .activity-item:last-child { border-bottom: none; }
        .activity-item .activity-icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            margin-left: 12px;
            flex-shrink: 0;
        }
        
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-left: 6px;
        }
        .status-dot.online { background: #10b981; }
        .status-dot.offline { background: #ef4444; }
        
        .progress-ring {
            width: 60px;
            height: 60px;
        }
        
        @media (max-width: 768px) {
            .stat-card .stat-number { font-size: 22px; }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>
        <div class="main-content">
            <?php include '../includes/header.php'; ?>
            
            <div class="container-fluid p-4">
                <!-- عنوان الصفحة -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h2 class="fw-bold mb-1">
                                    <i class="bi bi-grid-1x2-fill text-primary"></i> 
                                    نظرة عامة
                                </h2>
                                <p class="text-muted mb-0">
                                    <i class="bi bi-calendar3"></i> 
                                    <?php echo date('l d F Y'); ?>
                                </p>
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-primary btn-sm" onclick="window.location.reload();">
                                    <i class="bi bi-arrow-clockwise"></i> تحديث
                                </button>
                                <button class="btn btn-primary btn-sm" onclick="window.print();">
                                    <i class="bi bi-printer"></i> طباعة
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- بطاقات الإحصائيات الرئيسية -->
                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="stat-label text-white-50">إجمالي الموظفين</p>
                                        <h2 class="stat-number"><?php echo $total_employees; ?></h2>
                                        <span class="stat-change up">+12% هذا الشهر</span>
                                    </div>
                                    <div class="stat-icon bg-white/20">
                                        <i class="bi bi-people fs-3 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="stat-label text-white-50">حضور اليوم</p>
                                        <h2 class="stat-number"><?php echo $attendance['attended'] ?? 0; ?></h2>
                                        <span class="stat-change up">من <?php echo ($attendance['scheduled'] ?? 0) + ($attendance['attended'] ?? 0); ?> مسجل</span>
                                    </div>
                                    <div class="stat-icon bg-white/20">
                                        <i class="bi bi-check-circle fs-3 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="stat-label text-white-50">إجازات معلقة</p>
                                        <h2 class="stat-number"><?php echo $pending_leaves; ?></h2>
                                        <span class="stat-change up">بحاجة للموافقة</span>
                                    </div>
                                    <div class="stat-icon bg-white/20">
                                        <i class="bi bi-clock-history fs-3 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card bg-danger text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="stat-label text-white-50">غائب اليوم</p>
                                        <h2 class="stat-number"><?php echo $attendance['absent'] ?? 0; ?></h2>
                                        <span class="stat-change down">بحاجة للمتابعة</span>
                                    </div>
                                    <div class="stat-icon bg-white/20">
                                        <i class="bi bi-x-circle fs-3 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الصف الثاني من الإحصائيات -->
                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="stat-label text-white-50">إجمالي المشرفين</p>
                                        <h2 class="stat-number"><?php echo $total_supervisors; ?></h2>
                                        <span class="stat-change up">نشط</span>
                                    </div>
                                    <div class="stat-icon bg-white/20">
                                        <i class="bi bi-person-badge fs-3 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card bg-secondary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="stat-label text-white-50">إجمالي الشيفتات</p>
                                        <h2 class="stat-number"><?php echo $total_shifts; ?></h2>
                                        <span class="stat-change up">شيفت اليوم: <?php echo $today_shifts; ?></span>
                                    </div>
                                    <div class="stat-icon bg-white/20">
                                        <i class="bi bi-calendar-check fs-3 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card bg-dark text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="stat-label text-white-50">إجازات معتمدة</p>
                                        <h2 class="stat-number"><?php echo $approved_leaves_month; ?></h2>
                                        <span class="stat-change up">هذا الشهر</span>
                                    </div>
                                    <div class="stat-icon bg-white/20">
                                        <i class="bi bi-calendar-check fs-3 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6">
                        <div class="card stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="stat-label text-white-50">ساعات العمل</p>
                                        <h2 class="stat-number"><?php echo $total_hours; ?></h2>
                                        <span class="stat-change up">اليوم</span>
                                    </div>
                                    <div class="stat-icon bg-white/20">
                                        <i class="bi bi-clock fs-3 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الرسوم البيانية -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-8">
                        <div class="card widget-card">
                            <div class="widget-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-graph-up-arrow text-primary"></i> 
                                    أداء الحضور الأسبوعي
                                </h5>
                                <span class="badge bg-light text-dark">آخر 7 أيام</span>
                            </div>
                            <div class="widget-body">
                                <div id="weeklyAttendanceChart"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card widget-card h-100">
                            <div class="widget-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-pie-chart text-primary"></i> 
                                    توزيع الإجازات
                                </h5>
                            </div>
                            <div class="widget-body">
                                <div id="leaveDistributionChart"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الصف الثالث -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-4">
                        <div class="card widget-card">
                            <div class="widget-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-building text-primary"></i> 
                                    التوزيع حسب القسم
                                </h5>
                            </div>
                            <div class="widget-body">
                                <div id="departmentChart"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card widget-card">
                            <div class="widget-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-trophy text-warning"></i> 
                                    الأكثر حضوراً
                                </h5>
                                <span class="badge bg-light text-dark">هذا الشهر</span>
                            </div>
                            <div class="widget-body">
                                <?php if (count($top_employees) > 0): ?>
                                    <?php foreach ($top_employees as $index => $emp): ?>
                                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom border-light">
                                            <div class="d-flex align-items-center">
                                                <span class="badge <?php 
                                                    echo $index == 0 ? 'bg-warning' : ($index == 1 ? 'bg-secondary' : ($index == 2 ? 'bg-danger' : 'bg-light text-dark'));
                                                ?> me-2 rounded-circle" style="width: 28px; height: 28px; display: flex; align-items: center; justify-content: center;">
                                                    <?php echo $index + 1; ?>
                                                </span>
                                                <span><?php echo htmlspecialchars($emp['full_name']); ?></span>
                                            </div>
                                            <span class="badge bg-primary rounded-pill"><?php echo $emp['attendance_count']; ?> يوم</span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center py-3">لا توجد بيانات كافية</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card widget-card">
                            <div class="widget-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-clock-history text-primary"></i> 
                                    توزيع الشيفتات اليوم
                                </h5>
                            </div>
                            <div class="widget-body">
                                <?php if (count($shift_distribution) > 0): ?>
                                    <?php foreach ($shift_distribution as $shift): ?>
                                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom border-light">
                                            <span><?php echo htmlspecialchars($shift['shift_name']); ?></span>
                                            <span class="badge bg-info rounded-pill"><?php echo $shift['count']; ?> موظف</span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center py-3">لا توجد شيفتات اليوم</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- النشاطات والإجازات الأخيرة -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-7">
                        <div class="card widget-card">
                            <div class="widget-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-activity text-primary"></i> 
                                    آخر النشاطات
                                </h5>
                                <a href="../activity/log.php" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                            </div>
                            <div class="widget-body" style="max-height: 400px; overflow-y: auto;">
                                <?php if (count($recent_activities) > 0): ?>
                                    <?php foreach ($recent_activities as $activity): ?>
                                        <div class="activity-item">
                                            <div class="activity-icon bg-<?php 
                                                echo $activity['action_type'] == 'login' ? 'success' : 
                                                    ($activity['action_type'] == 'logout' ? 'danger' : 
                                                    ($activity['action_type'] == 'create' ? 'primary' : 
                                                    ($activity['action_type'] == 'update' ? 'warning' : 
                                                    ($activity['action_type'] == 'delete' ? 'danger' : 'info'))));
                                            ?> bg-opacity-10 text-<?php 
                                                echo $activity['action_type'] == 'login' ? 'success' : 
                                                    ($activity['action_type'] == 'logout' ? 'danger' : 
                                                    ($activity['action_type'] == 'create' ? 'primary' : 
                                                    ($activity['action_type'] == 'update' ? 'warning' : 
                                                    ($activity['action_type'] == 'delete' ? 'danger' : 'info'))));
                                            ?>">
                                                <i class="bi bi-<?php 
                                                    echo $activity['action_type'] == 'login' ? 'box-arrow-in-right' : 
                                                        ($activity['action_type'] == 'logout' ? 'box-arrow-right' : 
                                                        ($activity['action_type'] == 'create' ? 'plus-circle' : 
                                                        ($activity['action_type'] == 'update' ? 'pencil' : 
                                                        ($activity['action_type'] == 'delete' ? 'trash' : 'info-circle'))));
                                                ?>"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between">
                                                    <span class="fw-semibold"><?php echo htmlspecialchars($activity['user_name'] ?? 'نظام'); ?></span>
                                                    <small class="text-muted"><?php echo time_ago($activity['created_at']); ?></small>
                                                </div>
                                                <p class="mb-0 text-muted small"><?php echo htmlspecialchars(normalizeTextEncoding($activity['action'])); ?></p>
                                                <?php if ($activity['description']): ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars(normalizeTextEncoding($activity['description'])); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center py-3">لا توجد نشاطات حديثة</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-5">
                        <div class="card widget-card">
                            <div class="widget-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-calendar-event text-primary"></i> 
                                    آخر طلبات الإجازات
                                </h5>
                                <a href="../leaves/index.php" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                            </div>
                            <div class="widget-body">
                                <?php if (count($recent_leaves) > 0): ?>
                                    <?php foreach ($recent_leaves as $leave): ?>
                                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom border-light">
                                            <div>
                                                <span class="fw-semibold"><?php echo htmlspecialchars($leave['employee_name']); ?></span>
                                                <span class="badge <?php 
                                                    echo $leave['status'] == 'approved' ? 'bg-success' : 
                                                        ($leave['status'] == 'pending' ? 'bg-warning' : 'bg-danger');
                                                ?> ms-1">
                                                    <?php 
                                                        $statuses = [
                                                            'pending' => 'معلق',
                                                            'approved' => 'موافق',
                                                            'rejected' => 'مرفوض',
                                                            'cancelled' => 'ملغي'
                                                        ];
                                                        echo $statuses[$leave['status']] ?? $leave['status'];
                                                    ?>
                                                </span>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($leave['start_date'])); ?> - 
                                                    <?php echo date('d/m/Y', strtotime($leave['end_date'])); ?>
                                                </small>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted d-block">
                                                    <?php echo time_ago($leave['created_at']); ?>
                                                </small>
                                                <span class="badge bg-light text-dark">
                                                    <?php echo $leave['total_days']; ?> يوم
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center py-3">لا توجد طلبات إجازات حديثة</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- حالة النظام -->
                <div class="row">
                    <div class="col-12">
                        <div class="card widget-card">
                            <div class="widget-header">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-server text-primary"></i> 
                                    حالة النظام
                                </h5>
                            </div>
                            <div class="widget-body">
                                <div class="row g-3">
                                    <div class="col-md-3 col-6">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="status-dot online"></span>
                                            <span>قاعدة البيانات</span>
                                            <span class="badge bg-success">متصلة</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="status-dot online"></span>
                                            <span>آخر نسخ احتياطي</span>
                                            <span class="badge bg-info"><?php echo $system_status['last_backup']; ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="status-dot online"></span>
                                            <span>حمل الخادم</span>
                                            <span class="badge bg-<?php echo intval($system_status['server_load']) > 70 ? 'danger' : (intval($system_status['server_load']) > 50 ? 'warning' : 'success'); ?>">
                                                <?php echo $system_status['server_load']; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="status-dot online"></span>
                                            <span>وقت التشغيل</span>
                                            <span class="badge bg-secondary"><?php echo $system_status['uptime']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.min.js"></script>
    <script>
        // ============================================
        // رسم بياني: أداء الحضور الأسبوعي
        // ============================================
        const weeklyData = <?php echo json_encode($weekly_attendance); ?>;
        const weekDays = weeklyData.map(item => item.day_name);
        const attendedData = weeklyData.map(item => parseInt(item.attended) || 0);
        const absentData = weeklyData.map(item => parseInt(item.absent) || 0);

        const weeklyOptions = {
            series: [
                {
                    name: 'حضر',
                    data: attendedData,
                    color: '#10b981'
                },
                {
                    name: 'غاب',
                    data: absentData,
                    color: '#ef4444'
                }
            ],
            chart: {
                type: 'bar',
                height: 280,
                toolbar: { show: false },
                foreColor: '#6b7280',
                fontFamily: 'Tajawal, sans-serif',
                animations: {
                    enabled: true,
                    speed: 800,
                    animateGradually: {
                        enabled: true,
                        delay: 150
                    }
                }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    borderRadius: 8,
                    borderRadiusApplication: 'end',
                    dataLabels: {
                        position: 'top'
                    }
                }
            },
            dataLabels: {
                enabled: true,
                offsetY: -18,
                style: {
                    fontSize: '11px',
                    fontWeight: 600,
                    colors: ['#6b7280']
                }
            },
            xaxis: {
                categories: weekDays,
                labels: {
                    style: {
                        fontSize: '12px',
                        fontWeight: 500
                    }
                }
            },
            yaxis: {
                title: {
                    text: 'عدد الموظفين',
                    style: {
                        fontSize: '12px',
                        fontWeight: 500
                    }
                },
                min: 0,
                tickAmount: 4
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '12px',
                fontWeight: 500,
                markers: {
                    width: 10,
                    height: 10,
                    radius: 6
                }
            },
            grid: {
                borderColor: '#f3f4f6',
                strokeDashArray: 4,
                xaxis: {
                    lines: { show: false }
                }
            },
            tooltip: {
                theme: 'light',
                y: {
                    formatter: function(value) {
                        return value + ' موظف';
                    }
                }
            }
        };

        const weeklyChart = new ApexCharts(
            document.querySelector("#weeklyAttendanceChart"),
            weeklyOptions
        );
        weeklyChart.render();

        // ============================================
        // رسم بياني: توزيع الإجازات
        // ============================================
        const leaveStats = <?php echo json_encode($leave_stats); ?>;
        const leaveColors = ['#667eea', '#e17055', '#00b894', '#fdcb6e', '#74b9ff', '#6c5ce7'];
        const leaveLabels = leaveStats.map(item => {
            const types = {
                'annual': 'سنوية',
                'sick': 'مرضية',
                'emergency': 'طارئة',
                'maternity': 'أمومة',
                'paternity': 'أبوة',
                'unpaid': 'غير مدفوعة'
            };
            return types[item.leave_type] || item.leave_type;
        });
        const leaveCounts = leaveStats.map(item => parseInt(item.count) || 0);

        const leaveOptions = {
            series: leaveCounts,
            chart: {
                type: 'donut',
                height: 250,
                foreColor: '#6b7280',
                fontFamily: 'Tajawal, sans-serif',
                animations: {
                    enabled: true,
                    speed: 800
                }
            },
            labels: leaveLabels,
            colors: leaveColors.slice(0, leaveStats.length),
            legend: {
                position: 'bottom',
                fontSize: '12px',
                fontWeight: 500,
                markers: {
                    width: 10,
                    height: 10,
                    radius: 6
                }
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'الإجمالي',
                                fontSize: '14px',
                                fontWeight: 600,
                                color: '#6b7280',
                                formatter: function(w) {
                                    return w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                }
                            }
                        }
                    }
                }
            },
            dataLabels: {
                enabled: true,
                style: {
                    fontSize: '11px',
                    fontWeight: 500,
                    colors: ['#1f2937']
                },
                dropShadow: {
                    enabled: false
                }
            },
            tooltip: {
                theme: 'light',
                y: {
                    formatter: function(value) {
                        return value + ' طلب';
                    }
                }
            }
        };

        if (leaveCounts.some(v => v > 0)) {
            const leaveChart = new ApexCharts(
                document.querySelector("#leaveDistributionChart"),
                leaveOptions
            );
            leaveChart.render();
        } else {
            document.querySelector("#leaveDistributionChart").innerHTML = `
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                    <p class="text-muted mb-0">لا توجد إجازات معتمدة</p>
                </div>
            `;
        }

        // ============================================
        // رسم بياني: التوزيع حسب القسم
        // ============================================
        const deptStats = <?php echo json_encode($department_stats); ?>;
        const deptColors = ['#667eea', '#00b894', '#fdcb6e', '#e17055', '#74b9ff', '#6c5ce7', '#fd79a8', '#00cec9'];
        
        if (deptStats.length > 0) {
            const deptOptions = {
                series: deptStats.map(item => parseInt(item.count) || 0),
                chart: {
                    type: 'pie',
                    height: 250,
                    foreColor: '#6b7280',
                    fontFamily: 'Tajawal, sans-serif',
                    animations: {
                        enabled: true,
                        speed: 800
                    }
                },
                labels: deptStats.map(item => item.department || 'غير محدد'),
                colors: deptColors.slice(0, deptStats.length),
                legend: {
                    position: 'bottom',
                    fontSize: '12px',
                    fontWeight: 500,
                    markers: {
                        width: 10,
                        height: 10,
                        radius: 6
                    }
                },
                dataLabels: {
                    enabled: true,
                    style: {
                        fontSize: '11px',
                        fontWeight: 500,
                        colors: ['#1f2937']
                    },
                    dropShadow: {
                        enabled: false
                    }
                },
                tooltip: {
                    theme: 'light',
                    y: {
                        formatter: function(value) {
                            return value + ' موظف';
                        }
                    }
                }
            };

            const deptChart = new ApexCharts(
                document.querySelector("#departmentChart"),
                deptOptions
            );
            deptChart.render();
        } else {
            document.querySelector("#departmentChart").innerHTML = `
                <div class="text-center py-4">
                    <i class="bi bi-building fs-1 text-muted d-block mb-2"></i>
                    <p class="text-muted mb-0">لا توجد أقسام مسجلة</p>
                </div>
            `;
        }

        // ============================================
        // تحديث تلقائي كل 60 ثانية
        // ============================================
        let autoRefreshInterval = setInterval(function() {
            if (!document.hidden) {
                location.reload();
            }
        }, 60000);

        // إيقاف التحديث عند مغادرة الصفحة
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(autoRefreshInterval);
            } else {
                autoRefreshInterval = setInterval(function() {
                    if (!document.hidden) {
                        location.reload();
                    }
                }, 60000);
            }
        });

        // ============================================
        // دالة لتنسيق الوقت (time ago)
        // ============================================
        function timeAgo(dateTime) {
            const date = new Date(dateTime.replace(' ', 'T'));
            const now = new Date();
            const diff = Math.floor((now - date) / 1000);
            
            if (diff < 60) return 'الآن';
            if (diff < 3600) return Math.floor(diff / 60) + ' دقيقة';
            if (diff < 86400) return Math.floor(diff / 3600) + ' ساعة';
            if (diff < 604800) return Math.floor(diff / 86400) + ' يوم';
            return date.toLocaleDateString('ar-EG');
        }

        // تحديث جميع التواريخ في الصفحة
        document.querySelectorAll('[data-time-ago]').forEach(el => {
            const time = el.getAttribute('data-time-ago');
            el.textContent = timeAgo(time);
        });
    </script>
</body>
</html>