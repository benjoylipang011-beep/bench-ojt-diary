<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';

// Allow access for both logged-in admins and from login page
$isLoggedIn = isLoggedIn();
$isAdmin = $isLoggedIn && isAdmin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $phone = clean_input($_POST['phone'] ?? '');
    $bio = clean_input($_POST['bio'] ?? '');
    $isSuperAdmin = isset($_POST['is_super_admin']) ? 1 : 0;
    $ipAddress = getClientIP();
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        // Validate password against security policy
        $passwordValidation = validatePasswordPolicy($password);
        
        if (!$passwordValidation['valid']) {
            $error = implode('<br>', $passwordValidation['errors']);
        } else {
            $conn = getDBConnection();
            
            // Check if email already exists
            $checkStmt = $conn->prepare("SELECT id FROM admins WHERE email = ?");
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = "An admin account with this email already exists.";
                $checkStmt->close();
            } else {
                $checkStmt->close();
                
                // Hash the password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new admin
                $insertStmt = $conn->prepare("INSERT INTO admins (name, email, password, phone, bio, is_super_admin, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
                $insertStmt->bind_param("sssssi", $name, $email, $hashedPassword, $phone, $bio, $isSuperAdmin);
                
                if ($insertStmt->execute()) {
                    $newAdminId = $conn->insert_id;
                    
                    // Log the activity if logged in as admin
                    if ($isAdmin) {
                        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
                        $adminId = $_SESSION['admin_id'];
                        
                        $logStmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent) VALUES (?, 'create_admin', ?, ?, ?)");
                        $description = "Created new admin account: $name ($email)";
                        $logStmt->bind_param("isss", $adminId, $description, $ipAddress, $userAgent);
                        $logStmt->execute();
                        $logStmt->close();
                        
                        // Log security event
                        logSecurityEvent('admin_created', 'medium', $adminId, 'admin', $ipAddress, 
                            "New admin account created: $name ($email)");
                    } else {
                        // Log security event for self-registration
                        logSecurityEvent('admin_self_registered', 'high', null, 'admin', $ipAddress, 
                            "New admin self-registered: $name ($email)");
                    }
                    
                    $success = "Admin account created successfully! Redirecting to login...";
                    
                    // Clear form fields
                    $name = $email = $phone = $bio = '';
                    
                    // Auto redirect after 2 seconds
                    header("refresh:2;url=admin_login.php");
                    
                } else {
                    $error = "Failed to create admin account. Please try again.";
                }
                
                $insertStmt->close();
            }
            
            $conn->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account - OJT Journey</title>
    <link rel="icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .back-link {
            position: absolute;
            top: 20px;
            left: 20px;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            padding: 8px 16px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .form-container {
            padding: 40px 30px;
        }

        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: start;
            gap: 12px;
        }

        .alert-error {
            background: #fee2e2;
            border: 1px solid #ef4444;
            color: #991b1b;
        }

        .alert-success {
            background: #d1fae5;
            border: 1px solid #22c55e;
            color: #065f46;
        }

        .alert svg {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .form-grid {
            display: grid;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-grid-2 {
            grid-template-columns: 1fr 1fr;
        }

        .form-group {
            position: relative;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-group label .required {
            color: #ef4444;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #9ca3af;
            padding: 4px;
        }

        .toggle-password:hover {
            color: #667eea;
        }

        .password-strength {
            margin-top: 8px;
        }

        .strength-bar {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .strength-fill {
            height: 100%;
            transition: all 0.3s ease;
            width: 0%;
        }

        .strength-weak { background: #ef4444; }
        .strength-medium { background: #f59e0b; }
        .strength-strong { background: #22c55e; }

        .strength-text {
            font-size: 12px;
            font-weight: 500;
        }

        .password-requirements {
            background: #f9fafb;
            border-radius: 10px;
            padding: 16px;
            margin-top: 12px;
        }

        .password-requirements p {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .password-requirements ul {
            list-style: none;
            padding: 0;
        }

        .password-requirements li {
            font-size: 12px;
            color: #6b7280;
            padding: 4px 0;
            padding-left: 24px;
            position: relative;
        }

        .password-requirements li:before {
            content: "○";
            position: absolute;
            left: 8px;
            color: #9ca3af;
        }

        .password-requirements li.met {
            color: #22c55e;
        }

        .password-requirements li.met:before {
            content: "✓";
            color: #22c55e;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            background: #f0f9ff;
            border: 2px solid #3b82f6;
            border-radius: 10px;
            margin-top: 20px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .checkbox-group label {
            cursor: pointer;
            font-size: 14px;
            color: #1e40af;
            font-weight: 500;
        }

        .submit-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 24px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        @media (max-width: 640px) {
            .form-grid-2 {
                grid-template-columns: 1fr;
            }

            .header {
                padding: 30px 20px;
            }

            .header h1 {
                font-size: 24px;
            }

            .form-container {
                padding: 30px 20px;
            }

            .back-link {
                position: static;
                display: inline-flex;
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="admin_login.php" class="back-link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                Back to Login
            </a>
            <h1>🎯 Create Admin Account</h1>
            <p>Set up a new administrator for the OJT Journey system</p>
        </div>

        <div class="form-container">
            <?php if ($error): ?>
            <div class="alert alert-error">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <div><?php echo $error; ?></div>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <div><?php echo $success; ?></div>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="createAdminForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Full Name <span class="required">*</span></label>
                        <input type="text" name="name" placeholder="Enter full name" required value="<?php echo htmlspecialchars($name ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Email Address <span class="required">*</span></label>
                        <input type="email" name="email" placeholder="admin@example.com" required value="<?php echo htmlspecialchars($email ?? ''); ?>">
                    </div>
                </div>

                <div class="form-grid form-grid-2">
                    <div class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <input type="password" name="password" id="password" placeholder="Enter password" required minlength="<?php echo getSetting('security_password_min_length', 8); ?>">
                            <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <div class="password-strength" id="passwordStrength" style="display: none;">
                            <div class="strength-bar">
                                <div class="strength-fill" id="strengthFill"></div>
                            </div>
                            <div class="strength-text" id="strengthText"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter password" required minlength="<?php echo getSetting('security_password_min_length', 8); ?>">
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="password-requirements">
                    <p>Password Requirements:</p>
                    <ul id="passwordReqs">
                        <li id="req-length">At least <?php echo getSetting('security_password_min_length', 8); ?> characters</li>
                        <?php if (getSetting('security_password_require_uppercase', 1)): ?>
                        <li id="req-uppercase">One uppercase letter (A-Z)</li>
                        <?php endif; ?>
                        <?php if (getSetting('security_password_require_lowercase', 1)): ?>
                        <li id="req-lowercase">One lowercase letter (a-z)</li>
                        <?php endif; ?>
                        <?php if (getSetting('security_password_require_numbers', 1)): ?>
                        <li id="req-number">One number (0-9)</li>
                        <?php endif; ?>
                        <?php if (getSetting('security_password_require_special', 1)): ?>
                        <li id="req-special">One special character (!@#$%...)</li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Phone Number <small>(Optional)</small></label>
                        <input type="tel" name="phone" placeholder="+63 XXX XXX XXXX" value="<?php echo htmlspecialchars($phone ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Bio <small>(Optional)</small></label>
                        <textarea name="bio" placeholder="Brief description about the administrator..."><?php echo htmlspecialchars($bio ?? ''); ?></textarea>
                    </div>
                </div>

                <?php if ($isAdmin && isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin']): ?>
                <div class="checkbox-group">
                    <input type="checkbox" name="is_super_admin" id="is_super_admin" value="1">
                    <label for="is_super_admin">
                        🔐 Grant Super Administrator privileges (full system access)
                    </label>
                </div>
                <?php endif; ?>

                <button type="submit" class="submit-btn">
                    Create Admin Account →
                </button>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(id) {
            const input = document.getElementById(id);
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        const passwordInput = document.getElementById('password');
        const strengthIndicator = document.getElementById('passwordStrength');
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            
            if (password.length === 0) {
                strengthIndicator.style.display = 'none';
                return;
            }

            strengthIndicator.style.display = 'block';

            const minLength = <?php echo getSetting('security_password_min_length', 8); ?>;
            let strength = 0;
            const requirements = {
                length: password.length >= minLength,
                <?php if (getSetting('security_password_require_uppercase', 1)): ?>
                uppercase: /[A-Z]/.test(password),
                <?php endif; ?>
                <?php if (getSetting('security_password_require_lowercase', 1)): ?>
                lowercase: /[a-z]/.test(password),
                <?php endif; ?>
                <?php if (getSetting('security_password_require_numbers', 1)): ?>
                number: /[0-9]/.test(password),
                <?php endif; ?>
                <?php if (getSetting('security_password_require_special', 1)): ?>
                special: /[^A-Za-z0-9]/.test(password)
                <?php endif; ?>
            };

            // Update requirement checkmarks
            if (document.getElementById('req-length')) {
                document.getElementById('req-length').classList.toggle('met', requirements.length);
            }
            <?php if (getSetting('security_password_require_uppercase', 1)): ?>
            if (document.getElementById('req-uppercase')) {
                document.getElementById('req-uppercase').classList.toggle('met', requirements.uppercase);
            }
            <?php endif; ?>
            <?php if (getSetting('security_password_require_lowercase', 1)): ?>
            if (document.getElementById('req-lowercase')) {
                document.getElementById('req-lowercase').classList.toggle('met', requirements.lowercase);
            }
            <?php endif; ?>
            <?php if (getSetting('security_password_require_numbers', 1)): ?>
            if (document.getElementById('req-number')) {
                document.getElementById('req-number').classList.toggle('met', requirements.number);
            }
            <?php endif; ?>
            <?php if (getSetting('security_password_require_special', 1)): ?>
            if (document.getElementById('req-special')) {
                document.getElementById('req-special').classList.toggle('met', requirements.special);
            }
            <?php endif; ?>

            // Calculate strength
            const totalRequirements = Object.keys(requirements).length;
            Object.values(requirements).forEach(met => {
                if (met) strength++;
            });

            // Update strength bar
            strengthFill.className = 'strength-fill';
            const strengthPercent = (strength / totalRequirements) * 100;
            strengthFill.style.width = strengthPercent + '%';
            
            if (strengthPercent <= 50) {
                strengthFill.classList.add('strength-weak');
                strengthText.textContent = '⚠️ Weak password';
                strengthText.style.color = '#ef4444';
            } else if (strengthPercent <= 80) {
                strengthFill.classList.add('strength-medium');
                strengthText.textContent = '⚡ Medium password';
                strengthText.style.color = '#f59e0b';
            } else {
                strengthFill.classList.add('strength-strong');
                strengthText.textContent = '✓ Strong password';
                strengthText.style.color = '#22c55e';
            }
        });

        // Password match validation
        const confirmPassword = document.getElementById('confirm_password');
        confirmPassword.addEventListener('input', function() {
            if (this.value !== passwordInput.value) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>