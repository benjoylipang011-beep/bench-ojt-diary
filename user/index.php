<?php

require_once '../includes/session.php';

if (!isLoggedIn()) {
    
    header('Location: ../auth/login.php');
    exit();
}
if (isAdmin()) {
  
    header('Location: ../admin/index.php');
    exit();
}
header('Location: dashboard.php');
exit();
?>