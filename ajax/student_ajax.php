<?php
/**
 * AJAX Handler: Student AJAX Operations
 */

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';

$action = sanitize_input($_POST['action'] ?? $_GET['action'] ?? '');
$db = getDB();

switch ($action) {
    case 'request_otp':
        $identifier = sanitize_input($_POST['identifier'] ?? ''); // Student ID or Email
        
        $stmt = $db->prepare("SELECT id, name, email FROM students WHERE (student_id = ? OR email = ?) AND status = 'active' LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $student = $stmt->fetch();

        if (!$student) {
            json_response('error', 'Student record not found or account is inactive.');
        }

        $otp = sprintf("%06d", mt_rand(100000, 999999));
        $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        $upd = $db->prepare("UPDATE students SET reset_otp = ?, otp_expiry = ? WHERE id = ?");
        $upd->execute([$otp, $expiry, $student['id']]);

        send_otp_email($student['email'], $student['name'], $otp);

        json_response('success', "OTP has been generated and sent to email: {$student['email']} (Simulated OTP: {$otp}).", [
            'email' => $student['email'],
            'simulated_otp' => $otp
        ]);
        break;

    case 'reset_password_otp':
        $identifier = sanitize_input($_POST['identifier'] ?? '');
        $otp = sanitize_input($_POST['otp'] ?? '');
        $new_password = $_POST['new_password'] ?? '';

        if (strlen($new_password) < 6) {
            json_response('error', 'Password must be at least 6 characters long.');
        }

        $stmt = $db->prepare("SELECT id, otp_expiry FROM students WHERE (student_id = ? OR email = ?) AND reset_otp = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier, $otp]);
        $student = $stmt->fetch();

        if (!$student) {
            json_response('error', 'Invalid OTP code.');
        }

        if (strtotime($student['otp_expiry']) < time()) {
            json_response('error', 'OTP code has expired. Please request a new OTP.');
        }

        $hashed = password_hash($new_password, PASSWORD_BCRYPT);
        $upd = $db->prepare("UPDATE students SET password = ?, reset_otp = NULL, otp_expiry = NULL WHERE id = ?");
        $upd->execute([$hashed, $student['id']]);

        log_activity('student', $student['id'], 'Password Reset via OTP', 'Password reset successfully.');
        json_response('success', 'Your password has been reset successfully. You can now login.');
        break;

    default:
        json_response('error', 'Invalid student action.');
}
?>
