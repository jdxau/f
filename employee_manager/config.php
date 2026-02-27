<?php
/**
 * Employee Manager - Configuration File
 * 
 * This file contains:
 * - Database connection settings
 * - Application configuration constants
 * - Database class with PDO wrapper
 * - Helper functions for authentication, validation, and utilities
 * - Session management
 * - Security configurations
 */

// =============================================================================
// ERROR REPORTING CONFIGURATION
// =============================================================================

// Display errors during development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Log errors to file
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/error.log');

// =============================================================================
// SESSION CONFIGURATION
// =============================================================================

// Configure session before starting
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
ini_set('session.gc_maxlifetime', 3600); // 1 hour

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Regenerate session ID periodically for security
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 1800)) {
    session_regenerate_id(true);
    $_SESSION['login_time'] = time();
}

// =============================================================================
// DATABASE CONFIGURATION
// =============================================================================

define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'employee_manager');
define('DB_CHARSET', 'utf8mb4');
define('DB_PORT', 3306);

// =============================================================================
// APPLICATION CONFIGURATION
// =============================================================================

define('APP_NAME', 'Employee Manager');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']));
define('BASE_URL', APP_URL);

// Paths
define('ROOT_PATH', __DIR__ . '/');
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('LOG_PATH', __DIR__ . '/logs/');

// File upload settings
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);
define('ALLOWED_FILE_TYPES', ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);

// =============================================================================
// SECURITY CONFIGURATION
// =============================================================================

define('SESSION_LIFETIME', 3600); // 1 hour in seconds
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes in seconds
define('PASSWORD_MIN_LENGTH', 6);
define('CSRF_TOKEN_NAME', 'csrf_token');

// =============================================================================
// TIMEZONE CONFIGURATION
// =============================================================================

date_default_timezone_set('Asia/Manila');

// =============================================================================
// DATABASE CONNECTION CLASS
// =============================================================================

/**
 * Database Class - Singleton Pattern
 * 
 * Provides a centralized database connection using PDO
 * with prepared statements for security against SQL injection.
 */
class Database {
    /** @var Database|null Singleton instance */
    private static $instance = null;
    
    /** @var PDO Database connection */
    private $connection;
    
    /** @var string|null Last error message */
    private $lastError = null;
    
    /** @var int Number of queries executed */
    private $queryCount = 0;
    
    /**
     * Private constructor for singleton pattern
     * Establishes database connection
     */
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci",
                PDO::MYSQL_ATTR_FOUND_ROWS => true
            ];
            
            $this->connection = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            error_log("Database Connection Error [" . date('Y-m-d H:i:s') . "]: " . $e->getMessage());
            throw new Exception("Unable to connect to database. Please try again later.");
        }
    }
    
    /**
     * Prevent cloning of singleton instance
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization of singleton instance
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Get singleton instance
     * 
     * @return Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection object
     * 
     * @return PDO
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Get last error message
     * 
     * @return string|null
     */
    public function getLastError() {
        return $this->lastError;
    }
    
    /**
     * Get query count
     * 
     * @return int
     */
    public function getQueryCount() {
        return $this->queryCount;
    }
    
    /**
     * Execute a prepared statement
     * 
     * @param string $sql SQL query
     * @param array $params Parameters for prepared statement
     * @return PDOStatement|false
     */
    public function execute($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            $this->queryCount++;
            return $stmt;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            error_log("Query Execution Error [" . date('Y-m-d H:i:s') . "]: " . $e->getMessage() . " | SQL: " . $sql);
            return false;
        }
    }
    
    /**
     * Fetch single row
     * 
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return array|false
     */
    public function fetchOne($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        if ($stmt) {
            return $stmt->fetch();
        }
        return false;
    }
    
    /**
     * Fetch all rows
     * 
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return array|false
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        if ($stmt) {
            return $stmt->fetchAll();
        }
        return false;
    }
    
    /**
     * Insert record and return last insert ID
     * 
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return int|false
     */
    public function insert($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        if ($stmt) {
            return (int) $this->connection->lastInsertId();
        }
        return false;
    }
    
    /**
     * Update records and return affected row count
     * 
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return int|false
     */
    public function update($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        if ($stmt) {
            return $stmt->rowCount();
        }
        return false;
    }
    
    /**
     * Delete records and return affected row count
     * 
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return int|false
     */
    public function delete($sql, $params = []) {
        return $this->update($sql, $params);
    }
    
    /**
     * Begin database transaction
     * 
     * @return bool
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Commit transaction
     * 
     * @return bool
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * Rollback transaction
     * 
     * @return bool
     */
    public function rollback() {
        return $this->connection->rollBack();
    }
    
    /**
     * Check if currently in a transaction
     * 
     * @return bool
     */
    public function inTransaction() {
        return $this->connection->inTransaction();
    }
    
    /**
     * Quote a value for use in query
     * 
     * @param mixed $value
     * @return string
     */
    public function quote($value) {
        return $this->connection->quote($value);
    }
}

// =============================================================================
// HELPER FUNCTIONS
// =============================================================================

/**
 * Get database instance shortcut
 * 
 * @return Database
 */
function getDB() {
    return Database::getInstance();
}

/**
 * Sanitize input data to prevent XSS attacks
 * 
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Redirect to URL
 * 
 * @param string $url Target URL
 * @return void
 */
function redirect($url) {
    // Ensure no output before headers
    if (!headers_sent()) {
        header("Location: " . $url);
        exit();
    }
    // Fallback if headers already sent
    echo "<script>window.location.href='" . addslashes($url) . "';</script>";
    echo "<noscript><meta http-equiv='refresh' content='0;url=" . addslashes($url) . "'></noscript>";
    exit();
}

/**
 * Set flash message in session
 * 
 * @param string $type Message type (success, error, warning, info)
 * @param string $message Message content
 * @return void
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
        'time' => time()
    ];
}

/**
 * Get and clear flash message
 * 
 * @return array|null
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// =============================================================================
// AUTHENTICATION FUNCTIONS
// =============================================================================

/**
 * Check if user is logged in
 * 
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']) && 
           isset($_SESSION['user_role']) && !empty($_SESSION['user_role']);
}

/**
 * Check if user is admin
 * 
 * @return bool
 */
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

/**
 * Check if user is employee
 * 
 * @return bool
 */
function isEmployee() {
    return isLoggedIn() && $_SESSION['user_role'] === 'employee';
}

/**
 * Require login - redirect if not logged in
 * 
 * @return void
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('error', 'Please login to access this page.');
        redirect('auth.php');
    }
}

/**
 * Require admin role - redirect if not admin
 * 
 * @return void
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        setFlash('error', 'You do not have permission to access this page.');
        redirect('dashboard.php');
    }
}

/**
 * Require employee role - redirect if not employee
 * 
 * @return void
 */
function requireEmployee() {
    requireLogin();
    if (!isEmployee()) {
        setFlash('error', 'You do not have permission to access this page.');
        redirect('dashboard.php');
    }
}

/**
 * Get current user ID
 * 
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 * 
 * @return string|null
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

// =============================================================================
// LOGGING FUNCTIONS
// =============================================================================

/**
 * Log user activity to database
 * 
 * @param int|null $userId User ID
 * @param string $action Action performed
 * @param string $details Additional details
 * @return bool
 */
function logActivity($userId, $action, $details = '') {
    try {
        $db = getDB();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $sql = "INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
        $db->execute($sql, [$userId, $action, $details, $ip, $userAgent]);
        return true;
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Write to custom log file
 * 
 * @param string $message Log message
 * @param string $type Log type
 * @return void
 */
function writeLog($message, $type = 'info') {
    $logFile = LOG_PATH . $type . '_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message" . PHP_EOL;
    
    // Create logs directory if not exists
    if (!is_dir(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

// =============================================================================
// DATE/TIME FORMATTING FUNCTIONS
// =============================================================================

/**
 * Format date
 * 
 * @param string|null $date Date string
 * @param string $format Output format
 * @return string
 */
function formatDate($date, $format = 'M d, Y') {
    if (empty($date) || $date === '0000-00-00') {
        return 'N/A';
    }
    return date($format, strtotime($date));
}

/**
 * Format datetime
 * 
 * @param string|null $datetime Datetime string
 * @param string $format Output format
 * @return string
 */
function formatDateTime($datetime, $format = 'M d, Y h:i A') {
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
        return 'N/A';
    }
    return date($format, strtotime($datetime));
}

/**
 * Get human-readable time ago
 * 
 * @param string $datetime Datetime string
 * @return string
 */
function timeAgo($datetime) {
    if (empty($datetime)) {
        return 'Never';
    }
    
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    } else {
        return formatDate($datetime);
    }
}

// =============================================================================
// UTILITY FUNCTIONS
// =============================================================================

/**
 * Generate random token
 * 
 * @param int $length Token length
 * @return string
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Validate email address
 * 
 * @param string $email Email to validate
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Generate status badge HTML
 * 
 * @param string $status Status value
 * @return string HTML badge
 */
function statusBadge($status) {
    $classes = [
        'pending' => 'badge-warning',
        'approved' => 'badge-success',
        'rejected' => 'badge-danger',
        'present' => 'badge-success',
        'absent' => 'badge-danger',
        'late' => 'badge-warning',
        'half_day' => 'badge-info',
        'leave' => 'badge-secondary',
        'low' => 'badge-info',
        'medium' => 'badge-warning',
        'high' => 'badge-danger',
        'urgent' => 'badge-dark',
        'in_progress' => 'badge-primary',
        'completed' => 'badge-success',
        'cancelled' => 'badge-secondary',
        'applied' => 'badge-info',
        'reviewing' => 'badge-primary',
        'interview' => 'badge-warning',
        'hired' => 'badge-success'
    ];
    
    $class = isset($classes[$status]) ? $classes[$status] : 'badge-secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    
    return '<span class="badge ' . $class . '">' . $label . '</span>';
}

/**
 * Truncate text to specified length
 * 
 * @param string $text Text to truncate
 * @param int $length Maximum length
 * @param string $suffix Suffix to add
 * @return string
 */
function truncate($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Format number with commas
 * 
 * @param float $number Number to format
 * @param int $decimals Decimal places
 * @return string
 */
function formatNumber($number, $decimals = 0) {
    return number_format($number, $decimals);
}

/**
 * Get client IP address
 * 
 * @return string
 */
function getClientIP() {
    $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            return $_SERVER[$key];
        }
    }
    return 'Unknown';
}

// =============================================================================
// DIRECTORY SETUP
// =============================================================================

// Create uploads directory if not exists
if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}

// Create logs directory if not exists
if (!is_dir(LOG_PATH)) {
    mkdir(LOG_PATH, 0755, true);
}

// Create .htaccess to protect uploads directory
if (!file_exists(UPLOAD_PATH . '.htaccess')) {
    file_put_contents(UPLOAD_PATH . '.htaccess', "Options -Indexes\ndeny from all\n");
}
