<?php
// admin/users/add.php - Add New Admin
require_once '../../includes/session.php';
requireAdmin();

$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';

// Database connection
require_once '../../config/database.php';
$conn = getDBConnection();

$message = '';
$error = '';
$success = false;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $bio = isset($_POST['bio']) ? trim($_POST['bio']) : '';
    $timezone = isset($_POST['timezone']) ? trim($_POST['timezone']) : 'Asia/Manila';
    $is_super_admin = 0;  // Default: not a super admin
    $is_active = 1;  // Default: account is active
    
    // Validation
    if (empty($name)) {
        $error = 'Name is required.';
    } elseif (empty($email)) {
        $error = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (empty($password)) {
        $error = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Email already exists in the system.';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            // Insert new admin
            $insert_stmt = $conn->prepare("
                INSERT INTO admins (name, email, password, phone, bio, timezone, is_super_admin, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $insert_stmt->bind_param("ssssssii", $name, $email, $hashed_password, $phone, $bio, $timezone, $is_super_admin, $is_active);
            
            if ($insert_stmt->execute()) {
                $success = true;
                $message = 'Admin account created successfully!';
                
                // Log the activity - Get current admin ID from session or email
                $current_admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : (isset($_SESSION['id']) ? $_SESSION['id'] : null);
                
                // If admin_id is not in session, try to fetch it from admins table using email
                if ($current_admin_id === null && isset($_SESSION['email'])) {
                    $id_stmt = $conn->prepare("SELECT id FROM admins WHERE email = ? LIMIT 1");
                    $id_stmt->bind_param("s", $_SESSION['email']);
                    $id_stmt->execute();
                    $id_result = $id_stmt->get_result();
                    if ($id_result->num_rows > 0) {
                        $id_row = $id_result->fetch_assoc();
                        $current_admin_id = $id_row['id'];
                    }
                }
                
                // Only log if we have an admin ID
                if ($current_admin_id !== null) {
                    $activity_stmt = $conn->prepare("
                        INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent)
                        VALUES (?, 'create_admin', ?, ?, ?)
                    ");
                    $ip_address = $_SERVER['REMOTE_ADDR'];
                    $user_agent = $_SERVER['HTTP_USER_AGENT'];
                    $description = "Created new admin account: $name ($email)";
                    $activity_stmt->bind_param("isss", $current_admin_id, $description, $ip_address, $user_agent);
                    $activity_stmt->execute();
                }
                
                // Clear form
                $name = '';
                $email = '';
                $password = '';
                $confirm_password = '';
                $phone = '';
                $bio = '';
                $timezone = 'Asia/Manila';
                $is_super_admin = 0;
                $is_active = 1;
            } else {
                $error = 'Failed to create admin account: ' . $conn->error;
            }
        }
    }
    
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Admin - Bench OJT Journey</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/admin-main.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    
    <style>
        /* Page-specific styles */
        .page-header {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
        }
        
        .page-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .page-header p {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }
        
        .form-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
        }
        
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.95rem;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
            font-size: 0.95rem;
        }
        
        .form-label .required {
            color: var(--danger);
            margin-left: 0.25rem;
        }
        
        .form-input,
        .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 0.95rem;
            transition: all var(--transition-fast);
            font-family: var(--font-sans);
        }
        
        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .password-field-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .password-field-wrapper .form-input {
            flex: 1;
            padding-right: 2.75rem;
        }
        
        .password-toggle-btn {
            position: absolute;
            right: 0.75rem;
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            transition: color var(--transition-fast);
            z-index: 2;
        }
        
        .password-toggle-btn:hover {
            color: var(--primary);
        }
        
        .password-strength {
            margin-top: 0.5rem;
            padding: 0.5rem 0.75rem;
            border-radius: var(--radius-sm);
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .password-strength.weak {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        .password-strength.medium {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }
        
        .password-strength.strong {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-light);
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius-md);
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all var(--transition-fast);
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .btn-secondary {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: 1px solid var(--border-light);
        }
        
        .btn-secondary:hover {
            background: var(--bg-secondary);
        }
        
        .form-help-text {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 0.35rem;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .form-card {
                padding: 1.5rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Include Admin Sidebar -->
        <?php include '../admin_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <h1>
                    <i data-lucide="user-plus"></i>
                    Add New Admin
                </h1>
                <p>Create a new administrator account with access to the system</p>
            </div>
            
            <!-- Form Card -->
            <div class="form-card">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="adminForm">
                    <div class="form-group">
                        <label class="form-label">
                            Full Name <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="name" 
                            class="form-input" 
                            value="<?php echo htmlspecialchars($name ?? ''); ?>" 
                            required 
                            placeholder="Enter full name"
                            autocomplete="name"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            Email Address <span class="required">*</span>
                        </label>
                        <input 
                            type="email" 
                            name="email" 
                            class="form-input" 
                            value="<?php echo htmlspecialchars($email ?? ''); ?>" 
                            required 
                            placeholder="admin@example.com"
                            autocomplete="email"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            Password <span class="required">*</span>
                        </label>
                        <div class="password-field-wrapper">
                            <input 
                                type="password" 
                                name="password" 
                                id="password" 
                                class="form-input" 
                                required 
                                placeholder="Minimum 8 characters"
                                autocomplete="new-password"
                            >
                            <button 
                                type="button" 
                                class="password-toggle-btn" 
                                id="togglePassword1" 
                                title="Show/Hide password"
                                aria-label="Toggle password visibility"
                            >
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="passwordStrength" class="password-strength" style="display: none;"></div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            Confirm Password <span class="required">*</span>
                        </label>
                        <div class="password-field-wrapper">
                            <input 
                                type="password" 
                                name="confirm_password" 
                                id="confirm_password" 
                                class="form-input" 
                                required 
                                placeholder="Confirm password"
                                autocomplete="new-password"
                            >
                            <button 
                                type="button" 
                                class="password-toggle-btn" 
                                id="togglePassword2" 
                                title="Show/Hide password"
                                aria-label="Toggle confirm password visibility"
                            >
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input 
                            type="tel" 
                            name="phone" 
                            class="form-input" 
                            value="<?php echo htmlspecialchars($phone ?? ''); ?>" 
                            placeholder="+63 912 345 6789"
                            autocomplete="tel"
                        >
                        <p class="form-help-text">Optional: Enter contact phone number</p>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Bio</label>
                        <textarea 
                            name="bio" 
                            class="form-textarea" 
                            placeholder="Brief bio or description"
                        ><?php echo htmlspecialchars($bio ?? ''); ?></textarea>
                        <p class="form-help-text">Optional: Add a brief description about the admin</p>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Timezone</label>
                        <select name="timezone" class="form-input">
                            <option value="Asia/Manila" <?php echo isset($timezone) && $timezone === 'Asia/Manila' ? 'selected' : ''; ?>>Asia/Manila (UTC+8)</option>
                            <option value="Asia/Bangkok" <?php echo isset($timezone) && $timezone === 'Asia/Bangkok' ? 'selected' : ''; ?>>Asia/Bangkok (UTC+7)</option>
                            <option value="Asia/Singapore" <?php echo isset($timezone) && $timezone === 'Asia/Singapore' ? 'selected' : ''; ?>>Asia/Singapore (UTC+8)</option>
                            <option value="Asia/Tokyo" <?php echo isset($timezone) && $timezone === 'Asia/Tokyo' ? 'selected' : ''; ?>>Asia/Tokyo (UTC+9)</option>
                            <option value="UTC" <?php echo isset($timezone) && $timezone === 'UTC' ? 'selected' : ''; ?>>UTC (UTC+0)</option>
                            <option value="America/New_York" <?php echo isset($timezone) && $timezone === 'America/New_York' ? 'selected' : ''; ?>>America/New York (UTC-5)</option>
                            <option value="Europe/London" <?php echo isset($timezone) && $timezone === 'Europe/London' ? 'selected' : ''; ?>>Europe/London (UTC+0)</option>
                        </select>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> 
                            Create Admin Account
                        </button>
                        <a href="../all_users.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> 
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        // Password visibility toggle
        function setupPasswordToggle(toggleId, inputId) {
            const toggleBtn = document.getElementById(toggleId);
            const input = document.getElementById(inputId);
            
            if (toggleBtn && input) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const icon = this.querySelector('i');
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            }
        }
        
        setupPasswordToggle('togglePassword1', 'password');
        setupPasswordToggle('togglePassword2', 'confirm_password');
        
        // Password strength indicator
        const passwordInput = document.getElementById('password');
        const strengthDiv = document.getElementById('passwordStrength');
        
        if (passwordInput && strengthDiv) {
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                if (password.length === 0) {
                    strengthDiv.style.display = 'none';
                    return;
                }
                
                strengthDiv.style.display = 'flex';
                
                let strength = 0;
                if (password.length >= 8) strength++;
                if (password.length >= 12) strength++;
                if (/[a-z]/.test(password)) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^a-zA-Z0-9]/.test(password)) strength++;
                
                if (strength < 3) {
                    strengthDiv.className = 'password-strength weak';
                    strengthDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Weak password - Add more characters and variety';
                } else if (strength < 5) {
                    strengthDiv.className = 'password-strength medium';
                    strengthDiv.innerHTML = '<i class="fas fa-info-circle"></i> Medium strength - Consider adding numbers or symbols';
                } else {
                    strengthDiv.className = 'password-strength strong';
                    strengthDiv.innerHTML = '<i class="fas fa-check-circle"></i> Strong password';
                }
            });
        }
        
        // Form validation
        document.getElementById('adminForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('⚠️ Passwords do not match! Please check and try again.');
                return false;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('⚠️ Password must be at least 8 characters long!');
                return false;
            }
        });
        
        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
        
        // Auto-hide success message after 5 seconds
        const successAlert = document.querySelector('.alert-success');
        if (successAlert) {
            setTimeout(function() {
                successAlert.style.transition = 'opacity 0.3s ease';
                successAlert.style.opacity = '0';
                setTimeout(function() {
                    successAlert.remove();
                }, 300);
            }, 5000);
        }
    </script>
</body>
</html>