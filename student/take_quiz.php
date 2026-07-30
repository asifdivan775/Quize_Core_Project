<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireStudent();

$quiz_id = intval($_GET['quiz_id'] ?? 0);
$student_id = $_SESSION['user_id'];
$db = getDB();

// Fetch Quiz
$stmt = $db->prepare("SELECT * FROM quizzes WHERE id = ? AND status = 'published'");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    die("Quiz unavailable.");
}

// Fetch Active Attempt
$attempt_stmt = $db->prepare("SELECT * FROM quiz_attempts WHERE student_id = ? AND quiz_id = ? AND status = 'in_progress' LIMIT 1");
$attempt_stmt->execute([$student_id, $quiz_id]);
$attempt = $attempt_stmt->fetch();

if (!$attempt) {
    header("Location: start_quiz.php?quiz_id=" . $quiz_id);
    exit;
}

// Calculate remaining duration using MySQL time to avoid server timezone mismatch
$time_stmt = $db->prepare("SELECT TIMESTAMPDIFF(SECOND, ?, NOW()) AS elapsed_seconds");
$time_stmt->execute([$attempt['start_time']]);
$elapsed_seconds = (int)$time_stmt->fetchColumn();
$allocated_seconds = $quiz['duration_minutes'] * 60;
$remaining_seconds = max(0, $allocated_seconds - $elapsed_seconds);

if ($remaining_seconds <= 0) {
    calculate_and_finalize_attempt($attempt['id']);
    header("Location: quiz_result.php?attempt_id=" . $attempt['id']);
    exit;
}

// Fetch Questions
$q_query = "SELECT * FROM questions WHERE quiz_id = ?";
if ($quiz['random_questions'] == 1) {
    $q_query .= " ORDER BY RAND()";
} else {
    $q_query .= " ORDER BY id ASC";
}
$q_stmt = $db->prepare($q_query);
$q_stmt->execute([$quiz_id]);
$questions = $q_stmt->fetchAll();

// Pre-fetch saved answers for this attempt
$ans_stmt = $db->prepare("SELECT question_id, selected_option_ids, text_answer FROM answers WHERE attempt_id = ?");
$ans_stmt->execute([$attempt['id']]);
$saved_answers_raw = $ans_stmt->fetchAll();
$saved_answers = [];
foreach ($saved_answers_raw as $sa) {
    $saved_answers[$sa['question_id']] = $sa;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam: <?= htmlspecialchars($quiz['title']) ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        body { user-select: none; -webkit-user-select: none; }
    </style>
</head>
<body class="bg-light">

    <!-- Quiz Header Bar -->
    <nav class="navbar navbar-dark bg-dark py-2 shadow-sm sticky-top">
        <div class="container-fluid px-4">
            <div class="d-flex align-items-center">
                <span class="badge bg-danger me-2"><i class="fas fa-shield-alt"></i> Lockdown Mode</span>
                <h5 class="text-white mb-0 fw-bold d-none d-md-inline"><?= htmlspecialchars($quiz['title']) ?></h5>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span id="saveStatus" class="small text-white-50"></span>
                <span id="networkStatus" class="badge bg-success d-none">Connected</span>

                <!-- Timer Badge -->
                <div class="timer-badge bg-primary text-white shadow-sm">
                    <i class="far fa-clock me-1"></i> Time Left: <span id="timerDisplay">--:--</span>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Quiz Interface -->
    <div class="container-fluid px-4 py-4">
        <div class="row g-4">
            
            <!-- Left Side: Questions Container -->
            <div class="col-lg-8">
                <div class="card quiz-card border-0 shadow-sm p-4">
                    
                    <form id="quizForm">
                        <?php foreach ($questions as $index => $q): 
                            $q_id = $q['id'];
                            $user_ans = $saved_answers[$q_id] ?? null;
                            $selected_opts = $user_ans ? explode(',', $user_ans['selected_option_ids']) : [];
                            $text_ans = $user_ans ? $user_ans['text_answer'] : '';

                            // Fetch Options
                            $opt_query = "SELECT * FROM options WHERE question_id = ?";
                            if ($quiz['random_options'] == 1) {
                                $opt_query .= " ORDER BY RAND()";
                            } else {
                                $opt_query .= " ORDER BY id ASC";
                            }
                            $opt_stmt = $db->prepare($opt_query);
                            $opt_stmt->execute([$q_id]);
                            $options = $opt_stmt->fetchAll();
                        ?>
                            <div class="question-block <?= $index !== 0 ? 'd-none' : '' ?>" id="questionBlock_<?= $index ?>" data-question-id="<?= $q_id ?>">
                                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                    <h5 class="fw-bold text-primary mb-0">Question <?= $index + 1 ?> of <?= count($questions) ?></h5>
                                    <span class="badge bg-light text-dark border"><i class="fas fa-tag me-1"></i> Marks: +<?= number_format($q['mark'], 2) ?></span>
                                </div>

                                <div class="question-text fs-5 fw-medium text-dark mb-4">
                                    <?= nl2br(htmlspecialchars($q['question_text'])) ?>
                                </div>

                                <?php if (!empty($q['image'])): ?>
                                    <div class="mb-4 text-center">
                                        <img src="../uploads/questions/<?= htmlspecialchars($q['image']) ?>" class="img-fluid rounded border shadow-sm" style="max-height: 250px;" alt="Question Image">
                                    </div>
                                <?php endif; ?>

                                <!-- Options Renderer -->
                                <div class="options-group mb-4">
                                    <?php if ($q['question_type'] === 'fill_blank'): ?>
                                        <div class="mb-3">
                                            <label class="form-label text-muted fw-semibold">Type your answer below:</label>
                                            <input type="text" class="form-control form-control-lg answer-input" 
                                                   data-question-id="<?= $q_id ?>" 
                                                   data-type="fill_blank" 
                                                   value="<?= htmlspecialchars($text_ans) ?>" 
                                                   placeholder="Enter answer...">
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($options as $opt): 
                                            $is_checked = in_array($opt['id'], $selected_opts);
                                            $input_type = ($q['question_type'] === 'multi_select') ? 'checkbox' : 'radio';
                                        ?>
                                            <label class="option-card w-100 <?= $is_checked ? 'selected' : '' ?>">
                                                <input type="<?= $input_type ?>" 
                                                       name="question_<?= $q_id ?><?= $input_type === 'checkbox' ? '[]' : '' ?>" 
                                                       value="<?= $opt['id'] ?>" 
                                                       class="answer-input" 
                                                       data-question-id="<?= $q_id ?>" 
                                                       data-type="<?= $q['question_type'] ?>" 
                                                       <?= $is_checked ? 'checked' : '' ?>>
                                                <span class="fs-6"><?= htmlspecialchars($opt['option_text']) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </form>

                    <!-- Navigation Footer -->
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <button type="button" id="btnPrev" class="btn btn-outline-secondary px-4"><i class="fas fa-chevron-left me-1"></i> Previous</button>
                        <button type="button" id="btnNext" class="btn btn-primary px-4">Next <i class="fas fa-chevron-right ms-1"></i></button>
                        <button type="button" id="btnSubmitQuiz" class="btn btn-success px-4 d-none fw-bold shadow"><i class="fas fa-paper-plane me-1"></i> Submit Quiz</button>
                    </div>

                </div>
            </div>

            <!-- Right Side: Question Palette & Instructions -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4 mb-3">
                    <h6 class="fw-bold mb-3"><i class="fas fa-th me-2"></i>Question Palette</h6>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php foreach ($questions as $index => $q): 
                            $is_answered = isset($saved_answers[$q['id']]);
                        ?>
                            <button type="button" 
                                    id="palette_btn_<?= $q['id'] ?>" 
                                    class="btn palette-btn <?= $is_answered ? 'btn-success text-white' : 'btn-outline-secondary' ?> fw-semibold" 
                                    style="width: 45px; height: 45px;" 
                                    data-index="<?= $index ?>">
                                <?= $index + 1 ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="d-flex justify-content-between small text-muted border-top pt-2">
                        <span><i class="fas fa-square text-success me-1"></i> Answered</span>
                        <span><i class="far fa-square text-secondary me-1"></i> Unanswered</span>
                    </div>
                </div>

                <div class="card border-0 shadow-sm p-3 bg-danger-subtle text-danger">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-0">Anti-Cheat Active</h6>
                            <small class="mb-0">Do NOT exit full screen, switch tabs, or use shortcuts. Max 3 warnings allowed.</small>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../assets/js/quiz_anti_cheat.js"></script>
    <script src="../assets/js/quiz_engine.js"></script>

    <script>
    $(document).ready(function() {
        // Initialize Quiz Engine
        const quizEngine = new QuizEngine({
            attemptId: <?= $attempt['id'] ?>,
            quizId: <?= $quiz['id'] ?>,
            timerType: '<?= $quiz['timer_type'] ?>',
            totalSeconds: <?= $remaining_seconds ?>,
            totalQuestions: <?= count($questions) ?>
        });

        // Initialize Anti-Cheating System
        const antiCheat = new QuizAntiCheat({
            attemptId: <?= $attempt['id'] ?>,
            quizId: <?= $quiz['id'] ?>,
            studentId: <?= $student_id ?>,
            currentWarnings: <?= $attempt['warning_count'] ?>,
            maxWarnings: 3,
            onTerminate: function(reason) {
                quizEngine.submitQuiz(reason);
            }
        });
    });
    </script>
</body>
</html>
