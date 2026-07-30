<?php
require_once __DIR__ . '/includes/header.php';

$quiz_id = intval($_GET['quiz_id'] ?? 0);
$student_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT * FROM quizzes WHERE id = ? AND status = 'published'");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    echo '<div class="alert alert-danger">Quiz not found or is currently closed.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// 1 Student = 1 Quiz Attempt Enforcement Check
$attempt = get_student_quiz_attempt($student_id, $quiz_id);

if ($attempt) {
    // If expired in_progress, finalize it so student can retake
    if ($attempt['status'] === 'in_progress') {
        $expired_check = $db->prepare("SELECT TIMESTAMPDIFF(SECOND, ?, NOW()) > (? * 60) AS is_expired");
        $expired_check->execute([$attempt['start_time'], $quiz['duration_minutes']]);
        if ($expired_check->fetchColumn()) {
            calculate_and_finalize_attempt($attempt['id']);
            $attempt = null; // allow new attempt
        }
    }

    if ($attempt && $attempt['status'] !== 'in_progress') {
        ?>
        <div class="row justify-content-center py-5">
            <div class="col-md-7 text-center">
                <div class="card border-0 shadow-lg rounded-4 p-4">
                    <div class="card-body">
                        <div class="avatar bg-danger-subtle text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-lock fa-3x"></i>
                        </div>
                        <h3 class="fw-bold text-danger mb-2">Attempt Limit Reached</h3>
                        <div class="alert alert-warning border-0 fs-5 fw-semibold my-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>You have already attended this quiz. Multiple attempts are not allowed.
                        </div>
                        <p class="text-muted">
                            Attempt Date: <strong><?= date('M d, Y H:i', strtotime($attempt['start_time'])) ?></strong><br>
                            Your Score: <strong><?= number_format($attempt['score'], 2) ?> / <?= number_format($quiz['total_marks'], 0) ?></strong> (<?= $attempt['percentage'] ?>%)
                        </p>
                        <div class="d-flex justify-content-center gap-3 mt-4">
                            <a href="index.php" class="btn btn-outline-secondary px-4"><i class="fas fa-arrow-left me-1"></i> Dashboard</a>
                            <a href="quiz_result.php?attempt_id=<?= $attempt['id'] ?>" class="btn btn-primary px-4"><i class="fas fa-file-alt me-1"></i> View Result Certificate</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        require_once __DIR__ . '/includes/footer.php';
        exit;
    }
}

// Handle Starting New Attempt
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_confirm_start'])) {
    if (!$attempt) {
        $ins = $db->prepare("INSERT INTO quiz_attempts (student_id, quiz_id, start_time, status, ip_address, browser_info) VALUES (?, ?, NOW(), 'in_progress', ?, ?)");
        $ins->execute([$student_id, $quiz_id, get_client_ip(), $_SERVER['HTTP_USER_AGENT'] ?? '']);
    }
    header("Location: take_quiz.php?quiz_id=" . $quiz_id);
    exit;
}
?>

<div class="row justify-content-center py-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="card-header bg-gradient-primary text-white p-4">
                <h4 class="fw-bold mb-1"><i class="fas fa-clipboard-check me-2"></i><?= htmlspecialchars($quiz['title']) ?></h4>
                <p class="mb-0 text-white-50">Department: <?= htmlspecialchars($quiz['department']) ?></p>
            </div>

            <div class="card-body p-4">
                <h5 class="fw-bold text-dark mb-3">Quiz Parameters & Rules:</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <i class="far fa-clock text-primary fs-5 me-2"></i> <strong>Duration:</strong> <?= $quiz['duration_minutes'] ?> Minutes
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <i class="fas fa-award text-success fs-5 me-2"></i> <strong>Total Marks:</strong> <?= number_format($quiz['total_marks'], 0) ?> Marks
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <i class="fas fa-check-circle text-info fs-5 me-2"></i> <strong>Correct Mark:</strong> +<?= number_format($quiz['correct_mark'], 2) ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <i class="fas fa-minus-circle text-danger fs-5 me-2"></i> <strong>Negative Mark:</strong> -<?= number_format($quiz['negative_mark'], 2) ?>
                        </div>
                    </div>
                </div>

                <div class="alert alert-danger border-start border-danger border-4 rounded-3 p-3">
                    <h6 class="fw-bold text-danger"><i class="fas fa-shield-alt me-1"></i> Anti-Cheating & Integrity Instructions:</h6>
                    <ul class="mb-0 small text-dark">
                        <li>The quiz will automatically switch your browser to <strong>Full Screen Mode</strong>.</li>
                        <li><strong>Tab switching, window minimizing, Alt+Tab, right-clicking, F12, and shortcut keys (Ctrl+C/V)</strong> are strictly monitored.</li>
                        <li>You are permitted a maximum of <strong>3 Warnings</strong>. On the 3rd warning, your exam will be automatically terminated and submitted as <em>"Terminated Due To Cheating"</em>.</li>
                        <li>Answers are saved automatically instantly via AJAX.</li>
                    </ul>
                </div>

                <form method="POST">
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="chkAgree" required>
                        <label class="form-check-label fw-semibold text-dark" for="chkAgree">
                            I agree to abide by all examination rules and anti-cheating guidelines.
                        </label>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="index.php" class="btn btn-outline-secondary px-4"><i class="fas fa-arrow-left me-1"></i> Back</a>
                        <button type="submit" name="btn_confirm_start" class="btn btn-primary px-5 py-2 fw-bold fs-5 shadow">
                            <i class="fas fa-play me-2"></i> Start Quiz Now
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
