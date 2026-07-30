<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$question_id = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

$stmt = $db->prepare("SELECT * FROM questions WHERE id = ?");
$stmt->execute([$question_id]);
$question = $stmt->fetch();

if (!$question) {
    echo '<div class="content-wrapper p-4"><div class="alert alert-danger">Question not found.</div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$opt_stmt = $db->prepare("SELECT * FROM options WHERE question_id = ?");
$opt_stmt->execute([$question_id]);
$options = $opt_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question_text = sanitize_input($_POST['question_text'] ?? '');
    $mark = floatval($_POST['mark'] ?? 2.00);
    $explanation = sanitize_input($_POST['explanation'] ?? '');

    if (empty($question_text)) {
        $error = "Question text cannot be empty.";
    } else {
        $upd = $db->prepare("UPDATE questions SET question_text = ?, mark = ?, explanation = ? WHERE id = ?");
        $upd->execute([$question_text, $mark, $explanation, $question_id]);

        // Update Options
        if (isset($_POST['options_update'])) {
            $options_update = $_POST['options_update']; // array of id => text
            $correct_options = $_POST['correct_options'] ?? [];

            foreach ($options_update as $opt_id => $opt_text) {
                $is_corr = in_array($opt_id, $correct_options) ? 1 : 0;
                $db->prepare("UPDATE options SET option_text = ?, is_correct = ? WHERE id = ? AND question_id = ?")
                   ->execute([sanitize_input($opt_text), $is_corr, $opt_id, $question_id]);
            }
        }

        log_activity('admin', $_SESSION['user_id'], 'Updated Question', "Updated question ID {$question_id}");
        $success = "Question updated successfully.";
        
        // Refresh
        $stmt->execute([$question_id]);
        $question = $stmt->fetch();
        $opt_stmt->execute([$question_id]);
        $options = $opt_stmt->fetchAll();
    }
}
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Edit Question #<?= $question['id'] ?></h1>
                </div>
                <div class="col-sm-6 text-end">
                    <a href="questions.php?quiz_id=<?= $question['quiz_id'] ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Questions</a>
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
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Question Type</label>
                                <input type="text" class="form-control bg-light" value="<?= strtoupper($question['question_type']) ?>" readonly>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Question Mark</label>
                                <input type="number" step="0.5" name="mark" class="form-control" value="<?= $question['mark'] ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Question Text <span class="text-danger">*</span></label>
                            <textarea name="question_text" class="form-control" rows="3" required><?= htmlspecialchars($question['question_text']) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Explanation / Solution Notes</label>
                            <input type="text" name="explanation" class="form-control" value="<?= htmlspecialchars($question['explanation'] ?? '') ?>">
                        </div>

                        <hr class="my-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-list-check me-1"></i> Answer Options</h5>

                        <?php foreach ($options as $opt): ?>
                            <div class="input-group mb-3">
                                <div class="input-group-text">
                                    <input class="form-check-input mt-0" type="checkbox" name="correct_options[]" value="<?= $opt['id'] ?>" <?= $opt['is_correct'] ? 'checked' : '' ?>>
                                    <span class="ms-2 small fw-semibold">Correct</span>
                                </div>
                                <input type="text" name="options_update[<?= $opt['id'] ?>]" class="form-control" value="<?= htmlspecialchars($opt['option_text']) ?>" required>
                            </div>
                        <?php endforeach; ?>

                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow"><i class="fas fa-save me-1"></i> Update Question</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
