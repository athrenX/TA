<?php
// logout.php

session_start();

// Log logout action before destroying session
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/../includes/config.php';
    $log_query = "INSERT INTO admin_logs (admin_id, action, target_table, ip_address, user_agent)
                 VALUES ('{$_SESSION['user_id']}', 'LOGOUT', 'users',
                        '{$_SERVER['REMOTE_ADDR']}', '{$_SERVER['HTTP_USER_AGENT']}')";
    executeQuery($log_query);
}

// 1. Hapus semua variabel sesi
$_SESSION = array();

// 2. Hancurkan sesi
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// 3. Redirect ke halaman yang diinginkan jika ada parameter 'redirect', jika tidak ke index.php
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '../index.php';
header('Location: ' . $redirect);
exit;
?>