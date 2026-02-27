-- =============================================================================
-- Employee Manager Database Schema
-- Advanced and neatly structured database for employee management system
-- =============================================================================

-- Drop database if exists (for clean setup)
-- DROP DATABASE IF EXISTS employee_manager;

-- Create database with UTF-8 support
CREATE DATABASE IF NOT EXISTS employee_manager 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE employee_manager;

-- =============================================================================
-- TABLE: users
-- Stores all user accounts (employees and admins)
-- =============================================================================
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    role ENUM('employee', 'admin') DEFAULT 'employee' NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending' NOT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    department VARCHAR(50) DEFAULT NULL,
    position VARCHAR(50) DEFAULT NULL,
    joined_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1 NOT NULL,
    
    -- Indexes for performance
    UNIQUE KEY uk_username (username),
    UNIQUE KEY uk_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status),
    INDEX idx_department (department),
    INDEX idx_created_at (created_at),
    INDEX idx_is_active (is_active)
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Stores all user accounts for the system';

-- =============================================================================
-- TABLE: attendance
-- Records daily attendance for each employee
-- =============================================================================
CREATE TABLE IF NOT EXISTS attendance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'half_day', 'leave') DEFAULT 'present' NOT NULL,
    check_in TIME DEFAULT NULL,
    check_out TIME DEFAULT NULL,
    work_hours DECIMAL(4,2) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    marked_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign keys
    CONSTRAINT fk_attendance_user 
        FOREIGN KEY (user_id) REFERENCES users(id) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_attendance_marker 
        FOREIGN KEY (marked_by) REFERENCES users(id) 
        ON DELETE SET NULL ON UPDATE CASCADE,
    
    -- Unique constraint to prevent duplicate entries
    UNIQUE KEY uk_user_date (user_id, date),
    
    -- Indexes
    INDEX idx_date (date),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Stores daily attendance records for employees';

-- =============================================================================
-- TABLE: tasks
-- Stores tasks assigned to employees
-- =============================================================================
CREATE TABLE IF NOT EXISTS tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    assigned_to INT UNSIGNED NOT NULL,
    assigned_by INT UNSIGNED NOT NULL,
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium' NOT NULL,
    status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending' NOT NULL,
    due_date DATE DEFAULT NULL,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign keys
    CONSTRAINT fk_task_assigned_to 
        FOREIGN KEY (assigned_to) REFERENCES users(id) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_task_assigned_by 
        FOREIGN KEY (assigned_by) REFERENCES users(id) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_assigned_to (assigned_to),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_due_date (due_date),
    INDEX idx_created_at (created_at)
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Stores tasks assigned to employees by administrators';

-- =============================================================================
-- TABLE: job_applications
-- Tracks job applications and hiring status
-- =============================================================================
CREATE TABLE IF NOT EXISTS job_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    resume_path VARCHAR(255) DEFAULT NULL,
    cover_letter TEXT DEFAULT NULL,
    expected_salary DECIMAL(10,2) DEFAULT NULL,
    experience_years INT UNSIGNED DEFAULT 0,
    skills TEXT DEFAULT NULL,
    education TEXT DEFAULT NULL,
    application_status ENUM('applied', 'reviewing', 'interview', 'hired', 'rejected') DEFAULT 'applied' NOT NULL,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    reviewed_by INT UNSIGNED DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    
    -- Foreign keys
    CONSTRAINT fk_application_user 
        FOREIGN KEY (user_id) REFERENCES users(id) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_application_reviewer 
        FOREIGN KEY (reviewed_by) REFERENCES users(id) 
        ON DELETE SET NULL ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_application_status (application_status),
    INDEX idx_applied_at (applied_at),
    INDEX idx_reviewed_at (reviewed_at)
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Tracks job applications and their status';

-- =============================================================================
-- TABLE: activity_logs
-- Records user activities for audit trail
-- =============================================================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key
    CONSTRAINT fk_log_user 
        FOREIGN KEY (user_id) REFERENCES users(id) 
        ON DELETE SET NULL ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Audit log for user activities';

-- =============================================================================
-- TABLE: user_sessions
-- Manages user sessions for security
-- =============================================================================
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key
    CONSTRAINT fk_session_user 
        FOREIGN KEY (user_id) REFERENCES users(id) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    -- Indexes
    UNIQUE KEY uk_session_token (session_token),
    INDEX idx_expires_at (expires_at),
    INDEX idx_user_id (user_id)
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Stores user session tokens for secure authentication';

-- =============================================================================
-- TABLE: notifications
-- System notifications for users
-- =============================================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info' NOT NULL,
    is_read TINYINT(1) DEFAULT 0 NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    
    -- Foreign key
    CONSTRAINT fk_notification_user 
        FOREIGN KEY (user_id) REFERENCES users(id) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='User notifications and alerts';

-- =============================================================================
-- DEFAULT DATA INSERTION
-- =============================================================================

-- Insert default admin user
-- Password: admin123 (hashed with bcrypt)
-- Note: In production, change this password immediately
INSERT INTO users (username, email, password, full_name, phone, role, status, department, position, joined_date, is_active) 
VALUES (
    'admin', 
    'admin@company.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'System Administrator', 
    '+1234567890',
    'admin', 
    'approved', 
    'IT Department',
    'System Admin',
    CURDATE(),
    1
) ON DUPLICATE KEY UPDATE id=id;

-- Insert sample employee users
-- Password for all: employee123
INSERT INTO users (username, email, password, full_name, phone, role, status, department, position, joined_date, is_active) 
VALUES 
(
    'john_doe', 
    'john@company.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'John Doe', 
    '+1987654321',
    'employee', 
    'approved', 
    'IT Department', 
    'Software Developer', 
    '2024-01-15',
    1
),
(
    'jane_smith', 
    'jane@company.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'Jane Smith', 
    '+1122334455',
    'employee', 
    'pending', 
    'HR Department', 
    'HR Manager', 
    NULL,
    1
),
(
    'mike_johnson', 
    'mike@company.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'Mike Johnson', 
    '+1555666777',
    'employee', 
    'approved', 
    'Sales Department', 
    'Sales Representative', 
    '2024-02-01',
    1
)
ON DUPLICATE KEY UPDATE id=id;

-- Get user IDs for sample data
SET @admin_id = (SELECT id FROM users WHERE username = 'admin' LIMIT 1);
SET @john_id = (SELECT id FROM users WHERE username = 'john_doe' LIMIT 1);
SET @jane_id = (SELECT id FROM users WHERE username = 'jane_smith' LIMIT 1);
SET @mike_id = (SELECT id FROM users WHERE username = 'mike_johnson' LIMIT 1);

-- Insert sample job applications
INSERT INTO job_applications (user_id, expected_salary, experience_years, skills, education, application_status, applied_at, reviewed_by, notes) 
VALUES 
(@john_id, 75000.00, 5, 'PHP, MySQL, JavaScript, HTML, CSS, React', 'Bachelor in Computer Science', 'hired', DATE_SUB(NOW(), INTERVAL 60 DAY), @admin_id, 'Excellent candidate, hired immediately'),
(@jane_id, 65000.00, 3, 'Recruitment, Employee Relations, HR Management, Payroll', 'Bachelor in Human Resources', 'applied', DATE_SUB(NOW(), INTERVAL 5 DAY), NULL, NULL),
(@mike_id, 55000.00, 2, 'Sales, Customer Relations, CRM, Negotiation', 'Bachelor in Business Administration', 'hired', DATE_SUB(NOW(), INTERVAL 30 DAY), @admin_id, 'Strong sales background')
ON DUPLICATE KEY UPDATE id=id;

-- Insert sample attendance records
INSERT INTO attendance (user_id, date, status, check_in, check_out, work_hours, notes, marked_by) 
VALUES 
-- John Doe attendance
(@john_id, CURDATE(), 'present', '09:00:00', '17:30:00', 8.50, 'Regular working day', @admin_id),
(@john_id, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present', '08:45:00', '17:15:00', 8.50, 'Completed project milestone', @admin_id),
(@john_id, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'late', '10:00:00', '18:00:00', 8.00, 'Traffic delay', @admin_id),
(@john_id, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'present', '09:00:00', '17:00:00', 8.00, 'Normal day', @admin_id),
(@john_id, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'present', '08:30:00', '17:30:00', 9.00, 'Worked extra hours', @admin_id),

-- Mike Johnson attendance
(@mike_id, CURDATE(), 'present', '09:15:00', '18:00:00', 8.75, 'Client meetings', @admin_id),
(@mike_id, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present', '09:00:00', '17:30:00', 8.50, 'Sales calls', @admin_id),
(@mike_id, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'absent', NULL, NULL, NULL, 'Sick leave', @admin_id)

ON DUPLICATE KEY UPDATE id=id;

-- Insert sample tasks
INSERT INTO tasks (title, description, assigned_to, assigned_by, priority, status, due_date, completed_at) 
VALUES 
(
    'Complete Database Schema Design', 
    'Design and implement the complete database structure for the new project including all tables, relationships, and indexes.', 
    @john_id, @admin_id, 'high', 'completed', DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)
),
(
    'Develop Login Module', 
    'Create secure login and authentication system with password hashing, session management, and role-based access control.', 
    @john_id, @admin_id, 'urgent', 'in_progress', DATE_ADD(CURDATE(), INTERVAL 3 DAY), NULL
),
(
    'Implement Employee Dashboard', 
    'Build the employee dashboard with attendance view, task list, and profile management features.', 
    @john_id, @admin_id, 'high', 'pending', DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL
),
(
    'Review Employee Applications', 
    'Review and process pending job applications. Schedule interviews for qualified candidates.', 
    @jane_id, @admin_id, 'medium', 'pending', DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL
),
(
    'Update Company Policies', 
    'Update employee handbook with new remote work policies and benefits information.', 
    @jane_id, @admin_id, 'low', 'pending', DATE_ADD(CURDATE(), INTERVAL 14 DAY), NULL
),
(
    'Q1 Sales Report', 
    'Prepare comprehensive sales report for Q1 including revenue, targets, and growth analysis.', 
    @mike_id, @admin_id, 'high', 'in_progress', DATE_ADD(CURDATE(), INTERVAL 2 DAY), NULL
),
(
    'Client Follow-up Calls', 
    'Make follow-up calls to all clients from last month to ensure satisfaction.', 
    @mike_id, @admin_id, 'medium', 'completed', DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)
)
ON DUPLICATE KEY UPDATE id=id;

-- Insert sample activity logs
INSERT INTO activity_logs (user_id, action, details, ip_address) 
VALUES 
(@admin_id, 'System Setup', 'Database initialized with default admin user and sample data', '127.0.0.1'),
(@john_id, 'Login', 'Employee logged in successfully', '192.168.1.100'),
(@admin_id, 'Task Created', 'Created new task: Complete Database Schema Design', '127.0.0.1'),
(@admin_id, 'Attendance Marked', 'Marked attendance for John Doe', '127.0.0.1'),
(@mike_id, 'Task Completed', 'Completed task: Client Follow-up Calls', '192.168.1.102')
ON DUPLICATE KEY UPDATE id=id;

-- Insert sample notifications
INSERT INTO notifications (user_id, title, message, type, is_read, created_at) 
VALUES 
(@john_id, 'New Task Assigned', 'You have been assigned a new task: Develop Login Module', 'info', 0, NOW()),
(@john_id, 'Task Completed', 'Your task "Complete Database Schema Design" has been marked as completed', 'success', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(@jane_id, 'Welcome!', 'Welcome to the team! Your application is being reviewed.', 'info', 0, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(@mike_id, 'Task Due Soon', 'Your task "Q1 Sales Report" is due in 2 days', 'warning', 0, DATE_SUB(NOW(), INTERVAL 1 DAY))
ON DUPLICATE KEY UPDATE id=id;

-- =============================================================================
-- VIEWS FOR COMMON QUERIES
-- =============================================================================

-- View: Employee summary with statistics
CREATE OR REPLACE VIEW v_employee_summary AS
SELECT 
    u.id,
    u.username,
    u.full_name,
    u.email,
    u.department,
    u.position,
    u.status,
    u.joined_date,
    COUNT(DISTINCT a.id) as total_attendance_days,
    COUNT(DISTINCT t.id) as total_tasks,
    SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks
FROM users u
LEFT JOIN attendance a ON u.id = a.user_id
LEFT JOIN tasks t ON u.id = t.assigned_to
WHERE u.role = 'employee'
GROUP BY u.id;

-- View: Today's attendance overview
CREATE OR REPLACE VIEW v_today_attendance AS
SELECT 
    a.*,
    u.full_name,
    u.department,
    u.position
FROM attendance a
JOIN users u ON a.user_id = u.id
WHERE a.date = CURDATE();

-- View: Pending tasks with employee info
CREATE OR REPLACE VIEW v_pending_tasks AS
SELECT 
    t.*,
    u1.full_name as assigned_to_name,
    u2.full_name as assigned_by_name
FROM tasks t
JOIN users u1 ON t.assigned_to = u1.id
JOIN users u2 ON t.assigned_by = u2.id
WHERE t.status IN ('pending', 'in_progress')
ORDER BY 
    FIELD(t.priority, 'urgent', 'high', 'medium', 'low'),
    t.due_date ASC;

-- =============================================================================
-- STORED PROCEDURES
-- =============================================================================

DELIMITER //

-- Procedure: Get employee attendance summary
CREATE PROCEDURE IF NOT EXISTS sp_get_employee_attendance(
    IN p_user_id INT,
    IN p_start_date DATE,
    IN p_end_date DATE
)
BEGIN
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_days,
        SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_days,
        AVG(work_hours) as avg_work_hours
    FROM attendance
    WHERE user_id = p_user_id
    AND date BETWEEN p_start_date AND p_end_date;
END //

-- Procedure: Mark attendance for employee
CREATE PROCEDURE IF NOT EXISTS sp_mark_attendance(
    IN p_user_id INT,
    IN p_date DATE,
    IN p_status VARCHAR(20),
    IN p_check_in TIME,
    IN p_check_out TIME,
    IN p_notes TEXT,
    IN p_marked_by INT
)
BEGIN
    DECLARE v_existing_id INT;
    DECLARE v_work_hours DECIMAL(4,2);
    
    -- Calculate work hours
    IF p_check_in IS NOT NULL AND p_check_out IS NOT NULL THEN
        SET v_work_hours = TIMESTAMPDIFF(MINUTE, p_check_in, p_check_out) / 60;
    ELSE
        SET v_work_hours = NULL;
    END IF;
    
    -- Check if record exists
    SELECT id INTO v_existing_id 
    FROM attendance 
    WHERE user_id = p_user_id AND date = p_date;
    
    IF v_existing_id IS NOT NULL THEN
        -- Update existing record
        UPDATE attendance 
        SET status = p_status,
            check_in = p_check_in,
            check_out = p_check_out,
            work_hours = v_work_hours,
            notes = p_notes,
            marked_by = p_marked_by
        WHERE id = v_existing_id;
    ELSE
        -- Insert new record
        INSERT INTO attendance (user_id, date, status, check_in, check_out, work_hours, notes, marked_by)
        VALUES (p_user_id, p_date, p_status, p_check_in, p_check_out, v_work_hours, p_notes, p_marked_by);
    END IF;
END //

DELIMITER ;

-- =============================================================================
-- END OF DATABASE SCHEMA
-- =============================================================================
