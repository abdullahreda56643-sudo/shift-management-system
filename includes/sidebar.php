<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar">
    <div class="sidebar-header text-center py-3">
        <h5 class="text-white fw-bold"><?php echo SITE_NAME; ?></h5>
        <small class="text-light">نظام إدارة الشفتات</small>
    </div>
    
    <ul class="nav flex-column">
        <li class="nav-item">
            <a href="../dashboard/index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                <i class="bi bi-grid-1x2-fill"></i> لوحة التحكم
            </a>
        </li>
        
        <li class="nav-item">
            <a href="../employees/index.php" class="nav-link <?php echo strpos($current_page, 'employee') !== false ? 'active' : ''; ?>">
                <i class="bi bi-people-fill"></i> الموظفين
            </a>
        </li>
        
        <li class="nav-item">
            <a href="../supervisors/index.php" class="nav-link <?php echo strpos($current_page, 'supervisor') !== false ? 'active' : ''; ?>">
                <i class="bi bi-person-badge-fill"></i> المشرفين
            </a>
        </li>
        
        <li class="nav-item">
            <a href="../shifts/index.php" class="nav-link <?php echo strpos($current_page, 'shift') !== false ? 'active' : ''; ?>">
                <i class="bi bi-clock-fill"></i> الشيفتات
            </a>
        </li>
        
        <li class="nav-item">
            <a href="../leaves/index.php" class="nav-link <?php echo strpos($current_page, 'leave') !== false ? 'active' : ''; ?>">
                <i class="bi bi-calendar-event-fill"></i> الإجازات
            </a>
        </li>
        
        <li class="nav-item">
            <a href="../reports/index.php" class="nav-link <?php echo strpos($current_page, 'report') !== false ? 'active' : ''; ?>">
                <i class="bi bi-file-earmark-text-fill"></i> التقارير
            </a>
        </li>
        
        <li class="nav-item">
            <a href="../activity/log.php" class="nav-link <?php echo strpos($current_page, 'log') !== false ? 'active' : ''; ?>">
                <i class="bi bi-clock-history"></i> سجل النشاط
            </a>
        </li>
        
        <?php if ($_SESSION['user_role'] == 'admin'): ?>
        <li class="nav-item">
            <a href="../backups/index.php" class="nav-link <?php echo strpos($current_page, 'backup') !== false ? 'active' : ''; ?>">
                <i class="bi bi-archive-fill"></i> النسخ الاحتياطي
            </a>
        </li>
        <?php endif; ?>
        
        <li class="nav-item mt-4">
            <a href="../auth/logout.php" class="nav-link text-danger">
                <i class="bi bi-box-arrow-right"></i> تسجيل الخروج
            </a>
        </li>
    </ul>
</div>

<style>
.sidebar {
    background: linear-gradient(180deg, #2c3e50 0%, #1a252f 100%);
    min-height: 100vh;
    width: 250px;
    position: fixed;
    top: 0;
    right: 0;
    padding-top: 20px;
    z-index: 1000;
}
.sidebar .nav-link {
    color: rgba(255,255,255,0.8);
    padding: 12px 20px;
    margin: 5px 10px;
    border-radius: 10px;
    transition: all 0.3s;
}
.sidebar .nav-link:hover {
    background: rgba(255,255,255,0.1);
    color: white;
}
.sidebar .nav-link.active {
    background: #3498db;
    color: white;
}
.sidebar .nav-link i {
    margin-left: 10px;
    width: 20px;
}
.sidebar-header {
    border-bottom: 1px solid rgba(255,255,255,0.1);
    padding-bottom: 15px !important;
    margin-bottom: 20px;
}
.main-content {
    margin-right: 250px;
    min-height: 100vh;
}
</style>