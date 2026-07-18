<?php
// shifts/index.php
require_once '../includes/functions.php';
checkPermission('supervisor');
ensureShiftOpenColumn();

// الحصول على عدد المسجلين لكل شيفت اليوم
 $assignmentCounts = [];
 $today = date('Y-m-d');
 $assignmentStmt = $pdo->prepare("SELECT shift_id, COUNT(*) AS total FROM shift_assignments WHERE shift_date = ? GROUP BY shift_id");
 $assignmentStmt->execute([$today]);
foreach ($assignmentStmt->fetchAll() as $row) {
    $assignmentCounts[$row['shift_id']] = $row['total'];
}

// الحصول على قائمة الشيفتات
 $stmt = $pdo->query("SELECT * FROM shifts ORDER BY created_at DESC");
 $shifts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الشيفتات - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .shift-cards{display:grid;gap:18px}
        .shift-card{background:#fff;border:1px solid #e5e7eb;border-radius:24px;padding:22px;display:grid;grid-template-columns:1fr auto;gap:20px;align-items:center;box-shadow:0 18px 40px rgba(15,23,42,.06)}
        .shift-card-main{display:grid;gap:16px}
        .shift-card-top{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}
        .shift-card-title{font-size:1.2rem;font-weight:900;color:#0f1724}
        .shift-card-time{font-size:14px;color:#475569}
        .shift-card-badges{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
        .shift-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:999px;font-size:12px;font-weight:800}
        .shift-badge.type{background:#eef2ff;color:#1e3a8a}
        .shift-badge.line1{background:#dbeafe;color:#1d4ed8}
        .shift-badge.line2{background:#fce7f3;color:#be185d}
        .shift-badge.both{background:#dcfce7;color:#166534}
        .shift-card-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .shift-card-info{display:flex;flex-direction:column;gap:4px;font-size:13px;color:#475569}
        .shift-card-info strong{color:#0f1724}
        .shift-card-actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end}
        .shift-card-actions .btn{min-width:110px}

        @media(max-width:768px){
            .shift-card{grid-template-columns:1fr}
            .shift-card-actions{justify-content:flex-start}
            .shift-card{padding:18px}
            .shift-card-info-grid{grid-template-columns:1fr 1fr;gap:10px}
            .shift-card-top{flex-direction:column;align-items:flex-start;gap:10px}
            .shift-card-badges{width:100%}
            .shift-card-actions .btn{min-width:0;flex:1;justify-content:center}
            .shift-card-actions{gap:8px}
        }

        @media(max-width:576px){
            .shift-card{padding:14px;border-radius:18px;gap:14px}
            .shift-card-info-grid{grid-template-columns:1fr;gap:10px}
            .shift-card-title{font-size:1.05rem}
            .shift-badge{font-size:11px;padding:5px 10px}
            .shift-card-actions{flex-direction:row;flex-wrap:wrap}
            .shift-card-actions .btn{font-size:12px;padding:6px 10px}
        }

        @media(max-width:400px){
            .shift-card{padding:12px;border-radius:14px}
            .shift-card-actions{flex-direction:column}
            .shift-card-actions .btn{width:100%}
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-content full-width">
            <?php include '../includes/header.php'; ?>
            <div class="container-fluid p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">إدارة الشيفتات</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addShiftModal">
                        <i class="bi bi-plus-circle"></i> إضافة شيفت
                    </button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="shift-cards">
                            <?php foreach ($shifts as $shift): ?>
                            <div class="shift-card">
                                <div class="shift-card-main">
                                    <div class="shift-card-top">
                                        <div>
                                            <div class="shift-card-title"><?php echo htmlspecialchars($shift['shift_name']); ?></div>
                                            <div class="shift-card-time"><?php echo date('h:i A', strtotime($shift['start_time'])); ?> - <?php echo date('h:i A', strtotime($shift['end_time'])); ?></div>
                                        </div>
                                        <div class="shift-card-badges">
                                            <span class="shift-badge type"><?php 
                                                $types = [
                                                    'morning' => 'صباحي',
                                                    'evening' => 'مسائي',
                                                    'night' => 'ليلي',
                                                    'flexible' => 'مرن'
                                                ];
                                                echo $types[$shift['shift_type']] ?? $shift['shift_type'];
                                            ?></span>
                                            <span class="shift-badge <?php echo $shift['line'] == 'both' ? 'both' : 'line' . substr($shift['line'], -1); ?>"><?php echo $shift['line'] == 'both' ? 'Line 1/2' : strtoupper($shift['line']); ?></span>
                                        </div>
                                    </div>
                                    <?php
                                        $weekDays = ['Sunday' => 'الأحد','Monday' => 'الإثنين','Tuesday' => 'الثلاثاء','Wednesday' => 'الأربعاء','Thursday' => 'الخميس','Friday' => 'الجمعة','Saturday' => 'السبت'];
                                        $selectedDays = array_filter(array_map('trim', explode(',', $shift['days_off'] ?? '')));
                                        $dayLabels = array_map(function($day) use ($weekDays) { return $weekDays[$day] ?? $day; }, $selectedDays);
                                        $daysText = $dayLabels ? implode(', ', $dayLabels) : 'غير محدد';
                                        $today = date('l');
                                        $availableToday = in_array($today, $selectedDays);
                                        $isOpen = isset($shift['is_open']) ? (bool)$shift['is_open'] : true;
                                        $statusTitle = !$isOpen ? 'مغلق' : ($availableToday ? 'متاح للتسجيل' : 'غير متاح اليوم');
                                        $statusClass = !$isOpen ? 'bg-danger text-white' : ($availableToday ? 'bg-success text-white' : 'bg-secondary text-white');
                                        $registeredCount = $assignmentCounts[$shift['id']] ?? 0;
                                    ?>
                                    <div class="shift-card-info-grid">
                                        <div class="shift-card-info">
                                            <strong>السعة</strong>
                                            <span><?php echo htmlspecialchars($shift['capacity']); ?> موظفين</span>
                                        </div>
                                        <div class="shift-card-info">
                                            <strong>أيام الشيفت</strong>
                                            <span><?php echo htmlspecialchars($daysText); ?></span>
                                        </div>
                                        <div class="shift-card-info">
                                            <strong>مسجلين اليوم</strong>
                                            <span><?php echo $registeredCount; ?> موظف<?php echo $registeredCount === 1 ? '' : 'ين'; ?></span>
                                        </div>
                                        <div class="shift-card-info">
                                            <strong>حالة التسجيل</strong>
                                            <span class="badge <?php echo $statusClass; ?> py-2 px-3"><?php echo $statusTitle; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="shift-card-actions">
                                    <button type="button" class="btn btn-sm btn-warning btn-card" data-bs-toggle="modal" data-bs-target="#editShiftModal<?php echo $shift['id']; ?>">
                                        <i class="bi bi-pencil"></i> تعديل
                                    </button>
                                    <button class="btn btn-sm btn-<?php echo $isOpen ? 'secondary' : 'success'; ?> btn-card" onclick="toggleShiftStatus(<?php echo $shift['id']; ?>, '<?php echo $isOpen ? 'close' : 'open'; ?>')">
                                        <i class="bi bi-power"></i> <?php echo $isOpen ? 'إغلاق' : 'فتح'; ?>
                                    </button>
                                    <button class="btn btn-sm btn-danger btn-card" onclick="deleteShift(<?php echo $shift['id']; ?>)">
                                        <i class="bi bi-trash"></i> حذف
                                    </button>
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

    <!-- Modal إضافة شيفت -->
    <div class="modal fade" id="addShiftModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة شيفت جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="add.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">اسم الشيفت</label>
                            <input type="text" name="shift_name" class="form-control" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">وقت البداية</label>
                                <input type="time" name="start_time" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">وقت النهاية</label>
                                <input type="time" name="end_time" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">نوع الشيفت</label>
                            <select name="shift_type" class="form-control">
                                <option value="morning">صباحي</option>
                                <option value="evening">مسائي</option>
                                <option value="night">ليلي</option>
                                <option value="flexible">مرن</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">التصنيف</label>
                            <select name="line" class="form-control">
                                <option value="line1">Line 1</option>
                                <option value="line2">Line 2</option>
                                <option value="both">كلاهما</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الحد الأقصى لعدد الموظفين</label>
                            <input type="number" name="capacity" class="form-control" min="1" value="5" required>
                        </div>
                        <div class="mb-3 days-checkbox-group">
                            <label class="form-label">الأيام</label>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <div class="form-check mb-0">
                                    <input class="form-check-input days-all-checkbox" type="checkbox" id="days_off_all_add" checked onchange="toggleAllDays(this)">
                                    <label class="form-check-label" for="days_off_all_add">الكل</label>
                                </div>
                            </div>
                            <div class="row gx-2 gy-2">
                                <?php $weekDays = ['Sunday' => 'الأحد','Monday' => 'الإثنين','Tuesday' => 'الثلاثاء','Wednesday' => 'الأربعاء','Thursday' => 'الخميس','Friday' => 'الجمعة','Saturday' => 'السبت']; ?>
                                <?php foreach ($weekDays as $dayValue => $dayLabel): ?>
                                    <div class="col-6 col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input days-off-checkbox" type="checkbox" name="days_off[]" value="<?php echo $dayValue; ?>" id="days_off_add_<?php echo $dayValue; ?>" checked onchange="updateDaysAllState(this)">
                                            <label class="form-check-label" for="days_off_add_<?php echo $dayValue; ?>"><?php echo $dayLabel; ?></label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">بداية التسجيل</label>
                                <input type="time" name="reg_open_time" class="form-control" value="07:00">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">نهاية التسجيل</label>
                                <input type="time" name="reg_close_time" class="form-control" value="09:00">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">اللون</label>
                            <input type="color" name="color" class="form-control form-control-color" value="#2563eb" title="اختر اللون">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">حفظ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php foreach ($shifts as $shift): ?>
    <div class="modal fade" id="editShiftModal<?php echo $shift['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل الشيفت</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="edit.php?id=<?php echo $shift['id']; ?>" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">اسم الشيفت</label>
                            <input type="text" name="shift_name" class="form-control" value="<?php echo htmlspecialchars($shift['shift_name']); ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">وقت البداية</label>
                                <input type="time" name="start_time" class="form-control" value="<?php echo $shift['start_time']; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">وقت النهاية</label>
                                <input type="time" name="end_time" class="form-control" value="<?php echo $shift['end_time']; ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">نوع الشيفت</label>
                            <select name="shift_type" class="form-control">
                                <option value="morning" <?php echo $shift['shift_type'] == 'morning' ? 'selected' : ''; ?>>صباحي</option>
                                <option value="evening" <?php echo $shift['shift_type'] == 'evening' ? 'selected' : ''; ?>>مسائي</option>
                                <option value="night" <?php echo $shift['shift_type'] == 'night' ? 'selected' : ''; ?>>ليلي</option>
                                <option value="flexible" <?php echo $shift['shift_type'] == 'flexible' ? 'selected' : ''; ?>>مرن</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">التصنيف</label>
                            <select name="line" class="form-control">
                                <option value="line1" <?php echo $shift['line'] == 'line1' ? 'selected' : ''; ?>>Line 1</option>
                                <option value="line2" <?php echo $shift['line'] == 'line2' ? 'selected' : ''; ?>>Line 2</option>
                                <option value="both" <?php echo $shift['line'] == 'both' ? 'selected' : ''; ?>>كلاهما</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الحد الأقصى لعدد الموظفين</label>
                            <input type="number" name="capacity" class="form-control" min="1" value="<?php echo htmlspecialchars($shift['capacity'] ?? 5); ?>" required>
                        </div>
                        <div class="mb-3 days-checkbox-group">
                            <label class="form-label">الأيام</label>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <div class="form-check mb-0">
                                    <input class="form-check-input days-all-checkbox" type="checkbox" id="days_off_all_<?php echo $shift['id']; ?>"<?php
                                        $savedDays = array_filter(array_map('trim', explode(',', $shift['days_off'] ?? '')));
                                        $allSelected = count(array_diff(['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'], $savedDays)) === 0;
                                        echo $allSelected ? ' checked' : '';
                                    ?> onchange="toggleAllDays(this)">
                                    <label class="form-check-label" for="days_off_all_<?php echo $shift['id']; ?>">الكل</label>
                                </div>
                            </div>
                            <div class="row gx-2 gy-2">
                                <?php $weekDays = ['Sunday' => 'الأحد','Monday' => 'الإثنين','Tuesday' => 'الثلاثاء','Wednesday' => 'الأربعاء','Thursday' => 'الخميس','Friday' => 'الجمعة','Saturday' => 'السبت']; ?>
                                <?php foreach ($weekDays as $dayValue => $dayLabel): ?>
                                    <div class="col-6 col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input days-off-checkbox" type="checkbox" name="days_off[]" value="<?php echo $dayValue; ?>" id="days_off_<?php echo $shift['id']; ?>_<?php echo $dayValue; ?>"<?php echo in_array($dayValue, $savedDays) ? ' checked' : ''; ?> onchange="updateDaysAllState(this)">
                                            <label class="form-check-label" for="days_off_<?php echo $shift['id']; ?>_<?php echo $dayValue; ?>"><?php echo $dayLabel; ?></label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">بداية التسجيل</label>
                                <input type="time" name="reg_open_time" class="form-control" value="<?php echo htmlspecialchars($shift['reg_open_time'] ?? '07:00'); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">نهاية التسجيل</label>
                                <input type="time" name="reg_close_time" class="form-control" value="<?php echo htmlspecialchars($shift['reg_close_time'] ?? '09:00'); ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">اللون</label>
                            <input type="color" name="color" class="form-control form-control-color" value="<?php echo htmlspecialchars($shift['color'] ?? '#2563eb'); ?>" title="اختر اللون">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">حفظ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteShift(id) {
            if (confirm('هل أنت متأكد من حذف هذا الشيفت؟')) {
                window.location.href = `delete.php?id=${id}`;
            }
        }

        function toggleShiftStatus(id, action) {
            const label = action === 'close' ? 'إغلاق' : 'فتح';
            if (confirm(`هل تريد ${label} هذا الشيفت؟`)) {
                window.location.href = `toggle.php?id=${id}&action=${action}`;
            }
        }

        function toggleAllDays(source) {
            const group = source.closest('.days-checkbox-group');
            if (!group) return;
            const checked = source.checked;
            group.querySelectorAll('.days-off-checkbox').forEach(cb => cb.checked = checked);
        }

        function updateDaysAllState(source) {
            const group = source.closest('.days-checkbox-group');
            if (!group) return;
            const allBox = group.querySelector('.days-all-checkbox');
            const checkboxes = Array.from(group.querySelectorAll('.days-off-checkbox'));
            if (!allBox || !checkboxes.length) return;
            allBox.checked = checkboxes.every(cb => cb.checked);
        }
    </script>
</body>
</html>