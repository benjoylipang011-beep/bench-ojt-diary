<?php

require_once '../includes/session.php';
require_once '../config/database.php';

if (!isLoggedIn() || !isStudent()) {
    header('Location: /auth/login.php');
    exit();
}
$user_id = getCurrentUserId();

$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT n.*, 
           u.name as user_name,
           u.profile_picture
    FROM notifications n
    LEFT JOIN users u ON u.id = n.user_id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$notifications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$taskNotifications = array_filter($notifications, function($n) {
    return $n['type'] == 'task_assigned';
});

$taskStatuses = [];
if (!empty($taskNotifications)) {
    $taskIds = [];
    foreach ($taskNotifications as $notification) {
        $metadata = json_decode($notification['metadata'] ?? '{}', true);
        if (isset($metadata['task_id'])) {
            $taskIds[] = (int)$metadata['task_id'];
        }
    }
    
    if (!empty($taskIds)) {
        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
        $stmt = $conn->prepare("
            SELECT id, accepted_status, accepted_at, accepted_note, status 
            FROM tasks 
            WHERE id IN ($placeholders)
        ");
        
       
        $types = str_repeat('i', count($taskIds));
        $stmt->bind_param($types, ...$taskIds);
        $stmt->execute();
        $taskResult = $stmt->get_result();
        
        while ($row = $taskResult->fetch_assoc()) {
            $taskStatuses[$row['id']] = $row;
        }
        $stmt->close();
    }
}

ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Bench OJT Journey</title>
  
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/sidebar.css">
    <style>
        /* ============================================================
           Notifications Page — Modern Internal Styles
           ============================================================ */

        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');

        :root {
            --brand:        #22c55e;
            --brand-dark:   #16a34a;
            --brand-soft:   #f0fdf4;
            --red:          #ef4444;
            --red-soft:     #fef2f2;
            --amber:        #f59e0b;
            --blue:         #3b82f6;
            --text-primary:   #0f172a;
            --text-secondary: #64748b;
            --text-muted:     #94a3b8;
            --surface:      #ffffff;
            --surface-2:    #f8fafc;
            --surface-3:    #f1f5f9;
            --border:       #e2e8f0;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,.06);
            --shadow-md: 0 4px 16px rgba(0,0,0,.08);
            --shadow-lg: 0 8px 32px rgba(0,0,0,.12);
            --font: 'Plus Jakarta Sans', sans-serif;
            --ease: 0.2s cubic-bezier(.4,0,.2,1);
        }

        /* ── Page ── */
        .dashboard-container {
            font-family: var(--font) !important;
            max-width: 100%;
        }
        /* Reset font on sidebar to match other pages — prevents Plus Jakarta Sans bleed */
        .sidebar-container,
        .sidebar-container * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        }

        /* ── Page Header ── */
        .page-header {
            display: flex !important;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 28px;
            padding: 0 !important;
            background: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }

        .header-content .page-title {
            font-size: 26px !important;
            font-weight: 700 !important;
            color: var(--text-primary) !important;
            letter-spacing: -0.5px;
            margin: 0 0 4px !important;
            font-family: var(--font) !important;
        }

        .header-content .page-subtitle {
            font-size: 14px !important;
            color: var(--text-muted) !important;
            margin: 0 !important;
        }

        .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .header-actions .btn-secondary,
        .header-actions .btn-primary {
            display: inline-flex !important;
            align-items: center;
            gap: 7px;
            padding: 9px 16px !important;
            border-radius: var(--radius-sm) !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            font-family: var(--font) !important;
            cursor: pointer;
            border: none !important;
            transition: all var(--ease);
            white-space: nowrap;
        }

        .header-actions .btn-secondary {
            background: var(--surface) !important;
            color: var(--text-secondary) !important;
            border: 1.5px solid var(--border) !important;
            box-shadow: var(--shadow-sm) !important;
        }

        .header-actions .btn-secondary:hover {
            background: var(--surface-3) !important;
            color: var(--text-primary) !important;
        }

        .header-actions .btn-primary {
            background: var(--brand) !important;
            color: #fff !important;
            box-shadow: 0 2px 8px rgba(34,197,94,.25) !important;
        }

        .header-actions .btn-primary:hover {
            background: var(--brand-dark) !important;
            transform: translateY(-1px);
        }

        /* ── Wrapper ── */
        .notifications-wrapper {
            background: var(--surface) !important;
            border-radius: var(--radius-xl) !important;
            padding: 20px !important;
            box-shadow: var(--shadow-md) !important;
            border: 1px solid #f1f5f9 !important;
            margin-top: 0 !important;
        }

        /* ── Filter Tabs ── */
        .notification-filters {
            margin-bottom: 20px !important;
            display: block !important;
        }

        .filter-buttons {
            display: flex !important;
            gap: 4px;
            flex-wrap: wrap;
            background: var(--surface-3) !important;
            border-radius: var(--radius-md) !important;
            padding: 5px !important;
        }

        .filter-btn {
            padding: 8px 18px !important;
            border: none !important;
            background: transparent !important;
            border-radius: var(--radius-sm) !important;
            cursor: pointer;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            font-family: var(--font) !important;
            color: var(--text-secondary) !important;
            transition: all var(--ease);
            white-space: nowrap;
        }

        .filter-btn:hover {
            color: var(--text-primary) !important;
            background: rgba(255,255,255,.7) !important;
        }

        .filter-btn.active {
            background: var(--surface) !important;
            color: var(--text-primary) !important;
            box-shadow: var(--shadow-sm) !important;
        }

        /* ── List ── */
        .notifications-list {
            display: flex !important;
            flex-direction: column;
            gap: 10px !important;
        }

        /* ── Notification Item ── */
        .notification-item {
            display: flex !important;
            gap: 14px !important;
            padding: 16px !important;
            background: var(--surface-2) !important;
            border-radius: var(--radius-md) !important;
            border: 1.5px solid transparent !important;
            border-left: 1.5px solid transparent !important;
            transition: all var(--ease);
            position: relative;
            animation: notifFadeIn .3s ease both;
        }

        @keyframes notifFadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .notification-item:hover {
            background: var(--surface) !important;
            border-color: var(--border) !important;
            box-shadow: var(--shadow-md) !important;
            transform: translateY(-1px);
        }

        .notification-item.unread {
            background: var(--brand-soft) !important;
            border-color: rgba(34,197,94,.3) !important;
        }

        .notification-item.unread::before {
            content: '';
            position: absolute;
            top: 18px; right: 16px;
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--brand);
            box-shadow: 0 0 0 3px rgba(34,197,94,.15);
        }

        /* ── Icon ── */
        .notification-icon {
            flex-shrink: 0 !important;
            width: 44px !important;
            height: 44px !important;
            display: flex !important;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-md) !important;
            background: var(--brand) !important;
            color: #fff !important;
            font-size: 17px !important;
        }

        .notification-item[data-type="task_assigned"] .notification-icon {
            background: linear-gradient(135deg,#6366f1,#4f46e5) !important;
        }

        .notification-item[data-type="system"] .notification-icon {
            background: linear-gradient(135deg,#0ea5e9,#0284c7) !important;
        }

        /* ── Content ── */
        .notification-content {
            flex: 1 !important;
            min-width: 0;
        }

        .notification-header {
            display: flex !important;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 5px !important;
        }

        .notification-title {
            font-size: 14.5px !important;
            font-weight: 700 !important;
            color: var(--text-primary) !important;
            margin: 0 !important;
            font-family: var(--font) !important;
        }

        .notification-time {
            font-size: 12px !important;
            color: var(--text-muted) !important;
            margin-left: auto;
            white-space: nowrap;
        }

        /* Scoped to page content only — does NOT affect sidebar's .notification-badge */
        .notifications-page-content .notification-badge {
            display: inline-flex !important;
            align-items: center;
            padding: 2px 9px !important;
            border-radius: 20px !important;
            font-size: 10.5px !important;
            font-weight: 700 !important;
            letter-spacing: .4px;
            text-transform: uppercase;
            background: var(--brand) !important;
            color: #fff !important;
        }

        .notification-message {
            font-size: 13.5px !important;
            color: var(--text-secondary) !important;
            margin: 0 0 10px !important;
            line-height: 1.55 !important;
            font-family: var(--font) !important;
        }

        /* ── Metadata ── */
        .notification-metadata {
            display: flex !important;
            gap: 8px;
            flex-wrap: wrap;
            margin: 0 0 10px !important;
        }

        .metadata-item {
            display: flex !important;
            align-items: center;
            gap: 5px;
            font-size: 12.5px !important;
            color: var(--text-secondary) !important;
            background: var(--surface-3) !important;
            padding: 3px 10px !important;
            border-radius: 20px !important;
            font-family: var(--font) !important;
        }

        .metadata-item i { color: var(--brand) !important; font-size: 11px !important; }
        .metadata-item.priority-high i   { color: var(--red) !important; }
        .metadata-item.priority-medium i { color: var(--amber) !important; }
        .metadata-item.priority-low i    { color: var(--blue) !important; }

        /* ── Task Response Box ── */
        .task-response-section {
            margin-top: 12px !important;
            padding: 12px 14px !important;
            background: var(--surface) !important;
            border-radius: var(--radius-sm) !important;
            border: 1.5px solid var(--border) !important;
            border-left: 1.5px solid var(--border) !important;
        }

        .task-response-section p {
            font-size: 13px !important;
            color: var(--text-secondary) !important;
            margin: 0 0 10px !important;
            font-family: var(--font) !important;
        }

        .task-response-actions {
            display: flex !important;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* ── All Buttons ── */
        .btn-small {
            display: inline-flex !important;
            align-items: center;
            gap: 6px;
            padding: 8px 14px !important;
            border: none !important;
            border-radius: var(--radius-sm) !important;
            cursor: pointer;
            font-size: 13px !important;
            font-weight: 600 !important;
            font-family: var(--font) !important;
            transition: all var(--ease);
            text-decoration: none;
        }

        .btn-success {
            background: var(--brand) !important;
            color: #fff !important;
            box-shadow: 0 2px 8px rgba(34,197,94,.2);
        }

        .btn-success:hover {
            background: var(--brand-dark) !important;
            transform: translateY(-1px);
        }

        .btn-danger {
            background: var(--red-soft) !important;
            color: var(--red) !important;
            border: 1.5px solid rgba(239,68,68,.2) !important;
        }

        .btn-danger:hover {
            background: rgba(239,68,68,.12) !important;
            transform: translateY(-1px);
        }

        .btn-primary {
            background: var(--brand) !important;
            color: #fff !important;
        }

        .btn-primary:hover { background: var(--brand-dark) !important; }

        .btn-secondary {
            background: var(--surface-3) !important;
            color: var(--text-secondary) !important;
        }

        .btn-secondary:hover {
            background: var(--border) !important;
            color: var(--text-primary) !important;
        }

        /* ── Response Status ── */
        .response-status {
            display: inline-flex !important;
            align-items: center;
            gap: 7px;
            padding: 8px 14px !important;
            border-radius: var(--radius-sm) !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            margin-bottom: 8px !important;
            font-family: var(--font) !important;
        }

        .response-status.accepted {
            background: var(--brand-soft) !important;
            color: var(--brand-dark) !important;
            border: 1.5px solid rgba(34,197,94,.25) !important;
        }

        .response-status.rejected {
            background: var(--red-soft) !important;
            color: var(--red) !important;
            border: 1.5px solid rgba(239,68,68,.2) !important;
        }

        /* ── Start / Continue / Completed ── */
        .start-task-btn,
        .task-action-btn {
            display: inline-flex !important;
            align-items: center;
            gap: 7px;
            background: var(--brand) !important;
            color: #fff !important;
            border: none !important;
            border-radius: var(--radius-sm) !important;
            padding: 9px 18px !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            font-family: var(--font) !important;
            text-decoration: none !important;
            box-shadow: 0 2px 8px rgba(34,197,94,.25) !important;
            transition: all var(--ease) !important;
            margin-top: 8px !important;
            cursor: pointer;
        }

        .start-task-btn:hover,
        .task-action-btn:hover {
            background: var(--brand-dark) !important;
            transform: translateY(-1px) !important;
        }

        .task-completed-badge {
            display: inline-flex !important;
            align-items: center;
            gap: 7px;
            background: var(--brand-soft) !important;
            color: var(--brand-dark) !important;
            border: 1.5px solid rgba(34,197,94,.3) !important;
            border-radius: var(--radius-sm) !important;
            padding: 8px 16px !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            font-family: var(--font) !important;
            margin-top: 8px !important;
            box-shadow: none !important;
            cursor: default;
        }

        .acceptance-info {
            font-size: 12px !important;
            color: var(--text-muted) !important;
            margin-top: 8px !important;
            font-style: italic;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* ── Bottom action row ── */
        .notification-actions {
            display: flex !important;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 10px !important;
        }

        /* ── Delete Button ── */
        .notification-delete {
            flex-shrink: 0;
            width: 30px !important;
            height: 30px !important;
            display: flex !important;
            align-items: center;
            justify-content: center;
            background: transparent !important;
            border: none !important;
            border-radius: var(--radius-sm) !important;
            color: var(--text-muted) !important;
            cursor: pointer;
            font-size: 14px !important;
            transition: all var(--ease);
            align-self: flex-start;
            margin-top: 2px;
            padding: 0 !important;
        }

        .notification-delete:hover {
            background: var(--red-soft) !important;
            color: var(--red) !important;
        }

        /* ── Empty State ── */
        .empty-state {
            text-align: center !important;
            padding: 72px 20px !important;
        }

        .empty-icon {
            width: 72px !important;
            height: 72px !important;
            border-radius: 50% !important;
            background: var(--surface-3) !important;
            display: flex !important;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px !important;
            font-size: 28px !important;
            color: var(--text-muted) !important;
        }

        .empty-state h3 {
            font-size: 18px !important;
            font-weight: 700 !important;
            color: var(--text-primary) !important;
            margin: 0 0 8px !important;
            font-family: var(--font) !important;
        }

        .empty-state p {
            font-size: 14px !important;
            color: var(--text-muted) !important;
            margin: 0 !important;
        }

        /* ── Toast ── */
        .toast {
            position: fixed !important;
            bottom: 24px; right: 24px;
            background: var(--surface) !important;
            padding: 14px 18px !important;
            border-radius: var(--radius-md) !important;
            box-shadow: var(--shadow-lg) !important;
            display: flex !important;
            align-items: center;
            gap: 10px;
            z-index: 10001;
            animation: toastSlideIn .3s ease-out;
            max-width: 380px;
            border-left: 4px solid var(--blue) !important;
            font-family: var(--font) !important;
            color: var(--text-primary) !important;
        }

        .toast.success { border-left-color: var(--brand) !important; }
        .toast.error   { border-left-color: var(--red) !important; }

        .toast span {
            flex: 1;
            font-size: 13.5px;
            color: var(--text-primary) !important;
            font-weight: 500;
        }

        .toast button {
            background: none !important;
            border: none !important;
            cursor: pointer;
            color: var(--text-muted) !important;
            font-size: 18px;
            line-height: 1;
            padding: 0 !important;
        }

        @keyframes toastSlideIn {
            from { transform: translateX(120%); opacity: 0; }
            to   { transform: translateX(0);    opacity: 1; }
        }

        @keyframes slideOut {
            to { transform: translateX(100%); opacity: 0; }
        }

        /* ── Modal ── */
        .modal {
            position: fixed !important;
            inset: 0;
            background: rgba(15,23,42,.5) !important;
            display: none !important;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            backdrop-filter: blur(4px);
            animation: fadeIn .2s ease;
        }

        .modal.modal-open {
            display: flex !important;
        }

        .modal-content {
            background: var(--surface) !important;
            border-radius: var(--radius-xl) !important;
            width: 90%;
            max-width: 480px;
            max-height: 90vh;
            overflow: auto;
            box-shadow: var(--shadow-lg) !important;
            animation: scaleIn .25s ease;
        }

        @keyframes scaleIn {
            from { opacity:0; transform:scale(.95) translateY(10px); }
            to   { opacity:1; transform:scale(1)   translateY(0); }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 22px 24px;
            border-bottom: 1px solid var(--border);
        }

        .modal-header h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            color: var(--text-primary);
            font-family: var(--font);
        }

        .modal-close {
            background: none !important;
            border: none !important;
            font-size: 22px;
            cursor: pointer;
            color: var(--text-muted);
            width: 32px; height: 32px;
            display: flex; align-items: center; justify-content: center;
            border-radius: var(--radius-sm);
            transition: all var(--ease);
        }

        .modal-close:hover { background: var(--surface-3) !important; color: var(--text-primary); }

        .modal-body { padding: 24px; }

        .modal-body p {
            margin: 0 0 14px;
            color: var(--text-secondary);
            font-size: 14px;
            font-family: var(--font);
        }

        .modal-body textarea,
        #rejectionReason {
            width: 100% !important;
            padding: 12px 14px !important;
            border: 1.5px solid var(--border) !important;
            border-radius: var(--radius-sm) !important;
            font-size: 14px !important;
            font-family: var(--font) !important;
            color: var(--text-primary) !important;
            resize: vertical;
            transition: border-color var(--ease);
            box-sizing: border-box;
            background: var(--surface-2) !important;
        }

        .modal-body textarea:focus,
        #rejectionReason:focus {
            outline: none;
            border-color: var(--brand) !important;
            box-shadow: 0 0 0 3px rgba(34,197,94,.1);
        }

        .modal-footer {
            padding: 18px 24px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        /* ── Responsive ── */
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: flex-start; }
            .header-actions { width: 100%; }
            .header-actions .btn-secondary,
            .header-actions .btn-primary { flex: 1; justify-content: center; }
            .filter-buttons { overflow-x: auto; scrollbar-width: none; flex-wrap: nowrap; }
            .filter-buttons::-webkit-scrollbar { display: none; }
            .notification-item { padding: 14px !important; }
            .notification-header { flex-direction: column; align-items: flex-start; }
            .notification-time { margin-left: 0 !important; }
            .task-response-actions { flex-direction: column; }
            .btn-small { width: 100%; justify-content: center; }
            .toast { right:12px; bottom:12px; left:12px; max-width:calc(100% - 24px); }
        }

        @media (max-width: 480px) {
            .page-title { font-size: 22px !important; }
            .notification-icon { width:38px !important; height:38px !important; font-size:15px !important; }
        }
    </style>    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
  
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    

</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <main class="main-content" id="mainContent">
     
        <div class="dashboard-container notifications-page-content">
            <div class="page-header">
                <div class="header-content">
                    <h1 class="page-title">Notifications</h1>
                    <p class="page-subtitle">Stay updated with your OJT activities</p>
                </div>
                <div class="header-actions">
                    <button class="btn-secondary" id="markAllReadBtn">
                        <i class="fas fa-check-double"></i>
                        Mark All as Read
                    </button>
                    <button class="btn-primary" id="refreshNotificationsBtn">
                        <i class="fas fa-sync-alt"></i>
                        Refresh
                    </button>
                </div>
            </div>
            
            <div class="notifications-wrapper">
                <div class="notification-filters">
                    <div class="filter-buttons">
                        <button class="filter-btn active" data-filter="all">All</button>
                        <button class="filter-btn" data-filter="unread">Unread</button>
                        <button class="filter-btn" data-filter="task_assigned">Tasks</button>
                        <button class="filter-btn" data-filter="system">System</button>
                    </div>
                </div>
                
              
                <?php if (empty($notifications)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-bell-slash"></i>
                        </div>
                        <h3>No notifications yet</h3>
                        <p>When you receive notifications, they will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="notifications-list" id="notificationsList">
                        <?php foreach ($notifications as $notification): 
                            $metadata = json_decode($notification['metadata'] ?? '{}', true);
                            $isRead = $notification['is_read'] == 1;
                            $timeAgo = getTimeAgo($notification['created_at']);
                            
                            $isTaskNotification = $notification['type'] == 'task_assigned';
                            $taskId = $metadata['task_id'] ?? 0;
                            $taskStatus = $taskId ? ($taskStatuses[$taskId] ?? null) : null;
                        ?>
                            <div class="notification-item <?php echo $isRead ? 'read' : 'unread'; ?>" 
                                 data-id="<?php echo $notification['id']; ?>"
                                 data-notification-id="<?php echo $notification['id']; ?>"
                                 data-type="<?php echo $notification['type']; ?>"
                                 data-task-id="<?php echo $taskId; ?>">
                                <div class="notification-icon">
                                    <?php if ($notification['type'] == 'task_assigned'): ?>
                                        <i class="fas fa-tasks"></i>
                                    <?php elseif ($notification['type'] == 'system'): ?>
                                        <i class="fas fa-info-circle"></i>
                                    <?php else: ?>
                                        <i class="fas fa-bell"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="notification-content">
                                    <div class="notification-header">
                                        <h4 class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></h4>
                                        <span class="notification-time"><?php echo $timeAgo; ?></span>
                                        <?php if (!$isRead): ?>
                                            <span class="notification-badge">New</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></p>
                                    
                                    <?php if ($isTaskNotification): ?>
                                        <div class="notification-metadata">
                                            <div class="metadata-item">
                                                <i class="fas fa-calendar-day"></i>
                                                <span>Due: <?php echo isset($metadata['due_date']) ? date('M d, Y', strtotime($metadata['due_date'])) : 'N/A'; ?></span>
                                            </div>
                                            <div class="metadata-item priority-<?php echo $metadata['priority'] ?? 'low'; ?>">
                                                <i class="fas fa-flag"></i>
                                                <span><?php echo ucfirst($metadata['priority'] ?? 'normal'); ?> Priority</span>
                                            </div>
                                            <?php if (isset($metadata['assigned_by'])): ?>
                                                <div class="metadata-item">
                                                    <i class="fas fa-user-check"></i>
                                                    <span>Assigned by: <?php echo htmlspecialchars($metadata['assigned_by']); ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                      
                                        <div class="task-response-section">
                                            <?php if ($taskStatus): ?>
                                                <?php if ($taskStatus['accepted_status'] == 'pending'): ?>
                                                    <p><strong>Action Required:</strong> Please accept or reject this task assignment.</p>
                                                    <div class="task-response-actions">
                                                        <button class="btn-small btn-success accept-task-btn" 
                                                                data-task-id="<?php echo $taskId; ?>">
                                                            <i class="fas fa-check-circle"></i> Accept Task
                                                        </button>
                                                        <button class="btn-small btn-danger reject-task-btn" 
                                                                data-task-id="<?php echo $taskId; ?>">
                                                            <i class="fas fa-times-circle"></i> Reject Task
                                                        </button>
                                                    </div>
                                                    <?php if (isset($metadata['acceptance_deadline'])): ?>
                                                        <p class="acceptance-info">
                                                            <i class="fas fa-clock"></i> 
                                                            Please respond by <?php echo date('M d, Y', strtotime($metadata['acceptance_deadline'])); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <div class="response-status <?php echo $taskStatus['accepted_status']; ?>">
                                                        <i class="fas fa-<?php echo $taskStatus['accepted_status'] == 'accepted' ? 'check' : 'times'; ?>"></i>
                                                        Task <?php echo $taskStatus['accepted_status']; ?> on <?php echo date('M d, Y h:i A', strtotime($taskStatus['accepted_at'])); ?>
                                                        <?php if (!empty($taskStatus['accepted_note'])): ?>
                                                            <br><small>Note: <?php echo htmlspecialchars($taskStatus['accepted_note']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                  
                                                    <?php if ($taskStatus['accepted_status'] == 'accepted'): ?>
                                                        <div style="margin-top: 10px;">
                                                            <?php if ($taskStatus['status'] == 'completed'): ?>
                                                               
                                                                <span class="task-completed-badge"
                                                                   style="
                                                                       display: inline-flex;
                                                                       align-items: center;
                                                                       gap: 7px;
                                                                       background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
                                                                       color: #155724;
                                                                       border: 2px solid #28a745;
                                                                       border-radius: 9px;
                                                                       padding: 8px 18px;
                                                                       font-size: 0.82rem;
                                                                       font-weight: 700;
                                                                       text-decoration: none;
                                                                       box-shadow: 0 2px 6px rgba(40,167,69,0.25);
                                                                   "
                                                                >
                                                                    <i class="fas fa-check-circle"></i> Completed
                                                                </span>
                                                            <?php else: ?>
                                                             
                                                                <a href="ojtentries.php?start_task=<?php echo (int)$taskId; ?>"
                                                                   class="task-action-btn"
                                                                   data-task-status="<?php echo $taskStatus['status']; ?>"
                                                                   style="
                                                                       display: inline-flex;
                                                                       align-items: center;
                                                                       gap: 7px;
                                                                       background: linear-gradient(135deg, #a7f3d0 0%, #6ee7b7 100%);
                                                                       color: #065f46;
                                                                       border: none;
                                                                       border-radius: 9px;
                                                                       padding: 8px 18px;
                                                                       font-size: 0.82rem;
                                                                       font-weight: 700;
                                                                       text-decoration: none;
                                                                       box-shadow: 0 2px 6px rgba(16,185,129,0.25);
                                                                       transition: all 0.2s ease;
                                                                   "
                                                                   onmouseover="this.style.background='linear-gradient(135deg,#6ee7b7 0%,#34d399 100%)';this.style.boxShadow='0 3px 10px rgba(16,185,129,0.35)'"
                                                                   onmouseout="this.style.background='linear-gradient(135deg,#a7f3d0 0%,#6ee7b7 100%)';this.style.boxShadow='0 2px 6px rgba(16,185,129,0.25)'"
                                                                >
                                                                    <i class="fas fa-<?php echo $taskStatus['status'] == 'in_progress' ? 'tasks' : 'play'; ?>"></i> 
                                                                    <?php echo $taskStatus['status'] == 'in_progress' ? 'Continue Task' : 'Start Task'; ?>
                                                                </a>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <p><strong>Action Required:</strong> Please accept or reject this task assignment.</p>
                                                <div class="task-response-actions">
                                                    <button class="btn-small btn-success accept-task-btn" 
                                                            data-task-id="<?php echo $taskId; ?>">
                                                        <i class="fas fa-check-circle"></i> Accept Task
                                                    </button>
                                                    <button class="btn-small btn-danger reject-task-btn" 
                                                            data-task-id="<?php echo $taskId; ?>">
                                                        <i class="fas fa-times-circle"></i> Reject Task
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="notification-actions">
                                            <button class="btn-small btn-primary view-task-btn" 
                                                    data-task-id="<?php echo $taskId; ?>">
                                                <i class="fas fa-eye"></i> View Task Details
                                            </button>
                                            <?php if (!$isRead): ?>
                                            <button class="btn-small btn-secondary mark-read-btn">
                                                <i class="fas fa-check"></i> Mark Read
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="notification-actions">
                                            <?php if (!$isRead): ?>
                                            <button class="btn-small btn-secondary mark-read-btn">
                                                <i class="fas fa-check"></i> Mark Read
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <button class="notification-delete" title="Delete notification">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        
        <div id="rejectionModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Reject Task Assignment</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <p>Please provide a reason for rejecting this task:</p>
                    <textarea id="rejectionReason" rows="4" placeholder="Enter your reason here..." style="width: 100%; padding: 10px; border-radius: 4px; border: 1px solid #ddd;"></textarea>
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" id="cancelRejection">Cancel</button>
                    <button class="btn-danger" id="confirmRejection">Submit Rejection</button>
                </div>
            </div>
        </div>
    </main>

    <script>
        
        document.addEventListener('DOMContentLoaded', function() {
            
            document.querySelectorAll('.mark-read-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const notificationItem = this.closest('.notification-item');
                    const notificationId = notificationItem.getAttribute('data-id');
                    
                    fetch('/api/mark-notification-read.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ notification_id: notificationId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            notificationItem.classList.remove('unread');
                            notificationItem.classList.add('read');
                            notificationItem.querySelector('.notification-badge')?.remove();
                            this.remove();
                            updateNotificationCount();
                        }
                    });
                });
            });
            
            document.getElementById('markAllReadBtn').addEventListener('click', function() {
                fetch('/api/mark-all-notifications-read.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.querySelectorAll('.notification-item').forEach(item => {
                            item.classList.remove('unread');
                            item.classList.add('read');
                            item.querySelector('.notification-badge')?.remove();
                            item.querySelector('.mark-read-btn')?.remove();
                        });
                        updateNotificationCount();
                        showToast('All notifications marked as read', 'success');
                    }
                });
            });
            
            // Filter notifications
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    const filter = this.getAttribute('data-filter');
                    const items = document.querySelectorAll('.notification-item');
                    
                    items.forEach(item => {
                        if (filter === 'all' || filter === item.getAttribute('data-type') || 
                            (filter === 'unread' && item.classList.contains('unread'))) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            });
            
           
            document.querySelectorAll('.view-task-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const taskId = this.getAttribute('data-task-id');
               
                    window.location.href = `ojtentries.php?view_task=${taskId}#assigned-tasks`;
                });
            });
            
          
            document.querySelectorAll('.notification-delete').forEach(btn => {
                btn.addEventListener('click', function() {
                    const notificationItem = this.closest('.notification-item');
                    const notificationId = notificationItem.getAttribute('data-id');
                    
                    if (confirm('Are you sure you want to delete this notification?')) {
                        fetch('/api/delete-notification.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({ notification_id: notificationId })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                notificationItem.style.animation = 'slideOut 0.3s ease';
                                setTimeout(() => {
                                    notificationItem.remove();
                                    if (document.querySelectorAll('.notification-item').length === 0) {
                                        location.reload();
                                    }
                                    updateNotificationCount();
                                }, 300);
                                showToast('Notification deleted', 'success');
                            }
                        });
                    }
                });
            });
            
          
            document.getElementById('refreshNotificationsBtn').addEventListener('click', function() {
                location.reload();
            });
            
       
            let currentTaskId = null;
            let currentAction = null;
            
           
            document.addEventListener('click', function(e) {
                if (e.target.closest('.accept-task-btn')) {
                    const btn = e.target.closest('.accept-task-btn');
                    currentTaskId = btn.getAttribute('data-task-id');
                    currentAction = 'accept';
                    handleTaskResponse(currentTaskId, 'accept');
                }
            });
            
         
            document.addEventListener('click', function(e) {
                if (e.target.closest('.reject-task-btn')) {
                    const btn = e.target.closest('.reject-task-btn');
                    currentTaskId = btn.getAttribute('data-task-id');
                    currentAction = 'reject';
                    
                  
                    document.getElementById('rejectionModal').classList.add('modal-open');
                    document.getElementById('rejectionReason').value = '';
                }
            });
            
          
            const modalCloseBtn = document.querySelector('.modal-close');
            if (modalCloseBtn) {
                modalCloseBtn.addEventListener('click', function() {
                    document.getElementById('rejectionModal').classList.remove('modal-open');
                });
            }
            
            const cancelRejectionBtn = document.getElementById('cancelRejection');
            if (cancelRejectionBtn) {
                cancelRejectionBtn.addEventListener('click', function() {
                    document.getElementById('rejectionModal').classList.remove('modal-open');
                });
            }
          
            const confirmRejectionBtn = document.getElementById('confirmRejection');
            if (confirmRejectionBtn) {
                confirmRejectionBtn.addEventListener('click', function() {
                    const reason = document.getElementById('rejectionReason').value.trim();
                    if (!reason) {
                        alert('Please provide a reason for rejecting the task.');
                        return;
                    }
                    
                    document.getElementById('rejectionModal').classList.remove('modal-open');
                    handleTaskResponse(currentTaskId, 'reject', reason);
                });
            }
            
        function handleTaskResponse(taskId, action, note = '') {
            const notificationItem = document.querySelector(`.notification-item[data-task-id="${taskId}"]`);
            const buttons = notificationItem.querySelectorAll('.accept-task-btn, .reject-task-btn');
            
          
            buttons.forEach(btn => {
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                btn.disabled = true;
            });
            
            const formData = new FormData();
            formData.append('task_id', taskId);
            formData.append('action', action);
            if (note) formData.append('note', note);
            
            fetch('/api/accept-task.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(`Task ${action}ed successfully`, 'success');
                    
                
                    notificationItem.classList.remove('unread');
                 
                    const responseSection = notificationItem.querySelector('.task-response-section');
                    if (responseSection) {
                        const status = action === 'accept' ? 'accepted' : 'rejected';
                        const now = new Date().toLocaleString('en-US', {
                            month: 'short',
                            day: 'numeric',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                        
                        responseSection.innerHTML = `
                            <div class="response-status ${status}">
                                <i class="fas fa-${action === 'accept' ? 'check' : 'times'}"></i>
                                Task ${status} on ${now}
                                ${note ? `<br><small>Note: ${note}</small>` : ''}
                            </div>
                            ${action === 'accept' ? `
                                <div style="margin-top: 10px;">
                                    <a href="ojtentries.php?start_task=${taskId}" 
                                       class="task-action-btn start-task-btn" 
                                       data-task-status="pending"
                                       style="display: inline-flex; align-items: center; gap: 7px; background: linear-gradient(135deg, #a7f3d0 0%, #6ee7b7 100%); color: #065f46; border: none; border-radius: 9px; padding: 8px 18px; font-size: 0.82rem; font-weight: 700; text-decoration: none; box-shadow: 0 2px 6px rgba(16,185,129,0.25); transition: all 0.2s ease;"
                                       onmouseover="this.style.background='linear-gradient(135deg,#6ee7b7 0%,#34d399 100%)';this.style.boxShadow='0 3px 10px rgba(16,185,129,0.35)'"
                                       onmouseout="this.style.background='linear-gradient(135deg,#a7f3d0 0%,#6ee7b7 100%)';this.style.boxShadow='0 2px 6px rgba(16,185,129,0.25)'">
                                        <i class="fas fa-play"></i> Start Task
                                    </a>
                                </div>
                            ` : ''}
                        `;
                    }
                    
                   
                    buttons.forEach(btn => btn.remove());
                    
                 
                    const notificationId = notificationItem.dataset.notificationId;
                    if (notificationId) {
                        fetch('/api/mark-notification-read.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                notification_id: parseInt(notificationId)
                            })
                        }).then(response => response.json())
                        .then(result => {
                            if (result.success) {
                              
                                const markReadBtn = notificationItem.querySelector('.mark-read-btn');
                                if (markReadBtn) {
                                    markReadBtn.remove();
                                }
                            }
                        });
                    }
                    
                  
                    updateNotificationCount();
                } else {
                    const errMsg = data.message + (data.line ? ` (line ${data.line})` : '');
                    showToast(errMsg, 'error');
                    console.error('Server error:', data);
                    buttons.forEach(btn => {
                        btn.innerHTML = `<i class="fas fa-${btn.classList.contains('accept-task-btn') ? 'check' : 'times'}"></i> ${btn.classList.contains('accept-task-btn') ? 'Accept' : 'Reject'} Task`;
                        btn.disabled = false;
                    });
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                showToast('Error: ' + error.message, 'error');
                buttons.forEach(btn => {
                    btn.innerHTML = `<i class="fas fa-${btn.classList.contains('accept-task-btn') ? 'check' : 'times'}"></i> ${btn.classList.contains('accept-task-btn') ? 'Accept' : 'Reject'} Task`;
                    btn.disabled = false;
                });
            });
        }
        
        
        function updateNotificationCount() {
            fetch('/api/get-notification-count.php')
            .then(response => response.json())
            .then(data => {
                const badge = document.querySelector('.notification-badge-global');
                if (badge) {
                    if (data.count > 0) {
                        badge.textContent = data.count;
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            });
        }
        
      
        function updateTaskStatuses() {
         
            const taskButtons = document.querySelectorAll('.task-action-btn[data-task-status]');
            if (taskButtons.length === 0) return;
            
            const taskIds = [];
            taskButtons.forEach(btn => {
                const notifItem = btn.closest('.notification-item');
                if (notifItem) {
                    const taskId = parseInt(notifItem.dataset.taskId);
                    if (taskId && !taskIds.includes(taskId)) {
                        taskIds.push(taskId);
                    }
                }
            });
            
            if (taskIds.length === 0) return;
            
          
            fetch('/api/check-task-status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ task_ids: taskIds })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.task_statuses) {
                  
                    Object.keys(data.task_statuses).forEach(taskId => {
                        const taskInfo = data.task_statuses[taskId];
                        const notifItem = document.querySelector(`.notification-item[data-task-id="${taskId}"]`);
                        
                        if (notifItem && taskInfo.accepted_status === 'accepted') {
                            const buttonContainer = notifItem.querySelector('.task-action-btn')?.parentElement;
                            if (!buttonContainer) return;
                            
                            if (taskInfo.status === 'completed') {
                             
                                buttonContainer.innerHTML = `
                                    <span class="task-completed-badge"
                                       style="display: inline-flex; align-items: center; gap: 7px; background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); color: #155724; border: 2px solid #28a745; border-radius: 9px; padding: 8px 18px; font-size: 0.82rem; font-weight: 700; box-shadow: 0 2px 6px rgba(40,167,69,0.25);">
                                        <i class="fas fa-check-circle"></i> Completed
                                    </span>
                                `;
                            } else {
                                
                                const button = buttonContainer.querySelector('.task-action-btn');
                                if (button) {
                                    const currentStatus = button.dataset.taskStatus;
                                    if (currentStatus !== taskInfo.status) {
                                        button.dataset.taskStatus = taskInfo.status;
                                        const icon = button.querySelector('i');
                                        const text = button.childNodes[button.childNodes.length - 1];
                                        
                                        if (taskInfo.status === 'in_progress') {
                                            icon.className = 'fas fa-tasks';
                                            text.textContent = ' Continue Task';
                                        } else {
                                            icon.className = 'fas fa-play';
                                            text.textContent = ' Start Task';
                                        }
                                    }
                                }
                            }
                        }
                    });
                }
            })
            .catch(error => {
                console.error('Error updating task statuses:', error);
            });
        }
       
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()">&times;</button>
            `;
            
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }
        
            updateNotificationCount();
          
            updateTaskStatuses();
            
            setInterval(updateTaskStatuses, 10000);
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>

<?php
function getTimeAgo($dateString) {
    $tz   = new DateTimeZone('Asia/Manila');
    $date = new DateTime($dateString, $tz);
    $now  = new DateTime('now', $tz);
    $interval = $date->diff($now);
    
    if ($interval->y > 0) return $interval->y . " year" . ($interval->y > 1 ? "s" : "") . " ago";
    if ($interval->m > 0) return $interval->m . " month" . ($interval->m > 1 ? "s" : "") . " ago";
    if ($interval->d > 0) return $interval->d . " day" . ($interval->d > 1 ? "s" : "") . " ago";
    if ($interval->h > 0) return $interval->h . " hour" . ($interval->h > 1 ? "s" : "") . " ago";
    if ($interval->i > 0) return $interval->i . " minute" . ($interval->i > 1 ? "s" : "") . " ago";
    return "Just now";
}
?>