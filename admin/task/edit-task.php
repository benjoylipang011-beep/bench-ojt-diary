<?php
// edit-task.php - Edit Task Form
require_once '../../includes/session.php';
requireAdmin();

$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';

// Database connection
require_once '../../config/database.php';
$conn = getDBConnection();

// Get task ID
$task_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$task = null;
$students = [];

if ($task_id) {
    try {
        // Get task details
        $stmt = $conn->prepare("
            SELECT * FROM tasks WHERE id = ?
        ");
        $stmt->bind_param("i", $task_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $task = $result->fetch_assoc();
        $stmt->close();
        
        if (!$task) {
            header('Location: manage-tasks.php');
            exit;
        }
        
        // Get all students
        $stmt = $conn->prepare("
            SELECT id, name, email FROM users 
            WHERE role = 'student'
            ORDER BY name
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $students = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Error fetching task: " . $e->getMessage());
        header('Location: manage-tasks.php');
        exit;
    }
} else {
    header('Location: manage-tasks.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Task - Bench OJT Journey</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../../assets/css/admin-main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- JavaScript -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        /* Page-specific styles */
        .edit-task-header {
            background: var(--bg-card);
            border-bottom: 1px solid var(--border-light);
            padding: 1.5rem 2rem;
            margin: -2rem -2rem 2rem -2rem;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        }
        
        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .back-button {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: var(--radius-md);
            background: var(--bg-secondary);
            color: var(--text-secondary);
            border: none;
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .back-button:hover {
            background: var(--primary);
            color: white;
            transform: translateX(-3px);
        }
        
        .header-title h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }
        
        .header-title p {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin: 0.25rem 0 0;
        }
        
        .task-id-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--bg-secondary);
            border-radius: var(--radius-full);
            font-size: 0.875rem;
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        .form-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 2rem;
        }
        
        .form-section {
            margin-bottom: 2rem;
        }
        
        .form-section:last-child {
            margin-bottom: 0;
        }
        
        .section-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-light);
        }
        
        .section-header i {
            font-size: 1.25rem;
            color: var(--primary);
        }
        
        .section-header h2 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .form-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .required {
            color: var(--danger);
        }
        
        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 0.875rem;
            font-family: var(--font-sans);
            transition: all var(--transition-fast);
        }
        
        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(144, 144, 165, 0.1);
        }
        
        .form-textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .range-group {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .range-input {
            width: 100%;
            height: 6px;
            border-radius: var(--radius-full);
            background: var(--bg-secondary);
            outline: none;
            -webkit-appearance: none;
        }
        
        .range-input::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary);
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .range-input::-webkit-slider-thumb:hover {
            transform: scale(1.2);
            box-shadow: 0 0 0 8px rgba(144, 144, 165, 0.1);
        }
        
        .range-input::-moz-range-thumb {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary);
            cursor: pointer;
            border: none;
            transition: all var(--transition-fast);
        }
        
        .range-value {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 1rem;
            background: var(--bg-secondary);
            border-radius: var(--radius-md);
        }
        
        .range-value span {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--primary);
        }
        
        .form-help {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }
        
        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-light);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all var(--transition-fast);
            font-family: var(--font-sans);
        }
        
        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
        }
        
        .btn-secondary:hover {
            background: var(--border-medium);
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }
        
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            padding: 1rem 1.5rem;
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            display: flex;
            align-items: center;
            gap: 1rem;
            z-index: 9999;
            animation: slideInRight 0.3s ease;
            max-width: 400px;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .toast.success {
            border-left: 4px solid var(--success);
        }
        
        .toast.error {
            border-left: 4px solid var(--danger);
        }
        
        .toast.info {
            border-left: 4px solid var(--info);
        }
        
        .toast i {
            font-size: 1.25rem;
        }
        
        .toast.success i {
            color: var(--success);
        }
        
        .toast.error i {
            color: var(--danger);
        }
        
        .toast.info i {
            color: var(--info);
        }
        
        .toast span {
            flex: 1;
            color: var(--text-primary);
            font-size: 0.875rem;
        }
        
        .toast button {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .edit-task-header {
                padding: 1rem;
                margin: -1rem -1rem 1.5rem -1rem;
            }
            
            .form-card {
                padding: 1.5rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .toast {
                left: 1rem;
                right: 1rem;
                bottom: 1rem;
            }
        }
    </style>
</head>
<body data-theme="<?php echo $user_theme; ?>">
    <div class="admin-container">
        <?php include '../admin_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content-wrapper" id="mainContent">
            <!-- Content Container -->
            <div class="dashboard-container">
                <!-- Page Header -->
                <div class="edit-task-header">
                    <div class="header-content">
                        <div class="header-left">
                            <button class="back-button" onclick="window.location.href='manage-tasks.php'" title="Back to Tasks">
                                <i data-lucide="arrow-left"></i>
                            </button>
                            <div class="header-title">
                                <h1>Edit Task</h1>
                                <p>Update task details and assignments</p>
                            </div>
                        </div>
                        <div class="task-id-badge">
                            <i data-lucide="hash"></i>
                            <span>Task ID: <?php echo $task_id; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Task Form -->
                <div class="form-card">
                    <form id="editTaskForm" method="POST">
                        <!-- Basic Information -->
                        <div class="form-section">
                            <div class="section-header">
                                <i data-lucide="info"></i>
                                <h2>Task Information</h2>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">
                                        Task Title <span class="required">*</span>
                                    </label>
                                    <input type="text" class="form-input" name="title" value="<?php echo htmlspecialchars($task['title']); ?>" required placeholder="Enter task title">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Priority <span class="required">*</span>
                                    </label>
                                    <select class="form-select" name="priority" required>
                                        <option value="low" <?php echo $task['priority'] == 'low' ? 'selected' : ''; ?>>Low Priority</option>
                                        <option value="medium" <?php echo $task['priority'] == 'medium' ? 'selected' : ''; ?>>Medium Priority</option>
                                        <option value="high" <?php echo $task['priority'] == 'high' ? 'selected' : ''; ?>>High Priority</option>
                                        <option value="urgent" <?php echo $task['priority'] == 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group" style="margin-top: 1.5rem;">
                                <label class="form-label">
                                    Description <span class="required">*</span>
                                </label>
                                <textarea class="form-textarea" name="description" required placeholder="Enter task description"><?php echo htmlspecialchars($task['description']); ?></textarea>
                                <small class="form-help">Provide detailed information about the task</small>
                            </div>
                        </div>
                        
                        <!-- Assignment Details -->
                        <div class="form-section">
                            <div class="section-header">
                                <i data-lucide="user-check"></i>
                                <h2>Assignment Details</h2>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">
                                        Assigned To <span class="required">*</span>
                                    </label>
                                    <select class="form-select" name="assignee_id" required>
                                        <option value="">Select Student</option>
                                        <?php foreach ($students as $student): ?>
                                            <option value="<?php echo $student['id']; ?>" <?php echo $task['assignee_id'] == $student['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['email']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Status <span class="required">*</span>
                                    </label>
                                    <select class="form-select" name="status" required>
                                        <option value="pending" <?php echo $task['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="in_progress" <?php echo $task['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="completed" <?php echo $task['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo $task['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-grid" style="margin-top: 1.5rem;">
                                <div class="form-group">
                                    <label class="form-label">
                                        Due Date <span class="required">*</span>
                                    </label>
                                    <input type="date" class="form-input" name="due_date" value="<?php echo $task['due_date']; ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Progress (%)</label>
                                    <div class="range-group">
                                        <input type="range" class="range-input" name="progress" min="0" max="100" value="<?php echo $task['progress']; ?>" id="progressRange">
                                        <div class="range-value">
                                            <span>Current Progress</span>
                                            <span id="progressValue"><?php echo $task['progress']; ?>%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Additional Information -->
                        <div class="form-section">
                            <div class="section-header">
                                <i data-lucide="tag"></i>
                                <h2>Additional Information</h2>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Tags</label>
                                    <input type="text" class="form-input" name="tags" value="<?php echo htmlspecialchars($task['tags'] ?? ''); ?>" placeholder="design, development, testing">
                                    <small class="form-help">Separate tags with commas</small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Estimated Hours</label>
                                    <input type="number" class="form-input" name="estimated_hours" step="0.5" value="<?php echo $task['estimated_hours']; ?>" placeholder="0.0">
                                    <small class="form-help">Estimated time to complete the task</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="window.location.href='manage-tasks.php'">
                                <i data-lucide="x"></i>
                                Cancel
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i data-lucide="save"></i>
                                Update Task
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- JavaScript -->
    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        // Update progress value display
        const progressInput = document.getElementById('progressRange');
        const progressValue = document.getElementById('progressValue');
        
        if (progressInput) {
            progressInput.addEventListener('input', function() {
                progressValue.textContent = this.value + '%';
            });
        }
        
        // Handle form submission
        document.getElementById('editTaskForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Debug: Log form data
            console.log('Updating task with data:');
            for (let [key, value] of formData.entries()) {
                console.log(`${key}:`, value);
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i data-lucide="loader-2" class="spinning"></i> Updating...';
            submitBtn.disabled = true;
            
            // Reinitialize icons for the spinner
            lucide.createIcons();
            
            // Submit form via AJAX
            fetch('../api/update-task.php?id=<?php echo $task_id; ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.text();
            })
            .then(text => {
                console.log('Response text:', text);
                try {
                    const data = JSON.parse(text);
                    console.log('Parsed response:', data);
                    if (data.success) {
                        showToast('Task updated successfully!', 'success');
                        setTimeout(() => {
                            window.location.href = 'manage-tasks.php';
                        }, 1500);
                    } else {
                        showToast(data.message || 'Error updating task', 'error');
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                        lucide.createIcons();
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.log('Raw response was:', text);
                    showToast('Invalid response from server', 'error');
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                    lucide.createIcons();
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                showToast('Error updating task: ' + error.message, 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                lucide.createIcons();
            });
        });
        
        // Toast notification
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            let icon = 'info';
            if (type === 'success') icon = 'check-circle';
            else if (type === 'error') icon = 'alert-circle';
            
            toast.innerHTML = `
                <i data-lucide="${icon}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()">×</button>
            `;
            
            document.body.appendChild(toast);
            lucide.createIcons();
            
            setTimeout(() => toast.remove(), 5000);
        }
        
        // Add spinning animation for loader
        const style = document.createElement('style');
        style.textContent = `
            @keyframes spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
            .spinning {
                animation: spin 1s linear infinite;
                display: inline-block;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>