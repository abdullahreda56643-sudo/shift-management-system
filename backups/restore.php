<?php
// backups/restore.php
require_once '../includes/functions.php';
checkPermission('admin');

$error = null;
$success = null;

// Detect AJAX requests
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'يرجى رفع ملف نسخة احتياطية صالح.';
    } else {
        $uploadedFile = $_FILES['backup_file'];
        $tmpPath = $uploadedFile['tmp_name'];
        $originalName = basename($uploadedFile['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if ($extension !== 'json') {
            $error = 'نوع الملف غير مدعوم. الرجاء رفع ملف JSON فقط.';
        } else {
            $jsonContent = file_get_contents($tmpPath);
            $backupData = json_decode($jsonContent, true);

            if ($backupData === null || !is_array($backupData)) {
                $error = 'ملف JSON غير صالح.';
            } else {
                try {
                    $tables = ['activity_logs', 'shift_assignments', 'leaves', 'supervisors', 'employees', 'shifts', 'users', 'settings'];
                    $foreignKeysDisabled = false;

                    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                    $foreignKeysDisabled = true;

                    foreach ($tables as $table) {
                        if (!isset($backupData[$table]) || !is_array($backupData[$table])) {
                            continue;
                        }

                        $pdo->exec("TRUNCATE TABLE `$table`");
                    }

                    // Leave FOREIGN_KEY_CHECKS = 0 until after inserting rows to avoid FK failures
                    $pdo->beginTransaction();

                    foreach ($tables as $table) {
                        if (!isset($backupData[$table]) || !is_array($backupData[$table])) {
                            continue;
                        }

                        $rows = $backupData[$table];
                        if (empty($rows)) {
                            continue;
                        }

                        $stmtColumns = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
                        $validColumns = array_map('strval', $stmtColumns);

                        foreach ($rows as $row) {
                            $filteredRow = array_intersect_key($row, array_flip($validColumns));
                            if (empty($filteredRow)) {
                                continue;
                            }

                            $columns = array_keys($filteredRow);
                            $placeholders = implode(',', array_fill(0, count($columns), '?'));
                            $columnsList = '`' . implode('`,`', $columns) . '`';
                            $insertSql = "INSERT IGNORE INTO `$table` ($columnsList) VALUES ($placeholders)";
                            $stmt = $pdo->prepare($insertSql);

                            $rowValues = array_map(function($value) {
                                if (is_array($value)) {
                                    return json_encode($value, JSON_UNESCAPED_UNICODE);
                                }
                                return $value;
                            }, array_values($filteredRow));

                            $stmt->execute($rowValues);
                        }
                    }

                    $pdo->commit();

                    // إعادة تفعيل قيود المفاتيح الأجنبية بعد الإدخال
                    try { $pdo->exec('SET FOREIGN_KEY_CHECKS = 1'); $foreignKeysDisabled = false; } catch(Exception $e) {}

                    $success = 'تم استعادة النسخة الاحتياطية بنجاح من ملف JSON.';
                        logActivity('استعادة نسخة احتياطية', "تم استعادة نسخة احتياطية JSON من خلال رفع ملف: $originalName", 'backup', 'backups');
                        if ($isAjax) {
                            header('Content-Type: application/json; charset=utf-8');
                            echo json_encode(['success' => $success]);
                            exit();
                        }
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    if ($foreignKeysDisabled) {
                        try {
                            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
                        } catch (Exception $inner) {
                            // تجاهل، الهدف هو إعادة حالة الفحص بدلاً من فشل الاسترجاع بالكامل
                        }
                    }
                    $error = 'حدث خطأ أثناء استعادة النسخة الاحتياطية: ' . $e->getMessage();
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['error' => $error]);
                        exit();
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استعادة النسخة الاحتياطية - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>
        <div class="main-content">
            <?php include '../includes/header.php'; ?>
            <div class="container-fluid p-4">
                <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card border-warning shadow-sm">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0">
                                <i class="bi bi-upload"></i>
                                استعادة النسخة الاحتياطية من ملف
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($success)): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>

                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                <strong>تنبيه مهم:</strong>
                                <ul class="mt-2 mb-0">
                                    <li>استعادة النسخة الاحتياطية ستستبدل قاعدة البيانات الحالية بالكامل.</li>
                                    <li>جميع البيانات الحالية سيتم فقدانها ولا يمكن استعادتها.</li>
                                    <li>تأكد من أن لديك نسخة احتياطية صحيحة قبل المتابعة.</li>
                                </ul>
                            </div>

                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label">اختر ملف JSON</label>
                                    <input type="file" name="backup_file" class="form-control form-control-lg" accept=".json" required>
                                </div>
                                <button type="submit" class="btn btn-danger btn-lg w-100">استعادة البيانات</button>
                            </form>

                            <a href="index.php" class="btn btn-secondary btn-lg w-100 mt-3">العودة إلى النسخ الاحتياطية</a>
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
</body>
</html>