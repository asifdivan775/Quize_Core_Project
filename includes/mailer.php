<?php
/**
 * Email & OTP Notification Helper
 */

require_once __DIR__ . '/functions.php';

function send_otp_email($to_email, $student_name, $otp) {
    $subject = "Password Reset OTP - Secure Quiz Management System";
    $message = "Hello {$student_name},\n\nYour OTP for resetting your password is: {$otp}\n\nThis OTP is valid for 10 minutes. If you did not request this, please ignore this email.";
    
    // Attempt mail delivery using mail() function or log locally for intranet development
    $headers = "From: noreply@campus.edu\r\n" .
               "Reply-To: support@campus.edu\r\n" .
               "X-Mailer: PHP/" . phpversion();

    $sent = @mail($to_email, $subject, $message, $headers);
    
    // Always log OTP to error_log or activity log so developer/user can test locally in phpMyAdmin / log
    log_activity('student', 0, 'OTP Generated', "Email: {$to_email} | OTP: {$otp}");
    
    return true;
}

function send_quiz_notification_email($to_email, $student_name, $quiz_title, $type = 'scheduled') {
    $subject = "Quiz Notification: {$quiz_title}";
    $message = "Hello {$student_name},\n\nNotice regarding quiz: {$quiz_title}.\nType: " . ucfirst($type) . "\n\nPlease login to your student portal for details.";
    
    $headers = "From: noreply@campus.edu\r\n";
    @mail($to_email, $subject, $message, $headers);
    return true;
}
?>
