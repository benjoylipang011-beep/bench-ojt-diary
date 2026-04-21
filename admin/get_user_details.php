<?php
// admin/get_user_details.php
header('Content-Type: application/json');

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors directly, send in JSON

try {
    // Check if session file exists
    if (!file_exists('../includes/session.php')) {
        throw new Exception('Session file not found at ../includes/session.php');
    }
    
    require_once '../includes/session.php';
    
    // Check if user is admin
    if (!isset($_SESSION['admin_id'])) {
        throw new Exception('Not authenticated as admin');
    }
    
    // Get parameters
    $user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $role = isset($_GET['role']) ? $_GET['role'] : '';
    
    if ($user_id <= 0) {
        throw new Exception('Invalid user ID: ' . $user_id);
    }
    
    if (empty($role)) {
        throw new Exception('Role parameter is empty');
    }
    
    if (!in_array($role, ['admin', 'student'])) {
        throw new Exception('Invalid role: ' . $role);
    }
    
    // Check if database file exists
    if (!file_exists('../config/database.php')) {
        throw new Exception('Database config file not found at ../config/database.php');
    }
    
    require_once '../config/database.php';
    
    // Get database connection
    if (!function_exists('getDBConnection')) {
        throw new Exception('getDBConnection function not found');
    }
    
    $conn = getDBConnection();
    
    if (!$conn) {
        throw new Exception('Failed to connect to database');
    }
    
    if ($role === 'admin') {
        // Fetch admin details
        $sql = "
            SELECT 
                id, 
                name, 
                email, 
                profile_picture, 
                phone, 
                bio, 
                theme, 
                language, 
                timezone, 
                is_super_admin, 
                is_active, 
                last_login, 
                created_at, 
                updated_at
            FROM admins 
            WHERE id = ?
        ";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare statement: ' . $conn->error);
        }
        
        $stmt->bind_param("i", $user_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to execute query: ' . $stmt->error);
        }
        
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
    } else {
        // Fetch student details
        $sql = "
            SELECT 
                id, 
                name, 
                email, 
                student_id, 
                profile_picture, 
                phone, 
                bio, 
                theme, 
                language, 
                timezone,
                company,
                position,
                supervisor,
                start_date,
                end_date,
                department,
                ojt_hours,
                created_at, 
                updated_at
            FROM users 
            WHERE id = ?
        ";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare statement: ' . $conn->error);
        }
        
        $stmt->bind_param("i", $user_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to execute query: ' . $stmt->error);
        }
        
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        // If student, fetch OJT progress
        if ($user) {
            // Get total hours from attendance (same formula as progress.php)
            // Calculates TIMESTAMPDIFF between check_in and check_out, subtracting lunch
            $progress_sql = "
                SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE,
                    CASE WHEN TIME(check_in)='00:00:00' AND lunch_in IS NOT NULL THEN lunch_in ELSE check_in END,
                    check_out)), 0) as total_minutes
                FROM attendance
                WHERE user_id = ? AND check_out IS NOT NULL
                  AND status NOT IN ('absent')
                  AND (notes IS NULL OR notes NOT IN ('__holiday__','__suspended__'))
            ";
            
            $progress_stmt = $conn->prepare($progress_sql);
            if ($progress_stmt) {
                $progress_stmt->bind_param("i", $user_id);
                if ($progress_stmt->execute()) {
                    $progress_result = $progress_stmt->get_result();
                    $progress_data = $progress_result->fetch_assoc();
                    
                    // Convert minutes to hours
                    $total_minutes = floatval($progress_data['total_minutes'] ?? 0);
                    $user['completed_hours'] = round($total_minutes / 60, 2);
                    $progress_stmt->close();
                } else {
                    // If query fails, set completed_hours to 0
                    $user['completed_hours'] = 0;
                }
            } else {
                // If prepare fails, set completed_hours to 0
                $user['completed_hours'] = 0;
            }
            
            // Get attendance records for this student
            $attendance_sql = "
                SELECT 
                    id, 
                    check_in, 
                    check_out, 
                    lunch_out,
                    lunch_in,
                    status, 
                    notes,
                    DATE(check_in) as attendance_date
                FROM attendance
                WHERE user_id = ?
                ORDER BY check_in DESC
            ";
            
            $attendance_stmt = $conn->prepare($attendance_sql);
            if ($attendance_stmt) {
                $attendance_stmt->bind_param("i", $user_id);
                if ($attendance_stmt->execute()) {
                    $attendance_result = $attendance_stmt->get_result();
                    $attendance_records = [];
                    
                    while ($row = $attendance_result->fetch_assoc()) {
                        $attendance_records[] = $row;
                    }
                    
                    // Add attendance records to user data
                    $user['attendance'] = $attendance_records;
                    $attendance_stmt->close();
                } else {
                    // If query fails, set empty array
                    $user['attendance'] = [];
                }
            } else {
                // If prepare fails, set empty array
                $user['attendance'] = [];
            }
        }
    }
    
    if ($user) {
        // Clean up null values for better display
        foreach ($user as $key => $value) {
            if ($value === null) {
                $user[$key] = '';
            }
        }
        
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'User not found with ID: ' . $user_id . ' and role: ' . $role
        ]);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}