<?php
// includes/functions.php
require_once dirname(__DIR__) . '/config/database.php';

function resetShiftRegistrationsIfNeeded() {
    global $pdo;

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $today = date('Y-m-d');
    $lastReset = $_SESSION['shift_registration_reset_date'] ?? null;

    if ($lastReset === $today) {
        return;
    }

    try {
        $resetStmt = $pdo->prepare("DELETE FROM shift_assignments WHERE shift_date < ?");
        $resetStmt->execute([$today]);
        $_SESSION['shift_registration_reset_date'] = $today;
    } catch (Exception $e) {
        // لا نوقف التطبيق إذا فشل التصفير اليومي
    }
}

resetShiftRegistrationsIfNeeded();

// دالة للتحقق من صلاحيات المستخدم
function checkPermission($required_role) {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
        header('Location: auth/login.php');
        exit();
    }
    
    $user_role = $_SESSION['user_role'];
    $roles = ['admin' => 3, 'supervisor' => 2, 'employee' => 1];
    
    if ($roles[$user_role] < $roles[$required_role]) {
        header('Location: dashboard/index.php?error=unauthorized');
        exit();
    }
}

function ensureShiftOpenColumn() {
    global $pdo;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM shifts LIKE 'is_open'");
        if ($stmt && $stmt->rowCount() === 0) {
            $pdo->exec("ALTER TABLE shifts ADD COLUMN is_open TINYINT(1) NOT NULL DEFAULT 1");
        }
    } catch (Exception $e) {
        // لا تقاطع عمل التطبيق إذا فشلت هذه العملية
    }
}

function normalizeTextEncoding($value) {
    if ($value === null) {
        return '';
    }

    $value = (string) $value;
    if ($value === '') {
        return '';
    }

    $value = str_replace(["\r\n", "\r"], "\n", $value);

    if (preg_match('/[\p{Arabic}]/u', $value)) {
        return $value;
    }

    if (function_exists('mb_check_encoding') && mb_check_encoding($value, 'UTF-8') && preg_match('//u', $value) === 1) {
        return $value;
    }

    $candidates = [];
    foreach (['CP1256', 'Windows-1256', 'ISO-8859-6', 'ISO-8859-1', 'CP1252', 'Latin1', 'UTF-8'] as $fromEncoding) {
        if (function_exists('iconv')) {
            $converted = @iconv($fromEncoding, 'UTF-8//IGNORE', $value);
            if ($converted !== false && $converted !== '' && $converted !== $value) {
                $candidates[] = $converted;
            }
        }

        if (function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($value, 'UTF-8', $fromEncoding);
            if ($converted !== false && $converted !== '' && $converted !== $value) {
                $candidates[] = $converted;
            }
        }
    }

    foreach ($candidates as $candidate) {
        if (preg_match('/[\p{Arabic}]/u', $candidate)) {
            return $candidate;
        }

        if (preg_match('/[?]/', $candidate) === 0 && preg_match('/[?]/', $value) === 1) {
            return $candidate;
        }
    }

    return $value;
}

function formatAppDateTime($value, $format = 'Y-m-d h:i:s A') {
    if ($value === null || $value === '') {
        return '';
    }

    $value = (string) $value;

    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value)) {
        $dateTime = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, new DateTimeZone(TIMEZONE));
    } else {
        $dateTime = new DateTimeImmutable($value);
    }

    if ($dateTime === false) {
        return $value;
    }

    return $dateTime->setTimezone(new DateTimeZone(TIMEZONE))->format($format);
}

// دالة لتسجيل النشاط
function logActivity($action, $description, $action_type = 'view', $module = null) {
    global $pdo;

    $user_id = $_SESSION['user_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    $action = normalizeTextEncoding($action);
    $description = normalizeTextEncoding($description);

    try {
        $sql = "CALL log_activity(?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $action, $description, $ip, $user_agent, $action_type, $module]);
    } catch (PDOException $e) {
        $message = $e->getMessage();
        if (stripos($message, 'procedure') !== false || stripos($message, 'does not exist') !== false) {
            $fallbackSql = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, action_type, module, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            $fallbackStmt = $pdo->prepare($fallbackSql);
            $fallbackStmt->execute([$user_id, $action, $description, $ip, $user_agent, $action_type, $module]);
            return;
        }

        throw $e;
    }
}

// دالة لإرسال إشعار لمستخدم محدد (يُخزن في activity_logs مع module=notification)
function pushNotification($to_user_id, $title, $message) {
    global $pdo;
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $title = normalizeTextEncoding($title);
    $message = normalizeTextEncoding($message);

    $sql = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, action_type, module) VALUES (?, ?, ?, ?, ?, 'update', 'notification')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$to_user_id, $title, $message, $ip, $ua]);
}

// دالة لعرض الرسائل
function showAlert($type, $message) {
    if (!$type || !$message) {
        return '';
    }

    $classes = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];

    $alertClass = $classes[$type] ?? 'alert-info';
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

    return "<div class='alert {$alertClass} alert-dismissible fade show' role='alert'>
                {$safeMessage}
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
            </div>";
}

function getAlertFromRequest() {
    // support multiple flash styles for backward compatibility
    if (!empty($_SESSION['flash_alert'])) {
        $alert = $_SESSION['flash_alert'];
        unset($_SESSION['flash_alert']);
        return $alert;
    }
    if (!empty($_SESSION['flash_success'])) {
        $msg = $_SESSION['flash_success'];
        unset($_SESSION['flash_success']);
        return ['type' => 'success', 'message' => $msg];
    }
    if (!empty($_SESSION['flash_error'])) {
        $msg = $_SESSION['flash_error'];
        unset($_SESSION['flash_error']);
        return ['type' => 'error', 'message' => $msg];
    }
    if (!empty($_SESSION['flash_warning'])) {
        $msg = $_SESSION['flash_warning'];
        unset($_SESSION['flash_warning']);
        return ['type' => 'warning', 'message' => $msg];
    }

    if (isset($_GET['success'])) {
        return ['type' => 'success', 'message' => urldecode($_GET['success'])];
    }
    if (isset($_GET['error'])) {
        return ['type' => 'error', 'message' => urldecode($_GET['error'])];
    }
    if (isset($_GET['warning'])) {
        return ['type' => 'warning', 'message' => urldecode($_GET['warning'])];
    }
    if (isset($_GET['info'])) {
        return ['type' => 'info', 'message' => urldecode($_GET['info'])];
    }

    return null;
}

// دالة للحصول على إحصائيات اليوم
function getDailyStats($date = null) {
    global $pdo;

    if (!$date) {
        $date = date('Y-m-d');
    }

    $stats = [
        'total_employees' => 0,
        'total_supervisors' => 0,
        'total_shifts_today' => 0,
        'present' => 0,
        'absent' => 0,
        'pending_leaves' => 0,
    ];

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE status = 'active'");
    $stmt->execute();
    $stats['total_employees'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM supervisors WHERE status = 'active'");
    $stmt->execute();
    $stats['total_supervisors'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM shift_assignments WHERE shift_date = ?");
    $stmt->execute([$date]);
    $stats['total_shifts_today'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT employee_id) FROM shift_assignments WHERE shift_date = ?");
    $stmt->execute([$date]);
    $stats['present'] = (int)$stmt->fetchColumn();

    $stats['absent'] = max(0, $stats['total_employees'] - $stats['present']);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM leaves WHERE status = 'pending'");
    $stmt->execute();
    $stats['pending_leaves'] = (int)$stmt->fetchColumn();

    return $stats;
}

// دالة لتنسيق التاريخ
function formatDate($date, $format = null) {
    if (!$format) {
        $format = 'Y-m-d h:i A';
    }
    return formatAppDateTime($date, $format);
}

// دالة للحصول على اسم المستخدم
function getUserName($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    return $user ? $user['full_name'] : 'غير معروف';
}
