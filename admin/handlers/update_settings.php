<?php
/**
 * Settings Update Handler
 * Location: bench_ojt_journey/admin/handlers/update_settings.php
 * 
 * Handles AJAX requests to update system settings
 */

require_once '../../includes/session.php';
require_once '../../includes/security.php';
require_once '../../config/database.php';

// Require admin authentication
requireAdmin();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get the settings group from POST data
$settingsGroup = $_POST['settings_group'] ?? '';
$adminId = getCurrentAdminId();

if (empty($settingsGroup)) {
    echo json_encode(['success' => false, 'message' => 'Settings group is required']);
    exit();
}

try {
    $conn = getDBConnection();
    $updated = 0;
    $errors = [];
    
    // Process different setting groups
    switch ($settingsGroup) {
        case 'app':
            $settings = [
                'app_site_title' => $_POST['site_title'] ?? '',
                'app_site_description' => $_POST['site_description'] ?? '',
                'app_timezone' => $_POST['timezone'] ?? 'Asia/Manila',
                'app_date_format' => $_POST['date_format'] ?? 'Y-m-d',
                'app_time_format' => $_POST['time_format'] ?? '12h'
            ];
            
            foreach ($settings as $key => $value) {
                if (updateOrInsertSetting($key, $value, 'app', $adminId)) {
                    $updated++;
                }
            }
            break;
            
        case 'email':
            $settings = [
                'email_smtp_host' => $_POST['smtp_host'] ?? '',
                'email_smtp_port' => $_POST['smtp_port'] ?? '587',
                'email_smtp_secure' => $_POST['smtp_secure'] ?? 'tls',
                'email_smtp_auth' => $_POST['smtp_auth'] ?? '1',
                'email_smtp_username' => $_POST['smtp_username'] ?? '',
                'email_smtp_password' => $_POST['smtp_password'] ?? '',
                'email_from_email' => $_POST['from_email'] ?? '',
                'email_from_name' => $_POST['from_name'] ?? ''
            ];
            
            // Validate email
            if (!empty($settings['email_from_email']) && !filter_var($settings['email_from_email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Invalid email address';
            }
            
            // Encrypt password if provided
            if (!empty($settings['email_smtp_password'])) {
                // In production, use proper encryption
                $settings['email_smtp_password'] = base64_encode($settings['email_smtp_password']);
            }
            
            if (empty($errors)) {
                foreach ($settings as $key => $value) {
                    if (updateOrInsertSetting($key, $value, 'email', $adminId)) {
                        $updated++;
                    }
                }
            }
            break;
            
        case 'security':
            // Validate security settings
            $loginAttempts = intval($_POST['login_attempts'] ?? 5);
            $lockoutTime = intval($_POST['lockout_time'] ?? 15);
            $passwordMinLength = intval($_POST['password_min_length'] ?? 8);
            $sessionTimeout = intval($_POST['session_timeout'] ?? 30);
            
            if ($loginAttempts < 1 || $loginAttempts > 10) {
                $errors[] = 'Login attempts must be between 1 and 10';
            }
            
            // FIXED: Changed minimum from 5 to 1 to allow 1-3 minutes
            if ($lockoutTime < 1 || $lockoutTime > 60) {
                $errors[] = 'Lockout time must be between 1 and 60 minutes';
            }
            
            if ($passwordMinLength < 6 || $passwordMinLength > 20) {
                $errors[] = 'Password minimum length must be between 6 and 20';
            }
            
            if ($sessionTimeout < 5 || $sessionTimeout > 120) {
                $errors[] = 'Session timeout must be between 5 and 120 minutes';
            }
            
            if (empty($errors)) {
                $settings = [
                    'security_login_attempts' => $loginAttempts,
                    'security_lockout_time' => $lockoutTime,
                    'security_password_min_length' => $passwordMinLength,
                    'security_password_require_uppercase' => isset($_POST['password_require_uppercase']) ? '1' : '0',
                    'security_password_require_lowercase' => isset($_POST['password_require_lowercase']) ? '1' : '0',
                    'security_password_require_numbers' => isset($_POST['password_require_numbers']) ? '1' : '0',
                    'security_password_require_special' => isset($_POST['password_require_special']) ? '1' : '0',
                    'security_session_timeout' => $sessionTimeout,
                    'security_force_https' => isset($_POST['force_https']) ? '1' : '0',
                    'security_two_factor_enabled' => isset($_POST['two_factor_enabled']) ? '1' : '0'
                ];
                
                foreach ($settings as $key => $value) {
                    if (updateOrInsertSetting($key, $value, 'security', $adminId)) {
                        $updated++;
                    }
                }
                
                // Log the security settings change
                logSecurityEvent('security_settings_updated', 'medium', $adminId, 'admin', 
                    getClientIP(), 
                    "Security settings were updated by " . getCurrentUserName(),
                    ['settings_updated' => array_keys($settings)]
                );
            }
            break;
            
        case 'notifications':
            $settings = [
                'notifications_task_assignments' => isset($_POST['task_assignments']) ? '1' : '0',
                'notifications_task_updates' => isset($_POST['task_updates']) ? '1' : '0',
                'notifications_system_alerts' => isset($_POST['system_alerts']) ? '1' : '0',
                'notifications_email_enabled' => isset($_POST['email_enabled']) ? '1' : '0'
            ];
            
            foreach ($settings as $key => $value) {
                if (updateOrInsertSetting($key, $value, 'notifications', $adminId)) {
                    $updated++;
                }
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid settings group']);
            exit();
    }
    
    if (!empty($errors)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Validation errors occurred',
            'errors' => $errors
        ]);
    } else {
        echo json_encode([
            'success' => true, 
            'message' => "$updated setting(s) updated successfully",
            'updated_count' => $updated
        ]);
    }
    
} catch (Exception $e) {
    error_log("Error updating settings: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'An error occurred while updating settings'
    ]);
}

/**
 * Update or insert a setting (with INSERT ON DUPLICATE KEY UPDATE)
 * 
 * @param string $key Setting key
 * @param mixed $value Setting value
 * @param string $group Setting group
 * @param int|null $updatedBy User ID who updated the setting
 * @return bool Success status
 */
function updateOrInsertSetting($key, $value, $group, $updatedBy = null) {
    try {
        $conn = getDBConnection();
        
        // Use INSERT ON DUPLICATE KEY UPDATE to handle both insert and update
        $sql = "INSERT INTO system_settings (setting_key, setting_value, setting_group, updated_by, updated_at) 
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                    setting_value = VALUES(setting_value),
                    updated_by = VALUES(updated_by),
                    updated_at = NOW()";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $key, $value, $group, $updatedBy);
        $result = $stmt->execute();
        $stmt->close();
        
        // Log the change
        if ($result && $updatedBy) {
            logSecurityEvent('settings_changed', 'low', $updatedBy, 'admin', 
                $_SERVER['REMOTE_ADDR'] ?? 'Unknown', 
                "Setting '$key' was updated",
                ['setting_key' => $key, 'new_value' => $value, 'group' => $group]
            );
        }
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error updating/inserting setting: " . $e->getMessage());
        return false;
    }
}