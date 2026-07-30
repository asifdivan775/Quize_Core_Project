<?php
require_once __DIR__ . '/includes/header.php';

$student_id = $_SESSION['user_id'];
$dept = $current_student['department'];

// Fetch Active Quizzes available for student's department or 'All'
$active_stmt = $db->prepare("SELECT * FROM quizzes WHERE status = 'published' AND (department = 'All' OR department = ?) ORDER BY created_at DESC");
$active_stmt->execute([$dept]);
$active_quizzes = $active_stmt->fetchAll();

// Fetch Completed Attempts by this student
$attempts_stmt = $db->prepare("SELECT a.*, q.title as quiz_title, q.total_marks, q.passing_marks 
                              FROM quiz_attempts a 
                              JOIN quizzes q ON a.quiz_id = q.id 
                              WHERE a.student_id = ? 
                              ORDER BY a.created_at DESC");
$attempts_stmt->execute([$student_id]);
$my_attempts = $attempts_stmt->fetchAll();

// Calculate Stats
$total_completed = count($my_attempts);
$total_score_sum = array_sum(array_column($my_attempts, 'score'));
$avg_percentage = $total_completed > 0 ? round(array_sum(array_column($my_attempts, 'percentage')) / $total_completed, 1) : 0;
?>

<!-- Welcome Banner -->
<div class="card border-0 bg-gradient-primary text-white shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h3 class="fw-bold mb-1">Welcome back, <?= htmlspecialchars($current_student['name']) ?>!</h3>
                <p class="mb-0 text-white-50">Department of <?= htmlspecialchars($current_student['department']) ?> | Batch: <?= htmlspecialchars($current_student['batch']) ?></p>
            </div>
            <div class="d-none d-md-block text-end">
                <span class="badge bg-white text-primary px-3 py-2 fs-6 rounded-pill fw-semibold shadow-sm">
                    ID: <?= htmlspecialchars($current_student['student_id']) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box bg-primary-subtle text-primary rounded-3 p-3 me-3 fs-3">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div>
                    <span class="text-muted small">Available Quizzes</span>
                    <h4 class="fw-bold mb-0"><?= count($active_quizzes) ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box bg-success-subtle text-success rounded-3 p-3 me-3 fs-3">
                    <i class="fas fa-check-double"></i>
                </div>
                <div>
                    <span class="text-muted small">Completed Quizzes</span>
                    <h4 class="fw-bold mb-0"><?= $total_completed ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box bg-warning-subtle text-warning rounded-3 p-3 me-3 fs-3">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div>
                    <span class="text-muted small">Average Performance</span>
                    <h4 class="fw-bold mb-0"><?= $avg_percentage ?>%</h4>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Active Quizzes Section -->
<h4 class="fw-bold mb-3"><i class="fas fa-play-circle text-primary me-2"></i>Active & Available Quizzes</h4>
<div class="row g-4 mb-5">
    <?php if (count($active_quizzes) > 0): ?>
        <?php foreach ($active_quizzes as $quiz): 
            $att = get_student_quiz_attempt($student_id, $quiz['id']);
            $already_attempted = ($att && $att['status'] !== 'in_progress');
            $in_progress = ($att && $att['status'] === 'in_progress');
        ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm rounded-3">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-secondary-subtle text-dark"><?= htmlspecialchars($quiz['department']) ?></span>
                            <?php if ($already_attempted): ?>
                                <span class="badge bg-danger">Attempted</span>
                            <?php elseif ($in_progress): ?>
                                <span class="badge bg-warning text-dark">In Progress</span>
                            <?php else: ?>
                                <span class="badge bg-success">Ready</span>
                            <?php endif; ?>
                        </div>

                        <h5 class="fw-bold text-dark mb-2"><?= htmlspecialchars($quiz['title']) ?></h5>
                        <p class="text-muted small mb-3 flex-grow-1"><?= htmlspecialchars(mb_strimwidth($quiz['description'] ?? 'No description.', 0, 90, "...")) ?></p>

                        <div class="bg-light rounded p-2 mb-3 small text-muted d-flex justify-content-between">
                            <span><i class="far fa-clock me-1"></i> <?= $quiz['duration_minutes'] ?> Mins</span>
                            <span><i class="fas fa-award me-1"></i> <?= number_format($quiz['total_marks'], 0) ?> Marks</span>
                            <span><i class="fas fa-stopwatch me-1"></i> <?= ucfirst($quiz['timer_type']) ?> Timer</span>
                        </div>

                        <?php if ($already_attempted): ?>
                            <a href="start_quiz.php?quiz_id=<?= $quiz['id'] ?>" class="btn btn-secondary w-100 disabled">
                                <i class="fas fa-lock me-1"></i> Already Attempted
                            </a>
                        <?php elseif ($in_progress): ?>
                            <a href="take_quiz.php?quiz_id=<?= $quiz['id'] ?>" class="btn btn-warning w-100 fw-bold">
                                <i class="fas fa-redo me-1"></i> Resume Quiz
                            </a>
                        <?php else: ?>
                            <a href="start_quiz.php?quiz_id=<?= $quiz['id'] ?>" class="btn btn-primary w-100 fw-semibold">
                                <i class="fas fa-pen me-1"></i> Attempt Quiz Now
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12 text-center py-4 bg-white rounded shadow-sm">
            <p class="text-muted mb-0">No active quizzes published at present.</p>
        </div>
    <?php endif; ?>
</div>

<!-- My Attempts History Table -->
<h4 class="fw-bold mb-3"><i class="fas fa-history text-success me-2"></i>My Quiz History & Results</h4>
<div class="card border-0 shadow-sm rounded-3 overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Quiz Title</th>
                        <th>Attempt Date</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Grade</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($my_attempts) > 0): ?>
                        <?php foreach ($my_attempts as $row): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-dark"><?= htmlspecialchars($row['quiz_title']) ?></td>
                                <td class="small text-muted"><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <strong><?= number_format($row['score'], 2) ?></strong> / <?= number_format($row['total_marks'], 0) ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="me-2 fw-bold"><?= $row['percentage'] ?>%</span>
                                        <div class="progress flex-grow-1" style="height: 6px; min-width: 60px;">
                                            <div class="progress-bar <?= $row['percentage'] >= 50 ? 'bg-success' : 'bg-danger' ?>" style="width: <?= $row['percentage'] ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-primary px-2"><?= $row['grade'] ?></span></td>
                                <td>
                                    <?php if ($row['status'] === 'completed'): ?>
                                        <span class="badge bg-success">Completed</span>
                                    <?php elseif ($row['status'] === 'terminated_cheating'): ?>
                                        <span class="badge bg-danger">Terminated (Cheating)</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><?= ucfirst($row['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="quiz_result.php?attempt_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye me-1"></i> Result
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No quiz history available yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
