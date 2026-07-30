<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$quiz_id = intval($_GET['quiz_id'] ?? 0);
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';

// Handle Bulk CSV Import if submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $target_quiz_id = intval($_POST['import_quiz_id'] ?? 0);
    if (!$target_quiz_id) {
        $error = "Please select a quiz to import questions into.";
    } elseif ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $tmp_file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($tmp_file, 'r');
        $imported_count = 0;

        // Skip CSV Header row: question_text, question_type, mark, explanation, option1, option2, option3, option4, correct_options
        $header = fgetcsv($handle);

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) >= 5) {
                $q_text = sanitize_input($row[0] ?? '');
                $q_type = sanitize_input($row[1] ?? 'mcq');
                $q_mark = floatval($row[2] ?? 2.00);
                $q_exp = sanitize_input($row[3] ?? '');
                
                $opt1 = sanitize_input($row[4] ?? '');
                $opt2 = sanitize_input($row[5] ?? '');
                $opt3 = sanitize_input($row[6] ?? '');
                $opt4 = sanitize_input($row[7] ?? '');
                $correct_indexes = array_map('intval', explode(',', $row[8] ?? '1')); // 1-indexed string e.g. "1" or "1,2"

                if (!empty($q_text)) {
                    $ins_q = $db->prepare("INSERT INTO questions (quiz_id, question_text, question_type, mark, explanation) VALUES (?, ?, ?, ?, ?)");
                    $ins_q->execute([$target_quiz_id, $q_text, $q_type, $q_mark, $q_exp]);
                    $new_q_id = $db->lastInsertId();

                    $opts = [$opt1, $opt2, $opt3, $opt4];
                    foreach ($opts as $idx => $opt_val) {
                        if (!empty($opt_val)) {
                            $is_corr = in_array($idx + 1, $correct_indexes) ? 1 : 0;
                            $ins_o = $db->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                            $ins_o->execute([$new_q_id, $opt_val, $is_corr]);
                        }
                    }
                    $imported_count++;
                }
            }
        }
        fclose($handle);
        log_activity('admin', $_SESSION['user_id'], 'Imported CSV Questions', "Imported {$imported_count} questions into Quiz ID {$target_quiz_id}");
        $msg = "Successfully imported {$imported_count} questions from CSV.";
    } else {
        $error = "Error uploading CSV file.";
    }
}

// Fetch Quizzes list for dropdown
$quizzes = $db->query("SELECT id, title FROM quizzes ORDER BY created_at DESC")->fetchAll();

// Fetch Questions
$sql = "SELECT q.*, qz.title as quiz_title FROM questions q JOIN quizzes qz ON q.quiz_id = qz.id";
if ($quiz_id) {
    $sql .= " WHERE q.quiz_id = {$quiz_id}";
}
$sql .= " ORDER BY q.id DESC";
$questions = $db->query($sql)->fetchAll();
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Question Bank</h1>
                </div>
                <div class="col-sm-6 text-end d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-success shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCsvImport">
                        <i class="fas fa-file-csv me-1"></i> Import CSV
                    </button>
                    <a href="../reports/export.php?type=questions_csv<?= $quiz_id ? '&quiz_id='.$quiz_id : '' ?>" class="btn btn-outline-secondary shadow-sm">
                        <i class="fas fa-download me-1"></i> Export CSV
                    </a>
                    <a href="question_add.php<?= $quiz_id ? '?quiz_id='.$quiz_id : '' ?>" class="btn btn-primary shadow-sm">
                        <i class="fas fa-plus me-1"></i> Add Question
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            
            <?php if ($msg): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-1"></i> <?= htmlspecialchars($msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-1"></i> <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Filter Card -->
            <div class="card elevation-1 mb-4">
                <div class="card-body py-3">
                    <form method="GET" action="questions.php" class="row align-items-center">
                        <div class="col-md-4">
                            <label class="form-label fw-bold mb-0 me-2">Filter by Quiz:</label>
                            <select name="quiz_id" class="form-select d-inline-block w-auto" onchange="this.form.submit()">
                                <option value="0">-- All Quizzes --</option>
                                <?php foreach ($quizzes as $qz): ?>
                                    <option value="<?= $qz['id'] ?>" <?= $qz['id'] == $quiz_id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($qz['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8 text-end text-muted small">
                            Total Questions: <strong><?= count($questions) ?></strong>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Table Card -->
            <div class="card elevation-2">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Quiz</th>
                                    <th>Question Text</th>
                                    <th>Type</th>
                                    <th>Mark</th>
                                    <th>Options</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($questions as $q): 
                                    $opt_stmt = $db->prepare("SELECT option_text, is_correct FROM options WHERE question_id = ?");
                                    $opt_stmt->execute([$q['id']]);
                                    $opts = $opt_stmt->fetchAll();
                                ?>
                                    <tr>
                                        <td>#<?= $q['id'] ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($q['quiz_title']) ?></span></td>
                                        <td style="max-width: 300px;">
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($q['question_text']) ?></div>
                                            <?php if ($q['explanation']): ?>
                                                <small class="text-muted d-block mt-1"><em>Explanation: <?= htmlspecialchars($q['explanation']) ?></em></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-info text-dark"><?= strtoupper($q['question_type']) ?></span></td>
                                        <td>+<?= number_format($q['mark'], 2) ?></td>
                                        <td class="small">
                                            <ul class="list-unstyled mb-0">
                                                <?php foreach ($opts as $o): ?>
                                                    <li class="<?= $o['is_correct'] ? 'text-success fw-bold' : 'text-muted' ?>">
                                                        <i class="fas <?= $o['is_correct'] ? 'fa-check-circle text-success' : 'fa-circle text-secondary' ?> me-1"></i>
                                                        <?= htmlspecialchars($o['option_text']) ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group">
                                                <a href="question_edit.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen"></i></a>
                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteQuestion(<?= $q['id'] ?>)"><i class="fas fa-trash"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<!-- Modal: CSV Bulk Upload -->
<div class="modal fade" id="modalCsvImport" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-header-title fw-bold"><i class="fas fa-file-csv me-2"></i>Bulk Question CSV Import</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select Target Quiz <span class="text-danger">*</span></label>
                        <select name="import_quiz_id" class="form-select" required>
                            <option value="">-- Choose Quiz --</option>
                            <?php foreach ($quizzes as $qz): ?>
                                <option value="<?= $qz['id'] ?>"><?= htmlspecialchars($qz['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Select CSV File <span class="text-danger">*</span></label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                    </div>

                    <div class="alert alert-info small">
                        <strong>CSV Format Columns required:</strong><br>
                        <code>question_text, question_type, mark, explanation, option1, option2, option3, option4, correct_options</code>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-bold"><i class="fas fa-upload me-1"></i> Start Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function deleteQuestion(qId) {
    Swal.fire({
        title: 'Delete Question?',
        text: 'Are you sure you want to delete this question?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Delete'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '../ajax/admin_ajax.php',
                type: 'POST',
                data: { action: 'delete_question', question_id: qId },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        Swal.fire('Deleted!', res.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                }
            });
        }
    });
}
</script>
