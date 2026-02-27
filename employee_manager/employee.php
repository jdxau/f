<?php
/**
 * Employee Manager - Employee Dashboard
 * Displays attendance list and assigned tasks
 */

require_once 'config.php';
requireEmployee();

$db = getDB();
$userId = $_SESSION['user_id'];

// Handle task completion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'complete_task') {
    $taskId = intval($_POST['task_id'] ?? 0);
    
    if ($taskId > 0) {
        // Verify task belongs to this employee
        $task = $db->fetchOne(
            "SELECT id FROM tasks WHERE id = ? AND assigned_to = ?",
            [$taskId, $userId]
        );
        
        if ($task) {
            $db->execute(
                "UPDATE tasks SET status = 'completed', completed_at = NOW() WHERE id = ?",
                [$taskId]
            );
            logActivity($userId, 'Task Completed', 'Task ID: ' . $taskId);
            setFlash('success', 'Task marked as completed!');
        } else {
            setFlash('error', 'Task not found or access denied.');
        }
    }
    redirect('employee.php');
}

// Get employee details
$employee = $db->fetchOne(
    "SELECT u.*, ja.application_status, ja.applied_at 
     FROM users u 
     LEFT JOIN job_applications ja ON u.id = ja.user_id 
     WHERE u.id = ?",
    [$userId]
);

// Get attendance records (last 30 days)
$attendanceRecords = $db->fetchAll(
    "SELECT a.*, u.full_name as marked_by_name 
     FROM attendance a 
     LEFT JOIN users u ON a.marked_by = u.id 
     WHERE a.user_id = ? 
     AND a.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     ORDER BY a.date DESC",
    [$userId]
);

// Calculate attendance statistics
$attendanceStats = $db->fetchOne(
    "SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_days
     FROM attendance 
     WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
    [$userId]
);

// Get assigned tasks
$tasks = $db->fetchAll(
    "SELECT t.*, u.full_name as assigned_by_name 
     FROM tasks t 
     JOIN users u ON t.assigned_by = u.id 
     WHERE t.assigned_to = ? 
     ORDER BY 
        CASE t.priority 
            WHEN 'urgent' THEN 1 
            WHEN 'high' THEN 2 
            WHEN 'medium' THEN 3 
            WHEN 'low' THEN 4 
        END,
        t.due_date ASC",
    [$userId]
);

// Get task statistics
$taskStats = $db->fetchOne(
    "SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks
     FROM tasks 
     WHERE assigned_to = ?",
    [$userId]
);

// Get today's attendance
$todayAttendance = $db->fetchOne(
    "SELECT * FROM attendance WHERE user_id = ? AND date = CURDATE()",
    [$userId]
);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .task-item {
            background: white;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius);
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: var(--transition);
        }
        .task-item:hover {
            border-color: var(--primary-light);
            box-shadow: var(--shadow-sm);
        }
        .task-item.completed {
            background: #f0fdf4;
            border-color: var(--success-color);
            opacity: 0.8;
        }
        .task-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 0.75rem;
        }
        .task-title {
            font-weight: 600;
            color: var(--gray-800);
            font-size: 1.1rem;
        }
        .task-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.875rem;
            color: var(--gray-500);
            margin-bottom: 0.75rem;
            flex-wrap: wrap;
        }
        .task-meta span {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .task-description {
            color: var(--gray-600);
            font-size: 0.95rem;
            margin-bottom: 1rem;
            line-height: 1.6;
        }
        .attendance-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            background: white;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius);
            margin-bottom: 0.75rem;
        }
        .attendance-date {
            font-weight: 500;
            color: var(--gray-700);
        }
        .attendance-time {
            font-size: 0.875rem;
            color: var(--gray-500);
        }
        .status-present { color: var(--success-color); }
        .status-absent { color: var(--danger-color); }
        .status-late { color: var(--warning-color); }
        .status-leave { color: var(--gray-500); }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="employee.php" class="navbar-brand">
                <i class="fas fa-users-cog"></i>
                <?php echo APP_NAME; ?>
            </a>
            <ul class="navbar-nav">
                <li><a href="employee.php" class="nav-link active"><i class="fas fa-home"></i> Dashboard</a></li>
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
                    <a href="#attendance" class="sidebar-link active">
                        <i class="fas fa-clipboard-check"></i>
                        My Attendance
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="#tasks" class="sidebar-link">
                        <i class="fas fa-tasks"></i>
                        My Tasks
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="#profile" class="sidebar-link">
                        <i class="fas fa-user"></i>
                        Profile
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

            <!-- Welcome Section -->
            <div class="mb-4">
                <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_fullname']); ?>!</h1>
                <p class="text-muted">
                    <i class="fas fa-briefcase"></i> 
                    <?php echo htmlspecialchars($employee['position'] ?? 'Employee'); ?> 
                    <?php if ($employee['department']): ?>
                    | <?php echo htmlspecialchars($employee['department']); ?>
                    <?php endif; ?>
                </p>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $attendanceStats['present_days'] ?? 0; ?></h3>
                        <p>Present Days (30d)</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $taskStats['completed_tasks'] ?? 0; ?></h3>
                        <p>Tasks Completed</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo ($taskStats['pending_tasks'] ?? 0) + ($taskStats['in_progress_tasks'] ?? 0); ?></h3>
                        <p>Pending Tasks</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php 
                            $total = $attendanceStats['total_days'] ?? 0;
                            $present = $attendanceStats['present_days'] ?? 0;
                            echo $total > 0 ? round(($present / $total) * 100) : 0;
                        ?>%</h3>
                        <p>Attendance Rate</p>
                    </div>
                </div>
            </div>

            <!-- Today's Status -->
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-calendar-day"></i> Today's Status</h4>
                </div>
                <div class="card-body">
                    <?php if ($todayAttendance): ?>
                    <div class="flex items-center gap-4">
                        <div>
                            <span class="badge badge-<?php echo $todayAttendance['status']; ?>" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                <?php echo ucfirst($todayAttendance['status']); ?>
                            </span>
                        </div>
                        <div class="text-muted">
                            <?php if ($todayAttendance['check_in']): ?>
                            <i class="fas fa-sign-in-alt"></i> Check-in: <?php echo $todayAttendance['check_in']; ?>
                            <?php endif; ?>
                            <?php if ($todayAttendance['check_out']): ?>
                            &nbsp;| <i class="fas fa-sign-out-alt"></i> Check-out: <?php echo $todayAttendance['check_out']; ?>
                            <?php endif; ?>
                        </div>
                        <?php if ($todayAttendance['notes']): ?>
                        <div class="text-muted">
                            <i class="fas fa-sticky-note"></i> <?php echo htmlspecialchars($todayAttendance['notes']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-muted mb-0">
                        <i class="fas fa-info-circle"></i> 
                        Attendance not marked yet for today. Please contact your administrator.
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- Attendance Section -->
                <section id="attendance">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><i class="fas fa-clipboard-check"></i> My Attendance</h4>
                            <p class="card-subtitle">Last 30 days attendance records</p>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($attendanceRecords)): ?>
                            <div class="mb-3">
                                <div class="flex gap-2 text-sm">
                                    <span><i class="fas fa-circle status-present"></i> Present</span>
                                    <span><i class="fas fa-circle status-absent"></i> Absent</span>
                                    <span><i class="fas fa-circle status-late"></i> Late</span>
                                    <span><i class="fas fa-circle status-leave"></i> Leave</span>
                                </div>
                            </div>
                            <?php foreach (array_slice($attendanceRecords, 0, 10) as $record): ?>
                            <div class="attendance-item">
                                <div>
                                    <div class="attendance-date">
                                        <?php echo formatDate($record['date'], 'M d, Y (D)'); ?>
                                    </div>
                                    <?php if ($record['check_in']): ?>
                                    <div class="attendance-time">
                                        <i class="fas fa-clock"></i> 
                                        <?php echo $record['check_in']; ?> 
                                        <?php if ($record['check_out']): ?>
                                        - <?php echo $record['check_out']; ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <span class="badge badge-<?php echo $record['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $record['status'])); ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <?php if (count($attendanceRecords) > 10): ?>
                            <div class="text-center mt-3">
                                <span class="text-muted text-sm">
                                    Showing 10 of <?php echo count($attendanceRecords); ?> records
                                </span>
                            </div>
                            <?php endif; ?>
                            <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times" style="font-size: 3rem; color: var(--gray-300);"></i>
                                <p class="text-muted mt-2">No attendance records found</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <!-- Tasks Section -->
                <section id="tasks">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><i class="fas fa-tasks"></i> My Tasks</h4>
                            <p class="card-subtitle">Tasks assigned by administrator</p>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($tasks)): ?>
                                <?php foreach ($tasks as $task): ?>
                                <div class="task-item <?php echo $task['status'] === 'completed' ? 'completed' : ''; ?>">
                                    <div class="task-header">
                                        <div>
                                            <div class="task-title"><?php echo htmlspecialchars($task['title']); ?></div>
                                        </div>
                                        <div>
                                            <?php if ($task['status'] !== 'completed'): ?>
                                            <span class="badge badge-<?php echo $task['priority']; ?>">
                                                <?php echo ucfirst($task['priority']); ?>
                                            </span>
                                            <?php else: ?>
                                            <span class="badge badge-success">
                                                <i class="fas fa-check"></i> Completed
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="task-meta">
                                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($task['assigned_by_name']); ?></span>
                                        <span><i class="fas fa-calendar"></i> Due: <?php echo $task['due_date'] ? formatDate($task['due_date']) : 'No due date'; ?></span>
                                        <span><i class="fas fa-flag"></i> <?php echo ucfirst($task['status']); ?></span>
                                    </div>
                                    
                                    <?php if ($task['description']): ?>
                                    <div class="task-description">
                                        <?php echo nl2br(htmlspecialchars($task['description'])); ?>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($task['status'] !== 'completed' && $task['status'] !== 'cancelled'): ?>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="action" value="complete_task">
                                        <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Mark this task as completed?')">
                                            <i class="fas fa-check"></i> Mark Complete
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($task['completed_at']): ?>
                                    <div class="text-muted text-sm mt-2">
                                        <i class="fas fa-check-double"></i> Completed on: <?php echo formatDateTime($task['completed_at']); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-clipboard-list" style="font-size: 3rem; color: var(--gray-300);"></i>
                                <p class="text-muted mt-2">No tasks assigned yet</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Profile Section -->
            <section id="profile" class="mt-4">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"><i class="fas fa-user"></i> My Profile</h4>
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p><strong><i class="fas fa-user"></i> Full Name:</strong> <?php echo htmlspecialchars($employee['full_name']); ?></p>
                                <p><strong><i class="fas fa-envelope"></i> Email:</strong> <?php echo htmlspecialchars($employee['email']); ?></p>
                                <p><strong><i class="fas fa-phone"></i> Phone:</strong> <?php echo htmlspecialchars($employee['phone'] ?? 'Not set'); ?></p>
                            </div>
                            <div>
                                <p><strong><i class="fas fa-building"></i> Department:</strong> <?php echo htmlspecialchars($employee['department'] ?? 'Not assigned'); ?></p>
                                <p><strong><i class="fas fa-briefcase"></i> Position:</strong> <?php echo htmlspecialchars($employee['position'] ?? 'Not assigned'); ?></p>
                                <p><strong><i class="fas fa-calendar-alt"></i> Joined:</strong> <?php echo $employee['joined_date'] ? formatDate($employee['joined_date']) : 'Not set'; ?></p>
                            </div>
                        </div>
                        <div class="mt-3">
                            <p><strong><i class="fas fa-info-circle"></i> Account Status:</strong> 
                                <span class="badge badge-<?php echo $employee['status']; ?>">
                                    <?php echo ucfirst($employee['status']); ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Footer -->
    <footer style="background: var(--white); border-top: 1px solid var(--gray-200); padding: 1rem 0; text-align: center;">
        <div class="container">
            <p style="margin: 0; color: var(--gray-500); font-size: 0.875rem;">
                &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.
            </p>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>
