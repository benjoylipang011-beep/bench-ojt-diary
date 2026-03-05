<?php
// api_entries.php - API endpoint for OJT entries operations

require_once '../config/config.php';
require_login();

header('Content-Type: application/json');
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$response = ['success' => false, 'message' => '', 'data' => null];

try {
    $pdo = getPDOConnection();
    
    // Get the raw input
    $input = file_get_contents('php://input');
    
    // Get action from various sources
    $action = '';
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
    } elseif (isset($_POST['action'])) {
        $action = $_POST['action'];
    } else {
        // Try to get from JSON input
        $data = json_decode($input, true);
        if (isset($data['action'])) {
            $action = $data['action'];
        }
    }
    
    if (empty($action)) {
        throw new Exception('No action specified');
    }
    
    $user_id = $_SESSION['user_id'] ?? null;
    if (!$user_id) {
        throw new Exception('User not authenticated');
    }
    
    switch ($action) {
        case 'fetch':
            // Fetch all entries for the logged-in user
            $stmt = $pdo->prepare("
                SELECT e.id, e.user_id, e.task_id, e.title, e.description, e.entry_date as entryDate, 
                       e.status, e.hours_spent as hoursSpent, e.supervisor, e.skills, e.image_path, e.image_paths,
                       e.approval_status, e.approval_note, e.approved_by, e.approval_date,
                       a.name as approved_by_name,
                       e.created_at, e.updated_at
                FROM ojt_entries e
                LEFT JOIN admins a ON e.approved_by = a.id
                WHERE e.user_id = ?
                ORDER BY e.entry_date DESC, e.created_at DESC
            ");
            $stmt->execute([$user_id]);
            $entries = $stmt->fetchAll();
            
            $response['success'] = true;
            $response['data'] = $entries;
            break;
            
        case 'create':
            // Create a new entry
            $data = json_decode($input, true);
            
            if (!$data) {
                throw new Exception('Invalid JSON input');
            }
            
            // Validate required fields
            if (empty($data['title']) || empty($data['description']) || empty($data['entryDate'])) {
                throw new Exception('Missing required fields: title, description, and entryDate are required');
            }
            
            // Validate and format date - ensure it's in YYYY-MM-DD format
            $entryDate = $data['entryDate'];
            $dateObj = DateTime::createFromFormat('Y-m-d', $entryDate);
            if (!$dateObj || $dateObj->format('Y-m-d') !== $entryDate) {
                throw new Exception('Invalid date format. Expected YYYY-MM-DD');
            }
            
            // Handle multiple image uploads
            $imagePaths = [];
            if (!empty($data['images']) && is_array($data['images']) && count($data['images']) > 0) {
                foreach ($data['images'] as $imageBase64) {
                    try {
                        if (!empty($imageBase64)) {
                            $imagePath = handleBase64Image($imageBase64);
                            $imagePaths[] = $imagePath;
                        }
                    } catch (Exception $imgError) {
                        // Log image error but continue with entry creation
                        error_log("Image processing error: " . $imgError->getMessage());
                    }
                }
            }
            
            // Store image paths as JSON array
            $imagePathsJson = !empty($imagePaths) ? json_encode($imagePaths) : null;
            
            // Ensure hours_spent is a valid integer
            $hours_spent = isset($data['hoursSpent']) && is_numeric($data['hoursSpent']) ? intval($data['hoursSpent']) : 4;
            
            // Get task_id if provided (for linking to assigned tasks)
            $task_id = isset($data['taskId']) && is_numeric($data['taskId']) ? intval($data['taskId']) : null;
            
            $stmt = $pdo->prepare("
                INSERT INTO ojt_entries 
                (user_id, task_id, title, description, entry_date, status, hours_spent, supervisor, skills, image_path, image_paths)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $user_id,
                $task_id,
                $data['title'],
                $data['description'],
                $entryDate,
                isset($data['status']) ? $data['status'] : 'pending',
                $hours_spent,
                isset($data['supervisor']) && $data['supervisor'] ? $data['supervisor'] : null,
                isset($data['skills']) && $data['skills'] ? $data['skills'] : null,
                !empty($imagePaths) ? $imagePaths[0] : null,
                $imagePathsJson
            ]);
            
            if (!$result) {
                throw new Exception('Failed to insert entry: ' . implode(' | ', $stmt->errorInfo()));
            }
            
            $newId = $pdo->lastInsertId();
            
            // Update task progress if task_id is provided
            // MODIFIED: Only update progress if the entry is completed
            if ($task_id) {
                $entryStatus = isset($data['status']) ? $data['status'] : 'pending';
                if ($entryStatus === 'completed') {
                    updateTaskProgress($pdo, $task_id);
                }
            }
            
            // Fetch the newly created entry
            $stmt = $pdo->prepare("
                SELECT e.id, e.user_id, e.task_id, e.title, e.description, e.entry_date as entryDate, 
                       e.status, e.hours_spent as hoursSpent, e.supervisor, e.skills, e.image_path, e.image_paths,
                       e.approval_status, e.approval_note, e.approved_by, e.approval_date,
                       a.name as approved_by_name,
                       e.created_at, e.updated_at
                FROM ojt_entries e
                LEFT JOIN admins a ON e.approved_by = a.id
                WHERE e.id = ?
            ");
            $stmt->execute([$newId]);
            $newEntry = $stmt->fetch();
            
            $response['success'] = true;
            $response['message'] = 'Entry created successfully';
            $response['data'] = $newEntry;
            break;
            
        case 'update':
            // Update an existing entry
            $data = json_decode($input, true);
            
            if (!$data) {
                throw new Exception('Invalid JSON input');
            }
            
            if (empty($data['id'])) {
                throw new Exception('Entry ID is required');
            }
            
            // Validate and format date
            if (!empty($data['entryDate'])) {
                $entryDate = $data['entryDate'];
                $dateObj = DateTime::createFromFormat('Y-m-d', $entryDate);
                if (!$dateObj || $dateObj->format('Y-m-d') !== $entryDate) {
                    throw new Exception('Invalid date format. Expected YYYY-MM-DD');
                }
            }
            
            $stmt = $pdo->prepare("SELECT id, task_id, status FROM ojt_entries WHERE id = ? AND user_id = ?");
            $stmt->execute([$data['id'], $user_id]);
            $entry = $stmt->fetch();
            if (!$entry) {
                throw new Exception('Entry not found or unauthorized');
            }
            
            $oldTaskId = $entry['task_id'];
            $oldStatus = $entry['status'];
            $newTaskId = isset($data['taskId']) && is_numeric($data['taskId']) ? intval($data['taskId']) : null;
            $newStatus = isset($data['status']) ? $data['status'] : $oldStatus;
            
            // Handle multiple image uploads
            if (!empty($data['images']) && is_array($data['images'])) {
                $imagePaths = [];
                foreach ($data['images'] as $imageBase64) {
                    $imagePath = handleBase64Image($imageBase64);
                    $imagePaths[] = $imagePath;
                }
                
                $imagePathsJson = json_encode($imagePaths);
                
                $stmt = $pdo->prepare("
                    UPDATE ojt_entries 
                    SET task_id = ?, title = ?, description = ?, entry_date = ?, status = ?, 
                        hours_spent = ?, supervisor = ?, skills = ?, image_path = ?, image_paths = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND user_id = ?
                ");
                
                $stmt->execute([
                    $newTaskId,
                    $data['title'],
                    $data['description'],
                    $data['entryDate'],
                    $newStatus,
                    isset($data['hoursSpent']) && is_numeric($data['hoursSpent']) ? intval($data['hoursSpent']) : 4,
                    isset($data['supervisor']) && $data['supervisor'] ? $data['supervisor'] : null,
                    isset($data['skills']) && $data['skills'] ? $data['skills'] : null,
                    !empty($imagePaths) ? $imagePaths[0] : null,
                    $imagePathsJson,
                    $data['id'],
                    $user_id
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE ojt_entries 
                    SET task_id = ?, title = ?, description = ?, entry_date = ?, status = ?, 
                        hours_spent = ?, supervisor = ?, skills = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND user_id = ?
                ");
                
                $stmt->execute([
                    $newTaskId,
                    $data['title'],
                    $data['description'],
                    $data['entryDate'],
                    $newStatus,
                    isset($data['hoursSpent']) && is_numeric($data['hoursSpent']) ? intval($data['hoursSpent']) : 4,
                    isset($data['supervisor']) && $data['supervisor'] ? $data['supervisor'] : null,
                    isset($data['skills']) && $data['skills'] ? $data['skills'] : null,
                    $data['id'],
                    $user_id
                ]);
            }
            
            // MODIFIED: Update task progress based on status changes
            // If status changed from not-completed to completed, update progress for new task
            $statusChangedToCompleted = ($oldStatus !== 'completed' && $newStatus === 'completed');
            
            // If status changed from completed to not-completed, update progress for old task
            $statusChangedFromCompleted = ($oldStatus === 'completed' && $newStatus !== 'completed');
            
            // If task was changed, update both old and new tasks
            if ($oldTaskId && $oldTaskId != $newTaskId) {
                updateTaskProgress($pdo, $oldTaskId);
            }
            
            if ($newTaskId) {
                // Only update if status is completed or if status changed
                if ($newStatus === 'completed' || $statusChangedToCompleted || $statusChangedFromCompleted) {
                    updateTaskProgress($pdo, $newTaskId);
                }
            }
            
            // Fetch the updated entry
            $stmt = $pdo->prepare("
                SELECT e.id, e.user_id, e.task_id, e.title, e.description, e.entry_date as entryDate, 
                       e.status, e.hours_spent as hoursSpent, e.supervisor, e.skills, e.image_path, e.image_paths,
                       e.approval_status, e.approval_note, e.approved_by, e.approval_date,
                       a.name as approved_by_name,
                       e.created_at, e.updated_at
                FROM ojt_entries e
                LEFT JOIN admins a ON e.approved_by = a.id
                WHERE e.id = ?
            ");
            $stmt->execute([$data['id']]);
            $updatedEntry = $stmt->fetch();
            
            $response['success'] = true;
            $response['message'] = 'Entry updated successfully';
            $response['data'] = $updatedEntry;
            break;
            
        case 'delete':
            $data = json_decode($input, true);
            
            if (!$data || empty($data['id'])) {
                throw new Exception('Entry ID is required');
            }
            
            // Get entry info before deletion
            $stmt = $pdo->prepare("SELECT task_id, status FROM ojt_entries WHERE id = ? AND user_id = ?");
            $stmt->execute([$data['id'], $user_id]);
            $entry = $stmt->fetch();
            
            if (!$entry) {
                throw new Exception('Entry not found or unauthorized');
            }
            
            $taskId = $entry['task_id'];
            $entryStatus = $entry['status'];
            
            $stmt = $pdo->prepare("DELETE FROM ojt_entries WHERE id = ? AND user_id = ?");
            $result = $stmt->execute([$data['id'], $user_id]);
            
            if (!$result) {
                throw new Exception('Failed to delete entry');
            }
            
            // MODIFIED: Update task progress only if the deleted entry was completed
            if ($taskId && $entryStatus === 'completed') {
                updateTaskProgress($pdo, $taskId);
            }
            
            $response['success'] = true;
            $response['message'] = 'Entry deleted successfully';
            break;
            
        case 'get_assigned_tasks':
            // Get all tasks assigned to this user that have been accepted and are not completed
            try {
                $stmt = $pdo->prepare("
                    SELECT 
                        t.id,
                        t.title,
                        t.description,
                        t.due_date,
                        t.priority,
                        t.progress,
                        t.accepted_at,
                        a.name as assigned_by_name,
                        COUNT(oe.id) as entry_count,
                        SUM(CASE WHEN oe.status = 'completed' THEN 1 ELSE 0 END) as completed_entries
                    FROM tasks t
                    LEFT JOIN admins a ON a.id = t.assigned_by
                    LEFT JOIN ojt_entries oe ON oe.task_id = t.id
                    WHERE t.assignee_id      = ?
                      AND t.accepted_status  = 'accepted'
                      AND t.status          != 'completed'
                    GROUP BY t.id
                    ORDER BY t.due_date ASC, t.priority DESC
                ");
                $stmt->execute([$user_id]);
                $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'data'    => $tasks
                ]);
            } catch (Exception $e) {
                error_log("get_assigned_tasks error: " . $e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to load assigned tasks'
                ]);
            }
            exit;
            
        case 'stats':
            // Get statistics for the logged-in user's entries
            try {
                $stmt = $pdo->prepare("
                    SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(hours_spent) as total_hours
                    FROM ojt_entries
                    WHERE user_id = ?
                ");
                $stmt->execute([$user_id]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $response['success'] = true;
                $response['data'] = [
                    'total' => (int)$stats['total'],
                    'completed' => (int)$stats['completed'],
                    'in_progress' => (int)$stats['in_progress'],
                    'pending' => (int)$stats['pending'],
                    'total_hours' => (int)$stats['total_hours']
                ];
            } catch (Exception $e) {
                error_log("stats error: " . $e->getMessage());
                $response['success'] = false;
                $response['message'] = 'Failed to load statistics';
            }
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    error_log("API Error: " . $e->getMessage());
}

echo json_encode($response);

/**
 * Handle base64 encoded image upload
 */
function handleBase64Image($base64String) {
    // Remove data URI prefix if present
    if (strpos($base64String, 'data:image') === 0) {
        $base64String = preg_replace('/^data:image\/\w+;base64,/', '', $base64String);
    }
    
    $imageData = base64_decode($base64String);
    if ($imageData === false) {
        throw new Exception('Invalid image data');
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.png';
    $filepath = UPLOAD_PATH . $filename;
    
    // Create uploads directory if it doesn't exist
    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0777, true);
    }
    
    // Save image
    if (file_put_contents($filepath, $imageData) === false) {
        throw new Exception('Failed to save image');
    }
    
    return $filename;
}


/**
 * Update task progress based on COMPLETED entries only
 * MODIFIED: Only count completed entries for progress calculation
 */
function updateTaskProgress($pdo, $taskId) {
    try {
        // Get task details including start_date, due_date, and estimated_hours
        $stmt = $pdo->prepare("
            SELECT 
                id,
                start_date,
                due_date,
                accepted_at,
                estimated_hours,
                created_at
            FROM tasks 
            WHERE id = ?
        ");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$task) {
            error_log("Task not found: $taskId");
            return false;
        }
        
        // Determine the start date
        // Priority: start_date > accepted_at date > created_at date
        $startDate = null;
        if ($task['start_date']) {
            $startDate = new DateTime($task['start_date']);
        } elseif ($task['accepted_at']) {
            $startDate = new DateTime(date('Y-m-d', strtotime($task['accepted_at'])));
        } else {
            $startDate = new DateTime(date('Y-m-d', strtotime($task['created_at'])));
        }
        
        // Get due date
        $dueDate = $task['due_date'] ? new DateTime($task['due_date']) : null;
        
        // MODIFIED: Calculate total hours worked ONLY from COMPLETED entries
        $stmt = $pdo->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN status = 'completed' THEN hours_spent ELSE 0 END), 0) as total_hours,
                COUNT(*) as total_entries,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_entries
            FROM ojt_entries
            WHERE task_id = ?
        ");
        $stmt->execute([$taskId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalHoursWorked = floatval($result['total_hours']);
        $totalEntries = intval($result['total_entries']);
        $completedEntries = intval($result['completed_entries']);
        
        // Calculate progress based on different methods
        $progress = 0;
        $estimatedTotalHours = 0;
        
        // Method 1: If estimated_hours is set and > 0, use that (highest priority)
        if (!empty($task['estimated_hours']) && $task['estimated_hours'] > 0) {
            $estimatedTotalHours = floatval($task['estimated_hours']);
            $progress = min(100, ($totalHoursWorked / $estimatedTotalHours) * 100);
            error_log("Task $taskId: Using estimated hours ($estimatedTotalHours hrs). Completed hours: $totalHoursWorked hrs = " . round($progress, 2) . "%");
        }
        // Method 2: Calculate based on date range (working days × 8 hours per day)
        elseif ($dueDate && $startDate <= $dueDate) {
            // Calculate working days between start and due date
            $workingDays = calculateWorkingDays($startDate, $dueDate);
            
            // Assume 8 working hours per day
            $estimatedTotalHours = $workingDays * 8;
            
            if ($estimatedTotalHours > 0) {
                $progress = min(100, ($totalHoursWorked / $estimatedTotalHours) * 100);
                error_log("Task $taskId: Using date range ($workingDays working days = $estimatedTotalHours hrs). Completed hours: $totalHoursWorked hrs = " . round($progress, 2) . "%");
            } else {
                // If there are no working days, but hours are logged, set to 100%
                $progress = $totalHoursWorked > 0 ? 100 : 0;
                error_log("Task $taskId: No working days calculated. Progress set to: $progress%");
            }
        }
        // Method 3: Fallback - use a default of 40 hours (1 work week)
        else {
            $estimatedTotalHours = 40;
            $progress = min(100, ($totalHoursWorked / $estimatedTotalHours) * 100);
            error_log("Task $taskId: Using fallback (40 hrs). Completed hours: $totalHoursWorked hrs = " . round($progress, 2) . "%");
        }
        
        // Round to 2 decimal places
        $progress = round($progress, 2);
        
        // Update the task with new progress and actual hours (only from completed entries)
        $stmt = $pdo->prepare("
            UPDATE tasks 
            SET 
                actual_hours = ?,
                progress = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$totalHoursWorked, $progress, $taskId]);
        
        error_log("Task $taskId progress updated: $totalHoursWorked completed hrs, $progress% complete ($completedEntries/$totalEntries entries completed)");
        
        return true;
        
    } catch (Exception $e) {
        error_log("Error updating task progress: " . $e->getMessage());
        return false;
    }
}

/**
 * Calculate working days between two dates (excluding weekends)
 * @param DateTime $startDate
 * @param DateTime $endDate
 * @return int Number of working days (Monday to Friday)
 */
function calculateWorkingDays($startDate, $endDate) {
    $workingDays = 0;
    $currentDate = clone $startDate;
    
    while ($currentDate <= $endDate) {
        // Check if it's a weekday (Monday = 1, Sunday = 7)
        $dayOfWeek = $currentDate->format('N');
        if ($dayOfWeek >= 1 && $dayOfWeek <= 5) { // Monday to Friday
            $workingDays++;
        }
        $currentDate->modify('+1 day');
    }
    
    return $workingDays;
}
?>