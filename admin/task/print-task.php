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

// Calculate if task is overdue
$is_overdue = $task['due_date'] && $task['status'] !== 'completed' && 
             strtotime($task['due_date']) < strtotime(date('Y-m-d'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Task - #<?php echo str_pad($task_id, 5, '0', STR_PAD_LEFT); ?></title>
    <style>
        @media print {
            @page {
                size: A4;
                margin: 1cm;
            }
            
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .no-print {
                display: none !important;
            }
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            font-size: 11pt;
            line-height: 1.6;
            color: #000;
            background: #fff;
            padding: 20px;
        }
        
        .print-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
        }
        
        .header {
            border-bottom: 3px solid #3b82f6;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .header h1 {
            font-size: 24pt;
            color: #1f2937;
            margin-bottom: 5px;
        }
        
        .header .task-id {
            font-size: 14pt;
            color: #6b7280;
            font-weight: normal;
        }
        
        .meta-info {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 20px;
            padding: 10px;
            background: #f9fafb;
            border-radius: 4px;
        }
        
        .meta-item {
            font-size: 10pt;
        }
        
        .meta-label {
            font-weight: bold;
            color: #374151;
        }
        
        .meta-value {
            color: #1f2937;
        }
        
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        
        .section-title {
            font-size: 14pt;
            font-weight: bold;
            color: #1f2937;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 10px;
        }
        
        .info-item {
            padding: 8px;
            border-left: 3px solid #e5e7eb;
            padding-left: 12px;
        }
        
        .info-label {
            display: block;
            font-size: 9pt;
            color: #6b7280;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        
        .info-value {
            display: block;
            font-size: 11pt;
            color: #1f2937;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 3px;
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .badge.priority-low {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        
        .badge.priority-medium {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde047;
        }
        
        .badge.priority-high {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .badge.priority-urgent {
            background: #fce7f3;
            color: #9d174d;
            border: 1px solid #f9a8d4;
        }
        
        .badge.status-pending {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde047;
        }
        
        .badge.status-in_progress {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #93c5fd;
        }
        
        .badge.status-completed {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        
        .badge.status-cancelled {
            background: #f3f4f6;
            color: #4b5563;
            border: 1px solid #d1d5db;
        }
        
        .description-box {
            padding: 15px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            margin-top: 10px;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background: #e5e7eb;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .progress-fill {
            height: 100%;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 9pt;
            font-weight: bold;
        }
        
        .user-box {
            padding: 10px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
        }
        
        .user-name {
            font-weight: bold;
            color: #1f2937;
            display: block;
            margin-bottom: 2px;
        }
        
        .user-email {
            color: #6b7280;
            font-size: 9pt;
        }
        
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            color: #6b7280;
            font-size: 9pt;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 11pt;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }
        
        .print-button:hover {
            background: #2563eb;
        }
        
        .alert-overdue {
            background: #fee2e2;
            color: #991b1b;
            padding: 10px;
            border-left: 4px solid #dc2626;
            margin-bottom: 15px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <button class="print-button no-print" onclick="window.print()">🖨️ Print</button>
    
    <div class="print-container">
        <!-- Header -->
        <div class="header">
            <h1><?php echo htmlspecialchars($task['title']); ?></h1>
            <div class="task-id">Task ID: #<?php echo str_pad($task_id, 5, '0', STR_PAD_LEFT); ?></div>
        </div>
        
        <!-- Overdue Alert -->
        <?php if ($is_overdue): ?>
            <div class="alert-overdue">
                ⚠️ This task is overdue! Due date was: <?php echo date('F d, Y', strtotime($task['due_date'])); ?>
            </div>
        <?php endif; ?>
        
        <!-- Meta Information -->
        <div class="meta-info">
            <div class="meta-item">
                <span class="meta-label">Status:</span>
                <span class="badge status-<?php echo $task['status']; ?>">
                    <?php echo str_replace('_', ' ', ucfirst($task['status'])); ?>
                </span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Priority:</span>
                <span class="badge priority-<?php echo $task['priority']; ?>">
                    <?php echo ucfirst($task['priority']); ?>
                </span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Category:</span>
                <span class="meta-value">
                    <?php echo $task['category_name'] ? htmlspecialchars($task['category_name']) : 'None'; ?>
                </span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Printed:</span>
                <span class="meta-value"><?php echo date('F d, Y H:i'); ?></span>
            </div>
        </div>
        
        <!-- Description -->
        <div class="section">
            <h2 class="section-title">Description</h2>
            <div class="description-box">
                <?php echo nl2br(htmlspecialchars($task['description'] ?: 'No description provided.')); ?>
            </div>
        </div>
        
        <!-- Task Details -->
        <div class="section">
            <h2 class="section-title">Task Details</h2>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Due Date</span>
                    <span class="info-value">
                        <?php if ($task['due_date']): ?>
                            <?php echo date('F d, Y', strtotime($task['due_date'])); ?>
                            <?php if ($is_overdue): ?>
                                <span style="color: #ef4444;"> (Overdue)</span>
                            <?php endif; ?>
                        <?php else: ?>
                            No due date
                        <?php endif; ?>
                    </span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Progress</span>
                    <span class="info-value">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $task['progress']; ?>%;">
                                <?php echo $task['progress']; ?>%
                            </div>
                        </div>
                    </span>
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
                    <span class="info-value"><?php echo htmlspecialchars($task['tags']) ?: 'No tags'; ?></span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Created At</span>
                    <span class="info-value"><?php echo date('F d, Y H:i', strtotime($task['created_at'])); ?></span>
                </div>
            </div>
        </div>
        
        <!-- People Involved -->
        <div class="section">
            <h2 class="section-title">People Involved</h2>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Assigned To</span>
                    <?php if ($task['assignee_name']): ?>
                        <div class="user-box">
                            <span class="user-name"><?php echo htmlspecialchars($task['assignee_name']); ?></span>
                            <span class="user-email"><?php echo htmlspecialchars($task['assignee_email']); ?></span>
                        </div>
                    <?php else: ?>
                        <span class="info-value" style="font-style: italic;">Unassigned</span>
                    <?php endif; ?>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Assigned By</span>
                    <?php if ($task['assigned_by_name']): ?>
                        <div class="user-box">
                            <span class="user-name"><?php echo htmlspecialchars($task['assigned_by_name']); ?></span>
                            <span class="user-email"><?php echo htmlspecialchars($task['assigned_by_email']); ?></span>
                        </div>
                    <?php else: ?>
                        <span class="info-value" style="font-style: italic;">Not recorded</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Timeline -->
        <?php if ($task['completed_at'] || $task['accepted_at']): ?>
        <div class="section">
            <h2 class="section-title">Timeline</h2>
            <div class="info-grid">
                <?php if ($task['accepted_at']): ?>
                <div class="info-item">
                    <span class="info-label">Accepted At</span>
                    <span class="info-value"><?php echo date('F d, Y H:i', strtotime($task['accepted_at'])); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($task['completed_at']): ?>
                <div class="info-item">
                    <span class="info-label">Completed At</span>
                    <span class="info-value"><?php echo date('F d, Y H:i', strtotime($task['completed_at'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="footer">
            <p><strong>Bench OJT Journey</strong> - Task Management System</p>
            <p>This document was generated on <?php echo date('F d, Y \a\t H:i'); ?></p>
        </div>
    </div>
    
    <script>
        // Auto-trigger print dialog when page loads
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 500);
        });
        
        // Close window after printing or canceling
        window.addEventListener('afterprint', function() {
            setTimeout(function() {
                window.close();
            }, 1000);
        });
    </script>
</body>
</html>