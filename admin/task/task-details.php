<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/database.php';
requireAdmin();


// Get database connection
$conn = getDBConnection();
$task_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get task details
$task = null;
$query = "
    SELECT t.*, 
           u.name as assignee_name,
           u.email as assignee_email,
           u.profile_picture as assignee_photo,
           a.name as assigned_by_name,
           a.email as assigned_by_email,
           tc.name as category_name,
           tc.color as category_color,
           tc.icon as category_icon
    FROM tasks t
    LEFT JOIN users u ON t.assignee_id = u.id
    LEFT JOIN admins a ON t.assigned_by = a.id
    LEFT JOIN task_categories tc ON t.category_id = tc.id
    WHERE t.id = ?
";

if ($stmt = $conn->prepare($query)) {
    $stmt->bind_param('i', $task_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $task = $result->fetch_assoc();
    $stmt->close();
}

if (!$task) {
    die('Task not found');
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Details - #<?php echo str_pad($task_id, 5, '0', STR_PAD_LEFT); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lucide/0.263.0/lucide.min.css">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 2rem;
            background: #f5f5f5;
            color: #1f2937;
        }
        
        .task-details {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .task-header {
            background: linear-gradient(135deg, #3b82f6, #0ea5e9);
            color: white;
            padding: 2rem;
        }
        
        .task-title {
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0 0 0.5rem 0;
        }
        
        .task-meta {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }
        
        .task-body {
            padding: 2rem;
        }
        
        .section {
            margin-bottom: 2rem;
        }
        
        .section-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #374151;
            margin: 0 0 1rem 0;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .info-label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .info-value {
            font-size: 1rem;
            color: #1f2937;
            font-weight: 500;
        }
        
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge.priority-low { background: #dcfce7; color: #166534; }
        .badge.priority-medium { background: #fef3c7; color: #92400e; }
        .badge.priority-high { background: #fee2e2; color: #991b1b; }
        .badge.priority-urgent { background: #fce7f3; color: #9d174d; }
        
        .badge.status-pending { background: #fef3c7; color: #92400e; }
        .badge.status-in_progress { background: #dbeafe; color: #1e40af; }
        .badge.status-completed { background: #dcfce7; color: #166534; }
        .badge.status-cancelled { background: #f3f4f6; color: #4b5563; }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
            margin: 0.5rem 0;
        }
        
        .progress-fill {
            height: 100%;
            background: #3b82f6;
            border-radius: 4px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #6b7280;
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: #1f2937;
        }
        
        .user-email {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .task-footer {
            padding: 1.5rem 2rem;
            background: #f9fafb;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-print {
            background: #3b82f6;
            color: white;
        }
        
        .btn-print:hover {
            background: #2563eb;
        }
        
        .btn-close {
            background: #6b7280;
            color: white;
        }
        
        .btn-close:hover {
            background: #4b5563;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .task-footer {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            
            .task-header,
            .task-body,
            .task-footer {
                padding: 1.5rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="task-details">
        <div class="task-header">
            <h1 class="task-title"><?php echo htmlspecialchars($task['title']); ?></h1>
            <div class="task-meta">
                <div class="meta-item">
                    <i data-lucide="hash"></i>
                    <span>#<?php echo str_pad($task_id, 5, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div class="meta-item">
                    <i data-lucide="calendar"></i>
                    <span>Created: <?php echo date('M d, Y', strtotime($task['created_at'])); ?></span>
                </div>
                <div class="meta-item">
                    <i data-lucide="clock"></i>
                    <span>Last Updated: <?php echo date('M d, Y H:i', strtotime($task['updated_at'])); ?></span>
                </div>
            </div>
        </div>
        
        <div class="task-body">
            <!-- Description Section -->
            <div class="section">
                <h3 class="section-title"><i data-lucide="file-text"></i> Description</h3>
                <p><?php echo nl2br(htmlspecialchars($task['description'] ?: 'No description provided.')); ?></p>
            </div>
            
            <!-- Task Information -->
            <div class="section">
                <h3 class="section-title"><i data-lucide="info"></i> Task Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Status</span>
                        <span class="badge status-<?php echo $task['status']; ?>">
                            <?php echo str_replace('_', ' ', ucfirst($task['status'])); ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Priority</span>
                        <span class="badge priority-<?php echo $task['priority']; ?>">
                            <?php echo ucfirst($task['priority']); ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Category</span>
                        <span class="info-value">
                            <?php if ($task['category_name']): ?>
                                <span style="color: <?php echo $task['category_color']; ?>;">
                                    <i data-lucide="<?php echo $task['category_icon'] ?? 'tag'; ?>"></i>
                                    <?php echo htmlspecialchars($task['category_name']); ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #6b7280; font-style: italic;">None</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Due Date</span>
                        <span class="info-value">
                            <?php if ($task['due_date']): ?>
                                <?php echo date('F d, Y', strtotime($task['due_date'])); ?>
                                <?php 
                                $is_overdue = $task['due_date'] && $task['status'] !== 'completed' && 
                                             strtotime($task['due_date']) < strtotime(date('Y-m-d'));
                                if ($is_overdue): ?>
                                    <span style="color: #ef4444; font-weight: 600;"> (Overdue)</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color: #6b7280; font-style: italic;">No due date</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Progress</span>
                        <div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $task['progress']; ?>%;"></div>
                            </div>
                            <span class="info-value"><?php echo $task['progress']; ?>%</span>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Estimated Hours</span>
                        <span class="info-value"><?php echo $task['estimated_hours'] ?: 'Not estimated'; ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Actual Hours</span>
                        <span class="info-value"><?php echo $task['actual_hours'] ?: 'Not tracked'; ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Tags</span>
                        <span class="info-value"><?php echo $task['tags'] ?: 'No tags'; ?></span>
                    </div>
                </div>
            </div>
            
            <!-- People Involved -->
            <div class="section">
                <h3 class="section-title"><i data-lucide="users"></i> People Involved</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Assigned To</span>
                        <?php if ($task['assignee_name']): ?>
                            <div class="user-info">
                                <div class="user-avatar">
                                    <?php if ($task['assignee_photo']): ?>
                                        <img src="<?php echo htmlspecialchars($task['assignee_photo']); ?>" alt="<?php echo htmlspecialchars($task['assignee_name']); ?>">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($task['assignee_name'], 0, 2)); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="user-details">
                                    <span class="user-name"><?php echo htmlspecialchars($task['assignee_name']); ?></span>
                                    <span class="user-email"><?php echo htmlspecialchars($task['assignee_email']); ?></span>
                                </div>
                            </div>
                        <?php else: ?>
                            <span style="color: #6b7280; font-style: italic;">Unassigned</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Assigned By</span>
                        <?php if ($task['assigned_by_name']): ?>
                            <div class="user-info">
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($task['assigned_by_name'], 0, 2)); ?>
                                </div>
                                <div class="user-details">
                                    <span class="user-name"><?php echo htmlspecialchars($task['assigned_by_name']); ?></span>
                                    <span class="user-email"><?php echo htmlspecialchars($task['assigned_by_email']); ?></span>
                                </div>
                            </div>
                        <?php else: ?>
                            <span style="color: #6b7280; font-style: italic;">Not recorded</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Timeline -->
            <div class="section">
                <h3 class="section-title"><i data-lucide="history"></i> Timeline</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Created At</span>
                        <span class="info-value"><?php echo date('M d, Y H:i', strtotime($task['created_at'])); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Updated At</span>
                        <span class="info-value"><?php echo date('M d, Y H:i', strtotime($task['updated_at'])); ?></span>
                    </div>
                    
                    <?php if ($task['completed_at']): ?>
                        <div class="info-item">
                            <span class="info-label">Completed At</span>
                            <span class="info-value"><?php echo date('M d, Y H:i', strtotime($task['completed_at'])); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($task['accepted_at']): ?>
                        <div class="info-item">
                            <span class="info-label">Accepted At</span>
                            <span class="info-value"><?php echo date('M d, Y H:i', strtotime($task['accepted_at'])); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="task-footer">
            <button class="btn btn-print" onclick="window.print()">
                <i data-lucide="printer"></i>
                Print
            </button>
            <button class="btn btn-close" onclick="window.close()">
                <i data-lucide="x"></i>
                Close
            </button>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lucide/0.263.0/lucide.min.js"></script>
    <script>
        lucide.createIcons();
        
        // Auto-close after 30 seconds of inactivity
        let inactivityTimer;
        function resetInactivityTimer() {
            clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(() => {
                if (confirm('Close task details?')) {
                    window.close();
                }
            }, 30000);
        }
        
        // Reset timer on user activity
        document.addEventListener('mousemove', resetInactivityTimer);
        document.addEventListener('keypress', resetInactivityTimer);
        document.addEventListener('click', resetInactivityTimer);
        
        resetInactivityTimer();
    </script>
</body>
</html>