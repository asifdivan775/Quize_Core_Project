<?php
/**
 * System Core Helper Functions
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function json_response($status, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode(array_merge([
        'status' => $status,
        'message' => $message
    ], $data));
    exit;
}

function log_activity($user_type, $user_id, $action, $details = '') {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO activity_logs (user_type, user_id, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_type, $user_id, $action, $details, get_client_ip()]);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

function create_notification($user_type, $user_id, $title, $message, $type = 'info') {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO notifications (user_type, user_id, title, message, type) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_type, $user_id, $title, $message, $type]);
    } catch (Exception $e) {
        error_log("Notification Error: " . $e->getMessage());
    }
}

/**
 * Check if student has already attempted a quiz
 */
function get_student_quiz_attempt($student_id, $quiz_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM quiz_attempts WHERE student_id = ? AND quiz_id = ? LIMIT 1");
    $stmt->execute([$student_id, $quiz_id]);
    return $stmt->fetch();
}

/**
 * Calculate & finalize Quiz Attempt Score
 */
function calculate_and_finalize_attempt($attempt_id) {
    $db = getDB();
    
    // Fetch attempt info
    $stmt = $db->prepare("SELECT a.*, q.correct_mark, q.negative_mark, q.total_marks, q.passing_marks 
                          FROM quiz_attempts a 
                          JOIN quizzes q ON a.quiz_id = q.id 
                          WHERE a.id = ?");
    $stmt->execute([$attempt_id]);
    $attempt = $stmt->fetch();

    if (!$attempt) return false;

    // Fetch all questions for this quiz
    $q_stmt = $db->prepare("SELECT id, question_type, mark FROM questions WHERE quiz_id = ?");
    $q_stmt->execute([$attempt['quiz_id']]);
    $questions = $q_stmt->fetchAll();
    
    $total_questions = count($questions);
    $correct_count = 0;
    $wrong_count = 0;
    $unattempted_count = 0;
    $total_score = 0.0;

    foreach ($questions as $q) {
        // Fetch student's answer for this question
        $ans_stmt = $db->prepare("SELECT * FROM answers WHERE attempt_id = ? AND question_id = ?");
        $ans_stmt->execute([$attempt_id, $q['id']]);
        $user_ans = $ans_stmt->fetch();

        if (!$user_ans || (empty($user_ans['selected_option_ids']) && empty($user_ans['text_answer']))) {
            $unattempted_count++;
            continue;
        }

        // Check correctness based on type
        $is_correct = false;
        $q_mark = floatval($q['mark'] > 0 ? $q['mark'] : $attempt['correct_mark']);
        $neg_mark = floatval($attempt['negative_mark']);

        if ($q['question_type'] === 'fill_blank') {
            $opt_stmt = $db->prepare("SELECT option_text FROM options WHERE question_id = ? AND is_correct = 1 LIMIT 1");
            $opt_stmt->execute([$q['id']]);
            $correct_opt = $opt_stmt->fetch();
            
            if ($correct_opt && strtolower(trim($user_ans['text_answer'])) === strtolower(trim($correct_opt['option_text']))) {
                $is_correct = true;
            }
        } elseif ($q['question_type'] === 'multi_select') {
            // Fetch all correct options
            $opt_stmt = $db->prepare("SELECT id FROM options WHERE question_id = ? AND is_correct = 1");
            $opt_stmt->execute([$q['id']]);
            $correct_ids = array_column($opt_stmt->fetchAll(), 'id');
            
            $user_selected_ids = array_map('intval', explode(',', $user_ans['selected_option_ids']));
            sort($correct_ids);
            sort($user_selected_ids);

            if ($correct_ids == $user_selected_ids) {
                $is_correct = true;
            }
        } else { // MCQ & True/False
            $selected_id = intval($user_ans['selected_option_ids']);
            $opt_stmt = $db->prepare("SELECT is_correct FROM options WHERE id = ? AND question_id = ?");
            $opt_stmt->execute([$selected_id, $q['id']]);
            $opt = $opt_stmt->fetch();
            if ($opt && $opt['is_correct'] == 1) {
                $is_correct = true;
            }
        }

        if ($is_correct) {
            $correct_count++;
            $marks_awarded = $q_mark;
            $total_score += $q_mark;
        } else {
            $wrong_count++;
            $marks_awarded = -$neg_mark;
            $total_score -= $neg_mark;
        }

        // Update answer entry
        $upd_ans = $db->prepare("UPDATE answers SET is_correct = ?, marks_awarded = ? WHERE id = ?");
        $upd_ans->execute([$is_correct ? 1 : 0, $marks_awarded, $user_ans['id']]);
    }

    if ($total_score < 0) $total_score = 0; // Floor at 0
    $percentage = ($attempt['total_marks'] > 0) ? round(($total_score / $attempt['total_marks']) * 100, 2) : 0;

    // Grade calculation
    if ($percentage >= 90) $grade = 'A+';
    elseif ($percentage >= 80) $grade = 'A';
    elseif ($percentage >= 70) $grade = 'B';
    elseif ($percentage >= 60) $grade = 'C';
    elseif ($percentage >= 50) $grade = 'D';
    else $grade = 'F';

    $status = ($attempt['status'] === 'terminated_cheating') ? 'terminated_cheating' : 'completed';

    // Update attempt
    $upd_att = $db->prepare("UPDATE quiz_attempts SET 
        submit_time = NOW(), 
        end_time = NOW(),
        score = ?, 
        total_questions = ?, 
        correct_answers = ?, 
        wrong_answers = ?, 
        unattempted = ?, 
        percentage = ?, 
        grade = ?, 
        status = ? 
        WHERE id = ?");
    $upd_att->execute([$total_score, $total_questions, $correct_count, $wrong_count, $unattempted_count, $percentage, $grade, $status, $attempt_id]);

    // Recalculate rankings for this quiz
    update_quiz_rankings($attempt['quiz_id']);

    return true;
}

/**
 * Update Leaderboard rankings for a quiz
 */
function update_quiz_rankings($quiz_id) {
    $db = getDB();
    // Fetch attempts ordered by score desc, time taken asc
    $stmt = $db->prepare("SELECT a.id, a.student_id, a.score, a.percentage, TIMESTAMPDIFF(SECOND, a.start_time, a.submit_time) as time_taken, s.department 
                          FROM quiz_attempts a
                          JOIN students s ON a.student_id = s.id
                          WHERE a.quiz_id = ? AND a.status IN ('completed', 'terminated_cheating')
                          ORDER BY a.score DESC, time_taken ASC");
    $stmt->execute([$quiz_id]);
    $rank_rows = $stmt->fetchAll();

    // Clear old rankings
    $db->prepare("DELETE FROM rankings WHERE quiz_id = ?")->execute([$quiz_id]);

    $rank = 1;
    $ins = $db->prepare("INSERT INTO rankings (quiz_id, student_id, score, percentage, time_taken_seconds, rank, department) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($rank_rows as $row) {
        $ins->execute([
            $quiz_id, 
            $row['student_id'], 
            $row['score'], 
            $row['percentage'], 
            $row['time_taken'] ?? 0, 
            $rank++, 
            $row['department']
        ]);
    }
}
?>
