<?php
/**
 * AJAX Handler: Log Anti-Cheating Warning & Auto-Terminate on 3rd Warning
 */

require_once __DIR__ . '/../includes/functions.php';

if (!isStudentLoggedIn()) {
    json_response('error', 'Unauthorized access.');
}

$attempt_id = intval($_POST['attempt_id'] ?? 0);
$quiz_id = intval($_POST['quiz_id'] ?? 0);
$warning_type = sanitize_input($_POST['warning_type'] ?? 'unknown');
$warning_number = intval($_POST['warning_number'] ?? 1);
$details = sanitize_input($_POST['details'] ?? '');

if (!$attempt_id || !$quiz_id) {
    json_response('error', 'Invalid input data.');
}

$db = getDB();
$student_id = $_SESSION['user_id'];
$ip = get_client_ip();

// Insert into warnings table
$stmt = $db->prepare("INSERT INTO warnings (attempt_id, student_id, quiz_id, warning_type, warning_number, ip_address, details) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$attempt_id, $student_id, $quiz_id, $warning_type, $warning_number, $ip, $details]);

// Update warning count in quiz_attempts
$upd = $db->prepare("UPDATE quiz_attempts SET warning_count = ? WHERE id = ? AND student_id = ?");
$upd->execute([$warning_number, $attempt_id, $student_id]);

// Log activity
log_activity('student', $student_id, 'Anti-Cheat Warning', "Warning #{$warning_number} ({$warning_type}): {$details}");

// If warning count is 3 or more, terminate quiz immediately
if ($warning_number >= 3) {
    $term = $db->prepare("UPDATE quiz_attempts SET status = 'terminated_cheating' WHERE id = ?");
    $term->execute([$attempt_id]);
    calculate_and_finalize_attempt($attempt_id);
    
    json_response('terminated', 'Quiz terminated due to multiple cheating violations.', [
        'attempt_id' => $attempt_id,
        'warnings' => $warning_number
    ]);
}

json_response('success', 'Warning recorded.', ['warning_number' => $warning_number]);
?>
