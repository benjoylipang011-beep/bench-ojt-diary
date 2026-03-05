<?php
// logout.php - Handle both user and admin logout

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin before destroying session
$wasAdmin = false;
$adminId = null;

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $wasAdmin = true;
    $adminId = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
}

// Log user logout time (non-admin users only)
if (!$wasAdmin && isset($_SESSION['user_id'])) {
    try {
        require_once '../config/database.php';
        $conn = getDBConnection();
        $userId = $_SESSION['user_id'];
        $conn->query("UPDATE users SET last_logout = NOW() WHERE id = $userId");
        $conn->close();
    } catch (Exception $e) {
        // Silently fail
    }
}

// Log admin activity before logout (if admin and database functions available)
if ($wasAdmin && $adminId) {
    try {
        require_once '../config/database.php';
        
        $conn = getDBConnection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        // Check if admin_activity_log table exists before logging
        $tableCheck = $conn->query("SHOW TABLES LIKE 'admin_activity_log'");
        if ($tableCheck->num_rows > 0) {
            $stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent) VALUES (?, 'logout', 'Admin logged out', ?, ?)");
            $stmt->bind_param("iss", $adminId, $ip, $userAgent);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->close();
    } catch (Exception $e) {
        // Silently fail if logging doesn't work - still logout
    }
}

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy admin remember cookie if exists
if (isset($_COOKIE['admin_remember'])) {
    setcookie('admin_remember', '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

if ($wasAdmin) {
    // Admin logout - redirect to admin login
    header('Location: /BENCH_OJT_JOURNEY/admin/admin_login.php');
} else {
    // User logout - redirect to user login
    header('Location: /BENCH_OJT_JOURNEY/auth/login.php');
}
exit();
?>