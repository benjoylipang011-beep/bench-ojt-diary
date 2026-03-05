<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/session.php';


if (!isLoggedIn()) {
   
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    
  
    header('Location: ../auth/login.php');
    exit();
}


if (isAdmin()) {
    
    header('Location: ../admin/index.php');
    exit();
}


?>