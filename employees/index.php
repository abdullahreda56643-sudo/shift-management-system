<?php
// employees/index.php
require_once '../includes/functions.php';
checkPermission('supervisor');

 $q = isset($_GET['q']) ? trim($_GET['q']) : '';
 $statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
 $lineFilter = isset($_GET['line']) ? $_GET['line'] : 'all';

 $where = [];
 $params = [];
if ($q !== '') {
    $searchTerm = '%' . $q . '%';
    $where[] = "(u.full_name LIKE ? OR u.phone LIKE ? OR e.employee_code LIKE ? OR u.email LIKE ?)";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (in_array($statusFilter, ['active', 'inactive', 'on_leave'], true)) {
    $where[] = 'e.status = ?';
    $params[] = $statusFilter;
}

if (in_array($lineFilter, ['1', '2', 'both'], true)) {
    if ($lineFilter === '1') {
        $where[] = 'e.line1 = 1';
    } elseif ($lineFilter === '2') {
        $where[] = 'e.line2 = 1';
    } else {
        $where[] = '(e.line1 = 1 OR e.line2 = 1)';
    }
}

 $sql = "SELECT e.*, u.full_name, u.email, u.phone, u.password_text FROM employees e JOIN users u ON e.user_id = u.id";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
 $sql .= ' ORDER BY e.created_at DESC';

 $stmt = $pdo->prepare($sql);
 $stmt->execute($params);
 $employees = $stmt->fetchAll();
// قائمة الشيفتات العامة لاستخدامها في واجهة النقل
$shifts = $pdo->query("SELECT * FROM shifts ORDER BY start_time ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الموظفين - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;900&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Tajawal',sans-serif;background:#f0f2f5;color:#0f1724;min-height:100vh}

        .page-container{max-width:960px;margin:0 auto;padding:28px 16px}

        /* رأس الصفحة */
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:22px;flex-wrap:wrap;gap:12px}
        .page-header-right{display:flex;align-items:center;gap:12px}
        .page-title{font-size:24px;font-weight:900;color:#111827;margin:0}
        .page-count{background:#eef2ff;color:#4338ca;font-size:12px;font-weight:700;padding:6px 14px;border-radius:999px}
        .page-header-left{display:flex;gap:8px}
        .btn-modern{transition:all .2s ease;border:none;cursor:pointer;font-family:'Tajawal',sans-serif;font-weight:700;font-size:13px;display:inline-flex;align-items:center;gap:6px}
        .btn-modern:active{transform:scale(.96)}
        .btn-add{background:#111827;color:#fff;border-radius:12px;padding:10px 20px}
        .btn-add:hover{background:#1e293b}

        /* ===== الفلتر المتجاوب ===== */
        .filter-box{
            background:#ffffff;
            border:1px solid #e5e7eb;
            border-radius:18px;
            padding:20px;
            margin-bottom:22px;
            box-shadow:0 4px 20px rgba(15,23,42,.04);
        }
        .filter-box-title{
            display:flex;
            align-items:center;
            gap:8px;
            font-size:13px;
            font-weight:800;
            color:#475569;
            margin-bottom:14px;
            padding-bottom:10px;
            border-bottom:1px solid #f1f5f9;
        }
        .filter-box-title i{color:#6366f1;font-size:14px}

        /* الشبكة: 4 أعمدة على الشاشات الكبيرة */
        .filter-grid{
            display:grid;
            grid-template-columns:1.5fr .9fr .8fr auto;
            gap:12px;
            align-items:flex-end;
        }

        .filter-field label{
            display:block;
            font-size:11px;
            font-weight:700;
            color:#64748b;
            margin-bottom:5px;
            letter-spacing:.02em;
        }
        .filter-field input,
        .filter-field select{
            width:100%;
            height:42px;
            border:1.5px solid #e2e8f0;
            border-radius:10px;
            padding:0 14px;
            font-family:'Tajawal',sans-serif;
            font-size:13px;
            font-weight:600;
            color:#1e293b;
            background:#fff;
            transition:border-color .15s ease,box-shadow .15s ease;
            outline:none;
            appearance:none;
            -webkit-appearance:none;
        }
        .filter-field select{
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat:no-repeat;
            background-position:left 12px center;
            padding-left:32px;
        }
        .filter-field input:focus,
        .filter-field select:focus{
            border-color:#818cf8;
            box-shadow:0 0 0 3px rgba(99,102,241,.08);
        }
        .filter-field input::placeholder{color:#94a3b8;font-weight:500}

        /* أزرار الفلتر */
        .filter-actions{
            display:flex;
            align-items:center;
            gap:6px;
            height:42px;
        }
        .filter-actions button,
        .filter-actions .btn-clear{
            height:42px;
            border:none;
            border-radius:10px;
            padding:0 16px;
            font-weight:700;
            font-family:'Tajawal',sans-serif;
            font-size:13px;
            cursor:pointer;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:5px;
            white-space:nowrap;
            transition:all .15s ease;
        }
        .filter-actions button{background:#111827;color:#fff}
        .filter-actions button:hover{background:#1e293b}
        .filter-actions button:active{transform:scale(.96)}
        .btn-clear{background:#f1f5f9;color:#475569;text-decoration:none}
        .btn-clear:hover{background:#e2e8f0;color:#1e293b}
        .btn-clear:active{transform:scale(.96)}

        /* ملخص الفلتر */
        .filter-summary{
            margin-top:14px;
            padding:10px 14px;
            background:#f8fafc;
            border-radius:10px;
            font-size:12px;
            font-weight:600;
            color:#475569;
            display:flex;
            align-items:center;
            gap:8px;
            line-height:1.6;
        }
        .filter-summary i{color:#6366f1;font-size:13px;flex-shrink:0}

        /* === تجاوب الفلتر === */

        /* تابلت كبير */
        @media(max-width:900px){
            .filter-grid{
                grid-template-columns:1fr 1fr;
            }
            .filter-grid .filter-field:nth-child(1){
                grid-column:1 / -1;
            }
            .filter-actions{
                grid-column:1 / -1;
                justify-content:flex-start;
            }
        }

        /* تابلت صغير */
        @media(max-width:600px){
            .filter-box{padding:16px}
            .filter-grid{
                grid-template-columns:1fr 1fr;
                gap:10px;
            }
            .filter-grid .filter-field:nth-child(1){
                grid-column:1 / -1;
            }
            .filter-actions{
                grid-column:1 / -1;
                justify-content:stretch;
            }
            .filter-actions button,
            .filter-actions .btn-clear{
                flex:1;
                height:44px;
                font-size:14px;
            }
        }

        /* موبايل صغير */
        @media(max-width:380px){
            .filter-grid{
                grid-template-columns:1fr;
                gap:10px;
            }
            .filter-grid .filter-field:nth-child(1){
                grid-column:auto;
            }
            .filter-actions{
                grid-column:auto;
            }
        }

        /* قائمة البطاقات */
        .employee-list{display:flex;flex-direction:column;gap:14px}

        /* بطاقة الموظف */
        .employee-card{
            background:#fff;
            border-radius:18px;
            border:1px solid #e8eaed;
            overflow:hidden;
            transition:box-shadow .25s ease,transform .25s ease;
        }
        .employee-card:hover{box-shadow:0 8px 30px rgba(15,23,42,.06);transform:translateY(-2px)}

        /* الصف العلوي */
        .card-top{
            display:flex;
            align-items:center;
            justify-content:space-between;
            padding:20px 24px 0;
            gap:16px;
        }
        .card-identity{display:flex;align-items:center;gap:14px;min-width:0}
        .card-avatar{
            width:52px;height:52px;min-width:52px;
            border-radius:14px;
            background:linear-gradient(135deg,#6366f1,#8b5cf6);
            color:#fff;
            display:flex;align-items:center;justify-content:center;
            font-size:20px;font-weight:900;
            box-shadow:0 4px 12px rgba(99,102,241,.25);
        }
        .card-name-block{min-width:0}
        .card-name{font-size:17px;font-weight:900;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.3}
        .card-phone{font-size:13px;color:#64748b;display:flex;align-items:center;gap:6px;margin-top:2px}
        .card-phone i{font-size:12px;color:#818cf8}

        /* مؤشر الحالة */
        .status-indicator{
            display:flex;align-items:center;gap:6px;
            padding:5px 14px;border-radius:8px;
            font-size:12px;font-weight:700;
            white-space:nowrap;flex-shrink:0;
        }
        .status-indicator.active{background:#dcfce7;color:#166534}
        .status-indicator.inactive{background:#fee2e2;color:#991b1b}
        .status-indicator.on_leave{background:#fef3c7;color:#92400e}
        .status-dot{width:7px;height:7px;border-radius:50%;display:inline-block}
        .status-indicator.active .status-dot{background:#22c55e;animation:pulse-dot 1.5s infinite}
        .status-indicator.inactive .status-dot{background:#ef4444}
        .status-indicator.on_leave .status-dot{background:#f59e0b}
        @keyframes pulse-dot{0%,100%{opacity:1}50%{opacity:.35}}

        /* الفواصل */
        .card-divider{height:1px;background:#f1f3f5;margin:14px 24px 0}
        .card-divider-2{height:1px;background:#f1f3f5;margin:14px 24px 0}

        /* الصف الأوسط */
        .card-mid{display:flex;align-items:flex-start;justify-content:space-between;padding:14px 24px 0;gap:16px;flex-wrap:wrap}
        .card-badges{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .line-badge{
            display:inline-flex;align-items:center;gap:5px;
            padding:4px 12px;border-radius:8px;
            font-size:11px;font-weight:800;letter-spacing:.01em;
        }
        .line-badge.line-1{background:#dbeafe;color:#1d4ed8}
        .line-badge.line-2{background:#fce7f3;color:#be185d}
        .line-dot{width:6px;height:6px;border-radius:50%;display:inline-block}
        .line-badge.line-1 .line-dot{background:#3b82f6}
        .line-badge.line-2 .line-dot{background:#ec4899}
        .shift-badge{
            display:inline-flex;align-items:center;gap:5px;
            padding:4px 12px;border-radius:8px;
            font-size:11px;font-weight:700;background:#f3f4f6;color:#475569;
        }
        .card-info-pills{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .info-pill{
            display:inline-flex;align-items:center;gap:5px;
            padding:4px 12px;border-radius:8px;
            font-size:11px;font-weight:600;
            background:#f8fafc;color:#64748b;border:1px solid #f1f5f9;
        }
        .info-pill i{font-size:11px;color:#94a3b8}
        .info-pill strong{color:#334155;font-weight:700}

        /* الصف السفلي */
        .card-bottom{
            display:flex;align-items:center;justify-content:space-between;
            padding:14px 24px 18px;gap:16px;flex-wrap:wrap;
        }

        /* فورم الخطوط */
        .line-form{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        .line-form label{
            display:inline-flex;align-items:center;gap:6px;
            font-size:12px;font-weight:700;color:#475569;
            cursor:pointer;padding:5px 12px;border-radius:8px;
            border:1.5px solid #e5e7eb;background:#fff;
            transition:all .15s ease;user-select:none;
        }
        .line-form label:hover{border-color:#c7d2fe;background:#f5f3ff}
        .line-form input[type="checkbox"]{width:16px;height:16px;accent-color:#6366f1;cursor:pointer;margin:0}
        .line-form label:has(input:checked){border-color:#818cf8;background:#eef2ff;color:#4338ca}
        .btn-update{
            border:none;cursor:pointer;border-radius:8px;padding:6px 16px;
            font-family:'Tajawal',sans-serif;font-size:12px;font-weight:700;
            background:#111827;color:#fff;display:inline-flex;align-items:center;gap:5px;
            transition:all .15s ease;
        }
        .btn-update:hover{background:#1e293b}
        .btn-update:active{transform:scale(.95)}

        /* أزرار الإجراءات */
        .card-actions{display:flex;align-items:center;gap:6px}
        .btn-action{
            border:none;cursor:pointer;border-radius:8px;padding:7px 14px;
            font-family:'Tajawal',sans-serif;font-size:12px;font-weight:700;
            display:inline-flex;align-items:center;gap:5px;transition:all .15s ease;
        }
        .btn-action:active{transform:scale(.95)}
        .btn-edit{background:#f3f4f6;color:#374151}
        .btn-edit:hover{background:#e5e7eb;color:#111827}
        .btn-toggle{background:#fef3c7;color:#92400e}
        .btn-toggle:hover{background:#fde68a}
        .btn-delete{background:#fee2e2;color:#991b1b}
        .btn-delete:hover{background:#fecaca;color:#7f1d1d}

        /* حالة فارغة */
        .empty-state{text-align:center;padding:80px 20px;color:#9ca3af}
        .empty-state i{font-size:52px;margin-bottom:14px;display:block;opacity:.5}
        .empty-state p{font-size:15px;font-weight:600}

        /* Modal */
        .modal-content{border:none;box-shadow:0 25px 60px rgba(0,0,0,.15)}
        .modal-header{border-bottom:1px solid #f3f4f6;padding:20px 24px 16px}
        .modal-body{padding:16px 24px}
        .modal-footer{border-top:1px solid #f3f4f6;padding:12px 24px 20px}
        .modal-title{font-weight:800;font-size:18px;color:#111827}
        .form-label{font-weight:700;font-size:13px;color:#374151;margin-bottom:4px}
        .form-control,.form-select{border-radius:10px;border:1px solid #e5e7eb;padding:10px 14px;font-family:'Tajawal',sans-serif;font-size:14px}
        .form-control:focus,.form-select:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
        .btn-primary{background:#6366f1;border:none;border-radius:10px;padding:10px 24px;font-weight:700;font-size:14px;font-family:'Tajawal',sans-serif}
        .btn-primary:hover{background:#4f46e5}
        .btn-light{background:#f3f4f6;border:none;border-radius:10px;padding:10px 24px;font-weight:700;font-size:14px;color:#374151;font-family:'Tajawal',sans-serif}
        .btn-light:hover{background:#e5e7eb}
        .form-check-input:checked{background-color:#6366f1;border-color:#6366f1}

        /* تجاوب عام */
        @media(max-width:768px){
            .page-container{padding:16px 10px}
            .page-header{flex-direction:column;align-items:stretch}
            .page-header-right{justify-content:space-between}
            .page-header-left{justify-content:stretch}
            .page-header-left .btn-modern{flex:1;justify-content:center}
            .card-top,.card-mid,.card-bottom{padding-left:16px;padding-right:16px}
            .card-divider,.card-divider-2{margin-left:16px;margin-right:16px}
            .card-mid{flex-direction:column;gap:10px}
            .card-bottom{flex-direction:column;align-items:stretch;gap:12px}
            .line-form{justify-content:center}
            .card-actions{justify-content:center}
            .filter-grid{grid-template-columns:1fr !important}
            .filter-actions{width:100%}
            .filter-actions .btn-modern{width:100%;justify-content:center}
        }
        @media(max-width:480px){
            .card-actions{flex-wrap:wrap}
            .btn-action{flex:1;justify-content:center;min-width:0}
            .line-form{justify-content:center}
            .card-info-pills{justify-content:center}
            .filter-box{padding:14px}
            .filter-box-title{font-size:14px}
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="main-content full-width">
            <?php include '../includes/header.php'; ?>
            <div class="content">
                <div class="page-container">

                    <header class="page-header">
                        <div class="page-header-right">
                            <h1 class="page-title">الموظفين</h1>
                            <span class="page-count"><?php echo count($employees); ?> موظف</span>
                        </div>
                        <div class="page-header-left">
                            <button class="btn-modern btn-add" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                                <i class="bi bi-plus-lg"></i> إضافة موظف
                            </button>
                        </div>
                    </header>

                    <!-- نقل موظف بين الشيفتات -->
                    <div class="filter-box" style="margin-top:10px;background:#fffef6;border:1px solid #fbe7c6;">
                        <div class="filter-box-title"><i class="bi bi-arrow-right-left"></i> نقل موظف بين الشيفتات</div>
                        <div class="filter-grid" style="grid-template-columns:1fr 1fr 1fr auto;align-items:center;">
                            <div class="filter-field">
                                <label>اختر الموظف</label>
                                <select id="transfer_employee" class="form-select">
                                    <option value="">اختر موظفًا</option>
                                    <?php foreach ($employees as $empOpt): ?>
                                        <option value="<?php echo $empOpt['id']; ?>"><?php echo htmlspecialchars($empOpt['full_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-field">
                                <label>التسجيل المسجل فيه</label>
                                <select id="transfer_assignment" class="form-select" disabled>
                                    <option value="">اختر موظفًا أولا</option>
                                </select>
                            </div>
                            <div class="filter-field">
                                <label>الشيفت الجديد</label>
                                <select id="transfer_new_shift" class="form-select">
                                    <option value="">اختر شيفتًا جديدًا</option>
                                    <?php foreach ($shifts as $s): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['shift_name']) . ' — ' . date('h:i A', strtotime($s['start_time'])); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-actions">
                                <button id="transferBtn" class="btn-modern" style="background:#f59e0b;color:#fff;padding:10px 18px;border-radius:10px">تأكيد النقل</button>
                            </div>
                        </div>
                        <div id="transferResult" style="margin-top:10px"></div>
                    </div>

                    <!-- ===== الفلتر المتجاوب ===== -->
                    <div class="filter-box">
                        <div class="filter-box-title">
                            <i class="bi bi-funnel2"></i>
                            تصفية وبحث
                        </div>
                        <form method="GET">
                            <div class="filter-grid">
                                <div class="filter-field">
                                    <label for="q">بحث بالاسم أو الهاتف أو الكود</label>
                                    <input type="search" id="q" name="q" placeholder="اكتب للبحث..." value="<?php echo htmlspecialchars($q); ?>" autocomplete="off">
                                </div>
                                <div class="filter-field">
                                    <label for="status">الحالة</label>
                                    <select id="status" name="status">
                                        <option value="all"<?php echo $statusFilter === 'all' ? ' selected' : ''; ?>>الكل</option>
                                        <option value="active"<?php echo $statusFilter === 'active' ? ' selected' : ''; ?>>نشط</option>
                                        <option value="inactive"<?php echo $statusFilter === 'inactive' ? ' selected' : ''; ?>>متوقف</option>
                                        <option value="on_leave"<?php echo $statusFilter === 'on_leave' ? ' selected' : ''; ?>>في إجازة</option>
                                    </select>
                                </div>
                                <div class="filter-field">
                                    <label for="line">الخط</label>
                                    <select id="line" name="line">
                                        <option value="all"<?php echo $lineFilter === 'all' ? ' selected' : ''; ?>>الكل</option>
                                        <option value="1"<?php echo $lineFilter === '1' ? ' selected' : ''; ?>>Line 1</option>
                                        <option value="2"<?php echo $lineFilter === '2' ? ' selected' : ''; ?>>Line 2</option>
                                        <option value="both"<?php echo $lineFilter === 'both' ? ' selected' : ''; ?>>الخطوط</option>
                                    </select>
                                </div>
                                <div class="filter-actions">
                                    <button type="submit"><i class="bi bi-search"></i> بحث</button>
                                    <a href="index.php" class="btn-clear"><i class="bi bi-arrow-counterclockwise"></i> مسح</a>
                                </div>
                            </div>
                        </form>
                        <?php if ($q !== '' || $statusFilter !== 'all' || $lineFilter !== 'all'): ?>
                        <div class="filter-summary">
                            <i class="bi bi-info-circle-fill"></i>
                            <span>
                                <?php 
                                $parts = [];
                                if ($q !== '') $parts[] = 'بحث «' . htmlspecialchars($q) . '»';
                                if ($statusFilter !== 'all') $parts[] = 'حالة ' . ($statusFilter === 'active' ? 'نشط' : ($statusFilter === 'inactive' ? 'متوقف' : 'في إجازة'));
                                if ($lineFilter !== 'all') $parts[] = 'الخط ' . ($lineFilter === '1' ? '1' : ($lineFilter === '2' ? '2' : '1 أو 2'));
                                echo 'عرض النتائج حسب: ' . implode(' و ', $parts);
                                ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <section class="employee-list">
                        <?php if (empty($employees)): ?>
                        <div class="empty-state">
                            <i class="bi bi-people"></i>
                            <p><?php echo ($q !== '' || $statusFilter !== 'all' || $lineFilter !== 'all') ? 'لا توجد نتائج مطابقة للفلتر' : 'لا يوجد موظفين حتى الآن'; ?></p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($employees as $emp): 
                            $initial = mb_substr($emp['full_name'], 0, 1);
                            $statusClass = $emp['status'] == 'active' ? 'active' : ($emp['status'] == 'on_leave' ? 'on_leave' : 'inactive');
                            $statusText = $emp['status'] == 'active' ? 'جار التشغيل' : ($emp['status'] == 'on_leave' ? 'في إجازة' : 'متوقف');
                        ?>
                        <div class="employee-card">

                            <div class="card-top">
                                <div class="card-identity">
                                    <div class="card-avatar"><?php echo $initial; ?></div>
                                    <div class="card-name-block">
                                        <div class="card-name"><?php echo htmlspecialchars($emp['full_name']); ?></div>
                                        <div class="card-phone"><i class="bi bi-telephone-fill"></i> <?php echo htmlspecialchars($emp['phone']); ?></div>
                                    </div>
                                </div>
                                <span class="status-indicator <?php echo $statusClass; ?>">
                                    <span class="status-dot"></span>
                                    <?php echo $statusText; ?>
                                </span>
                            </div>

                            <div class="card-divider"></div>

                            <div class="card-mid">
                                <div class="card-badges">
                                    <?php if (!empty($emp['line1'])): ?><span class="line-badge line-1"><span class="line-dot"></span>Line 1</span><?php endif; ?>
                                    <?php if (!empty($emp['line2'])): ?><span class="line-badge line-2"><span class="line-dot"></span>Line 2</span><?php endif; ?>
                                    <span class="shift-badge"><i class="bi bi-clock" style="font-size:10px"></i> <?php echo htmlspecialchars($emp['max_shifts_per_day'] ?? 1); ?> شيفت</span>
                                </div>
                                <div class="card-info-pills">
                                    <span class="info-pill"><i class="bi bi-upc-scan"></i> <strong><?php echo htmlspecialchars($emp['employee_code']); ?></strong></span>
                                    <span class="info-pill"><i class="bi bi-key-fill"></i> <strong><?php echo htmlspecialchars($emp['password_text'] ?? '—'); ?></strong></span>
                                </div>
                            </div>

                            <div class="card-divider-2"></div>

                            <div class="card-bottom">
                                <form action="update_line.php?id=<?php echo $emp['id']; ?>" method="POST" class="line-form">
                                    <label>
                                        <input type="checkbox" name="line1" value="1" <?php echo !empty($emp['line1']) ? 'checked' : ''; ?>>
                                        Line 1
                                    </label>
                                    <label>
                                        <input type="checkbox" name="line2" value="1" <?php echo !empty($emp['line2']) ? 'checked' : ''; ?>>
                                        Line 2
                                    </label>
                                    <button type="submit" class="btn-update">
                                        <i class="bi bi-arrow-repeat"></i> تحديث
                                    </button>
                                </form>

                                <div class="card-actions">
                                    <button class="btn-action btn-edit" data-bs-toggle="modal" data-bs-target="#editEmployeeModal<?php echo $emp['id']; ?>">
                                        <i class="bi bi-pencil-square"></i> تعديل
                                    </button>
                                    <button class="btn-action btn-toggle" onclick="toggleStatus(<?php echo $emp['id']; ?>, '<?php echo $emp['status']; ?>')">
                                        <i class="bi bi-pause-circle"></i> إغلاق
                                    </button>
                                    <button class="btn-action btn-delete" onclick="deleteEmployee(<?php echo $emp['id']; ?>)">
                                        <i class="bi bi-trash3"></i> حذف
                                    </button>
                                </div>
                            </div>

                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </section>

                </div>
            </div>
            <?php include '../includes/footer.php'; ?>

            <!-- Modal إضافة موظف -->
            <div class="modal fade" id="addEmployeeModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="border-radius:16px">
                        <div class="modal-header">
                            <h5 class="modal-title">إضافة موظف جديد</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="add.php" method="POST">
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">الاسم الكامل</label>
                                    <input type="text" name="full_name" class="form-control" placeholder="أدخل اسم الموظف" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">رقم الجوال</label>
                                    <input type="text" name="phone" class="form-control" placeholder="05xxxxxxxx" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">كلمة المرور</label>
                                    <input type="password" name="password" class="form-control" placeholder="أدخل كلمة المرور" required>
                                </div>
                                <div class="mb-3 d-flex gap-4 align-items-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="addLine1" name="line1" value="1">
                                        <label class="form-check-label" for="addLine1" style="font-weight:600;font-size:13px">Line 1</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="addLine2" name="line2" value="1">
                                        <label class="form-check-label" for="addLine2" style="font-weight:600;font-size:13px">Line 2</label>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">الحد الأقصى للشيفتات في اليوم</label>
                                    <select name="max_shifts_per_day" class="form-select">
                                        <option value="1">1 شيفت</option>
                                        <option value="2">2 شيفت</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn-light" data-bs-dismiss="modal">إلغاء</button>
                                <button type="submit" class="btn-primary">إضافة الموظف</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <?php foreach ($employees as $emp): ?>
            <div class="modal fade" id="editEmployeeModal<?php echo $emp['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="border-radius:16px">
                        <div class="modal-header">
                            <h5 class="modal-title">تعديل بيانات الموظف</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="edit.php?id=<?php echo $emp['id']; ?>" method="POST">
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">الاسم الكامل</label>
                                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($emp['full_name']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">رقم الجوال</label>
                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($emp['phone']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">كلمة المرور الجديدة</label>
                                    <input type="password" name="password" class="form-control" placeholder="اتركها فارغة إذا لم تتغير">
                                </div>
                                <div class="mb-3 d-flex gap-4 align-items-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="editLine1<?php echo $emp['id']; ?>" name="line1" value="1" <?php echo !empty($emp['line1']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="editLine1<?php echo $emp['id']; ?>" style="font-weight:600;font-size:13px">Line 1</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="editLine2<?php echo $emp['id']; ?>" name="line2" value="1" <?php echo !empty($emp['line2']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="editLine2<?php echo $emp['id']; ?>" style="font-weight:600;font-size:13px">Line 2</label>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">الحد الأقصى للشيفتات في اليوم</label>
                                    <select name="max_shifts_per_day" class="form-select">
                                        <option value="1" <?php echo ($emp['max_shifts_per_day'] ?? 1) == 1 ? 'selected' : ''; ?>>1 شيفت</option>
                                        <option value="2" <?php echo ($emp['max_shifts_per_day'] ?? 1) == 2 ? 'selected' : ''; ?>>2 شيفت</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">الحالة</label>
                                    <select name="status" class="form-select">
                                        <option value="active" <?php echo $emp['status'] == 'active' ? 'selected' : ''; ?>>نشط</option>
                                        <option value="inactive" <?php echo $emp['status'] == 'inactive' ? 'selected' : ''; ?>>متوقف</option>
                                        <option value="on_leave" <?php echo $emp['status'] == 'on_leave' ? 'selected' : ''; ?>>في إجازة</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn-light" data-bs-dismiss="modal">إلغاء</button>
                                <button type="submit" class="btn-primary">حفظ التعديلات</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteEmployee(id) {
            if (confirm('هل أنت متأكد من حذف هذا الموظف؟')) {
                window.location.href = `delete.php?id=${id}`;
            }
        }

        function toggleStatus(id, currentStatus) {
            const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
            if (confirm(newStatus === 'inactive' ? 'هل تريد إيقاف هذا الموظف؟' : 'هل تريد تفعيل هذا الموظف؟')) {
                window.location.href = `toggle_status.php?id=${id}&status=${newStatus}`;
            }
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            const empSel = document.getElementById('transfer_employee');
            const asgSel = document.getElementById('transfer_assignment');
            const newShiftSel = document.getElementById('transfer_new_shift');
            const btn = document.getElementById('transferBtn');
            const resultDiv = document.getElementById('transferResult');

            empSel && empSel.addEventListener('change', function(){
                const empId = this.value;
                asgSel.innerHTML = '<option>جاري التحميل...</option>';
                asgSel.disabled = true;
                if (!empId) { asgSel.innerHTML = '<option>اختر موظفًا أولا</option>'; return; }
                fetch(`get_assignments.php?employee_id=${empId}`)
                    .then(r => r.json())
                    .then(res => {
                        if (!res.success) {
                            asgSel.innerHTML = '<option>لا يوجد تسجيلات لليوم</option>';
                            asgSel.disabled = true;
                            return;
                        }
                        const rows = res.data;
                        if (!rows || rows.length === 0) {
                            asgSel.innerHTML = '<option value="">لا يوجد تسجيلات لليوم</option>';
                            asgSel.disabled = true;
                            return;
                        }
                        asgSel.innerHTML = '';
                        rows.forEach(r => {
                            const opt = document.createElement('option');
                            opt.value = r.id;
                            opt.textContent = `#${r.id} - ${r.shift_name} (${r.shift_date})`;
                            asgSel.appendChild(opt);
                        });
                        asgSel.disabled = false;
                    })
                    .catch(err => {
                        asgSel.innerHTML = '<option>خطأ في جلب البيانات</option>';
                        asgSel.disabled = true;
                    });
            });

            btn && btn.addEventListener('click', function(e){
                e.preventDefault();
                resultDiv.innerHTML = '';
                const assignmentId = asgSel.value;
                const newShiftId = newShiftSel.value;
                if (!empSel.value) { resultDiv.innerHTML = '<div class="alert alert-warning">اختر الموظف أولا</div>'; return; }
                if (!assignmentId) { resultDiv.innerHTML = '<div class="alert alert-warning">اختر التسجيل المسجل فيه</div>'; return; }
                if (!newShiftId) { resultDiv.innerHTML = '<div class="alert alert-warning">اختر الشيفت الجديد</div>'; return; }

                btn.disabled = true; btn.textContent = 'جاري النقل...';

                const form = new FormData();
                form.append('assignment_id', assignmentId);
                form.append('new_shift_id', newShiftId);

                fetch('transfer_shift.php', { method: 'POST', body: form, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            resultDiv.innerHTML = '<div class="alert alert-success">' + (res.message || 'تم النقل بنجاح') + '</div>';
                            // reload assignments and optionally overall page
                            empSel.dispatchEvent(new Event('change'));
                        } else {
                            resultDiv.innerHTML = '<div class="alert alert-danger">' + (res.message || 'حدث خطأ') + '</div>';
                        }
                    })
                    .catch(err => {
                        resultDiv.innerHTML = '<div class="alert alert-danger">خطأ في الاتصال</div>';
                    })
                    .finally(() => { btn.disabled = false; btn.textContent = 'تأكيد النقل'; });
            });
        });
    </script>
</body>
</html>