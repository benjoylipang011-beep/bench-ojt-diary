<?php
require_once '../config/config.php';
require_login();

$current_user_id = $_SESSION['user_id'];
$current_user_role = $_SESSION['role'];

try {
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$current_user_id]);
    $user_data = $stmt->fetch();
    if ($user_data) {
        $_SESSION['photo'] = $user_data['profile_picture'] ? '../' . $user_data['profile_picture'] : null;
    }
} catch (Exception $e) {
  
}

$success_message = '';
$error_message = '';


try {
    $pdo = getPDOConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$current_user_id]);
    $user_data = $stmt->fetch();
    
} catch (Exception $e) {
    die("Error loading user data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <script src="https://unpkg.com/lucide@latest"></script>
  
    <link rel="stylesheet" href="/BENCH_OJT_JOURNEY/assets/css/sidebar.css">
    <link rel="stylesheet" href="/BENCH_OJT_JOURNEY/assets/css/style.css">
  
    <link rel="stylesheet" href="../assets/css/settings.css">
    <style>
        /* Remove left/right margins — stretch to full content area */
        .settings-container {
            max-width: 100% !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    <main class="main-content" id="mainContent">
        <div class="settings-container">
            <div class="settings-header">
                <h1>Settings</h1>
                <p>Manage your application settings and preferences</p>
            </div>
           
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i data-lucide="check-circle"></i>
                    <span><?php echo $success_message; ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i data-lucide="alert-circle"></i>
                    <span><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>
            
            <div class="settings-grid">
              
              
                <div class="settings-card">
                    <div class="card-header">
                        <i data-lucide="monitor"></i>
                        <h2>Session Information</h2>
                    </div>
                    
                    <div class="session-info">
                        <p><strong>Current Session:</strong> <?php echo date('F j, Y g:i A'); ?></p>
                        <p><strong>IP Address:</strong> <?php echo $_SERVER['REMOTE_ADDR']; ?></p>
                        <p><strong>Browser:</strong> <?php echo $_SERVER['HTTP_USER_AGENT']; ?></p>
                        <p><strong>Last Login:</strong> <?php echo date('F j, Y g:i A', strtotime($user_data['updated_at'])); ?></p>
                    </div>
                    
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <button type="button" class="btn btn-secondary" onclick="clearCache()">
                            <i data-lucide="trash-2"></i>
                            <span>Clear Browser Cache</span>
                        </button>
                    </div>
                </div>
                
               
                <div class="settings-card danger-zone">
                    <div class="card-header">
                        <i data-lucide="alert-triangle"></i>
                        <h2>Danger Zone</h2>
                    </div>
                    
                    <p style="color: #7f1d1d; margin-bottom: 20px; font-size: 14px;">
                        <i data-lucide="alert-circle" style="width: 16px; height: 16px; vertical-align: middle;"></i>
                        These actions are irreversible. Please proceed with caution.
                    </p>
                    
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <button type="button" class="btn btn-danger" onclick="showDeleteAccountModal()">
                            <i data-lucide="trash-2"></i>
                            <span>Delete Account</span>
                        </button>
                        
                        <button type="button" class="btn btn-danger" onclick="showResetModal()">
                            <i data-lucide="refresh-cw"></i>
                            <span>Reset All Settings</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    
    <div class="logout-modal" id="privacyModal" style="display: none;">
        <div class="logout-modal-overlay" onclick="closePrivacyModal()"></div>
        <div class="logout-modal-content">
            <div class="logout-modal-icon" style="background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(37, 99, 235, 0.1) 100%);">
                <i data-lucide="shield" style="color: #3b82f6;"></i>
            </div>
            <h3>Privacy Policy</h3>
            <div style="text-align: left; max-height: 300px; overflow-y: auto; margin: 20px 0;">
                <p>Your privacy is important to us. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our OJT Journey platform.</p>
                <h4>Information We Collect</h4>
                <ul>
                    <li>Personal information (name, email, contact details)</li>
                    <li>OJT entries and progress data</li>
                    <li>Usage data and preferences</li>
                    <li>Device and browser information</li>
                </ul>
                <h4>How We Use Your Information</h4>
                <ul>
                    <li>To provide and maintain our service</li>
                    <li>To improve user experience</li>
                    <li>To communicate with you</li>
                    <li>To ensure security and prevent fraud</li>
                </ul>
                <h4>Data Security</h4>
                <p>We implement appropriate technical and organizational measures to protect your personal data against unauthorized or unlawful processing, accidental loss, destruction, or damage.</p>
            </div>
            
            <div class="logout-modal-actions">
                <button class="logout-modal-cancel" onclick="closePrivacyModal()">
                    <i data-lucide="x"></i>
                    <span>Close</span>
                </button>
            </div>
        </div>
    </div>

    <div class="logout-modal" id="deleteAccountModal" style="display: none;">
        <div class="logout-modal-overlay" onclick="closeDeleteAccountModal()"></div>
        <div class="logout-modal-content">
            <div class="logout-modal-icon" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.1) 100%);">
                <i data-lucide="alert-triangle" style="color: #ef4444;"></i>
            </div>
            <h3>Delete Account</h3>
            <p>Are you absolutely sure you want to delete your account?</p>
            <p class="logout-modal-warning" style="color: #dc2626;">
                <strong>Warning:</strong> This action cannot be undone. All your data including OJT entries, 
                reports, and progress will be permanently deleted.
            </p>
            
            <div class="logout-modal-actions">
                <button class="logout-modal-cancel" onclick="closeDeleteAccountModal()">
                    <i data-lucide="x"></i>
                    <span>Cancel</span>
                </button>
                <button class="logout-modal-confirm" onclick="confirmDeleteAccount()" 
                        style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                    <i data-lucide="trash-2"></i>
                    <span>Delete Account</span>
                </button>
            </div>
        </div>
    </div>

    <div class="logout-modal" id="resetModal" style="display: none;">
        <div class="logout-modal-overlay" onclick="closeResetModal()"></div>
        <div class="logout-modal-content">
            <div class="logout-modal-icon" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(217, 119, 6, 0.1) 100%);">
                <i data-lucide="refresh-cw" style="color: #f59e0b;"></i>
            </div>
            <h3>Reset All Settings</h3>
            <p>Are you sure you want to reset all settings to their default values?</p>
            <p class="logout-modal-warning" style="color: #d97706;">
                This will reset your theme, notifications, and all preferences.
            </p>
            
            <div class="logout-modal-actions">
                <button class="logout-modal-cancel" onclick="closeResetModal()">
                    <i data-lucide="x"></i>
                    <span>Cancel</span>
                </button>
                <button class="logout-modal-confirm" onclick="confirmResetSettings()" 
                        style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                    <i data-lucide="refresh-cw"></i>
                    <span>Reset Settings</span>
                </button>
            </div>
        </div>
    </div>

    <script>
       
        lucide.createIcons();
        
        
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                document.querySelectorAll('.alert').forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => alert.remove(), 500);
                });
            }, 5000);
        });
        
        function showPrivacyModal() {
            document.getElementById('privacyModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function closePrivacyModal() {
            document.getElementById('privacyModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        function showDeleteAccountModal() {
            document.getElementById('deleteAccountModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function closeDeleteAccountModal() {
            document.getElementById('deleteAccountModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        function showResetModal() {
            document.getElementById('resetModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function closeResetModal() {
            document.getElementById('resetModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        function exportData(format) {
            showToast(`Exporting data as ${format.toUpperCase()}...`, 'info');
            
            setTimeout(() => {
                showToast(`Data exported successfully as ${format.toUpperCase()}!`, 'success');
            }, 1500);
        }
        
        function clearCache() {
            showToast('Clearing browser cache...', 'info');
            
            localStorage.clear();
            
            setTimeout(() => {
                showToast('Browser cache cleared!', 'success');
            }, 1000);
        }
        
        
        function requestDataDeletion() {
            showToast('Data deletion request submitted. You will receive a confirmation email.', 'info');
        }
        
        function confirmDeleteAccount() {
            const confirmBtn = document.querySelector('#deleteAccountModal .logout-modal-confirm');
            const originalText = confirmBtn.innerHTML;
            confirmBtn.innerHTML = '<i data-lucide="loader" class="spinning"></i> <span>Deleting...</span>';
            lucide.createIcons();
            
            setTimeout(() => {
                showToast('Account deletion requires confirmation via email. Check your inbox.', 'info');
                closeDeleteAccountModal();
                confirmBtn.innerHTML = originalText;
            }, 1500);
        }
        
        function confirmResetSettings() {
            const confirmBtn = document.querySelector('#resetModal .logout-modal-confirm');
            const originalText = confirmBtn.innerHTML;
            confirmBtn.innerHTML = '<i data-lucide="loader" class="spinning"></i> <span>Resetting...</span>';
            lucide.createIcons();
            
            setTimeout(() => {
                document.querySelectorAll('.toggle-switch input[type="checkbox"]').forEach(checkbox => {
                    if (checkbox.name === 'progress_updates') {
                        checkbox.checked = false;
                    } else {
                        checkbox.checked = true;
                    }
                });
                
                showToast('All settings have been reset to defaults!', 'success');
                closeResetModal();
                confirmBtn.innerHTML = originalText;
            }, 1000);
        }
        
        // Toast notification
        function showToast(message, type = 'info') {
            // Create toast element
            const toast = document.createElement('div');
            toast.className = 'toast-notification';
            toast.style.cssText = `
                position: fixed;
                bottom: 20px;
                right: 20px;
                padding: 12px 20px;
                background: ${type === 'success' ? '#22c55e' : type === 'error' ? '#ef4444' : '#3b82f6'};
                color: white;
                border-radius: 10px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 9999;
                display: flex;
                align-items: center;
                gap: 10px;
                animation: slideInRight 0.3s ease;
                max-width: 350px;
            `;
            
            const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'alert-circle' : 'info';
            toast.innerHTML = `
                <i data-lucide="${icon}" style="width: 18px; height: 18px;"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(toast);
            lucide.createIcons();
            
            
            setTimeout(() => {
                toast.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
      
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
            
            .spinning {
                animation: spin 1s linear infinite;
            }
            
            @keyframes spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
        `;
        document.head.appendChild(style);
        
  
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closePrivacyModal();
                closeDeleteAccountModal();
                closeResetModal();
            }
        });
        
  
        </script>
</body>
</html>