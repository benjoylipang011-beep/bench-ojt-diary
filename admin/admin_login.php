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
        /* ---- Logo fixes: match sidebar appearance ---- */
        .logo-circle {
            width: 44px;
            height: 44px;
            background: #ffffff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,.2);
            border: 2px solid rgba(255,255,255,.4);
            padding: 5px;
            flex-shrink: 0;
        }

        .mobile-logo-img {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            object-fit: contain;
            background: #ffffff;
            padding: 6px;
            box-shadow: 0 4px 15px rgba(0,0,0,.2);
            border: 2px solid rgba(255,255,255,.3);
            display: none;
        }

        @media (max-width: 768px) {
            .brand-logo .logo-circle,
            .brand-logo h1 { display: none; }
            .mobile-logo-img { display: block; }
            .brand-logo { justify-content: center; margin-bottom: 12px; }
        }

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
            line-height: 1;
            font-family: 'Courier New', monospace;
        }
        
        .time-label {
            font-size: 12px;
            color: #64748b;
            text-transform: uppercase;
            margin-top: 4px;
            font-weight: 600;
        }
        
        .countdown-message {
            color: #991b1b;
            font-size: 14px;
            font-weight: 600;
            margin: 0 0 8px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .countdown-icon {
            animation: spin 2s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .submit-button:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .submit-button:disabled:hover {
            transform: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        /* Progress bar for countdown */
        .countdown-progress {
            width: 100%;
            height: 4px;
            background: #fee2e2;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 12px;
        }
        
        .countdown-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #dc2626, #f87171);
            transition: width 1s linear;
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <?php if ($error): ?>
        <div class="error-notification show">
            <div class="error-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div class="error-content">
                <h4 class="error-title">Authentication Error</h4>
                <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
            </div>
            <button class="error-close" onclick="this.parentElement.classList.remove('show')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
            <div class="error-progress">
                <div class="error-progress-bar"></div>
            </div>
        </div>
        <?php endif; ?>

        <div class="background-elements">
            <div class="gradient-ball ball-1"></div>
            <div class="gradient-ball ball-2"></div>
            <div class="gradient-ball ball-3"></div>
            <div class="grid-lines"></div>
        </div>

        <div class="auth-container" id="authContainer">
            <div class="brand-panel">
                <div class="brand-logo">
                    <img src="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg" alt="OJT Diary Logo" class="mobile-logo-img" id="mobileLogo">
                    <div class="logo-circle" id="desktopLogo">
                        <img src="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg" alt="OJT Diary Logo" style="width:100%;height:100%;object-fit:contain;">
                    </div>
                    <h1 id="brandTitle">OJT Admin</h1>
                </div>
                
                <div class="brand-content">
                    <h2 id="brandHeading">Admin Portal</h2>
                    <p class="brand-subtitle" id="brandSubtitle">
                        Sign in to access the administrative dashboard and manage the system.
                    </p>
                    
                    <div class="brand-cards">
                        <div class="card">
                            <div class="card-icon">🔒</div>
                            <div class="card-label">Secure</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">⚡</div>
                            <div class="card-label">Fast</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">💼</div>
                            <div class="card-label">Professional</div>
                        </div>
                    </div>
                    
                    <div class="made-by">© made by Bench Lipang</div>
                </div>
            </div>

            <div class="form-panel" id="formPanel">
                <div class="form-header">
                    <h2 id="formTitle">Admin Sign In</h2>
                    <p id="formSubtitle">
                        Enter your admin credentials to access the dashboard
                    </p>
                </div>

                <!-- Countdown Timer (shown only when locked out) -->
                <div id="countdownContainer" class="countdown-container" style="display: none;">
                    <p class="countdown-message">
                        <svg class="countdown-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Account Locked - Please Wait
                    </p>
                    <div class="countdown-timer">
                        <div class="time-unit">
                            <div class="time-value" id="minutes">00</div>
                            <div class="time-label">Minutes</div>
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

                <div class="mobile-switch-prompt" style="border-top: 1px solid #e2e8f0; margin-top: 20px; padding-top: 20px; text-align: center;">
                    <p style="color: #64748b; font-size: 14px; margin: 0;">
                        Need help? <a href="../auth/login.php" style="color: #22c55e; text-decoration: none; font-weight: 600;">Go to User Login</a>
                    </p>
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