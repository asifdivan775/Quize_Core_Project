<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$msg = $_GET['msg'] ?? '';

// Handle Status Toggle or Duplicate Action
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $quiz_id = intval($_GET['id'] ?? 0);

    if ($action === 'toggle_status' && $quiz_id) {
        $curr = $db->prepare("SELECT status FROM quizzes WHERE id = ?");
        $curr->execute([$quiz_id]);
        $status = $curr->fetchColumn();
        $new_status = ($status === 'published') ? 'closed' : 'published';
        
        $db->prepare("UPDATE quizzes SET status = ? WHERE id = ?")->execute([$new_status, $quiz_id]);
        log_activity('admin', $_SESSION['user_id'], 'Toggled Quiz Status', "Quiz ID: {$quiz_id} set to {$new_status}");
        header("Location: quizzes.php?msg=" . urlencode("Quiz status updated to {$new_status}."));
        exit;
    }

    if ($action === 'duplicate' && $quiz_id) {
        // Fetch original quiz
        $orig = $db->prepare("SELECT * FROM quizzes WHERE id = ?");
        $orig->execute([$quiz_id]);
        $q = $orig->fetch();

        if ($q) {
            $ins = $db->prepare("INSERT INTO quizzes (title, description, department, duration_minutes, timer_type, per_question_seconds, total_marks, passing_marks, correct_mark, negative_mark, random_questions, random_options, status, created_by) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?)");
            $ins->execute([
                $q['title'] . ' (Copy)', $q['description'], $q['department'], $q['duration_minutes'], $q['timer_type'],
                $q['per_question_seconds'], $q['total_marks'], $q['passing_marks'], $q['correct_mark'], $q['negative_mark'],
                $q['random_questions'], $q['random_options'], $_SESSION['user_id']
            ]);
            $new_quiz_id = $db->lastInsertId();

            // Duplicate questions & options
            $q_stmt = $db->prepare("SELECT * FROM questions WHERE quiz_id = ?");
            $q_stmt->execute([$quiz_id]);
            $questions = $q_stmt->fetchAll();

            foreach ($questions as $quest) {
                $ins_q = $db->prepare("INSERT INTO questions (quiz_id, question_text, question_type, mark, image, explanation) VALUES (?, ?, ?, ?, ?, ?)");
                $ins_q->execute([$new_quiz_id, $quest['question_text'], $quest['question_type'], $quest['mark'], $quest['image'], $quest['explanation']]);
                $new_question_id = $db->lastInsertId();

                $opt_stmt = $db->prepare("SELECT * FROM options WHERE question_id = ?");
                $opt_stmt->execute([$quest['id']]);
                $options = $opt_stmt->fetchAll();

                foreach ($options as $opt) {
                    $ins_o = $db->prepare("INSERT INTO options (question_id, option_text, option_image, is_correct) VALUES (?, ?, ?, ?)");
                    $ins_o->execute([$new_question_id, $opt['option_text'], $opt['option_image'], $opt['is_correct']]);
                }
            }

            log_activity('admin', $_SESSION['user_id'], 'Duplicated Quiz', "Cloned Quiz ID {$quiz_id} into new Quiz ID {$new_quiz_id}");
            header("Location: quizzes.php?msg=" . urlencode("Quiz duplicated successfully as draft."));
            exit;
        }
    }
}

$quizzes = $db->query("SELECT q.*, COUNT(quest.id) as question_count 
                       FROM quizzes q 
                       LEFT JOIN questions quest ON q.id = quest.quiz_id 
                       GROUP BY q.id 
                       ORDER BY q.created_at DESC")->fetchAll();
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Quiz Management</h1>
                </div>
                <div class="col-sm-6 text-end">
                    <a href="quiz_add.php" class="btn btn-primary shadow-sm"><i class="fas fa-plus me-1"></i> Add New Quiz</a>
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

            <div class="card elevation-2">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Department</th>
                                    <th>Duration</th>
                                    <th>Questions</th>
                                    <th>Marks</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($quizzes as $q): ?>
                                    <tr>
                                        <td>#<?= $q['id'] ?></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($q['title']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars(mb_strimwidth($q['description'] ?? '', 0, 50, "...")) ?></small>
                                        </td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($q['department']) ?></span></td>
                                        <td><?= $q['duration_minutes'] ?> mins</td>
                                        <td>
                                            <span class="badge bg-info px-2"><?= $q['question_count'] ?> Questions</span>
                                            <a href="questions.php?quiz_id=<?= $q['id'] ?>" class="btn btn-xs btn-outline-info ms-1"><i class="fas fa-edit"></i></a>
                                        </td>
                                        <td><?= number_format($q['total_marks'], 0) ?></td>
                                        <td>
                                            <?php if ($q['status'] === 'published'): ?>
                                                <a href="quizzes.php?action=toggle_status&id=<?= $q['id'] ?>" class="badge bg-success text-decoration-none" title="Click to Close">Published</a>
                                            <?php elseif ($q['status'] === 'draft'): ?>
                                                <a href="quizzes.php?action=toggle_status&id=<?= $q['id'] ?>" class="badge bg-secondary text-decoration-none" title="Click to Publish">Draft</a>
                                            <?php else: ?>
                                                <a href="quizzes.php?action=toggle_status&id=<?= $q['id'] ?>" class="badge bg-danger text-decoration-none" title="Click to Re-publish">Closed</a>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group">
                                                <a href="quiz_edit.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit Quiz"><i class="fas fa-pen"></i></a>
                                                <a href="quizzes.php?action=duplicate&id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Duplicate Quiz"><i class="fas fa-copy"></i></a>
                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteQuiz(<?= $q['id'] ?>)" title="Delete Quiz"><i class="fas fa-trash"></i></button>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function deleteQuiz(quizId) {
    Swal.fire({
        title: 'Delete Quiz?',
        text: "This will permanently delete the quiz, questions, and all student attempts!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Yes, Delete Quiz'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '../ajax/admin_ajax.php',
                type: 'POST',
                data: { action: 'delete_quiz', quiz_id: quizId },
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
