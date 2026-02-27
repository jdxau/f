<?php
/**
 * Employee Manager - Authentication Page
 * Login and Signup functionality for Employees and Admins
 * 
 * This file handles:
 * - User login with username/email and password
 * - New user registration with role selection
 * - Form validation and error handling
 * - Session management
 * - Password hashing for security
 */

require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$db = getDB();
$errors = [];
$success = '';

/**
 * Handle Login Form Submission
 * Validates credentials and creates user session
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Validate input
    if (empty($username)) {
        $errors[] = 'Username or email is required';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    
    // Attempt login if no validation errors
    if (empty($errors)) {
        // Check user credentials - allow login with username or email
        $user = $db->fetchOne(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1",
            [$username, $username]
        );
        
        if ($user && password_verify($password, $user['password'])) {
            // Check if employee is approved
            if ($user['role'] === 'employee' && $user['status'] !== 'approved') {
                $errors[] = 'Your account is pending approval. Please wait for admin confirmation.';
            } else {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_username'] = $user['username'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_fullname'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_status'] = $user['status'];
                $_SESSION['login_time'] = time();
                
                // Update last login timestamp
                $db->execute("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
                
                // Log the login activity
                logActivity($user['id'], 'Login', 'User logged in successfully from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
                
                // Set remember me cookie if requested
                if ($remember) {
                    $token = generateToken(32);
                    setcookie('remember_token', $token, time() + 30 * 24 * 60 * 60, '/', '', false, true);
                }
                
                // Set success message and redirect
                setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
                redirect('dashboard.php');
            }
        } else {
            $errors[] = 'Invalid username or password';
            // Log failed login attempt
            error_log("Failed login attempt for username: $username from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
        }
    }
}

/**
 * Handle Signup Form Submission
 * Creates new user account with validation
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'signup') {
    $username = sanitize($_POST['username'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $fullName = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'employee';
    $department = sanitize($_POST['department'] ?? '');
    $position = sanitize($_POST['position'] ?? '');
    $termsAccepted = isset($_POST['terms']);
    
    // Validation - Username
    if (empty($username)) {
        $errors[] = 'Username is required';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters long';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username can only contain letters, numbers, and underscores';
    }
    
    // Validation - Email
    if (empty($email)) {
        $errors[] = 'Email address is required';
    } elseif (!isValidEmail($email)) {
        $errors[] = 'Please enter a valid email address';
    } elseif (strlen($email) > 100) {
        $errors[] = 'Email address is too long';
    }
    
    // Validation - Password
    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long';
    } elseif (strlen($password) > 100) {
        $errors[] = 'Password is too long';
    }
    
    // Validation - Confirm Password
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match';
    }
    
    // Validation - Full Name
    if (empty($fullName)) {
        $errors[] = 'Full name is required';
    } elseif (strlen($fullName) < 2) {
        $errors[] = 'Full name must be at least 2 characters long';
    }
    
    // Validation - Terms
    if (!$termsAccepted) {
        $errors[] = 'You must accept the Terms of Service and Privacy Policy';
    }
    
    // Validation - Role
    if (!in_array($role, ['employee', 'admin'])) {
        $errors[] = 'Invalid role selected';
    }
    
    // Check if username already exists
    $existingUser = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
    if ($existingUser) {
        $errors[] = 'Username already exists. Please choose a different one.';
    }
    
    // Check if email already exists
    $existingEmail = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
    if ($existingEmail) {
        $errors[] = 'Email address is already registered. Please use a different email or login.';
    }
    
    // If no errors, create user account
    if (empty($errors)) {
        // Hash password using bcrypt
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        // Admin accounts are auto-approved, employees need approval
        $status = ($role === 'admin') ? 'approved' : 'pending';
        
        try {
            $db->beginTransaction();
            
            // Insert user record
            $userId = $db->insert(
                "INSERT INTO users (username, email, password, full_name, phone, role, status, department, position, created_at, is_active) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)",
                [$username, $email, $hashedPassword, $fullName, $phone, $role, $status, $department, $position]
            );
            
            if ($userId) {
                // Create job application record for employees
                if ($role === 'employee') {
                    $db->execute(
                        "INSERT INTO job_applications (user_id, application_status, applied_at) VALUES (?, 'applied', NOW())",
                        [$userId]
                    );
                }
                
                // Log account creation
                logActivity($userId, 'Account Created', 'New ' . $role . ' account created: ' . $username);
                
                $db->commit();
                
                // Set success message
                if ($role === 'employee') {
                    $success = 'Account created successfully! Your application is pending admin approval. You will be able to login once approved.';
                } else {
                    $success = 'Admin account created successfully! You can now login with your credentials.';
                }
            } else {
                $db->rollback();
                $errors[] = 'Failed to create account. Please try again later.';
            }
        } catch (Exception $e) {
            $db->rollback();
            $errors[] = 'An error occurred while creating your account. Please try again.';
            error_log('Signup error: ' . $e->getMessage());
        }
    }
}

// Determine active tab from URL parameter
$activeTab = $_GET['tab'] ?? 'login';
if (!in_array($activeTab, ['login', 'signup'])) {
    $activeTab = 'login';
}

// Get flash messages
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login to Employee Manager - Employee Management System">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            padding: 2rem;
        }
        .login-box {
            width: 100%;
            max-width: 480px;
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
        }
        .login-header {
            background: var(--gray-50);
            padding: 2.5rem 2rem;
            text-align: center;
            border-bottom: 1px solid var(--gray-200);
        }
        .login-logo {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.25rem;
            box-shadow: var(--shadow-md);
        }
        .login-logo i {
            font-size: 2rem;
            color: white;
        }
        .login-header h1 {
            font-size: 1.75rem;
            color: var(--gray-800);
            margin-bottom: 0.5rem;
        }
        .login-header p {
            color: var(--gray-500);
            margin: 0;
            font-size: 0.95rem;
        }
        .login-body {
            padding: 2rem;
        }
        .login-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            background: var(--gray-100);
            padding: 0.25rem;
            border-radius: var(--radius);
        }
        .login-tab {
            flex: 1;
            padding: 0.75rem;
            text-align: center;
            font-weight: 500;
            color: var(--gray-600);
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            border: none;
            background: transparent;
            font-size: 0.95rem;
        }
        .login-tab:hover {
            color: var(--primary-color);
        }
        .login-tab.active {
            background: var(--white);
            color: var(--primary-color);
            box-shadow: var(--shadow-sm);
        }
        .role-selector {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .role-option {
            flex: 1;
            padding: 1.25rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius);
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: var(--white);
        }
        .role-option:hover {
            border-color: var(--primary-light);
            background: rgba(79, 70, 229, 0.02);
        }
        .role-option.selected {
            border-color: var(--primary-color);
            background: rgba(79, 70, 229, 0.05);
        }
        .role-option i {
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
            display: block;
            color: var(--gray-500);
        }
        .role-option.selected i {
            color: var(--primary-color);
        }
        .role-option div {
            font-weight: 500;
            font-size: 0.9rem;
        }
        .auth-form.hidden {
            display: none;
        }
        .input-group {
            display: flex;
            align-items: stretch;
        }
        .input-group .input-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            background: var(--gray-50);
            border: 1px solid var(--gray-300);
            border-right: none;
            border-radius: var(--radius) 0 0 var(--radius);
            color: var(--gray-500);
        }
        .input-group .form-control {
            border-radius: 0 var(--radius) var(--radius) 0;
            flex: 1;
        }
        .input-group .btn-toggle-password {
            border-radius: 0 var(--radius) var(--radius) 0;
            border-left: none;
        }
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .form-check {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .form-check-input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        .form-check-label {
            font-size: 0.9rem;
            color: var(--gray-600);
            cursor: pointer;
        }
        .back-to-home {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gray-200);
        }
        .back-to-home a {
            color: var(--gray-500);
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .back-to-home a:hover {
            color: var(--primary-color);
        }
        @media (max-width: 480px) {
            .login-page {
                padding: 1rem;
            }
            .login-header {
                padding: 1.5rem 1rem;
            }
            .login-body {
                padding: 1.5rem 1rem;
            }
            .role-selector {
                flex-direction: column;
            }
        }
    </style>
</head>
<body class="login-page">
    <div class="login-box animate-slideUp">
        <!-- Login Header -->
        <div class="login-header">
            <div class="login-logo">
                <i class="fas fa-users-cog"></i>
            </div>
            <h1><?php echo APP_NAME; ?></h1>
            <p>Sign in to your account or create a new one</p>
        </div>

        <!-- Login Body -->
        <div class="login-body">
            <!-- Tabs -->
            <div class="login-tabs">
                <button type="button" class="login-tab <?php echo $activeTab === 'login' ? 'active' : ''; ?>" data-tab="login">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
                <button type="button" class="login-tab <?php echo $activeTab === 'signup' ? 'active' : ''; ?>" data-tab="signup">
                    <i class="fas fa-user-plus"></i> Sign Up
                </button>
            </div>

            <!-- Flash Messages -->
            <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> mb-4" data-auto-hide="6000">
                <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $flash['message']; ?>
            </div>
            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4">
                <i class="fas fa-exclamation-circle"></i>
                <strong>Please fix the following errors:</strong>
                <ul style="margin: 0.5rem 0 0 1.5rem; padding: 0;">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Success Message -->
            <?php if ($success): ?>
            <div class="alert alert-success mb-4" data-auto-hide="10000">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form id="login-form" class="auth-form <?php echo $activeTab !== 'login' ? 'hidden' : ''; ?>" method="POST" action="" data-validate>
                <input type="hidden" name="action" value="login">
                
                <div class="form-group">
                    <label class="form-label">Username or Email</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <i class="fas fa-user"></i>
                        </span>
                        <input type="text" name="username" class="form-control" placeholder="Enter username or email" required autofocus autocomplete="username">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" name="password" id="login-password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
                        <button type="button" class="btn btn-secondary btn-toggle-password" onclick="togglePasswordVisibility('login-password', this)" tabindex="-1">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group remember-forgot">
                    <label class="form-check">
                        <input type="checkbox" class="form-check-input" name="remember">
                        <span class="form-check-label">Remember me</span>
                    </label>
                    <a href="#" style="font-size: 0.875rem;">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </button>
            </form>

            <!-- Signup Form -->
            <form id="signup-form" class="auth-form <?php echo $activeTab !== 'signup' ? 'hidden' : ''; ?>" method="POST" action="" data-validate>
                <input type="hidden" name="action" value="signup">
                <input type="hidden" name="role" value="employee">

                <!-- Role Selector -->
                <div class="form-group">
                    <label class="form-label">Select Account Type</label>
                    <div class="role-selector">
                        <div class="role-option <?php echo $activeTab === 'signup' ? 'selected' : ''; ?>" data-role="employee">
                            <i class="fas fa-user"></i>
                            <div>Employee</div>
                        </div>
                        <div class="role-option" data-role="admin">
                            <i class="fas fa-user-shield"></i>
                            <div>Administrator</div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">Username *</label>
                            <input type="text" name="username" class="form-control" placeholder="Choose username" required minlength="3" autocomplete="username">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" placeholder="Your full name" required autocomplete="name">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" placeholder="your@email.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" name="phone" class="form-control" placeholder="+1 234 567 8900" autocomplete="tel">
                </div>

                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">Department</label>
                            <input type="text" name="department" class="form-control" placeholder="e.g., IT, HR">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="form-label">Position</label>
                            <input type="text" name="position" class="form-control" placeholder="e.g., Manager">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required minlength="6" autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm your password" required data-confirm-password autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label class="form-check">
                        <input type="checkbox" class="form-check-input" name="terms" required>
                        <span class="form-check-label">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a> *</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-user-plus"></i>
                    Create Account
                </button>
            </form>

            <!-- Back to Home -->
            <div class="back-to-home">
                <a href="index.php">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        // Set active tab from URL parameter
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab');
            if (tab === 'signup') {
                const signupTab = document.querySelector('[data-tab="signup"]');
                if (signupTab) signupTab.click();
            }
        });
        
        // Toggle password visibility
        function togglePasswordVisibility(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }
    </script>
</body>
</html>
