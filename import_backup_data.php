<?php
// import_backup_data.php
// This script imports supervisor and employee data from backup_2026-07-14.json into the current database.

ini_set('display_errors', 1);
error_reporting(E_ALL);
set_time_limit(0);

require_once __DIR__ . '/config/database.php';

$jsonFile = __DIR__ . '/backup_2026-07-14.json';
if (!file_exists($jsonFile)) {
    die('File not found: ' . $jsonFile);
}

$json = file_get_contents($jsonFile);
$data = json_decode($json, true);
if (!is_array($data)) {
    die('Invalid JSON content in backup file.');
}

function normalizePhone(string $phone, string $fallbackPrefix): string {
    $phone = trim($phone);
    if ($phone === '') {
        return $fallbackPrefix . '_' . uniqid();
    }
    return $phone;
}

function insertOrUpdateUser(PDO $pdo, array $user): int {
    $phone = normalizePhone($user['phone'] ?? '', 'user');
    $username = $phone;
    $email = isset($user['phone']) && trim($user['phone']) !== '' ? $phone . '@example.com' : $username . '@example.com';
    $password = $user['passwordHash'] ?? '';
    $full_name = $user['name'] ?? $user['full_name'] ?? 'Unknown';
    $role = $user['role'] ?? 'employee';
    $status = isset($user['active']) ? ($user['active'] ? 'active' : 'inactive') : ($user['status'] ?? 'active');

    $stmt = $pdo->prepare(
        'INSERT INTO users (username, email, password, password_text, full_name, phone, role, status, created_at, updated_at)
         VALUES (?, ?, ?, NULL, ?, ?, ?, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE
            password = VALUES(password),
            full_name = VALUES(full_name),
            role = VALUES(role),
            status = VALUES(status),
            updated_at = NOW(),
            email = VALUES(email)'
    );
    $stmt->execute([$username, $email, $password, $full_name, $phone, $role, $status]);

    $stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ? OR username = ? LIMIT 1');
    $stmt->execute([$phone, $username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? (int)$row['id'] : 0;
}

function getSupervisorByUserId(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare('SELECT * FROM supervisors WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function getEmployeeByUserId(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare('SELECT * FROM employees WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function upsertSupervisor(PDO $pdo, int $userId, array $admin): void {
    $status = isset($admin['active']) ? ($admin['active'] ? 'active' : 'inactive') : 'active';
    $supervisorCode = 'SUP' . $admin['id'];

    $existing = getSupervisorByUserId($pdo, $userId);
    if ($existing) {
        $stmt = $pdo->prepare(
            'UPDATE supervisors SET supervisor_code = ?, status = ?, updated_at = NOW() WHERE user_id = ?'
        );
        $stmt->execute([$supervisorCode, $status, $userId]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO supervisors (user_id, supervisor_code, department, position, hire_date, employees_count, status, created_at, updated_at)
             VALUES (?, ?, NULL, NULL, NULL, 0, ?, NOW(), NOW())'
        );
        $stmt->execute([$userId, $supervisorCode, $status]);
    }
}

function upsertEmployee(PDO $pdo, int $userId, array $employee): void {
    $status = isset($employee['active']) ? ($employee['active'] ? 'active' : 'inactive') : 'active';
    $employeeCode = $employee['empNo'] ?? '';
    $allowedLines = $employee['allowedLines'] ?? [];
    $line1 = in_array(1, $allowedLines, true) ? 1 : 0;
    $line2 = in_array(2, $allowedLines, true) ? 1 : 0;
    $maxShifts = isset($employee['maxShiftsPerDay']) ? (int)$employee['maxShiftsPerDay'] : 1;

    $existing = getEmployeeByUserId($pdo, $userId);
    if ($existing) {
        $stmt = $pdo->prepare(
            'UPDATE employees SET employee_code = ?, line1 = ?, line2 = ?, max_shifts_per_day = ?, status = ?, updated_at = NOW() WHERE user_id = ?'
        );
        $stmt->execute([$employeeCode, $line1, $line2, $maxShifts, $status, $userId]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO employees (user_id, employee_code, line1, line2, max_shifts_per_day, department, position, hire_date, salary, supervisor_id, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NULL, NULL, NULL, NULL, NULL, ?, NOW(), NOW())'
        );
        $stmt->execute([$userId, $employeeCode, $line1, $line2, $maxShifts, $status]);
    }
}

try {
    $pdo->beginTransaction();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    $messages = [];

    if (isset($data['owner']) && is_array($data['owner'])) {
        $owner = $data['owner'];
        $owner['role'] = 'admin';
        $owner['active'] = true;
        $userId = insertOrUpdateUser($pdo, $owner);
        $messages[] = "Owner admin imported as user_id={$userId}";
    }

    if (!empty($data['admins']) && is_array($data['admins'])) {
        foreach ($data['admins'] as $admin) {
            $admin['role'] = 'supervisor';
            $userId = insertOrUpdateUser($pdo, $admin);
            if ($userId > 0) {
                upsertSupervisor($pdo, $userId, $admin);
                $messages[] = "Supervisor imported: {$admin['name']} (user_id={$userId})";
            }
        }
    }

    if (!empty($data['employees']) && is_array($data['employees'])) {
        foreach ($data['employees'] as $employee) {
            $employee['role'] = 'employee';
            $userId = insertOrUpdateUser($pdo, $employee);
            if ($userId > 0) {
                upsertEmployee($pdo, $userId, $employee);
                $messages[] = "Employee imported: {$employee['name']} (user_id={$userId})";
            }
        }
    }

    $pdo->commit();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    echo '<h1>Import completed</h1>';
    echo '<ul>';
    foreach ($messages as $msg) {
        echo '<li>' . htmlspecialchars($msg) . '</li>';
    }
    echo '</ul>';
} catch (Exception $e) {
    $pdo->rollBack();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    echo '<h1>Error during import</h1>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
}
