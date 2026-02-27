<?php
/**
 * Employee Manager - Admin Dashboard
 * Features: Attendance control, Task assignment, View job applications, View employees
 */

require_once 'config.php';
requireAdmin();

$db = getDB();
$errors = [];
$success = '';

// Handle Logout
if (isset($_GET['logout'])) {
    logActivity($_SESSION['user_id'], 'Logout', 'Admin logged out');
    session_destroy();
    redirect('auth.php');
}

// Handle Attendance Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_attendance') {
    $userId = intval($_POST['user_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $status = $_POST['status'] ?? 'present';
    $checkIn = $_POST['check_in'] ?: null;
    $checkOut = $_POST['check_out'] ?: null;
    $notes = sanitize($_POST['notes'] ?? '');
    
    if ($userId > 0 && !empty($date)) {
        // Check if record exists
        $existing = $db->fetchOne(
            "SELECT id FROM attendance WHERE user_id = ? AND date = ?",
            [$userId, $date]
        );
        
        if ($existing) {
            $db->execute(
                "UPDATE attendance SET status = ?, check_in = ?, check_out = ?, notes = ?, marked_by = ? WHERE id = ?",
                [$status, $checkIn, $checkOut, $notes, $_SESSION['user_id'], $existing['id']]
            );
        } else {
            $db->execute(
                "INSERT INTO attendance (user_id, date, status, check_in, check_out, notes, marked_by) VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$userId, $date, $status, $checkIn, $checkOut, $notes, $_SESSION['user_id']]
            );
        }
        
        logActivity($_SESSION['user_id'], 'Attendance Updated', "User ID: $userId, Date: $date, Status: $status");
        $success = 'Attendance updated successfully!';
    } else {
        $errors[] = 'Please select an employee and date';
    }
}

// Handle Task Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_task') {
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $assignedTo = intval($_POST['assigned_to'] ?? 0);
    $priority = $_POST['priority'] ?? 'medium';
    $dueDate = $_POST['due_date'] ?: null;
    
    if (empty($title)) {
        $errors[] = 'Task title is required';
    }
    if ($assignedTo <= 0) {
        $errors[] = 'Please select an employee';
    }
    
    if (empty($errors)) {
        $db->execute(
            "INSERT INTO tasks (title, description, assigned_to, assigned_by, priority, due_date, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$title, $description, $assignedTo, $_SESSION['user_id'], $priority, $dueDate]
        );
        
        logActivity($_SESSION['user_id'], 'Task Assigned', "Task: $title, Assigned to: $assignedTo");
        $success = 'Task assigned successfully!';
    }
}

// Handle Employee Approval/Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_application') {
    $appId = intval($_POST['application_id'] ?? 0);
    $newStatus = $_POST['new_status'] ?? '';
    $notes = sanitize($_POST['notes'] ?? '');
    
    if ($appId > 0 && in_array($newStatus, ['approved', 'rejected', 'reviewing', 'interview', 'hired'])) {
        $db->execute(
            "UPDATE job_applications SET application_status = ?, notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?",
            [$newStatus, $notes, $_SESSION['user_id'], $appId]
        );
        
        // Update user status if approved or rejected
        $app = $db->fetchOne("SELECT user_id FROM job_applications WHERE id = ?", [$appId]);
        if ($app) {
            if ($newStatus === 'approved' || $newStatus === 'hired') {
                $db->execute("UPDATE users SET status = 'approved', joined_date = CURDATE() WHERE id = ?", [$app['user_id']]);
            } elseif ($newStatus === 'rejected') {
                $db->execute("UPDATE users SET status = 'rejected' WHERE id = ?", [$app['user_id']]);
            }
        }
        
        logActivity($_SESSION['user_id'], 'Application Updated', "Application ID: $appId, Status: $newStatus");
        $success = 'Application status updated!';
    }
}

// Get all approved employees
$employees = $db->fetchAll(
    "SELECT u.*, 
        (SELECT COUNT(*) FROM attendance WHERE user_id = u.id AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) as attendance_count,
        (SELECT COUNT(*) FROM tasks WHERE assigned_to = u.id AND status != 'completed') as pending_tasks
     FROM users u 
     WHERE u.role = 'employee' 
     ORDER BY u.created_at DESC"
);

// Get job applications
$applications = $db->fetchAll(
    "SELECT ja.*, u.username, u.email, u.full_name, u.phone, u.department, u.position, u.created_at as user_created
     FROM job_applications ja 
     JOIN users u ON ja.user_id = u.id 
     ORDER BY ja.applied_at DESC"
);

// Get attendance records for today
$todayAttendance = $db->fetchAll(
    "SELECT a.*, u.full_name, u.department 
     FROM attendance a 
     JOIN users u ON a.user_id = u.id 
     WHERE a.date = CURDATE()
     ORDER BY u.full_name"
);

// Get all tasks
$allTasks = $db->fetchAll(
    "SELECT t.*, u1.full_name as assigned_to_name, u2.full_name as assigned_by_name
     FROM tasks t 
     JOIN users u1 ON t.assigned_to = u1.id 
     JOIN users u2 ON t.assigned_by = u2.id 
     ORDER BY t.created_at DESC"
);

// Get statistics
$stats = $db->fetchOne(
    "SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'employee') as total_employees,
        (SELECT COUNT(*) FROM users WHERE role = 'employee' AND status = 'approved') as approved_employees,
        (SELECT COUNT(*) FROM users WHERE role = 'employee' AND status = 'pending') as pending_employees,
        (SELECT COUNT(*) FROM tasks WHERE status != 'completed') as active_tasks,
        (SELECT COUNT(*) FROM attendance WHERE date = CURDATE()) as today_attendance
    FROM DUAL"
);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .tab-nav {
            display: flex;
            gap: 0.5rem;
            border-bottom: 1px solid var(--gray-200);
            margin-bottom: 1.5rem;
            overflow-x: auto;
        }
        .tab-btn {
            padding: 0.75rem 1.25rem;
            background: none;
            border: none;
            border-bottom: 2px solid transparent;
            color: var(--gray-600);
            font-weight: 500;
            cursor: pointer;
            white-space: nowrap;
            transition: var(--transition);
        }
        .tab-btn:hover {
            color: var(--primary-color);
        }
        .tab-btn.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="admin.php" class="navbar-brand">
                <i class="fas fa-users-cog"></i>
                <?php echo APP_NAME; ?> - Admin
            </a>
            <ul class="navbar-nav">
                <li><a href="admin.php" class="nav-link active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="?logout=1" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="#overview" class="sidebar-link active" onclick="showTab('overview')">
                        <i class="fas fa-chart-line"></i> Overview
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="#attendance" class="sidebar-link" onclick="showTab('attendance')">
                        <i class="fas fa-clipboard-check"></i> Attendance Control
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="#tasks" class="sidebar-link" onclick="showTab('tasks')">
                        <i class="fas fa-tasks"></i> Assign Tasks
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="#applications" class="sidebar-link" onclick="showTab('applications')">
                        <i class="fas fa-user-plus"></i> Job Applications
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="#employees" class="sidebar-link" onclick="showTab('employees')">
                        <i class="fas fa-users"></i> Employees List
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Flash Messages -->
            <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>" data-auto-hide="5000">
                <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $flash['message']; ?>
            </div>
            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <ul style="margin: 0.5rem 0 0 1.5rem;">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Success Message -->
            <?php if ($success): ?>
            <div class="alert alert-success" data-auto-hide="5000">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
            <?php endif; ?>

            <!-- Welcome -->
            <div class="mb-4">
                <h1>Welcome, Administrator!</h1>
                <p class="text-muted">Manage your team efficiently from this dashboard.</p>
            </div>

            <!-- Tab Navigation -->
            <div class="tab-nav">
                <button class="tab-btn active" onclick="showTab('overview')" data-tab="overview">
                    <i class="fas fa-chart-line"></i> Overview
                </button>
                <button class="tab-btn" onclick="showTab('attendance')" data-tab="attendance">
                    <i class="fas fa-clipboard-check"></i> Attendance
                </button>
                <button class="tab-btn" onclick="showTab('tasks')" data-tab="tasks">
                    <i class="fas fa-tasks"></i> Tasks
                </button>
                <button class="tab-btn" onclick="showTab('applications')" data-tab="applications">
                    <i class="fas fa-user-plus"></i> Applications
                </button>
                <button class="tab-btn" onclick="showTab('employees')" data-tab="employees">
                    <i class="fas fa-users"></i> Employees
                </button>
            </div>

            <!-- Overview Tab -->
            <div id="overview" class="tab-content active">
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_employees']; ?></h3>
                            <p>Total Employees</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['approved_employees']; ?></h3>
                            <p>Approved Employees</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon warning">
                            <i class="fas fa-user-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['pending_employees']; ?></h3>
                            <p>Pending Approval</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon danger">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['active_tasks']; ?></h3>
                            <p>Active Tasks</p>
                        </div>
                    </div>
                </div>

                <!-- Today's Attendance Summary -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><i class="fas fa-calendar-day"></i> Today's Attendance</h4>
                    </div>
                    <div class="card-body">
                        <p><strong><?php echo count($todayAttendance); ?></strong> employees marked attendance today</p>
                    </div>
                </div>
            </div>

            <!-- Attendance Control Tab -->
            <div id="attendance" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><i class="fas fa-clipboard-check"></i> Mark Attendance</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="hidden" name="action" value="update_attendance">
                            
                            <div class="form-group">
                                <label class="form-label">Select Employee</label>
                                <select name="user_id" class="form-control" required>
                                    <option value="">-- Select Employee --</option>
                                    <?php foreach ($employees as $emp): ?>
                                    <option value="<?php echo $emp['id']; ?>">
                                        <?php echo htmlspecialchars($emp['full_name']); ?> 
                                        (<?php echo htmlspecialchars($emp['department'] ?? 'No Dept'); ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control" required>
                                    <option value="present">Present</option>
                                    <option value="absent">Absent</option>
                                    <option value="late">Late</option>
                                    <option value="half_day">Half Day</option>
                                    <option value="leave">Leave</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Check-in Time</label>
                                <input type="time" name="check_in" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Check-out Time</label>
                                <input type="time" name="check_out" class="form-control">
                            </div>
                            
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                            </div>
                            
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Attendance
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Today's Attendance Records -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h4 class="card-title"><i class="fas fa-list"></i> Today's Attendance Records</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table" id="attendance-table">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Status</th>
                                        <th>Check-in</th>
                                        <th>Check-out</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($todayAttendance as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['department'] ?? '-'); ?></td>
                                        <td><?php echo statusBadge($record['status']); ?></td>
                                        <td><?php echo $record['check_in'] ?: '-'; ?></td>
                                        <td><?php echo $record['check_out'] ?: '-'; ?></td>
                                        <td><?php echo htmlspecialchars($record['notes'] ?? '-'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($todayAttendance)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No attendance records for today</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tasks Tab -->
            <div id="tasks" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><i class="fas fa-plus-circle"></i> Assign New Task</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="assign_task">
                            
                            <div class="form-group">
                                <label class="form-label">Task Title</label>
                                <input type="text" name="title" class="form-control" placeholder="Enter task title" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Task description..."></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Assign To</label>
                                        <select name="assigned_to" class="form-control" required>
                                            <option value="">-- Select Employee --</option>
                                            <?php foreach ($employees as $emp): ?>
                                            <?php if ($emp['status'] === 'approved'): ?>
                                            <option value="<?php echo $emp['id']; ?>">
                                                <?php echo htmlspecialchars($emp['full_name']); ?>
                                            </option>
                                            <?php endif; ?>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Priority</label>
                                        <select name="priority" class="form-control" required>
                                            <option value="low">Low</option>
                                            <option value="medium" selected>Medium</option>
                                            <option value="high">High</option>
                                            <option value="urgent">Urgent</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Due Date</label>
                                        <input type="date" name="due_date" class="form-control">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Assign Task
                            </button>
                        </form>
                    </div>
                </div>

                <!-- All Tasks -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h4 class="card-title"><i class="fas fa-list"></i> All Tasks</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table" id="tasks-table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Assigned To</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Due Date</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allTasks as $task): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($task['title']); ?></td>
                                        <td><?php echo htmlspecialchars($task['assigned_to_name']); ?></td>
                                        <td><?php echo statusBadge($task['priority']); ?></td>
                                        <td><?php echo statusBadge($task['status']); ?></td>
                                        <td><?php echo $task['due_date'] ? formatDate($task['due_date']) : '-'; ?></td>
                                        <td><?php echo formatDate($task['created_at']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($allTasks)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No tasks assigned yet</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Applications Tab -->
            <div id="applications" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><i class="fas fa-user-plus"></i> Job Applications</h4>
                        <p class="card-subtitle">Review and process employee applications</p>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table" id="applications-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Department</th>
                                        <th>Position</th>
                                        <th>Applied On</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $app): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($app['email']); ?></td>
                                        <td><?php echo htmlspecialchars($app['department'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($app['position'] ?? '-'); ?></td>
                                        <td><?php echo formatDate($app['applied_at']); ?></td>
                                        <td><?php echo statusBadge($app['application_status']); ?></td>
                                        <td>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="action" value="update_application">
                                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                                <select name="new_status" class="form-control form-control-sm" style="width: auto; display: inline-block;" onchange="this.form.submit()">
                                                    <option value="">Update Status</option>
                                                    <option value="reviewing">Reviewing</option>
                                                    <option value="interview">Interview</option>
                                                    <option value="hired">Hire</option>
                                                    <option value="rejected">Reject</option>
                                                </select>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($applications)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No job applications found</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Employees Tab -->
            <div id="employees" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><i class="fas fa-users"></i> Employees List</h4>
                        <p class="card-subtitle">View and manage all employees</p>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table" id="employees-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Department</th>
                                        <th>Position</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                        <th>Pending Tasks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($employees as $emp): ?>
                                    <tr>
                                        <td><?php echo $emp['id']; ?></td>
                                        <td><?php echo htmlspecialchars($emp['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($emp['email']); ?></td>
                                        <td><?php echo htmlspecialchars($emp['department'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($emp['position'] ?? '-'); ?></td>
                                        <td><?php echo statusBadge($emp['status']); ?></td>
                                        <td><?php echo $emp['joined_date'] ? formatDate($emp['joined_date']) : '-'; ?></td>
                                        <td><?php echo $emp['pending_tasks']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($employees)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">No employees found</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Footer -->
    <footer style="background: var(--white); border-top: 1px solid var(--gray-200); padding: 1rem 0; text-align: center;">
        <div class="container">
            <p style="margin: 0; color: var(--gray-500); font-size: 0.875rem;">
                &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. Admin Panel.
            </p>
        </div>
    </footer>

    <script src="script.js"></script>
    <script>
        // Tab switching functionality
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to button
            document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
            
            // Update URL hash
            window.location.hash = tabName;
        }
        
        // Check URL hash on load
        document.addEventListener('DOMContentLoaded', function() {
            const hash = window.location.hash.substring(1);
            if (hash && document.getElementById(hash)) {
                showTab(hash);
            }
        });
    </script>
</body>
</html>
