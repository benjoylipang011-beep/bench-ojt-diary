<?php
// test_in_progress.php - Update an entry to in_progress for testing

require_once '../config/config.php';

try {
    $pdo = getPDOConnection();
    
    // Update the first completed entry to in_progress
    $stmt = $pdo->prepare("
        UPDATE ojt_entries 
        SET status = 'in_progress' 
        WHERE user_id = ? AND status = 'completed'
        LIMIT 3
    ");
    
    // Get current logged in user ID or use user 5 for testing
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 5;
    $result = $stmt->execute([$user_id]);
    
    if ($result) {
        $count = $stmt->rowCount();
        echo json_encode([
            'success' => true,
            'message' => "Updated $count entries to in_progress status",
            'updated' => $count
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update entries'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
