<?php
// includes/header.php
$current_section = basename(dirname($_SERVER['PHP_SELF']));
$tabs = [
    ['href' => '../dashboard/index.php', 'label' => 'نظرة عامة', 'section' => 'dashboard'],
    ['href' => '../employees/index.php', 'label' => 'الموظفون', 'section' => 'employees'],
    ['href' => '../supervisors/index.php', 'label' => 'المشرفون', 'section' => 'supervisors'],
    ['href' => '../shifts/index.php', 'label' => 'الشفتات', 'section' => 'shifts'],
    ['href' => '../leaves/index.php', 'label' => 'الإجازات', 'section' => 'leaves'],
    ['href' => '../reports/index.php', 'label' => 'التقارير', 'section' => 'reports'],
];
// إخفاء تبويب المشرفون عند تسجيل الدخول بدور مشرف
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'supervisor') {
    $tabs = array_values(array_filter($tabs, function($t){ return ($t['section'] ?? '') !== 'supervisors'; }));
}
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $tabs[] = ['href' => '../backups/index.php', 'label' => 'النسخ الاحتياطية', 'section' => 'backups'];
}
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;900&display=swap" rel="stylesheet">
<style>
:root{--topbar:#0f1724;--tab-bg:#f8fafc;--tab-color:#475569;--tab-active-bg:#0b1220}
body{font-family:'Tajawal',sans-serif}
.topbar{background:var(--topbar);color:#fff;padding:12px 18px}
.topbar-inner{max-width:1200px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.topbar .brand{font-weight:900;font-size:20px}
.topbar .user-area{font-size:14px;color:#cbd5e1;text-align:right}
.topbar .logout{color:#fff;text-decoration:none;opacity:0.95;border:1px solid rgba(255,255,255,0.06);padding:8px 12px;border-radius:10px;background:#dc2626}
.topbar .logout:hover{background:#b91c1c;opacity:1}
.tabs-row{display:flex;justify-content:center;padding:10px 0;background:transparent;border-bottom:none}
.app-tabs{display:flex;gap:10px;flex-wrap:nowrap;overflow-x:auto;-webkit-overflow-scrolling:touch;padding:0 12px}
.app-tab{background:var(--tab-bg);color:var(--tab-color);padding:10px 18px;border-radius:999px;text-decoration:none;font-weight:800;border:1px solid rgba(11,18,32,0.04);font-size:14px}
.app-tab.active{background:var(--tab-active-bg);color:#fff;box-shadow:0 10px 30px rgba(11,18,32,0.08);transform:translateY(-2px)}
.app-header{box-shadow:none;border-bottom:none}
.app-tab{white-space:nowrap}
.page-alert-container{max-width:1200px;margin:16px auto 0;padding:0 18px}
.alert{border-radius:18px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:0.96rem;box-shadow:0 6px 18px rgba(15,23,42,0.08)}
.alert-success{background:#ecfdf5;color:#0f5132;border:1px solid #badbcc}
.alert-danger{background:#f8d7da;color:#842029;border:1px solid #f5c2c7}
.alert-warning{background:#fff4e5;color:#664d03;border:1px solid #ffddb2}
.alert-info{background:#e7f1ff;color:#1e3a8a;border:1px solid #c7ddff}
@media(max-width:768px){
    .topbar-inner{padding:6px 8px}
    .app-tabs{gap:8px}
    .page-alert-container{padding:0 10px}
}
@media(max-width:480px){
    .brand{font-size:16px}
    .user-area{display:none}
    .logout{padding:6px 8px;font-size:13px}
    .app-tab{padding:8px 12px;font-size:13px}
    .tabs-row{padding:8px 0}
}
@media(max-width:768px){.topbar-inner{padding:8px}}
</style>

<div class="app-header">
    <div class="topbar">
        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'employee'): ?>
            <div class="topbar-inner" style="justify-content:flex-end;">
                <div><a href="../auth/logout.php" class="logout">تسجيل خروج</a></div>
            </div>
        <?php else: ?>
            <div class="topbar-inner">
                <div class="brand"><?php echo SITE_NAME; ?></div>
                <div class="user-area">
                    <div style="font-weight:800"><?php echo $_SESSION['user_name'] ?? 'المالك'; ?></div>
                    <div style="color:#94a3b8;font-size:13px;margin-top:4px"><?php echo isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin' ? 'لوحة المدير' : (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'supervisor' ? 'لوحة المشرف' : 'لوحة الموظف'); ?></div>
                </div>
                <div><a href="../auth/logout.php" class="logout">تسجيل خروج</a></div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'employee')): ?>
        <div class="tabs-row">
        <nav class="app-tabs">
            <?php foreach ($tabs as $tab):
                $isSupervisorTab = $tab['section'] === 'supervisors';
                $isProtected = $isSupervisorTab && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'supervisor';
            ?>
                <a href="<?php echo $isProtected ? 'javascript:void(0)' : $tab['href']; ?>" class="app-tab<?php echo $current_section === $tab['section'] ? ' active' : ''; ?><?php echo $isProtected ? ' protected-supervisor' : ''; ?>">
                    <?php echo $tab['label']; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            var el = document.querySelector('.app-tab.protected-supervisor');
            if (!el) return;
            el.addEventListener('click', function(e){
                e.preventDefault();
                // simple inline feedback without navigation
                if (typeof alert === 'function') {
                    alert('هذا ليس من صلاحياتك');
                }
            });
        });
    </script>
    <?php endif; ?>
</div>

<?php $alert = getAlertFromRequest(); if ($alert): ?>
<div class="page-alert-container">
    <?php echo showAlert($alert['type'], $alert['message']); ?>
</div>
<?php endif; ?>