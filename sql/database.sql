-- =============================================
-- قاعدة بيانات نظام إدارة الشيفتات
-- =============================================

CREATE DATABASE IF NOT EXISTS shift_management;
USE shift_management;

-- =============================================
-- جدول المستخدمين (Users)
-- =============================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    password_text VARCHAR(255) DEFAULT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) UNIQUE,
    role ENUM('admin', 'supervisor', 'employee') DEFAULT 'employee',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================
-- جدول الموظفين (Employees)
-- =============================================
CREATE TABLE employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    employee_code VARCHAR(50) UNIQUE NOT NULL,
    line1 TINYINT(1) DEFAULT 0,
    line2 TINYINT(1) DEFAULT 0,
    max_shifts_per_day TINYINT(1) DEFAULT 1,
    department VARCHAR(100),
    position VARCHAR(100),
    hire_date DATE,
    salary DECIMAL(10, 2),
    supervisor_id INT,
    status ENUM('active', 'inactive', 'on_leave') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (supervisor_id) REFERENCES employees(id) ON DELETE SET NULL
);

-- =============================================
-- جدول المشرفين (Supervisors)
-- =============================================
CREATE TABLE supervisors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    supervisor_code VARCHAR(50) UNIQUE NOT NULL,
    department VARCHAR(100),
    position VARCHAR(100),
    hire_date DATE,
    employees_count INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- جدول الشيفتات (Shifts)
-- =============================================
CREATE TABLE shifts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    shift_code VARCHAR(50) UNIQUE NOT NULL,
    shift_name VARCHAR(100) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    break_start TIME,
    break_end TIME,
    days_off VARCHAR(50) DEFAULT 'Friday,Saturday',
    shift_type ENUM('morning', 'evening', 'night', 'flexible') DEFAULT 'morning',
    line ENUM('line1', 'line2', 'both') DEFAULT 'both',
    capacity INT DEFAULT 5,
    reg_open_time TIME DEFAULT NULL,
    reg_close_time TIME DEFAULT NULL,
    color VARCHAR(7) DEFAULT '#2563eb',
    is_open TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================
-- جدول توزيع الشيفتات (Shift Assignments)
-- =============================================
CREATE TABLE shift_assignments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    shift_id INT NOT NULL,
    shift_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('scheduled', 'attended', 'absent', 'leave') DEFAULT 'scheduled',
    note TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_shift (employee_id, shift_id, shift_date)
);

-- =============================================
-- جدول الإجازات (Leaves)
-- =============================================
CREATE TABLE leaves (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    leave_type ENUM('annual', 'sick', 'emergency', 'maternity', 'paternity', 'unpaid') DEFAULT 'annual',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_days INT,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    approved_by INT,
    approved_date DATE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- جدول سجل النشاط (Activity Log)
-- =============================================
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    action_type ENUM('login', 'logout', 'create', 'update', 'delete', 'view', 'export', 'backup') DEFAULT 'view',
    module VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- جدول النسخ الاحتياطي (Backups)
-- =============================================
CREATE TABLE backups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size VARCHAR(50),
    backup_type ENUM('full', 'database', 'files') DEFAULT 'full',
    backup_date DATETIME NOT NULL,
    created_by INT,
    status ENUM('completed', 'failed', 'in_progress') DEFAULT 'completed',
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- جدول الإعدادات (Settings)
-- =============================================
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================
-- إدخال بيانات افتراضية
-- =============================================

-- إضافة مستخدمين افتراضيين
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@system.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'مدير النظام', 'admin'),
('supervisor1', 'supervisor@system.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'مشرف القسم', 'supervisor'),
('employee1', 'employee@system.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'موظف 1', 'employee');

-- إضافة شيفتات افتراضية
INSERT INTO shifts (shift_code, shift_name, start_time, end_time, shift_type, line) VALUES
('MOR-001', 'شيفت الصباح', '08:00:00', '16:00:00', 'morning', 'line1'),
('EVE-001', 'شيفت المساء', '16:00:00', '00:00:00', 'evening', 'line2'),
('NIG-001', 'شيفت الليل', '00:00:00', '08:00:00', 'night', 'both'),
('FLEX-001', 'شيفت مرن', '09:00:00', '17:00:00', 'flexible', 'both');

-- إضافة إعدادات افتراضية
INSERT INTO settings (setting_key, setting_value, description) VALUES
('site_name', 'نظام إدارة الشيفتات', 'اسم الموقع'),
('timezone', 'Africa/Cairo', 'المنطقة الزمنية'),
('date_format', 'Y-m-d', 'تنسيق التاريخ'),
('time_format', 'H:i', 'تنسيق الوقت'),
('default_shift', '1', 'الشيفت الافتراضي'),
('work_days', 'Sunday,Monday,Tuesday,Wednesday,Thursday', 'أيام العمل'),
('leave_balance', '21', 'رصيد الإجازات السنوي');

-- =============================================
-- إنشاء المستخدمين والإجراءات المخزنة (Stored Procedures)
-- =============================================

-- إجراء مخزن لتسجيل النشاط
DELIMITER //
CREATE PROCEDURE log_activity(
    IN p_user_id INT,
    IN p_action VARCHAR(255),
    IN p_description TEXT,
    IN p_ip VARCHAR(45),
    IN p_user_agent TEXT,
    IN p_action_type VARCHAR(50),
    IN p_module VARCHAR(50)
)
BEGIN
    INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, action_type, module)
    VALUES (p_user_id, p_action, p_description, p_ip, p_user_agent, p_action_type, p_module);
END //
DELIMITER ;

-- إجراء مخزن لحساب أيام الإجازة
DELIMITER //
CREATE FUNCTION calculate_leave_days(start_date DATE, end_date DATE) 
RETURNS INT
DETERMINISTIC
BEGIN
    RETURN DATEDIFF(end_date, start_date) + 1;
END //
DELIMITER ;

-- إجراء مخزن للحصول على إحصائيات اليوم
DELIMITER //
CREATE PROCEDURE get_daily_stats(IN p_date DATE)
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM employees WHERE status = 'active') as total_employees,
        (SELECT COUNT(*) FROM supervisors WHERE status = 'active') as total_supervisors,
        (SELECT COUNT(*) FROM shift_assignments WHERE shift_date = p_date) as total_shifts_today,
        (SELECT COUNT(*) FROM shift_assignments WHERE shift_date = p_date AND status = 'attended') as attended_today,
        (SELECT COUNT(*) FROM shift_assignments WHERE shift_date = p_date AND status = 'absent') as absent_today,
        (SELECT COUNT(*) FROM leaves WHERE status = 'pending') as pending_leaves;
END //
DELIMITER ;