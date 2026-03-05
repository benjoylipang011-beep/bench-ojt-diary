<?php

if (isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'profile.php' && basename($_SERVER['PHP_SELF']) != 'logout.php') {
    
  
    require_once dirname(__FILE__) . '/../config/config.php';
    
    try {
        $stmt = $pdo->prepare("SELECT phone, department, student_id, company, position, supervisor, start_date, end_date FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $profileData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($profileData) {
        
            $requiredFields = ['phone', 'department', 'student_id', 'company', 'position', 'supervisor', 'start_date', 'end_date'];
            $isProfileComplete = true;
            
            foreach ($requiredFields as $field) {
                if (empty($profileData[$field])) {
                    $isProfileComplete = false;
                    break;
                }
            }
            
            if (!$isProfileComplete) {
                $_SESSION['force_profile_completion'] = true;
                $_SESSION['redirect_message'] = 'Please complete your personal information before accessing this page.';
                
                
                $currentDir = dirname($_SERVER['PHP_SELF']);
                if (strpos($currentDir, '/user') !== false) {
                    header('Location: profile.php');
                } else {
                    header('Location: /BENCH_OJT_JOURNEY/user/profile.php');
                }
                exit();
            }
        }
    } catch (Exception $e) {
        
        error_log("Profile guard error: " . $e->getMessage());
    }
}
?>