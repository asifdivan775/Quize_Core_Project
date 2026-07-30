<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$quiz_id = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

$stmt = $db->prepare("SELECT * FROM quizzes WHERE id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    echo '<div class="content-wrapper p-4"><div class="alert alert-danger">Quiz not found.</div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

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
        $upd = $db->prepare("UPDATE quizzes SET title = ?, description = ?, department = ?, duration_minutes = ?, timer_type = ?, per_question_seconds = ?, total_marks = ?, passing_marks = ?, correct_mark = ?, negative_mark = ?, random_questions = ?, random_options = ?, status = ? WHERE id = ?");
        if ($upd->execute([$title, $description, $department, $duration_minutes, $timer_type, $per_question_seconds, $total_marks, $passing_marks, $correct_mark, $negative_mark, $random_questions, $random_options, $status, $quiz_id])) {
            log_activity('admin', $_SESSION['user_id'], 'Updated Quiz', "Updated quiz ID: {$quiz_id}");
            $success = "Quiz updated successfully.";
            // Refresh record
            $stmt->execute([$quiz_id]);
            $quiz = $stmt->fetch();
        } else {
            $error = "Failed to update quiz.";
        }
    }
}
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Edit Quiz #<?= $quiz['id'] ?></h1>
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

            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <div class="card elevation-2">
                <div class="card-body p-4">
                    <form method="POST">
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Quiz Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($quiz['title']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Target Department</label>
                                <select name="department" class="form-select">
                                    <option value="All" <?= $quiz['department'] === 'All' ? 'selected' : '' ?>>All Departments</option>
                                    <option value="Computer Science" <?= $quiz['department'] === 'Computer Science' ? 'selected' : '' ?>>Computer Science</option>
                                    <option value="Information Technology" <?= $quiz['department'] === 'Information Technology' ? 'selected' : '' ?>>Information Technology</option>
                                    <option value="Electrical Engineering" <?= $quiz['department'] === 'Electrical Engineering' ? 'selected' : '' ?>>Electrical Engineering</option>
                                    <option value="Mechanical Engineering" <?= $quiz['department'] === 'Mechanical Engineering' ? 'selected' : '' ?>>Mechanical Engineering</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Description / Instructions</label>
                            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($quiz['description'] ?? '') ?></textarea>
                        </div>

                        <hr class="my-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-stopwatch me-1"></i> Timer & Marking Rules</h5>

                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Duration (Minutes)</label>
                                <input type="number" name="duration_minutes" class="form-control" value="<?= $quiz['duration_minutes'] ?>" min="1" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Timer Type</label>
                                <select name="timer_type" class="form-select">
                                    <option value="total" <?= $quiz['timer_type'] === 'total' ? 'selected' : '' ?>>Total Quiz Timer</option>
                                    <option value="per_question" <?= $quiz['timer_type'] === 'per_question' ? 'selected' : '' ?>>Per Question Timer</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Per Question Seconds</label>
                                <input type="number" name="per_question_seconds" class="form-control" value="<?= $quiz['per_question_seconds'] ?>" min="5">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Status</label>
                                <select name="status" class="form-select">
                                    <option value="published" <?= $quiz['status'] === 'published' ? 'selected' : '' ?>>Published (Active)</option>
                                    <option value="draft" <?= $quiz['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                                    <option value="closed" <?= $quiz['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Total Marks</label>
                                <input type="number" step="0.5" name="total_marks" class="form-control" value="<?= $quiz['total_marks'] ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Passing Marks</label>
                                <input type="number" step="0.5" name="passing_marks" class="form-control" value="<?= $quiz['passing_marks'] ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Correct Mark</label>
                                <input type="number" step="0.5" name="correct_mark" class="form-control" value="<?= $quiz['correct_mark'] ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Negative Mark</label>
                                <input type="number" step="0.25" name="negative_mark" class="form-control" value="<?= $quiz['negative_mark'] ?>" required>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-random me-1"></i> Randomization Options</h5>

                        <div class="d-flex gap-4 mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="random_questions" id="chkRandomQ" value="1" <?= $quiz['random_questions'] ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="chkRandomQ">Randomize Question Order</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="random_options" id="chkRandomO" value="1" <?= $quiz['random_options'] ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="chkRandomO">Randomize Option Order</label>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow"><i class="fas fa-save me-1"></i> Update Quiz</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
