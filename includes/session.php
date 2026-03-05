<?php
/**
 * Session Management Functions
 * Enhanced to support both user and admin sessions
 */

// Start session only if one hasn't been started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user/admin is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if logged in user is an admin
 */
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Check if logged in user is a student
 */
function isStudent() {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'student';
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

/**
 * Get current user role
 */
function getCurrentUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

/**
 * Destroy session and logout
 * Now redirects based on role (admin vs user)
 */
function logout() {
    // Check if admin before destroying session
    $wasAdmin = isAdmin();
    
    // Log admin activity if admin (optional - won't break if table doesn't exist)
    if ($wasAdmin && isset($_SESSION['user_id'])) {
        try {
            require_once __DIR__ . '/../config/database.php';
            $conn = getDBConnection();
            $adminId = $_SESSION['user_id'];
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            
            // Only log if table exists
            $tableCheck = $conn->query("SHOW TABLES LIKE 'admin_activity_log'");
            if ($tableCheck && $tableCheck->num_rows > 0) {
                $stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent) VALUES (?, 'logout', 'Admin logged out', ?, ?)");
                $stmt->bind_param("iss", $adminId, $ip, $userAgent);
                $stmt->execute();
                $stmt->close();
            }
        } catch (Exception $e) {
            // Silently continue if logging fails
        }
    }
    
    // Clear session
    session_unset();
    session_destroy();
    
    // Redirect based on role
    if ($wasAdmin) {
        header('Location: /BENCH_OJT_JOURNEY/admin/admin_login.php');
    } else {
        header('Location: /BENCH_OJT_JOURNEY/auth/login.php');
    }
    exit();
}

// ===== ADDITIONAL HELPER FUNCTIONS (NEW) =====

/**
 * Check if logged in admin is a super admin
 */
function isSuperAdmin() {
    return isAdmin() && isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1;
}

/**
 * Get current admin ID (if admin)
 */
function getCurrentAdminId() {
    return isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null;
}

/**
 * Get current user name
 */
function getCurrentUserName() {
    return isset($_SESSION['name']) ? $_SESSION['name'] : 'User';
}

/**
 * Get current user email
 */
function getCurrentUserEmail() {
    return isset($_SESSION['email']) ? $_SESSION['email'] : '';
}

/**
 * Require user to be logged in (for both admin and user pages)
 */
function requireLogin() {
    if (!isLoggedIn()) {
        // Determine which login page based on current path
        $currentPath = $_SERVER['PHP_SELF'];
        if (strpos($currentPath, '/admin/') !== false) {
            header('Location: /BENCH_OJT_JOURNEY/admin/admin-login.php');
        } else {
            header('Location: /BENCH_OJT_JOURNEY/auth/login.php');
        }
        exit();
    }
}

/**
 * Require admin access
 */
function requireAdmin() {
    if (!isLoggedIn()) {
        header('Location: /BENCH_OJT_JOURNEY/admin/admin_login.php');
        exit();
    }
    
    if (!isAdmin()) {
        header('Location: /BENCH_OJT_JOURNEY/auth/login.php');
        exit();
    }
}

/**
 * Require student access
 */
function requireStudent() {
    if (!isLoggedIn()) {
        header('Location: /BENCH_OJT_JOURNEY/auth/login.php');
        exit();
    }
    
    if (!isStudent()) {
        header('Location: /BENCH_OJT_JOURNEY/admin/admin_login.php');
        exit();
    }
}

/**
 * Require super admin access
 */
function requireSuperAdmin() {
    requireAdmin();
    
    if (!isSuperAdmin()) {
        header('Location: /BENCH_OJT_JOURNEY/admin/index.php');
        exit();
    }
}

/**
 * Get user profile picture URL
 */
function getUserPhoto() {
    return isset($_SESSION['photo']) ? $_SESSION['photo'] : null;
}

/**
 * Get user theme preference
 */
function getUserTheme() {
    return isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
}

/**
 * Set flash message for next page load
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Check session timeout (optional - call this on protected pages)
 */
function checkSessionTimeout($timeout = 3600) { // 1 hour default
    if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $timeout)) {
        logout();
    }
    $_SESSION['LAST_ACTIVITY'] = time();
}

/**
 * Regenerate session ID for security
 */
function regenerateSession() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

// Add to session.php after the existing functions

/**
 * Get unread notification count for current user
 */
function getUnreadNotificationCount() {
    if (!isLoggedIn()) {
        return 0;
    }
    
    try {
        require_once __DIR__ . '/../config/database.php';
        $conn = getDBConnection();
        $userId = getCurrentUserId();
        
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $count = $row['count'];
        
        $stmt->close();
        
        return $count;
    } catch (Exception $e) {
        error_log("Error getting notification count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get recent notifications for current user
 */
function getRecentNotifications($limit = 10) {
    if (!isLoggedIn()) {
        return [];
    }
    
    try {
        require_once __DIR__ . '/../config/database.php';
        $conn = getDBConnection();
        $userId = getCurrentUserId();
        
        $stmt = $conn->prepare("
            SELECT n.*, 
                   u.name as user_name,
                   u.profile_picture
            FROM notifications n
            LEFT JOIN users u ON u.id = n.user_id
            WHERE n.user_id = ?
            ORDER BY n.created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("ii", $userId, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $notifications = $result->fetch_all(MYSQLI_ASSOC);
        
        $stmt->close();
        
        return $notifications;
    } catch (Exception $e) {
        error_log("Error getting notifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($notificationId) {
    try {
        require_once __DIR__ . '/../config/database.php';
        $conn = getDBConnection();
        $userId = getCurrentUserId();
        
        $stmt = $conn->prepare("
            UPDATE notifications 
            SET is_read = 1, read_at = NOW() 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param("ii", $notificationId, $userId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        
        $stmt->close();
        
        return $affected > 0;
    } catch (Exception $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

/**
 * Mark all notifications as read
 */
function markAllNotificationsAsRead() {
    try {
        require_once __DIR__ . '/../config/database.php';
        $conn = getDBConnection();
        $userId = getCurrentUserId();
        
        $stmt = $conn->prepare("
            UPDATE notifications 
            SET is_read = 1, read_at = NOW() 
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        
        $stmt->close();
        
        return $affected;
    } catch (Exception $e) {
        error_log("Error marking all notifications as read: " . $e->getMessage());
        return 0;
    }
}

/**
 * Create a new notification
 * 
 * @param int    $userId     The recipient ID (user id OR admin id depending on $role)
 * @param string $type        Notification type
 * @param string $title       Title
 * @param string $message     Message body
 * @param array|null $metadata  Extra JSON data
 * @param string $role        'student' (default) → writes user_id;  'admin' → writes admin_id
 * @return int|false          Notification row id, or false on failure
 */
function createNotification($userId, $type, $title, $message, $metadata = null, $role = 'student') {
    try {
        require_once __DIR__ . '/../config/database.php';
        $conn = getDBConnection();

        $metadataJson = $metadata ? json_encode($metadata) : null;

        if ($role === 'admin') {
            // Route through admin_id so the user_id FK is not violated
            $stmt = $conn->prepare("
                INSERT INTO notifications (admin_id, type, title, message, metadata, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param("issss", $userId, $type, $title, $message, $metadataJson);
        } else {
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, type, title, message, metadata, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param("issss", $userId, $type, $title, $message, $metadataJson);
        }

        $stmt->execute();
        $notificationId = $stmt->insert_id;

        $stmt->close();

        return $notificationId;
    } catch (Exception $e) {
        error_log("Error creating notification: " . $e->getMessage());
        return false;
    }
}


// Add to bench_ojt_journey/includes/session.php

/**
 * Get user groups for a specific user
 */
function getUserGroups($userId) {
    try {
        require_once __DIR__ . '/../config/database.php';
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("
            SELECT g.*
            FROM user_groups g
            INNER JOIN user_group_members gm ON g.id = gm.group_id
            WHERE gm.user_id = ? AND g.is_active = 1
            ORDER BY g.name
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $groups = $result->fetch_all(MYSQLI_ASSOC);
        
        $stmt->close();
        
        return $groups;
    } catch (Exception $e) {
        error_log("Error getting user groups: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all groups with member count
 */
function getAllGroupsWithMembers() {
    try {
        require_once __DIR__ . '/../config/database.php';
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("
            SELECT g.*, COUNT(gm.user_id) as member_count
            FROM user_groups g
            LEFT JOIN user_group_members gm ON g.id = gm.group_id
            WHERE g.is_active = 1
            GROUP BY g.id
            ORDER BY g.name
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $groups = $result->fetch_all(MYSQLI_ASSOC);
        
        $stmt->close();
        
        return $groups;
    } catch (Exception $e) {
        error_log("Error getting all groups: " . $e->getMessage());
        return [];
    }
}

/**
 * Check if a user belongs to a specific group
 */
function isUserInGroup($userId, $groupId) {
    try {
        require_once __DIR__ . '/../config/database.php';
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("
            SELECT id FROM user_group_members 
            WHERE user_id = ? AND group_id = ?
        ");
        $stmt->bind_param("ii", $userId, $groupId);
        $stmt->execute();
        $stmt->store_result();
        $isMember = $stmt->num_rows > 0;
        
        $stmt->close();
        
        return $isMember;
    } catch (Exception $e) {
        error_log("Error checking user group membership: " . $e->getMessage());
        return false;
    }
}
?>