<?php
require_once __DIR__ . '/includes/header.php';

$attempt_id = intval($_GET['attempt_id'] ?? 0);
$student_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT a.*, q.title as quiz_title, q.department, q.total_marks, q.passing_marks, q.correct_mark, q.negative_mark 
                      FROM quiz_attempts a 
                      JOIN quizzes q ON a.quiz_id = q.id 
                      WHERE a.id = ? AND a.student_id = ?");
$stmt->execute([$attempt_id, $student_id]);
$attempt = $stmt->fetch();

if (!$attempt) {
    echo '<div class="alert alert-danger">Attempt record not found.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$time_taken_seconds = strtotime($attempt['submit_time']) - strtotime($attempt['start_time']);
if ($time_taken_seconds < 0) $time_taken_seconds = 0;
$mins = floor($time_taken_seconds / 60);
$secs = $time_taken_seconds % 60;
$time_taken_formatted = sprintf("%02d mins %02d secs", $mins, $secs);

$is_passed = ($attempt['score'] >= $attempt['passing_marks']) && ($attempt['status'] !== 'terminated_cheating');
?>

<div class="row justify-content-center py-4" id="printableCertificate">
    <div class="col-md-9">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            
            <!-- Result Banner -->
            <div class="card-header text-white p-4 text-center <?= $attempt['status'] === 'terminated_cheating' ? 'bg-danger' : ($is_passed ? 'bg-gradient-primary' : 'bg-secondary') ?>">
                <span class="badge bg-white text-dark mb-2 px-3 py-1 rounded-pill">Official Result Report</span>
                <h2 class="fw-bold mb-1"><?= htmlspecialchars($attempt['quiz_title']) ?></h2>
                <p class="mb-0 text-white-50">Attempt Date: <?= date('F d, Y h:i A', strtotime($attempt['created_at'])) ?></p>
            </div>

            <div class="card-body p-4 p-md-5">

                <!-- Score Overview Header -->
                <div class="text-center mb-4">
                    <?php if ($attempt['status'] === 'terminated_cheating'): ?>
                        <div class="badge bg-danger fs-5 px-4 py-2 mb-3">
                            <i class="fas fa-ban me-2"></i> Terminated Due To Cheating
                        </div>
                        <p class="text-danger fw-semibold">This quiz attempt was automatically terminated after exceeding the maximum anti-cheating warning limit (3 warnings).</p>
                    <?php else: ?>
                        <div class="badge <?= $is_passed ? 'bg-success' : 'bg-danger' ?> fs-5 px-4 py-2 mb-3">
                            <i class="fas <?= $is_passed ? 'fa-award' : 'fa-times-circle' ?> me-2"></i> Status: <?= $is_passed ? 'PASSED' : 'FAILED' ?>
                        </div>
                    <?php endif; ?>

                    <h1 class="display-3 fw-bold text-dark mb-0"><?= number_format($attempt['score'], 2) ?></h1>
                    <p class="text-muted fs-5">Out of <?= number_format($attempt['total_marks'], 0) ?> Total Marks</p>
                </div>

                <!-- Statistics Grid -->
                <div class="row g-3 text-center mb-4">
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="text-muted small d-block">Percentage</span>
                            <strong class="fs-4 text-dark"><?= $attempt['percentage'] ?>%</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="text-muted small d-block">Grade</span>
                            <strong class="fs-4 text-primary"><?= $attempt['grade'] ?></strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="text-muted small d-block">Correct Answers</span>
                            <strong class="fs-4 text-success"><?= $attempt['correct_answers'] ?></strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="text-muted small d-block">Wrong Answers</span>
                            <strong class="fs-4 text-danger"><?= $attempt['wrong_answers'] ?></strong>
                        </div>
                    </div>
                </div>

                <!-- Detail Breakdown Table -->
                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle">
                        <tr class="table-light">
                            <th>Student Name</th>
                            <td><?= htmlspecialchars($current_student['name']) ?></td>
                            <th>Student ID</th>
                            <td><?= htmlspecialchars($current_student['student_id']) ?></td>
                        </tr>
                        <tr>
                            <th>Department</th>
                            <td><?= htmlspecialchars($current_student['department']) ?></td>
                            <th>Time Taken</th>
                            <td><?= $time_taken_formatted ?></td>
                        </tr>
                        <tr class="table-light">
                            <th>Total Questions</th>
                            <td><?= $attempt['total_questions'] ?></td>
                            <th>Unattempted</th>
                            <td><?= $attempt['unattempted'] ?></td>
                        </tr>
                        <tr>
                            <th>Warning Violations</th>
                            <td class="<?= $attempt['warning_count'] > 0 ? 'text-danger fw-bold' : '' ?>"><?= $attempt['warning_count'] ?> Warnings</td>
                            <th>IP Address</th>
                            <td><?= htmlspecialchars($attempt['ip_address']) ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between align-items-center border-top pt-4 no-print">
                    <a href="index.php" class="btn btn-outline-secondary px-4"><i class="fas fa-home me-1"></i> Dashboard</a>
                    <a href="../reports/export.php?type=result_pdf&attempt_id=<?= $attempt['id'] ?>" class="btn btn-primary px-4 shadow" target="_blank">
                        <i class="fas fa-file-pdf me-1"></i> Download Result PDF
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
