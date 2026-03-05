<?php
// progress.php - Task Progress Tracking
require_once '../../includes/session.php';
requireAdmin();
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $_SESSION['theme'] ?? 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Progress - Bench OJT Journey</title>
    <link rel="stylesheet" href="../../assets/css/admin-main.css">
    <link rel="stylesheet" href="../../assets/css/task-management.css">
</head>
<body>
    <div class="admin-container">
        <?php include '../admin_sidebar.php'; ?>
        <main class="main-content-wrapper">
            <div class="mobile-header">
                <h1>Progress Tracking</h1>
            </div>
            <div class="dashboard-container">
                <h2>Task Progress Tracking (Coming Soon)</h2>
                <p>Monitor task progress and completion rates.</p>
            </div>
        </main>
    </div>
</body>
</html>