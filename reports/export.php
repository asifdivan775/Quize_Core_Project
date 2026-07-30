<?php
/**
 * Export Handler: CSV & Printable PDF Generation
 */

require_once __DIR__ . '/../includes/functions.php';

$type = sanitize_input($_GET['type'] ?? '');
$db = getDB();

switch ($type) {
    case 'students_csv':
        requireAdmin();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=Students_Export_' . date('Y-m-d') . '.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Student_ID', 'Name', 'Email', 'Phone', 'Department', 'Batch', 'Status', 'Registered_At']);

        $rows = $db->query("SELECT id, student_id, name, email, phone, department, batch, status, created_at FROM students ORDER BY id ASC")->fetchAll();
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;

    case 'quiz_attempts_csv':
        requireAdmin();
        $quiz_id = intval($_GET['quiz_id'] ?? 0);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=Quiz_Attempts_' . date('Y-m-d') . '.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Attempt_ID', 'Student_ID', 'Student_Name', 'Quiz_Title', 'Score', 'Percentage', 'Grade', 'Status', 'Warnings', 'IP_Address', 'Submit_Time']);

        $sql = "SELECT a.id, s.student_id, s.name as student_name, q.title as quiz_title, a.score, a.percentage, a.grade, a.status, a.warning_count, a.ip_address, a.submit_time 
                FROM quiz_attempts a 
                JOIN students s ON a.student_id = s.id 
                JOIN quizzes q ON a.quiz_id = q.id";
        if ($quiz_id) $sql .= " WHERE a.quiz_id = {$quiz_id}";
        $sql .= " ORDER BY a.id DESC";

        $rows = $db->query($sql)->fetchAll();
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;

    case 'warnings_csv':
        requireAdmin();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=Anti_Cheating_Violations_' . date('Y-m-d') . '.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Warning_ID', 'Timestamp', 'Student_ID', 'Student_Name', 'Quiz_Title', 'Warning_Number', 'Violation_Type', 'IP_Address', 'Details']);

        $rows = $db->query("SELECT w.id, w.timestamp, s.student_id, s.name as student_name, q.title as quiz_title, w.warning_number, w.warning_type, w.ip_address, w.details 
                            FROM warnings w 
                            JOIN students s ON w.student_id = s.id 
                            JOIN quizzes q ON w.quiz_id = q.id 
                            ORDER BY w.timestamp DESC")->fetchAll();
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;

    case 'questions_csv':
        requireAdmin();
        $quiz_id = intval($_GET['quiz_id'] ?? 0);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=Questions_Export_' . date('Y-m-d') . '.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Question_Text', 'Question_Type', 'Mark', 'Explanation', 'Option1', 'Option2', 'Option3', 'Option4', 'Correct_Option_Numbers']);

        $sql = "SELECT id, question_text, question_type, mark, explanation FROM questions";
        if ($quiz_id) $sql .= " WHERE quiz_id = {$quiz_id}";
        $questions = $db->query($sql)->fetchAll();

        foreach ($questions as $q) {
            $opts = $db->prepare("SELECT option_text, is_correct FROM options WHERE question_id = ? ORDER BY id ASC");
            $opts->execute([$q['id']]);
            $opt_rows = $opts->fetchAll();

            $o1 = $opt_rows[0]['option_text'] ?? '';
            $o2 = $opt_rows[1]['option_text'] ?? '';
            $o3 = $opt_rows[2]['option_text'] ?? '';
            $o4 = $opt_rows[3]['option_text'] ?? '';

            $correct_idxs = [];
            foreach ($opt_rows as $idx => $orow) {
                if ($orow['is_correct']) $correct_idxs[] = ($idx + 1);
            }

            fputcsv($output, [
                $q['question_text'], $q['question_type'], $q['mark'], $q['explanation'],
                $o1, $o2, $o3, $o4, implode(',', $correct_idxs)
            ]);
        }
        fclose($output);
        exit;

    case 'result_pdf':
        $attempt_id = intval($_GET['attempt_id'] ?? 0);
        $stmt = $db->prepare("SELECT a.*, s.name as student_name, s.student_id as student_code, s.department, q.title as quiz_title, q.total_marks, q.passing_marks 
                              FROM quiz_attempts a 
                              JOIN students s ON a.student_id = s.id 
                              JOIN quizzes q ON a.quiz_id = q.id 
                              WHERE a.id = ?");
        $stmt->execute([$attempt_id]);
        $attempt = $stmt->fetch();

        if (!$attempt) die("Invalid attempt.");
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Result Certificate - <?= htmlspecialchars($attempt['student_name']) ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body { padding: 40px; background: #fff; font-family: sans-serif; }
                .cert-border { border: 8px double #4f46e5; padding: 30px; border-radius: 10px; }
            </style>
        </head>
        <body onload="window.print()">
            <div class="cert-border text-center">
                <h1 class="fw-bold text-primary mb-2">OFFICIAL EXAMINATION RESULT CERTIFICATE</h1>
                <h4 class="text-muted mb-4">Campus Intranet Quiz Management System</h4>
                <hr>
                
                <div class="row my-4 text-start fs-5">
                    <div class="col-6"><strong>Student Name:</strong> <?= htmlspecialchars($attempt['student_name']) ?></div>
                    <div class="col-6"><strong>Enrollment No:</strong> <?= htmlspecialchars($attempt['student_code']) ?></div>
                    <div class="col-6 mt-2"><strong>Department:</strong> <?= htmlspecialchars($attempt['department']) ?></div>
                    <div class="col-6 mt-2"><strong>Quiz:</strong> <?= htmlspecialchars($attempt['quiz_title']) ?></div>
                </div>

                <div class="my-5 py-4 bg-light rounded">
                    <h2 class="display-4 fw-bold text-dark"><?= number_format($attempt['score'], 2) ?> / <?= number_format($attempt['total_marks'], 0) ?></h2>
                    <h3 class="fw-bold <?= $attempt['score'] >= $attempt['passing_marks'] ? 'text-success' : 'text-danger' ?>">
                        STATUS: <?= $attempt['status'] === 'terminated_cheating' ? 'TERMINATED (CHEATING)' : ($attempt['score'] >= $attempt['passing_marks'] ? 'PASSED' : 'FAILED') ?>
                    </h3>
                    <p class="fs-5 mb-0">Percentage: <strong><?= $attempt['percentage'] ?>%</strong> | Grade: <strong><?= $attempt['grade'] ?></strong></p>
                </div>

                <div class="row text-muted small mt-5 pt-4 border-top">
                    <div class="col-6 text-start">Issue Date: <?= date('F d, Y h:i A', strtotime($attempt['submit_time'] ?? $attempt['created_at'])) ?></div>
                    <div class="col-6 text-end">IP Address: <?= htmlspecialchars($attempt['ip_address']) ?></div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;

    default:
        die("Invalid export type.");
}
?>
