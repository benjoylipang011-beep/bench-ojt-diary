<?php
// admin/all_users.php
require_once '../includes/session.php';
requireAdmin();

// ── AJAX: save ui pref (called by fetch from this same page) ─────────────────
if (isset($_POST['_ui_pref_save'])) {
    require_once '../config/database.php';
    header('Content-Type: application/json');
    $admin_id = isset($_SESSION['id']) ? intval($_SESSION['id']) : 0;
    if (!$admin_id) { echo json_encode(['success'=>false,'msg'=>'no session id']); exit; }
    $key = preg_replace('/[^a-z0-9_]/', '', $_POST['key'] ?? '');
    $val = $_POST['val'] ?? '';
    if (!$key) { echo json_encode(['success'=>false,'msg'=>'no key']); exit; }
    $c = getDBConnection();
    $s = $c->prepare("SELECT ui_prefs FROM admins WHERE id=?");
    $s->bind_param('i', $admin_id);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $prefs = ($row && $row['ui_prefs']) ? json_decode($row['ui_prefs'], true) : [];
    if (!is_array($prefs)) $prefs = [];
    $prefs[$key] = $val;
    $json = json_encode($prefs);
    $u = $c->prepare("UPDATE admins SET ui_prefs=? WHERE id=?");
    $u->bind_param('si', $json, $admin_id);
    $ok = $u->execute();
    $c->close();
    echo json_encode(['success'=>(bool)$ok, 'prefs'=>$prefs]);
    exit;
}
// ─────────────────────────────────────────────────────────────────────────────

$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';
$admin_id   = isset($_SESSION['id'])   ? intval($_SESSION['id']) : 0;

// Database connection
require_once '../config/database.php';
$conn = getDBConnection();

// Initialize variables
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$role = isset($_GET['role']) ? $_GET['role'] : 'admin';  // Changed default to 'admin'
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page; 

// Build query to get either admins or students
$query = "";
$count_query = "";
$params = [];
$types = '';

if ($role === 'admin') {
    // Get only admins
    $query = "
        SELECT id, name, email, NULL as student_id, 'admin' as role, created_at, profile_picture 
        FROM admins 
        WHERE 1=1";
    $count_query = "SELECT COUNT(*) as total FROM admins WHERE 1=1";
    
    if (!empty($search)) {
        $query .= " AND (name LIKE ? OR email LIKE ?)";
        $count_query .= " AND (name LIKE ? OR email LIKE ?)";
        $search_term = "%$search%";
        $params = array_merge($params, [$search_term, $search_term]);
        $types .= 'ss';
    }
    
} else {
    // Get only students (role = 'student')
    $query = "
        SELECT id, name, email, student_id, 'student' as role, created_at, profile_picture 
        FROM users 
        WHERE 1=1";
    $count_query = "SELECT COUNT(*) as total FROM users WHERE 1=1";
    
    if (!empty($search)) {
        $query .= " AND (name LIKE ? OR email LIKE ? OR student_id LIKE ?)";
        $count_query .= " AND (name LIKE ? OR email LIKE ? OR student_id LIKE ?)";
        $search_term = "%$search%";
        $params = array_merge($params, [$search_term, $search_term, $search_term]);
        $types .= 'sss';
    }
}

// Add ordering and pagination
$query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$limit_offset_params = [$per_page, $offset];
$limit_offset_types = 'ii';

// Execute count query
if ($types) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param($types, ...$params);
} else {
    $count_stmt = $conn->prepare($count_query);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_users = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_users / $per_page);

// Execute main query
$all_params = array_merge($params, $limit_offset_params);
$all_types = $types . $limit_offset_types;
$stmt = $conn->prepare($query);
if ($all_types) {
    $stmt->bind_param($all_types, ...$all_params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get stats - count both students and admins
$stats_stmt = $conn->prepare("
    SELECT 
        (SELECT COUNT(*) FROM users) + (SELECT COUNT(*) FROM admins) as total,
        (SELECT COUNT(*) FROM users) as students,
        (SELECT COUNT(*) FROM admins) as admins
");
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Read this admin's saved ui_prefs so PHP can inject correct state into JS (no flicker, works on all devices)
$att_ctrl_hidden = false;
if ($admin_id) {
    $ps = $conn->prepare("SELECT ui_prefs FROM admins WHERE id=?");
    $ps->bind_param('i', $admin_id);
    $ps->execute();
    $pr = $ps->get_result()->fetch_assoc();
    if ($pr && $pr['ui_prefs']) {
        $up = json_decode($pr['ui_prefs'], true);
        $att_ctrl_hidden = isset($up['att_ctrl_hidden']) && ($up['att_ctrl_hidden'] === 'true' || $up['att_ctrl_hidden'] === true);
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Users - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/admin-sidebar.css">
    <link rel="stylesheet" href="../assets/css/admin-main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    
    <style>
    body {
        font-family: 'Inter', sans-serif;
    }

    .users-container {
        padding: 2rem;
        max-width: 1600px;
        margin: 0 auto;
    }
    
    /* Welcome Section */
    .welcome-section {
        background: linear-gradient(135deg, #3dc46e 0%, #1d595f 100%);
        border-radius: 16px;
        padding: 2.5rem;
        margin-bottom: 2rem;
        color: white;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 10px 30px rgba(99, 102, 241, 0.2);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .welcome-section:hover {
        transform: translateY(-2px);
        box-shadow: 0 15px 40px rgba(99, 102, 241, 0.3);
    }
    
    .welcome-content h1 {
        font-size: 2rem;
        font-weight: 700;
        margin: 0 0 0.5rem 0;
    }
    
    .welcome-content p {
        font-size: 1rem;
        opacity: 0.9;
        margin: 0 0 1.5rem 0;
    }
    
    .welcome-stats {
        display: flex;
        gap: 2rem;
        flex-wrap: wrap;
    }
    
    .stat-pill {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        background: rgba(255, 255, 255, 0.2);
        padding: 0.75rem 1.5rem;
        border-radius: 50px;
        font-weight: 500;
        backdrop-filter: blur(10px);
    }
    
    .stat-pill i {
        font-size: 1.25rem;
    }
    
    .welcome-actions {
        display: flex;
        gap: 1rem;
    }
    
    .btn-primary, .btn-secondary {
        padding: 0.875rem 1.5rem;
        border-radius: 8px;
        border: none;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
    }
    
    .btn-primary {
        background: rgba(255, 255, 255, 0.25);
        color: white;
        backdrop-filter: blur(10px);
    }
    
    .btn-primary:hover {
        background: rgba(255, 255, 255, 0.35);
        transform: translateY(-2px);
    }
    
    .btn-secondary {
        background: transparent;
        color: white;
        border: 2px solid rgba(255, 255, 255, 0.3);
    }
    
    .btn-secondary:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: rgba(255, 255, 255, 0.5);
    }
    
    /* Filters Card */
    .filters-card {
        background: var(--bg-card);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }
    
    .filters-form {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
    }
    
    .filter-group {
        flex: 1;
        min-width: 200px;
    }
    
    .filter-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: var(--text-secondary);
        font-size: 0.875rem;
    }
    
    .filter-input, .filter-select {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 1px solid var(--border-light);
        border-radius: 8px;
        background: var(--bg-primary);
        color: var(--text-primary);
        font-size: 0.9375rem;
        transition: all 0.2s ease;
    }
    
    .filter-input:focus, .filter-select:focus {
        outline: none;
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }
    
    .filter-actions {
        display: flex;
        gap: 0.5rem;
        align-items: flex-end;
    }
    
    /* Table Styles */
    .table-container {
        background: var(--bg-card);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }
    
    .users-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .users-table thead {
        background: var(--bg-secondary);
    }
    
    .users-table th {
        padding: 1rem;
        text-align: left;
        font-weight: 600;
        color: var(--text-secondary);
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .users-table tbody tr {
        border-bottom: 1px solid var(--border-light);
        transition: background 0.2s ease;
    }
    
    .users-table tbody tr:hover {
        background: var(--bg-secondary);
    }
    
    .users-table td {
        padding: 1rem;
        color: var(--text-primary);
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
        object-fit: cover;
        background: linear-gradient(135deg, #3dc46e 0%, #1d595f 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 0.875rem;
    }
    
    .user-details {
        display: flex;
        flex-direction: column;
    }
    
    .user-name {
        font-weight: 500;
        color: var(--text-primary);
    }
    
    .user-email {
        font-size: 0.875rem;
        color: var(--text-secondary);
    }
    
    .role-badge {
        display: inline-block;
        padding: 0.375rem 0.875rem;
        border-radius: 50px;
        font-size: 0.8125rem;
        font-weight: 500;
    }
    
    .role-badge.student {
        background: rgba(34, 197, 94, 0.1);
        color: #16a34a;
    }
    
    .role-badge.admin {
        background: rgba(99, 102, 241, 0.1);
        color: #908e2b;
    }
    
    .action-btn {
        padding: 0.5rem;
        border: none;
        background: transparent;
        cursor: pointer;
        border-radius: 6px;
        transition: all 0.2s ease;
        color: var(--text-secondary);
    }
    
    .action-btn:hover {
        background: var(--bg-tertiary);
        color: var(--text-primary);
    }
    
    .action-btn.view-btn {
        color: #6366f1;
    }
    
    .action-btn.view-btn:hover {
        background: rgba(99, 102, 241, 0.1);
        color: #6366f1;
    }
    
    .action-btn.delete {
        color: #ef4444;
    }
    
    .action-btn.delete:hover {
        background: rgba(239, 68, 68, 0.1);
    }
    
    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.5rem;
        padding: 1.5rem;
        background: var(--bg-card);
        border-radius: 12px;
        margin-top: 1.5rem;
    }
    
    .page-btn {
        padding: 0.5rem 0.75rem;
        border: 1px solid var(--border-light);
        background: var(--bg-primary);
        color: var(--text-primary);
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s ease;
        min-width: 40px;
        text-align: center;
    }
    
    .page-btn:hover {
        background: var(--bg-secondary);
        border-color: #6366f1;
    }
    
    .page-btn.active {
        background: #6366f1;
        color: white;
        border-color: #6366f1;
    }
    
    .page-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    
    /* Hide Student ID column when viewing only admins */
    .hide-student-id .student-id-column {
        display: none;
    }
    
    /* Checkbox styles */
    .checkbox-cell {
        width: 40px;
        text-align: center;
    }
    
    .user-checkbox {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: #6366f1;
    }
    
    /* Bulk actions bar */
    .bulk-actions-bar {
        position: fixed;
        bottom: 2rem;
        left: 50%;
        transform: translateX(-50%);
        background: var(--bg-card);
        border-radius: 12px;
        padding: 1rem 1.5rem;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        display: none;
        align-items: center;
        gap: 1rem;
        z-index: 1000;
        border: 1px solid var(--border-color);
    }
    
    .bulk-actions-bar.active {
        display: flex;
    }
    
    .selected-count {
        font-weight: 600;
        color: var(--text-primary);
        padding: 0.5rem 1rem;
        background: var(--bg-secondary);
        border-radius: 8px;
    }
    
    .bulk-action-btn {
        padding: 0.625rem 1.25rem;
        border-radius: 8px;
        border: none;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9375rem;
    }
    
    .bulk-action-btn.delete {
        background: #ef4444;
        color: white;
    }
    
    .bulk-action-btn.delete:hover {
        background: #dc2626;
        transform: translateY(-1px);
    }
    
    .bulk-action-btn.cancel {
        background: var(--bg-secondary);
        color: var(--text-primary);
    }
    
    .bulk-action-btn.cancel:hover {
        background: var(--bg-tertiary);
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: var(--text-secondary);
    }
    
    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.3;
    }
    
    .empty-state h3 {
        font-size: 1.25rem;
        margin-bottom: 0.5rem;
        color: var(--text-primary);
    }
    
    /* Alert Messages */
    .alert {
        padding: 1rem 1.25rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-weight: 500;
        animation: slideIn 0.3s ease;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .alert i {
        font-size: 1.25rem;
    }
    
    .alert-success {
        background: rgba(34, 197, 94, 0.1);
        color: #16a34a;
        border: 1px solid rgba(34, 197, 94, 0.2);
    }
    
    .alert-error {
        background: rgba(239, 68, 68, 0.1);
        color: #dc2626;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }
    
    .alert-warning {
        background: rgba(251, 191, 36, 0.1);
        color: #d97706;
        border: 1px solid rgba(251, 191, 36, 0.2);
    }
    
    /* Modal Styles - Enhanced Modern Design */
    .modal {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 254, 254, 0.75);
        backdrop-filter: blur(8px);
        animation: fadeIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    @keyframes fadeIn {
        from { 
            opacity: 0;
            backdrop-filter: blur(0px);
        }
        to { 
            opacity: 1;
            backdrop-filter: blur(8px);
        }
    }
    
    .modal.active {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    
    .modal-content {
        background: var(--bg-primary);
        border-radius: 24px;
        width: 100%;
        max-width: 900px;
        max-height: 90vh;
        overflow: hidden;
        box-shadow: 0 25px 80px rgba(0, 0, 0, 0.4), 
                    0 0 1px rgba(0, 0, 0, 0.1);
        animation: modalSlideScale 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        display: flex;
        flex-direction: column;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    @keyframes modalSlideScale {
        from {
            transform: translateY(30px) scale(0.95);
            opacity: 0;
        }
        to {
            transform: translateY(0) scale(1);
            opacity: 1;
        }
    }
    
    .modal-header {
        padding: 0;
        border: none;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(135deg, #417d50 0%, #80aa34 50%, #415870 100%);
        color: white;
        position: relative;
        overflow: hidden;
        min-height: 80px;
    }
    
    .modal-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.05)" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,144C960,149,1056,139,1152,128C1248,117,1344,107,1392,101.3L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') bottom/cover no-repeat;
        pointer-events: none;
    }
    
    .modal-header h2 {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 700;
        padding: 1.75rem 2rem;
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .modal-header h2 i {
        font-size: 1.25rem;
        opacity: 0.9;
    }
    
    .modal-close {
        background: rgba(255, 255, 255, 0.15);
        border: 2px solid rgba(255, 255, 255, 0.2);
        color: white;
        width: 40px;
        height: 40px;
        border-radius: 12px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        font-size: 1.125rem;
        margin-right: 1.75rem;
        position: relative;
        z-index: 1;
    }
    
    .modal-close:hover {
        background: rgba(255, 255, 255, 0.25);
        border-color: rgba(255, 255, 255, 0.4);
        transform: rotate(90deg) scale(1.1);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }
    
    .modal-close:active {
        transform: rotate(90deg) scale(0.95);
    }
    
    .modal-body {
        padding: 2rem;
        overflow-y: auto;
        flex: 1;
        background: var(--bg-primary);
    }
    
    .modal-body::-webkit-scrollbar {
        width: 8px;
    }
    
    .modal-body::-webkit-scrollbar-track {
        background: var(--bg-secondary);
        border-radius: 10px;
    }
    
    .modal-body::-webkit-scrollbar-thumb {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 10px;
    }
    
    .modal-body::-webkit-scrollbar-thumb:hover {
        background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    }
    
    .modal-loading {
        text-align: center;
        padding: 4rem 2rem;
        color: var(--text-secondary);
    }
    
    [data-theme="dark"] .modal-loading {
        color: rgba(255, 255, 255, 0.8);
    }
    
    .modal-loading i {
        font-size: 3.5rem;
        margin-bottom: 1.5rem;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    [data-theme="dark"] .modal-loading i {
        background: linear-gradient(135deg, #a5b4fc 0%, #c4b5fd 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .modal-loading p {
        margin: 0;
        font-size: 1.125rem;
        font-weight: 500;
    }
    
    [data-theme="dark"] .modal-loading p {
        color: rgba(255, 255, 255, 0.9);
    }
    
    .user-details-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.25rem;
    }
    
    .detail-card {
        background: var(--bg-secondary);
        padding: 1.5rem;
        border-radius: 16px;
        border: 1px solid var(--border-light);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    
    [data-theme="dark"] .detail-card {
        background: rgba(55, 65, 81, 0.6);
        border-color: rgba(75, 85, 99, 0.5);
    }
    
    .detail-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transform: scaleY(0);
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    [data-theme="dark"] .detail-card::before {
        background: linear-gradient(135deg, #818cf8 0%, #a78bfa 100%);
    }
    
    .detail-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12);
        border-color: rgba(102, 126, 234, 0.3);
    }
    
    [data-theme="dark"] .detail-card:hover {
        background: rgba(55, 65, 81, 0.8);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.4);
        border-color: rgba(129, 140, 248, 0.4);
    }
    
    .detail-card:hover::before {
        transform: scaleY(1);
    }
    
    .detail-card.full-width {
        grid-column: 1 / -1;
    }
    
    .detail-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: rgba(156, 163, 175, 0.9);
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 0.75rem;
        display: flex;
        align-items: center;
        gap: 0.625rem;
    }
    
    [data-theme="dark"] .detail-label {
        color: rgba(255, 255, 255, 0.7);
    }
    
    .detail-label i {
        width: 18px;
        height: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        font-size: 0.875rem;
    }
    
    [data-theme="dark"] .detail-label i {
        background: linear-gradient(135deg, #a5b4fc 0%, #c4b5fd 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .detail-value {
        font-size: 1.0625rem;
        color: var(--text-primary);
        font-weight: 600;
        line-height: 1.5;
    }
    
    [data-theme="dark"] .detail-value {
        color: rgba(255, 255, 255, 0.95);
    }
    
    .detail-value.empty {
        color: var(--text-secondary);
        font-style: italic;
        font-weight: 400;
    }
    
    [data-theme="dark"] .detail-value.empty {
        color: rgba(255, 255, 255, 0.5);
    }
    
    .user-profile-header {
        text-align: center;
        padding: 3rem 2rem 2.5rem;
        background:linear-gradient(135deg, #3dc46e 0%, #1d595f 100%);
        border-radius: 20px;
        margin-bottom: 1.5rem;
        color: white;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
    }
    
    .user-profile-header::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: shimmer 3s linear infinite;
    }
    
    @keyframes shimmer {
        0% { transform: translate(-50%, -50%) rotate(0deg); }
        100% { transform: translate(-50%, -50%) rotate(360deg); }
    }
    
    .user-profile-avatar {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        margin: 0 auto 1.25rem;
        border: 5px solid rgba(255, 255, 255, 0.3);
        background: rgba(255, 255, 255, 0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        font-weight: 700;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2),
                    inset 0 0 20px rgba(255, 255, 255, 0.1);
        position: relative;
        z-index: 1;
        transition: all 0.3s ease;
    }
    
    .user-profile-header:hover .user-profile-avatar {
        transform: scale(1.05);
        border-color: rgba(255, 255, 255, 0.5);
    }
    
    .user-profile-name {
        font-size: 2rem;
        font-weight: 800;
        margin: 0 0 0.5rem 0;
        position: relative;
        z-index: 1;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
    }
    
    .user-profile-email {
        font-size: 1.0625rem;
        opacity: 0.95;
        margin: 0;
        position: relative;
        z-index: 1;
        font-weight: 500;
    }
    
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1.25rem;
        border-radius: 50px;
        font-size: 0.875rem;
        font-weight: 600;
        margin-top: 1rem;
        position: relative;
        z-index: 1;
        backdrop-filter: blur(10px);
        border: 2px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .status-badge.active {
        background: rgba(34, 197, 94, 0.25);
        color: #fff;
    }
    
    .status-badge.inactive {
        background: rgba(239, 68, 68, 0.25);
        color: #fff;
    }
    
    .status-badge i {
        font-size: 1rem;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .users-container {
            padding: 1rem;
        }
        
        .welcome-section {
            flex-direction: column;
            text-align: center;
            padding: 1.5rem;
        }
        
        .welcome-actions {
            width: 100%;
            flex-direction: column;
        }
        
        .btn-primary, .btn-secondary {
            width: 100%;
            justify-content: center;
        }
        
        .filters-form {
            flex-direction: column;
        }
        
        .filter-group {
            width: 100%;
        }
        
        .filter-actions {
            width: 100%;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .users-table {
            min-width: 600px;
        }
        
        .bulk-actions-bar {
            bottom: 1rem;
            left: 1rem;
            right: 1rem;
            transform: none;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .bulk-action-btn {
            width: 100%;
            justify-content: center;
        }
    }
    </style>
</head>
<body>
    <!-- Include Admin Sidebar -->
    <?php include 'admin_sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="users-container">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="welcome-content">
                    <h1>👥 All Users</h1>
                    <p>Manage and monitor all users in the system</p>
                    <div class="welcome-stats">
                        <div class="stat-pill">
                            <i class="fas fa-users"></i>
                            <span><?php echo number_format($stats['total']); ?> Total Users</span>
                        </div>
                        <div class="stat-pill">
                            <i class="fas fa-graduation-cap"></i>
                            <span><?php echo number_format($stats['students']); ?> Students</span>
                        </div>
                        <div class="stat-pill">
                            <i class="fas fa-user-shield"></i>
                            <span><?php echo number_format($stats['admins']); ?> Admins</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($_SESSION['success']); ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($_SESSION['error']); ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['warning'])): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($_SESSION['warning']); ?>
                    <?php unset($_SESSION['warning']); ?>
                </div>
            <?php endif; ?>

            <!-- Filters Card -->
            <div class="filters-card">
                <form id="filtersForm" class="filters-form" method="GET">
                    <div class="filter-group">
                        <label for="search">
                            <i class="fas fa-search"></i> Search
                        </label>
                        <input 
                            type="text" 
                            id="search" 
                            name="search" 
                            class="filter-input" 
                            placeholder="Search by name, email, or student ID..."
                            value="<?php echo htmlspecialchars($search); ?>"
                        >
                    </div>
                    
                    <div class="filter-group">
                        <label for="role">
                            <i class="fas fa-filter"></i> Show
                        </label>
                        <select id="role" name="role" class="filter-select">
                            <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admins</option>
                            <option value="student" <?php echo $role === 'student' ? 'selected' : ''; ?>>Students</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Users Table -->
            <div class="table-container">
                <?php if (count($users) > 0): ?>
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th class="checkbox-cell">
                                    <input type="checkbox" id="selectAll" class="user-checkbox" title="Select All">
                                </th>
                                <th>User</th>
                                <th class="student-id-column">Student ID</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="checkbox-cell">
                                        <input type="checkbox" class="user-checkbox select-user" 
                                               data-user-id="<?php echo $user['id']; ?>" 
                                               data-user-name="<?php echo htmlspecialchars($user['name']); ?>"
                                               data-user-role="<?php echo $user['role']; ?>">
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <?php if (!empty($user['profile_picture'])): ?>
                                                <img src="../<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                                                     alt="<?php echo htmlspecialchars($user['name']); ?>" 
                                                     class="user-avatar">
                                            <?php else: ?>
                                                <div class="user-avatar">
                                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="user-details">
                                                <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                                <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="student-id-column">
                                        <?php echo $user['role'] === 'student' ? htmlspecialchars($user['student_id']) : '<span style="color: var(--text-secondary);">N/A</span>'; ?>
                                    </td>
                                    <td>
                                        <span class="role-badge <?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <button class="action-btn view-btn" onclick="viewUser(<?php echo $user['id']; ?>, '<?php echo $user['role']; ?>', '<?php echo addslashes($user['name']); ?>', '<?php echo addslashes($user['email']); ?>')" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="action-btn delete" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['name']); ?>', '<?php echo $user['role']; ?>')" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-users-slash"></i>
                        <h3>No Users Found</h3>
                        <p>Try adjusting your filters or search terms</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role); ?>" class="page-btn">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role); ?>" 
                           class="page-btn <?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role); ?>" class="page-btn">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Bulk Actions Bar -->
        <div class="bulk-actions-bar" id="bulkActionsBar">
            <span class="selected-count">
                <span id="selectedCount">0</span> selected
            </span>
            <button class="bulk-action-btn delete" onclick="bulkDeleteUsers()">
                <i class="fas fa-trash"></i>
                Delete Selected
            </button>
            <button class="bulk-action-btn cancel" onclick="clearSelection()">
                <i class="fas fa-times"></i>
                Cancel
            </button>
        </div>
    </div>

    <!-- User Details Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle" style="cursor:default;user-select:none;">
                    <i class="fas fa-user-circle"></i>
                    <span>User Details</span>
                </h2>
                <button class="modal-close" onclick="closeUserModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="modalLoadingSpinner" class="modal-loading">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Loading user details...</p>
                </div>
                <div id="modalUserDetails" class="user-details-grid" style="display: none;">
                    <!-- Content will be loaded dynamically -->
                </div>
            </div>
        </div>
    </div>

    <style>
    .att-input {
        width: 100%; padding: 0.65rem 0.85rem;
        border: 1.5px solid var(--border-light); border-radius: 8px;
        background: var(--bg-secondary); color: var(--text-primary);
        font-size: 0.9375rem; box-sizing: border-box; transition: border-color 0.2s;
    }
    .att-input:focus { outline: none; border-color: #3dc46e; box-shadow: 0 0 0 3px rgba(61,196,110,0.15); }
    .att-input:disabled { opacity: 0.4; cursor: not-allowed; }
    .att-time-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
    .att-section {
        border-radius: 10px; padding: 1rem; margin-bottom: 1rem;
        border: 1px solid;
    }
    .att-section.checkin  { background: rgba(29,89,95,0.07); border-color: rgba(61,196,110,0.3); }
    .att-section.checkout { background: rgba(61,196,110,0.06); border-color: rgba(29,89,95,0.25); }
    .att-section.disabled-section { opacity: 0.35; pointer-events: none; }
    .att-section-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; }
    .att-section-title { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; margin: 0; display: flex; align-items: center; gap: 0.4rem; }
    .att-section-title.ci { color: #1d595f; }
    .att-section-title.co { color: #3dc46e; }
    .att-field-label { display: block; font-size: 0.75rem; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.35rem; }
    .att-clear-btn { font-size: 0.72rem; color: #ef4444; background: none; border: none; cursor: pointer; font-weight: 600; padding: 0.2rem 0.5rem; border-radius: 4px; }
    .att-clear-btn:hover { background: rgba(239,68,68,0.1); }
    .att-absent-notice {
        display: none; margin-bottom: 1rem; padding: 0.75rem 1rem;
        background: rgba(239,68,68,0.08); border: 1px solid rgba(239,68,68,0.2);
        border-radius: 8px; color: #dc2626; font-size: 0.85rem; font-weight: 500;
        align-items: center; gap: 0.5rem;
    }
    </style>

    <!-- Edit Attendance Modal -->
    <div id="editAttendanceModal" class="modal" style="z-index:10000;">
        <div class="modal-content" style="max-width:500px;">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i><span>Edit Attendance Record</span></h2>
                <button class="modal-close" onclick="closeEditAttendanceModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" style="padding:1.5rem;">
                <input type="hidden" id="editAttendanceId">

                <!-- Status first so it controls time fields -->
                <div style="margin-bottom:1rem;">
                    <label class="att-field-label"><i class="fas fa-tag"></i> Status</label>
                    <select id="editStatus" class="att-input" onchange="handleEditStatusChange()">
                        <option value="present">✅ Present</option>
                        <option value="late">⏰ Late</option>
                        <option value="absent">❌ Absent</option>
                        <option value="excused">📋 Excused</option>
                        <option value="holiday">🎉 Holiday</option>
                        <option value="suspended">🚫 Suspended</option>
                    </select>
                </div>

                <!-- Absent/Excused notice -->
                <div id="editAbsentNotice" class="att-absent-notice">
                    <i class="fas fa-info-circle"></i>
                    <span id="editAbsentNoticeText">Absent / Holiday days don't need check-in or check-out times — only the date is required.</span>
                </div>

                <!-- Check In section -->
                <div class="att-section checkin" id="editCheckInSection">
                    <div class="att-section-head">
                        <p class="att-section-title ci"><i class="fas fa-sign-in-alt"></i> Check In</p>
                    </div>
                    <div class="att-time-grid">
                        <div>
                            <label class="att-field-label">Date</label>
                            <input type="date" id="editCheckInDate" class="att-input">
                        </div>
                        <div id="editCheckInTimeWrap">
                            <label class="att-field-label">Time</label>
                            <input type="time" id="editCheckInTime" class="att-input">
                        </div>
                    </div>
                </div>

                <!-- Lunch Check-out section -->
                <div class="att-section checkout" id="editLunchOutSection">
                    <div class="att-section-head">
                        <p class="att-section-title co"><i class="fas fa-coffee"></i> Lunch Check-out <span style="font-weight:400;color:#9ca3af;font-size:0.7rem;margin-left:0.25rem;">(optional)</span></p>
                        <button type="button" class="att-clear-btn" onclick="clearField('editLunchOutDate','editLunchOutTime')">✕ Clear</button>
                    </div>
                    <div class="att-time-grid">
                        <div>
                            <label class="att-field-label">Date</label>
                            <input type="date" id="editLunchOutDate" class="att-input">
                        </div>
                        <div>
                            <label class="att-field-label">Time</label>
                            <input type="time" id="editLunchOutTime" class="att-input">
                        </div>
                    </div>
                </div>

                <!-- Lunch Check-in section -->
                <div class="att-section checkin" id="editLunchInSection">
                    <div class="att-section-head">
                        <p class="att-section-title ci"><i class="fas fa-sun"></i> Lunch Check-in <span style="font-weight:400;color:#9ca3af;font-size:0.7rem;margin-left:0.25rem;">(optional)</span></p>
                        <button type="button" class="att-clear-btn" onclick="clearField('editLunchInDate','editLunchInTime')">✕ Clear</button>
                    </div>
                    <div class="att-time-grid">
                        <div>
                            <label class="att-field-label">Date</label>
                            <input type="date" id="editLunchInDate" class="att-input">
                        </div>
                        <div>
                            <label class="att-field-label">Time</label>
                            <input type="time" id="editLunchInTime" class="att-input">
                        </div>
                    </div>
                </div>

                <!-- PM Check Out section -->
                <div class="att-section checkout" id="editCheckOutSection">
                    <div class="att-section-head">
                        <p class="att-section-title co"><i class="fas fa-sign-out-alt"></i> PM Check-out <span style="font-weight:400;color:#9ca3af;font-size:0.7rem;margin-left:0.25rem;">(optional)</span></p>
                        <button type="button" class="att-clear-btn" onclick="clearEditCheckOut()">✕ Clear</button>
                    </div>
                    <div class="att-time-grid">
                        <div>
                            <label class="att-field-label">Date</label>
                            <input type="date" id="editCheckOutDate" class="att-input">
                        </div>
                        <div>
                            <label class="att-field-label">Time</label>
                            <input type="time" id="editCheckOutTime" class="att-input">
                        </div>
                    </div>
                </div>

                <div id="editAttendanceMsg" style="display:none;padding:0.65rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem;font-weight:500;"></div>
                <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                    <button type="button" onclick="closeEditAttendanceModal()" style="padding:0.65rem 1.25rem;border:1px solid var(--border-light);background:var(--bg-secondary);color:var(--text-primary);border-radius:8px;font-weight:500;cursor:pointer;">Cancel</button>
                    <button type="button" onclick="saveEditAttendance()" id="editSaveBtn" style="padding:0.65rem 1.25rem;background:linear-gradient(135deg,#1d595f,#3dc46e);color:white;border:none;border-radius:8px;font-weight:600;cursor:pointer;"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Attendance Modal -->
    <div id="addAttendanceModal" class="modal" style="z-index:10000;">
        <div class="modal-content" style="max-width:500px;">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i><span>Add Attendance Record</span></h2>
                <button class="modal-close" onclick="closeAddAttendanceModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" style="padding:1.5rem;">
                <input type="hidden" id="addAttendanceUserId">

                <!-- Status first -->
                <div style="margin-bottom:1rem;">
                    <label class="att-field-label"><i class="fas fa-tag"></i> Status</label>
                    <select id="addStatus" class="att-input" onchange="handleAddStatusChange()">
                        <option value="present">✅ Present</option>
                        <option value="late">⏰ Late</option>
                        <option value="absent">❌ Absent</option>
                        <option value="excused">📋 Excused</option>
                        <option value="holiday">🎉 Holiday</option>
                        <option value="suspended">🚫 Suspended</option>
                    </select>
                </div>

                <!-- Absent/Excused notice -->
                <div id="addAbsentNotice" class="att-absent-notice">
                    <i class="fas fa-info-circle"></i>
                    <span id="addAbsentNoticeText">Absent / Holiday days don't need check-in or check-out times — only the date is required.</span>
                </div>

                <!-- Check In section -->
                <div class="att-section checkin" id="addCheckInSection">
                    <div class="att-section-head">
                        <p class="att-section-title ci"><i class="fas fa-sign-in-alt"></i> Check In</p>
                    </div>
                    <div class="att-time-grid">
                        <div>
                            <label class="att-field-label">Date</label>
                            <input type="date" id="addCheckInDate" class="att-input">
                        </div>
                        <div id="addCheckInTimeWrap">
                            <label class="att-field-label">Time</label>
                            <input type="time" id="addCheckInTime" class="att-input">
                        </div>
                    </div>
                </div>

                <!-- Lunch Check-out section -->
                <div class="att-section checkout" id="addLunchOutSection">
                    <div class="att-section-head">
                        <p class="att-section-title co"><i class="fas fa-coffee"></i> Lunch Check-out <span style="font-weight:400;color:#9ca3af;font-size:0.7rem;margin-left:0.25rem;">(optional)</span></p>
                        <button type="button" class="att-clear-btn" onclick="clearField('addLunchOutDate','addLunchOutTime')">✕ Clear</button>
                    </div>
                    <div class="att-time-grid">
                        <div>
                            <label class="att-field-label">Date</label>
                            <input type="date" id="addLunchOutDate" class="att-input">
                        </div>
                        <div>
                            <label class="att-field-label">Time</label>
                            <input type="time" id="addLunchOutTime" class="att-input">
                        </div>
                    </div>
                </div>

                <!-- Lunch Check-in section -->
                <div class="att-section checkin" id="addLunchInSection">
                    <div class="att-section-head">
                        <p class="att-section-title ci"><i class="fas fa-sun"></i> Lunch Check-in <span style="font-weight:400;color:#9ca3af;font-size:0.7rem;margin-left:0.25rem;">(optional)</span></p>
                        <button type="button" class="att-clear-btn" onclick="clearField('addLunchInDate','addLunchInTime')">✕ Clear</button>
                    </div>
                    <div class="att-time-grid">
                        <div>
                            <label class="att-field-label">Date</label>
                            <input type="date" id="addLunchInDate" class="att-input">
                        </div>
                        <div>
                            <label class="att-field-label">Time</label>
                            <input type="time" id="addLunchInTime" class="att-input">
                        </div>
                    </div>
                </div>

                <!-- PM Check-out section -->
                <div class="att-section checkout" id="addCheckOutSection">
                    <div class="att-section-head">
                        <p class="att-section-title co"><i class="fas fa-sign-out-alt"></i> PM Check-out <span style="font-weight:400;color:#9ca3af;font-size:0.7rem;margin-left:0.25rem;">(optional)</span></p>
                        <button type="button" class="att-clear-btn" onclick="clearAddCheckOut()">✕ Clear</button>
                    </div>
                    <div class="att-time-grid">
                        <div>
                            <label class="att-field-label">Date</label>
                            <input type="date" id="addCheckOutDate" class="att-input">
                        </div>
                        <div>
                            <label class="att-field-label">Time</label>
                            <input type="time" id="addCheckOutTime" class="att-input">
                        </div>
                    </div>
                </div>

                <div id="addAttendanceMsg" style="display:none;padding:0.65rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem;font-weight:500;"></div>
                <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                    <button type="button" onclick="closeAddAttendanceModal()" style="padding:0.65rem 1.25rem;border:1px solid var(--border-light);background:var(--bg-secondary);color:var(--text-primary);border-radius:8px;font-weight:500;cursor:pointer;">Cancel</button>
                    <button type="button" onclick="saveAddAttendance()" id="addSaveBtn" style="padding:0.65rem 1.25rem;background:#10b981;color:white;border:none;border-radius:8px;font-weight:600;cursor:pointer;"><i class="fas fa-plus"></i> Add Record</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Function to view user details in modal
    // Track which user is currently open in the modal
    let _modalUserId   = null;
    let _modalUserRole = null;

    // Re-fetch user data and re-render the whole modal content
    function refreshModalAttendance() {
        if (!_modalUserId || !_modalUserRole) return;
        const loadingSpinner = document.getElementById('modalLoadingSpinner');
        const userDetails    = document.getElementById('modalUserDetails');
        loadingSpinner.style.display = 'block';
        userDetails.style.display   = 'none';
        fetch('get_user_details.php?id=' + _modalUserId + '&role=' + _modalUserRole)
            .then(r => r.json())
            .then(data => {
                loadingSpinner.style.display = 'none';
                if (data.success) {
                    displayUserDetails(data.user, _modalUserRole);
                    userDetails.style.display = 'grid';
                }
            })
            .catch(() => { loadingSpinner.style.display = 'none'; userDetails.style.display = 'grid'; });
    }

    function viewUser(userId, role, userName, userEmail) {
        _modalUserId   = userId;
        _modalUserRole = role;
        const modal = document.getElementById('userModal');
        const modalTitle = document.getElementById('modalTitle');
        const loadingSpinner = document.getElementById('modalLoadingSpinner');
        const userDetails = document.getElementById('modalUserDetails');
        
        // Show modal
        modal.classList.add('active');
        
        // Update modal title with icon
        const icon = role === 'admin' ? 'fa-user-shield' : 'fa-user-graduate';
        const titleText = role === 'admin' ? 'Admin Details' : 'Student Details';
        modalTitle.innerHTML = '<i class="fas ' + icon + '"></i><span>' + titleText + '</span>';
        
        // Show loading state
        loadingSpinner.style.display = 'block';
        userDetails.style.display = 'none';
        
        // Fetch user details via AJAX
        fetch('get_user_details.php?id=' + userId + '&role=' + role)
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP error! status: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                loadingSpinner.style.display = 'none';
                
                if (data.success) {
                    displayUserDetails(data.user, role);
                    userDetails.style.display = 'grid';
                } else {
                    // Show detailed error message
                    let errorMsg = data.message || 'Failed to load user details';
                    if (data.file && data.line) {
                        errorMsg += '<br><small style="font-size: 0.875rem; opacity: 0.7;">Error in ' + data.file + ' at line ' + data.line + '</small>';
                    }
                    userDetails.innerHTML = '<div class="detail-card full-width" style="text-align: center; padding: 2rem;"><i class="fas fa-exclamation-circle" style="font-size: 3rem; color: #dc2626; margin-bottom: 1rem;"></i><p style="color: var(--text-secondary);">' + errorMsg + '</p></div>';
                    userDetails.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                loadingSpinner.style.display = 'none';
                userDetails.innerHTML = '<div class="detail-card full-width" style="text-align: center; padding: 2rem;"><i class="fas fa-exclamation-circle" style="font-size: 3rem; color: #dc2626; margin-bottom: 1rem;"></i><p style="color: var(--text-secondary);">Network error: ' + error.message + '</p><p style="font-size: 0.875rem; margin-top: 1rem; color: var(--text-secondary);">Check browser console for details</p></div>';
                userDetails.style.display = 'block';
            });
    }
    
    // Function to display user details in modal
    function displayUserDetails(user, role) {
        const userDetails = document.getElementById('modalUserDetails');
        
        let html = '';
        
        // Profile Header
        html += '<div class="detail-card full-width user-profile-header">';
        if (user.profile_picture) {
            html += '<img src="../' + user.profile_picture + '" alt="' + user.name + '" class="user-profile-avatar">';
        } else {
            html += '<div class="user-profile-avatar">' + user.name.charAt(0).toUpperCase() + '</div>';
        }
        html += '<h3 class="user-profile-name">' + user.name + '</h3>';
        html += '<p class="user-profile-email">' + user.email + '</p>';
        
        // Only show status badge for admins (students don't have is_active column)
        if (role === 'admin' && user.is_active !== undefined) {
            html += '<span class="status-badge ' + (user.is_active == 1 ? 'active' : 'inactive') + '">';
            html += user.is_active == 1 ? '<i class="fas fa-check-circle"></i> Active' : '<i class="fas fa-times-circle"></i> Inactive';
            html += '</span>';
        }
        html += '</div>';
        
        // Basic Information
        if (role === 'student' && user.student_id) {
            html += '<div class="detail-card">';
            html += '<div class="detail-label"><i class="fas fa-graduation-cap"></i> Student ID</div>';
            html += '<div class="detail-value">' + user.student_id + '</div>';
            html += '</div>';
        }
        
        html += '<div class="detail-card">';
        html += '<div class="detail-label"><i class="fas fa-user-tag"></i> Role</div>';
        html += '<div class="detail-value"><span class="role-badge ' + role + '">' + (role === 'admin' ? 'Admin' : 'Student') + '</span></div>';
        html += '</div>';
        
        if (role === 'admin' && user.is_super_admin !== undefined) {
            html += '<div class="detail-card">';
            html += '<div class="detail-label"><i class="fas fa-shield-alt"></i> Admin Type</div>';
            html += '<div class="detail-value">' + (user.is_super_admin == 1 ? 'Super Admin' : 'Regular Admin') + '</div>';
            html += '</div>';
        }
        
        // Contact Information
        if (user.phone) {
            html += '<div class="detail-card">';
            html += '<div class="detail-label"><i class="fas fa-phone"></i> Phone</div>';
            html += '<div class="detail-value">' + user.phone + '</div>';
            html += '</div>';
        }
        
        // Student-specific OJT Information
        if (role === 'student') {
            if (user.company) {
                html += '<div class="detail-card">';
                html += '<div class="detail-label"><i class="fas fa-building"></i> Company</div>';
                html += '<div class="detail-value">' + user.company + '</div>';
                html += '</div>';
            }
            
            if (user.position) {
                html += '<div class="detail-card">';
                html += '<div class="detail-label"><i class="fas fa-briefcase"></i> Position</div>';
                html += '<div class="detail-value">' + user.position + '</div>';
                html += '</div>';
            }
            
            if (user.supervisor) {
                html += '<div class="detail-card">';
                html += '<div class="detail-label"><i class="fas fa-user-tie"></i> Supervisor</div>';
                html += '<div class="detail-value">' + user.supervisor + '</div>';
                html += '</div>';
            }
            
            if (user.department) {
                html += '<div class="detail-card">';
                html += '<div class="detail-label"><i class="fas fa-sitemap"></i> Department</div>';
                html += '<div class="detail-value">' + user.department + '</div>';
                html += '</div>';
            }
            
            if (user.start_date) {
                html += '<div class="detail-card">';
                html += '<div class="detail-label"><i class="fas fa-calendar-check"></i> Start Date</div>';
                html += '<div class="detail-value">' + formatDate(user.start_date, false) + '</div>';
                html += '</div>';
            }
            
            if (user.end_date) {
                html += '<div class="detail-card">';
                html += '<div class="detail-label"><i class="fas fa-calendar-times"></i> End Date</div>';
                html += '<div class="detail-value">' + formatDate(user.end_date, false) + '</div>';
                html += '</div>';
            }
            
            // OJT Progress Section
            if (user.ojt_hours !== undefined) {
                const requiredHours = user.ojt_hours || 480;

                // Compute total logged hours from attendance records — this is the source of truth
                let attTotalMinutes = 0;
                if (user.attendance && user.attendance.length > 0) {
                    user.attendance.forEach(att => {
                        const ds = (att.status === 'absent' && att.notes === '__holiday__') ? 'holiday' : (att.status === 'absent' && att.notes === '__suspended__') ? 'suspended' : att.status;
                        if (att.check_in && att.check_out && ds !== 'absent' && ds !== 'holiday' && ds !== 'suspended') {
                            const diff = (new Date(att.check_out) - new Date(att.check_in)) / 60000;
                            if (diff > 0) attTotalMinutes += diff;
                        }
                    });
                }
                const attLoggedHours   = attTotalMinutes / 60;
                const attTotalHrs      = Math.floor(attLoggedHours);
                const attTotalMins     = Math.round(attTotalMinutes % 60);
                const attTotalLabel    = attTotalHrs + 'h' + (attTotalMins > 0 ? ' ' + attTotalMins + 'm' : '');

                // All dynamic values based on logged attendance
                const loggedPercentage  = Math.min(100, Math.round((attLoggedHours / requiredHours) * 100));
                const remainingLogged   = Math.max(0, requiredHours - attLoggedHours);
                const remHrs            = Math.floor(remainingLogged);
                const remMins           = Math.round((remainingLogged - remHrs) * 60);
                const remainingLabel    = remainingLogged <= 0 ? '0h' : remHrs + 'h' + (remMins > 0 ? ' ' + remMins + 'm' : '');

                // Progress bar color based on logged percentage
                let progressColor = '#f59e0b';
                if (loggedPercentage >= 75)      progressColor = '#10b981';
                else if (loggedPercentage >= 50) progressColor = '#3b82f6';

                // OJT Progress Card
                html += '<div class="detail-card full-width" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.05) 100%); border-left: 4px solid #10b981;">';
                html += '<div class="detail-label" style="color: #10b981; margin-bottom: 1rem;"><i class="fas fa-chart-line"></i> OJT COMPLETION PROGRESS</div>';
                html += '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 1rem; margin-bottom: 1rem;">';

                // COMPLETED — from logged attendance
                html += '<div style="text-align: center; padding: 0.75rem; background: rgba(16, 185, 129, 0.1); border-radius: 8px;">';
                html += '<div style="font-size: 0.75rem; color: #059669; font-weight: 600; margin-bottom: 0.25rem;">COMPLETED</div>';
                html += '<div style="font-size: 1.5rem; font-weight: 700; color: #10b981;">' + attTotalHrs + '<span style="font-size: 0.875rem; font-weight: 500;">h ' + (attTotalMins > 0 ? attTotalMins + 'm' : '') + '</span></div>';
                html += '</div>';

                // REQUIRED — from DB
                html += '<div style="text-align: center; padding: 0.75rem; background: rgba(59, 130, 246, 0.1); border-radius: 8px;">';
                html += '<div style="font-size: 0.75rem; color: #2563eb; font-weight: 600; margin-bottom: 0.25rem;">REQUIRED</div>';
                html += '<div style="font-size: 1.5rem; font-weight: 700; color: #3b82f6;">' + requiredHours + '<span style="font-size: 0.875rem; font-weight: 500;"> hrs</span></div>';
                html += '</div>';

                // REMAINING — dynamically computed from logged
                html += '<div style="text-align: center; padding: 0.75rem; background: rgba(245, 158, 11, 0.1); border-radius: 8px;">';
                html += '<div style="font-size: 0.75rem; color: #d97706; font-weight: 600; margin-bottom: 0.25rem;">REMAINING</div>';
                html += '<div style="font-size: 1.5rem; font-weight: 700; color: #f59e0b;">' + remainingLabel + '</div>';
                html += '</div>';

                // PROGRESS — based on logged
                html += '<div style="text-align: center; padding: 0.75rem; background: rgba(99, 102, 241, 0.1); border-radius: 8px;">';
                html += '<div style="font-size: 0.75rem; color: #4f46e5; font-weight: 600; margin-bottom: 0.25rem;">PROGRESS</div>';
                html += '<div style="font-size: 1.5rem; font-weight: 700; color: #6366f1;">' + loggedPercentage + '<span style="font-size: 0.875rem; font-weight: 500;">%</span></div>';
                html += '</div>';

                html += '</div>';

                // Progress Bar
                html += '<div style="margin-top: 1rem;">';
                html += '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">';
                html += '<span style="font-size: 0.875rem; font-weight: 600; color: var(--text-secondary);">Overall Progress</span>';
                html += '<span style="font-size: 0.875rem; font-weight: 700; color: ' + progressColor + ';">' + attTotalLabel + ' / ' + requiredHours + 'h &nbsp;(' + loggedPercentage + '%)</span>';
                html += '</div>';
                html += '<div style="width: 100%; height: 14px; background: rgba(0,0,0,0.08); border-radius: 6px; overflow: hidden;">';
                html += '<div style="width: ' + loggedPercentage + '%; height: 100%; background: ' + progressColor + '; border-radius: 6px; transition: width 0.6s ease;"></div>';
                html += '</div>';
                html += '</div>';

                // Status Message
                let statusMessage = '', statusIcon = '';
                if (loggedPercentage >= 100)      { statusMessage = 'Congratulations! OJT requirements completed! 🎉'; statusIcon = 'fa-check-circle'; }
                else if (loggedPercentage >= 75)  { statusMessage = 'Great progress! Almost there!';                   statusIcon = 'fa-smile'; }
                else if (loggedPercentage >= 50)  { statusMessage = 'Good work! Keep it up!';                          statusIcon = 'fa-thumbs-up'; }
                else if (loggedPercentage > 0)    { statusMessage = 'Keep going! You\'re making progress!';            statusIcon = 'fa-rocket'; }
                else                              { statusMessage = 'Start logging your OJT hours!';                   statusIcon = 'fa-hourglass-start'; }

                html += '<div style="margin-top: 0.75rem; padding: 0.75rem; background: rgba(255, 255, 255, 0.5); border-radius: 6px; display: flex; align-items: center; gap: 0.5rem;">';
                html += '<i class="fas ' + statusIcon + '" style="color: #10b981; font-size: 1rem;"></i>';
                html += '<span style="font-size: 0.875rem; color: var(--text-primary); font-weight: 500;">' + statusMessage + '</span>';
                html += '</div>';

                html += '</div>';
                html += '</div>';
            }
            
            // Attendance Section
            if (user.attendance !== undefined && user.attendance.length > 0) {
                html += '<div class="detail-card full-width" style="background: linear-gradient(135deg, rgba(61, 196, 110, 0.08) 0%, rgba(29, 89, 95, 0.05) 100%); border-left: 4px solid #3dc46e;">';
                html += '<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem;">';
                html += '<div class="detail-label" style="color: #1d595f; margin-bottom:0;"><i class="fas fa-calendar-check"></i> ATTENDANCE RECORDS</div>';
                html += '<button class="att-admin-ctrl" onclick="openAddAttendanceModal(' + user.id + ')" style="padding:0.4rem 1rem; background:linear-gradient(135deg,#1d595f,#3dc46e); color:white; border:none; border-radius:8px; font-size:0.8rem; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:0.4rem;"><i class="fas fa-plus"></i> Add Record</button>';
                html += '</div>';
                
                // Attendance Summary Stats — resolve holiday records first
                const resolvedAttendance = user.attendance.map(a => ({
                    ...a,
                    displayStatus: (a.status === 'absent' && a.notes === '__holiday__') ? 'holiday' : (a.status === 'absent' && a.notes === '__suspended__') ? 'suspended' : a.status
                }));
                const totalDays = resolvedAttendance.length;
                const presentDays = resolvedAttendance.filter(a => a.displayStatus === 'present').length;
                const lateDays = resolvedAttendance.filter(a => a.displayStatus === 'late').length;
                const absentDays = resolvedAttendance.filter(a => a.displayStatus === 'absent').length;
                const attendanceRate = totalDays > 0 ? Math.round((presentDays / totalDays) * 100) : 0;
                
                html += '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">';
                
                // Total Days
                html += '<div style="text-align: center; padding: 0.75rem; background: rgba(99, 102, 241, 0.1); border-radius: 8px;">';
                html += '<div style="font-size: 0.75rem; color: #4f46e5; font-weight: 600; margin-bottom: 0.25rem;">TOTAL DAYS</div>';
                html += '<div style="font-size: 1.5rem; font-weight: 700; color: #6366f1;">' + totalDays + '</div>';
                html += '</div>';
                
                // Present
                html += '<div style="text-align: center; padding: 0.75rem; background: rgba(16, 185, 129, 0.1); border-radius: 8px;">';
                html += '<div style="font-size: 0.75rem; color: #059669; font-weight: 600; margin-bottom: 0.25rem;">PRESENT</div>';
                html += '<div style="font-size: 1.5rem; font-weight: 700; color: #10b981;">' + presentDays + '</div>';
                html += '</div>';
                
                // Late
                html += '<div style="text-align: center; padding: 0.75rem; background: rgba(245, 158, 11, 0.1); border-radius: 8px;">';
                html += '<div style="font-size: 0.75rem; color: #d97706; font-weight: 600; margin-bottom: 0.25rem;">LATE</div>';
                html += '<div style="font-size: 1.5rem; font-weight: 700; color: #f59e0b;">' + lateDays + '</div>';
                html += '</div>';
                
                // Absent
                html += '<div style="text-align: center; padding: 0.75rem; background: rgba(239, 68, 68, 0.1); border-radius: 8px;">';
                html += '<div style="font-size: 0.75rem; color: #dc2626; font-weight: 600; margin-bottom: 0.25rem;">ABSENT</div>';
                html += '<div style="font-size: 1.5rem; font-weight: 700; color: #ef4444;">' + absentDays + '</div>';
                html += '</div>';
                
                // Attendance Rate
                html += '<div style="text-align: center; padding: 0.75rem; background: rgba(59, 130, 246, 0.1); border-radius: 8px;">';
                html += '<div style="font-size: 0.75rem; color: #2563eb; font-weight: 600; margin-bottom: 0.25rem;">RATE</div>';
                html += '<div style="font-size: 1.5rem; font-weight: 700; color: #3b82f6;">' + attendanceRate + '<span style="font-size: 0.875rem; font-weight: 500;">%</span></div>';
                html += '</div>';
                
                html += '</div>';
                
                // ── Helpers ─────────────────────────────────────────────────────────────
                const DAY_NAMES_FULL = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
                const DAY_NAMES_SHORT = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                const DAY_COLORS = {
                    0:'#9ca3af', 6:'#9ca3af',
                    1:'#6366f1', 2:'#3b82f6', 3:'#10b981', 4:'#f59e0b', 5:'#1d595f',
                };
                const MONTH_NAMES = ['January','February','March','April','May','June','July','August','September','October','November','December'];

                function toDate(str) {
                    if (!str) return null;
                    // Normalize MySQL "YYYY-MM-DD HH:MM:SS" to ISO "YYYY-MM-DDTHH:MM:SS"
                    return new Date(str.replace(' ', 'T'));
                }
                // Returns true if check_in is a midnight sentinel (afternoon-only record)
                function isAfternoonOnly(checkIn) {
                    if (!checkIn) return false;
                    const d = toDate(checkIn);
                    return d && d.getHours() === 0 && d.getMinutes() === 0 && d.getSeconds() === 0;
                }
                function calcDuration(checkIn, checkOut, lunchOut, lunchIn) {
                    if (!checkOut) return null;
                    // For afternoon-only records, count from lunch_in to check_out
                    const afternoonOnly = isAfternoonOnly(checkIn);
                    const effectiveIn = afternoonOnly && lunchIn ? toDate(lunchIn) : (checkIn ? toDate(checkIn) : null);
                    if (!effectiveIn) return null;
                    const dtOut = toDate(checkOut);
                    if (!dtOut || isNaN(effectiveIn) || isNaN(dtOut)) return null;
                    let total = (dtOut - effectiveIn) / 60000;
                    // Only subtract lunch break if NOT afternoon-only (they have no morning + lunch break cycle)
                    if (!afternoonOnly && lunchOut && lunchIn) {
                        const dtLO = toDate(lunchOut);
                        const dtLI = toDate(lunchIn);
                        if (dtLO && dtLI && !isNaN(dtLO) && !isNaN(dtLI)) {
                            const lunchBreak = (dtLI - dtLO) / 60000;
                            if (lunchBreak > 0) total -= lunchBreak;
                        }
                    }
                    return total > 0 ? total : null;
                }
                function formatDuration(minutes) {
                    if (minutes === null) return '<span style="color:#9ca3af;">—</span>';
                    const h = Math.floor(minutes / 60);
                    const m = Math.round(minutes % 60);
                    if (h === 0) return m + 'm';
                    return h + 'h ' + (m > 0 ? m + 'm' : '');
                }
                function weekNumOfMonth(dateStr) {
                    return Math.ceil(new Date(dateStr).getDate() / 7);
                }
                function weekKey(dateStr) {
                    const d = new Date(dateStr);
                    return d.getFullYear() + '-' + d.getMonth() + '-W' + weekNumOfMonth(dateStr);
                }

                // ── Sort oldest → newest so weeks appear in chronological order ─────────
                const sortedAttendance = user.attendance.sort((a, b) => {
                    // For afternoon-only records (check_in = midnight sentinel), use lunch_in for sort
                    const dateA = isAfternoonOnly(a.check_in) && a.lunch_in ? new Date(a.lunch_in) : new Date(a.check_in);
                    const dateB = isAfternoonOnly(b.check_in) && b.lunch_in ? new Date(b.lunch_in) : new Date(b.check_in);
                    return dateA - dateB;
                });

                // ── Group by week ────────────────────────────────────────────────────────
                const weekGroups = {}; // key -> { label, records[] }
                const weekOrder  = [];
                sortedAttendance.forEach(att => {
                    const wk  = weekKey(isAfternoonOnly(att.check_in) && att.lunch_in ? att.lunch_in : att.check_in);
                    if (!weekGroups[wk]) {
                        const d   = new Date(att.check_in);
                        const wn  = weekNumOfMonth(att.check_in);
                        const lbl = 'Week ' + wn + ' — ' + MONTH_NAMES[d.getMonth()] + ' ' + d.getFullYear();
                        weekGroups[wk] = { label: lbl, weekNum: wn, records: [] };
                        weekOrder.push(wk);
                    }
                    weekGroups[wk].records.push(att);
                });

                // ── Render grouped sections ──────────────────────────────────────────────
                let totalDurationMinutes = 0;

                html += '<div style="margin-top:1rem; display:flex; flex-direction:column; gap:1rem;" id="attendanceGroupsContainer">';

                weekOrder.forEach(wk => {
                    const grp     = weekGroups[wk];
                    const wkId    = 'wkgrp_' + wk.replace(/[^a-z0-9]/gi,'_');

                    // Week header banner
                    html += '<div style="border-radius:10px; overflow:hidden; border:1px solid rgba(61,196,110,0.3); box-shadow:0 2px 8px rgba(0,0,0,0.05);">';
                    html += '<div style="display:flex; align-items:center; justify-content:space-between; padding:0.65rem 1rem; background:linear-gradient(135deg,#1d595f 0%,#3dc46e 100%); cursor:pointer;" onclick="toggleWeekGroup(\'' + wkId + '\')">';
                    html += '<div style="display:flex;align-items:center;gap:0.6rem;">';
                    html += '<span style="background:rgba(255,255,255,0.25);color:#fff;font-size:0.7rem;font-weight:800;padding:0.2rem 0.6rem;border-radius:20px;letter-spacing:0.05em;">WEEK ' + grp.weekNum + '</span>';
                    html += '<span style="color:#fff;font-size:0.875rem;font-weight:700;">' + grp.label.split('—')[1].trim() + '</span>';
                    html += '<span style="color:rgba(255,255,255,0.7);font-size:0.75rem;font-weight:500;">· ' + grp.records.length + ' record' + (grp.records.length !== 1 ? 's' : '') + '</span>';
                    html += '</div>';
                    html += '<i class="fas fa-chevron-up" id="icon_' + wkId + '" style="color:rgba(255,255,255,0.8);font-size:0.8rem;transition:transform 0.25s;"></i>';
                    html += '</div>'; // end header

                    // Collapsible body
                    html += '<div id="' + wkId + '" style="overflow:hidden; transition:max-height 0.3s ease;">';
                    html += '<div style="overflow-x:auto;-webkit-overflow-scrolling:touch;">';
                    html += '<table style="width:100%;min-width:600px;border-collapse:collapse;font-size:0.85rem;">';
                    html += '<thead style="background:rgba(29,89,95,0.07);">';
                    html += '<tr>';
                    html += '<th style="padding:0.6rem 0.75rem;text-align:left;font-weight:600;color:#1d595f;font-size:0.75rem;letter-spacing:0.04em;border-bottom:1px solid rgba(61,196,110,0.2);">Day & Date</th>';
                    html += '<th style="padding:0.6rem 0.75rem;text-align:left;font-weight:600;color:#1d595f;font-size:0.75rem;letter-spacing:0.04em;border-bottom:1px solid rgba(61,196,110,0.2);">Check In</th>';
                    html += '<th style="padding:0.6rem 0.75rem;text-align:left;font-weight:600;color:#1d595f;font-size:0.75rem;letter-spacing:0.04em;border-bottom:1px solid rgba(61,196,110,0.2);">Lunch Out</th>';
                    html += '<th style="padding:0.6rem 0.75rem;text-align:left;font-weight:600;color:#1d595f;font-size:0.75rem;letter-spacing:0.04em;border-bottom:1px solid rgba(61,196,110,0.2);">Lunch In</th>';
                    html += '<th style="padding:0.6rem 0.75rem;text-align:left;font-weight:600;color:#1d595f;font-size:0.75rem;letter-spacing:0.04em;border-bottom:1px solid rgba(61,196,110,0.2);">Check Out</th>';
                    html += '<th style="padding:0.6rem 0.75rem;text-align:center;font-weight:600;color:#1d595f;font-size:0.75rem;letter-spacing:0.04em;border-bottom:1px solid rgba(61,196,110,0.2);">Duration</th>';
                    html += '<th style="padding:0.6rem 0.75rem;text-align:center;font-weight:600;color:#1d595f;font-size:0.75rem;letter-spacing:0.04em;border-bottom:1px solid rgba(61,196,110,0.2);">Status</th>';
                    html += '<th class="att-admin-ctrl" style="padding:0.6rem 0.75rem;text-align:center;font-weight:600;color:#1d595f;font-size:0.75rem;letter-spacing:0.04em;border-bottom:1px solid rgba(61,196,110,0.2);">Actions</th>';
                    html += '</tr>';
                    html += '</thead>';
                    html += '<tbody>';

                    let wkMinutes = 0;
                    grp.records.forEach((att, ri) => {
                        const bgColor    = ri % 2 === 0 ? 'rgba(255,255,255,0.7)' : 'rgba(0,0,0,0.02)';
                        // For afternoon-only records use lunch_in for date display, check_in is just a date sentinel
                        const checkInDate  = (isAfternoonOnly(att.check_in) && att.lunch_in) ? new Date(att.lunch_in) : new Date(att.check_in);
                        const checkOutDate = att.check_out ? new Date(att.check_out) : null;
                        const dayIdx     = checkInDate.getDay();
                        const dayFull    = DAY_NAMES_FULL[dayIdx];
                        const dayShort   = DAY_NAMES_SHORT[dayIdx];
                        const dayColor   = DAY_COLORS[dayIdx] || '#6366f1';
                        const dateNum    = checkInDate.getDate();
                        const monthName  = MONTH_NAMES[checkInDate.getMonth()];
                        const year       = checkInDate.getFullYear();

                        // Resolve holiday/suspended: stored as absent + notes tag in DB
                        const displayStatus = (att.status === 'absent' && att.notes === '__holiday__') ? 'holiday' : (att.status === 'absent' && att.notes === '__suspended__') ? 'suspended' : att.status;

                        const noTime     = displayStatus === 'absent' || displayStatus === 'holiday' || displayStatus === 'suspended';
                        const showHidden = displayStatus === 'excused'; // has times but show as dashes in table
                        const rowDuration = (noTime || showHidden) ? null : calcDuration(att.check_in, att.check_out, att.lunch_out, att.lunch_in);
                        // For OJT counting, excused times count
                        const ojDuration = noTime ? null : calcDuration(att.check_in, att.check_out, att.lunch_out, att.lunch_in);
                        if (ojDuration !== null) { totalDurationMinutes += ojDuration; wkMinutes += ojDuration; }

                        let statusColor, statusBg;
                        switch(displayStatus) {
                            case 'present': statusColor='#10b981'; statusBg='rgba(16,185,129,0.15)'; break;
                            case 'late':    statusColor='#f59e0b'; statusBg='rgba(245,158,11,0.15)';  break;
                            case 'absent':  statusColor='#ef4444'; statusBg='rgba(239,68,68,0.15)';   break;
                            case 'excused': statusColor='#3b82f6'; statusBg='rgba(59,130,246,0.15)';  break;
                            case 'holiday':   statusColor='#8b5cf6'; statusBg='rgba(139,92,246,0.15)';  break;
                            case 'suspended': statusColor='#f97316'; statusBg='rgba(249,115,22,0.15)';  break;
                            default:        statusColor='#6b7280'; statusBg='rgba(107,114,128,0.15)';
                        }
                        const statusText = displayStatus.charAt(0).toUpperCase() + displayStatus.slice(1);
                        const checkInRaw  = att.check_in  || '';
                        const checkOutRaw = att.check_out || '';

                        html += '<tr style="background:' + bgColor + ';">';
                        // Day & Date combined cell
                        html += '<td style="padding:0.65rem 0.75rem;border-bottom:1px solid rgba(0,0,0,0.04);">';
                        html += '<div style="display:flex;align-items:center;gap:0.55rem;">';
                        html += '<span style="display:inline-block;min-width:36px;text-align:center;padding:0.2rem 0.4rem;border-radius:8px;font-size:0.7rem;font-weight:800;color:#fff;background:' + dayColor + ';">' + dayShort + '</span>';
                        html += '<div><div style="font-weight:600;font-size:0.82rem;color:#1d595f;">' + dayFull + '</div>';
                        html += '<div style="font-size:0.75rem;color:#6b7280;">' + monthName + ' ' + dateNum + ', ' + year + '</div></div>';
                        html += '</div></td>';
                        // Check In — hidden for excused/absent/holiday, also hidden for afternoon-only (sentinel 00:00)
                        const isAfternoonOnlyRec = isAfternoonOnly(att.check_in);
                        html += '<td style="padding:0.65rem 0.75rem;border-bottom:1px solid rgba(0,0,0,0.04);">' + (noTime || showHidden || isAfternoonOnlyRec ? '<span style="color:#9ca3af;">—</span>' : formatTime(att.check_in)) + '</td>';
                        // Lunch Out
                        html += '<td style="padding:0.65rem 0.75rem;border-bottom:1px solid rgba(0,0,0,0.04);">' + (noTime || showHidden || !att.lunch_out ? '<span style="color:#9ca3af;">—</span>' : formatTime(att.lunch_out)) + '</td>';
                        // Lunch In
                        html += '<td style="padding:0.65rem 0.75rem;border-bottom:1px solid rgba(0,0,0,0.04);">' + (noTime || showHidden || !att.lunch_in ? '<span style="color:#9ca3af;">—</span>' : formatTime(att.lunch_in)) + '</td>';
                        // Check Out — hidden for excused/absent/holiday
                        html += '<td style="padding:0.65rem 0.75rem;border-bottom:1px solid rgba(0,0,0,0.04);">' + (noTime || showHidden ? '<span style="color:#9ca3af;">—</span>' : (checkOutDate ? formatTime(att.check_out) : '<span style="color:#9ca3af;">Not checked out</span>')) + '</td>';
                        // Duration — shown for excused (counted), hidden display for absent/holiday
                        html += '<td data-duration-minutes="' + (ojDuration !== null ? ojDuration : 0) + '" style="padding:0.65rem 0.75rem;border-bottom:1px solid rgba(0,0,0,0.04);text-align:center;font-size:0.8rem;font-weight:600;color:#1d595f;">' + formatDuration(rowDuration) + '</td>';
                        // Status
                        html += '<td style="padding:0.65rem 0.75rem;border-bottom:1px solid rgba(0,0,0,0.04);text-align:center;"><span style="display:inline-block;padding:0.25rem 0.75rem;border-radius:12px;font-size:0.75rem;font-weight:600;color:' + statusColor + ';background:' + statusBg + ';">' + statusText + '</span></td>';
                        // Edit + Delete
                        html += '<td class="att-admin-ctrl" style="padding:0.65rem 0.75rem;border-bottom:1px solid rgba(0,0,0,0.04);text-align:center;">';
                        html += '<div style="display:flex;align-items:center;justify-content:center;gap:0.4rem;">';
                        const lunchOutRaw = att.lunch_out || '';
        const lunchInRaw  = att.lunch_in  || '';
        html += '<button onclick="openEditAttendanceModal(' + att.id + ',\'' + checkInRaw + '\',\'' + checkOutRaw + '\',\'' + lunchOutRaw + '\',\'' + lunchInRaw + '\',\'' + displayStatus + '\',this)" style="padding:0.3rem 0.7rem;background:linear-gradient(135deg,#1d595f,#3dc46e);color:white;border:none;border-radius:6px;font-size:0.75rem;font-weight:600;cursor:pointer;"><i class="fas fa-edit"></i> Edit</button>';
                        html += '<button onclick="deleteAttendanceRecord(' + att.id + ', \'' + statusText + '\', \'' + monthName + ' ' + dateNum + ', ' + year + '\')" style="padding:0.3rem 0.7rem;background:linear-gradient(135deg,#ef4444,#dc2626);color:white;border:none;border-radius:6px;font-size:0.75rem;font-weight:600;cursor:pointer;"><i class="fas fa-trash"></i></button>';
                        html += '</div>';
                        html += '</td>';
                        html += '</tr>';
                    });

                    html += '</tbody></table>';
                    html += '</div>'; // end overflow-x scroll wrapper

                    // Week sub-total footer
                    const wkDurLabel = formatDuration(wkMinutes > 0 ? wkMinutes : null);
                    html += '<div style="display:flex;align-items:center;justify-content:flex-end;gap:0.5rem;padding:0.5rem 1rem;background:rgba(29,89,95,0.06);border-top:1px solid rgba(61,196,110,0.2);">';
                    html += '<span style="font-size:0.75rem;font-weight:600;color:#6b7280;">Week total:</span>';
                    html += '<span style="font-size:0.8rem;font-weight:800;color:#1d595f;">' + wkDurLabel + '</span>';
                    html += '</div>';

                    html += '</div>'; // end collapsible body
                    html += '</div>'; // end week card
                });

                html += '</div>'; // end groups container

                // ── Grand total bar ──────────────────────────────────────────────────────
                const totalDurDisplay = formatDuration(totalDurationMinutes > 0 ? totalDurationMinutes : null);
                html += '<div style="display:flex;align-items:center;justify-content:space-between;margin-top:0.75rem;padding:0.75rem 1rem;background:linear-gradient(135deg,rgba(29,89,95,0.12),rgba(61,196,110,0.12));border:1px solid rgba(61,196,110,0.3);border-radius:8px;">';
                html += '<span style="font-size:0.8rem;font-weight:700;color:#1d595f;letter-spacing:0.05em;"><i class="fas fa-clock" style="margin-right:0.4rem;"></i>TOTAL DURATION</span>';
                html += '<span id="totalDurationValue" style="font-size:1rem;font-weight:800;color:#3dc46e;">' + totalDurDisplay + '</span>';
                html += '</div>';
                html += '</div>'; // end margin-top wrapper
                
                html += '</div>';
            }
        }
        
        // Additional Info
        if (user.bio) {
            html += '<div class="detail-card full-width">';
            html += '<div class="detail-label"><i class="fas fa-info-circle"></i> Bio</div>';
            html += '<div class="detail-value">' + user.bio + '</div>';
            html += '</div>';
        }
        
        // Timestamps
        html += '<div class="detail-card">';
        html += '<div class="detail-label"><i class="fas fa-calendar-plus"></i> Joined</div>';
        html += '<div class="detail-value">' + formatDate(user.created_at) + '</div>';
        html += '</div>';
        
        if (user.last_login) {
            html += '<div class="detail-card">';
            html += '<div class="detail-label"><i class="fas fa-sign-in-alt"></i> Last Login</div>';
            html += '<div class="detail-value">' + formatDate(user.last_login) + '</div>';
            html += '</div>';
        }
        
        if (user.updated_at) {
            html += '<div class="detail-card">';
            html += '<div class="detail-label"><i class="fas fa-edit"></i> Last Updated</div>';
            html += '<div class="detail-value">' + formatDate(user.updated_at) + '</div>';
            html += '</div>';
        }
        
        userDetails.innerHTML = html;
    }
    
    // Function to close user modal
    function closeUserModal() {
        const modal = document.getElementById('userModal');
        modal.classList.remove('active');
    }
    
    // Function to format date
    function formatDate(dateString, includeTime = true) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        
        if (includeTime) {
            return date.toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        } else {
            return date.toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric'
            });
        }
    }
    
    // Function to format time only
    function formatTime(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString.replace(' ', 'T'));
        return date.toLocaleTimeString('en-US', { 
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
    }
    
    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('userModal');
        if (e.target === modal) {
            closeUserModal();
        }
    });
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeUserModal();
        }
    });
    
    // Function to delete user
    function deleteUser(userId, userName, role) {
        if (confirm('Are you sure you want to delete "' + userName + '"? This action cannot be undone.')) {
            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            
            if (role === 'admin') {
                form.action = 'delete_admin.php';
            } else {
                form.action = 'delete_user.php';
            }
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?php echo bin2hex(random_bytes(32)); ?>';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = role === 'admin' ? 'admin_id' : 'user_id';
            idInput.value = userId;
            
            form.appendChild(csrfInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    // Function to toggle Student ID column visibility
    function toggleStudentIdColumn() {
        const roleSelect = document.querySelector('[name="role"]');
        const tableContainer = document.querySelector('.table-container');
        
        if (tableContainer) {
            if (roleSelect.value === 'admin') {
                tableContainer.classList.add('hide-student-id');
            } else {
                tableContainer.classList.remove('hide-student-id');
            }
        }
    }
    
    // Checkbox selection functions
    function updateBulkActionsBar() {
        const checkboxes = document.querySelectorAll('.select-user:checked');
        const bulkActionsBar = document.getElementById('bulkActionsBar');
        const selectedCount = document.getElementById('selectedCount');
        
        if (checkboxes.length > 0) {
            bulkActionsBar.classList.add('active');
            selectedCount.textContent = checkboxes.length;
        } else {
            bulkActionsBar.classList.remove('active');
        }
    }
    
    function clearSelection() {
        const checkboxes = document.querySelectorAll('.select-user');
        const selectAll = document.getElementById('selectAll');
        
        checkboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
        
        if (selectAll) {
            selectAll.checked = false;
        }
        
        updateBulkActionsBar();
    }
    
    function bulkDeleteUsers() {
        const checkboxes = document.querySelectorAll('.select-user:checked');
        
        if (checkboxes.length === 0) {
            alert('Please select at least one user to delete.');
            return;
        }
        
        const userNames = [];
        const userData = [];
        
        checkboxes.forEach(checkbox => {
            userNames.push(checkbox.dataset.userName);
            userData.push({
                id: checkbox.dataset.userId,
                role: checkbox.dataset.userRole
            });
        });
        
        const confirmMessage = `Are you sure you want to delete ${checkboxes.length} user(s)?\n\nUsers to be deleted:\n${userNames.join('\n')}\n\nThis action cannot be undone.`;
        
        if (confirm(confirmMessage)) {
            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'bulk_delete_users.php';
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?php echo bin2hex(random_bytes(32)); ?>';
            form.appendChild(csrfInput);
            
            const usersInput = document.createElement('input');
            usersInput.type = 'hidden';
            usersInput.name = 'users_data';
            usersInput.value = JSON.stringify(userData);
            form.appendChild(usersInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    // AJAX Filter functionality
    function applyFiltersAjax() {
        const searchInput = document.querySelector('[name="search"]');
        const roleSelect = document.querySelector('[name="role"]');
        
        const params = new URLSearchParams({
            search: searchInput.value,
            role: roleSelect.value,
            ajax: 1
        });
        
        // Show loading state
        const tableContainer = document.querySelector('.table-container');
        if (tableContainer) {
            tableContainer.style.opacity = '0.6';
            tableContainer.style.pointerEvents = 'none';
        }
        
        fetch('all_users.php?' + params.toString())
            .then(response => response.text())
            .then(html => {
                // Parse the response to extract just the table
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newTable = doc.querySelector('.table-container');
                const newStats = doc.querySelectorAll('.stat-pill span');
                
                if (newTable) {
                    tableContainer.innerHTML = newTable.innerHTML;
                    
                    // Update column visibility after AJAX load
                    toggleStudentIdColumn();
                    
                    // Update stats
                    const currentStats = document.querySelectorAll('.stat-pill span');
                    if (newStats.length === currentStats.length) {
                        currentStats.forEach((stat, index) => {
                            stat.textContent = newStats[index].textContent;
                        });
                    }
                    
                    // Update URL without page reload
                    window.history.replaceState({}, '', '?' + params.toString());
                }
                
                if (tableContainer) {
                    tableContainer.style.opacity = '1';
                    tableContainer.style.pointerEvents = 'auto';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                if (tableContainer) {
                    tableContainer.style.opacity = '1';
                    tableContainer.style.pointerEvents = 'auto';
                }
            });
    }
    
    // Initialize on document load
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.querySelector('[name="search"]');
        const roleSelect = document.querySelector('[name="role"]');
        const filtersForm = document.getElementById('filtersForm');
        
        // Real-time search with AJAX
        let searchTimeout;
        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    if (e.target.value.length === 0 || e.target.value.length >= 2) {
                        applyFiltersAjax();
                    }
                }, 500);
            });
        }
        
        // Role filter change
        if (roleSelect) {
            roleSelect.addEventListener('change', function() {
                toggleStudentIdColumn();
                applyFiltersAjax();
            });
        }
        
        // Initialize column visibility on page load
        toggleStudentIdColumn();
        
        // Select All checkbox functionality
        const selectAllCheckbox = document.getElementById('selectAll');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('.select-user');
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                updateBulkActionsBar();
            });
        }
        
        // Individual checkbox functionality
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('select-user')) {
                updateBulkActionsBar();
                
                // Update Select All checkbox state
                const selectAll = document.getElementById('selectAll');
                const checkboxes = document.querySelectorAll('.select-user');
                const checkedBoxes = document.querySelectorAll('.select-user:checked');
                
                if (selectAll) {
                    selectAll.checked = checkboxes.length === checkedBoxes.length && checkboxes.length > 0;
                }
            }
        });
        
        // Prevent form submission and use AJAX instead
        if (filtersForm) {
            filtersForm.addEventListener('submit', function(e) {
                e.preventDefault();
                applyFiltersAjax();
            });
        }
    });
    
   


   
    // ── Attendance Helpers ─────────────────────────────────────────────────────

    function splitDatetime(dt) {
        if (!dt) return { date: '', time: '' };
        const parts = dt.replace('T',' ').split(' ');
        return { date: parts[0] || '', time: (parts[1] || '').substring(0,5) };
    }
    function joinDatetime(date, time) {
        if (!date) return '';
        // For absent/excused, time can be empty — store as midnight
        return date + ' ' + (time || '00:00') + ':00';
    }
    function timeToDisplay(date, time) {
        if (!date || !time) return '';
        const d = new Date(date + 'T' + time);
        return d.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit', hour12:true });
    }
    function dateToDisplay(date) {
        if (!date) return '';
        const d = new Date(date + 'T00:00:00');
        return d.toLocaleDateString('en-US', { year:'numeric', month:'long', day:'numeric' });
    }
    function statusBadgeHtml(status) {
        const map = {
            present:{ color:'#10b981', bg:'rgba(16,185,129,0.15)' },
            late:   { color:'#f59e0b', bg:'rgba(245,158,11,0.15)' },
            absent: { color:'#ef4444', bg:'rgba(239,68,68,0.15)'  },
            excused:{ color:'#3b82f6', bg:'rgba(59,130,246,0.15)' },
            holiday:  { color:'#8b5cf6', bg:'rgba(139,92,246,0.15)' },
            suspended:{ color:'#f97316', bg:'rgba(249,115,22,0.15)' },
        };
        const s = map[status] || map.present;
        const label = status.charAt(0).toUpperCase() + status.slice(1);
        return `<span style="display:inline-block;padding:0.25rem 0.75rem;border-radius:12px;font-size:0.75rem;font-weight:600;color:${s.color};background:${s.bg};">${label}</span>`;
    }
    // Returns true when status needs NO time fields (completely blank)
    function isNoTimeStatus(status) {
        return status === 'absent' || status === 'holiday' || status === 'suspended';
    }
    // Returns true when status is excused (auto-fill hidden times)
    function isExcusedStatus(status) {
        return status === 'excused';
    }
    // Toggle time sections visible/disabled based on status
    function applyStatusUi(prefix, status) {
        const noTime    = isNoTimeStatus(status);
        const excused   = isExcusedStatus(status);
        const notice      = document.getElementById(prefix + 'AbsentNotice');
        const noticeText  = document.getElementById(prefix + 'AbsentNoticeText');
        const coSection   = document.getElementById(prefix + 'CheckOutSection');
        const loSection   = document.getElementById(prefix + 'LunchOutSection');
        const liSection   = document.getElementById(prefix + 'LunchInSection');
        const ciTimeWrap  = document.getElementById(prefix + 'CheckInTimeWrap');
        const coDateEl    = document.getElementById(prefix + 'CheckOutDate');
        const coTimeEl    = document.getElementById(prefix + 'CheckOutTime');
        const loDateEl    = document.getElementById(prefix + 'LunchOutDate');
        const loTimeEl    = document.getElementById(prefix + 'LunchOutTime');
        const liDateEl    = document.getElementById(prefix + 'LunchInDate');
        const liTimeEl    = document.getElementById(prefix + 'LunchInTime');
        const ciTimeEl    = document.getElementById(prefix + 'CheckInTime');

        if (noTime) {
            // Absent / Holiday / Suspended — hide times, clear all values
            notice.style.display = 'flex';
            if (noticeText) noticeText.textContent = 'Absent / Holiday / Suspended days don\'t need check-in or check-out times — only the date is required.';
            if (ciTimeWrap) ciTimeWrap.style.display = 'none';
            coSection.classList.add('disabled-section');
            if (loSection) loSection.classList.add('disabled-section');
            if (liSection) liSection.classList.add('disabled-section');
            ciTimeEl.value  = '';
            coDateEl.value  = ''; coTimeEl.value = '';
            if (loDateEl) { loDateEl.value = ''; loTimeEl.value = ''; }
            if (liDateEl) { liDateEl.value = ''; liTimeEl.value = ''; }
        } else if (excused) {
            // Excused — auto-fill 08:10 / 17:00, hide time inputs, clear lunch
            notice.style.display = 'flex';
            if (noticeText) noticeText.textContent = 'Excused days are automatically recorded as 8:10 AM – 5:00 PM. The times are set for you.';
            if (ciTimeWrap) ciTimeWrap.style.display = 'none';
            coSection.classList.add('disabled-section');
            if (loSection) loSection.classList.add('disabled-section');
            if (liSection) liSection.classList.add('disabled-section');
            ciTimeEl.value = '08:10';
            const ciDateEl = document.getElementById(prefix + 'CheckInDate');
            if (ciDateEl && ciDateEl.value) { coDateEl.value = ciDateEl.value; }
            coTimeEl.value = '17:00';
            if (loDateEl) { loDateEl.value = ''; loTimeEl.value = ''; }
            if (liDateEl) { liDateEl.value = ''; liTimeEl.value = ''; }
        } else {
            // Present / Late — show all time fields normally
            notice.style.display = 'none';
            if (ciTimeWrap) ciTimeWrap.style.display = '';
            coSection.classList.remove('disabled-section');
            if (loSection) loSection.classList.remove('disabled-section');
            if (liSection) liSection.classList.remove('disabled-section');
        }
    }
    function handleEditStatusChange() { applyStatusUi('edit', document.getElementById('editStatus').value); }
    function handleAddStatusChange()  { applyStatusUi('add',  document.getElementById('addStatus').value);  }

    // ── Edit Attendance ────────────────────────────────────────────────────────

    let _editTargetRow = null;

    function openEditAttendanceModal(attId, checkIn, checkOut, lunchOut, lunchIn, status, btn) {
        _editTargetRow = btn ? btn.closest('tr') : null;
        const ci = splitDatetime(checkIn);
        const co = splitDatetime(checkOut);
        const lo = splitDatetime(lunchOut);
        const li = splitDatetime(lunchIn);
        document.getElementById('editAttendanceId').value   = attId;
        document.getElementById('editStatus').value         = status;
        document.getElementById('editCheckInDate').value    = ci.date;
        document.getElementById('editCheckInTime').value    = ci.time;
        document.getElementById('editCheckOutDate').value   = co.date;
        document.getElementById('editCheckOutTime').value   = co.time;
        document.getElementById('editLunchOutDate').value   = lo.date;
        document.getElementById('editLunchOutTime').value   = lo.time;
        document.getElementById('editLunchInDate').value    = li.date;
        document.getElementById('editLunchInTime').value    = li.time;
        document.getElementById('editAttendanceMsg').style.display = 'none';
        applyStatusUi('edit', status);
        document.getElementById('editAttendanceModal').classList.add('active');
    }
    function clearEditCheckOut() {
        document.getElementById('editCheckOutDate').value = '';
        document.getElementById('editCheckOutTime').value = '';
    }
    // Generic helper used by lunch clear buttons
    function clearField(dateId, timeId) {
        document.getElementById(dateId).value = '';
        document.getElementById(timeId).value = '';
    }
    function closeEditAttendanceModal() {
        document.getElementById('editAttendanceModal').classList.remove('active');
        _editTargetRow = null;
    }

    // ── Delete Attendance ──────────────────────────────────────────────────────
    function deleteAttendanceRecord(attId, statusText, dateLabel) {
        // Custom confirm modal
        const overlay = document.createElement('div');
        overlay.id = 'deleteConfirmOverlay';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:20000;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.45);backdrop-filter:blur(4px);';
        overlay.innerHTML = `
            <div style="background:var(--bg-primary);border-radius:16px;padding:2rem;max-width:380px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,0.3);border:1px solid rgba(239,68,68,0.2);animation:modalSlideScale 0.3s cubic-bezier(0.34,1.56,0.64,1);">
                <div style="text-align:center;margin-bottom:1.25rem;">
                    <div style="width:56px;height:56px;border-radius:50%;background:rgba(239,68,68,0.1);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                        <i class="fas fa-trash" style="font-size:1.5rem;color:#ef4444;"></i>
                    </div>
                    <h3 style="margin:0 0 0.5rem;font-size:1.1rem;font-weight:700;color:var(--text-primary);">Delete Attendance Record</h3>
                    <p style="margin:0;font-size:0.875rem;color:var(--text-secondary);">Are you sure you want to delete the <strong style="color:var(--text-primary);">${statusText}</strong> record for <strong style="color:var(--text-primary);">${dateLabel}</strong>?</p>
                    <p style="margin:0.5rem 0 0;font-size:0.8rem;color:#ef4444;font-weight:500;">This action cannot be undone.</p>
                </div>
                <div style="display:flex;gap:0.75rem;justify-content:center;">
                    <button onclick="document.getElementById('deleteConfirmOverlay').remove()" style="padding:0.65rem 1.5rem;border:1px solid var(--border-light);background:var(--bg-secondary);color:var(--text-primary);border-radius:8px;font-weight:500;cursor:pointer;font-size:0.9rem;">Cancel</button>
                    <button id="confirmDeleteBtn" onclick="confirmDeleteAttendance(${attId})" style="padding:0.65rem 1.5rem;background:linear-gradient(135deg,#ef4444,#dc2626);color:white;border:none;border-radius:8px;font-weight:600;cursor:pointer;font-size:0.9rem;display:flex;align-items:center;gap:0.5rem;"><i class="fas fa-trash"></i> Delete</button>
                </div>
            </div>`;
        document.body.appendChild(overlay);
        // Close on backdrop click
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) overlay.remove();
        });
    }

    function confirmDeleteAttendance(attId) {
        const btn = document.getElementById('confirmDeleteBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting…';

        fetch('update_attendance.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', att_id: attId })
        })
        .then(r => r.json())
        .then(data => {
            const overlay = document.getElementById('deleteConfirmOverlay');
            if (data.success) {
                if (overlay) overlay.remove();
                refreshModalAttendance();
            } else {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
                alert(data.message || 'Failed to delete record.');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
            alert('Network error. Try again.');
        });
    }
    function saveEditAttendance() {
        const attId   = document.getElementById('editAttendanceId').value;
        const status  = document.getElementById('editStatus').value;
        const ciDate  = document.getElementById('editCheckInDate').value;
        const ciTime  = document.getElementById('editCheckInTime').value;
        const coDate  = document.getElementById('editCheckOutDate').value;
        const coTime  = document.getElementById('editCheckOutTime').value;
        const loDate  = document.getElementById('editLunchOutDate').value;
        const loTime  = document.getElementById('editLunchOutTime').value;
        const liDate  = document.getElementById('editLunchInDate').value;
        const liTime  = document.getElementById('editLunchInTime').value;
        const msgEl   = document.getElementById('editAttendanceMsg');
        const saveBtn = document.getElementById('editSaveBtn');

        if (!ciDate) { showAttMsg(msgEl, 'Date is required.', 'error'); return; }

        let finalCiTime = ciTime, finalCoDate = coDate, finalCoTime = coTime;
        let finalLoDate = loDate, finalLoTime = loTime;
        let finalLiDate = liDate, finalLiTime = liTime;

        if (isExcusedStatus(status)) {
            finalCiTime = '08:10'; finalCoDate = ciDate; finalCoTime = '17:00';
            finalLoDate = ''; finalLoTime = ''; finalLiDate = ''; finalLiTime = '';
        } else if (isNoTimeStatus(status)) {
            finalCiTime = ''; finalCoDate = ''; finalCoTime = '';
            finalLoDate = ''; finalLoTime = ''; finalLiDate = ''; finalLiTime = '';
        } else {
            if (!finalCiTime) { showAttMsg(msgEl, 'Check In time is required for Present/Late.', 'error'); return; }
            if ((finalCoDate && !finalCoTime) || (!finalCoDate && finalCoTime)) {
                showAttMsg(msgEl, 'Fill both PM Check-out date AND time, or leave both empty.', 'error'); return;
            }
            if ((finalLoDate && !finalLoTime) || (!finalLoDate && finalLoTime)) {
                showAttMsg(msgEl, 'Fill both Lunch Check-out date AND time, or leave both empty.', 'error'); return;
            }
            if ((finalLiDate && !finalLiTime) || (!finalLiDate && finalLiTime)) {
                showAttMsg(msgEl, 'Fill both Lunch Check-in date AND time, or leave both empty.', 'error'); return;
            }
        }

        const checkIn  = joinDatetime(ciDate, finalCiTime);
        const checkOut = (finalCoDate && finalCoTime) ? joinDatetime(finalCoDate, finalCoTime) : '';
        const lunchOut = (finalLoDate && finalLoTime) ? joinDatetime(finalLoDate, finalLoTime) : '';
        const lunchIn  = (finalLiDate && finalLiTime) ? joinDatetime(finalLiDate, finalLiTime) : '';

        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

        fetch('update_attendance.php', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ action:'edit', att_id:attId, check_in:checkIn, check_out:checkOut, lunch_out:lunchOut, lunch_in:lunchIn, status })
        })
        .then(r => r.json())
        .then(data => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
            if (data.success) {
                showAttMsg(msgEl, 'Attendance updated successfully!', 'success');
                setTimeout(() => {
                    closeEditAttendanceModal();
                    refreshModalAttendance();
                }, 700);
            } else {
                showAttMsg(msgEl, data.message || 'Failed to update.', 'error');
            }
        })
        .catch(() => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
            showAttMsg(msgEl, 'Network error. Try again.', 'error');
        });
    }

    // ── Add Attendance ─────────────────────────────────────────────────────────

    let _addTargetTbody = null;

    function openAddAttendanceModal(userId) {
        _addTargetTbody = document.querySelector('#modalUserDetails tbody');
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('addAttendanceUserId').value = userId;
        document.getElementById('addStatus').value        = 'present';
        document.getElementById('addCheckInDate').value   = today;
        document.getElementById('addCheckInTime').value   = '';
        document.getElementById('addCheckOutDate').value  = today;
        document.getElementById('addCheckOutTime').value  = '';
        document.getElementById('addLunchOutDate').value  = '';
        document.getElementById('addLunchOutTime').value  = '';
        document.getElementById('addLunchInDate').value   = '';
        document.getElementById('addLunchInTime').value   = '';
        document.getElementById('addAttendanceMsg').style.display = 'none';
        applyStatusUi('add', 'present');
        document.getElementById('addAttendanceModal').classList.add('active');
    }
    function clearAddCheckOut() {
        document.getElementById('addCheckOutDate').value = '';
        document.getElementById('addCheckOutTime').value = '';
    }
    function closeAddAttendanceModal() {
        document.getElementById('addAttendanceModal').classList.remove('active');
        _addTargetTbody = null;
    }
    function saveAddAttendance() {
        const userId  = document.getElementById('addAttendanceUserId').value;
        const status  = document.getElementById('addStatus').value;
        const ciDate  = document.getElementById('addCheckInDate').value;
        const ciTime  = document.getElementById('addCheckInTime').value;
        const coDate  = document.getElementById('addCheckOutDate').value;
        const coTime  = document.getElementById('addCheckOutTime').value;
        const loDate  = document.getElementById('addLunchOutDate').value;
        const loTime  = document.getElementById('addLunchOutTime').value;
        const liDate  = document.getElementById('addLunchInDate').value;
        const liTime  = document.getElementById('addLunchInTime').value;
        const msgEl   = document.getElementById('addAttendanceMsg');
        const addBtn  = document.getElementById('addSaveBtn');

        // Allow afternoon-only records: date can come from lunch check-in date field
        const effectiveDate = ciDate || liDate;
        if (!effectiveDate) { showAttMsg(msgEl, 'Date is required. Fill Check In date or at least Lunch Check-in date.', 'error'); return; }

        let finalCiTime = ciTime, finalCoDate = coDate, finalCoTime = coTime;
        let finalLoDate = loDate, finalLoTime = loTime;
        let finalLiDate = liDate, finalLiTime = liTime;

        if (isExcusedStatus(status)) {
            finalCiTime = '08:10'; finalCoDate = ciDate || liDate; finalCoTime = '17:00';
            finalLoDate = ''; finalLoTime = ''; finalLiDate = ''; finalLiTime = '';
        } else if (isNoTimeStatus(status)) {
            finalCiTime = ''; finalCoDate = ''; finalCoTime = '';
            finalLoDate = ''; finalLoTime = ''; finalLiDate = ''; finalLiTime = '';
        } else {
            const hasMorningCheckIn = ciDate && finalCiTime;
            const hasLunchCheckIn   = finalLiDate && finalLiTime;
            if (!hasMorningCheckIn && !hasLunchCheckIn) {
                showAttMsg(msgEl, 'For Present/Late: fill Check In time, or fill Lunch Check-in for afternoon-only employees.', 'error'); return;
            }
            if (ciDate && !finalCiTime) {
                showAttMsg(msgEl, 'Check In time is required when Check In date is filled.', 'error'); return;
            }
            if ((finalCoDate && !finalCoTime) || (!finalCoDate && finalCoTime)) {
                showAttMsg(msgEl, 'Fill both PM Check-out date AND time, or leave both empty.', 'error'); return;
            }
            if ((finalLoDate && !finalLoTime) || (!finalLoDate && finalLoTime)) {
                showAttMsg(msgEl, 'Fill both Lunch Check-out date AND time, or leave both empty.', 'error'); return;
            }
            if ((finalLiDate && !finalLiTime) || (!finalLiDate && finalLiTime)) {
                showAttMsg(msgEl, 'Fill both Lunch Check-in date AND time, or leave both empty.', 'error'); return;
            }
        }

        // For afternoon-only: store check_in as midnight sentinel ({date} 00:00:00)
        // This preserves the correct date for grouping/sorting while signaling no morning arrival
        let checkIn;
        if (ciDate && finalCiTime) {
            checkIn = joinDatetime(ciDate, finalCiTime);           // normal full-day record
        } else if (!ciDate && finalLiDate) {
            checkIn = joinDatetime(finalLiDate, '00:00');          // afternoon-only sentinel
        } else {
            checkIn = joinDatetime(effectiveDate, finalCiTime || '00:00');
        }
        const checkOut = (finalCoDate && finalCoTime) ? joinDatetime(finalCoDate, finalCoTime) : '';
        const lunchOut = (finalLoDate && finalLoTime) ? joinDatetime(finalLoDate, finalLoTime) : '';
        const lunchIn  = (finalLiDate && finalLiTime) ? joinDatetime(finalLiDate, finalLiTime) : '';

        addBtn.disabled = true;
        addBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding…';

        fetch('update_attendance.php', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ action:'add', user_id:userId, check_in:checkIn, check_out:checkOut, lunch_out:lunchOut, lunch_in:lunchIn, status })
        })
        .then(r => r.json())
        .then(data => {
            addBtn.disabled = false;
            addBtn.innerHTML = '<i class="fas fa-plus"></i> Add Record';
            if (data.success) {
                showAttMsg(msgEl, 'Attendance record added!', 'success');
                setTimeout(() => {
                    closeAddAttendanceModal();
                    refreshModalAttendance();
                }, 700);
            } else {
                showAttMsg(msgEl, data.message || 'Failed to add attendance.', 'error');
            }
        })
        .catch(() => {
            addBtn.disabled = false;
            addBtn.innerHTML = '<i class="fas fa-plus"></i> Add Record';
            showAttMsg(msgEl, 'Network error. Try again.', 'error');
        });
    }

    function computeDurationMinutes(checkIn, checkOut, status) {
        if (!checkIn || !checkOut || status === 'absent' || status === 'holiday' || status === 'suspended') return 0;
        const diff = (new Date(checkOut) - new Date(checkIn)) / 60000;
        return diff > 0 ? diff : 0;
    }

    function recalcTotalDuration() {
        const cells = document.querySelectorAll('#modalUserDetails [data-duration-minutes]');
        let total = 0;
        cells.forEach(cell => { total += parseFloat(cell.getAttribute('data-duration-minutes')) || 0; });
        const el = document.getElementById('totalDurationValue');
        if (!el) return;
        if (total <= 0) { el.innerHTML = '<span style="color:#9ca3af;">—</span>'; return; }
        const h = Math.floor(total / 60);
        const m = Math.round(total % 60);
        el.textContent = h === 0 ? m + 'm' : h + 'h ' + (m > 0 ? m + 'm' : '');
    }

    function computeDurationDisplay(checkIn, checkOut, status) {
        if (!checkIn || !checkOut || status === 'absent' || status === 'holiday' || status === 'suspended') return '<span style="color:#9ca3af;">—</span>';
        const diff = (new Date(checkOut) - new Date(checkIn)) / 60000;
        if (diff <= 0) return '<span style="color:#9ca3af;">—</span>';
        const h = Math.floor(diff / 60);
        const m = Math.round(diff % 60);
        if (h === 0) return m + 'm';
        return h + 'h ' + (m > 0 ? m + 'm' : '');
    }

    function showAttMsg(el, msg, type) {
        el.style.display    = 'block';
        el.style.background = type === 'success' ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)';
        el.style.color      = type === 'success' ? '#059669' : '#dc2626';
        el.textContent = msg;
    }

    document.addEventListener('click', function(e) {
        if (e.target === document.getElementById('editAttendanceModal')) closeEditAttendanceModal();
        if (e.target === document.getElementById('addAttendanceModal'))  closeAddAttendanceModal();
    });

    // ── Week group collapse / expand ─────────────────────────────────────────────
    function toggleWeekGroup(wkId) {
        const body = document.getElementById(wkId);
        const icon = document.getElementById('icon_' + wkId);
        if (!body) return;
        const isOpen = body.style.maxHeight && body.style.maxHeight !== '0px';
        if (isOpen) {
            body.style.maxHeight = '0px';
            if (icon) icon.style.transform = 'rotate(180deg)';
        } else {
            body.style.maxHeight = body.scrollHeight + 4000 + 'px';
            if (icon) icon.style.transform = 'rotate(0deg)';
        }
    }

    // Auto-expand all week groups when the modal finishes rendering
    function openAllWeekGroups() {
        document.querySelectorAll('[id^="wkgrp_"]').forEach(el => {
            el.style.maxHeight = el.scrollHeight + 4000 + 'px';
        });
    }

    // ── Secret Admin Controls Toggle ─────────────────────────────────────────
    // PHP injects saved DB state — correct on ALL devices right after login.
    let _ctrlVisible = <?php echo $att_ctrl_hidden ? 'false' : 'true'; ?>;

    function _applyCtrl() {
        document.querySelectorAll('.att-admin-ctrl').forEach(function(el) {
            el.style.display = _ctrlVisible ? '' : 'none';
        });
    }

    function _saveCtrl(hidden) {
        var fd = new FormData();
        fd.append('_ui_pref_save', '1');
        fd.append('key', 'att_ctrl_hidden');
        fd.append('val', hidden ? 'true' : 'false');
        fetch(window.location.pathname, { method: 'POST', body: fd })
            .then(function(r){ return r.json(); })
            .then(function(d){
                console.log('[ui_pref] saved hidden=' + hidden + ' DB=' + JSON.stringify(d.prefs));
            })
            .catch(function(e){ console.error('[ui_pref] error', e); });
    }

    // Triple-click "Student Details" → HIDE | Single-click → SHOW
    // e.detail = browser's native click count — no timers, no race conditions
    document.getElementById('modalTitle').addEventListener('click', function(e) {
        if (e.detail === 3) {
            _ctrlVisible = false;
            _saveCtrl(true);
            _applyCtrl();
        } else if (e.detail === 1) {
            _ctrlVisible = true;
            _saveCtrl(false);
            _applyCtrl();
        }
    });

    // Wrap displayUserDetails to expand week groups AND apply visibility after render
    const _origDisplayUserDetails = displayUserDetails;
    displayUserDetails = function(user, role) {
        _origDisplayUserDetails(user, role);
        setTimeout(openAllWeekGroups, 50);
        setTimeout(_applyCtrl, 20);
    };
    </script>

<script>
    // Initialize Lucide icons (required for sidebar icons to render)
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>
</body>
</html>