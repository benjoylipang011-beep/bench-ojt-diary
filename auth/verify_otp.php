<?php
/**
 * Verify OTP Page
 * Location: BENCH_OJT_JOURNEY/auth/verify_otp.php
 */

require_once '../config/config.php';

// Get email from URL parameter
$email = isset($_GET['email']) ? filter_var($_GET['email'], FILTER_SANITIZE_EMAIL) : '';

if (empty($email)) {
    redirect('forgot_password.php');
}

// If already logged in, redirect
if (is_logged_in()) {
    $role = get_user_role();
    redirect($role === 'admin' ? '../admin/dashboard.php' : '../user/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Zoom Level Fixes - Prevent input field cutoff */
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
        
        .input-field {
            margin-bottom: 4px !important;
        }
        
        /* Input Focus - Green Theme */
        .input-field input {
            box-sizing: border-box !important;
            border: 2px solid #e2e8f0 !important;
        }
        
        .input-field input:focus {
            outline: none !important;
            border: 2px solid #22c55e !important;
            background: #ffffff !important;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1) !important;
        }
        
        .input-field input:focus ~ .input-icon {
            color: #22c55e !important;
        }
        
        /* Handle zoom levels 150-200% */
        @media (min-width: 600px) and (max-height: 700px) {
            .auth-container {
                max-height: none !important;
                min-height: auto !important;
            }
            
            .brand-panel,
            .form-panel {
                min-height: auto !important;
                padding: 30px 40px !important;
            }
        }
        
        @media (min-width: 1025px) {
            .form-panel {
                min-height: 550px;
            }
        }
        
        /* OTP Input Styles */
        .otp-inputs {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin: 20px 0;
        }

        .otp-input {
            width: 50px;
            height: 60px;
            text-align: center;
            font-size: 24px;
            font-weight: 600;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            background: #f8fafc;
            transition: all 0.3s ease;
        }

        .otp-input:focus {
            outline: none;
            border-color: #22c55e;
            background: white;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
        }

        .otp-input.error {
            border-color: #ef4444;
            background: rgba(239, 68, 68, 0.05);
        }

        .resend-link {
            color: #22c55e;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .resend-link:hover {
            color: #16a34a;
            text-decoration: underline;
        }

        .resend-link.disabled {
            color: #94a3b8;
            cursor: not-allowed;
            pointer-events: none;
        }

        .timer {
            color: #64748b;
            font-size: 14px;
            margin-top: 10px;
        }

        @media (max-width: 640px) {
            .otp-input {
                width: 45px;
                height: 55px;
                font-size: 20px;
            }
            .otp-inputs {
                gap: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="background-elements">
            <div class="gradient-ball ball-1"></div>
            <div class="gradient-ball ball-2"></div>
            <div class="gradient-ball ball-3"></div>
            <div class="grid-lines"></div>
        </div>

        <div class="auth-container">
            <div class="brand-panel">
                <div class="brand-logo">
                    <img src="../assets/images/logo.png" alt="BENCH Logo" class="mobile-logo-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="logo-circle">B</div>
                    <h1>BENCH OJT</h1>
                </div>

                <div class="brand-content">
                    <h2>Verify Your Email</h2>
                    <p class="brand-subtitle">We've sent a 6-digit verification code to <strong><?php echo htmlspecialchars($email); ?></strong></p>

                    <div class="brand-cards">
                        <div class="card">
                            <div class="card-icon">✅</div>
                            <div class="card-label">Sent</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">🔐</div>
                            <div class="card-label">Verify</div>
                        </div>
                        <div class="card">
                            <div class="card-icon">🔑</div>
                            <div class="card-label">Reset</div>
                        </div>
                    </div>

                    <p class="made-by">Made by Bench Lipang</p>
                </div>

                <p class="switch-prompt">
                    Wrong email?
                    <a href="forgot_password.php" class="switch-link">
                        Try Again <i class="fas fa-arrow-right"></i>
                    </a>
                </p>
            </div>

            <div class="form-panel">
                <div class="form-header">
                    <h2>Enter Verification Code</h2>
                    <p>Please enter the 6-digit code we sent to your email</p>
                </div>

                <form id="verifyOtpForm" class="modern-form" method="POST">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="otp-inputs">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required autocomplete="off">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required autocomplete="off">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required autocomplete="off">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required autocomplete="off">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required autocomplete="off">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required autocomplete="off">
                    </div>

                    <button type="submit" class="submit-button" id="submitBtn">
                        <span class="button-text">Verify Code</span>
                        <div class="button-loader" style="display: none;">
                            <div class="spinner"></div>
                        </div>
                    </button>

                    <div class="form-footer">
                        <p class="footer-text" style="text-align: center;">
                            Didn't receive the code? 
                            <a href="#" class="resend-link" id="resendLink">Resend Code</a>
                        </p>
                        <p class="timer" id="timer" style="text-align: center;"></p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const form = document.getElementById('verifyOtpForm');
        const submitBtn = document.getElementById('submitBtn');
        const buttonText = submitBtn.querySelector('.button-text');
        const buttonLoader = submitBtn.querySelector('.button-loader');
        const otpInputs = document.querySelectorAll('.otp-input');
        const resendLink = document.getElementById('resendLink');
        const timerElement = document.getElementById('timer');
        
        let countdown = 60;
        let timerInterval;

        otpInputs[0].focus();

        otpInputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                const value = e.target.value;
                
                if (!/^[0-9]$/.test(value)) {
                    e.target.value = '';
                    return;
                }

                if (value && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }

                input.classList.remove('error');

                if (index === otpInputs.length - 1 && value) {
                    const allFilled = Array.from(otpInputs).every(inp => inp.value.length === 1);
                    if (allFilled) {
                        setTimeout(() => form.requestSubmit(), 300);
                    }
                }
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !input.value && index > 0) {
                    otpInputs[index - 1].focus();
                }
            });

            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pastedData = e.clipboardData.getData('text').replace(/\D/g, '');
                
                if (pastedData.length === 6) {
                    otpInputs.forEach((inp, idx) => {
                        inp.value = pastedData[idx] || '';
                    });
                    otpInputs[5].focus();
                }
            });
        });

        function startTimer() {
            countdown = 60;
            resendLink.classList.add('disabled');
            
            timerInterval = setInterval(() => {
                countdown--;
                timerElement.textContent = `Resend code in ${countdown}s`;
                
                if (countdown <= 0) {
                    clearInterval(timerInterval);
                    timerElement.textContent = '';
                    resendLink.classList.remove('disabled');
                }
            }, 1000);
        }

        startTimer();

        resendLink.addEventListener('click', async (e) => {
            e.preventDefault();
            
            if (resendLink.classList.contains('disabled')) return;

            try {
                const formData = new FormData();
                formData.append('email', '<?php echo htmlspecialchars($email); ?>');
                formData.append('csrf_token', '<?php echo generate_csrf_token(); ?>');
                
                const response = await fetch('process_forgot_password.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showNotification('New verification code sent to your email', 'success');
                    startTimer();
                    
                    otpInputs.forEach(input => {
                        input.value = '';
                        input.classList.remove('error');
                    });
                    otpInputs[0].focus();
                } else {
                    showNotification(result.message, 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Failed to resend code. Please try again.', 'error');
            }
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const otpCode = Array.from(otpInputs).map(input => input.value).join('');

            if (otpCode.length !== 6) {
                showNotification('Please enter all 6 digits', 'error');
                otpInputs.forEach(input => input.classList.add('error'));
                return;
            }

            submitBtn.disabled = true;
            buttonText.style.display = 'none';
            buttonLoader.style.display = 'block';

            try {
                const formData = new FormData(form);
                formData.append('otp_code', otpCode);

                const response = await fetch('process_verify_otp.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showNotification(result.message, 'success');
                    
                    setTimeout(() => {
                        window.location.href = 'reset_password.php?token=' + result.token;
                    }, 1500);
                } else {
                    showNotification(result.message, 'error');
                    otpInputs.forEach(input => input.classList.add('error'));
                    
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

        function showNotification(message, type = 'error') {
            const existingNotification = document.querySelector('.error-notification, .success-notification');
            if (existingNotification) existingNotification.remove();

            const notification = document.createElement('div');
            notification.className = type === 'success' ? 'success-notification' : 'error-notification';
            
            notification.innerHTML = `
                <div class="${type}-icon"><span>${type === 'success' ? '✓' : '✕'}</span></div>
                <div class="${type}-content">
                    <p class="${type}-title">${type === 'success' ? 'Success' : 'Error'}</p>
                    <p class="${type}-message">${message}</p>
                </div>
                <button class="${type}-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
                <div class="error-progress"><div class="error-progress-bar"></div></div>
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