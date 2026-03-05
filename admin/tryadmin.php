<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: ../admin/admin_dashboard.php');
    } else {
        header('Location: ../user/dashboard.php');
    }
    exit();
}

$error = '';
$success = '';
$lockoutSecondsRemaining = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $ipAddress = getClientIP();
    
    // Check if account is locked out
    $lockoutStatus = checkLoginLockout($email, $ipAddress, 'admin');
    
    if ($lockoutStatus['locked']) {
        $remainingMinutes = ceil($lockoutStatus['remaining_time'] / 60);
        $lockoutSecondsRemaining = $lockoutStatus['remaining_time'];
        $error = "Too many failed login attempts. Please try again in $remainingMinutes minute(s).";
        
        // Log the lockout attempt
        logSecurityEvent('login_lockout_attempt', 'medium', null, 'admin', $ipAddress, 
            "Attempted login while locked out: $email");
    } else {
        $conn = getDBConnection();
        
        // Query the admins table
        $sql = "SELECT * FROM admins WHERE email = ? AND is_active = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            
            if (password_verify($password, $admin['password'])) {
                // Successful login - log it
                logLoginAttempt($email, $ipAddress, 'admin', true);
                
                // Set session variables
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['name'] = $admin['name'];
                $_SESSION['email'] = $admin['email'];
                $_SESSION['role'] = 'admin';
                $_SESSION['is_super_admin'] = $admin['is_super_admin'];
                $_SESSION['photo'] = $admin['profile_picture'] ? '../' . $admin['profile_picture'] : null;
                $_SESSION['theme'] = $admin['theme'];
                $_SESSION['LAST_ACTIVITY'] = time();
                
                // Create session log
                createSessionLog($admin['id'], 'admin', session_id(), $ipAddress);
                
                // Update last login
                $updateStmt = $conn->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
                $updateStmt->bind_param("i", $admin['id']);
                $updateStmt->execute();
                $updateStmt->close();
                
                // Log activity
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
                $logStmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent) VALUES (?, 'login', 'Admin logged in successfully', ?, ?)");
                $logStmt->bind_param("iss", $admin['id'], $ipAddress, $userAgent);
                $logStmt->execute();
                $logStmt->close();
                
                // Log security event
                logSecurityEvent('admin_login', 'low', $admin['id'], 'admin', $ipAddress, 
                    "Admin logged in: {$admin['name']}");
                
                $stmt->close();
                $conn->close();
                
                header('Location: ../admin/admin_dashboard.php');
                exit();
            } else {
                // Failed login - log it
                logLoginAttempt($email, $ipAddress, 'admin', false);
                
                $remainingAttempts = $lockoutStatus['max_attempts'] - ($lockoutStatus['attempts'] + 1);
                
                if ($remainingAttempts > 0) {
                    $error = "Incorrect password. You have $remainingAttempts attempt(s) remaining.";
                } else {
                    $lockoutMinutes = getSetting('security_lockout_time', 15);
                    $lockoutSecondsRemaining = $lockoutMinutes * 60;
                    $error = "Incorrect password. Your account has been locked for $lockoutMinutes minutes due to too many failed attempts.";
                }
            }
        } else {
            // Log failed attempt for non-existent email
            logLoginAttempt($email, $ipAddress, 'admin', false);
            
            $remainingAttempts = $lockoutStatus['max_attempts'] - ($lockoutStatus['attempts'] + 1);
            
            if ($remainingAttempts > 0) {
                $error = "No admin account found with this email. $remainingAttempts attempt(s) remaining.";
            } else {
                $lockoutMinutes = getSetting('security_lockout_time', 15);
                $lockoutSecondsRemaining = $lockoutMinutes * 60;
                $error = "Too many failed attempts. Please try again in $lockoutMinutes minutes.";
            }
        }
        
        $stmt->close();
        $conn->close();
    }
} else {
    // Check for existing lockout on page load
    $ipAddress = getClientIP();
    $email = $_GET['email'] ?? '';
    
    if (!empty($email)) {
        $lockoutStatus = checkLoginLockout($email, $ipAddress, 'admin');
        if ($lockoutStatus['locked']) {
            $remainingMinutes = ceil($lockoutStatus['remaining_time'] / 60);
            $lockoutSecondsRemaining = $lockoutStatus['remaining_time'];
            $error = "Your account is locked. Please wait $remainingMinutes minute(s) before trying again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign In - OJT Diary</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="icon" type="icon/image" href="../assets/images/">
    <link rel="icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <style>
        /* Countdown Timer Styles */
        .countdown-container {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 2px solid #f87171;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
            text-align: center;
            animation: pulseWarning 2s ease-in-out infinite;
        }
        
        @keyframes pulseWarning {
            0%, 100% { box-shadow: 0 0 0 0 rgba(248, 113, 113, 0.4); }
            50% { box-shadow: 0 0 0 10px rgba(248, 113, 113, 0); }
        }
        
        .countdown-timer {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 12px;
        }
        
        .time-unit {
            display: flex;
            flex-direction: column;
            align-items: center;
            background: white;
            padding: 12px 16px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            min-width: 70px;
        }
        
        .time-value {
            font-size: 32px;
            font-weight: 700;
            color: #dc2626;
            font-family: 'Courier New', monospace;
        }
        
        .time-label {
            font-size: 12px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 4px;
        }
        
        .countdown-message {
            color: #991b1b;
            font-weight: 600;
            font-size: 14px;
            margin: 0;
        }
        
        .countdown-progress {
            width: 100%;
            height: 4px;
            background: rgba(0, 0, 0, 0.1);
            border-radius: 2px;
            margin-top: 12px;
            overflow: hidden;
        }
        
        .countdown-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #dc2626, #f87171);
            width: 0%;
            transition: width 1s linear;
        }

        /* Create Account Button */
        .create-account-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #22c55e;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
            background: rgba(34, 197, 94, 0.1);
        }

        .create-account-btn:hover {
            background: rgba(34, 197, 94, 0.2);
            transform: translateY(-2px);
        }

        .create-account-btn svg {
            width: 18px;
            height: 18px;
        }

        .auth-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e2e8f0;
            margin-top: 20px;
            padding-top: 20px;
        }

        @media (max-width: 768px) {
            .auth-links {
                flex-direction: column;
                gap: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <!-- Left Section - Form -->
        <div class="left-section">
            <!-- Mobile Logo -->
            <div class="mobile-logo" id="mobileLogo" style="display: none;">
                <img src="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg" alt="OJT Logo">
                <h1>Admin Portal</h1>
            </div>

            <div class="auth-container">
                <div class="auth-header">
                    <h1>Admin Sign In</h1>
                    <p>Welcome back! Sign in to access the admin dashboard.</p>
                </div>

                <?php if ($error): ?>
                <div class="error-notification show">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <div>
                        <strong>Error</strong>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($success): ?>
                <div class="success-notification show">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <div>
                        <strong>Success</strong>
                        <p><?php echo htmlspecialchars($success); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Countdown Container (shown when locked out) -->
                <div class="countdown-container" id="countdownContainer" style="display: none;">
                    <p class="countdown-message">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: inline; vertical-align: middle; margin-right: 8px;">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Account Locked - Please Wait
                    </p>
                    <div class="countdown-timer">
                        <div class="time-unit">
                            <div class="time-value" id="minutes">00</div>
                            <div class="time-labe l">Minutes</div>
                        </div>
                        <div class="time-unit">
                            <div class="time-value" id="seconds">00</div>
                            <div class="time-label">Seconds</div>
                        </div>
                    </div>
                    <div class="countdown-progress">
                        <div class="countdown-progress-bar" id="countdownProgressBar"></div>
                    </div>
                </div>

                <form method="POST" action="" class="modern-form" id="authForm">
                    <div class="input-field">
                        <div class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                        </div>
                        <input type="email" name="email" id="emailInput" placeholder="Admin Email Address" required>
                        <div class="input-border"></div>
                    </div>

                    <div class="input-field">
                        <div class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </div>
                        <input type="password" name="password" id="password" placeholder="Password" required minlength="6">
                        <button type="button" class="password-toggle" onclick="togglePassword('password', this)">
                            <svg class="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                        <div class="input-border"></div>
                    </div>

                    <button type="submit" class="submit-button" id="submitButton">
                        <span id="submitText">Sign In</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>
                </form>

                <div class="auth-links">
                    <a href="create_admin_account.php" class="create-account-btn">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <line x1="20" y1="8" x2="20" y2="14"></line>
                            <line x1="23" y1="11" x2="17" y2="11"></line>
                        </svg>
                        Create Admin Account
                    </a>
                    <a href="../auth/login.php" style="color: #64748b; text-decoration: none; font-size: 14px;">
                        Go to User Login
                    </a>
                </div>
            </div>
        </div>

        <div class="right-section" id="desktopLogo">
            <div class="brand-content">
                <div class="logo-container">
                    <img src="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg" alt="OJT Logo" class="logo-image">
                </div>
                <h1 class="brand-title" id="brandTitle">Admin Portal</h1>
                <p class="brand-description">Manage your OJT system with comprehensive administrative controls</p>
                <div class="features-list">
                    <div class="feature-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Full system management</span>
                    </div>
                    <div class="feature-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>User administration</span>
                    </div>
                    <div class="feature-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Security & monitoring</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Lockout countdown functionality
        let lockoutSecondsRemaining = <?php echo $lockoutSecondsRemaining; ?>;
        let countdownInterval = null;
        const totalLockoutSeconds = lockoutSecondsRemaining;
        
        function startCountdown() {
            if (lockoutSecondsRemaining > 0) {
                // Show countdown container
                document.getElementById('countdownContainer').style.display = 'block';
                
                // Disable submit button
                const submitButton = document.getElementById('submitButton');
                submitButton.disabled = true;
                
                // Update countdown every second
                countdownInterval = setInterval(updateCountdown, 1000);
                
                // Initial update
                updateCountdown();
            }
        }
        
        function updateCountdown() {
            if (lockoutSecondsRemaining <= 0) {
                clearInterval(countdownInterval);
                endCountdown();
                return;
            }
            
            const minutes = Math.floor(lockoutSecondsRemaining / 60);
            const seconds = lockoutSecondsRemaining % 60;
            
            // Update display
            document.getElementById('minutes').textContent = String(minutes).padStart(2, '0');
            document.getElementById('seconds').textContent = String(seconds).padStart(2, '0');
            
            // Update progress bar
            const progressPercent = ((totalLockoutSeconds - lockoutSecondsRemaining) / totalLockoutSeconds) * 100;
            document.getElementById('countdownProgressBar').style.width = progressPercent + '%';
            
            // Update button text
            document.getElementById('submitText').textContent = `Wait ${minutes}:${String(seconds).padStart(2, '0')}`;
            
            lockoutSecondsRemaining--;
        }
        
        function endCountdown() {
            // Hide countdown container
            document.getElementById('countdownContainer').style.display = 'none';
            
            // Enable submit button
            const submitButton = document.getElementById('submitButton');
            submitButton.disabled = false;
            document.getElementById('submitText').textContent = 'Sign In';
            
            // Hide error notification
            const errorNotif = document.querySelector('.error-notification.show');
            if (errorNotif) {
                errorNotif.classList.remove('show');
            }
        }
        
        // Start countdown on page load if needed
        window.addEventListener('load', function() {
            if (lockoutSecondsRemaining > 0) {
                startCountdown();
            }
            checkMobile();
        });
        
        function updateScrollPrevention() {
            const isMobile = window.innerWidth <= 1024;
            if (isMobile) {
                document.body.style.overflow = 'auto';
                document.documentElement.style.overflow = 'auto';
            } else {
                document.body.style.overflow = 'hidden';
                document.documentElement.style.overflow = 'hidden';
            }
        }
        
        function checkMobile() {
            const isMobile = window.innerWidth <= 768;
            const mobileLogo = document.getElementById('mobileLogo');
            const desktopLogo = document.getElementById('desktopLogo');
            const brandTitle = document.getElementById('brandTitle');
            
            if (isMobile) {
                mobileLogo.style.display = 'block';
                desktopLogo.style.display = 'none';
                brandTitle.style.display = 'none';
            } else {
                mobileLogo.style.display = 'none';
                desktopLogo.style.display = 'flex';
                brandTitle.style.display = 'block';
            }
            
            updateScrollPrevention();
        }
        
        window.addEventListener('resize', checkMobile);
        
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
        }
        
        // Auto-hide error notification after 5 seconds (if not locked out)
        setTimeout(() => {
            if (lockoutSecondsRemaining <= 0) {
                const errorNotif = document.querySelector('.error-notification.show');
                if (errorNotif) errorNotif.classList.remove('show');
            }
        }, 5000);
    </script>
</body>
</html>