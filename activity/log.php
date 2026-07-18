<?php
// activity/log.php
require_once '../includes/functions.php';
header('Content-Type: text/html; charset=utf-8');
checkPermission('supervisor');

// تصفية السجل
$filter_user = isset($_GET['user']) ? $_GET['user'] : '';
$filter_module = isset($_GET['module']) ? $_GET['module'] : '';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';

$where_conditions = [];
$params = [];

if ($filter_user) {
    $where_conditions[] = "l.user_id = ?";
    $params[] = $filter_user;
}
if ($filter_module) {
    $where_conditions[] = "l.module = ?";
    $params[] = $filter_module;
}
if ($filter_date) {
    $where_conditions[] = "DATE(l.created_at) = ?";
    $params[] = $filter_date;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$sql = "
    SELECT l.*, u.full_name as user_name 
    FROM activity_logs l 
    LEFT JOIN users u ON l.user_id = u.id 
    $where_clause 
    ORDER BY l.created_at DESC 
    LIMIT 100
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$activities = $stmt->fetchAll();

// الحصول على قائمة المستخدمين للتصفية
$users_stmt = $pdo->query("SELECT id, full_name FROM users ORDER BY full_name");
$users = $users_stmt->fetchAll();

// الحصول على الوحدات المختلفة
$modules_stmt = $pdo->query("SELECT DISTINCT module FROM activity_logs WHERE module IS NOT NULL");
$modules = $modules_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل النشاط - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="wrapper">
        <div class="main-content full-width">
            <?php include '../includes/header.php'; ?>
            <div class="container-fluid p-4">
                <h2 class="fw-bold mb-4">سجل النشاطات</h2>

                <!-- فلتر -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">المستخدم</label>
                                <select name="user" class="form-control">
                                    <option value="">الكل</option>
                                    <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo $filter_user == $user['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars(normalizeTextEncoding($user['full_name'])); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">الوحدة</label>
                                <select name="module" class="form-control">
                                    <option value="">الكل</option>
                                    <?php foreach ($modules as $module): ?>
                                    <option value="<?php echo $module['module']; ?>" <?php echo $filter_module == $module['module'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($module['module']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">التاريخ</label>
                                <input type="date" name="date" class="form-control" value="<?php echo $filter_date; ?>">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-filter"></i> تطبيق الفلتر
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- جدول النشاطات -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="activityTable" class="table table-hover table-striped align-middle" style="width:100%;">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>المستخدم</th>
                                        <th>الإجراء</th>
                                        <th>الوصف</th>
                                        <th>الوحدة</th>
                                        <th>نوع الإجراء</th>
                                        <th>IP</th>
                                        <th>التاريخ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($activities as $index => $activity): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars(normalizeTextEncoding($activity['user_name'] ?? 'غير معروف')); ?></td>
                                    <td><strong><?php echo htmlspecialchars(normalizeTextEncoding($activity['action'])); ?></strong></td>
                                    <td><?php echo htmlspecialchars(normalizeTextEncoding($activity['description'])); ?></td>
                                    <td>
                                        <?php if ($activity['module']): ?>
                                        <span class="badge bg-info"><?php echo htmlspecialchars(normalizeTextEncoding($activity['module'])); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php 
                                            echo $activity['action_type'] == 'login' ? 'bg-success' : 
                                                ($activity['action_type'] == 'logout' ? 'bg-danger' : 
                                                ($activity['action_type'] == 'create' ? 'bg-primary' : 
                                                ($activity['action_type'] == 'update' ? 'bg-warning' : 
                                                ($activity['action_type'] == 'delete' ? 'bg-danger' : 
                                                ($activity['action_type'] == 'backup' ? 'bg-info' : 'bg-secondary'))))); 
                                        ?>">
                                            <?php 
                                                $types = [
                                                    'login' => 'تسجيل دخول',
                                                    'logout' => 'تسجيل خروج',
                                                    'create' => 'إنشاء',
                                                    'update' => 'تحديث',
                                                    'delete' => 'حذف',
                                                    'view' => 'عرض',
                                                    'export' => 'تصدير',
                                                    'backup' => 'نسخ احتياطي'
                                                ];
                                                echo $types[$activity['action_type']] ?? $activity['action_type'];
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($activity['ip_address']); ?></td>
                                    <td><?php echo formatAppDateTime($activity['created_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#activityTable').DataTable({
                responsive: true,
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.4/i18n/ar.json'
                },
                order: [[7, 'desc']],
                pageLength: 25
            });
        });
    </script>
</body>
</html>