<?php
// view-task.php - View Task Details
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
$assignee = null;
$assigner = null;
$comments = [];
$activity_log = [];
$ojt_entries = [];

if ($task_id) {
    try {
        // Get task details with assignee and assigner info
        $stmt = $conn->prepare("
            SELECT t.*, 
                   u.name as assignee_name, u.email as assignee_email,
                   a.name as assigned_by_name
            FROM tasks t
            LEFT JOIN users u ON t.assignee_id = u.id
            LEFT JOIN admins a ON t.assigned_by = a.id
            WHERE t.id = ?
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
        
        // Get OJT entries for this task
        $stmt = $conn->prepare("
            SELECT * FROM ojt_entries 
            WHERE task_id = ? 
            ORDER BY entry_date DESC, created_at DESC
        ");
        $stmt->bind_param("i", $task_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $ojt_entries = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Get task comments
        $stmt = $conn->prepare("
            SELECT tc.*, u.name as commenter_name
            FROM task_comments tc
            LEFT JOIN users u ON tc.user_id = u.id
            WHERE tc.task_id = ?
            ORDER BY tc.created_at DESC
        ");
        $stmt->bind_param("i", $task_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $comments = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Get activity log
        $stmt = $conn->prepare("
            SELECT tal.*, u.name as user_name
            FROM task_activity_log tal
            LEFT JOIN users u ON tal.user_id = u.id
            WHERE tal.task_id = ?
            ORDER BY tal.created_at DESC
            LIMIT 10
        ");
        $stmt->bind_param("i", $task_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $activity_log = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Get OJT entries for this task
        $ojt_entries = [];
        if ($task['assignee_id']) {
            $stmt = $conn->prepare("
                SELECT e.*, a.name as approved_by_name 
                FROM ojt_entries e
                LEFT JOIN admins a ON e.approved_by = a.id
                WHERE e.task_id = ? AND e.user_id = ?
                ORDER BY e.entry_date DESC, e.created_at DESC
            ");
            $stmt->bind_param("ii", $task_id, $task['assignee_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $ojt_entries = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }
        
    } catch (Exception $e) {
        error_log("Error fetching task: " . $e->getMessage());
        header('Location: manage-tasks.php');
        exit;
    }
} else {
    header('Location: manage-tasks.php');
    exit;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Task - <?php echo htmlspecialchars($task['title']); ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../../admin/assets/css/admin-main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/icon" href="../../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons (Required for sidebar) -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        /* View Task Specific Styles */
        .view-task-container {
            padding: 1.5rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .task-header {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .task-title-section h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }
        
        .task-meta {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }
        
        .header-actions {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border-radius: var(--radius-md);
            font-weight: 500;
            cursor: pointer;
            transition: all var(--transition-fast);
            border: none;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }
        
        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .task-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
        }
        
        @media (max-width: 1024px) {
            .task-content {
                grid-template-columns: 1fr;
            }
        }
        
        .task-section {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .task-description {
            color: var(--text-secondary);
            line-height: 1.6;
            white-space: pre-wrap;
        }
        
        .info-grid {
            display: grid;
            gap: 1.5rem;
        }
        
        .info-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .info-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        .info-value {
            font-size: 1rem;
            color: var(--text-primary);
            font-weight: 600;
        }
        
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.375rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .badge-pending {
            background: rgba(251, 191, 36, 0.1);
            color: #f59e0b;
        }
        
        .badge-in-progress {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .badge-completed {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }
        
        .badge-cancelled {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        
        .priority-badge {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }
        
        .priority-low {
            background: rgba(156, 163, 175, 0.1);
            color: #6b7280;
        }
        
        .priority-medium {
            background: rgba(251, 191, 36, 0.1);
            color: #f59e0b;
        }
        
        .priority-high {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        
        .progress-bar-container {
            width: 100%;
            height: 8px;
            background: var(--bg-tertiary);
            border-radius: var(--radius-full);
            margin-top: 0.5rem;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            background: var(--gradient-primary);
            border-radius: var(--radius-full);
            transition: width 0.3s ease;
        }
        
        /* Timeline Styles for OJT Entries */
        .ojt-entries-section {
            position: relative;
        }
        
        .ojt-timeline-container {
            position: relative;
            padding-left: 70px;
        }
        
        .ojt-timeline-item {
            position: relative;
            margin-bottom: 2rem;
        }
        
        .ojt-timeline-item:last-child {
            margin-bottom: 0;
        }
        
        .ojt-timeline-item:last-child .timeline-connector {
            display: none;
        }
        
        .timeline-number {
            position: absolute;
            left: -70px;
            top: 0;
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
            z-index: 2;
        }
        
        .timeline-connector {
            position: absolute;
            left: -45px;
            top: 50px;
            width: 3px;
            height: calc(100% + 2rem);
            background: linear-gradient(180deg, 
                var(--primary) 0%, 
                rgba(59, 130, 246, 0.3) 100%);
            z-index: 1;
        }
        
        .ojt-entry-card {
            background: var(--bg-secondary);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            border: 2px solid var(--border);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .ojt-entry-card:hover {
            border-color: var(--primary);
            box-shadow: 0 8px 24px rgba(59, 130, 246, 0.15);
            transform: translateX(5px);
        }
        
        .ojt-entry-card::before {
            content: '';
            position: absolute;
            left: -20px;
            top: 22px;
            width: 0;
            height: 0;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-right: 12px solid var(--border);
            transition: all 0.3s ease;
        }
        
        .ojt-entry-card:hover::before {
            border-right-color: var(--primary);
        }
        
        .ojt-entry-header {
            margin-bottom: 1rem;
        }
        
        .ojt-entry-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }
        
        .ojt-entry-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            font-size: 0.875rem;
        }
        
        .ojt-entry-meta-item {
            display: flex;
            align-items: center;
            gap: 0.375rem;
            color: var(--text-secondary);
        }
        
        .ojt-entry-meta-item i {
            font-size: 0.75rem;
        }
        
        .ojt-entry-description {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-bottom: 1rem;
            padding: 1rem;
            background: var(--bg-tertiary);
            border-radius: var(--radius-md);
            border-left: 3px solid var(--primary);
        }
        
        .ojt-entry-details {
            display: grid;
            gap: 0.75rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
        }
        
        .ojt-detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.875rem;
        }
        
        .ojt-detail-label {
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        .ojt-detail-value {
            color: var(--text-primary);
            font-weight: 600;
        }
        
        .ojt-entry-images {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .ojt-entry-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid var(--border);
        }
        
        .ojt-entry-image:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }
        
        .no-entries-message {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-secondary);
        }
        
        .no-entries-message i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .no-entries-message p {
            font-size: 1rem;
            margin: 0;
        }
        
        .activity-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-text {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .activity-text strong {
            color: var(--text-primary);
        }
        
        .activity-date {
            font-size: 0.75rem;
            color: var(--text-tertiary);
            white-space: nowrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            font-size: 2.5rem;
            opacity: 0.5;
        }
        
        /* Image Modal */
        .image-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            padding-top: 50px;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.9);
        }
        
        .image-modal.active {
            display: block;
        }
        
        .image-modal-content {
            margin: auto;
            display: block;
            max-width: 90%;
            max-height: 90%;
            animation: zoom 0.3s;
        }
        
        @keyframes zoom {
            from {transform: scale(0)}
            to {transform: scale(1)}
        }
        
        .image-modal-close {
            position: absolute;
            top: 15px;
            right: 35px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .image-modal-close:hover,
        .image-modal-close:focus {
            color: #bbb;
        }
        
        /* Delete Modal */
        .delete-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        
        .delete-modal-overlay.active {
            display: flex;
        }
        
        .delete-modal-content {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 2rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
        }
        
        .delete-icon-circle {
            width: 60px;
            height: 60px;
            background: rgba(239, 68, 68, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }
        
        .delete-icon-circle i {
            font-size: 1.5rem;
            color: var(--danger);
        }
        
        .delete-modal-content h2 {
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }
        
        .delete-modal-content p {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
        }
        
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        
        @media (max-width: 768px) {
            .ojt-timeline-container {
                padding-left: 50px;
            }
            
            .timeline-number {
                left: -50px;
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
            
            .timeline-connector {
                left: -30px;
                top: 40px;
            }
            
            .ojt-entry-card::before {
                left: -15px;
                border-right-width: 8px;
            }
        }
        
        /* Approval System Styles */
        .approval-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.75rem;
            border-radius: var(--radius-md);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .approval-status-badge.pending {
            background: rgba(251, 191, 36, 0.15);
            color: #d97706;
            border: 1px solid rgba(251, 191, 36, 0.3);
        }
        
        .approval-status-badge.approved {
            background: rgba(16, 185, 129, 0.15);
            color: #059669;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .approval-status-badge.rejected {
            background: rgba(239, 68, 68, 0.15);
            color: #dc2626;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .approval-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-light);
        }
        
        .btn-approve, .btn-reject {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.65rem 1rem;
            border: none;
            border-radius: var(--radius-md);
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .btn-approve {
            background: var(--gradient-success);
            color: white;
        }
        
        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .btn-reject {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }
        
        .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        .approval-info {
            margin-top: 0.75rem;
            padding: 0.75rem;
            background: var(--bg-tertiary);
            border-radius: var(--radius-md);
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        
        .approval-info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.35rem;
        }
        
        .approval-info-item:last-child {
            margin-bottom: 0;
        }
        
        .approval-note {
            margin-top: 0.5rem;
            padding: 0.5rem;
            background: rgba(251, 191, 36, 0.1);
            border-left: 3px solid #f59e0b;
            border-radius: 4px;
            font-size: 0.8rem;
            font-style: italic;
            color: var(--text-secondary);
        }
        
        /* Approval Modal */
        .approval-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        
        .approval-modal-overlay.active {
            display: flex;
        }
        
        .approval-modal-content {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 2rem;
            max-width: 500px;
            width: 90%;
        }
        
        .approval-modal-header {
            margin-bottom: 1.5rem;
        }
        
        .approval-modal-header h3 {
            color: var(--text-primary);
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }
        
        .approval-modal-body {
            margin-bottom: 1.5rem;
        }
        
        .approval-modal-body label {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }
        
        .approval-modal-body textarea {
            width: 100%;
            min-height: 100px;
            padding: 0.75rem;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            font-family: inherit;
            font-size: 0.9rem;
            resize: vertical;
            background: var(--bg-primary);
            color: var(--text-primary);
        }
        
        .approval-modal-body textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .approval-modal-footer {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        
        .approval-modal-footer button {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-md);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .btn-modal-cancel {
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        .btn-modal-cancel:hover {
            background: var(--bg-secondary);
        }
        
        .btn-modal-submit {
            background: var(--gradient-primary);
            color: white;
        }
        
        .btn-modal-submit:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
    </style>
</head>
<body>
    <?php include '../admin_sidebar.php'; ?>
    
    <main class="main-content-wrapper">
        <div class="view-task-container">
            <!-- Task Header -->
            <div class="task-header">
                <div class="header-top">
                    <div class="task-title-section">
                        <h1><?php echo htmlspecialchars($task['title']); ?></h1>
                        <div class="task-meta">
                            <span class="meta-item">
                                <i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($task['assignee_name']); ?>
                            </span>
                            <span class="meta-item">
                                <i class="fas fa-calendar"></i>
                                Created <?php echo date('M d, Y', strtotime($task['created_at'])); ?>
                            </span>
                            <span class="badge badge-<?php echo $task['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                            </span>
                            <span class="badge priority-badge priority-<?php echo $task['priority']; ?>">
                                <?php echo ucfirst($task['priority']); ?> Priority
                            </span>
                        </div>
                    </div>
                    <div class="header-actions">
                        <a href="manage-tasks.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Tasks
                        </a>
                        <a href="edit-task.php?id=<?php echo $task['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-edit"></i>
                            Edit Task
                        </a>
                        <button class="btn btn-danger" onclick="confirmDelete(<?php echo $task['id']; ?>)">
                            <i class="fas fa-trash"></i>
                            Delete
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Task Content Grid -->
            <div class="task-content">
                <!-- Left Column -->
                <div>
                    <!-- Description -->
                    <div class="task-section">
                        <h2 class="section-title">
                            <i class="fas fa-file-alt"></i>
                            Description
                        </h2>
                        <div class="task-description">
                            <?php echo nl2br(htmlspecialchars($task['description'])); ?>
                        </div>
                    </div>
                    
                    <!-- OJT Entries with Timeline -->
                    <div class="task-section ojt-entries-section">
                        <h2 class="section-title">
                            <i class="fas fa-clipboard-list"></i>
                            OJT Entries (<?php echo count($ojt_entries); ?>)
                        </h2>
                        
                        <?php if (empty($ojt_entries)): ?>
                            <div class="no-entries-message">
                                <i class="fas fa-folder-open"></i>
                                <p>No OJT entries have been submitted for this task yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="ojt-timeline-container">
                                <?php 
                                $entry_count = count($ojt_entries);
                                foreach ($ojt_entries as $index => $entry): 
                                    $entry_number = $entry_count - $index;
                                ?>
                                    <div class="ojt-timeline-item">
                                        <div class="timeline-number"><?php echo $entry_number; ?></div>
                                        <?php if ($index < count($ojt_entries) - 1): ?>
                                            <div class="timeline-connector"></div>
                                        <?php endif; ?>
                                        
                                        <div class="ojt-entry-card">
                                            <div class="ojt-entry-header">
                                                <div>
                                                    <div class="ojt-entry-title">
                                                        <?php echo htmlspecialchars($entry['title']); ?>
                                                    </div>
                                                    <div class="ojt-entry-meta">
                                                        <span class="ojt-entry-meta-item">
                                                            <i class="fas fa-calendar"></i>
                                                            <?php echo date('F d, Y', strtotime($entry['entry_date'])); ?>
                                                        </span>
                                                        <span class="ojt-entry-meta-item">
                                                            <i class="fas fa-clock"></i>
                                                            <?php echo $entry['hours_spent']; ?> hours
                                                        </span>
                                                        <span class="ojt-entry-meta-item">
                                                            <i class="fas fa-circle" style="color: <?php 
                                                                echo $entry['status'] == 'completed' ? 'var(--success)' : 
                                                                    ($entry['status'] == 'in_progress' ? 'var(--warning)' : 'var(--danger)'); 
                                                            ?>"></i>
                                                            <?php echo ucfirst(str_replace('_', ' ', $entry['status'])); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div>
                                                    <?php 
                                                    // Display approval status
                                                    $approvalStatus = $entry['approval_status'] ?? 'pending';
                                                    $approvalClass = strtolower($approvalStatus);
                                                    $approvalIcon = $approvalStatus == 'approved' ? 'fa-check-circle' : 
                                                                   ($approvalStatus == 'rejected' ? 'fa-times-circle' : 'fa-clock');
                                                    ?>
                                                    <span class="approval-status-badge <?php echo $approvalClass; ?>">
                                                        <i class="fas <?php echo $approvalIcon; ?>"></i>
                                                        <?php echo ucfirst($approvalStatus); ?>
                                                    </span>
                                                </div>
                                            </div>
                                            
                                            <?php if (!empty($entry['description'])): ?>
                                                <div class="ojt-entry-description">
                                                    <?php echo nl2br(htmlspecialchars($entry['description'])); ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="ojt-entry-details">
                                                <?php if (!empty($entry['supervisor'])): ?>
                                                    <div class="ojt-detail-item">
                                                        <span class="ojt-detail-label">Supervisor</span>
                                                        <span class="ojt-detail-value"><?php echo htmlspecialchars($entry['supervisor']); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($entry['skills'])): ?>
                                                    <div class="ojt-detail-item">
                                                        <span class="ojt-detail-label">Skills</span>
                                                        <span class="ojt-detail-value"><?php echo htmlspecialchars($entry['skills']); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <div class="ojt-detail-item">
                                                    <span class="ojt-detail-label">Submitted</span>
                                                    <span class="ojt-detail-value"><?php echo date('M d, Y g:i A', strtotime($entry['created_at'])); ?></span>
                                                </div>
                                            </div>
                                            
                                            <?php 
                                            // Handle images - check both image_path and image_paths
                                            $images = [];
                                            if (!empty($entry['image_paths'])) {
                                                $image_paths_array = json_decode($entry['image_paths'], true);
                                                if (is_array($image_paths_array)) {
                                                    $images = $image_paths_array;
                                                }
                                            } elseif (!empty($entry['image_path'])) {
                                                $images = [$entry['image_path']];
                                            }
                                            
                                            if (!empty($images)): ?>
                                                <div class="ojt-entry-images">
                                                    <?php foreach ($images as $image): ?>
                                                        <img src="../../uploads/<?php echo htmlspecialchars($image); ?>" 
                                                             alt="Entry Image" 
                                                             class="ojt-entry-image"
                                                             onclick="openImageModal('../../uploads/ojt_entries/<?php echo htmlspecialchars($image); ?>')">
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php
                                            // Display approval information if approved or rejected
                                            if (isset($entry['approval_status']) && in_array($entry['approval_status'], ['approved', 'rejected'])): 
                                            ?>
                                                <div class="approval-info">
                                                    <div class="approval-info-item">
                                                        <strong><?php echo ucfirst($entry['approval_status']); ?> by:</strong>
                                                        <span><?php echo htmlspecialchars($entry['approved_by_name'] ?? 'Admin'); ?></span>
                                                    </div>
                                                    <div class="approval-info-item">
                                                        <strong>Date:</strong>
                                                        <span><?php echo date('M d, Y g:i A', strtotime($entry['approval_date'])); ?></span>
                                                    </div>
                                                    <?php if (!empty($entry['approval_note'])): ?>
                                                        <div class="approval-note">
                                                            <strong>Note:</strong> <?php echo nl2br(htmlspecialchars($entry['approval_note'])); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php
                                            // Show approve/reject buttons only if status is pending
                                            if (!isset($entry['approval_status']) || $entry['approval_status'] === 'pending'): 
                                            ?>
                                                <div class="approval-actions">
                                                    <button class="btn-approve" onclick="approveEntry(<?php echo $entry['id']; ?>, '<?php echo htmlspecialchars($entry['title']); ?>')">
                                                        <i class="fas fa-check"></i>
                                                        Approve
                                                    </button>
                                                    <button class="btn-reject" onclick="rejectEntry(<?php echo $entry['id']; ?>, '<?php echo htmlspecialchars($entry['title']); ?>')">
                                                        <i class="fas fa-times"></i>
                                                        Reject
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                </div>
                
                <!-- Right Column -->
                <div>
                    <!-- Task Details -->
                    <div class="task-section">
                        <h2 class="section-title">
                            <i class="fas fa-info-circle"></i>
                            Task Details
                        </h2>
                        <div class="info-grid">
                            <div class="info-group">
                                <div class="info-label">Assigned To</div>
                                <div class="info-value"><?php echo htmlspecialchars($task['assignee_name']); ?></div>
                            </div>
                            
                            <div class="info-group">
                                <div class="info-label">Assigned By</div>
                                <div class="info-value"><?php echo htmlspecialchars($task['assigned_by_name']); ?></div>
                            </div>
                            
                            <div class="info-group">
                                <div class="info-label">Due Date</div>
                                <div class="info-value">
                                    <?php 
                                    $due_date = new DateTime($task['due_date']);
                                    $now = new DateTime();
                                    $diff = $now->diff($due_date);
                                    echo $due_date->format('F d, Y');
                                    
                                    if ($task['status'] != 'completed') {
                                        if ($due_date < $now) {
                                            echo '<br><small style="color: var(--danger);">Overdue by ' . $diff->days . ' days</small>';
                                        } else {
                                            echo '<br><small style="color: var(--success);">' . $diff->days . ' days remaining</small>';
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                            
                            <div class="info-group">
                                <div class="info-label">Progress</div>
                                <div class="info-value">
                                    <?php echo $task['progress']; ?>%
                                    <div class="progress-bar-container">
                                        <div class="progress-bar" style="width: <?php echo $task['progress']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (isset($task['estimated_hours']) && !empty($task['estimated_hours'])): ?>
                            <div class="info-group">
                                <div class="info-label">Estimated Hours</div>
                                <div class="info-value"><?php echo $task['estimated_hours']; ?> hours</div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (isset($task['tags']) && !empty($task['tags'])): ?>
                            <div class="info-group">
                                <div class="info-label">Tags</div>
                                <div class="info-value">
                                    <?php 
                                    $tags = explode(',', $task['tags']);
                                    foreach ($tags as $tag) {
                                        $tag = trim($tag);
                                        echo '<span class="badge" style="background: var(--bg-tertiary); color: var(--text-primary); margin-right: 0.5rem; margin-bottom: 0.5rem;">' . htmlspecialchars($tag) . '</span>';
                                    }
                                    ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="info-group">
                                <div class="info-label">Acceptance Status</div>
                                <div class="info-value">
                                    <?php if (isset($task['accepted_status']) && $task['accepted_status'] == 'accepted'): ?>
                                        <span style="color: var(--success);"><i class="fas fa-check-circle"></i> Accepted</span>
                                    <?php elseif (isset($task['accepted_status']) && $task['accepted_status'] == 'rejected'): ?>
                                        <span style="color: var(--danger);"><i class="fas fa-times-circle"></i> Rejected</span>
                                    <?php else: ?>
                                        <span style="color: var(--warning);"><i class="fas fa-clock"></i> Pending</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Activity Log -->
                        <div class="task-section" style="margin-top: 1.5rem;">
                            <h2 class="section-title">
                                <i class="fas fa-history"></i>
                                Recent Activity
                            </h2>
                            <?php if (empty($activity_log)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-history" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                    <p>No activity yet</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($activity_log as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-text">
                                            <?php echo htmlspecialchars($activity['action']); ?>
                                            <?php if (isset($activity['user_name']) && !empty($activity['user_name'])): ?>
                                                by <strong><?php echo htmlspecialchars($activity['user_name']); ?></strong>
                                            <?php endif; ?>
                                        </div>
                                        <div class="activity-date">
                                            <?php echo date('M d, Y g:i A', strtotime($activity['created_at'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Image Modal -->
    <div class="image-modal" id="imageModal">
        <span class="image-modal-close" onclick="closeImageModal()">&times;</span>
        <img class="image-modal-content" id="modalImage">
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="delete-modal-overlay" id="deleteModal">
        <div class="delete-modal-content">
            <div class="delete-icon-circle">
                <i class="fas fa-trash-alt"></i>
            </div>
            <h2>Delete Task?</h2>
            <p>Are you sure you want to delete this task? This action cannot be undone.</p>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <button class="btn btn-danger" onclick="deleteTask()">
                    <i class="fas fa-trash"></i>
                    Delete
                </button>
            </div>
        </div>
    </div>
    
    <!-- Approval Modal -->
    <div class="approval-modal-overlay" id="approvalModal">
        <div class="approval-modal-content">
            <div class="approval-modal-header">
                <h3 id="approvalModalTitle">Approve Entry</h3>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin: 0;">
                    Entry: <strong id="approvalModalEntryTitle"></strong>
                </p>
            </div>
            <div class="approval-modal-body">
                <label for="approvalNote">Note (Optional)</label>
                <textarea id="approvalNote" placeholder="Add a note or comment..."></textarea>
            </div>
            <div class="approval-modal-footer">
                <button class="btn-modal-cancel" onclick="closeApprovalModal()">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <button class="btn-modal-submit" onclick="submitApproval()">
                    <i class="fas fa-check"></i>
                    <span id="approvalSubmitText">Approve</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        let taskToDelete = null;
        let currentApprovalAction = null;
        let currentApprovalEntryId = null;
        
        // Image Modal Functions
        function openImageModal(imageSrc) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            modal.classList.add('active');
            modalImg.src = imageSrc;
            document.body.style.overflow = 'hidden';
        }
        
        function closeImageModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }

        function confirmDelete(taskId) {
            taskToDelete = taskId;
            const modal = document.getElementById('deleteModal');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('active');
            document.body.style.overflow = '';
            taskToDelete = null;
        }

        function deleteTask() {
            if (taskToDelete) {
                fetch(`../api/delete-task.php?id=${taskToDelete}`, {
                    method: 'GET'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'manage-tasks.php';
                    } else {
                        alert('Error deleting task: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting task');
                });
            }
        }

        // Close modal on escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeDeleteModal();
                closeImageModal();
                closeApprovalModal();
            }
        });
        
        // Close modal when clicking outside
        document.getElementById('deleteModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeDeleteModal();
            }
        });
        
        document.getElementById('imageModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeImageModal();
            }
        });
        
        document.getElementById('approvalModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeApprovalModal();
            }
        });
        
        // Approval Functions
        function approveEntry(entryId, entryTitle) {
            currentApprovalAction = 'approve';
            currentApprovalEntryId = entryId;
            
            document.getElementById('approvalModalTitle').textContent = 'Approve Entry';
            document.getElementById('approvalModalEntryTitle').textContent = entryTitle;
            document.getElementById('approvalSubmitText').textContent = 'Approve';
            document.getElementById('approvalNote').value = '';
            document.getElementById('approvalNote').placeholder = 'Add a note or comment (optional)...';
            
            const modal = document.getElementById('approvalModal');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function rejectEntry(entryId, entryTitle) {
            currentApprovalAction = 'reject';
            currentApprovalEntryId = entryId;
            
            document.getElementById('approvalModalTitle').textContent = 'Reject Entry';
            document.getElementById('approvalModalEntryTitle').textContent = entryTitle;
            document.getElementById('approvalSubmitText').textContent = 'Reject';
            document.getElementById('approvalNote').value = '';
            document.getElementById('approvalNote').placeholder = 'Please provide a reason for rejection...';
            
            const modal = document.getElementById('approvalModal');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeApprovalModal() {
            const modal = document.getElementById('approvalModal');
            modal.classList.remove('active');
            document.body.style.overflow = '';
            currentApprovalAction = null;
            currentApprovalEntryId = null;
        }
        
        function submitApproval() {
            if (!currentApprovalEntryId || !currentApprovalAction) {
                alert('Error: Invalid approval request');
                return;
            }
            
            const note = document.getElementById('approvalNote').value.trim();
            
            // Show loading state
            const submitBtn = document.querySelector('.btn-modal-submit');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            
            // Send approval/rejection request
            fetch('../api/manage-entry-approval.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: currentApprovalAction,
                    entry_id: currentApprovalEntryId,
                    note: note
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeApprovalModal();
                    // Show success message
                    alert(data.message || 'Entry ' + currentApprovalAction + 'd successfully');
                    // Reload page to show updated status
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to process approval'));
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error processing approval request');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        }
    </script>
</body>
</html>