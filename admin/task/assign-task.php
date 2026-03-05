<?php
// assign-task.php - Task Assignment Form (Integrated with admin_sidebar.php)
require_once '../../includes/session.php';
requireAdmin();

$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';

// Database connection
require_once '../../config/database.php';
$conn = getDBConnection();

// Get users for assignment
$users = [];
try {
    // Get all active students
    $stmt = $conn->prepare("
        SELECT id, name, email, role FROM users 
        WHERE role = 'student'
        ORDER BY name
    ");
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $users = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        error_log("Students found: " . count($users));
    } else {
        error_log("Prepare statement failed: " . $conn->error);
    }
} catch (Exception $e) {
    error_log("Error fetching students: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Task - Bench OJT Journey</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/admin-main.css">
    <link rel="stylesheet" href="../assets/css/assign-task.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- JavaScript -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    
    <style>
        /* Group Creation Section Styles */
        .group-creation-section {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.05) 0%, rgba(168, 85, 247, 0.05) 100%);
            border: 2px dashed var(--primary);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            margin-top: 1rem;
            display: none;
            animation: slideDown 0.3s ease;
        }
        
        .group-creation-section.active {
            display: block;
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
        
        .group-info-banner {
            background: rgba(99, 102, 241, 0.1);
            border-left: 4px solid var(--primary);
            padding: 1rem;
            border-radius: var(--radius-md);
            margin-bottom: 1rem;
            display: flex;
            align-items: start;
            gap: 0.75rem;
        }
        
        .group-info-banner i {
            color: var(--primary);
            font-size: 1.2rem;
            margin-top: 0.15rem;
        }
        
        .group-info-content h4 {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.35rem;
        }
        
        .group-info-content p {
            font-size: 0.85rem;
            color: var(--text-secondary);
            line-height: 1.5;
        }
        
        .color-picker-wrapper {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .color-preview {
            width: 50px;
            height: 50px;
            border-radius: var(--radius-md);
            border: 2px solid var(--border-light);
            cursor: pointer;
            transition: transform var(--transition-fast);
        }
        
        .color-preview:hover {
            transform: scale(1.05);
        }
        
        .color-input {
            flex: 1;
        }
        
        .icon-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(50px, 1fr));
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .icon-option {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem;
            border: 2px solid var(--border-light);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all var(--transition-fast);
            background: var(--bg-primary);
        }
        
        .icon-option:hover {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.05);
        }
        
        .icon-option.selected {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }
        
        .icon-option i {
            font-size: 1.25rem;
        }
        
        #selectedCount {
            font-weight: 600;
            color: var(--primary);
        }
        
        .checkbox-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem;
            background: var(--bg-secondary);
            border-radius: var(--radius-md);
            margin-top: 0.5rem;
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .checkbox-option:hover {
            background: var(--bg-tertiary);
        }
        
        .checkbox-option input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .checkbox-option label {
            cursor: pointer;
            flex: 1;
            margin: 0;
        }
    </style>
</head>
<body data-theme="<?php echo $user_theme; ?>">
    <div class="admin-container">
        <?php include '../admin_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content-wrapper" id="mainContent">
            <!-- Mobile Header -->
            <div class="mobile-header">
                <div class="mobile-header-title">
                    <h1>Assign Task</h1>
                </div>
            </div>
            
            <!-- Content Area -->
            <div class="dashboard-container">
                <!-- Page Header -->
                <div class="page-header-section">
                    <div class="page-header-content">
                        <div class="page-title-wrapper">
                            <i class="fas fa-tasks page-icon"></i>
                            <div>
                                <h1 class="page-title">Assign New Task</h1>
                                <p class="page-subtitle">Create and assign tasks to OJT students with automatic group creation</p>
                            </div>
                        </div>
                        <div class="page-actions">
                            <button class="btn-secondary" onclick="window.location.href='manage-tasks.php'">
                                <i class="fas fa-arrow-left"></i>
                                Back to Tasks
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Task Assignment Form -->
                <div class="content-section">
                    <div class="form-card">
                        <form id="assignTaskForm" action="../api/create-task.php" method="POST">
                            <!-- Basic Information -->
                            <div class="form-section-container">
                                <div class="form-section-header">
                                    <i class="fas fa-info-circle"></i>
                                    <h3>Task Information</h3>
                                </div>
                                
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label required">Task Title / Project Name</label>
                                        <input type="text" 
                                               class="form-input" 
                                               name="title" 
                                               id="taskTitle"
                                               placeholder="Enter task/project title" 
                                               required>
                                        <small class="form-hint">This will be used as the group name if multiple students are selected</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label required">Priority</label>
                                        <select class="form-select" name="priority" required>
                                            <option value="low">Low Priority</option>
                                            <option value="medium" selected>Medium Priority</option>
                                            <option value="high">High Priority</option>
                                            <option value="urgent">Urgent</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label required">Description</label>
                                    <textarea class="form-textarea" 
                                              name="description" 
                                              id="taskDescription"
                                              placeholder="Enter detailed task description..." 
                                              rows="4" 
                                              required></textarea>
                                </div>
                            </div>
                            
                            <!-- Assignment Details -->
                            <div class="form-section-container">
                                <div class="form-section-header">
                                    <i class="fas fa-user-check"></i>
                                    <h3>Assignment Details</h3>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label required">Assign To Students</label>
                                    <div class="student-selection-container">
                                        <div class="search-box">
                                            <i class="fas fa-search"></i>
                                            <input type="text" 
                                                   id="studentSearch" 
                                                   class="search-input" 
                                                   placeholder="Search students...">
                                        </div>
                                        
                                        <div class="student-checklist" id="studentChecklist">
                                            <?php if (!empty($users)): ?>
                                                <?php foreach ($users as $user): ?>
                                                    <label class="student-checkbox-item" data-name="<?php echo strtolower($user['name']); ?>" data-email="<?php echo strtolower($user['email']); ?>">
                                                        <input type="checkbox" 
                                                               class="student-checkbox" 
                                                               name="assignee_ids[]" 
                                                               value="<?php echo $user['id']; ?>">
                                                        <div class="checkbox-custom"></div>
                                                        <div class="student-details">
                                                            <div class="student-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                                            <div class="student-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                                        </div>
                                                    </label>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <div class="empty-state-small">
                                                    <i class="fas fa-users"></i>
                                                    <p>No students available</p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="selected-students-summary" id="selectedStudentsSummary">
                                            <i class="fas fa-info-circle"></i>
                                            <span>No students selected</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Auto Group Creation Section -->
                                <div class="group-creation-section" id="groupCreationSection">
                                    <div class="group-info-banner">
                                        <i class="fas fa-users-cog"></i>
                                        <div class="group-info-content">
                                            <h4>🎉 Automatic Group Creation</h4>
                                            <p>Since you've selected <span id="selectedCount">0</span> students, a group will be automatically created for this project. Customize the group settings below:</p>
                                        </div>
                                    </div>
                                    
                                    <div class="checkbox-option">
                                        <input type="checkbox" id="createGroupCheckbox" name="create_group" value="1" checked>
                                        <label for="createGroupCheckbox">
                                            <strong>Create a group for these students</strong>
                                            <small style="display: block; color: var(--text-muted);">Students will be automatically added to this project group</small>
                                        </label>
                                    </div>
                                    
                                    <div id="groupSettings" style="margin-top: 1rem;">
                                        <div class="form-group">
                                            <label class="form-label">Group Description (Optional)</label>
                                            <textarea class="form-textarea" 
                                                      name="group_description" 
                                                      id="groupDescription"
                                                      placeholder="Enter group description (defaults to task description if left empty)" 
                                                      rows="2"></textarea>
                                        </div>
                                        
                                        <div class="form-grid">
                                            <div class="form-group">
                                                <label class="form-label">Group Color</label>
                                                <div class="color-picker-wrapper">
                                                    <input type="color" 
                                                           class="color-preview" 
                                                           name="group_color" 
                                                           id="groupColor"
                                                           value="#6366f1">
                                                    <input type="text" 
                                                           class="form-input color-input" 
                                                           id="groupColorHex"
                                                           value="#6366f1" 
                                                           readonly>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label class="form-label">Group Icon</label>
                                                <input type="hidden" name="group_icon" id="groupIconValue" value="users">
                                                <div class="icon-selector">
                                                    <div class="icon-option selected" data-icon="users" title="Team">
                                                        <i class="fas fa-users"></i>
                                                    </div>
                                                    <div class="icon-option" data-icon="project-diagram" title="Project">
                                                        <i class="fas fa-project-diagram"></i>
                                                    </div>
                                                    <div class="icon-option" data-icon="code" title="Code">
                                                        <i class="fas fa-code"></i>
                                                    </div>
                                                    <div class="icon-option" data-icon="laptop-code" title="Development">
                                                        <i class="fas fa-laptop-code"></i>
                                                    </div>
                                                    <div class="icon-option" data-icon="rocket" title="Launch">
                                                        <i class="fas fa-rocket"></i>
                                                    </div>
                                                    <div class="icon-option" data-icon="lightbulb" title="Idea">
                                                        <i class="fas fa-lightbulb"></i>
                                                    </div>
                                                    <div class="icon-option" data-icon="shield" title="Security">
                                                        <i class="fas fa-shield-alt"></i>
                                                    </div>
                                                    <div class="icon-option" data-icon="chart-line" title="Analytics">
                                                        <i class="fas fa-chart-line"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label required">Due Date</label>
                                        <input type="date" 
                                               class="form-input" 
                                               name="due_date" 
                                               required 
                                               min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Initial Progress (%)</label>
                                        <div class="progress-input-wrapper">
                                            <input type="range" 
                                                   class="progress-slider" 
                                                   name="progress" 
                                                   id="progressSlider"
                                                   min="0" 
                                                   max="100" 
                                                   value="0">
                                            <div class="progress-value" id="progressValue">0%</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Additional Information -->
                            <div class="form-section-container">
                                <div class="form-section-header">
                                    <i class="fas fa-tags"></i>
                                    <h3>Additional Information</h3>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Tags</label>
                                    <input type="text" 
                                           class="form-input" 
                                           name="tags" 
                                           placeholder="e.g., design, development, testing">
                                    <small class="form-hint">Separate tags with commas</small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Additional Notes</label>
                                    <textarea class="form-textarea" 
                                              name="notes" 
                                              placeholder="Any additional instructions or notes..." 
                                              rows="3"></textarea>
                                </div>
                            </div>
                            
                            <!-- Form Actions -->
                            <div class="form-actions">
                                <button type="button" 
                                        class="btn-secondary" 
                                        onclick="window.location.href='manage-tasks.php'">
                                    <i class="fas fa-times"></i>
                                    Cancel
                                </button>
                                <button type="submit" 
                                        class="btn-primary" 
                                        id="submitBtn">
                                    <i class="fas fa-check"></i>
                                    Assign Task & Create Group
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>
    
    <script>
        // Progress slider update
        const progressSlider = document.getElementById('progressSlider');
        const progressValue = document.getElementById('progressValue');
        
        if (progressSlider) {
            progressSlider.addEventListener('input', function() {
                progressValue.textContent = this.value + '%';
            });
        }
        
        // Color picker sync
        const colorPicker = document.getElementById('groupColor');
        const colorHex = document.getElementById('groupColorHex');
        
        if (colorPicker && colorHex) {
            colorPicker.addEventListener('input', function() {
                colorHex.value = this.value;
            });
        }
        
        // Icon selector
        document.querySelectorAll('.icon-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.icon-option').forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
                document.getElementById('groupIconValue').value = this.dataset.icon;
            });
        });
        
        // Student search functionality
        const studentSearch = document.getElementById('studentSearch');
        const studentChecklist = document.getElementById('studentChecklist');
        
        if (studentSearch && studentChecklist) {
            studentSearch.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const students = studentChecklist.querySelectorAll('.student-checkbox-item');
                
                students.forEach(student => {
                    const name = student.dataset.name || '';
                    const email = student.dataset.email || '';
                    
                    if (name.includes(searchTerm) || email.includes(searchTerm)) {
                        student.style.display = '';
                    } else {
                        student.style.display = 'none';
                    }
                });
            });
        }
        
        // Update selected students summary and show/hide group creation
        function updateSelectedStudents() {
            const checkboxes = document.querySelectorAll('.student-checkbox:checked');
            const summary = document.getElementById('selectedStudentsSummary');
            const groupSection = document.getElementById('groupCreationSection');
            const selectedCount = document.getElementById('selectedCount');
            const submitBtn = document.getElementById('submitBtn');
            
            if (checkboxes.length === 0) {
                summary.innerHTML = '<i class="fas fa-info-circle"></i><span>No students selected</span>';
                groupSection.classList.remove('active');
                submitBtn.innerHTML = '<i class="fas fa-check"></i> Assign Task';
            } else if (checkboxes.length === 1) {
                summary.innerHTML = `<i class="fas fa-check-circle"></i><span>${checkboxes.length} student selected</span>`;
                groupSection.classList.remove('active');
                submitBtn.innerHTML = '<i class="fas fa-check"></i> Assign Task';
            } else {
                summary.innerHTML = `<i class="fas fa-check-circle"></i><span>${checkboxes.length} students selected</span>`;
                groupSection.classList.add('active');
                selectedCount.textContent = checkboxes.length;
                submitBtn.innerHTML = '<i class="fas fa-check"></i> Assign Task & Create Group';
            }
        }
        
        // Toggle group settings based on checkbox
        document.getElementById('createGroupCheckbox').addEventListener('change', function() {
            const groupSettings = document.getElementById('groupSettings');
            const submitBtn = document.getElementById('submitBtn');
            const checkboxes = document.querySelectorAll('.student-checkbox:checked');
            
            if (this.checked) {
                groupSettings.style.display = 'block';
                if (checkboxes.length > 1) {
                    submitBtn.innerHTML = '<i class="fas fa-check"></i> Assign Task & Create Group';
                }
            } else {
                groupSettings.style.display = 'none';
                submitBtn.innerHTML = '<i class="fas fa-check"></i> Assign Task';
            }
        });
        
        // Add event listeners to checkboxes
        document.querySelectorAll('.student-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', updateSelectedStudents);
        });
        
        // Form submission
        document.getElementById('assignTaskForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
            
            // Validate at least one student is selected
            const selectedStudents = document.querySelectorAll('.student-checkbox:checked');
            if (selectedStudents.length === 0) {
                showToast('Please select at least one student', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                return;
            }
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('../api/create-task.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    let message = data.message || 'Task assigned successfully!';
                    if (data.group_created) {
                        message += ` Group "${data.group_name}" created with ${selectedStudents.length} members.`;
                    }
                    showToast(message, 'success');
                    setTimeout(() => {
                        window.location.href = 'manage-tasks.php';
                    }, 2000);
                } else {
                    showToast(data.message || 'Failed to assign task', 'error');
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('Error assigning task: ' + error.message, 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
        
        // Toast notification function
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            
            const icon = type === 'success' ? 'fa-check-circle' : 
                        type === 'error' ? 'fa-exclamation-circle' : 
                        'fa-info-circle';
            
            toast.innerHTML = `
                <i class="fas ${icon}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()" class="toast-close">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            const container = document.getElementById('toastContainer');
            container.appendChild(toast);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                toast.classList.add('toast-exit');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            // Set default due date to tomorrow
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const dueDateInput = document.querySelector('input[name="due_date"]');
            if (dueDateInput) {
                dueDateInput.valueAsDate = tomorrow;
            }
            
            // Initialize selected students display
            updateSelectedStudents();
            
            console.log('✅ Task Assignment Form with Auto-Group Creation initialized');
        });
    </script>
</body>
</html>