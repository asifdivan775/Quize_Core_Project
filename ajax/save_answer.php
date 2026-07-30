<?php
/**
 * AJAX Handler: Auto-Save Answer Choice
 */

require_once __DIR__ . '/../includes/functions.php';

if (!isStudentLoggedIn()) {
    json_response('error', 'Unauthorized access.');
}

$attempt_id = intval($_POST['attempt_id'] ?? 0);
$question_id = intval($_POST['question_id'] ?? 0);
$selected_options = sanitize_input($_POST['selected_options'] ?? '');
$text_answer = sanitize_input($_POST['text_answer'] ?? '');

if (!$attempt_id || !$question_id) {
    json_response('error', 'Invalid parameter.');
}

$db = getDB();

// Verify attempt belongs to logged in student and is in_progress
$stmt = $db->prepare("SELECT id, status FROM quiz_attempts WHERE id = ? AND student_id = ?");
$stmt->execute([$attempt_id, $_SESSION['user_id']]);
$attempt = $stmt->fetch();

if (!$attempt || $attempt['status'] !== 'in_progress') {
    json_response('error', 'Quiz attempt is closed or invalid.');
}

// Upsert into answers table
$stmt = $db->prepare("INSERT INTO answers (attempt_id, question_id, selected_option_ids, text_answer) 
                      VALUES (?, ?, ?, ?) 
                      ON DUPLICATE KEY UPDATE selected_option_ids = VALUES(selected_option_ids), text_answer = VALUES(text_answer), saved_at = NOW()");

if ($stmt->execute([$attempt_id, $question_id, $selected_options, $text_answer])) {
    json_response('success', 'Answer saved.');
} else {
    json_response('error', 'Failed to save answer.');
}
?>
