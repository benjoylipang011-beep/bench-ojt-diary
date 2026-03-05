<?php
/**
 * Forgot Password Page - FIXED VERSION
 * Location: BENCH_OJT_JOURNEY/auth/forgot_password.php
 * 
 * CHANGES:
 * - OTP modal ONLY shows when show_modal flag is true (Gmail not configured)
 * - When Gmail is configured, redirects directly without showing modal
 */

require_once '../config/config.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    $role = get_user_role();
    if ($role === 'admin') {
        redirect('../admin/dashboard.php');
    } else {
        redirect('../user/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Responsive fixes for zoom levels and input fields */
        .auth-container {
            overflow-y: auto !important;
            overflow-x: hidden !important;
        }
        
        .form-panel {
            overflow-y: auto !important;
            overflow-x: hidden !important;
            min-height: fit-content !important;
        }
        
        .brand-panel {
            overflow-y: auto !important;
            overflow-x: hidden !important;
            min-height: fit-content !important;
        }
        
        /* Fix for zoom levels - allow scrolling when content exceeds container */
        @media (min-width: 1025px) {
            .auth-container {
                overflow-y: auto;
                overflow-x: hidden;
            }
            
            .form-panel {
                min-height: 550px;
            }
        }
        
        /* Handle zoom levels 150-200% on desktop (appears as smaller viewport) */
        @media (min-width: 600px) and (max-height: 700px) {
            .auth-container {
                max-height: none !important;
                min-height: auto !important;
                overflow-y: auto !important;
            }
            
            .brand-panel,
            .form-panel {
                min-height: auto !important;
                overflow-y: auto !important;
            }
            
            .form-panel {
                padding: 30px 40px !important;
            }
            
            .brand-panel {
                padding: 30px 40px !important;
            }
        }
        
        /* Input field fixes */
        .input-field {
            position: relative;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: visible;
            margin-bottom: 4px;
        }
        
        .input-field input {
            box-sizing: border-box !important;
        }
        
        .input-field input:focus {
            outline: none;
            border: 2px solid #22c55e !important;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1) !important;
        }
        
        .input-field input:focus ~ .input-icon {
            color: #22c55e !important;
        }
        
        /* OTP Display Modal for Dev Mode (When Gmail NOT configured) */
        .otp-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 10000;
            align-items: center;
            justify-content: center;
        }
        .otp-modal.show {
            display: flex;
        }
        .otp-modal-content {
            background: white;
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            max-width: 500px;
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .otp-display {
            font-size: 48px;
            font-weight: bold;
            color: #22c55e;
            letter-spacing: 12px;
            margin: 20px 0;
            padding: 20px;
            background: #f0fdf4;
            border: 3px dashed #22c55e;
            border-radius: 12px;
        }
        .otp-copy-btn {
            background: #22c55e;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin: 10px 5px;
            transition: all 0.3s;
        }
        .otp-copy-btn:hover {
            background: #16a34a;
            transform: translateY(-2px);
        }
        .dev-badge {
            background: #fbbf24;
            color: #78350f;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <!-- OTP Display Modal (Only shown when Gmail is NOT configured) -->
    <div class="otp-modal" id="otpModal">
        <div class="otp-modal-content">
            <div class="dev-badge">🔧 DEVELOPMENT MODE</div>
            <h2 style="color: #22c55e; margin: 10px 0;">Your OTP Code</h2>
            <p style="color: #64748b; margin: 10px 0;">Copy this code to verify your email</p>
            <div class="otp-display" id="otpDisplay">------</div>
            <button class="otp-copy-btn" onclick="copyOTP()">
                <i class="fas fa-copy"></i> Copy Code
            </button>
            <button class="otp-copy-btn" onclick="continueToVerify()" style="background: #3b82f6;">
                <i class="fas fa-arrow-right"></i> Continue
            </button>
            <p style="font-size: 12px; color: #64748b; margin-top: 15px;">
                💡 Gmail SMTP is not configured. Configure it to send real emails.
            </p>
        </div>
    </div>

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
                    <h2>Password Recovery</h2>
                    <p class="brand-subtitle">Don't worry! Enter your email address and we'll send you a verification code to reset your password.</p>

                    <div class="brand-cards">
                        <div class="card">
                            <div class="card-icon">📧</div>
                            <div class="card-label">Email</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">🔐</div>
                            <div class="card-label">Verify</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">✅</div>
                            <div class="card-label">Reset</div>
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
                    <h2>Forgot Password?</h2>
                    <p>Enter your email address to receive a verification code</p>
                </div>

                <form id="forgotPasswordForm" class="modern-form" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="input-field">
                        <i class="fas fa-envelope input-icon"></i>
                        <input 
                            type="email" 
                            name="email" 
                            id="email"
                            placeholder="Email address"
                            required
                            autocomplete="email"
                        >
                        <div class="input-border"></div>
                    </div>

                    <button type="submit" class="submit-button" id="submitBtn">
                        <span class="button-text">Send Verification Code</span>
                        <div class="button-loader" style="display: none;">
                            <div class="spinner"></div>
                        </div>
                    </button>

                    <div class="form-footer">
                        <p class="footer-text">
                            <i class="fas fa-info-circle"></i>
                            We'll send a 6-digit code to your email
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const form = document.getElementById('forgotPasswordForm');
        const submitBtn = document.getElementById('submitBtn');
        const buttonText = submitBtn.querySelector('.button-text');
        const buttonLoader = submitBtn.querySelector('.button-loader');
        const emailInput = document.getElementById('email');
        const otpModal = document.getElementById('otpModal');
        const otpDisplay = document.getElementById('otpDisplay');
        
        let currentOTP = '';
        let currentEmail = '';

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            if (!emailInput.value.trim()) {
                showNotification('Please enter your email address', 'error');
                return;
            }

            submitBtn.disabled = true;
            buttonText.style.display = 'none';
            buttonLoader.style.display = 'block';

            try {
                const formData = new FormData(form);
                const response = await fetch('process_forgot_password.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                
                console.log('🔍 Password Reset Response:', result);

                if (result.success) {
                    currentEmail = emailInput.value;
                    
                    // FIXED: Check show_modal flag instead of dev_otp
                    if (result.show_modal === true) {
                        // Gmail NOT configured - show OTP modal
                        console.log('🔧 Gmail NOT configured - showing OTP modal');
                        currentOTP = result.dev_otp;
                        otpDisplay.textContent = result.dev_otp;
                        
                        // Show OTP modal
                        otpModal.classList.add('show');
                        
                        // Also show notification
                        showNotification('⚠️ DEV MODE: Gmail not configured. Your OTP is ' + result.dev_otp, 'success');
                        
                        // Log to console
                        console.log('🔑 YOUR OTP CODE:', result.dev_otp);
                        console.log('📧 Email:', result.dev_email);
                        console.log('⏰ Expires:', result.dev_expires);
                        
                    } else {
                        // Gmail IS configured - just redirect, NO modal
                        console.log('✅ Gmail configured - redirecting without modal');
                        showNotification(result.message, 'success');
                        setTimeout(() => {
                            window.location.href = 'verify_otp.php?email=' + encodeURIComponent(emailInput.value);
                        }, 1500);
                    }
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

        function copyOTP() {
            navigator.clipboard.writeText(currentOTP).then(() => {
                showNotification('✅ OTP copied to clipboard!', 'success');
            });
        }

        function continueToVerify() {
            window.location.href = 'verify_otp.php?email=' + encodeURIComponent(currentEmail);
        }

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
    </script>
</body>
</html>