<?php
/**
 * Employee Manager - Dashboard Router
 * 
 * This file acts as a central router that redirects authenticated users
 * to their appropriate dashboard based on their role:
 * - Admin users are redirected to admin.php
 * - Employee users are redirected to employee.php
 * 
 * It also handles session validation and security checks before routing.
 * 
 * Security Features:
 * - Session validation
 * - Role-based access control
 * - Activity logging
 * - Account status verification
 * - IP address tracking
 * - User agent logging
 * 
 * @package EmployeeManager
 * @author Employee Manager Team
 * @version 1.0.0
 */

// =============================================================================
// INITIALIZATION
// =============================================================================

/**
 * Include configuration file
 * This loads database settings, helper functions, and session management
 */
require_once 'config.php';

// =============================================================================
// SECURITY CHECKS
// =============================================================================

/**
 * Check if user is logged in
 * 
 * Verifies that a valid user session exists by checking for:
 * - user_id in session
 * - user_role in session
 * 
 * If not authenticated, redirects to login page with error message
 */
if (!isLoggedIn()) {
    // Log the unauthorized access attempt
    $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    error_log("Unauthorized dashboard access attempt from IP: $clientIP");
    
    // Set flash message and redirect
    setFlash('error', 'Please login to access the dashboard.');
    redirect('auth.php');
}

/**
 * Session Validation
 * 
 * Verifies that session data is complete and valid.
 * This prevents access with corrupted, manipulated, or expired session data.
 * 
 * Validation checks:
 * - user_id must exist and be numeric
 * - user_role must exist and not be empty
 * - user_id must be a positive integer
 */
if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
    // Invalid session detected - user_id is missing or not numeric
    error_log("Invalid session detected - user_id missing or invalid. Session data: " . print_r($_SESSION, true));
    
    // Destroy the invalid session
    session_destroy();
    
    // Redirect with error message
    setFlash('error', 'Invalid session. Please login again.');
    redirect('auth.php');
}

if (!isset($_SESSION['user_role']) || empty($_SESSION['user_role'])) {
    // Missing role information in session
    error_log("Invalid session detected - user_role missing. Session data: " . print_r($_SESSION, true));
    
    // Destroy the invalid session
    session_destroy();
    
    // Redirect with error message
    setFlash('error', 'Session error. Please login again.');
    redirect('auth.php');
}

if (intval($_SESSION['user_id']) <= 0) {
    // Invalid user ID (should be positive integer)
    error_log("Invalid user_id value detected: " . $_SESSION['user_id']);
    
    session_destroy();
    setFlash('error', 'Invalid user session. Please login again.');
    redirect('auth.php');
}

// =============================================================================
// USER DATA EXTRACTION
// =============================================================================

/**
 * Extract user information from session
 * 
 * All session data is sanitized and validated before use
 */
$userId = intval($_SESSION['user_id']);
$userRole = htmlspecialchars($_SESSION['user_role']);
$userStatus = htmlspecialchars($_SESSION['user_status'] ?? 'pending');
$userName = htmlspecialchars($_SESSION['user_fullname'] ?? 'User');
$userEmail = htmlspecialchars($_SESSION['user_email'] ?? '');
$userUsername = htmlspecialchars($_SESSION['user_username'] ?? '');

/**
 * Get client information for logging and security
 */
$clientIP = getClientIP();
$userAgent = htmlspecialchars($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
$requestTime = date('Y-m-d H:i:s');

// =============================================================================
// SESSION SECURITY CHECKS
// =============================================================================

/**
 * Verify session hasn't expired
 * Sessions expire after SESSION_LIFETIME seconds of inactivity
 */
if (isset($_SESSION['last_activity'])) {
    $inactiveTime = time() - $_SESSION['last_activity'];
    if ($inactiveTime > SESSION_LIFETIME) {
        // Session has expired due to inactivity
        logActivity($userId, 'Session Expired', "Session expired due to inactivity. Inactive time: $inactiveTime seconds");
        session_destroy();
        setFlash('warning', 'Your session has expired due to inactivity. Please login again.');
        redirect('auth.php');
    }
}

/**
 * Update last activity timestamp
 */
$_SESSION['last_activity'] = time();

/**
 * Session regeneration for security
 * Regenerate session ID periodically to prevent session fixation attacks
 */
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} else if (time() - $_SESSION['created'] > 1800) {
    // Regenerate session ID every 30 minutes
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// =============================================================================
// ACTIVITY LOGGING
// =============================================================================

/**
 * Log dashboard access attempt
 * 
 * Records:
 * - User ID
 * - User role
 * - Account status
 * - Client IP address
 * - User agent
 * - Timestamp
 */
$logDetails = sprintf(
    "Dashboard access | Role: %s | Status: %s | IP: %s | User-Agent: %s",
    $userRole,
    $userStatus,
    $clientIP,
    substr($userAgent, 0, 100)
);

logActivity($userId, 'Dashboard Access', $logDetails);

// =============================================================================
// ROLE-BASED ROUTING
// =============================================================================

/**
 * Route user to appropriate dashboard based on their role
 * 
 * Supported roles:
 * - admin: Full system access
 * - employee: Limited access to personal data and tasks
 * 
 * Each role has specific access controls and verification steps
 */

switch ($userRole) {
    
    // =========================================================================
    // ADMIN DASHBOARD ROUTING
    // =========================================================================
    
    /**
     * Administrator Access
     * 
     * Administrators have full access to all system features:
     * - Employee management (add, edit, view)
     * - Attendance control (mark, edit, view all)
     * - Task assignment and management
     * - Job application review and approval
     * - System reports and analytics
     * - User account management
     * 
     * Security checks for admin access:
     * - Account must be approved
     * - Account must be active
     */
    case 'admin':
        
        /**
         * Verify admin account status
         * Only approved admins can access the admin panel
         */
        if ($userStatus !== 'approved') {
            error_log("SECURITY: Admin account with non-approved status attempted access. User ID: $userId, Status: $userStatus");
            logActivity($userId, 'Access Denied', "Admin with status '$userStatus' attempted to access admin panel");
            
            session_destroy();
            setFlash('error', 'Account access restricted. Please contact system administrator.');
            redirect('auth.php');
        }
        
        /**
         * Check if admin account is active
         */
        $db = getDB();
        $adminCheck = $db->fetchOne(
            "SELECT is_active FROM users WHERE id = ? AND role = 'admin'",
            [$userId]
        );
        
        if (!$adminCheck || $adminCheck['is_active'] != 1) {
            error_log("SECURITY: Inactive admin account attempted access. User ID: $userId");
            logActivity($userId, 'Access Denied', 'Inactive admin account attempted access');
            
            session_destroy();
            setFlash('error', 'Your account has been deactivated. Please contact support.');
            redirect('auth.php');
        }
        
        /**
         * Set welcome message for admin
         */
        setFlash('info', 'Welcome to the Admin Dashboard, ' . $userName . '!');
        
        /**
         * Log successful admin access
         */
        logActivity($userId, 'Admin Dashboard Access', 'Administrator successfully accessed admin panel');
        
        /**
         * Redirect to admin dashboard
         */
        redirect('admin.php');
        break;
    
    // =========================================================================
    // EMPLOYEE DASHBOARD ROUTING
    // =========================================================================
    
    /**
     * Employee Access
     * 
     * Employees have access to:
     * - Personal attendance records (view only)
     * - Assigned tasks (view, mark complete)
     * - Personal profile (view)
     * - Limited dashboard features
     * 
     * Employee account statuses:
     * - approved: Full employee access
     * - pending: Limited access with warning
     * - rejected: No access, redirected to login
     */
    case 'employee':
        
        /**
         * Handle different employee account statuses
         * Each status has different access levels and messages
         */
        switch ($userStatus) {
            
            // -----------------------------------------------------------------
            // APPROVED EMPLOYEE
            // -----------------------------------------------------------------
            case 'approved':
                /**
                 * Approved employees have full access to their dashboard
                 */
                logActivity($userId, 'Employee Dashboard Access', 'Approved employee accessed dashboard');
                
                // Redirect to employee dashboard
                redirect('employee.php');
                break;
            
            // -----------------------------------------------------------------
            // PENDING EMPLOYEE
            // -----------------------------------------------------------------
            case 'pending':
                /**
                 * Pending employees have limited access
                 * They can view their profile but with a warning message
                 */
                setFlash('warning', 'Your account is pending approval. Some features may be limited until approved by an administrator.');
                
                logActivity($userId, 'Employee Dashboard Access', 'Pending employee accessed dashboard with limited access');
                
                // Redirect to employee dashboard (limited features)
                redirect('employee.php');
                break;
            
            // -----------------------------------------------------------------
            // REJECTED EMPLOYEE
            // -----------------------------------------------------------------
            case 'rejected':
                /**
                 * Rejected employees are denied access
                 * Their application was not approved
                 */
                logActivity($userId, 'Access Denied', 'Rejected employee attempted to access dashboard');
                
                // Clear session data
                session_destroy();
                
                // Redirect with appropriate message
                setFlash('error', 'Your application has been rejected. Please contact the administrator for more information.');
                redirect('auth.php');
                break;
            
            // -----------------------------------------------------------------
            // UNKNOWN STATUS
            // -----------------------------------------------------------------
            default:
                /**
                 * Unknown or unexpected status
                 * Log the issue and treat as pending for safety
                 */
                error_log("WARNING: Unknown employee status encountered: '$userStatus' for User ID: $userId");
                logActivity($userId, 'Unknown Status', "Employee with unknown status '$userStatus' attempted access");
                
                // Show warning and redirect
                setFlash('warning', 'Your account status is being reviewed. Please check back later.');
                redirect('employee.php');
        }
        break;
    
    // =========================================================================
    // UNKNOWN ROLE HANDLING
    // =========================================================================
    
    /**
     * Unknown or invalid role detected
     * 
     * This should not happen under normal circumstances.
     * If it does, log the security event and deny access.
     */
    default:
        error_log("SECURITY ALERT: Unknown user role detected: '$userRole' for User ID: $userId");
        logActivity($userId, 'Security Alert', "Unknown role attempted access: '$userRole'");
        
        // Destroy session for security
        session_destroy();
        
        // Redirect with error message
        setFlash('error', 'Invalid user role detected. Please contact support.');
        redirect('auth.php');
}

// =============================================================================
// FALLBACK HANDLING
// =============================================================================

/**
 * Fallback Code
 * 
 * This code should NEVER be reached if the switch statement above is complete.
 * If execution reaches here, it indicates a serious error in the routing logic.
 * 
 * Actions taken:
 * 1. Log the critical error with full details
 * 2. Log the activity
 * 3. Destroy the session for security
 * 4. Redirect to login with error message
 */

$errorMessage = sprintf(
    "CRITICAL: Dashboard router reached fallback code. User ID: %d, Role: %s, Status: %s, Time: %s",
    $userId,
    $userRole,
    $userStatus,
    $requestTime
);

error_log($errorMessage);
logActivity($userId, 'System Error', 'Dashboard router reached unexpected fallback code - possible code error');

// Destroy session for security
session_destroy();

// Set error message and redirect
setFlash('error', 'An unexpected error occurred. Please login again. If this persists, contact support.');
redirect('auth.php');

// =============================================================================
// END OF DASHBOARD ROUTER
// =============================================================================
