<?php
// Skip security check untuk logout
define('SKIP_SECURITY_CHECK', true);

session_start();
require_once 'includes/security.php';

// Log logout event
if (isset($_SESSION['admin_username'])) {
    AdminSecurity::logSecurityEvent('LOGOUT', ['username' => $_SESSION['admin_username']]);
}

// Secure session destruction
AdminSecurity::destroySession();

// Redirect to login page dengan pesan
header('Location: login.php?reason=logged_out');
exit;
?>