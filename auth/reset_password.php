<?php
/**
 * Reset Password Page - IMPROVED VERSION
 * Location: BENCH_OJT_JOURNEY/auth/reset_password.php
 */

require_once '../config/config.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';

if (empty($token)) {
    redirect('forgot_password.php');
}

// Verify token exists in session
if (!isset($_SESSION['reset_token']) || $token !== $_SESSION['reset_token']) {
    redirect('forgot_password.php');
}

// Check if token is expired
if (!isset($_SESSION['reset_token_expires']) || time() > $_SESSION['reset_token_expires']) {
    unset($_SESSION['reset_token'], $_SESSION['reset_email'], $_SESSION['reset_user_type'], $_SESSION['reset_token_expires']);
    redirect('forgot_password.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Password Strength Indicator */
        .password-strength {
            margin-top: 6px;
            margin-bottom: 12px;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }

        .password-strength.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .strength-bar {
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 3px;
        }

        .strength-text {
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s ease;
        }

        /* Password Requirements Box */
        .password-requirements {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            padding: 15px;
            margin: 15px 0;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .password-requirements h4 {
            margin: 0 0 10px 0;
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .password-requirements h4 i {
            color: #64748b;
            font-size: 16px;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            margin: 6px 0;
            transition: all 0.3s ease;
            padding: 2px 0;
        }

        .requirement i {
            font-size: 14px;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        .requirement.met {
            color: #22c55e;
        }

        .requirement.met i {
            color: #22c55e;
            animation: checkBounce 0.5s ease;
        }

        .requirement.unmet {
            color: #94a3b8;
        }

        @keyframes checkBounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }

        /* Enhanced Toggle Password Button */
        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 8px;
            border-radius: 6px;
            transition: all 0.3s ease;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-password:hover {
            color: #22c55e;
            background: rgba(34, 197, 94, 0.1);
        }

        .toggle-password:active {
            transform: translateY(-50%) scale(0.95);
        }

        /* Password Input Adjustments */
        .input-field.password-field input {
            padding-right: 48px;
        }

        /* Password Match Indicator */
        .password-match-indicator {
            position: absolute;
            right: 48px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 16px;
            opacity: 0;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .password-match-indicator.show {
            opacity: 1;
        }

        .password-match-indicator.match {
            color: #22c55e;
        }

        .password-match-indicator.no-match {
            color: #ef4444;
        }

        /* Enhanced Form Gap */
        .modern-form {
            gap: 16px;
        }

        /* Fix form panel overflow for desktop */
        .form-panel {
            overflow-y: auto;
            max-height: 90vh;
            padding-bottom: 30px;
        }

        /* Ensure button is always visible */
        .submit-button {
            margin-top: 10px;
            margin-bottom: 10px;
        }

        /* Success State Animation */
        @keyframes successPulse {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.4);
            }
            50% {
                box-shadow: 0 0 0 10px rgba(34, 197, 94, 0);
            }
        }

        .input-field.success input {
            border-color: #22c55e !important;
            background: rgba(34, 197, 94, 0.05) !important;
        }

        .input-field.success .input-icon {
            color: #22c55e !important;
        }

        /* Mobile Responsiveness */
        @media (max-width: 640px) {
            .password-requirements {
                padding: 15px;
            }

            .password-requirements h4 {
                font-size: 13px;
            }

            .requirement {
                font-size: 12px;
                margin: 6px 0;
            }

            .toggle-password {
                right: 12px;
                padding: 6px;
            }
        }

        /* Loading State */
        .submit-button:disabled {
            cursor: not-allowed;
            opacity: 0.7;
        }

        /* Icon Consistency */
        .fa-key {
            font-size: 16px;
        }

        .fa-check-circle {
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <!-- Background Elements -->
        <div class="background-elements">
            <div class="gradient-ball ball-1"></div>
            <div class="gradient-ball ball-2"></div>
            <div class="gradient-ball ball-3"></div>
            <div class="grid-lines"></div>
        </div>

        <div class="auth-container">
            <!-- Brand Panel -->
            <div class="brand-panel">
                <div class="brand-logo">
                    <img src="../assets/images/logo.png" alt="BENCH Logo" class="mobile-logo-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="logo-circle">B</div>
                    <h1>BENCH OJT</h1>
                </div>

                <div class="brand-content">
                    <h2>Create New Password</h2>
                    <p class="brand-subtitle">Your identity has been verified. Please create a strong new password to secure your account.</p>

                    <div class="brand-cards">
                        <div class="card">
                            <div class="card-icon">✅</div>
                            <div class="card-label">Verified</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">🔑</div>
                            <div class="card-label">Reset</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">🎉</div>
                            <div class="card-label">Done</div>
                        </div>
                    </div>

                    <p class="made-by">Made by Bench Lipang</p>
                </div>

                <p class="switch-prompt">
                    Remember your password?
                    <a href="login.php" class="switch-link">
                        Sign In <i class="fas fa-arrow-right"></i>
                    </a>
                </p>
            </div>

            <!-- Form Panel -->
            <div class="form-panel">
                <div class="form-header">
                    <h2>Reset Your Password</h2>
                    <p>Choose a strong password to protect your account</p>
                </div>

                <form id="resetPasswordForm" class="modern-form" method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <!-- New Password Input -->
                    <div class="input-field password-field" id="newPasswordField">
                        <i class="fas fa-key input-icon"></i>
                        <input 
                            type="password" 
                            name="password" 
                            id="password"
                            placeholder="New password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                        >
                        <button type="button" class="toggle-password" onclick="togglePassword('password')" aria-label="Toggle password visibility">
                            <i class="fas fa-eye"></i>
                        </button>
                        <div class="input-border"></div>
                    </div>

                    <!-- Password Strength Indicator -->
                    <div class="password-strength" id="passwordStrength">
                        <div class="strength-bar">
                            <div class="strength-fill"></div>
                        </div>
                        <p class="strength-text"></p>
                    </div>

                    <!-- Password Requirements -->
                    <div class="password-requirements">
                        <h4>
                            <i class="fas fa-shield-alt"></i>
                            Password Requirements
                        </h4>
                        <div class="requirement unmet" id="req-length">
                            <i class="fas fa-circle"></i>
                            <span>At least 8 characters long</span>
                        </div>
                        <div class="requirement unmet" id="req-uppercase">
                            <i class="fas fa-circle"></i>
                            <span>One uppercase letter (A-Z)</span>
                        </div>
                        <div class="requirement unmet" id="req-lowercase">
                            <i class="fas fa-circle"></i>
                            <span>One lowercase letter (a-z)</span>
                        </div>
                        <div class="requirement unmet" id="req-number">
                            <i class="fas fa-circle"></i>
                            <span>One number (0-9)</span>
                        </div>
                    </div>

                    <!-- Confirm Password Input -->
                    <div class="input-field password-field" id="confirmPasswordField">
                        <i class="fas fa-check-circle input-icon"></i>
                        <input 
                            type="password" 
                            name="confirm_password" 
                            id="confirm_password"
                            placeholder="Confirm new password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                        >
                        <span class="password-match-indicator" id="matchIndicator">
                            <i class="fas fa-times"></i>
                        </span>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')" aria-label="Toggle confirm password visibility">
                            <i class="fas fa-eye"></i>
                        </button>
                        <div class="input-border"></div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="submit-button" id="submitBtn">
                        <span class="button-text">
                            <i class="fas fa-lock"></i>
                            Reset Password
                        </span>
                        <div class="button-loader" style="display: none;">
                            <div class="spinner"></div>
                        </div>
                    </button>

                    <!-- Security Notice -->
                    <div class="form-footer">
                        <p class="footer-text">
                            <i class="fas fa-info-circle"></i>
                            After resetting, you'll be redirected to the login page
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const form = document.getElementById('resetPasswordForm');
        const submitBtn = document.getElementById('submitBtn');
        const buttonText = submitBtn.querySelector('.button-text');
        const buttonLoader = submitBtn.querySelector('.button-loader');
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const strengthIndicator = document.getElementById('passwordStrength');
        const matchIndicator = document.getElementById('matchIndicator');
        const newPasswordField = document.getElementById('newPasswordField');
        const confirmPasswordField = document.getElementById('confirmPasswordField');

        // Toggle password visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const button = input.parentElement.querySelector('.toggle-password');
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password strength checker
        passwordInput.addEventListener('input', () => {
            const password = passwordInput.value;
            
            if (password.length === 0) {
                strengthIndicator.classList.remove('visible');
                newPasswordField.classList.remove('success', 'error');
                return;
            }

            strengthIndicator.classList.add('visible');
            
            // Check requirements
            const hasLength = password.length >= 8;
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /\d/.test(password);

            updateRequirement('req-length', hasLength);
            updateRequirement('req-uppercase', hasUppercase);
            updateRequirement('req-lowercase', hasLowercase);
            updateRequirement('req-number', hasNumber);

            // Calculate and update strength
            const strength = calculatePasswordStrength(password);
            updateStrengthIndicator(strength);

            // Update field state
            const allMet = hasLength && hasUppercase && hasLowercase && hasNumber;
            if (allMet) {
                newPasswordField.classList.add('success');
                newPasswordField.classList.remove('error');
            } else {
                newPasswordField.classList.remove('success');
            }

            // Check password match if confirm field has value
            checkPasswordMatch();
        });

        // Confirm password checker
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);

        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;

            if (confirmPassword.length === 0) {
                matchIndicator.classList.remove('show');
                confirmPasswordField.classList.remove('success', 'error');
                return;
            }

            matchIndicator.classList.add('show');

            if (password === confirmPassword && password.length >= 8) {
                matchIndicator.classList.add('match');
                matchIndicator.classList.remove('no-match');
                matchIndicator.innerHTML = '<i class="fas fa-check"></i>';
                confirmPasswordField.classList.add('success');
                confirmPasswordField.classList.remove('error');
            } else {
                matchIndicator.classList.add('no-match');
                matchIndicator.classList.remove('match');
                matchIndicator.innerHTML = '<i class="fas fa-times"></i>';
                confirmPasswordField.classList.remove('success');
                if (confirmPassword.length >= 3) {
                    confirmPasswordField.classList.add('error');
                }
            }
        }

        function updateRequirement(id, met) {
            const element = document.getElementById(id);
            const icon = element.querySelector('i');
            
            if (met) {
                element.classList.remove('unmet');
                element.classList.add('met');
                icon.classList.remove('fa-circle');
                icon.classList.add('fa-check-circle');
            } else {
                element.classList.remove('met');
                element.classList.add('unmet');
                icon.classList.remove('fa-check-circle');
                icon.classList.add('fa-circle');
            }
        }

        function calculatePasswordStrength(password) {
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            if (/\d/.test(password)) strength++;
            if (/[^a-zA-Z\d]/.test(password)) strength++;
            
            return strength;
        }

        function updateStrengthIndicator(strength) {
            const fill = strengthIndicator.querySelector('.strength-fill');
            const text = strengthIndicator.querySelector('.strength-text');
            
            const levels = [
                { label: 'Very Weak', color: '#ef4444', width: '20%' },
                { label: 'Weak', color: '#f97316', width: '40%' },
                { label: 'Fair', color: '#eab308', width: '60%' },
                { label: 'Good', color: '#22c55e', width: '80%' },
                { label: 'Strong', color: '#16a34a', width: '100%' }
            ];
            
            const level = levels[Math.min(strength, 4)];
            fill.style.width = level.width;
            fill.style.background = level.color;
            text.textContent = level.label;
            text.style.color = level.color;
        }

        // Form submission
        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;

            // Validate password length
            if (password.length < 8) {
                showNotification('Password must be at least 8 characters long', 'error');
                newPasswordField.classList.add('error');
                return;
            }

            // Validate password requirements
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /\d/.test(password);

            if (!hasUppercase || !hasLowercase || !hasNumber) {
                showNotification('Password must meet all requirements', 'error');
                return;
            }

            // Validate password match
            if (password !== confirmPassword) {
                showNotification('Passwords do not match', 'error');
                confirmPasswordField.classList.add('error');
                return;
            }

            // Submit form
            submitBtn.disabled = true;
            buttonText.style.display = 'none';
            buttonLoader.style.display = 'block';

            try {
                const formData = new FormData(form);
                const response = await fetch('process_reset_password.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showNotification(result.message, 'success');
                    
                    // Clear form
                    form.reset();
                    
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 2000);
                } else {
                    showNotification(result.message, 'error');
                    
                    submitBtn.disabled = false;
                    buttonText.style.display = 'block';
                    buttonLoader.style.display = 'none';
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('An error occurred. Please try again.', 'error');
                
                submitBtn.disabled = false;
                buttonText.style.display = 'block';
                buttonLoader.style.display = 'none';
            }
        });

        // Notification system
        function showNotification(message, type = 'error') {
            const existingNotification = document.querySelector('.error-notification, .success-notification');
            if (existingNotification) {
                existingNotification.remove();
            }

            const notification = document.createElement('div');
            notification.className = type === 'success' ? 'success-notification' : 'error-notification';
            
            const icon = type === 'success' ? '✓' : '✕';
            const title = type === 'success' ? 'Success' : 'Error';
            
            notification.innerHTML = `
                <div class="${type}-icon">
                    <span>${icon}</span>
                </div>
                <div class="${type}-content">
                    <p class="${type}-title">${title}</p>
                    <p class="${type}-message">${message}</p>
                </div>
                <button class="${type}-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
                <div class="error-progress">
                    <div class="error-progress-bar"></div>
                </div>
            `;

            document.body.appendChild(notification);
            setTimeout(() => notification.classList.add('show'), 10);

            setTimeout(() => {
                notification.classList.add('hide');
                setTimeout(() => notification.remove(), 500);
            }, 5000);
        }

        // Auto-focus first input on page load
        window.addEventListener('load', () => {
            passwordInput.focus();
        });
    </script>
</body>
</html>