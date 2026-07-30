<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';

if (isset($_SESSION['user_id'])) {
    log_activity($_SESSION['user_role'] ?? 'user', $_SESSION['user_id'], 'Logout', 'User logged out.');
}

session_unset();
session_destroy();

header("Location: index.php");
exit;
?>
