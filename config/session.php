<?php
/**
 * Session Security & Auth Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function getCsrfToken() {
    return $_SESSION['csrf_token'] ?? '';
}

function verifyCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Session Timeout Management (30 minutes)
$timeout_duration = 1800; // 30 mins
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// Auth Guard Helpers
function isAdminLoggedIn() {
    return isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['superadmin', 'admin', 'moderator']);
}

function isStudentLoggedIn() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student';
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header("Location: ../login.php?error=" . urlencode("Admin authentication required."));
        exit;
    }
}

function requireStudent() {
    if (!isStudentLoggedIn()) {
        header("Location: ../student_login.php?error=" . urlencode("Student login required."));
        exit;
    }
}
?>
