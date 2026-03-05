<?php
/**
 * Email Handler for Sending OTP via Gmail SMTP
 * Location: BENCH_OJT_JOURNEY/config/EmailHandler.php
 * 
 * SETUP INSTRUCTIONS:
 * 1. Enable 2-Factor Authentication on your Gmail account
 * 2. Generate App Password: https://myaccount.google.com/apppasswords
 * 3. Update the constants below with your Gmail credentials
 */

class EmailHandler {
    // Gmail SMTP Configuration
    private const SMTP_HOST = 'smtp.gmail.com';
    private const SMTP_PORT = 465;  // or 465 for SSL
    private const SMTP_USERNAME = 'benjoylipang011@gmail.com'; // ⚠️ CHANGE THIS
    private const SMTP_PASSWORD = 'tkui czow qrsc tmsg'; // ⚠️ CHANGE THIS (16-character app password)
    private const FROM_EMAIL = 'benjoylipang011@gmail.com'; // ⚠️ CHANGE THIS
    private const FROM_NAME = 'BENCH OJT Journey';
    
    /**
     * Send OTP Email via Gmail SMTP
     * 
     * @param string $to Recipient email
     * @param string $recipientName Recipient name
     * @param string $otpCode 6-digit OTP code
     * @param string $expiresAt Expiration time
     * @return array Result with success status and message
     */
    public static function sendOTPEmail($to, $recipientName, $otpCode, $expiresAt) {
        try {
            // Validate email
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                return [
                    'success' => false,
                    'message' => 'Invalid email address'
                ];
            }
            
            // Check if Gmail credentials are configured
            if (self::SMTP_USERNAME === 'your-email@gmail.com' || 
                self::SMTP_PASSWORD === 'your-app-password') {
                
                // In development mode, return warning
                if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
                    return [
                        'success' => false,
                        'message' => '⚠️ Gmail SMTP not configured. Update EmailHandler.php with your Gmail credentials.',
                        'dev_mode' => true
                    ];
                }
                
                return [
                    'success' => false,
                    'message' => 'Email service not configured'
                ];
            }
            
            // Email Subject
            $subject = "Password Reset Code - " . APP_NAME;
            
            // Email Body (HTML)
            $htmlBody = self::getEmailTemplate($recipientName, $otpCode, $expiresAt);
            
            // Email Headers
            $headers = self::getEmailHeaders();
            
            // Create boundary for multipart email
            $boundary = md5(time());
            
            // Multipart headers
            $multipartHeaders = $headers;
            $multipartHeaders .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
            
            // Email body with both plain text and HTML
            $message = "--{$boundary}\r\n";
            $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
            $message .= self::getPlainTextVersion($recipientName, $otpCode);
            $message .= "\r\n\r\n";
            $message .= "--{$boundary}\r\n";
            $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
            $message .= $htmlBody;
            $message .= "\r\n\r\n";
            $message .= "--{$boundary}--";
            
            // Send via SMTP
            $smtpResult = self::sendViaSMTP($to, $subject, $message, $multipartHeaders);
            
            if ($smtpResult['success']) {
                return [
                    'success' => true,
                    'message' => 'OTP sent successfully to ' . $to
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $smtpResult['message']
                ];
            }
            
        } catch (Exception $e) {
            error_log("Email sending error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to send email: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Send email via Gmail SMTP - FIXED VERSION FOR XAMPP/Windows
     */
    private static function sendViaSMTP($to, $subject, $message, $headers) {
        try {
            // Create SSL context with proper options for Windows/XAMPP
            $context = stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ]);
            
            // Connect to Gmail SMTP server with SSL context
            $smtp = stream_socket_client(
                'ssl://' . self::SMTP_HOST . ':' . self::SMTP_PORT,
                $errno,
                $errstr,
                30,
                STREAM_CLIENT_CONNECT,
                $context
            );
            
            if (!$smtp) {
                error_log("SMTP Connection Error: $errstr ($errno)");
                return [
                    'success' => false,
                    'message' => "SMTP connection failed: $errstr ($errno)"
                ];
            }
            
            // Set timeout
            stream_set_timeout($smtp, 30);
            
            // Read greeting
            $response = fgets($smtp, 515);
            if (!$response || strpos($response, '220') === false) {
                fclose($smtp);
                return [
                    'success' => false,
                    'message' => 'SMTP server not responding correctly: ' . $response
                ];
            }
            
            // Say EHLO
            fputs($smtp, "EHLO " . self::SMTP_HOST . "\r\n");
            $response = self::getFullResponse($smtp);
            
            // AUTH LOGIN
            fputs($smtp, "AUTH LOGIN\r\n");
            $response = fgets($smtp, 515);
            
            if (strpos($response, '334') === false) {
                fclose($smtp);
                return [
                    'success' => false,
                    'message' => 'AUTH LOGIN failed: ' . $response
                ];
            }
            
            // Send username
            fputs($smtp, base64_encode(self::SMTP_USERNAME) . "\r\n");
            $response = fgets($smtp, 515);
            
            if (strpos($response, '334') === false) {
                fclose($smtp);
                return [
                    'success' => false,
                    'message' => 'Username authentication failed: ' . $response
                ];
            }
            
            // Send password
            fputs($smtp, base64_encode(self::SMTP_PASSWORD) . "\r\n");
            $response = fgets($smtp, 515);
            
            if (strpos($response, '235') === false) {
                fclose($smtp);
                return [
                    'success' => false,
                    'message' => 'SMTP authentication failed. Check your Gmail credentials and App Password.'
                ];
            }
            
            // MAIL FROM
            fputs($smtp, "MAIL FROM: <" . self::FROM_EMAIL . ">\r\n");
            $response = fgets($smtp, 515);
            
            if (strpos($response, '250') === false) {
                fclose($smtp);
                return [
                    'success' => false,
                    'message' => 'MAIL FROM failed: ' . $response
                ];
            }
            
            // RCPT TO
            fputs($smtp, "RCPT TO: <$to>\r\n");
            $response = fgets($smtp, 515);
            
            if (strpos($response, '250') === false) {
                fclose($smtp);
                return [
                    'success' => false,
                    'message' => 'RCPT TO failed: ' . $response
                ];
            }
            
            // DATA
            fputs($smtp, "DATA\r\n");
            $response = fgets($smtp, 515);
            
            if (strpos($response, '354') === false) {
                fclose($smtp);
                return [
                    'success' => false,
                    'message' => 'DATA command failed: ' . $response
                ];
            }
            
            // Email headers and body
            fputs($smtp, "To: $to\r\n");
            fputs($smtp, "From: " . self::FROM_NAME . " <" . self::FROM_EMAIL . ">\r\n");
            fputs($smtp, "Subject: $subject\r\n");
            fputs($smtp, $headers);
            fputs($smtp, "\r\n");
            fputs($smtp, $message);
            fputs($smtp, "\r\n.\r\n");
            
            $response = fgets($smtp, 515);
            
            if (strpos($response, '250') === false) {
                fclose($smtp);
                return [
                    'success' => false,
                    'message' => 'Email sending failed: ' . $response
                ];
            }
            
            // QUIT
            fputs($smtp, "QUIT\r\n");
            fclose($smtp);
            
            return [
                'success' => true,
                'message' => 'Email sent successfully'
            ];
            
        } catch (Exception $e) {
            error_log("SMTP Exception: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'SMTP error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get full SMTP response (for multi-line responses)
     */
    private static function getFullResponse($smtp) {
        $response = '';
        while ($line = fgets($smtp, 515)) {
            $response .= $line;
            // Check if this is the last line (format: "250 OK" or "250-...")
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    }
    
    /**
     * Get email headers
     */
    private static function getEmailHeaders() {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "From: " . self::FROM_NAME . " <" . self::FROM_EMAIL . ">\r\n";
        $headers .= "Reply-To: " . self::FROM_EMAIL . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        $headers .= "X-Priority: 1\r\n";
        
        return $headers;
    }
    
    /**
     * Get HTML email template
     */
    private static function getEmailTemplate($recipientName, $otpCode, $expiresAt) {
        $appName = defined('APP_NAME') ? APP_NAME : 'BENCH OJT Journey';
        $expiryTime = date('h:i A', strtotime($expiresAt));
        
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            line-height: 1.6; 
            color: #333; 
            background-color: #f4f4f4; 
            margin: 0; 
            padding: 0; 
        }
        .container { 
            max-width: 600px; 
            margin: 40px auto; 
            background: white; 
            border-radius: 12px; 
            overflow: hidden; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.15); 
        }
        .header { 
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); 
            color: white; 
            padding: 40px 30px; 
            text-align: center; 
        }
        .header h1 { 
            margin: 0; 
            font-size: 28px; 
            font-weight: 700;
        }
        .header p {
            margin: 10px 0 0 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .content { 
            padding: 40px 30px; 
        }
        .greeting {
            font-size: 18px;
            color: #1f2937;
            margin-bottom: 20px;
        }
        .otp-box { 
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border: 3px dashed #22c55e; 
            border-radius: 12px; 
            padding: 30px; 
            text-align: center; 
            margin: 30px 0; 
        }
        .otp-label {
            font-size: 13px;
            color: #16a34a;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .otp-code { 
            font-size: 42px; 
            font-weight: 800; 
            color: #22c55e; 
            letter-spacing: 12px; 
            margin: 15px 0; 
            font-family: 'Courier New', monospace;
        }
        .otp-expiry {
            font-size: 13px;
            color: #64748b;
            margin-top: 10px;
        }
        .warning { 
            background: #fef3c7; 
            border-left: 4px solid #f59e0b; 
            padding: 20px; 
            margin: 25px 0; 
            border-radius: 6px; 
        }
        .warning-title {
            font-weight: 700;
            color: #92400e;
            margin-bottom: 10px;
            font-size: 15px;
        }
        .warning ul { 
            margin: 10px 0 0 0; 
            padding-left: 20px; 
            color: #78350f;
        }
        .warning li {
            margin: 8px 0;
        }
        .footer { 
            background: #f8fafc; 
            padding: 30px 20px; 
            text-align: center; 
            color: #64748b; 
            border-top: 1px solid #e2e8f0;
        }
        .footer-brand {
            font-weight: 700;
            color: #1f2937;
            font-size: 16px;
            margin-bottom: 5px;
        }
        .footer-credit {
            font-size: 13px;
            color: #94a3b8;
            margin-top: 5px;
        }
        .footer-note {
            font-size: 12px;
            color: #94a3b8;
            margin-top: 15px;
            font-style: italic;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background: #22c55e;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🔐 Password Reset Request</h1>
            <p>Security verification code</p>
        </div>
        <div class='content'>
            <div class='greeting'>
                Hello, <strong>{$recipientName}</strong>!
            </div>
            
            <p>We received a request to reset your password for your <strong>{$appName}</strong> account.</p>
            
            <p>To verify that this request was made by you, please use the verification code below:</p>
            
            <div class='otp-box'>
                <div class='otp-label'>Verification Code</div>
                <div class='otp-code'>{$otpCode}</div>
                <div class='otp-expiry'>⏰ Valid until {$expiryTime} (10 minutes)</div>
            </div>
            
            <div class='warning'>
                <div class='warning-title'>⚠️ Security Notice</div>
                <ul>
                    <li><strong>DO NOT share this code</strong> with anyone, including our support team</li>
                    <li>This code expires in <strong>10 minutes</strong></li>
                    <li>If you didn't request this reset, <strong>ignore this email</strong> and your password will remain unchanged</li>
                    <li>For security reasons, change your password immediately if you suspect unauthorized access</li>
                </ul>
            </div>
            
            <p style='color: #64748b; font-size: 14px; margin-top: 25px;'>
                If you didn't request a password reset, please ignore this email or contact our support team if you have concerns about your account security.
            </p>
        </div>
        <div class='footer'>
            <div class='footer-brand'>{$appName}</div>
            <div class='footer-credit'>Made by Bench Lipang</div>
            <div class='footer-note'>
                This is an automated security email. Please do not reply to this message.
            </div>
        </div>
    </div>
</body>
</html>
HTML;
    }
    
    /**
     * Get plain text version of email
     */
    private static function getPlainTextVersion($recipientName, $otpCode) {
        $appName = defined('APP_NAME') ? APP_NAME : 'BENCH OJT Journey';
        
        return <<<TEXT
Password Reset Request - {$appName}

Hello, {$recipientName}!

We received a request to reset your password.

Your verification code is: {$otpCode}

This code expires in 10 minutes.

SECURITY NOTICE:
- DO NOT share this code with anyone
- If you didn't request this, ignore this email
- Your password will not be changed unless you complete the reset process

---
{$appName}
Made by Bench Lipang
TEXT;
    }
    
    /**
     * Test email configuration
     */
    public static function testEmailConfig() {
        try {
            $testEmail = self::SMTP_USERNAME;
            $result = self::sendOTPEmail(
                $testEmail,
                'Test User',
                '123456',
                date('Y-m-d H:i:s', strtotime('+10 minutes'))
            );
            
            return $result;
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Test failed: ' . $e->getMessage()
            ];
        }
    }
}