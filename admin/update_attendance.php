<?php
// admin/update_attendance.php
require_once '../includes/session.php';
requireAdmin();

header('Content-Type: application/json');

require_once '../config/database.php';
$conn = getDBConnection();

// Read JSON body
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['action'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$action = $input['action'];

// Helper: convert datetime-local "2026-02-18T08:34" -> "2026-02-18 08:34:00"
function toMysqlDatetime($val) {
    if (empty($val)) return null;
    return str_replace('T', ' ', $val) . (strlen($val) === 16 ? ':00' : '');
}

// Holiday is stored as absent + notes='__holiday__' since DB enum
// doesn't include holiday. Suspended same: absent + notes='__suspended__'.
function resolveStatus($status, &$notes) {
    if ($status === 'holiday') {
        $notes = '__holiday__';
        return 'absent';
    }
    if ($status === 'suspended') {
        $notes = '__suspended__';
        return 'absent';
    }
    // For any other status, clear the holiday/suspended note if it was previously set
    if ($notes === '__holiday__' || $notes === '__suspended__') $notes = null;
    return $status;
}

if ($action === 'edit') {
    $attId    = intval($input['att_id'] ?? 0);
    $checkIn  = toMysqlDatetime($input['check_in']  ?? '');
    $checkOut = toMysqlDatetime($input['check_out'] ?? '');
    $lunchOut = toMysqlDatetime($input['lunch_out'] ?? '');
    $lunchIn  = toMysqlDatetime($input['lunch_in']  ?? '');
    $status   = $input['status'] ?? 'present';

    if (!$attId || !$checkIn) {
        echo json_encode(['success' => false, 'message' => 'Attendance ID and Check In are required.']);
        exit;
    }

    $allowed = ['present', 'absent', 'late', 'excused', 'holiday', 'suspended'];
    if (!in_array($status, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status value.']);
        exit;
    }

    if ($checkOut && $checkIn && strtotime($checkOut) <= strtotime($checkIn)) {
        echo json_encode(['success' => false, 'message' => 'Check Out time must be after Check In time.']);
        exit;
    }
    if ($lunchOut && $checkIn && strtotime($lunchOut) <= strtotime($checkIn)) {
        echo json_encode(['success' => false, 'message' => 'Lunch Check-out must be after Check In time.']);
        exit;
    }
    if ($lunchIn && $lunchOut && strtotime($lunchIn) <= strtotime($lunchOut)) {
        echo json_encode(['success' => false, 'message' => 'Lunch Check-in must be after Lunch Check-out.']);
        exit;
    }

    $notes = null;
    $dbStatus = resolveStatus($status, $notes);

    $stmt = $conn->prepare("UPDATE attendance SET check_in = ?, check_out = ?, lunch_out = ?, lunch_in = ?, status = ?, notes = ? WHERE id = ?");
    $stmt->bind_param('ssssssi', $checkIn, $checkOut, $lunchOut, $lunchIn, $dbStatus, $notes, $attId);

    if ($stmt->execute()) {
        $adminId = $_SESSION['admin_id'] ?? 0;
        $logStmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address) VALUES (?, 'edit_attendance', ?, ?)");
        $desc = "Edited attendance record ID: $attId | Check In: $checkIn | Lunch Out: " . ($lunchOut ?? 'N/A') . " | Lunch In: " . ($lunchIn ?? 'N/A') . " | Check Out: " . ($checkOut ?? 'N/A') . " | Status: $status";
        $ip = $_SERVER['REMOTE_ADDR'];
        $logStmt->bind_param('iss', $adminId, $desc, $ip);
        $logStmt->execute();

        echo json_encode(['success' => true, 'message' => 'Attendance updated successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }

} elseif ($action === 'add') {
    $userId   = intval($input['user_id'] ?? 0);
    $checkIn  = toMysqlDatetime($input['check_in'] ?? '');
    $checkOut = toMysqlDatetime($input['check_out'] ?? '');
    $status   = $input['status'] ?? 'present';

    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'User ID is required.']);
        exit;
    }
    // check_in is the effective time sent by frontend (may be lunch_in for afternoon-only employees)
    // Frontend ensures it is always set for present/late/excused statuses
    $noTimeStatuses = ['absent', 'holiday', 'suspended'];
    if (!$checkIn && !in_array($status, $noTimeStatuses)) {
        echo json_encode(['success' => false, 'message' => 'Check In is required for Present/Late/Excused records.']);
        exit;
    }

    $allowed = ['present', 'absent', 'late', 'excused', 'holiday', 'suspended'];
    if (!in_array($status, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status value.']);
        exit;
    }

    if ($checkOut && $checkIn && strtotime($checkOut) <= strtotime($checkIn)) {
        echo json_encode(['success' => false, 'message' => 'Check Out time must be after Check In time.']);
        exit;
    }

    $userCheck = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $userCheck->bind_param('i', $userId);
    $userCheck->execute();
    if ($userCheck->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }

    // Also read lunch times for add action
    $lunchOut = toMysqlDatetime($input['lunch_out'] ?? '');
    $lunchIn  = toMysqlDatetime($input['lunch_in']  ?? '');

    $notes = null;
    $dbStatus = resolveStatus($status, $notes);

    $stmt = $conn->prepare("INSERT INTO attendance (user_id, check_in, check_out, lunch_out, lunch_in, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('issssss', $userId, $checkIn, $checkOut, $lunchOut, $lunchIn, $dbStatus, $notes);

    if ($stmt->execute()) {
        $newId = $conn->insert_id;

        $adminId = $_SESSION['admin_id'] ?? 0;
        $logStmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address) VALUES (?, 'add_attendance', ?, ?)");
        $desc = "Added attendance record for user ID: $userId | Check In: $checkIn | Lunch Out: " . ($lunchOut ?? 'N/A') . " | Lunch In: " . ($lunchIn ?? 'N/A') . " | Check Out: " . ($checkOut ?? 'N/A') . " | Status: $status";
        $ip = $_SERVER['REMOTE_ADDR'];
        $logStmt->bind_param('iss', $adminId, $desc, $ip);
        $logStmt->execute();

        echo json_encode(['success' => true, 'message' => 'Attendance record added successfully.', 'id' => $newId]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }

} elseif ($action === 'delete') {
    $attId = intval($input['att_id'] ?? 0);

    if (!$attId) {
        echo json_encode(['success' => false, 'message' => 'Attendance ID is required.']);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM attendance WHERE id = ?");
    $stmt->bind_param('i', $attId);

    if ($stmt->execute()) {
        if ($stmt->affected_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Record not found.']);
        } else {
            $adminId = $_SESSION['admin_id'] ?? 0;
            $logStmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address) VALUES (?, 'delete_attendance', ?, ?)");
            $desc = "Deleted attendance record ID: $attId";
            $ip = $_SERVER['REMOTE_ADDR'];
            $logStmt->bind_param('iss', $adminId, $desc, $ip);
            $logStmt->execute();

            echo json_encode(['success' => true, 'message' => 'Attendance record deleted successfully.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}

$conn->close();
?>