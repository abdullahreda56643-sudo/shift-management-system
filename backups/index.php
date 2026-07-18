<?php
// backups/index.php
require_once '../includes/functions.php';
checkPermission('admin');

// إنشاء نسخة احتياطية JSON
if (isset($_GET['create_backup'])) {
    $backup_dir = '../backups/';
    if (!file_exists($backup_dir)) {
        mkdir($backup_dir, 0777, true);
    }

    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.json';
    $filepath = $backup_dir . $filename;
    $tables = ['users','employees','supervisors','shifts','shift_assignments','leaves','activity_logs','settings'];
    $backupData = [];

    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT * FROM `$table`");
        $backupData[$table] = $stmt->fetchAll();
    }

    $backupData['meta'] = [
        'created_at' => date('Y-m-d H:i:s'),
        'database' => DB_NAME,
        'created_by' => $_SESSION['user_id'] ?? null,
        'tables' => count($tables),
    ];

    $jsonContent = json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($jsonContent === false || file_put_contents($filepath, $jsonContent) === false) {
        $error = 'حدث خطأ أثناء إنشاء النسخة الاحتياطية';
    } else {
        $stmt = $pdo->prepare("INSERT INTO backups (file_name, file_path, file_size, backup_type, backup_date, created_by, status) VALUES (?, ?, ?, ?, NOW(), ?, 'completed')");
        $file_size = filesize($filepath);
        $stmt->execute([$filename, $filepath, $file_size . ' bytes', 'database', $_SESSION['user_id']]);

        logActivity('إنشاء نسخة احتياطية', "تم إنشاء نسخة احتياطية JSON: $filename", 'backup');
        header('Location: download.php?file=' . urlencode($filename));
        exit();
    }
}

// الحصول على قائمة النسخ الاحتياطية
$stmt = $pdo->query("
    SELECT b.*, u.full_name as created_by_name 
    FROM backups b 
    LEFT JOIN users u ON b.created_by = u.id 
    ORDER BY b.created_at DESC
");
$backups = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>النسخ الاحتياطي - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .backup-card { background: #fff; border: 1px solid rgba(0,0,0,0.05); }
        .backup-hero { background: #0b1320; }
        .restore-panel { background: #fff; }
        .restore-panel .form-control { border-radius: 18px; }
        .btn-create-backup { background: #ffc107; color: #111; border: none; }
        .btn-create-backup:hover { background: #e0a800; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-content full-width">
            <?php include '../includes/header.php'; ?>
            <div class="container-fluid p-4">
                <div class="row justify-content-center">
                    <div class="col-xl-8 col-lg-10">
                        <div class="backup-card rounded-4 p-4 shadow-sm">
                            <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 mb-4">
                                <div>
                                    <h2 class="fw-bold mb-2">النسخ الاحتياطي والاستعادة</h2>
                                    <p class="text-muted mb-0">حفظ واستعادة البيانات بأمان عبر ملف نسخة احتياطية.</p>
                                </div>
                                <a href="?create_backup=1" class="btn btn-create-backup btn-lg px-4">تحميل نسخة احتياطية</a>
                            </div>

                            <?php if (isset($success)): ?>
                                <div class="alert alert-success rounded-4"><?php echo $success; ?></div>
                            <?php endif; ?>
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger rounded-4"><?php echo $error; ?></div>
                            <?php endif; ?>

                            <div class="restore-panel rounded-4 p-4 border">
                                <div class="mb-4">
                                    <h4 class="fw-bold">استعادة من ملف نسخة احتياطية</h4>
                                    <p class="text-muted mb-0">اختر ملف النسخة الاحتياطية بصيغة JSON ثم اضغط استعادة.</p>
                                </div>
                                <form id="restoreForm" method="POST" action="restore.php" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <input id="backupFileInput" type="file" name="backup_file" class="form-control form-control-lg" accept=".json" required>
                                    </div>
                                    <button id="restoreBtn" type="submit" class="btn btn-warning btn-lg w-100">استعادة البيانات</button>
                                </form>
                                <div id="restoreResult" class="mt-3"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            const form = document.getElementById('restoreForm');
            const resultDiv = document.getElementById('restoreResult');
            const btn = document.getElementById('restoreBtn');

            form.addEventListener('submit', function(e){
                e.preventDefault();
                resultDiv.innerHTML = '';
                const fileInput = document.getElementById('backupFileInput');
                if (!fileInput.files.length) {
                    resultDiv.innerHTML = '<div class="alert alert-danger">اختر ملفًا للاستعادة.</div>';
                    return;
                }
                const fd = new FormData();
                fd.append('backup_file', fileInput.files[0]);

                btn.disabled = true;
                btn.innerText = 'جاري الاستعادة...';

                fetch('restore.php', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r=>r.json())
                    .then(data=>{
                        if (data.success) {
                            resultDiv.innerHTML = '<div class="alert alert-success">'+data.success+'</div>';
                        } else if (data.error) {
                            resultDiv.innerHTML = '<div class="alert alert-danger">'+data.error+'</div>';
                        } else {
                            resultDiv.innerHTML = '<div class="alert alert-warning">استجابة غير متوقعة من الخادم.</div>';
                        }
                    })
                    .catch(err=>{
                        resultDiv.innerHTML = '<div class="alert alert-danger">حدث خطأ أثناء الإرسال.</div>';
                        console.error(err);
                    })
                    .finally(()=>{ btn.disabled = false; btn.innerText = 'استعادة البيانات'; });
            });
        });
    </script>
</body>
</html>