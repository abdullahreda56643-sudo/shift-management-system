<?php
// dashboard/index.php
require_once '../includes/functions.php';

 $role = $_SESSION['user_role'] ?? 'employee';
 $userId = $_SESSION['user_id'];

 $today = date('Y-m-d');
 $arDate = date('d/m/Y');
 $todayDay = date('l');
 $now = date('H:i');
 $dayNamesAr = ['Sunday'=>'الأحد','Monday'=>'الإثنين','Tuesday'=>'الثلاثاء','Wednesday'=>'الأربعاء','Thursday'=>'الخميس','Friday'=>'الجمعة','Saturday'=>'السبت'];
 $dayShort = ['Sun'=>'ح','Mon'=>'ن','Tue'=>'ث','Wed'=>'ر','Thu'=>'خ','Fri'=>'ج','Sat'=>'س'];
 $dayKeys = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
 $dayShortKeys = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
 $typesAr = ['morning'=>'صباحي','evening'=>'مسائي','night'=>'ليلي','flexible'=>'مرن'];
 $typeIcons = ['morning'=>'bi-sun','evening'=>'bi-cloud-sun','night'=>'bi-moon-stars','flexible'=>'bi-arrows-move'];
 $leaveTypes = ['sick'=>'مرضية','annual'=>'سنوية','emergency'=>'طارئة','other'=>'أخرى'];
 $leaveStatusMap = ['pending'=>['text'=>'قيد المراجعة','cls'=>'pending','icon'=>'bi-hourglass-split'],'approved'=>['text'=>'مقبولة','cls'=>'approved','icon'=>'bi-check-circle'],'rejected'=>['text'=>'مرفوضة','cls'=>'rejected','icon'=>'bi-x-circle']];

// === بيانات مشتركة ===
 $stats = getDailyStats();
 $stmt = $pdo->query("SELECT COUNT(*) as t FROM employees WHERE status = 'active'");
 $totalEmp = $stmt->fetch()['t'];
 $stmt = $pdo->query("SELECT COUNT(*) as t FROM supervisors WHERE status = 'active'");
 $totalSup = $stmt->fetch()['t'];
 $stmt = $pdo->prepare("SELECT COUNT(*) as t FROM shift_assignments WHERE shift_date = ?");
 $stmt->execute([$today]);
 $todayAssign = $stmt->fetch()['t'];
 $stmt = $pdo->query("SELECT COUNT(*) as t FROM leaves WHERE status = 'pending'");
 $pendingLeaves = $stmt->fetch()['t'];

 $stmt = $pdo->prepare("SELECT u.full_name, u.phone, s.shift_name, sa.start_time, sa.end_time
    FROM shift_assignments sa
    JOIN employees e ON e.id = sa.employee_id
    JOIN users u ON u.id = e.user_id
    LEFT JOIN shifts s ON s.id = sa.shift_id
    WHERE sa.shift_date = ?
    ORDER BY sa.start_time ASC, u.full_name ASC");
 $stmt->execute([$today]);
 $registeredEmployees = $stmt->fetchAll();

// شفتات اليوم
 $stmt = $pdo->prepare("SELECT s.*, (SELECT COUNT(*) FROM shift_assignments sa WHERE sa.shift_id = s.id AND sa.shift_date = ?) as cnt FROM shifts s WHERE s.days_off IS NOT NULL AND s.days_off != '' AND FIND_IN_SET(?, s.days_off) > 0 ORDER BY s.start_time ASC");
 $stmt->execute([$today, $todayDay]);
 $todayShifts = $stmt->fetchAll();

 $stmt = $pdo->prepare("SELECT sa.shift_id, u.full_name, u.phone
    FROM shift_assignments sa
    JOIN employees e ON e.id = sa.employee_id
    JOIN users u ON u.id = e.user_id
    WHERE sa.shift_date = ?
    ORDER BY sa.shift_id ASC, u.full_name ASC");
 $stmt->execute([$today]);
 $todayAssignments = $stmt->fetchAll();

 $registeredByShift = [];
 foreach ($todayAssignments as $assignment) {
     $shiftId = (int)($assignment['shift_id'] ?? 0);
     if ($shiftId > 0) {
         $registeredByShift[$shiftId][] = $assignment;
     }
 }

// إثراء الشفتات بالأيام النشطة
foreach ($todayShifts as &$s) {
    $s['active_days'] = array_values(array_filter(array_map('trim', explode(',', $s['days_off'] ?? ''))));
    $s['cap'] = (int)($s['capacity'] ?? 5);
    $s['cnt'] = (int)$s['cnt'];
    $s['cap_pct'] = $s['cap'] > 0 ? min(($s['cnt'] / $s['cap']) * 100, 100) : 0;
    $s['registered_employees'] = $registeredByShift[(int)$s['id']] ?? [];
}
unset($s);

// === بيانات حسب الدور ===

if ($role === 'employee') {
    $stmt = $pdo->prepare("SELECT e.*, u.full_name, u.phone FROM employees e JOIN users u ON e.user_id = u.id WHERE e.user_id = ?");
    $stmt->execute([$userId]);
    $employee = $stmt->fetch();
    if (!$employee) { header('Location: ../auth/login.php'); exit; }

    $hasLine1 = !empty($employee['line1']);
    $hasLine2 = !empty($employee['line2']);
    $lineFilter = isset($_GET['line']) ? $_GET['line'] : '';
    if ($hasLine1 && !$hasLine2) {
        $lineFilter = 'line1';
    } elseif (!$hasLine1 && $hasLine2) {
        $lineFilter = 'line2';
    } elseif ($hasLine1 && $hasLine2) {
        if (!in_array($lineFilter, ['line1','line2','all'])) {
            $lineFilter = 'all';
        }
    }

    $maxShifts = (int)($employee['max_shifts_per_day'] ?? 1);
    $cntT = $pdo->prepare("SELECT COUNT(*) as c FROM shift_assignments WHERE employee_id = ? AND shift_date = ?");
    $cntT->execute([$employee['id'], $today]);
    $empTodayShifts = (int)$cntT->fetch()['c'];

    // فلترة شفتات الموظف حسب الخط
    // تحقق مما إذا كان الموظف في إجازة معتمدة لليوم
    $onLeave = false;
    $currentLeave = null;
    $lvToday = $pdo->prepare("SELECT * FROM leaves WHERE employee_id = ? AND status = 'approved' AND start_date <= ? AND end_date >= ? LIMIT 1");
    $lvToday->execute([$employee['id'], $today, $today]);
    $currentLeave = $lvToday->fetch();
    if ($currentLeave) { $onLeave = true; }

    $empShifts = [];
    foreach ($todayShifts as $sh) {
        if ($lineFilter === 'line1' && !in_array($sh['line'], ['line1','both'])) continue;
        if ($lineFilter === 'line2' && !in_array($sh['line'], ['line2','both'])) continue;

        $chk = $pdo->prepare("SELECT id FROM shift_assignments WHERE shift_id = ? AND shift_date = ? AND employee_id = ?");
        $chk->execute([$sh['id'], $today, $employee['id']]);
        $sh['joined'] = $chk->fetch() ? true : false;
        $sh['can_reg'] = ($now >= ($sh['reg_open_time']??'00:00') && $now <= ($sh['reg_close_time']??'23:59'));
        $sh['is_full'] = $sh['cnt'] >= $sh['cap'];
        // If on approved leave today, disable registration for all shifts
        if ($onLeave) { $sh['can_reg'] = false; $sh['is_on_leave'] = true; }
        $empShifts[] = $sh;
    }

    $lv = $pdo->prepare("SELECT * FROM leaves WHERE employee_id = ? ORDER BY created_at DESC LIMIT 5");
    $lv->execute([$employee['id']]);
    $myLeaves = $lv->fetchAll();

    $historyStmt = $pdo->prepare("SELECT sa.shift_date, sa.created_at, sa.status, s.shift_name, s.start_time, s.end_time, s.color
        FROM shift_assignments sa
        LEFT JOIN shifts s ON s.id = sa.shift_id
        WHERE sa.employee_id = ?
        ORDER BY sa.shift_date DESC, sa.created_at DESC");
    $historyStmt->execute([$employee['id']]);
    $myShiftHistory = $historyStmt->fetchAll();

    if (empty($myShiftHistory)) {
        $activityHistoryStmt = $pdo->prepare("SELECT created_at, description FROM activity_logs WHERE user_id = ? AND module = 'shifts' AND action = 'تسجيل شيفت' ORDER BY created_at DESC");
        $activityHistoryStmt->execute([$userId]);
        $activityHistoryRows = $activityHistoryStmt->fetchAll();

        $myShiftHistory = [];
        foreach ($activityHistoryRows as $row) {
            preg_match('/ID=(\d+)/', $row['description'] ?? '', $matches);
            $shiftId = isset($matches[1]) ? (int)$matches[1] : 0;
            if ($shiftId <= 0) {
                continue;
            }

            $shiftInfoStmt = $pdo->prepare("SELECT shift_name, start_time, end_time, color FROM shifts WHERE id = ? LIMIT 1");
            $shiftInfoStmt->execute([$shiftId]);
            $shiftInfo = $shiftInfoStmt->fetch();

            if (!$shiftInfo) {
                continue;
            }

            $myShiftHistory[] = [
                'shift_date' => date('Y-m-d', strtotime($row['created_at'])),
                'created_at' => $row['created_at'],
                'status' => 'scheduled',
                'shift_name' => $shiftInfo['shift_name'],
                'start_time' => $shiftInfo['start_time'],
                'end_time' => $shiftInfo['end_time'],
                'color' => $shiftInfo['color'] ?? null,
            ];
        }
    }

    $allLeavesStmt = $pdo->prepare("SELECT * FROM leaves WHERE employee_id = ? ORDER BY created_at DESC");
    $allLeavesStmt->execute([$employee['id']]);
    $allMyLeaves = $allLeavesStmt->fetchAll();

} elseif ($role === 'supervisor') {
    $stmt = $pdo->query("SELECT l.*, u.full_name, u.phone FROM leaves l JOIN employees e ON l.employee_id = e.id JOIN users u ON e.user_id = u.id WHERE l.status = 'pending' ORDER BY l.created_at DESC LIMIT 10");
    $pendingList = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 8");
    $recentActs = $stmt->fetchAll();

} else {
    $stmt = $pdo->query("SELECT l.*, u.full_name, u.phone FROM leaves l JOIN employees e ON l.employee_id = e.id JOIN users u ON e.user_id = u.id WHERE l.status = 'pending' ORDER BY l.created_at DESC LIMIT 8");
    $pendingList = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 8");
    $recentActs = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $role === 'admin' ? 'لوحة المدير' : ($role === 'supervisor' ? 'لوحة المشرف' : 'لوحتي'); ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;900&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Tajawal',sans-serif;background:#f0f2f5;color:#0f1724;min-height:100vh}
        .page-container{max-width:1080px;margin:0 auto;padding:28px 16px}

        /* الترحيب */
        .welcome-bar{display:flex;align-items:center;justify-content:space-between;margin-bottom:26px;flex-wrap:wrap;gap:12px}
        .welcome-text h1{font-size:22px;font-weight:900;color:#111827;margin:0}
        .welcome-text p{font-size:13px;color:#64748b;margin:4px 0 0}
        .welcome-date{display:flex;align-items:center;gap:8px;background:#fff;padding:10px 18px;border-radius:12px;border:1px solid #e5e7eb;font-size:13px;font-weight:700;color:#475569;flex-shrink:0}
        .welcome-date i{color:#6366f1;font-size:16px}

        /* إحصائيات */
        .stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px}
        .stats-2{display:grid;grid-template-columns:repeat(2,1fr);gap:14px;margin-bottom:24px}
        .stat-card{background:#fff;border-radius:16px;padding:20px;border:1px solid #e8eaed;transition:all .2s ease;position:relative;overflow:hidden}
        .stat-card:hover{box-shadow:0 6px 24px rgba(15,23,42,.06);transform:translateY(-2px)}
        .stat-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:12px}
        .stat-num{font-size:30px;font-weight:900;line-height:1}
        .stat-label{font-size:12px;color:#64748b;margin-top:6px;font-weight:600}
        .stat-card::after{content:'';position:absolute;top:0;left:0;right:0;height:3px}
        .sc-blue .stat-icon{background:#dbeafe;color:#2563eb}.sc-blue .stat-num{color:#2563eb}.sc-blue::after{background:#2563eb}
        .sc-purple .stat-icon{background:#ede9fe;color:#7c3aed}.sc-purple .stat-num{color:#7c3aed}.sc-purple::after{background:#7c3aed}
        .sc-indigo .stat-icon{background:#e0e7ff;color:#4338ca}.sc-indigo .stat-num{color:#4338ca}.sc-indigo::after{background:#4338ca}
        .sc-orange .stat-icon{background:#ffedd5;color:#ea580c}.sc-orange .stat-num{color:#ea580c}.sc-orange::after{background:#ea580c}
        .sc-green .stat-icon{background:#dcfce7;color:#16a34a}.sc-green .stat-num{color:#16a34a}.sc-green::after{background:#16a34a}
        .sc-red .stat-icon{background:#fee2e2;color:#dc2626}.sc-red .stat-num{color:#dc2626}.sc-red::after{background:#dc2626}

        /* الأقسام */
        .section{background:#fff;border-radius:18px;border:1px solid #e8eaed;overflow:hidden;margin-bottom:20px}
        .section-header{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #f1f5f9;flex-wrap:wrap;gap:10px}
        .section-title{font-size:16px;font-weight:900;color:#111827;display:flex;align-items:center;gap:8px}
        .section-title i{font-size:18px}
        .section-link{font-size:12px;color:#6366f1;text-decoration:none;font-weight:700;display:flex;align-items:center;gap:4px;white-space:nowrap}
        .section-link:hover{text-decoration:underline}
        .section-badge{background:#fee2e2;color:#dc2626;font-size:11px;font-weight:800;padding:3px 10px;border-radius:99px}

        /* شبكة شفتات اليوم */
        .shifts-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;padding:18px 22px}
        .shift-card{background:#fff;border-radius:18px;border:1px solid #e8eaed;overflow:hidden;transition:all .25s ease;position:relative}
        .shift-card:hover{box-shadow:0 8px 30px rgba(15,23,42,.07);transform:translateY(-2px)}
        .shift-card-body{padding:20px}
        .shift-card-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
        .shift-card-label{font-size:18px;font-weight:900;color:#111827}
        .shift-card-subtitle{font-size:13px;color:#64748b;margin-top:4px}
        .shift-time-badge{padding:10px 14px;border-radius:14px;font-size:12px;font-weight:700}
        .shift-card-status{margin-bottom:16px;padding:12px 14px;border-radius:14px;font-size:13px;font-weight:700;text-align:center}
        .shift-card-status.join{background:#111827;color:#fff}
        .shift-card-status.joined{background:#dcfce7;color:#166534}
        .shift-card-status.closed{background:#fef3c7;color:#92400e}
        .shift-card-status.full{background:#fee2e2;color:#991b1b}
        .shift-card-status.maxed{background:#f3f4f6;color:#94a3b8}
        .shift-card-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:16px}
        .shift-info-item{background:#f8fafc;border-radius:14px;padding:14px;display:flex;align-items:center;justify-content:space-between;gap:10px}
        .shift-info-title{font-size:12px;color:#64748b;font-weight:700}
        .shift-info-value{font-size:14px;font-weight:800;color:#111827}
        .shift-card-actions{display:flex;gap:12px;align-items:stretch;flex-wrap:nowrap}
        .shift-card-actions > *{flex:1;min-width:0}
        .shift-card-actions form{display:flex;flex:1}
        .shift-card-actions .btn-join{flex:1;min-height:44px;height:100%}
        .shift-card-actions .btn-join.w-100{width:100%}
        .btn-join{width:100%;border:none;cursor:pointer;padding:12px 0;border-radius:12px;font-family:'Tajawal',sans-serif;font-size:14px;font-weight:800;display:flex;align-items:center;justify-content:center;gap:7px;transition:all .2s ease}
        .btn-join:active{transform:scale(.97)}
        .btn-join.join{background:#111827;color:#fff}.btn-join.join:hover{background:#1e293b}
        .btn-join.joined{background:#dcfce7;color:#166534;cursor:default}
        .btn-join.full{background:#f3f4f6;color:#94a3b8;cursor:not-allowed}
        .btn-join.closed{background:#fef3c7;color:#92400e;cursor:not-allowed}
        .btn-join.maxed{background:#f3f4f6;color:#94a3b8;cursor:not-allowed}
        .btn-join.leave-btn{background:#fee2e2;color:#991b1b;margin-top:8px}.btn-join.leave-btn:hover{background:#fecaca}
        .joined-badge{position:absolute;top:16px;left:16px;background:#22c55e;color:#fff;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;box-shadow:0 4px 12px rgba(34,197,94,.3)}

        /* تبويبات الخط (موظف) */
        .line-tabs{display:flex;gap:8px;margin-bottom:20px}
        .line-tab{padding:10px 24px;border-radius:12px;font-weight:800;font-size:14px;text-decoration:none;border:2px solid #e5e7eb;background:#fff;color:#64748b;transition:all .2s ease;display:inline-flex;align-items:center;gap:8px;cursor:pointer}
        .line-tab:hover{border-color:#c7d2fe;color:#4338ca;background:#f5f3ff}
        .line-tab.active-line1{background:#2563eb;color:#fff;border-color:#2563eb;box-shadow:0 6px 20px rgba(37,99,235,.25)}
        .line-tab.active-line2{background:#ec4899;color:#fff;border-color:#ec4899;box-shadow:0 6px 20px rgba(236,72,153,.25)}

        /* شبكة شفتات الموظف */
        .emp-shifts-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:16px;margin-bottom:24px}
        .shift-card{background:#fff;border-radius:18px;border:1px solid #e8eaed;overflow:hidden;transition:all .25s ease;position:relative}
        .shift-card:hover{box-shadow:0 8px 30px rgba(15,23,42,.07);transform:translateY(-2px)}
        .shift-card.joined-card{border-color:#a7f3d0}
        .shift-color-bar{height:5px;width:100%}
        .shift-card-body{padding:18px 20px}
        .sc-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;gap:10px}
        .sc-name{font-size:16px;font-weight:900;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1}
        .sc-type{padding:3px 10px;border-radius:6px;font-size:10px;font-weight:800;white-space:nowrap;flex-shrink:0}
        .sc-type.morning{background:#fef3c7;color:#92400e}.sc-type.evening{background:#dbeafe;color:#1d4ed8}.sc-type.night{background:#1e293b;color:#e2e8f0}.sc-type.flexible{background:#dcfce7;color:#166534}
        .sc-time{display:flex;align-items:center;gap:6px;font-size:13px;color:#64748b;margin-bottom:14px}
        .sc-time i{font-size:13px}
        .sc-capacity{margin-bottom:14px}
        .sc-cap-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
        .sc-cap-text{font-size:12px;font-weight:800;color:#334155}
        .sc-cap-bar{height:7px;background:#f1f5f9;border-radius:99px;overflow:hidden}
        .sc-cap-fill{height:100%;border-radius:99px;transition:width .4s ease}
        .sc-days{display:flex;gap:3px;margin-bottom:16px}
        .sc-day{width:24px;height:24px;border-radius:5px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:800}
        .sc-day.on{background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe}
        .sc-day.off{background:#f8fafc;color:#cbd5e1;border:1px solid #f1f5f9;text-decoration:line-through}
        .btn-join{width:100%;border:none;cursor:pointer;padding:11px 0;border-radius:12px;font-family:'Tajawal',sans-serif;font-size:14px;font-weight:800;display:flex;align-items:center;justify-content:center;gap:7px;transition:all .2s ease}
        .btn-join:active{transform:scale(.97)}
        .btn-join.join{background:#111827;color:#fff}.btn-join.join:hover{background:#1e293b}
        .btn-join.joined{background:#dcfce7;color:#166534;cursor:default}
        .btn-join.full{background:#f3f4f6;color:#94a3b8;cursor:not-allowed}
        .btn-join.closed{background:#fef3c7;color:#92400e;cursor:not-allowed}
        .btn-join.maxed{background:#f3f4f6;color:#94a3b8;cursor:not-allowed}
        .btn-join.leave-btn{background:#fee2e2;color:#991b1b;margin-top:8px}.btn-join.leave-btn:hover{background:#fecaca}
        .btn-view-members{flex:1;min-width:0;border:none;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;cursor:pointer;padding:10px 12px;border-radius:12px;font-family:'Tajawal',sans-serif;font-size:12px;font-weight:800;display:flex;align-items:center;justify-content:center;gap:6px;transition:all .25s ease;box-shadow:0 6px 14px rgba(79,70,229,.18);white-space:normal;line-height:1.4;text-align:center;min-height:44px;height:100%}
        .btn-view-members:hover{transform:translateY(-1px);box-shadow:0 8px 16px rgba(79,70,229,.24);background:linear-gradient(135deg,#4338ca,#6d28d9)}
        .member-list{max-height:320px;overflow:auto;padding-right:2px}
        .member-item{display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f1f5f9;gap:12px}
        .member-item:last-child{border-bottom:none}
        .member-name{font-weight:800;color:#111827}
        .member-meta{font-size:12px;color:#64748b;margin-top:2px}
        .member-tag{padding:4px 10px;border-radius:999px;background:linear-gradient(135deg,#ecfeff,#e0f2fe);color:#0369a1;font-size:11px;font-weight:800;white-space:nowrap;border:1px solid #bae6fd}
        .joined-badge{position:absolute;top:16px;left:16px;background:#22c55e;color:#fff;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;box-shadow:0 4px 12px rgba(34,197,94,.3)}

        /* بانر التسجيل */
        .reg-banner{background:linear-gradient(135deg,#fef3c7,#fde68a);border:1px solid #fcd34d;border-radius:14px;padding:16px 20px;margin-bottom:24px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
        .reg-banner i{font-size:22px;color:#d97706;flex-shrink:0}
        .reg-banner-text{font-size:13px;font-weight:700;color:#92400e;flex:1}
        .reg-banner-text strong{color:#78350f}

        /* طلبات الإجازات */
        .leave-item{display:flex;align-items:center;justify-content:space-between;padding:14px 22px;border-bottom:1px solid #f8fafc;gap:12px;transition:background .15s ease}
        .leave-item:last-child{border-bottom:none}
        .leave-item:hover{background:#fafbfc}
        .leave-info{display:flex;align-items:center;gap:12px;min-width:0;flex:1}
        .leave-icon{width:38px;height:38px;min-width:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px}
        .leave-icon.pending{background:#fef3c7;color:#d97706}
        .leave-icon.approved{background:#dcfce7;color:#16a34a}
        .leave-icon.rejected{background:#fee2e2;color:#dc2626}
        .leave-details{min-width:0}
        .leave-name{font-size:13px;font-weight:800;color:#1e293b}
        .leave-reason{font-size:12px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .leave-dates{font-size:11px;color:#94a3b8;margin-top:2px;display:flex;align-items:center;gap:4px}
        .leave-status{padding:4px 12px;border-radius:8px;font-size:11px;font-weight:800;white-space:nowrap;flex-shrink:0}
        .leave-status.pending{background:#fef3c7;color:#92400e}
        .leave-status.approved{background:#dcfce7;color:#166534}
        .leave-status.rejected{background:#fee2e2;color:#991b1b}
        .leave-actions{display:flex;gap:6px;flex-shrink:0}
        .la-btn{border:none;cursor:pointer;border-radius:8px;padding:6px 12px;font-family:'Tajawal',sans-serif;font-size:11px;font-weight:700;display:inline-flex;align-items:center;gap:4px;transition:all .15s ease}
        .la-btn:active{transform:scale(.95)}
        .la-approve{background:#dcfce7;color:#166534}.la-approve:hover{background:#bbf7d0}
        .la-reject{background:#fee2e2;color:#991b1b}.la-reject:hover{background:#fecaca}

        /* النشاطات */
        .act-item{display:flex;align-items:center;justify-content:space-between;padding:12px 22px;border-bottom:1px solid #f8fafc;gap:12px}
        .act-item:last-child{border-bottom:none}
        .act-right{display:flex;align-items:center;gap:10px;min-width:0;flex:1}
        .act-name{font-size:13px;font-weight:700;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .act-action{font-size:12px;color:#64748b}
        .act-mod{background:#f3f4f6;color:#475569;padding:2px 8px;border-radius:6px;font-size:10px;font-weight:700}
        .act-time{font-size:11px;color:#cbd5e1;white-space:nowrap;flex-shrink:0}

        /* فارغ */
        .empty-msg{text-align:center;padding:30px 20px;color:#cbd5e1}
        .empty-msg i{font-size:28px;margin-bottom:6px;display:block}
        .empty-msg p{font-size:12px;font-weight:600}

        /* مودال */
        .modal-content{border:none;box-shadow:0 25px 60px rgba(0,0,0,.15);border-radius:18px;overflow:hidden}
        .modal-header{background:linear-gradient(135deg,#eef2ff,#f5f3ff);border-bottom:1px solid #e5e7eb;padding:18px 24px}
        .modal-body{padding:18px 24px}
        .modal-footer{border-top:1px solid #f3f4f6;padding:12px 24px 20px}
        .modal-title{font-weight:800;font-size:18px;color:#111827}
        .form-label{font-weight:700;font-size:13px;color:#374151;margin-bottom:4px;display:block}
        .form-control,.form-select,.form-textarea{border-radius:10px;border:1px solid #e5e7eb;padding:10px 14px;font-family:'Tajawal',sans-serif;font-size:14px;width:100%;outline:none}
        .form-control:focus,.form-select:focus,.form-textarea:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
        .form-textarea{resize:vertical;min-height:80px}
        .btn-primary{background:#6366f1;border:none;border-radius:10px;padding:10px 24px;font-weight:700;font-size:14px;font-family:'Tajawal',sans-serif;color:#fff}
        .btn-primary:hover{background:#4f46e5}
        .btn-light{background:#f3f4f6;border:none;border-radius:10px;padding:10px 24px;font-weight:700;font-size:14px;color:#374151;font-family:'Tajawal',sans-serif}
        .btn-light:hover{background:#e5e7eb}
        .mb-field{margin-bottom:14px}
        .btn-leave-req{border:none;cursor:pointer;background:#111827;color:#fff;border-radius:10px;padding:8px 18px;font-family:'Tajawal',sans-serif;font-size:12px;font-weight:700;display:inline-flex;align-items:center;gap:6px;transition:all .15s ease}
        .btn-leave-req:hover{background:#1e293b}
        .btn-leave-req:active{transform:scale(.96)}

        /* الريسبونسف */
        @media(max-width:900px){
            .stats-grid{grid-template-columns:repeat(2,1fr)}
            .shifts-grid{grid-template-columns:repeat(2,1fr)}
        }
        @media(max-width:768px){
            .page-container{padding:16px 10px}
            .welcome-bar{flex-direction:column;align-items:stretch}
            .welcome-date{justify-content:center}
            .emp-shifts-grid{grid-template-columns:1fr}
            .shifts-grid{grid-template-columns:1fr}
            .line-tabs{justify-content:center}
            .section-header{flex-direction:column;align-items:stretch}
            .leave-item{flex-direction:column;align-items:flex-start;gap:8px}
            .leave-actions{align-self:stretch;justify-content:flex-end}
            .shift-card-actions{flex-direction:column;gap:8px}
            .btn-view-members{width:100%;padding:11px 12px;font-size:11px;min-height:42px}
        }
        @media(max-width:480px){
            .stats-grid{grid-template-columns:repeat(2,1fr);gap:10px}
            .stat-num{font-size:24px}
            .stat-card{padding:14px}
            .sc-day,.sm-day{width:20px;height:20px;font-size:8px}
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-content full-width">
            <?php include '../includes/header.php'; ?>
            <div class="content">
                <div class="page-container">

                    <!-- =============== الترحيب (مشترك) =============== -->
                    <div class="welcome-bar">
                        <div class="welcome-text">
                            <?php if ($role === 'employee'): ?>
                                <h1>مرحباً، <?php echo htmlspecialchars($employee['full_name']); ?> 👋</h1>
                                <p>اليوم <?php echo $dayNamesAr[$todayDay]; ?> — سجّل في شفتاتك المتاحة</p>
                            <?php elseif ($role === 'supervisor'): ?>
                                <h1>لوحة المشرف 👋</h1>
                                <p>اليوم <?php echo $dayNamesAr[$todayDay]; ?> — إدارة الشفتات والإجازات</p>
                            <?php else: ?>
                                <h1>لوحة المدير 👋</h1>
                                <p>نظرة عامة على النظام — <?php echo $dayNamesAr[$todayDay]; ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="welcome-date">
                            <i class="bi bi-calendar3"></i>
                            <?php echo $arDate; ?>
                        </div>
                    </div>

                    <?php if ($role === 'employee'):
                        // fetch latest notification for this user
                        $notifStmt = $pdo->prepare("SELECT * FROM activity_logs WHERE user_id = ? AND module = 'notification' ORDER BY created_at DESC LIMIT 1");
                        $notifStmt->execute([$userId]);
                        $latestNotif = $notifStmt->fetch();
                        if ($latestNotif): ?>
                            <div style="max-width:1080px;margin:12px auto 0;padding:0 16px">
                                <div class="alert alert-info" role="alert">
                                    <strong><?php echo htmlspecialchars(normalizeTextEncoding($latestNotif['action'])); ?></strong> — <?php echo htmlspecialchars(normalizeTextEncoding($latestNotif['description'])); ?>
                                </div>
                            </div>
                        <?php endif; endif; ?>


                    <?php if ($role === 'employee'): ?>
                    <!-- =============== لوحة الموظف =============== -->

                    <?php if ($hasLine1 && $hasLine2): ?>
                    <div class="line-tabs">
                        <a href="?line=line1" class="line-tab <?php echo $lineFilter==='line1'?'active-line1':''; ?>"><i class="bi bi-broadcast"></i> Line 1</a>
                        <a href="?line=line2" class="line-tab <?php echo $lineFilter==='line2'?'active-line2':''; ?>"><i class="bi bi-broadcast"></i> Line 2</a>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($empShifts)):
                        $regTimes = array_unique(array_map(function($s){
                            $open = isset($s['reg_open_time']) && $s['reg_open_time'] ? date('h:i A', strtotime($s['reg_open_time'])) : date('h:i A', strtotime('00:00'));
                            $close = isset($s['reg_close_time']) && $s['reg_close_time'] ? date('h:i A', strtotime($s['reg_close_time'])) : date('h:i A', strtotime('23:59'));
                            return $open.' — '.$close;
                        }, $empShifts));
                    ?>
                    <div class="reg-banner">
                        <i class="bi bi-alarm"></i>
                        <div class="reg-banner-text">
                            <div>فترة التسجيل: <strong><?php echo implode(' أو ', $regTimes); ?></strong></div>
                            <div style="font-size:12px;color:#a16207;margin-top:2px">الوقت الحالي: <?php echo date('h:i A'); ?> — يمكنك تسجيل <?php echo max(0, $maxShifts - $empTodayShifts); ?> شفت آخر</div>
                        </div>
                    </div>
                    <?php if (!empty($onLeave) && !empty($currentLeave)): ?>
                    <!-- Leave active modal -->
                    <div class="modal fade" id="leaveActiveModal" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content" style="border-radius:12px">
                                <div class="modal-header bg-warning">
                                    <h5 class="modal-title">أنت في إجازة</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p>لديك إجازة معتمدة خلال الفترة التالية:</p>
                                    <p><strong><?php echo date('Y-m-d', strtotime($currentLeave['start_date'])); ?></strong> — <strong><?php echo date('Y-m-d', strtotime($currentLeave['end_date'])); ?></strong></p>
                                    <?php if (!empty($currentLeave['leave_type'])): ?>
                                    <p>النوع: <?php echo htmlspecialchars($leaveTypes[$currentLeave['leave_type']] ?? $currentLeave['leave_type']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($currentLeave['reason'])): ?>
                                    <p>السبب: <?php echo nl2br(htmlspecialchars($currentLeave['reason'])); ?></p>
                                    <?php endif; ?>
                                    <p class="text-danger"><strong>أنت معفى من التسجيل في أي شفت خلال هذه الفترة.</strong></p>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">حسناً</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>

                    <div class="emp-shifts-grid">
                        <?php if (empty($empShifts)): ?>
                        <div style="grid-column:1/-1;text-align:center;padding:50px 20px;background:#fff;border-radius:18px;border:1px dashed #e2e8f0">
                            <i class="bi bi-calendar-x" style="font-size:40px;color:#cbd5e1;margin-bottom:10px;display:block"></i>
                            <p style="font-size:14px;color:#94a3b8;font-weight:600">لا توجد شفتات متاحة لهذا الخط اليوم</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($empShifts as $sh):
                            $color = $sh['color'] ?? '#2563eb';
                            $st = $sh['shift_type'] ?? 'morning';
                            // If employee is on approved leave today, show leave state and block registration
                            if (!empty($sh['is_on_leave'])) { $bc='closed'; $bt='<i class="bi bi-person-x"></i> أنت في إجازة'; $ba=''; }
                            elseif ($sh['joined']) { $bc='joined'; $bt='<i class="bi bi-check-circle-fill"></i> منضم بالفعل'; $ba=''; }
                            elseif (!$sh['can_reg']) { $bc='closed'; $bt='<i class="bi bi-clock"></i> خارج فترة التسجيل'; $ba=''; }
                            elseif ($sh['is_full']) { $bc='full'; $bt='<i class="bi bi-person-fill-exclamation"></i> الشفت ممتلئ'; $ba=''; }
                            elseif ($empTodayShifts >= $maxShifts) { $bc='maxed'; $bt='<i class="bi bi-exclamation-triangle"></i> وصلت الحد الأقصى'; $ba=''; }
                            else { $bc='join'; $bt='<i class="bi bi-person-plus"></i> إنضمام'; $ba='join_shift.php?shift_id='.$sh['id'].'&line='.$lineFilter; }
                        ?>
                        <div class="shift-card <?php echo $sh['joined'] ? 'joined-card' : ''; ?>">
                            <?php if ($sh['joined']): ?><div class="joined-badge"><i class="bi bi-check"></i></div><?php endif; ?>
                            <div class="shift-card-body">
                                <div class="shift-card-header">
                                    <div>
                                        <div class="shift-card-label"><?php echo htmlspecialchars($sh['shift_name']); ?></div>
                                        <div class="shift-card-subtitle"><?php echo $typesAr[$st] ?? $st; ?></div>
                                    </div>
                                    <div class="shift-time-badge" style="background:<?php echo $color; ?>22;color:<?php echo $color; ?>;border:1px solid <?php echo $color; ?>">
                                        <?php echo date('h:i A', strtotime($sh['start_time'])); ?> — <?php echo date('h:i A', strtotime($sh['end_time'])); ?>
                                    </div>
                                </div>
                                <div class="shift-card-status <?php echo $bc; ?>-status">
                                    <?php echo $bt; ?>
                                </div>
                                <div class="shift-card-info">
                                    <div class="shift-info-item"><span class="shift-info-title">السعة</span><span class="shift-info-value"><?php echo $sh['cnt']; ?> / <?php echo $sh['cap']; ?></span></div>
                                    <?php
                                        // Determine display label for line: when shift is for BOTH, show the currently selected line if available
                                        $lineRaw = strtolower($sh['line'] ?? '');
                                        if ($lineRaw === 'both') {
                                            if ($lineFilter === 'line1') $lineLabel = 'الخط 1';
                                            elseif ($lineFilter === 'line2') $lineLabel = 'الخط 2';
                                            else $lineLabel = 'كلاهما';
                                        } elseif ($lineRaw === 'line1') {
                                            $lineLabel = 'الخط 1';
                                        } elseif ($lineRaw === 'line2') {
                                            $lineLabel = 'الخط 2';
                                        } else {
                                            $lineLabel = htmlspecialchars($sh['line']);
                                        }
                                    ?>
                                    <div class="shift-info-item"><span class="shift-info-title">التصنيف</span><span class="shift-info-value"><?php echo $lineLabel; ?></span></div>
                                </div>
                                <div class="shift-card-actions">
                                    <?php if ($role === 'employee' || in_array($role, ['admin','supervisor'], true)): ?>
                                        <button type="button" class="btn-view-members" data-bs-toggle="modal" data-bs-target="#shiftMembersModal-<?php echo $sh['id']; ?>">
                                            <i class="bi bi-people-fill"></i> <?php echo $role === 'employee' ? 'موظفين انضموا إلى الشفت' : 'عرض المسجلين'; ?> (<?php echo count($sh['registered_employees']); ?>)
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($sh['joined'] && $sh['can_reg']): ?>
                                        <form method="POST" action="withdraw_shift.php" class="w-100">
                                            <input type="hidden" name="shift_id" value="<?php echo $sh['id']; ?>">
                                            <button type="submit" class="btn btn-join leave-btn w-100">إلغاء التسجيل</button>
                                        </form>
                                    <?php elseif ($ba): ?>
                                        <form method="POST" action="<?php echo $ba; ?>" class="w-100">
                                            <button type="submit" class="btn btn-join <?php echo $bc; ?> w-100"><?php echo $bt; ?></button>
                                        </form>
                                    <?php else: ?>
                                        <div class="btn-join <?php echo $bc; ?> w-100"><?php echo $bt; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="modal fade" id="shiftMembersModal-<?php echo $sh['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content" style="border-radius:16px">
                                    <div class="modal-header">
                                        <h5 class="modal-title">المسجلون في <?php echo htmlspecialchars($sh['shift_name']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <?php if (!empty($sh['registered_employees'])): ?>
                                            <div class="member-list">
                                                <?php foreach ($sh['registered_employees'] as $member): ?>
                                                    <div class="member-item">
                                                        <div>
                                                            <div class="member-name"><?php echo htmlspecialchars($member['full_name'] ?? 'غير معروف'); ?></div>
                                                            <?php if (!empty($member['phone'])): ?><div class="member-meta"><?php echo htmlspecialchars($member['phone']); ?></div><?php endif; ?>
                                                        </div>
                                                        <span class="member-tag">مسجل</span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="empty-msg"><i class="bi bi-person-x"></i><p>لا يوجد موظفون مسجلون بعد</p></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- سجل النشاط الخاص بالموظف -->
                    <div class="section">
                        <div class="section-header">
                            <div class="section-title"><i class="bi bi-clock-history" style="color:#6366f1"></i> سجل نشاطي</div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-lg-6">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body">
                                            <h6 class="fw-bold mb-3"><i class="bi bi-calendar2-week text-primary"></i> الشفتات التي سجلت فيها</h6>
                                            <?php if (empty($myShiftHistory)): ?>
                                                <div class="empty-msg"><i class="bi bi-calendar-x"></i><p>لم تسجل في أي شفت بعد</p></div>
                                            <?php else: ?>
                                                <?php foreach ($myShiftHistory as $history): ?>
                                                    <div class="leave-item">
                                                        <div class="leave-info">
                                                            <div class="leave-icon approved"><i class="bi bi-calendar2-week"></i></div>
                                                            <div class="leave-details">
                                                                <div class="leave-reason"><?php echo htmlspecialchars($history['shift_name'] ?? 'شفت غير معروف'); ?></div>
                                                                <div class="leave-dates"><i class="bi bi-calendar3"></i> <?php echo date('d/m/Y', strtotime($history['shift_date'])); ?> · <?php echo date('h:i A', strtotime($history['start_time'])); ?> — <?php echo date('h:i A', strtotime($history['end_time'])); ?></div>
                                                            </div>
                                                        </div>
                                                        <span class="leave-status approved">مسجل</span>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body">
                                            <h6 class="fw-bold mb-3"><i class="bi bi-calendar-x text-warning"></i> إجازاتي</h6>
                                            <?php if (empty($allMyLeaves)): ?>
                                                <div class="empty-msg"><i class="bi bi-calendar-check"></i><p>لا توجد إجازات مسجلة</p></div>
                                            <?php else: ?>
                                                <?php foreach ($allMyLeaves as $l):
                                                    $si = $leaveStatusMap[$l['status'] ?? 'pending'] ?? $leaveStatusMap['pending'];
                                                ?>
                                                    <div class="leave-item">
                                                        <div class="leave-info">
                                                            <div class="leave-icon <?php echo $si['cls']; ?>"><i class="bi <?php echo $si['icon']; ?>"></i></div>
                                                            <div class="leave-details">
                                                                <div class="leave-reason"><?php echo htmlspecialchars($l['reason'] ?? 'إجازة'); ?></div>
                                                                <div class="leave-dates"><i class="bi bi-calendar3"></i> <?php echo date('d/m/Y', strtotime($l['start_date'])); ?> — <?php echo date('d/m/Y', strtotime($l['end_date'])); ?></div>
                                                            </div>
                                                        </div>
                                                        <span class="leave-status <?php echo $si['cls']; ?>"><?php echo $si['text']; ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- إجازات الموظف -->
                    <div class="section">
                        <div class="section-header">
                            <div class="section-title"><i class="bi bi-calendar-x" style="color:#f59e0b"></i> الإجازات</div>
                            <button class="btn-leave-req" data-bs-toggle="modal" data-bs-target="#leaveModal"><i class="bi bi-plus-lg"></i> طلب إجازة</button>
                        </div>
                        <?php if (empty($myLeaves)): ?>
                        <div class="empty-msg"><i class="bi bi-calendar-check"></i><p>لا توجد طلبات إجازة</p></div>
                        <?php else: ?>
                        <?php foreach ($myLeaves as $l):
                            $si = $leaveStatusMap[$l['status']??'pending'] ?? $leaveStatusMap['pending'];
                        ?>
                        <div class="leave-item">
                            <div class="leave-info">
                                <div class="leave-icon <?php echo $si['cls']; ?>"><i class="bi <?php echo $si['icon']; ?>"></i></div>
                                <div class="leave-details">
                                    <div class="leave-reason"><?php echo htmlspecialchars($l['reason']??'إجازة'); ?></div>
                                    <div class="leave-dates"><i class="bi bi-calendar3"></i> <?php echo date('d/m/Y',strtotime($l['start_date'])); ?> — <?php echo date('d/m/Y',strtotime($l['end_date'])); ?></div>
                                </div>
                            </div>
                            <span class="leave-status <?php echo $si['cls']; ?>"><?php echo $si['text']; ?></span>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php elseif ($role === 'supervisor'): ?>
                    <!-- =============== لوحة المشرف =============== -->

                    <div class="stats-grid">
                        <?php if ($totalEmp > 0): ?>
                        <div class="stat-card sc-blue"><div class="stat-icon"><i class="bi bi-people"></i></div><div class="stat-num"><?php echo $totalEmp; ?></div><div class="stat-label">الموظفين النشطين</div></div>
                        <?php endif; ?>
                        <div class="stat-card sc-indigo"><div class="stat-icon"><i class="bi bi-clock-history"></i></div><div class="stat-num"><?php echo $todayAssign; ?></div><div class="stat-label">تسجيلات اليوم</div></div>
                        <div class="stat-card sc-green"><div class="stat-icon"><i class="bi bi-check-circle"></i></div><div class="stat-num"><?php echo $stats['present']??0; ?></div><div class="stat-label">حاضر اليوم</div></div>
                        <div class="stat-card sc-orange"><div class="stat-icon"><i class="bi bi-hourglass-split"></i></div><div class="stat-num"><?php echo $pendingLeaves; ?></div><div class="stat-label">إجازات معلقة</div></div>
                    </div>

                    <div class="section">
                        <div class="section-header">
                            <div class="section-title"><i class="bi bi-calendar2-week" style="color:#2563eb"></i> شفتات اليوم</div>
                        </div>
                        <div class="shifts-grid">
                            <?php foreach ($todayShifts as $shift): ?>
                            <div class="shift-card">
                                <div class="shift-card-body">
                                    <div class="shift-card-header">
                                        <div>
                                            <div class="shift-card-label"><?php echo htmlspecialchars($shift['shift_name']); ?></div>
                                            <div class="shift-card-subtitle"><?php echo $typesAr[$shift['shift_type'] ?? 'morning'] ?? ($shift['shift_type'] ?? 'morning'); ?></div>
                                        </div>
                                        <div class="shift-time-badge" style="background:<?php echo $shift['color'] ?? '#2563eb'; ?>22;color:<?php echo $shift['color'] ?? '#2563eb'; ?>;border:1px solid <?php echo $shift['color'] ?? '#2563eb'; ?>">
                                            <?php echo date('h:i A', strtotime($shift['start_time'])); ?> — <?php echo date('h:i A', strtotime($shift['end_time'])); ?>
                                        </div>
                                    </div>
                                    <div class="shift-card-info">
                                        <div class="shift-info-item"><span class="shift-info-title">السعة</span><span class="shift-info-value"><?php echo (int)($shift['cnt'] ?? 0); ?> / <?php echo (int)($shift['capacity'] ?? 5); ?></span></div>
                                        <div class="shift-info-item"><span class="shift-info-title">المسجلين</span><span class="shift-info-value"><?php echo count($shift['registered_employees'] ?? []); ?></span></div>
                                    </div>
                                    <div class="shift-card-actions">
                                        <button type="button" class="btn-view-members" data-bs-toggle="modal" data-bs-target="#shiftMembersModal-<?php echo $shift['id']; ?>">
                                            <i class="bi bi-people-fill"></i> موظفين انضموا إلى الشفت
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="modal fade" id="shiftMembersModal-<?php echo $shift['id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content" style="border-radius:16px">
                                        <div class="modal-header">
                                            <h5 class="modal-title">المسجلون في <?php echo htmlspecialchars($shift['shift_name']); ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <?php if (!empty($shift['registered_employees'])): ?>
                                                <div class="member-list">
                                                    <?php foreach ($shift['registered_employees'] as $member): ?>
                                                        <div class="member-item">
                                                            <div>
                                                                <div class="member-name"><?php echo htmlspecialchars($member['full_name'] ?? 'غير معروف'); ?></div>
                                                                <?php if (!empty($member['phone'])): ?><div class="member-meta"><?php echo htmlspecialchars($member['phone']); ?></div><?php endif; ?>
                                                            </div>
                                                            <span class="member-tag">مسجل</span>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="empty-msg"><i class="bi bi-person-x"></i><p>لا يوجد موظفون مسجلون بعد</p></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- طلبات الإجازات المعلقة -->
                    <div class="section">
                        <div class="section-header">
                            <div class="section-title"><i class="bi bi-hourglass-split" style="color:#f59e0b"></i> طلبات الإجازات المعلقة <?php if ($pendingLeaves > 0): ?><span class="section-badge"><?php echo $pendingLeaves; ?></span><?php endif; ?></div>
                            <a href="../leaves/index.php" class="section-link">جميع الإجازات <i class="bi bi-arrow-left"></i></a>
                        </div>
                        <?php if (empty($pendingList)): ?>
                        <div class="empty-msg"><i class="bi bi-check-circle"></i><p>لا توجد طلبات معلقة</p></div>
                        <?php else: ?>
                        <?php foreach ($pendingList as $l): ?>
                        <div class="leave-item">
                            <div class="leave-info">
                                <div class="leave-icon pending"><i class="bi bi-hourglass-split"></i></div>
                                <div class="leave-details">
                                    <div class="leave-name"><?php echo htmlspecialchars($l['full_name']); ?></div>
                                    <div class="leave-reason"><?php echo htmlspecialchars($l['reason']??'إجازة'); ?> — <?php echo $leaveTypes[$l['leave_type']??'other']??'أخرى'; ?></div>
                                    <div class="leave-dates"><i class="bi bi-calendar3"></i> <?php echo date('d/m/Y',strtotime($l['start_date'])); ?> — <?php echo date('d/m/Y',strtotime($l['end_date'])); ?></div>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;flex-wrap:wrap">
                                <div class="leave-actions">
                                    <form method="POST" action="../leaves/action.php" style="display:inline"><input type="hidden" name="id" value="<?php echo $l['id']; ?>"><input type="hidden" name="action" value="approve"><button type="submit" class="la-btn la-approve"><i class="bi bi-check-lg"></i> قبول</button></form>
                                    <form method="POST" action="../leaves/action.php" style="display:inline"><input type="hidden" name="id" value="<?php echo $l['id']; ?>"><input type="hidden" name="action" value="reject"><button type="submit" class="la-btn la-reject"><i class="bi bi-x-lg"></i> رفض</button></form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- النشاطات -->
                    <div class="section">
                        <div class="section-header">
                            <div class="section-title"><i class="bi bi-activity" style="color:#6366f1"></i> آخر النشاطات</div>
                        </div>
                        <?php if (empty($recentActs)): ?>
                        <div class="empty-msg"><i class="bi bi-activity"></i><p>لا توجد نشاطات</p></div>
                        <?php else: ?>
                        <?php foreach ($recentActs as $a): ?>
                        <div class="act-item">
                            <div class="act-right">
                                <span class="act-name"><?php echo getUserName($a['user_id']); ?></span>
                                <span class="act-action"><?php echo htmlspecialchars($a['action']); ?></span>
                                <span class="act-mod"><?php echo $a['module']??'عام'; ?></span>
                            </div>
                            <span class="act-time"><?php echo formatDate($a['created_at']); ?></span>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>


                    <?php else: ?>
                    <!-- =============== لوحة المدير =============== -->

                    <div class="stats-grid">
                        <?php if ($totalEmp > 0): ?>
                        <div class="stat-card sc-blue"><div class="stat-icon"><i class="bi bi-people"></i></div><div class="stat-num"><?php echo $totalEmp; ?></div><div class="stat-label">الموظفين النشطين</div></div>
                        <?php endif; ?>
                        <?php if ($totalSup > 0): ?>
                        <div class="stat-card sc-purple"><div class="stat-icon"><i class="bi bi-shield-check"></i></div><div class="stat-num"><?php echo $totalSup; ?></div><div class="stat-label">المشرفين النشطين</div></div>
                        <?php endif; ?>
                        <div class="stat-card sc-indigo"><div class="stat-icon"><i class="bi bi-clock-history"></i></div><div class="stat-num"><?php echo $todayAssign; ?></div><div class="stat-label">تسجيلات اليوم</div></div>
                        <div class="stat-card sc-orange"><div class="stat-icon"><i class="bi bi-hourglass-split"></i></div><div class="stat-num"><?php echo $pendingLeaves; ?></div><div class="stat-label">إجازات معلقة</div></div>
                    </div>
                    <div class="stats-2">
                        <div class="stat-card sc-green"><div class="stat-icon"><i class="bi bi-check-circle"></i></div><div class="stat-num"><?php echo $stats['present']??0; ?></div><div class="stat-label">حاضر اليوم</div></div>
                        <div class="stat-card sc-red"><div class="stat-icon"><i class="bi bi-x-circle"></i></div><div class="stat-num"><?php echo $stats['absent']??0; ?></div><div class="stat-label">غائب اليوم</div></div>
                    </div>

                    <div class="section">
                        <div class="section-header">
                            <div class="section-title"><i class="bi bi-calendar2-week" style="color:#2563eb"></i> شفتات اليوم</div>
                        </div>
                        <div class="shifts-grid">
                            <?php foreach ($todayShifts as $shift): ?>
                            <div class="shift-card">
                                <div class="shift-card-body">
                                    <div class="shift-card-header">
                                        <div>
                                            <div class="shift-card-label"><?php echo htmlspecialchars($shift['shift_name']); ?></div>
                                            <div class="shift-card-subtitle"><?php echo $typesAr[$shift['shift_type'] ?? 'morning'] ?? ($shift['shift_type'] ?? 'morning'); ?></div>
                                        </div>
                                        <div class="shift-time-badge" style="background:<?php echo $shift['color'] ?? '#2563eb'; ?>22;color:<?php echo $shift['color'] ?? '#2563eb'; ?>;border:1px solid <?php echo $shift['color'] ?? '#2563eb'; ?>">
                                            <?php echo date('h:i A', strtotime($shift['start_time'])); ?> — <?php echo date('h:i A', strtotime($shift['end_time'])); ?>
                                        </div>
                                    </div>
                                    <div class="shift-card-info">
                                        <div class="shift-info-item"><span class="shift-info-title">السعة</span><span class="shift-info-value"><?php echo (int)($shift['cnt'] ?? 0); ?> / <?php echo (int)($shift['capacity'] ?? 5); ?></span></div>
                                        <div class="shift-info-item"><span class="shift-info-title">المسجلين</span><span class="shift-info-value"><?php echo count($shift['registered_employees'] ?? []); ?></span></div>
                                    </div>
                                    <div class="shift-card-actions">
                                        <button type="button" class="btn-view-members" data-bs-toggle="modal" data-bs-target="#shiftMembersModal-<?php echo $shift['id']; ?>">
                                            <i class="bi bi-people-fill"></i> موظفين انضموا إلى الشفت
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="modal fade" id="shiftMembersModal-<?php echo $shift['id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content" style="border-radius:16px">
                                        <div class="modal-header">
                                            <h5 class="modal-title">المسجلون في <?php echo htmlspecialchars($shift['shift_name']); ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <?php if (!empty($shift['registered_employees'])): ?>
                                                <div class="member-list">
                                                    <?php foreach ($shift['registered_employees'] as $member): ?>
                                                        <div class="member-item">
                                                            <div>
                                                                <div class="member-name"><?php echo htmlspecialchars($member['full_name'] ?? 'غير معروف'); ?></div>
                                                                <?php if (!empty($member['phone'])): ?><div class="member-meta"><?php echo htmlspecialchars($member['phone']); ?></div><?php endif; ?>
                                                            </div>
                                                            <span class="member-tag">مسجل</span>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="empty-msg"><i class="bi bi-person-x"></i><p>لا يوجد موظفون مسجلون بعد</p></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- طلبات الإجازات -->
                    <div class="section">
                        <div class="section-header">
                            <div class="section-title"><i class="bi bi-hourglass-split" style="color:#f59e0b"></i> طلبات الإجازات المعلقة <?php if ($pendingLeaves > 0): ?><span class="section-badge"><?php echo $pendingLeaves; ?></span><?php endif; ?></div>
                            <a href="../leaves/index.php" class="section-link">جميع الإجازات <i class="bi bi-arrow-left"></i></a>
                        </div>
                        <?php if (empty($pendingList)): ?>
                        <div class="empty-msg"><i class="bi bi-check-circle"></i><p>لا توجد طلبات معلقة</p></div>
                        <?php else: ?>
                        <?php foreach ($pendingList as $l): ?>
                        <div class="leave-item">
                            <div class="leave-info">
                                <div class="leave-icon pending"><i class="bi bi-hourglass-split"></i></div>
                                <div class="leave-details">
                                    <div class="leave-name"><?php echo htmlspecialchars($l['full_name']); ?></div>
                                    <div class="leave-reason"><?php echo htmlspecialchars($l['reason']??'إجازة'); ?> — <?php echo $leaveTypes[$l['leave_type']??'other']??'أخرى'; ?></div>
                                    <div class="leave-dates"><i class="bi bi-calendar3"></i> <?php echo date('d/m/Y',strtotime($l['start_date'])); ?> — <?php echo date('d/m/Y',strtotime($l['end_date'])); ?></div>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;flex-wrap:wrap">
                                <div class="leave-actions">
                                    <form method="POST" action="../leaves/action.php" style="display:inline"><input type="hidden" name="id" value="<?php echo $l['id']; ?>"><input type="hidden" name="action" value="approve"><button type="submit" class="la-btn la-approve"><i class="bi bi-check-lg"></i> قبول</button></form>
                                    <form method="POST" action="../leaves/action.php" style="display:inline"><input type="hidden" name="id" value="<?php echo $l['id']; ?>"><input type="hidden" name="action" value="reject"><button type="submit" class="la-btn la-reject"><i class="bi bi-x-lg"></i> رفض</button></form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- النشاطات -->
                    <div class="section">
                        <div class="section-header">
                            <div class="section-title"><i class="bi bi-activity" style="color:#6366f1"></i> آخر النشاطات</div>
                            <a href="../activity/log.php" class="section-link">سجل النشاطات <i class="bi bi-arrow-left"></i></a>
                        </div>
                        <?php if (empty($recentActs)): ?>
                        <div class="empty-msg"><i class="bi bi-activity"></i><p>لا توجد نشاطات</p></div>
                        <?php else: ?>
                        <?php foreach ($recentActs as $a): ?>
                        <div class="act-item">
                            <div class="act-right">
                                <span class="act-name"><?php echo getUserName($a['user_id']); ?></span>
                                <span class="act-action"><?php echo htmlspecialchars($a['action']); ?></span>
                                <span class="act-mod"><?php echo $a['module']??'عام'; ?></span>
                            </div>
                            <span class="act-time"><?php echo formatDate($a['created_at']); ?></span>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php endif; ?>

                </div>
            </div>
            <?php include '../includes/footer.php'; ?>

            <!-- مودال طلب إجازة (موظف فقط) -->
            <?php if ($role === 'employee'): ?>
            <div class="modal fade" id="leaveModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="border-radius:16px">
                        <div class="modal-header">
                            <h5 class="modal-title">طلب إجازة جديد</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="../leaves/add.php" method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="employee_id" value="<?php echo htmlspecialchars($employee['id'] ?? ''); ?>">
                                <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                                <div class="mb-field"><label class="form-label">تاريخ البداية</label><input type="date" name="start_date" class="form-control" required></div>
                                <div class="mb-field"><label class="form-label">تاريخ النهاية</label><input type="date" name="end_date" class="form-control" required></div>
                                <div class="mb-field"><label class="form-label">نوع الإجازة</label>
                                    <select name="leave_type" class="form-select">
                                        <option value="sick">إجازة مرضية</option>
                                        <option value="annual">إجازة سنوية</option>
                                        <option value="emergency">إجازة طارئة</option>
                                        <option value="other">أخرى</option>
                                    </select>
                                </div>
                                <div><label class="form-label">السبب</label><textarea name="reason" class="form-textarea" placeholder="اكتب سبب الإجازة..." required></textarea></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn-light" data-bs-dismiss="modal">إلغاء</button>
                                <button type="submit" class="btn-primary">إرسال الطلب</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php if (!empty($onLeave) && !empty($currentLeave)): ?>
    <script>
        window.addEventListener('load', function(){
            var el = document.getElementById('leaveActiveModal');
            if (!el) return;
            try { var m = new bootstrap.Modal(el); m.show(); } catch(e) { console.error(e); }
        });
    </script>
    <?php endif; ?>
</body>
</html>