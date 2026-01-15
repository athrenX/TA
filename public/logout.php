<?php
/**
 * Logout Script
 * Simple logout functionality
 */
require_once 'includes/config.php';

startSession();

// Log logout activity
if (isLoggedIn()) {
    $user_id = $_SESSION['user_id'];
    $log_query = "INSERT INTO admin_logs (admin_id, action, target_table, ip_address, user_agent) 
                 VALUES ('$user_id', 'LOGOUT', 'users', '{$_SERVER['REMOTE_ADDR']}', '{$_SERVER['HTTP_USER_AGENT']}')";
    executeQuery($log_query);
}

// Destroy session
session_destroy();

// Redirect with message
header('Location: index.php?message=You have been logged out successfully');
exit();
?>
