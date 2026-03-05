<?php
// admin_logout.php - Admin-specific logout handler
require_once '../includes/session.php';

// Log admin activity before logout
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    try {
        require_once '../config/database.php';
        $conn = getDBConnection();
        $adminId = $_SESSION['user_id'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        // Log logout activity
        $tableCheck = $conn->query("SHOW TABLES LIKE 'admin_activity_log'");
        if ($tableCheck && $tableCheck->num_rows > 0) {
            $stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent) VALUES (?, 'logout', 'Admin logged out', ?, ?)");
            $stmt->bind_param("iss", $adminId, $ip, $userAgent);
            $stmt->execute();
            $stmt->close();
        }
        $conn->close();
    } catch (Exception $e) {
        // Continue with logout even if logging fails
        error_log("Logout activity logging failed: " . $e->getMessage());
    }
}

// Clear all session data
$_SESSION = array();

// Destroy session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy admin remember cookie
if (isset($_COOKIE['admin_remember'])) {
    setcookie('admin_remember', '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to admin login page
header('Location: /BENCH_OJT_JOURNEY/admin/admin_login.php');
exit();
?>