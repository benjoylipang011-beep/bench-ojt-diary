<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/database.php';
requireAdmin();

$conn = getDBConnection();

// Initialize variables
$error = '';
$success = '';
$groupToEdit = null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $groupName = trim($_POST['group_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $color = $_POST['color'] ?? '#6366f1';
    $icon = $_POST['icon'] ?? 'users';
    $adminId = $_SESSION['user_id'];
    
    if ($action === 'create' || $action === 'update') {
        if (empty($groupName)) {
            $error = 'Group name is required';
        } else {
            if ($action === 'create') {
                // Check if group already exists
                $stmt = $conn->prepare("SELECT id FROM user_groups WHERE name = ?");
                $stmt->bind_param("s", $groupName);
                $stmt->execute();
                $stmt->store_result();
                
                if ($stmt->num_rows > 0) {
                    $error = 'A group with this name already exists';
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO user_groups (name, description, color, icon, created_by)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("ssssi", $groupName, $description, $color, $icon, $adminId);
                    
                    if ($stmt->execute()) {
                        $success = 'Group created successfully';
                        if (function_exists('log_activity')) {
                            log_activity('create_group', "Created user group: $groupName");
                        }
                    } else {
                        $error = 'Failed to create group: ' . $conn->error;
                    }
                }
                $stmt->close();
            } elseif ($action === 'update') {
                $groupId = intval($_POST['group_id']);
                $stmt = $conn->prepare("
                    UPDATE user_groups 
                    SET name = ?, description = ?, color = ?, icon = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->bind_param("ssssi", $groupName, $description, $color, $icon, $groupId);
                
                if ($stmt->execute()) {
                    $success = 'Group updated successfully';
                    if (function_exists('log_activity')) {
                        log_activity('update_group', "Updated user group: $groupName");
                    }
                } else {
                    $error = 'Failed to update group: ' . $conn->error;
                }
                $stmt->close();
            }
        }
    } elseif ($action === 'delete') {
        $groupId = intval($_POST['group_id']);
        
        // Get group name before deletion for logging
        $stmt = $conn->prepare("SELECT name FROM user_groups WHERE id = ?");
        $stmt->bind_param("i", $groupId);
        $stmt->execute();
        $result = $stmt->get_result();
        $group = $result->fetch_assoc();
        $groupName = $group['name'] ?? '';
        $stmt->close();
        
        // Delete group (cascade will delete members)
        $stmt = $conn->prepare("DELETE FROM user_groups WHERE id = ?");
        $stmt->bind_param("i", $groupId);
        
        if ($stmt->execute()) {
            $success = 'Group deleted successfully';
            if (function_exists('log_activity')) {
                log_activity('delete_group', "Deleted user group: $groupName");
            }
        } else {
            $error = 'Failed to delete group: ' . $conn->error;
        }
        $stmt->close();
    } elseif ($action === 'add_members' || $action === 'remove_member') {
        $groupId = intval($_POST['group_id']);
        
        if ($action === 'add_members') {
            $userIds = $_POST['user_ids'] ?? [];
            $addedCount = 0;
            
            foreach ($userIds as $userId) {
                $userId = intval($userId);
                if ($userId > 0) {
                    // Check if user is already in group
                    $checkStmt = $conn->prepare("SELECT id FROM user_group_members WHERE group_id = ? AND user_id = ?");
                    $checkStmt->bind_param("ii", $groupId, $userId);
                    $checkStmt->execute();
                    $checkStmt->store_result();
                    
                    if ($checkStmt->num_rows === 0) {
                        $insertStmt = $conn->prepare("
                            INSERT INTO user_group_members (group_id, user_id, added_by)
                            VALUES (?, ?, ?)
                        ");
                        $insertStmt->bind_param("iii", $groupId, $userId, $adminId);
                        if ($insertStmt->execute()) {
                            $addedCount++;
                        }
                        $insertStmt->close();
                    }
                    $checkStmt->close();
                }
            }
            
            if ($addedCount > 0) {
                $success = "Added $addedCount member(s) to the group";
            } else {
                $info = "No new members were added (they may already be in the group)";
            }
        } elseif ($action === 'remove_member') {
            $memberId = intval($_POST['member_id']);
            $stmt = $conn->prepare("DELETE FROM user_group_members WHERE id = ?");
            $stmt->bind_param("i", $memberId);
            
            if ($stmt->execute()) {
                $success = 'Member removed from group';
            } else {
                $error = 'Failed to remove member';
            }
            $stmt->close();
        }
    }
}

// Fetch all groups
$groups = [];
$stmt = $conn->prepare("
    SELECT g.*, 
           COUNT(gm.user_id) as member_count,
           a.name as created_by_name
    FROM user_groups g
    LEFT JOIN user_group_members gm ON g.id = gm.group_id
    LEFT JOIN admins a ON g.created_by = a.id
    GROUP BY g.id
    ORDER BY g.created_at DESC
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $groups[] = $row;
}
$stmt->close();

// Fetch all students for adding to groups
$students = [];
$stmt = $conn->prepare("
    SELECT id, name, email, student_id, company 
    FROM users 
    WHERE role = 'student' 
    ORDER BY name
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
$stmt->close();

// If editing, fetch group details
if (isset($_GET['edit'])) {
    $groupId = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM user_groups WHERE id = ?");
    $stmt->bind_param("i", $groupId);
    $stmt->execute();
    $result = $stmt->get_result();
    $groupToEdit = $result->fetch_assoc();
    $stmt->close();
}

// Fetch members for a specific group
$groupMembers = [];
if (isset($_GET['view_members'])) {
    $groupId = intval($_GET['view_members']);
    $stmt = $conn->prepare("
        SELECT gm.id, u.id as user_id, u.name, u.email, u.student_id, u.company
        FROM user_group_members gm
        INNER JOIN users u ON gm.user_id = u.id
        WHERE gm.group_id = ?
        ORDER BY u.name
    ");
    $stmt->bind_param("i", $groupId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $groupMembers[] = $row;
    }
    $stmt->close();
}

$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Groups - Bench OJT Journey</title>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* ===== RESET & BASE STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        /* ROOT VARIABLES */
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            
            --bg-primary: #ffffff;
            --bg-secondary: #f9fafb;
            --bg-tertiary: #f3f4f6;
            --bg-card: #ffffff;
            
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --text-tertiary: #9ca3af;
            
            --border-light: #e5e7eb;
            --border-medium: #d1d5db;
            
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
        }
        
        [data-theme="dark"] {
            --bg-primary: #111827;
            --bg-secondary: #1f2937;
            --bg-tertiary: #374151;
            --bg-card: #1f2937;
            
            --text-primary: #f9fafb;
            --text-secondary: #d1d5db;
            --text-tertiary: #9ca3af;
            
            --border-light: #374151;
            --border-medium: #4b5563;
        }
        
        /* GROUPS PAGE SPECIFIC STYLES - Scoped to avoid conflicts */
        .groups-page-wrapper {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-secondary);
            min-height: 100vh;
        }
        
        .groups-page-wrapper body {
            background: var(--bg-secondary);
        }
        
        /* Layout Container */
        .groups-admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Main Content */
        .groups-main-content {
            flex: 1;
            margin-left: 260px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }
        
        @media (max-width: 768px) {
            .groups-main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
        
        /* Page Header */
        .groups-page-header {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
        }
        
        .groups-header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .groups-page-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
        }
        
        .groups-page-subtitle {
            color: var(--text-secondary);
            margin-top: 0.5rem;
        }
        
        /* Alerts */
        .groups-alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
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
        
        .groups-alert-success {
            background: #d1fae5;
            border: 1px solid var(--success);
            color: #065f46;
        }
        
        .groups-alert-error {
            background: #fee2e2;
            border: 1px solid var(--danger);
            color: #991b1b;
        }
        
        /* Buttons */
        .groups-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 500;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        
        .groups-btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .groups-btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }
        
        .groups-btn-secondary {
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        .groups-btn-secondary:hover {
            background: var(--border-medium);
        }
        
        .groups-btn-success {
            background: var(--success);
            color: white;
        }
        
        .groups-btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .groups-btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.8125rem;
        }
        
        /* Group Form */
        .groups-form-card {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
        }
        
        .groups-form-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
        }
        
        .groups-form-group {
            margin-bottom: 1.25rem;
        }
        
        .groups-form-label {
            display: block;
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
        
        .groups-form-input,
        .groups-form-textarea {
            width: 100%;
            padding: 0.625rem 0.875rem;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            font-size: 0.875rem;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: all 0.2s ease;
        }
        
        .groups-form-input:focus,
        .groups-form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        /* Color Picker */
        .groups-color-picker {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        
        .groups-color-option {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-md);
            border: 2px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .groups-color-option:hover {
            transform: scale(1.1);
        }
        
        .groups-color-option.selected {
            border-color: var(--text-primary);
            box-shadow: 0 0 0 2px var(--bg-card);
        }
        
        /* Icon Picker */
        .groups-icon-picker {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(50px, 1fr));
            gap: 0.75rem;
        }
        
        .groups-icon-option {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.875rem;
            border: 2px solid var(--border-light);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.2s ease;
            background: var(--bg-primary);
        }
        
        .groups-icon-option:hover {
            border-color: var(--primary);
            background: var(--bg-secondary);
        }
        
        .groups-icon-option.selected {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.1);
        }
        
        /* Groups Grid */
        .groups-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        /* Group Card */
        .groups-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .groups-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }
        
        .groups-card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .groups-card-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .groups-card-info {
            flex: 1;
            min-width: 0;
        }
        
        .groups-card-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 1.125rem;
            margin-bottom: 0.25rem;
        }
        
        .groups-card-description {
            color: var(--text-secondary);
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }
        
        .groups-card-stats {
            display: flex;
            gap: 1.5rem;
            padding: 0.75rem 0;
            border-top: 1px solid var(--border-light);
            border-bottom: 1px solid var(--border-light);
            margin-bottom: 1rem;
        }
        
        .groups-card-stat {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .groups-card-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        /* Modals */
        .groups-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .groups-modal-content {
            background: var(--bg-card);
            border-radius: var(--radius-xl);
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-lg);
        }
        
        .groups-modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .groups-modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .groups-modal-body {
            padding: 1.5rem;
            overflow-y: auto;
            flex: 1;
        }
        
        /* Members List */
        .groups-members-checklist {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .groups-member-item {
            display: flex;
            align-items: center;
            padding: 0.875rem;
            background: var(--bg-secondary);
            border-radius: var(--radius-md);
            border: 1px solid var(--border-light);
        }
        
        .groups-member-checkbox {
            margin-right: 0.875rem;
        }
        
        .groups-member-info {
            flex: 1;
        }
        
        .groups-member-name {
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 0.125rem;
        }
        
        .groups-member-email {
            font-size: 0.8125rem;
            color: var(--text-secondary);
        }
        
        /* Empty State */
        .groups-empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-secondary);
        }
        
        .groups-empty-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 1rem;
            opacity: 0.3;
        }
    </style>
</head>
<body data-theme="<?php echo $user_theme; ?>">
    <div class="groups-page-wrapper">
        <div class="groups-admin-container">
            <?php include '../admin_sidebar.php'; ?>
            
            <main class="groups-main-content">
                <!-- Page Header -->
                <div class="groups-page-header">
                    <div class="groups-header-top">
                        <div>
                            <h1 class="groups-page-title">User Groups</h1>
                            <p class="groups-page-subtitle">Organize students into groups for better task management</p>
                        </div>
                        <button class="groups-btn groups-btn-primary" onclick="window.scrollTo({top: 0, behavior: 'smooth'})">
                            <i data-lucide="plus"></i>
                            Create Group
                        </button>
                    </div>
                </div>
                
                <!-- Alerts -->
                <?php if ($success): ?>
                    <div class="groups-alert groups-alert-success">
                        <i data-lucide="check-circle"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="groups-alert groups-alert-error">
                        <i data-lucide="alert-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <!-- Group Form -->
                <div class="groups-form-card">
                    <h2 class="groups-form-title">
                        <?php echo $groupToEdit ? 'Edit Group' : 'Create New Group'; ?>
                    </h2>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="<?php echo $groupToEdit ? 'update' : 'create'; ?>">
                        <?php if ($groupToEdit): ?>
                            <input type="hidden" name="group_id" value="<?php echo $groupToEdit['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="groups-form-group">
                            <label class="groups-form-label">Group Name *</label>
                            <input type="text" name="group_name" class="groups-form-input" 
                                   value="<?php echo $groupToEdit ? htmlspecialchars($groupToEdit['name']) : ''; ?>" 
                                   placeholder="Enter group name" required>
                        </div>
                        
                        <div class="groups-form-group">
                            <label class="groups-form-label">Description</label>
                            <textarea name="description" class="groups-form-textarea" rows="3" 
                                      placeholder="Enter group description"><?php echo $groupToEdit ? htmlspecialchars($groupToEdit['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="groups-form-group">
                            <label class="groups-form-label">Color</label>
                            <div class="groups-color-picker">
                                <?php 
                                $colors = ['#6366f1', '#8b5cf6', '#ec4899', '#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#06b6d4'];
                                $selectedColor = $groupToEdit ? $groupToEdit['color'] : '#6366f1';
                                foreach ($colors as $color): 
                                ?>
                                    <div class="groups-color-option <?php echo $selectedColor === $color ? 'selected' : ''; ?>" 
                                         style="background-color: <?php echo $color; ?>;"
                                         onclick="selectColor('<?php echo $color; ?>', this)"></div>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" name="color" id="selected_color" value="<?php echo $selectedColor; ?>">
                        </div>
                        
                        <div class="groups-form-group">
                            <label class="groups-form-label">Icon</label>
                            <div class="groups-icon-picker">
                                <?php 
                                $icons = ['users', 'users-2', 'user-check', 'shield', 'briefcase', 'graduation-cap', 'award', 'star'];
                                $selectedIcon = $groupToEdit ? $groupToEdit['icon'] : 'users';
                                foreach ($icons as $icon): 
                                ?>
                                    <div class="groups-icon-option <?php echo $selectedIcon === $icon ? 'selected' : ''; ?>"
                                         onclick="selectIcon('<?php echo $icon; ?>', this)">
                                        <i data-lucide="<?php echo $icon; ?>"></i>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" name="icon" id="selected_icon" value="<?php echo $selectedIcon; ?>">
                        </div>
                        
                        <div style="display: flex; gap: 0.75rem;">
                            <button type="submit" class="groups-btn groups-btn-primary">
                                <i data-lucide="save"></i>
                                <?php echo $groupToEdit ? 'Update Group' : 'Create Group'; ?>
                            </button>
                            <?php if ($groupToEdit): ?>
                                <a href="groups.php" class="groups-btn groups-btn-secondary">
                                    <i data-lucide="x"></i>
                                    Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- Groups List -->
                <div class="groups-grid">
                    <?php if (empty($groups)): ?>
                        <div class="groups-empty-state" style="grid-column: 1 / -1;">
                            <i data-lucide="users" class="groups-empty-icon"></i>
                            <p>No groups created yet. Create your first group to get started!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($groups as $group): ?>
                            <div class="groups-card">
                                <div class="groups-card-header">
                                    <div class="groups-card-icon" style="background-color: <?php echo htmlspecialchars($group['color']); ?>;">
                                        <i data-lucide="<?php echo htmlspecialchars($group['icon']); ?>" style="color: white;"></i>
                                    </div>
                                    <div class="groups-card-info">
                                        <div class="groups-card-name"><?php echo htmlspecialchars($group['name']); ?></div>
                                    </div>
                                </div>
                                
                                <p class="groups-card-description">
                                    <?php echo $group['description'] ? htmlspecialchars($group['description']) : 'No description'; ?>
                                </p>
                                
                                <div class="groups-card-stats">
                                    <div class="groups-card-stat">
                                        <i data-lucide="users"></i>
                                        <span><?php echo $group['member_count']; ?> members</span>
                                    </div>
                                    <div class="groups-card-stat">
                                        <i data-lucide="calendar"></i>
                                        <span><?php echo date('M d, Y', strtotime($group['created_at'])); ?></span>
                                    </div>
                                </div>
                                
                                <div class="groups-card-actions">
                                    <button class="groups-btn groups-btn-sm groups-btn-primary" 
                                            onclick="addMembers(<?php echo $group['id']; ?>, '<?php echo htmlspecialchars($group['name'], ENT_QUOTES); ?>')">
                                        <i data-lucide="user-plus"></i>
                                        Add Members
                                    </button>
                                    <button class="groups-btn groups-btn-sm groups-btn-secondary" 
                                            onclick="viewMembers(<?php echo $group['id']; ?>, '<?php echo htmlspecialchars($group['name'], ENT_QUOTES); ?>')">
                                        <i data-lucide="eye"></i>
                                        View
                                    </button>
                                    <a href="?edit=<?php echo $group['id']; ?>" class="groups-btn groups-btn-sm groups-btn-secondary">
                                        <i data-lucide="edit"></i>
                                        Edit
                                    </a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this group?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
                                        <button type="submit" class="groups-btn groups-btn-sm groups-btn-danger">
                                            <i data-lucide="trash-2"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Add Members Modal -->
                <div class="groups-modal" id="addMembersModal">
                    <div class="groups-modal-content">
                        <div class="groups-modal-header">
                            <h3 class="groups-modal-title" id="modalTitle">Add Members to Group</h3>
                            <button class="groups-btn groups-btn-sm groups-btn-secondary" onclick="closeModal()">
                                <i data-lucide="x"></i>
                            </button>
                        </div>
                        <div class="groups-modal-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="add_members">
                                <input type="hidden" name="group_id" id="modalGroupId">
                                
                                <div class="groups-members-checklist">
                                    <?php foreach ($students as $student): ?>
                                        <label class="groups-member-item">
                                            <input type="checkbox" name="user_ids[]" value="<?php echo $student['id']; ?>" 
                                                   class="groups-member-checkbox">
                                            <div class="groups-member-info">
                                                <div class="groups-member-name"><?php echo htmlspecialchars($student['name']); ?></div>
                                                <div class="groups-member-email"><?php echo htmlspecialchars($student['email']); ?></div>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div style="margin-top: 1.5rem; display: flex; gap: 0.75rem;">
                                    <button type="submit" class="groups-btn groups-btn-primary">
                                        <i data-lucide="user-plus"></i>
                                        Add Selected Members
                                    </button>
                                    <button type="button" class="groups-btn groups-btn-secondary" onclick="closeModal()">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- View Members Modal -->
                <div class="groups-modal" id="viewMembersModal">
                    <div class="groups-modal-content">
                        <div class="groups-modal-header">
                            <h3 class="groups-modal-title" id="viewModalTitle">Group Members</h3>
                            <button class="groups-btn groups-btn-sm groups-btn-secondary" onclick="closeViewModal()">
                                <i data-lucide="x"></i>
                            </button>
                        </div>
                        <div class="groups-modal-body">
                            <div id="membersListContainer">
                                <!-- Members will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        // Color picker functionality
        function selectColor(color, element) {
            document.querySelectorAll('.groups-color-option').forEach(option => {
                option.classList.remove('selected');
            });
            element.classList.add('selected');
            document.getElementById('selected_color').value = color;
        }
        
        // Icon picker functionality
        function selectIcon(icon, element) {
            document.querySelectorAll('.groups-icon-option').forEach(option => {
                option.classList.remove('selected');
            });
            element.classList.add('selected');
            document.getElementById('selected_icon').value = icon;
        }
        
        // Add Members Modal
        let currentGroupId = null;
        let currentGroupName = null;
        
        function addMembers(groupId, groupName) {
            currentGroupId = groupId;
            currentGroupName = groupName;
            
            document.getElementById('modalTitle').textContent = 'Add Members to: ' + groupName;
            document.getElementById('modalGroupId').value = groupId;
            document.getElementById('addMembersModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('addMembersModal').style.display = 'none';
            currentGroupId = null;
            currentGroupName = null;
        }
        
        // View Members Modal
        function viewMembers(groupId, groupName) {
            document.getElementById('viewModalTitle').textContent = groupName + ' - Members';
            window.location.href = `?view_members=${groupId}`;
        }
        
        function closeViewModal() {
            document.getElementById('viewMembersModal').style.display = 'none';
            if (window.history.replaceState) {
                const url = new URL(window.location);
                url.searchParams.delete('view_members');
                window.history.replaceState({}, '', url);
            }
        }
        
        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('groups-modal')) {
                closeModal();
                closeViewModal();
            }
        });
        
        // Display members if view_members parameter is set
        <?php if (isset($_GET['view_members']) && !empty($groupMembers)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const membersList = document.getElementById('membersListContainer');
                if (membersList) {
                    membersList.innerHTML = `
                        <div class="groups-members-checklist">
                            <?php foreach ($groupMembers as $member): ?>
                                <div class="groups-member-item">
                                    <div class="groups-member-info" style="flex: 1;">
                                        <div class="groups-member-name"><?php echo htmlspecialchars($member['name']); ?></div>
                                        <div class="groups-member-email"><?php echo htmlspecialchars($member['email']); ?></div>
                                    </div>
                                    <form method="POST" action="" style="display: inline;" 
                                          onsubmit="return confirm('Remove <?php echo htmlspecialchars(addslashes($member['name'])); ?> from group?');">
                                        <input type="hidden" name="action" value="remove_member">
                                        <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                                        <input type="hidden" name="group_id" value="<?php echo $_GET['view_members']; ?>">
                                        <button type="submit" class="groups-btn groups-btn-sm groups-btn-danger">
                                            <i data-lucide="user-x"></i>
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    `;
                    
                    document.getElementById('viewMembersModal').style.display = 'flex';
                    lucide.createIcons();
                }
            });
        <?php endif; ?>
        
        // Auto-close alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.groups-alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 500);
                }, 5000);
            });
        });
    </script>
</body>
</html>