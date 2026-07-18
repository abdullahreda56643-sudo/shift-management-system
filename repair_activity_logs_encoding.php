<?php
header('Content-Type: text/html; charset=utf-8');

if (file_exists(__DIR__ . '/config/database.php')) {
    require_once __DIR__ . '/config/database.php';
} else {
    die('Missing config/database.php');
}

$mode = strtolower($_GET['mode'] ?? 'preview');
$mode = ($mode === 'run') ? 'run' : 'preview';

function containsArabic($value) {
    return preg_match('/[\p{Arabic}]/u', (string) $value) === 1;
}

function looksLikeGarbage($value) {
    if ($value === null || $value === '') {
        return false;
    }

    $value = (string) $value;
    return preg_match('/[?]/', $value) === 1
        || preg_match('/[\x{FFFD}]/u', $value) === 1
        || preg_match('/[\x00-\x1F\x7F]/', $value) === 1;
}

function scoreCandidate($value) {
    if ($value === null || $value === '') {
        return -1000;
    }

    $value = (string) $value;
    $score = 0;

    if (preg_match('/[\p{Arabic}]/u', $value)) {
        $score += 220;
    }

    if (preg_match('/[?]/', $value)) {
        $score -= 200;
    }

    if (preg_match('/[\x{FFFD}]/u', $value)) {
        $score -= 200;
    }

    if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
        $score -= 50;
    }

    if (function_exists('mb_check_encoding') && mb_check_encoding($value, 'UTF-8') && preg_match('//u', $value) === 1) {
        $score += 20;
    } else {
        $score -= 40;
    }

    return $score;
}

function isBetterCandidate($current, $candidate) {
    if ($current === null || $current === '') {
        return $candidate !== null && $candidate !== '';
    }

    if ($candidate === null || $candidate === '') {
        return false;
    }

    $currentText = (string) $current;
    $candidateText = (string) $candidate;

    if ($currentText === $candidateText) {
        return false;
    }

    $currentHasArabic = preg_match('/[\p{Arabic}]/u', $currentText) === 1;
    $candidateHasArabic = preg_match('/[\p{Arabic}]/u', $candidateText) === 1;

    if ($candidateHasArabic && !$currentHasArabic) {
        return true;
    }

    if (preg_match('/[?]/', $candidateText) === 0 && preg_match('/[?]/', $currentText) === 1) {
        return true;
    }

    if (preg_match('/[\x{FFFD}]/u', $candidateText) === 0 && preg_match('/[\x{FFFD}]/u', $currentText) === 1) {
        return true;
    }

    return scoreCandidate($candidateText) > scoreCandidate($currentText);
}

function tryRepair($value) {
    if ($value === null || $value === '') {
        return $value;
    }

    $text = (string) $value;
    $bestValue = $text;
    $bestScore = scoreCandidate($text);
    $candidates = [$text];

    if (preg_match('/^[0-9a-fA-F]{8,}$/', trim($text))) {
        $raw = @hex2bin($text);
        if ($raw !== false && $raw !== '') {
            $candidates[] = $raw;
        }
    }

    $encodings = ['CP1256', 'ISO-8859-6', 'ISO-8859-1', 'Latin1'];

    if (function_exists('mb_convert_encoding')) {
        foreach ($encodings as $enc) {
            try {
                $candidate = @mb_convert_encoding($text, 'UTF-8', $enc);
            } catch (Throwable $e) {
                continue;
            }

            if ($candidate !== false && $candidate !== '' && $candidate !== $text) {
                $candidates[] = $candidate;
            }
        }
    }

    if (function_exists('iconv')) {
        foreach ($encodings as $enc) {
            $candidate = @iconv($enc, 'UTF-8//IGNORE', $text);
            if ($candidate !== false && $candidate !== '' && $candidate !== $text) {
                $candidates[] = $candidate;
            }
        }
    }

    foreach ($candidates as $candidate) {
        $score = scoreCandidate($candidate);
        if ($score > $bestScore) {
            $bestScore = $score;
            $bestValue = $candidate;
        }
    }

    return $bestValue;
}

function tryRepairFromHex($value) {
    return tryRepair($value);
}

function renderCell($value) {
    return '<td>' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</td>';
}

try {
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new Exception('Database connection not available');
    }

    $pdo->exec('SET NAMES utf8mb4');
    $pdo->exec('SET CHARACTER SET utf8mb4');

    echo '<h2>إصلاح ترميز سجلات النشاط</h2>';
    echo '<p>الوضع الحالي: <strong>' . htmlspecialchars($mode, ENT_QUOTES, 'UTF-8') . '</strong></p>';

    $stmt = $pdo->query('SELECT id, action, description, module FROM activity_logs ORDER BY id DESC LIMIT 300');
    $rows = $stmt->fetchAll();

    $updated = 0;
    $skipped = 0;
    $pdo->beginTransaction();

    echo '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse;">';
    echo '<tr><th>ID</th><th>الحقل</th><th>القيمة الحالية</th><th>القيمة بعد الإصلاح</th><th>الحالة</th></tr>';

    foreach ($rows as $row) {
        foreach (['action', 'description', 'module'] as $field) {
            $current = $row[$field];
            if ($current === null || $current === '') {
                continue;
            }

            $repaired = tryRepair($current);

            if (isBetterCandidate($current, $repaired)) {
                $status = 'سيتم التحديث';
                if ($mode === 'run') {
                    $sql = "UPDATE activity_logs SET {$field} = :value WHERE id = :id";
                    $upd = $pdo->prepare($sql);
                    $upd->execute([':value' => $repaired, ':id' => $row['id']]);
                    $status = 'تم التحديث';
                    $updated++;
                }

                echo '<tr>';
                echo '<td>' . htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . htmlspecialchars($field, ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . htmlspecialchars((string) $current, ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . htmlspecialchars((string) $repaired, ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</td>';
                echo '</tr>';
            } else {
                $skipped++;
            }
        }
    }
    echo '</table>';

    if ($mode === 'run') {
        $pdo->commit();
    } else {
        $pdo->rollBack();
    }

    echo '<p><strong>عدد السجلات التي تم تحديثها: ' . $updated . '</strong></p>';
    echo '<p><strong>عدد العناصر التي تم تخطيها: ' . $skipped . '</strong></p>';
    echo '<p>لاستخدام الإصلاح الحقيقي، افتح الرابط بهذا الشكل:</p>';
    echo '<p><code>repair_activity_logs_encoding.php?mode=run</code></p>';
    echo '<p>ولاستخدام معاينة فقط، افتح الرابط بدون المعامل:</p>';
    echo '<p><code>repair_activity_logs_encoding.php</code></p>';
} catch (Throwable $e) {
    echo '<h2 style="color:red;">فشل الاتصال بقاعدة البيانات</h2>';
    echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
}
