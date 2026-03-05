<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/security.php';
requireAdmin();

$pageTitle = 'System Settings';
$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';

$appSettings = getSettingsByGroup('app');
$emailSettings = getSettingsByGroup('email');
$securitySettings = getSettingsByGroup('security');
$notificationSettings = getSettingsByGroup('notifications');

$settings = [
    'app' => [
        'site_title' => $appSettings['app_site_title'] ?? 'Bench OJT Journey',
        'site_description' => $appSettings['app_site_description'] ?? 'On-the-Job Training Management System',
        'timezone' => $appSettings['app_timezone'] ?? 'Asia/Manila',
        'date_format' => $appSettings['app_date_format'] ?? 'Y-m-d',
        'time_format' => $appSettings['app_time_format'] ?? '12h'
    ],
    'email' => [
        'smtp_host' => $emailSettings['email_smtp_host'] ?? 'smtp.gmail.com',
        'smtp_port' => $emailSettings['email_smtp_port'] ?? '587',
        'smtp_secure' => $emailSettings['email_smtp_secure'] ?? 'tls',
        'smtp_auth' => $emailSettings['email_smtp_auth'] ?? '1',
        'smtp_username' => $emailSettings['email_smtp_username'] ?? '',
        'smtp_password' => '', 
        'from_email' => $emailSettings['email_from_email'] ?? 'noreply@bench-ojt.com',
        'from_name' => $emailSettings['email_from_name'] ?? 'Bench OJT System'
    ],
    'security' => [
        'login_attempts' => $securitySettings['security_login_attempts'] ?? '5',
        'lockout_time' => $securitySettings['security_lockout_time'] ?? '15',
        'password_min_length' => $securitySettings['security_password_min_length'] ?? '8',
        'password_require_uppercase' => $securitySettings['security_password_require_uppercase'] ?? '1',
        'password_require_lowercase' => $securitySettings['security_password_require_lowercase'] ?? '1',
        'password_require_numbers' => $securitySettings['security_password_require_numbers'] ?? '1',
        'password_require_special' => $securitySettings['security_password_require_special'] ?? '1',
        'session_timeout' => $securitySettings['security_session_timeout'] ?? '30'
    ],
    'notifications' => [
        'task_assignments' => $notificationSettings['notifications_task_assignments'] ?? '1',
        'task_updates' => $notificationSettings['notifications_task_updates'] ?? '1',
        'system_alerts' => $notificationSettings['notifications_system_alerts'] ?? '1',
        'email_enabled' => $notificationSettings['notifications_email_enabled'] ?? '1'
    ]
];

$securityStats = getSecurityStats(7);
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo htmlspecialchars($user_theme); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Bench OJT Admin</title>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="assets/css/admin-main.css">
    <link rel="stylesheet" href="assets/css/settings.css">
    
    <style>
    .security-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin: 1.5rem 0;
    }
    
    .stat-card {
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 1rem;
    }
    
    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: var(--text-primary);
    }
    
    .stat-label {
        font-size: 0.875rem;
        color: var(--text-secondary);
        margin-top: 0.25rem;
    }
    
    .stat-card.danger .stat-value {
        color: var(--color-danger);
    }
    
    .stat-card.success .stat-value {
        color: var(--color-success);
    }
    
    .stat-card.warning .stat-value {
        color: var(--color-warning);
    }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content-wrapper">
      
            <div class="page-header">
                <div class="page-header-content">
                    <div class="page-title-section">
                        <h1 class="page-title">
                            <i data-lucide="settings"></i>
                            System Settings
                        </h1>
                        <p class="page-subtitle">Configure your system preferences and settings</p>
                    </div>
                    <div class="page-actions">
                        <button class="btn btn-secondary" onclick="window.location.reload()">
                            <i data-lucide="refresh-cw"></i>
                            Refresh
                        </button>
                    </div>
                </div>
            </div>
            
         
            <div class="page-content">
               
                <div class="settings-tabs-container">
                    <div class="settings-tabs">
                        <button class="settings-tab-btn active" data-tab="general">
                            <i data-lucide="sliders"></i>
                            <span>General</span>
                        </button>
                        <button class="settings-tab-btn" data-tab="appearance">
                            <i data-lucide="palette"></i>
                            <span>Appearance</span>
                        </button>
                        <button class="settings-tab-btn" data-tab="email">
                            <i data-lucide="mail"></i>
                            <span>Email</span>
                        </button>
                        <button class="settings-tab-btn" data-tab="security">
                            <i data-lucide="shield"></i>
                            <span>Security</span>
                        </button>
                        <button class="settings-tab-btn" data-tab="backup">
                            <i data-lucide="database"></i>
                            <span>Backup</span>
                        </button>
                    </div>
                </div>
       
                <div class="settings-content-wrapper">
                   
                    <div class="settings-tab-content active" id="general">
                        <div class="settings-section">
                            <div class="section-header">
                                <div class="section-icon">
                                    <i data-lucide="sliders"></i>
                                </div>
                                <div class="section-info">
                                    <h2 class="section-title">General Settings</h2>
                                    <p class="section-description">Configure basic application settings and preferences</p>
                                </div>
                            </div>
                            
                            <form class="settings-form" id="appSettingsForm" data-settings-group="app">
                                <div class="form-grid">
                                    <div class="form-group full-width">
                                        <label for="site_title">Site Title</label>
                                        <input type="text" id="site_title" name="site_title" 
                                               value="<?php echo htmlspecialchars($settings['app']['site_title']); ?>" 
                                               class="form-control" required>
                                        <small class="form-text">This will appear in browser tabs and emails</small>
                                    </div>
                                    
                                    <div class="form-group full-width">
                                        <label for="site_description">Site Description</label>
                                        <textarea id="site_description" name="site_description" 
                                                  class="form-control" rows="3" required><?php echo htmlspecialchars($settings['app']['site_description']); ?></textarea>
                                        <small class="form-text">Brief description of your system</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="timezone">Timezone</label>
                                        <select id="timezone" name="timezone" class="form-control">
                                            <option value="Asia/Manila" <?php echo $settings['app']['timezone'] === 'Asia/Manila' ? 'selected' : ''; ?>>Asia/Manila (PHT)</option>
                                            <option value="UTC" <?php echo $settings['app']['timezone'] === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                            <option value="America/New_York" <?php echo $settings['app']['timezone'] === 'America/New_York' ? 'selected' : ''; ?>>America/New York (EST)</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="date_format">Date Format</label>
                                        <select id="date_format" name="date_format" class="form-control">
                                            <option value="Y-m-d" <?php echo $settings['app']['date_format'] === 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD</option>
                                            <option value="m/d/Y" <?php echo $settings['app']['date_format'] === 'm/d/Y' ? 'selected' : ''; ?>>MM/DD/YYYY</option>
                                            <option value="d/m/Y" <?php echo $settings['app']['date_format'] === 'd/m/Y' ? 'selected' : ''; ?>>DD/MM/YYYY</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="time_format">Time Format</label>
                                        <select id="time_format" name="time_format" class="form-control">
                                            <option value="12h" <?php echo $settings['app']['time_format'] === '12h' ? 'selected' : ''; ?>>12 Hour (AM/PM)</option>
                                            <option value="24h" <?php echo $settings['app']['time_format'] === '24h' ? 'selected' : ''; ?>>24 Hour</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i data-lucide="save"></i>
                                        Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
             
                    <div class="settings-tab-content" id="appearance">
                        <div class="settings-section">
                            <div class="section-header">
                                <div class="section-icon">
                                    <i data-lucide="palette"></i>
                                </div>
                                <div class="section-info">
                                    <h2 class="section-title">Appearance</h2>
                                    <p class="section-description">Customize the look and feel of your dashboard</p>
                                </div>
                            </div>
                            
                            <div class="theme-selector">
                                <h3>Choose Theme</h3>
                                <div class="theme-options">
                                    <div class="theme-option <?php echo $user_theme === 'light' ? 'active' : ''; ?>" data-theme="light">
                                        <div class="theme-preview light-theme">
                                            <div class="preview-header"></div>
                                            <div class="preview-content"></div>
                                        </div>
                                        <span class="theme-name">Light</span>
                                    </div>
                                    
                                    <div class="theme-option <?php echo $user_theme === 'dark' ? 'active' : ''; ?>" data-theme="dark">
                                        <div class="theme-preview dark-theme">
                                            <div class="preview-header"></div>
                                            <div class="preview-content"></div>
                                        </div>
                                        <span class="theme-name">Dark</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                   
                    <div class="settings-tab-content" id="email">
                        <div class="settings-section">
                            <div class="section-header">
                                <div class="section-icon">
                                    <i data-lucide="mail"></i>
                                </div>
                                <div class="section-info">
                                    <h2 class="section-title">Email Configuration</h2>
                                    <p class="section-description">Configure SMTP settings for sending emails</p>
                                </div>
                            </div>
                            
                            <form class="settings-form" id="emailSettingsForm" data-settings-group="email">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label for="smtp_host">SMTP Host</label>
                                        <input type="text" id="smtp_host" name="smtp_host" 
                                               value="<?php echo htmlspecialchars($settings['email']['smtp_host']); ?>" 
                                               class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="smtp_port">SMTP Port</label>
                                        <input type="number" id="smtp_port" name="smtp_port" 
                                               value="<?php echo htmlspecialchars($settings['email']['smtp_port']); ?>" 
                                               class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="smtp_secure">Encryption</label>
                                        <select id="smtp_secure" name="smtp_secure" class="form-control">
                                            <option value="tls" <?php echo $settings['email']['smtp_secure'] === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                            <option value="ssl" <?php echo $settings['email']['smtp_secure'] === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                            <option value="none" <?php echo $settings['email']['smtp_secure'] === 'none' ? 'selected' : ''; ?>>None</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="smtp_auth">Authentication</label>
                                        <select id="smtp_auth" name="smtp_auth" class="form-control">
                                            <option value="1" <?php echo $settings['email']['smtp_auth'] === '1' ? 'selected' : ''; ?>>Enabled</option>
                                            <option value="0" <?php echo $settings['email']['smtp_auth'] === '0' ? 'selected' : ''; ?>>Disabled</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="smtp_username">SMTP Username</label>
                                        <input type="text" id="smtp_username" name="smtp_username" 
                                               value="<?php echo htmlspecialchars($settings['email']['smtp_username']); ?>" 
                                               class="form-control">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="smtp_password">SMTP Password</label>
                                        <input type="password" id="smtp_password" name="smtp_password" 
                                               placeholder="Enter new password to change"
                                               class="form-control">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="from_email">From Email</label>
                                        <input type="email" id="from_email" name="from_email" 
                                               value="<?php echo htmlspecialchars($settings['email']['from_email']); ?>" 
                                               class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="from_name">From Name</label>
                                        <input type="text" id="from_name" name="from_name" 
                                               value="<?php echo htmlspecialchars($settings['email']['from_name']); ?>" 
                                               class="form-control" required>
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="button" class="btn btn-secondary" onclick="testEmail()">
                                        <i data-lucide="send"></i>
                                        Send Test Email
                                    </button>
                                    <button type="submit" class="btn btn-primary">
                                        <i data-lucide="save"></i>
                                        Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
          
                    <div class="settings-tab-content" id="security">
                        <div class="settings-section">
                            <div class="section-header">
                                <div class="section-icon">
                                    <i data-lucide="shield"></i>
                                </div>
                                <div class="section-info">
                                    <h2 class="section-title">Security Settings</h2>
                                    <p class="section-description">Manage authentication and security policies</p>
                                </div>
                            </div>
                            
                      
                            <div class="security-stats-grid">
                                <div class="stat-card success">
                                    <div class="stat-value"><?php echo $securityStats['successful_logins'] ?? 0; ?></div>
                                    <div class="stat-label">Successful Logins (7 days)</div>
                                </div>
                                <div class="stat-card danger">
                                    <div class="stat-value"><?php echo $securityStats['failed_logins'] ?? 0; ?></div>
                                    <div class="stat-label">Failed Login Attempts</div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-value"><?php echo $securityStats['active_sessions'] ?? 0; ?></div>
                                    <div class="stat-label">Active Sessions</div>
                                </div>
                                <div class="stat-card warning">
                                    <div class="stat-value"><?php echo $securityStats['events_by_severity']['high'] ?? 0; ?></div>
                                    <div class="stat-label">High Severity Events</div>
                                </div>
                            </div>
                            
                            <form class="settings-form" id="securitySettingsForm" data-settings-group="security">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label for="login_attempts">Max Login Attempts</label>
                                        <input type="number" id="login_attempts" name="login_attempts" 
                                               value="<?php echo htmlspecialchars($settings['security']['login_attempts']); ?>" 
                                               class="form-control" min="1" max="10" required>
                                        <small class="form-text">Number of failed login attempts before lockout</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="lockout_time">Lockout Duration (minutes)</label>
                                        <input type="number" id="lockout_time" name="lockout_time" 
                                               value="<?php echo htmlspecialchars($settings['security']['lockout_time']); ?>" 
                                               class="form-control" min="1" max="60" required>
                                        <small class="form-text">How long users are locked out after max attempts (1-60 minutes)</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="password_min_length">Minimum Password Length</label>
                                        <input type="number" id="password_min_length" name="password_min_length" 
                                               value="<?php echo htmlspecialchars($settings['security']['password_min_length']); ?>" 
                                               class="form-control" min="6" max="20" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="session_timeout">Session Timeout (minutes)</label>
                                        <input type="number" id="session_timeout" name="session_timeout" 
                                               value="<?php echo htmlspecialchars($settings['security']['session_timeout']); ?>" 
                                               class="form-control" min="5" max="120" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label>Password Requirements</label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="password_require_uppercase" 
                                               <?php echo $settings['security']['password_require_uppercase'] === '1' ? 'checked' : ''; ?>>
                                        <span>Require uppercase letters</span>
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="password_require_lowercase" 
                                               <?php echo $settings['security']['password_require_lowercase'] === '1' ? 'checked' : ''; ?>>
                                        <span>Require lowercase letters</span>
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="password_require_numbers" 
                                               <?php echo $settings['security']['password_require_numbers'] === '1' ? 'checked' : ''; ?>>
                                        <span>Require numbers</span>
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="password_require_special" 
                                               <?php echo $settings['security']['password_require_special'] === '1' ? 'checked' : ''; ?>>
                                        <span>Require special characters</span>
                                    </label>
                                </div>
                                
                                <div class="alert alert-warning">
                                    <i data-lucide="alert-triangle"></i>
                                    <div>
                                        <strong>Security Warning</strong>
                                        <p>Changing these settings will affect all users immediately. Make sure you understand the implications before saving.</p>
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i data-lucide="save"></i>
                                        Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                 
                    <div class="settings-tab-content" id="backup">
                        <div class="settings-section">
                            <div class="section-header">
                                <div class="section-icon">
                                    <i data-lucide="database"></i>
                                </div>
                                <div class="section-info">
                                    <h2 class="section-title">Database Backup</h2>
                                    <p class="section-description">Backup and restore your database</p>
                                </div>
                            </div>
                            
                            <div class="backup-actions">
                                <div class="backup-option">
                                    <div class="backup-option-info">
                                        <h3>Create Backup</h3>
                                        <p>Download a complete backup of your database</p>
                                    </div>
                                    <button type="button" class="btn btn-primary" onclick="createBackup()">
                                        <i data-lucide="download"></i>
                                        Create Backup
                                    </button>
                                </div>
                                
                                <div class="backup-option">
                                    <div class="backup-option-info">
                                        <h3>Restore Backup</h3>
                                        <p>Restore database from a backup file</p>
                                    </div>
                                    <div class="file-upload-wrapper">
                                        <input type="file" id="backup_file" accept=".sql" 
                                               onchange="restoreBackup(this)" style="display: none;">
                                        <button type="button" class="btn btn-secondary" 
                                                onclick="document.getElementById('backup_file').click()">
                                            <i data-lucide="upload"></i>
                                            Choose File
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>

    lucide.createIcons();
    
 
    const tabButtons = document.querySelectorAll('.settings-tab-btn');
    const tabContents = document.querySelectorAll('.settings-tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
           
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
       
            this.classList.add('active');
            document.getElementById(targetTab).classList.add('active');
        });
    });
    
 
    const themeOptions = document.querySelectorAll('.theme-option');
    themeOptions.forEach(option => {
        option.addEventListener('click', function() {
            themeOptions.forEach(opt => opt.classList.remove('active'));
            this.classList.add('active');
            
            const selectedTheme = this.getAttribute('data-theme');
            document.documentElement.setAttribute('data-theme', selectedTheme);
            
            
            saveThemePreference(selectedTheme);
        });
    });
    
    
    document.querySelectorAll('.settings-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const settingsGroup = this.getAttribute('data-settings-group');
            formData.append('settings_group', settingsGroup);
           
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalHTML = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i data-lucide="loader-2" class="animate-spin"></i> Saving...';
            submitBtn.disabled = true;
            lucide.createIcons();
            
            
            fetch('handlers/update_settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                
                submitBtn.innerHTML = originalHTML;
                submitBtn.disabled = false;
                lucide.createIcons();
        
                if (data.success) {
                    showNotification(data.message, 'success');
                } else {
                    showNotification(data.message || 'Error updating settings', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                submitBtn.innerHTML = originalHTML;
                submitBtn.disabled = false;
                lucide.createIcons();
                showNotification('An error occurred while saving settings', 'error');
            });
        });
    });
    
  
    function saveThemePreference(theme) {
        const formData = new FormData();
        formData.append('theme', theme);
        
        fetch('handlers/update_theme.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Theme updated successfully!', 'success');
            }
        })
        .catch(error => console.error('Error saving theme:', error));
    }
    
    function testEmail() {
        showNotification('Sending test email...', 'info');
        
        fetch('handlers/test_email.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Test email sent successfully!', 'success');
            } else {
                showNotification(data.message || 'Failed to send test email', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error testing email configuration', 'error');
        });
    }
    
    function createBackup() {
        if (!confirm('This will create a complete database backup. Continue?')) {
            return;
        }
        
        showNotification('Creating backup...', 'info');
        
        fetch('handlers/create_backup.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Backup created successfully!', 'success');
                if (data.download_url) {
                    window.location.href = data.download_url;
                }
            } else {
                showNotification(data.message || 'Failed to create backup', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error creating backup', 'error');
        });
    }
    
    function restoreBackup(input) {
        if (input.files.length > 0) {
            const file = input.files[0];
            if (!confirm(`Are you sure you want to restore from ${file.name}? This will overwrite current data.`)) {
                input.value = '';
                return;
            }
            
            const formData = new FormData();
            formData.append('backup_file', file);
            
            showNotification('Restoring backup...', 'info');
            
            fetch('handlers/restore_backup.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Backup restored successfully! Page will reload.', 'success');
                    setTimeout(() => window.location.reload(), 2000);
                } else {
                    showNotification(data.message || 'Failed to restore backup', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error restoring backup', 'error');
            })
            .finally(() => {
                input.value = '';
            });
        }
    }
    
    function showNotification(message, type = 'info') {
       
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        
        const iconMap = {
            'success': 'check-circle',
            'error': 'x-circle',
            'warning': 'alert-triangle',
            'info': 'info'
        };
        
        notification.innerHTML = `
            <i data-lucide="${iconMap[type] || 'info'}"></i>
            <span>${message}</span>
        `;
        
        
        document.body.appendChild(notification);
        lucide.createIcons();
        
        setTimeout(() => notification.classList.add('show'), 100);
        
       
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
    </script>
</body>
</html>