<?php
// auth/login.php
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $selectedRole = $_POST['selected_role'] ?? 'employee';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ? AND status = 'active'");
    $stmt->execute([$phone]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Map UI role keys to DB role values
        $roleMap = [
            'employee' => 'employee',
            'supervisor' => 'supervisor',
            'manager' => 'admin'
        ];
        $expectedRole = $roleMap[$selectedRole] ?? 'employee';

        if ($user['role'] !== $expectedRole) {
            $error = 'حسابك غير مصرح له بتسجيل الدخول كـ ' . ($selectedRole === 'manager' ? 'مدير' : ($selectedRole === 'supervisor' ? 'مشرف' : 'موظف'));
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_phone'] = $user['phone'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['full_name'];

            logActivity('تم تسجيل الدخول', "قام {$user['full_name']} بتسجيل الدخول", 'login');
            header('Location: ../dashboard/index.php');
            exit();
        }
    } else {
        $error = 'رقم الجوال أو كلمة المرور غير صحيحة';
    }
}

 $selectedRole = $_POST['selected_role'] ?? 'employee';
 $roles = [
    'employee'  => ['name' => 'موظف',       'icon' => 'bi-person-badge-fill', 'color' => '#4f46e5', 'bg' => '#eef2ff', 'border' => '#c7d2fe', 'dark' => '#3730a3'],
    'supervisor' => ['name' => 'مشرف',       'icon' => 'bi-people-fill',       'color' => '#0d9488', 'bg' => '#f0fdfa', 'border' => '#99f6e4', 'dark' => '#115e59'],
    'manager'   => ['name' => 'مدير / مالك', 'icon' => 'bi-shield-lock-fill',  'color' => '#d97706', 'bg' => '#fffbeb', 'border' => '#fde68a', 'dark' => '#92400e'],
];
 $r = $roles[$selectedRole] ?? $roles['employee'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - <?php echo SITE_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --radius-sm: 12px;
            --radius-md: 18px;
            --radius-lg: 24px;
            --shadow-soft: 0 4px 24px rgba(15, 23, 42, 0.06);
            --shadow-card: 0 8px 40px rgba(15, 23, 42, 0.08);
            --transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(160deg, #f0f1f8 0%, #e8eaf6 40%, #f5f3ff 100%);
            min-height: 100vh;
            color: #1e293b;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            -webkit-font-smoothing: antialiased;
        }

        /* === الحاوية الرئيسية === */
        .login-wrapper {
            width: 100%;
            max-width: 440px;
            position: relative;
        }

        /* === الهيدر === */
        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .logo-box {
            width: 72px;
            height: 72px;
            border-radius: var(--radius-lg);
            background: var(--accent, #4f46e5);
            display: inline-grid;
            place-items: center;
            color: #fff;
            font-size: 28px;
            margin-bottom: 20px;
            box-shadow: 0 12px 32px rgba(79, 70, 229, 0.25);
            transition: var(--transition);
        }

        .login-header h1 {
            font-size: 1.65rem;
            font-weight: 800;
            color: #1e1b4b;
            line-height: 1.4;
        }

        .login-header p {
            color: #64748b;
            font-size: 0.92rem;
            margin-top: 8px;
            line-height: 1.7;
        }

        /* === البطاقة === */
        .card-box {
            background: #fff;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-card);
            overflow: hidden;
            border: 1px solid rgba(148, 163, 184, 0.12);
        }

        /* === لوحة اختيار الدور === */
        .panel { display: none; }
        .panel.active { display: block; animation: fadeUp 0.35s ease; }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .role-list { padding: 12px; }

        .role-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: var(--transition);
            border: 1.5px solid transparent;
            margin-bottom: 8px;
        }

        .role-item:last-child { margin-bottom: 0; }

        .role-item:hover {
            background: #f8fafc;
            border-color: #e2e8f0;
            transform: translateX(-3px);
        }

        .role-item:active { transform: scale(0.985); }

        .role-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-sm);
            display: grid;
            place-items: center;
            font-size: 1.2rem;
            flex-shrink: 0;
            transition: var(--transition);
        }

        .role-item[data-role="employee"] .role-icon  { background: #eef2ff; color: #4f46e5; }
        .role-item[data-role="supervisor"] .role-icon { background: #f0fdfa; color: #0d9488; }
        .role-item[data-role="manager"] .role-icon   { background: #fffbeb; color: #d97706; }

        .role-info { flex: 1; text-align: right; }

        .role-info h3 {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.3;
        }

        .role-info span {
            font-size: 0.82rem;
            color: #94a3b8;
        }

        .role-arrow {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #f1f5f9;
            display: grid;
            place-items: center;
            color: #94a3b8;
            font-size: 0.9rem;
            flex-shrink: 0;
            transition: var(--transition);
        }

        .role-item:hover .role-arrow {
            background: #e2e8f0;
            color: #64748b;
            transform: translateX(-3px);
        }

        /* === لوحة تسجيل الدخول === */
        .login-panel { padding: 28px 24px 24px; }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #94a3b8;
            text-decoration: none;
            margin-bottom: 22px;
            transition: var(--transition);
            cursor: pointer;
            background: none;
            border: none;
            font-family: inherit;
            padding: 0;
        }

        .back-btn:hover { color: #4f46e5; }

        .form-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 26px;
        }

        .form-icon {
            width: 52px;
            height: 52px;
            border-radius: var(--radius-md);
            display: grid;
            place-items: center;
            color: #fff;
            font-size: 1.25rem;
            flex-shrink: 0;
            transition: var(--transition);
        }

        .form-header-text h2 {
            font-size: 1.3rem;
            font-weight: 800;
            line-height: 1.3;
            transition: var(--transition);
        }

        .form-header-text p {
            font-size: 0.84rem;
            color: #94a3b8;
            margin-top: 3px;
        }

        /* === الحقول === */
        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrap i.field-icon {
            position: absolute;
            right: 16px;
            color: #94a3b8;
            font-size: 1.05rem;
            pointer-events: none;
            transition: var(--transition);
            z-index: 1;
        }

        .input-wrap input {
            width: 100%;
            height: 50px;
            padding: 0 46px 0 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: var(--radius-md);
            background: #f8fafc;
            font-family: inherit;
            font-size: 0.95rem;
            color: #1e293b;
            outline: none;
            transition: var(--transition);
        }

        .input-wrap input::placeholder { color: #cbd5e1; }

        .input-wrap input:focus {
            border-color: var(--accent, #4f46e5);
            background: #fff;
            box-shadow: 0 0 0 3.5px rgba(79, 70, 229, 0.1);
        }

        .input-wrap input:focus + i.field-icon,
        .input-wrap input:focus ~ i.field-icon {
            color: var(--accent, #4f46e5);
        }

        .toggle-pass {
            position: absolute;
            left: 14px;
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 1.1rem;
            cursor: pointer;
            padding: 4px;
            transition: var(--transition);
            z-index: 1;
        }

        .toggle-pass:hover { color: #64748b; }

        /* === رسالة الخطأ === */
        .error-msg {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            border-radius: var(--radius-sm);
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 0.88rem;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .error-msg i { font-size: 1.1rem; flex-shrink: 0; }

        /* === الزر === */
        .submit-btn {
            width: 100%;
            height: 52px;
            border: none;
            border-radius: var(--radius-md);
            background: var(--accent, #4f46e5);
            color: #fff;
            font-family: inherit;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: var(--transition);
            margin-top: 6px;
            box-shadow: 0 4px 16px rgba(79, 70, 229, 0.25);
        }

        .submit-btn:hover {
            filter: brightness(1.08);
            transform: translateY(-1px);
            box-shadow: 0 6px 24px rgba(79, 70, 229, 0.3);
        }

        .submit-btn:active { transform: scale(0.985); }

        .submit-btn i { font-size: 0.95rem; }

        /* === ملاحظة === */
        .foot-note {
            text-align: center;
            font-size: 0.82rem;
            color: #94a3b8;
            margin-top: 20px;
            line-height: 1.7;
        }

        /* === التجاوب === */
        @media (max-width: 480px) {
            body { padding: 16px 12px; }
            .login-header h1 { font-size: 1.4rem; }
            .login-header p { font-size: 0.85rem; }
            .logo-box { width: 62px; height: 62px; font-size: 24px; border-radius: 18px; }
            .card-box { border-radius: 20px; }
            .login-panel { padding: 22px 18px 20px; }
            .role-item { padding: 12px 14px; gap: 12px; }
            .role-icon { width: 42px; height: 42px; font-size: 1.05rem; }
            .role-arrow { width: 32px; height: 32px; font-size: 0.8rem; }
            .form-header-text h2 { font-size: 1.15rem; }
            .input-wrap input { height: 48px; font-size: 0.9rem; }
            .submit-btn { height: 48px; font-size: 0.95rem; }
        }

        @media (min-width: 481px) and (max-width: 768px) {
            .login-wrapper { max-width: 400px; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <!-- الهيدر -->
    <div class="login-header">
        <div class="logo-box" id="logoBox">
            <i class="bi bi-box-seam"></i>
        </div>
        <h1>نظام إدارة الشفتات</h1>
        <p>اختر نوع حسابك ثم أدخل بياناتك للمتابعة</p>
    </div>

    <div class="card-box">
        <!-- لوحة اختيار الدور -->
        <div class="panel active" id="selectPanel">
            <div class="role-list">
                <?php foreach ($roles as $key => $role): ?>
                <div class="role-item" data-role="<?php echo $key; ?>">
                    <div class="role-icon">
                        <i class="bi <?php echo $role['icon']; ?>"></i>
                    </div>
                    <div class="role-info">
                        <h3><?php echo $role['name']; ?></h3>
                        <span>تسجيل الدخول كـ<?php echo $role['name']; ?></span>
                    </div>
                    <div class="role-arrow">
                        <i class="bi bi-chevron-left"></i>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- لوحة تسجيل الدخول -->
        <div class="panel<?php echo isset($error) ? ' active' : ''; ?>" id="loginPanel">
            <div class="login-panel">
                <button type="button" class="back-btn" id="backBtn">
                    <i class="bi bi-arrow-right"></i>
                    العودة لاختيار الحساب
                </button>

                <div class="form-header">
                    <div class="form-icon" id="formIcon" style="background:<?php echo $r['color']; ?>">
                        <i class="bi <?php echo $r['icon']; ?>"></i>
                    </div>
                    <div class="form-header-text">
                        <h2 id="formTitle" style="color:<?php echo $r['dark']; ?>">
                            تسجيل الدخول كـ<?php echo $r['name']; ?>
                        </h2>
                        <p>أدخل بيانات حسابك للوصول إلى النظام</p>
                    </div>
                </div>

                <?php if (isset($error)): ?>
                <div class="error-msg">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="" novalidate>
                    <input type="hidden" name="selected_role" id="roleInput" value="<?php echo htmlspecialchars($selectedRole); ?>">

                    <div class="field">
                        <label for="phone">رقم الجوال</label>
                        <div class="input-wrap">
                            <input type="text" name="phone" id="phone"
                                   placeholder="05XXXXXXXX"
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                   required inputmode="tel" autocomplete="tel">
                            <i class="bi bi-phone field-icon"></i>
                        </div>
                    </div>

                    <div class="field">
                        <label for="password">كلمة المرور</label>
                        <div class="input-wrap">
                            <input type="password" name="password" id="password"
                                   placeholder="••••••••"
                                   required autocomplete="current-password">
                            <i class="bi bi-lock field-icon"></i>
                            <button type="button" class="toggle-pass" id="togglePass" aria-label="إظهار كلمة المرور">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="submit-btn" id="submitBtn">
                        <span>دخول إلى النظام</span>
                        <i class="bi bi-arrow-left"></i>
                    </button>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const roles = {
        employee:  { name: 'موظف',       icon: 'bi-person-badge-fill', color: '#4f46e5', dark: '#3730a3', shadow: 'rgba(79,70,229,0.25)' },
        supervisor: { name: 'مشرف',       icon: 'bi-people-fill',       color: '#0d9488', dark: '#115e59', shadow: 'rgba(13,148,136,0.25)' },
        manager:   { name: 'مدير / مالك', icon: 'bi-shield-lock-fill',  color: '#d97706', dark: '#92400e', shadow: 'rgba(217,119,6,0.25)' }
    };

    const $ = (s) => document.querySelector(s);
    const $$ = (s) => document.querySelectorAll(s);

    const selectPanel = $('#selectPanel');
    const loginPanel  = $('#loginPanel');
    const logoBox     = $('#logoBox');
    const formIcon    = $('#formIcon');
    const formTitle   = $('#formTitle');
    const roleInput   = $('#roleInput');
    const submitBtn   = $('#submitBtn');

    function applyTheme(role) {
        const r = roles[role] || roles.employee;
        document.documentElement.style.setProperty('--accent', r.color);
        logoBox.style.background = r.color;
        logoBox.style.boxShadow = `0 12px 32px ${r.shadow}`;
        logoBox.innerHTML = `<i class="bi ${r.icon}"></i>`;
        formIcon.style.background = r.color;
        formTitle.style.color = r.dark;
        formTitle.textContent = `تسجيل الدخول كـ${r.name}`;
        submitBtn.style.background = r.color;
        submitBtn.style.boxShadow = `0 4px 16px ${r.shadow}`;
    }

    function showLogin(role) {
        roleInput.value = role;
        applyTheme(role);
        selectPanel.classList.remove('active');
        loginPanel.classList.add('active');
    }

    function showSelect() {
        loginPanel.classList.remove('active');
        selectPanel.classList.add('active');
        applyTheme('employee');
    }

    // أحداث اختيار الدور
    $$('.role-item').forEach(item => {
        item.addEventListener('click', () => showLogin(item.dataset.role));
    });

    // زر العودة
    $('#backBtn').addEventListener('click', showSelect);

    // تبديل إظهار كلمة المرور
    $('#togglePass').addEventListener('click', function() {
        const passField = $('#password');
        const icon = this.querySelector('i');
        if (passField.type === 'password') {
            passField.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            passField.type = 'password';
            icon.className = 'bi bi-eye';
        }
    });

    // التهيئة
    const initRole = roleInput.value || 'employee';
    applyTheme(initRole);
    if (loginPanel.classList.contains('active')) {
        selectPanel.classList.remove('active');
    }
})();
</script>

</body>
</html>