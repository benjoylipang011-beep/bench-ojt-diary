<?php

 
define('DEVELOPMENT_MODE', true);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.cookie_samesite', 'Strict');
    session_start();
}


if (!defined('DB_HOST')) {
    define('DB_HOST', '127.0.0.1');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'bench_ojt_journey');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}


define('APP_NAME', 'Bench OJT Journey');
define('APP_URL', 'http://localhost/BENCH_OJT_JOURNEY');
define('SITE_ROOT', dirname(dirname(__FILE__)));
define('UPLOAD_PATH', SITE_ROOT . '/uploads/');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', SITE_ROOT . '/logs/error.log');

// Timezone
date_default_timezone_set('Asia/Manila');

// Security Headers (only if headers not already sent)
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
}

/**
 * Get PDO Database Connection
 * Returns a singleton PDO instance
 */
function getPDOConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("PDO Connection Error: " . $e->getMessage());
            die("Database connection failed. Please try again later.");
        }
    }
    
    return $pdo;
}

/**
 * Initialize PDO connection
 */
try {
    $pdo = getPDOConnection();
} catch (PDOException $e) {
    error_log("Database initialization error: " . $e->getMessage());
    die("Database connection failed. Please contact the administrator.");
}

/**
 * Sanitize Input Data
 * @param string $data Input data to sanitize
 * @return string Sanitized data
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Redirect to URL
 * @param string $url URL to redirect to
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Get current user's role
 * @return string|null User role or null
 */
function get_user_role() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

/**
 * Get current user's ID
 * @return int|null User ID or null
 */
function get_user_id() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

/**
 * Get current user's name
 * @return string|null User name or null
 */
function get_user_name() {
    return isset($_SESSION['name']) ? $_SESSION['name'] : null;
}

/**
 * Require user to be logged in
 * Redirects to login if not authenticated
 */
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect('../auth/login.php');
    }
}

/**
 * Require admin role
 * Redirects to login if not admin
 */
function require_admin() {
    if (!is_logged_in()) {
        redirect('../auth/login.php');
    }
    
    if ($_SESSION['role'] !== 'admin') {
        redirect('../auth/login.php');
    }
}

/**
 * Require student role
 * Redirects to login if not student
 */
function require_student() {
    if (!is_logged_in()) {
        redirect('../auth/login.php');
    }
    
    if ($_SESSION['role'] !== 'student') {
        redirect('../auth/login.php');
    }
}

/**
 * Format bytes to human readable format
 * @param int $bytes Number of bytes
 * @param int $precision Decimal precision
 * @return string Formatted string
 */
function format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * Generate CSRF Token
 * @return string CSRF token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 * @param string $token Token to verify
 * @return bool True if valid, false otherwise
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Log Activity
 * @param string $action Action performed
 * @param string $description Description of action
 * @param int|null $user_id User ID (defaults to current user)
 */
function log_activity($action, $description, $user_id = null) {
    global $pdo;
    
    if ($user_id === null) {
        $user_id = get_user_id();
    }
    
    if ($user_id === null) {
        return false;
    }
    
    try {
        $role = get_user_role();
        $table = ($role === 'admin') ? 'admin_activity_log' : 'user_activity_log';
        $user_field = ($role === 'admin') ? 'admin_id' : 'user_id';
        
        // Check if table exists
        if ($role === 'admin') {
            $stmt = $pdo->prepare("
                INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
        } else {
            // For student activities, you might want to create a similar table
            return true; // Skip for now if student activity log doesn't exist
        }
        
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $stmt->execute([$user_id, $action, $description, $ip_address, $user_agent]);
        return true;
    } catch (PDOException $e) {
        error_log("Activity logging error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send JSON Response
 * @param array $data Data to send
 * @param int $status_code HTTP status code
 */
function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

/**
 * Validate Email
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate Password Strength
 * @param string $password Password to validate
 * @return array Array with 'valid' boolean and 'message' string
 */
function validate_password($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    return [
        'valid' => empty($errors),
        'message' => implode('. ', $errors)
    ];
}

/**
 * Generate Random String
 * @param int $length Length of string
 * @return string Random string
 */
function generate_random_string($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Check if request is AJAX
 * @return bool True if AJAX request, false otherwise
 */
function is_ajax_request() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get Client IP Address
 * @return string Client IP address
 */
function get_client_ip() {
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 
                'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
}

if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}

$logs_dir = SITE_ROOT . '/logs';
if (!is_dir($logs_dir)) {
    mkdir($logs_dir, 0755, true);
}