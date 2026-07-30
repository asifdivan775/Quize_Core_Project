<?php
/**
 * AJAX Handler: Admin Operations
 */

require_once __DIR__ . '/../includes/functions.php';

if (!isAdminLoggedIn()) {
    json_response('error', 'Unauthorized admin access.');
}

$action = sanitize_input($_POST['action'] ?? '');
$db = getDB();

switch ($action) {
    case 'reset_attempt':
        $student_id = intval($_POST['student_id'] ?? 0);
        $quiz_id = intval($_POST['quiz_id'] ?? 0);
        
        if (!$student_id || !$quiz_id) {
            json_response('error', 'Invalid student or quiz ID.');
        }

        // Delete existing attempt & related answers and warnings
        $stmt = $db->prepare("DELETE FROM quiz_attempts WHERE student_id = ? AND quiz_id = ?");
        if ($stmt->execute([$student_id, $quiz_id])) {
            // Recalculate rankings
            update_quiz_rankings($quiz_id);

            log_activity('admin', $_SESSION['user_id'], 'Reset Quiz Attempt', "Student ID: {$student_id}, Quiz ID: {$quiz_id}");
            json_response('success', 'Student quiz attempt has been reset successfully. They can now re-take the quiz.');
        } else {
            json_response('error', 'Failed to reset attempt.');
        }
        break;

    case 'toggle_student_status':
        $student_id = intval($_POST['student_id'] ?? 0);
        $status = sanitize_input($_POST['status'] ?? 'active');

        if (!in_array($status, ['active', 'blocked', 'inactive'])) {
            json_response('error', 'Invalid status.');
        }

        $stmt = $db->prepare("UPDATE students SET status = ? WHERE id = ?");
        if ($stmt->execute([$status, $student_id])) {
            log_activity('admin', $_SESSION['user_id'], 'Updated Student Status', "Student ID: {$student_id} set to {$status}");
            json_response('success', "Student status updated to {$status}.");
        } else {
            json_response('error', 'Failed to update student status.');
        }
        break;

    case 'delete_quiz':
        $quiz_id = intval($_POST['quiz_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM quizzes WHERE id = ?");
        if ($stmt->execute([$quiz_id])) {
            log_activity('admin', $_SESSION['user_id'], 'Deleted Quiz', "Quiz ID: {$quiz_id}");
            json_response('success', 'Quiz deleted successfully.');
        } else {
            json_response('error', 'Failed to delete quiz.');
        }
        break;

    case 'delete_question':
        $question_id = intval($_POST['question_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM questions WHERE id = ?");
        if ($stmt->execute([$question_id])) {
            log_activity('admin', $_SESSION['user_id'], 'Deleted Question', "Question ID: {$question_id}");
            json_response('success', 'Question deleted successfully.');
        } else {
            json_response('error', 'Failed to delete question.');
        }
        break;

    default:
        json_response('error', 'Invalid admin action.');
}
?>
