<?php


require_once __DIR__ . '/../config/database.php';

/**
 * Check if an email/IP is locked out due to too many failed login attempts
 * 
 * @param string $email Email address
 * @param string $ipAddress IP address
 * @param string $type 'user' or 'admin'
 * @return array ['locked' => bool, 'remaining_time' => int, 'attempts' => int]
 */
function checkLoginLockout($email, $ipAddress, $type = 'user') {
    try {
        $conn = getDBConnection();
   
        $maxAttempts = getSetting('security_login_attempts', 5);
        $lockoutMinutes = getSetting('security_lockout_time', 15);
        
        // Check failed attempts in the lockout window
        $lockoutTime = date('Y-m-d H:i:s', strtotime("-$lockoutMinutes minutes"));
        
        $sql = "SELECT COUNT(*) as attempt_count 
                FROM login_attempts 
                WHERE (email = ? OR ip_address = ?) 
                AND attempt_type = ? 
                AND successful = 0 
                AND created_at > ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $email, $ipAddress, $type, $lockoutTime);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $attempts = $row['attempt_count'];
        $stmt->close();
        
        $locked = ($attempts >= $maxAttempts);
        

        $remainingTime = 0;
        if ($locked) {
            $sql = "SELECT created_at FROM login_attempts 
                    WHERE (email = ? OR ip_address = ?) 
                    AND attempt_type = ? 
                    AND successful = 0 
                    ORDER BY created_at DESC LIMIT 1";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $email, $ipAddress, $type);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $lastAttempt = strtotime($row['created_at']);
                $unlockTime = $lastAttempt + ($lockoutMinutes * 60);
                $remainingTime = max(0, $unlockTime - time());
            }
            $stmt->close();
        }
        
        return [
            'locked' => $locked,
            'remaining_time' => $remainingTime,
            'attempts' => $attempts,
            'max_attempts' => $maxAttempts
        ];
        
    } catch (Exception $e) {
        error_log("Error checking login lockout: " . $e->getMessage());
        return ['locked' => false, 'remaining_time' => 0, 'attempts' => 0, 'max_attempts' => 5];
    }
}

/**
 * Log a login attempt
 * 
 * @param string $email Email address
 * @param string $ipAddress IP address
 * @param string $type 'user' or 'admin'
 * @param bool $successful Was the attempt successful?
 * @return bool Success status
 */
function logLoginAttempt($email, $ipAddress, $type = 'user', $successful = false) {
    try {
        $conn = getDBConnection();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $sql = "INSERT INTO login_attempts (email, ip_address, user_agent, attempt_type, successful, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($sql);
        $successInt = $successful ? 1 : 0;
        $stmt->bind_param("ssssi", $email, $ipAddress, $userAgent, $type, $successInt);
        $result = $stmt->execute();
        $stmt->close();
        
    
        if ($successful) {
            clearLoginAttempts($email, $ipAddress, $type);
        }
    
        if (!$successful) {
            logSecurityEvent('failed_login', 'medium', null, $type, $ipAddress, 
                "Failed login attempt for email: $email");
        }
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error logging login attempt: " . $e->getMessage());
        return false;
    }
}

/**
 * Clear login attempts for a user after successful login
 * 
 * @param string $email Email address
 * @param string $ipAddress IP address
 * @param string $type 'user' or 'admin'
 * @return bool Success status
 */
function clearLoginAttempts($email, $ipAddress, $type = 'user') {
    try {
        $conn = getDBConnection();
        
        $sql = "DELETE FROM login_attempts 
                WHERE (email = ? OR ip_address = ?) 
                AND attempt_type = ? 
                AND successful = 0";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $email, $ipAddress, $type);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error clearing login attempts: " . $e->getMessage());
        return false;
    }
}

/**
 * Validate password against security policy
 * 
 * @param string $password Password to validate
 * @return array ['valid' => bool, 'errors' => array]
 */
function validatePasswordPolicy($password) {
    $errors = [];
    
 
    $minLength = getSetting('security_password_min_length', 8);
    $requireUppercase = getSetting('security_password_require_uppercase', 1);
    $requireLowercase = getSetting('security_password_require_lowercase', 1);
    $requireNumbers = getSetting('security_password_require_numbers', 1);
    $requireSpecial = getSetting('security_password_require_special', 1);
    
    
    if (strlen($password) < $minLength) {
        $errors[] = "Password must be at least $minLength characters long";
    }

    if ($requireUppercase && !preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    

    if ($requireLowercase && !preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }

    if ($requireNumbers && !preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
   
    if ($requireSpecial && !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Log a security event
 * 
 * @param string $eventType Type of security event
 * @param string $severity 'low', 'medium', 'high', 'critical'
 * @param int|null $userId User ID (if applicable)
 * @param string|null $userType 'user' or 'admin'
 * @param string $ipAddress IP address
 * @param string $description Event description
 * @param array|null $metadata Additional metadata
 * @return bool Success status
 */
function logSecurityEvent($eventType, $severity, $userId, $userType, $ipAddress, $description, $metadata = null) {
    try {
        $conn = getDBConnection();
        
        $metadataJson = $metadata ? json_encode($metadata) : null;
        
        $sql = "INSERT INTO security_events (event_type, severity, user_id, user_type, ip_address, description, metadata, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssissss", $eventType, $severity, $userId, $userType, $ipAddress, $description, $metadataJson);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error logging security event: " . $e->getMessage());
        return false;
    }
}

/**
 * Create a session log entry
 * 
 * @param int $userId User ID
 * @param string $userType 'user' or 'admin'
 * @param string $sessionId Session ID
 * @param string $ipAddress IP address
 * @return int|false Session log ID or false on failure
 */
function createSessionLog($userId, $userType, $sessionId, $ipAddress) {
    try {
        $conn = getDBConnection();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $sql = "INSERT INTO session_logs (user_id, user_type, session_id, ip_address, user_agent, last_activity, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issss", $userId, $userType, $sessionId, $ipAddress, $userAgent);
        $stmt->execute();
        $sessionLogId = $conn->insert_id;
        $stmt->close();
        
        return $sessionLogId;
        
    } catch (Exception $e) {
        error_log("Error creating session log: " . $e->getMessage());
        return false;
    }
}

/**
 * Update session activity timestamp
 * 
 * @param string $sessionId Session ID
 * @return bool Success status
 */
function updateSessionActivity($sessionId) {
    try {
        $conn = getDBConnection();
        
        $sql = "UPDATE session_logs SET last_activity = NOW() WHERE session_id = ? AND ended_at IS NULL";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $sessionId);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error updating session activity: " . $e->getMessage());
        return false;
    }
}

/**
 * End a session log entry
 * 
 * @param string $sessionId Session ID
 * @return bool Success status
 */
function endSessionLog($sessionId) {
    try {
        $conn = getDBConnection();
        
        $sql = "UPDATE session_logs SET ended_at = NOW() WHERE session_id = ? AND ended_at IS NULL";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $sessionId);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error ending session log: " . $e->getMessage());
        return false;
    }
}

/**
 * Get a system setting value
 * 
 * @param string $key Setting key
 * @param mixed $default Default value if setting not found
 * @return mixed Setting value
 */
function getSetting($key, $default = null) {
    static $cache = [];
    

    if (isset($cache[$key])) {
        return $cache[$key];
    }
    
    try {
        $conn = getDBConnection();
        
        $sql = "SELECT setting_value FROM system_settings WHERE setting_key = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $value = $row['setting_value'];
            $stmt->close();
            
            // Cache the value
            $cache[$key] = $value;
            return $value;
        }
        
        $stmt->close();
        return $default;
        
    } catch (Exception $e) {
        error_log("Error getting setting: " . $e->getMessage());
        return $default;
    }
}

/**
 * Update a system setting
 * 
 * @param string $key Setting key
 * @param mixed $value Setting value
 * @param int|null $updatedBy User ID who updated the setting
 * @return bool Success status
 */
function updateSetting($key, $value, $updatedBy = null) {
    try {
        $conn = getDBConnection();
        
        $sql = "UPDATE system_settings SET setting_value = ?, updated_by = ?, updated_at = NOW() WHERE setting_key = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sis", $value, $updatedBy, $key);
        $result = $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        
   
        static $cache = [];
        unset($cache[$key]);
        
      
        if ($result && $updatedBy) {
            logSecurityEvent('settings_changed', 'low', $updatedBy, 'admin', 
                $_SERVER['REMOTE_ADDR'] ?? 'Unknown', 
                "Setting '$key' was updated",
                ['setting_key' => $key, 'new_value' => $value]
            );
        }
        
        return $result && $affected > 0;
        
    } catch (Exception $e) {
        error_log("Error updating setting: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all settings in a group
 * 
 * @param string $group Setting group
 * @return array Associative array of settings
 */
function getSettingsByGroup($group) {
    try {
        $conn = getDBConnection();
        
        $sql = "SELECT setting_key, setting_value FROM system_settings WHERE setting_group = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $group);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $settings = [];
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        $stmt->close();
        return $settings;
        
    } catch (Exception $e) {
        error_log("Error getting settings by group: " . $e->getMessage());
        return [];
    }
}

/**
 * Clean old login attempts (maintenance function)
 * 
 * @param int $daysOld Days old to keep
 * @return int Number of records deleted
 */
function cleanOldLoginAttempts($daysOld = 30) {
    try {
        $conn = getDBConnection();
        
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-$daysOld days"));
        
        $sql = "DELETE FROM login_attempts WHERE created_at < ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $cutoffDate);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
    
        return $affected;
        
    } catch (Exception $e) {
        error_log("Error cleaning old login attempts: " . $e->getMessage());
        return 0;
    }
}

/**
 * Clean old security events (maintenance function)
 * 
 * @param int $daysOld Days old to keep
 * @return int Number of records deleted
 */
function cleanOldSecurityEvents($daysOld = 90) {
    try {
        $conn = getDBConnection();
        
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-$daysOld days"));
        
        $sql = "DELETE FROM security_events WHERE created_at < ? AND severity IN ('low', 'medium')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $cutoffDate);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        
        return $affected;
        
    } catch (Exception $e) {
        error_log("Error cleaning old security events: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get security statistics
 * 
 * @param int $days Number of days to analyze
 * @return array Security statistics
 */
function getSecurityStats($days = 7) {
    try {
        $conn = getDBConnection();
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-$days days"));
        
        $stats = [];
        
      
        $sql = "SELECT COUNT(*) as count FROM login_attempts WHERE successful = 0 AND created_at > ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $cutoffDate);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['failed_logins'] = $result->fetch_assoc()['count'];
        $stmt->close();
        
        
        $sql = "SELECT COUNT(*) as count FROM login_attempts WHERE successful = 1 AND created_at > ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $cutoffDate);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['successful_logins'] = $result->fetch_assoc()['count'];
        $stmt->close();

        $sql = "SELECT severity, COUNT(*) as count FROM security_events WHERE created_at > ? GROUP BY severity";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $cutoffDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $stats['events_by_severity'] = [];
        while ($row = $result->fetch_assoc()) {
            $stats['events_by_severity'][$row['severity']] = $row['count'];
        }
        $stmt->close();
        
    
        $sql = "SELECT COUNT(*) as count FROM session_logs WHERE ended_at IS NULL AND last_activity > ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $cutoffDate);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_sessions'] = $result->fetch_assoc()['count'];
        $stmt->close();
        
        return $stats;
        
    } catch (Exception $e) {
        error_log("Error getting security stats: " . $e->getMessage());
        return [];
    }
}

/**
 * Get client IP address (handles proxies)
 * 
 * @return string IP address
 */
function getClientIP() {
    $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 
               'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ipKeys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
}