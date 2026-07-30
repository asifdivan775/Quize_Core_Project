<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$default_quiz_id = intval($_GET['quiz_id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    $question_text = sanitize_input($_POST['question_text'] ?? '');
    $question_type = sanitize_input($_POST['question_type'] ?? 'mcq');
    $mark = floatval($_POST['mark'] ?? 2.00);
    $explanation = sanitize_input($_POST['explanation'] ?? '');
    
    // Handle optional Image Upload
    $image_filename = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $new_name = 'q_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
            $dest = __DIR__ . '/../uploads/questions/' . $new_name;
            if (!is_dir(__DIR__ . '/../uploads/questions/')) {
                mkdir(__DIR__ . '/../uploads/questions/', 0777, true);
            }
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $image_filename = $new_name;
            }
        }
    }

    if (!$quiz_id || empty($question_text)) {
        $error = "Please select a quiz and enter question text.";
    } else {
        $stmt = $db->prepare("INSERT INTO questions (quiz_id, question_text, question_type, mark, image, explanation) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$quiz_id, $question_text, $question_type, $mark, $image_filename, $explanation])) {
            $question_id = $db->lastInsertId();

            // Insert options based on question type
            if ($question_type === 'tf') {
                $correct_tf = $_POST['tf_correct'] ?? 'True';
                $db->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, 'True', ?)")->execute([$question_id, $correct_tf === 'True' ? 1 : 0]);
                $db->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, 'False', ?)")->execute([$question_id, $correct_tf === 'False' ? 1 : 0]);
            } elseif ($question_type === 'fill_blank') {
                $fill_ans = sanitize_input($_POST['fill_answer'] ?? '');
                $db->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, 1)")->execute([$question_id, $fill_ans]);
            } else { // MCQ & Multi Select
                $options_text = $_POST['options'] ?? [];
                $correct_options = $_POST['correct_options'] ?? []; // Array of indices (0, 1, 2, 3)

                foreach ($options_text as $idx => $opt_text) {
                    $opt_clean = sanitize_input($opt_text);
                    if (!empty($opt_clean)) {
                        $is_corr = in_array($idx, $correct_options) ? 1 : 0;
                        $ins_o = $db->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                        $ins_o->execute([$question_id, $opt_clean, $is_corr]);
                    }
                }
            }

            log_activity('admin', $_SESSION['user_id'], 'Added Question', "Added question ID {$question_id} to Quiz ID {$quiz_id}");
            header("Location: questions.php?quiz_id={$quiz_id}&msg=" . urlencode("Question added successfully."));
            exit;
        } else {
            $error = "Failed to insert question.";
        }
    }
}

$quizzes = $db->query("SELECT id, title FROM quizzes ORDER BY created_at DESC")->fetchAll();
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Add Question</h1>
                </div>
                <div class="col-sm-6 text-end">
                    <a href="questions.php<?= $default_quiz_id ? '?quiz_id='.$default_quiz_id : '' ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Questions</a>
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
                    <form method="POST" enctype="multipart/form-data">
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Select Quiz <span class="text-danger">*</span></label>
                                <select name="quiz_id" class="form-select" required>
                                    <option value="">-- Choose Target Quiz --</option>
                                    <?php foreach ($quizzes as $qz): ?>
                                        <option value="<?= $qz['id'] ?>" <?= $qz['id'] == $default_quiz_id ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($qz['title']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">Question Type <span class="text-danger">*</span></label>
                                <select name="question_type" id="questionType" class="form-select">
                                    <option value="mcq">Multiple Choice (Single Option)</option>
                                    <option value="multi_select">Multiple Select (Multiple Options)</option>
                                    <option value="tf">True / False</option>
                                    <option value="fill_blank">Fill in the Blank</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">Question Mark</label>
                                <input type="number" step="0.5" name="mark" class="form-control" value="2.00" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Question Text <span class="text-danger">*</span></label>
                            <textarea name="question_text" class="form-control" rows="3" placeholder="Enter question..." required></textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Question Image (Optional)</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Explanation / Solution Notes</label>
                                <input type="text" name="explanation" class="form-control" placeholder="Optional explanation displayed after result submission">
                            </div>
                        </div>

                        <hr class="my-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-list-check me-1"></i> Answer Options</h5>

                        <!-- Section 1: MCQ & Multi Select Options -->
                        <div id="sectionMcq" class="options-container">
                            <p class="text-muted small">Check the box(es) next to the option(s) that represent the correct answer.</p>
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <div class="input-group mb-3">
                                    <div class="input-group-text">
                                        <input class="form-check-input mt-0 opt-check" type="checkbox" name="correct_options[]" value="<?= $i ?>" <?= $i === 0 ? 'checked' : '' ?>>
                                        <span class="ms-2 small fw-semibold">Correct</span>
                                    </div>
                                    <input type="text" name="options[<?= $i ?>]" class="form-control" placeholder="Option <?= $i + 1 ?> text..." <?= $i < 2 ? 'required' : '' ?>>
                                </div>
                            <?php endfor; ?>
                        </div>

                        <!-- Section 2: True / False Options -->
                        <div id="sectionTF" class="options-container d-none mb-3">
                            <label class="form-label fw-bold">Select Correct Statement:</label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tf_correct" id="tf1" value="True" checked>
                                    <label class="form-check-label fw-bold text-success" for="tf1">True</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tf_correct" id="tf2" value="False">
                                    <label class="form-check-label fw-bold text-danger" for="tf2">False</label>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Fill in Blank Options -->
                        <div id="sectionFill" class="options-container d-none mb-3">
                            <label class="form-label fw-bold">Exact Correct Word / Text Answer:</label>
                            <input type="text" name="fill_answer" class="form-control" placeholder="e.g. POST or 3.14">
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow"><i class="fas fa-check-circle me-1"></i> Save Question</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
$('#questionType').on('change', function() {
    const val = $(this).val();
    $('.options-container').addClass('d-none');

    if (val === 'mcq' || val === 'multi_select') {
        $('#sectionMcq').removeClass('d-none');
    } else if (val === 'tf') {
        $('#sectionTF').removeClass('d-none');
    } else if (val === 'fill_blank') {
        $('#sectionFill').removeClass('d-none');
    }
});
</script>
