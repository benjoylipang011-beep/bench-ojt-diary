<?php
// BENCH_OJT_JOURNEY/admin/api/manage-entry-approval.php
require_once '../../includes/session.php';
require_once '../../config/database.php';

// Ensure only admins can access this
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$entryId = intval($input['entry_id'] ?? 0);
$note = $input['note'] ?? '';

if (!$entryId || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

try {
    $conn = getDBConnection();
    $adminId = $_SESSION['admin_id'] ?? null;
    
    if (!$adminId) {
        echo json_encode(['success' => false, 'message' => 'Admin session not found']);
        exit();
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Get entry details before updating
        $stmt = $conn->prepare("
            SELECT e.*, u.name as user_name, u.email as user_email, t.title as task_title
            FROM ojt_entries e
            LEFT JOIN users u ON e.user_id = u.id
            LEFT JOIN tasks t ON e.task_id = t.id
            WHERE e.id = ?
        ");
        $stmt->bind_param("i", $entryId);
        $stmt->execute();
        $entry = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$entry) {
            throw new Exception('Entry not found');
        }
        
        // Update entry approval status
        $approvalStatus = ($action === 'approve') ? 'approved' : 'rejected';
        
        $stmt = $conn->prepare("
            UPDATE ojt_entries 
            SET approval_status = ?,
                approved_by = ?,
                approval_date = NOW(),
                approval_note = ?
            WHERE id = ?
        ");
        $stmt->bind_param("sisi", $approvalStatus, $adminId, $note, $entryId);
        $stmt->execute();
        $stmt->close();
        
        // Create notification for the user
        $notifTitle = ($action === 'approve') ? 'OJT Entry Approved' : 'OJT Entry Rejected';
        $notifMessage = ($action === 'approve') 
            ? "Your OJT entry '{$entry['title']}' has been approved by admin."
            : "Your OJT entry '{$entry['title']}' has been rejected by admin.";
        
        if ($note) {
            $notifMessage .= " Note: {$note}";
        }
        
        $metadata = json_encode([
            'entry_id' => $entryId,
            'entry_title' => $entry['title'],
            'entry_date' => $entry['entry_date'],
            'task_id' => $entry['task_id'],
            'task_title' => $entry['task_title'],
            'approval_status' => $approvalStatus,
            'approval_note' => $note,
            'action' => $action
        ]);
        
        $stmt = $conn->prepare("
            INSERT INTO notifications (user_id, type, title, message, metadata, created_at)
            VALUES (?, 'system', ?, ?, ?, NOW())
        ");
        $userId = $entry['user_id'];
        $notifType = 'system';
        $stmt->bind_param("isss", $userId, $notifTitle, $notifMessage, $metadata);
        $stmt->execute();
        $stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => ucfirst($action) . 'd successfully',
            'approval_status' => $approvalStatus
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
    $conn->close();
    
} catch (Exception $e) {
    error_log("Entry approval error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>