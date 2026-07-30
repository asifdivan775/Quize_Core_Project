<?php
/**
 * AJAX Handler: Finalize Quiz Submission
 */

require_once __DIR__ . '/../includes/functions.php';

if (!isStudentLoggedIn()) {
    json_response('error', 'Unauthorized access.');
}

$attempt_id = intval($_POST['attempt_id'] ?? 0);
$status = sanitize_input($_POST['status'] ?? 'completed');

if (!$attempt_id) {
    json_response('error', 'Invalid attempt ID.');
}

$db = getDB();

// Verify ownership
$stmt = $db->prepare("SELECT id, quiz_id, status FROM quiz_attempts WHERE id = ? AND student_id = ?");
$stmt->execute([$attempt_id, $_SESSION['user_id']]);
$attempt = $stmt->fetch();

if (!$attempt) {
    json_response('error', 'Attempt record not found.');
}

// Update status if passed specifically (e.g., terminated_cheating or timed_out)
if (in_array($status, ['completed', 'terminated_cheating', 'timed_out'])) {
    $db->prepare("UPDATE quiz_attempts SET status = ? WHERE id = ?")->execute([$status, $attempt_id]);
}

// Calculate scores and store grade & percentage
calculate_and_finalize_attempt($attempt_id);

log_activity('student', $_SESSION['user_id'], 'Submitted Quiz', "Attempt ID: {$attempt_id} | Status: {$status}");

json_response('success', 'Quiz submitted successfully.', ['attempt_id' => $attempt_id]);
?>
