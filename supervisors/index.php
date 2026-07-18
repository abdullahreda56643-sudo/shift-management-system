<?php
// supervisors/index.php
require_once '../includes/functions.php';
checkPermission('admin');

// الحصول على قائمة المشرفين
 $stmt = $pdo->query("
    SELECT s.*, u.full_name, u.email, u.phone, u.password_text 
    FROM supervisors s 
    JOIN users u ON s.user_id = u.id 
    ORDER BY s.created_at DESC
");
 $supervisors = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المشرفين - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;900&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Tajawal',sans-serif;background:#f0f2f5;color:#0f1724;min-height:100vh}

        .page-container{max-width:960px;margin:0 auto;padding:28px 16px}

        /* رأس الصفحة */
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px}
        .page-header-right{display:flex;align-items:center;gap:12px}
        .page-title{font-size:24px;font-weight:900;color:#111827;margin:0}
        .page-count{background:#eef2ff;color:#4338ca;font-size:12px;font-weight:700;padding:6px 14px;border-radius:999px}
        .page-header-left{display:flex;gap:8px}
        .btn-modern{transition:all .2s ease;border:none;cursor:pointer;font-family:'Tajawal',sans-serif;font-weight:700;font-size:13px;display:inline-flex;align-items:center;gap:6px}
        .btn-modern:active{transform:scale(.96)}
        .btn-add{background:#111827;color:#fff;border-radius:12px;padding:10px 20px}
        .btn-add:hover{background:#1e293b}

        /* قائمة البطاقات */
        .supervisor-list{display:flex;flex-direction:column;gap:14px}

        /* بطاقة المشرف */
        .supervisor-card{
            background:#fff;
            border-radius:18px;
            border:1px solid #e8eaed;
            overflow:hidden;
            transition:box-shadow .25s ease,transform .25s ease;
        }
        .supervisor-card:hover{box-shadow:0 8px 30px rgba(15,23,42,.06);transform:translateY(-2px)}

        /* صف 1: الهوية + الحالة */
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
            background:linear-gradient(135deg,#f59e0b,#f97316);
            color:#fff;
            display:flex;align-items:center;justify-content:center;
            font-size:20px;font-weight:900;
            box-shadow:0 4px 12px rgba(245,158,11,.3);
        }
        .card-name-block{min-width:0}
        .card-name{font-size:17px;font-weight:900;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.3}
        .card-phone{font-size:13px;color:#64748b;display:flex;align-items:center;gap:6px;margin-top:2px}
        .card-phone i{font-size:12px;color:#f59e0b}

        /* مؤشر الحالة */
        .status-indicator{
            display:flex;align-items:center;gap:6px;
            padding:5px 14px;border-radius:8px;
            font-size:12px;font-weight:700;
            white-space:nowrap;
            flex-shrink:0;
        }
        .status-indicator.active{background:#dcfce7;color:#166534}
        .status-indicator.inactive{background:#fee2e2;color:#991b1b}
        .status-dot{width:7px;height:7px;border-radius:50%;display:inline-block}
        .status-indicator.active .status-dot{background:#22c55e;animation:pulse-dot 1.5s infinite}
        .status-indicator.inactive .status-dot{background:#ef4444}
        @keyframes pulse-dot{0%,100%{opacity:1}50%{opacity:.35}}

        /* الفاصل */
        .card-divider{height:1px;background:#f1f3f5;margin:14px 24px 0}

        /* صف 2: معلومات إضافية */
        .card-mid{display:flex;align-items:center;justify-content:space-between;padding:14px 24px 0;gap:16px;flex-wrap:wrap}
        .card-info-pills{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .info-pill{
            display:inline-flex;align-items:center;gap:5px;
            padding:4px 12px;border-radius:8px;
            font-size:11px;font-weight:600;
            background:#f8fafc;color:#64748b;
            border:1px solid #f1f5f9;
        }
        .info-pill i{font-size:11px;color:#94a3b8}
        .info-pill strong{color:#334155;font-weight:700}

        /* نوع الحساب */
        .role-badge{
            display:inline-flex;align-items:center;gap:5px;
            padding:4px 12px;border-radius:8px;
            font-size:11px;font-weight:800;
            background:#fef3c7;color:#92400e;
            letter-spacing:.01em;
        }
        .role-badge i{font-size:11px}

        /* الفاصل */
        .card-divider-2{height:1px;background:#f1f3f5;margin:14px 24px 0}

        /* صف 3: الأزرار */
        .card-bottom{
            display:flex;
            align-items:center;
            justify-content:space-between;
            padding:14px 24px 18px;
            gap:16px;
            flex-wrap:wrap;
        }

        /* نص تاريخ التسجيل */
        .card-date{font-size:12px;color:#94a3b8;display:flex;align-items:center;gap:5px}
        .card-date i{font-size:11px}

        /* أزرار الإجراءات */
        .card-actions{display:flex;align-items:center;gap:6px}
        .btn-action{
            border:none;cursor:pointer;
            border-radius:8px;padding:7px 14px;
            font-family:'Tajawal',sans-serif;
            font-size:12px;font-weight:700;
            display:inline-flex;align-items:center;gap:5px;
            transition:all .15s ease;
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
        .form-control:focus,.form-select:focus{border-color:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.1)}
        .btn-primary{background:#f59e0b;border:none;border-radius:10px;padding:10px 24px;font-weight:700;font-size:14px;font-family:'Tajawal',sans-serif;color:#fff}
        .btn-primary:hover{background:#d97706}
        .btn-light{background:#f3f4f6;border:none;border-radius:10px;padding:10px 24px;font-weight:700;font-size:14px;color:#374151;font-family:'Tajawal',sans-serif}
        .btn-light:hover{background:#e5e7eb}
        .form-check-input:checked{background-color:#f59e0b;border-color:#f59e0b}

        /* ريسبونسف */
        @media(max-width:768px){
            .page-container{padding:16px 10px}
            .page-header{flex-direction:column;align-items:stretch}
            .page-header-right{justify-content:space-between}
            .page-header-left{justify-content:stretch}
            .page-header-left .btn-modern{flex:1;justify-content:center}
            .card-top,.card-mid,.card-bottom{padding-left:16px;padding-right:16px}
            .card-divider,.card-divider-2{margin-left:16px;margin-right:16px}
            .card-mid{flex-direction:column;align-items:stretch;gap:10px}
            .card-bottom{flex-direction:column;align-items:stretch;gap:12px}
            .card-actions{justify-content:center}
        }
        @media(max-width:480px){
            .card-actions{flex-wrap:wrap}
            .btn-action{flex:1;justify-content:center;min-width:0}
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
                            <h1 class="page-title">المشرفين</h1>
                            <span class="page-count"><?php echo count($supervisors); ?> مشرف</span>
                        </div>
                        <div class="page-header-left">
                            <button class="btn-modern btn-add" data-bs-toggle="modal" data-bs-target="#addSupervisorModal">
                                <i class="bi bi-plus-lg"></i> إضافة مشرف
                            </button>
                        </div>
                    </header>

                    <section class="supervisor-list">
                        <?php if (empty($supervisors)): ?>
                        <div class="empty-state">
                            <i class="bi bi-shield-lock"></i>
                            <p>لا يوجد مشرفين حتى الآن</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($supervisors as $sup): 
                            $initial = mb_substr($sup['full_name'], 0, 1);
                            $statusClass = $sup['status'] == 'active' ? 'active' : 'inactive';
                            $statusText = $sup['status'] == 'active' ? 'نشط' : 'متوقف';
                            $createdDate = date('Y/m/d', strtotime($sup['created_at']));
                        ?>
                        <div class="supervisor-card">

                            <!-- صف 1: الهوية + الحالة -->
                            <div class="card-top">
                                <div class="card-identity">
                                    <div class="card-avatar"><?php echo $initial; ?></div>
                                    <div class="card-name-block">
                                        <div class="card-name"><?php echo htmlspecialchars($sup['full_name']); ?></div>
                                        <div class="card-phone"><i class="bi bi-telephone-fill"></i> <?php echo htmlspecialchars($sup['phone']); ?></div>
                                    </div>
                                </div>
                                <span class="status-indicator <?php echo $statusClass; ?>">
                                    <span class="status-dot"></span>
                                    <?php echo $statusText; ?>
                                </span>
                            </div>

                            <div class="card-divider"></div>

                            <!-- صف 2: معلومات إضافية -->
                            <div class="card-mid">
                                <div class="card-info-pills">
                                    <span class="role-badge"><i class="bi bi-shield-check"></i> مشرف</span>
                                    <?php if (!empty($sup['email'])): ?>
                                    <span class="info-pill"><i class="bi bi-envelope"></i> <strong><?php echo htmlspecialchars($sup['email']); ?></strong></span>
                                    <?php endif; ?>
                                    <span class="info-pill"><i class="bi bi-key-fill"></i> <strong><?php echo htmlspecialchars($sup['password_text'] ?? '—'); ?></strong></span>
                                </div>
                            </div>

                            <div class="card-divider-2"></div>

                            <!-- صف 3: التاريخ + الأزرار -->
                            <div class="card-bottom">
                                <div class="card-date">
                                    <i class="bi bi-calendar3"></i>
                                    تاريخ التسجيل: <?php echo $createdDate; ?>
                                </div>
                                <div class="card-actions">
                                    <button class="btn-action btn-edit" data-bs-toggle="modal" data-bs-target="#editSupervisorModal<?php echo $sup['id']; ?>">
                                        <i class="bi bi-pencil-square"></i> تعديل
                                    </button>
                                    <button class="btn-action btn-toggle" onclick="toggleStatus(<?php echo $sup['id']; ?>, '<?php echo $sup['status']; ?>')">
                                        <i class="bi bi-pause-circle"></i> إغلاق
                                    </button>
                                    <button class="btn-action btn-delete" onclick="deleteSupervisor(<?php echo $sup['id']; ?>)">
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

            <!-- Modal إضافة مشرف -->
            <div class="modal fade" id="addSupervisorModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="border-radius:16px">
                        <div class="modal-header">
                            <h5 class="modal-title">إضافة مشرف جديد</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="add.php" method="POST">
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">اسم المشرف</label>
                                    <input type="text" name="full_name" class="form-control" placeholder="أدخل اسم المشرف" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">رقم الجوال</label>
                                    <input type="text" name="phone" class="form-control" placeholder="05xxxxxxxx" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">كلمة المرور</label>
                                    <input type="password" name="password" class="form-control" placeholder="أدخل كلمة المرور" required>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn-light" data-bs-dismiss="modal">إلغاء</button>
                                <button type="submit" class="btn-primary">إضافة المشرف</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <?php foreach ($supervisors as $sup): ?>
            <div class="modal fade" id="editSupervisorModal<?php echo $sup['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="border-radius:16px">
                        <div class="modal-header">
                            <h5 class="modal-title">تعديل بيانات المشرف</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="edit.php?id=<?php echo $sup['id']; ?>" method="POST">
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">اسم المشرف</label>
                                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($sup['full_name']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">رقم الجوال</label>
                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($sup['phone']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">البريد الإلكتروني</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($sup['email'] ?? ''); ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">كلمة المرور الجديدة</label>
                                    <input type="password" name="password" class="form-control" placeholder="اتركها فارغة إذا لم تتغير">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">الحالة</label>
                                    <select name="status" class="form-select">
                                        <option value="active" <?php echo $sup['status'] == 'active' ? 'selected' : ''; ?>>نشط</option>
                                        <option value="inactive" <?php echo $sup['status'] == 'inactive' ? 'selected' : ''; ?>>متوقف</option>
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
        function deleteSupervisor(id) {
            if (confirm('هل أنت متأكد من حذف هذا المشرف؟')) {
                window.location.href = `delete.php?id=${id}`;
            }
        }

        function toggleStatus(id, currentStatus) {
            const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
            if (confirm(newStatus === 'inactive' ? 'هل تريد إيقاف هذا المشرف؟' : 'هل تريد تفعيل هذا المشرف؟')) {
                window.location.href = `toggle_status.php?id=${id}&status=${newStatus}`;
            }
        }
    </script>
</body>
</html>
