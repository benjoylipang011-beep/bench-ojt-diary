<?php
/**
 * Helper function to check if user has completed their personal information
 * This can be included in any file that needs to check profile completion
 */

function isProfileComplete($user) {
    // Required fields that must be filled for profile to be considered complete
    $requiredFields = [
        'phone',
        'department', 
        'student_id',
        'company',
        'position',
        'supervisor',
        'start_date',
        'end_date'
    ];
    
    // Check if all required fields are filled
    foreach ($requiredFields as $field) {
        if (empty($user[$field])) {
            return false;
        }
    }
    
    return true;
}

/**
 * Check if user needs to complete profile and redirect if necessary
 * Call this function after login to enforce profile completion
 */
function checkAndRedirectToProfile($user, $currentPage = '') {
    // Don't redirect if already on profile page or logout
    if ($currentPage === 'profile' || $currentPage === 'logout') {
        return;
    }
    
    // Check if profile is complete
    if (!isProfileComplete($user)) {
        // Set a session flag to show a message on profile page
        $_SESSION['force_profile_completion'] = true;
        $_SESSION['redirect_message'] = 'Please complete your personal information before accessing other features.';
        
        // Redirect to profile page
        header('Location: /BENCH_OJT_JOURNEY/user/profile.php');
        exit();
    }
}
?>