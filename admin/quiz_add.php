<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $department = sanitize_input($_POST['department'] ?? 'All');
    $duration_minutes = intval($_POST['duration_minutes'] ?? 30);
    $timer_type = sanitize_input($_POST['timer_type'] ?? 'total');
    $per_question_seconds = intval($_POST['per_question_seconds'] ?? 15);
    $total_marks = floatval($_POST['total_marks'] ?? 100.00);
    $passing_marks = floatval($_POST['passing_marks'] ?? 40.00);
    $correct_mark = floatval($_POST['correct_mark'] ?? 2.00);
    $negative_mark = floatval($_POST['negative_mark'] ?? 0.00);
    $random_questions = isset($_POST['random_questions']) ? 1 : 0;
    $random_options = isset($_POST['random_options']) ? 1 : 0;
    $status = sanitize_input($_POST['status'] ?? 'published');

    if (empty($title)) {
        $error = "Quiz title is required.";
    } else {
        $stmt = $db->prepare("INSERT INTO quizzes (title, description, department, duration_minutes, timer_type, per_question_seconds, total_marks, passing_marks, correct_mark, negative_mark, random_questions, random_options, status, created_by) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $description, $department, $duration_minutes, $timer_type, $per_question_seconds, $total_marks, $passing_marks, $correct_mark, $negative_mark, $random_questions, $random_options, $status, $_SESSION['user_id']])) {
            $quiz_id = $db->lastInsertId();
            log_activity('admin', $_SESSION['user_id'], 'Created Quiz', "Created quiz '{$title}' (ID: {$quiz_id})");
            header("Location: questions.php?quiz_id=" . $quiz_id . "&msg=" . urlencode("Quiz created! Now add questions."));
            exit;
        } else {
            $error = "Failed to save quiz to database.";
        }
    }
}
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Create New Quiz</h1>
                </div>
                <div class="col-sm-6 text-end">
                    <a href="quizzes.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Quizzes</a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card elevation-2">
                <div class="card-body p-4">
                    <form method="POST" action="quiz_add.php">
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Quiz Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" placeholder="e.g. Data Structures & Algorithms Midterm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Target Department</label>
                                <select name="department" class="form-select">
                                    <option value="All">All Departments</option>
                                    <option value="Computer Science">Computer Science</option>
                                    <option value="Information Technology">Information Technology</option>
                                    <option value="Electrical Engineering">Electrical Engineering</option>
                                    <option value="Mechanical Engineering">Mechanical Engineering</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Description / Instructions</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Enter quiz rules or syllabus details..."></textarea>
                        </div>

                        <hr class="my-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-stopwatch me-1"></i> Timer & Marking Rules</h5>

                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Duration (Minutes)</label>
                                <input type="number" name="duration_minutes" class="form-control" value="30" min="1" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Timer Type</label>
                                <select name="timer_type" class="form-select">
                                    <option value="total">Total Quiz Timer</option>
                                    <option value="per_question">Per Question Timer</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Per Question Seconds (If applicable)</label>
                                <input type="number" name="per_question_seconds" class="form-control" value="15" min="5">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Publishing Status</label>
                                <select name="status" class="form-select">
                                    <option value="published">Published (Active)</option>
                                    <option value="draft">Draft</option>
                                    <option value="closed">Closed</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Total Marks</label>
                                <input type="number" step="0.5" name="total_marks" class="form-control" value="100.00" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Passing Marks</label>
                                <input type="number" step="0.5" name="passing_marks" class="form-control" value="40.00" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Marks Per Correct Answer</label>
                                <input type="number" step="0.5" name="correct_mark" class="form-control" value="2.00" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Negative Marks Per Wrong Answer</label>
                                <input type="number" step="0.25" name="negative_mark" class="form-control" value="0.00" required>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-random me-1"></i> Randomization Options</h5>

                        <div class="d-flex gap-4 mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="random_questions" id="chkRandomQ" value="1" checked>
                                <label class="form-check-label fw-semibold" for="chkRandomQ">Randomize Question Order</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="random_options" id="chkRandomO" value="1" checked>
                                <label class="form-check-label fw-semibold" for="chkRandomO">Randomize Option Order</label>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow"><i class="fas fa-check-circle me-1"></i> Save Quiz & Add Questions</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
