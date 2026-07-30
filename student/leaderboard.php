<?php
require_once __DIR__ . '/includes/header.php';

$selected_quiz_id = intval($_GET['quiz_id'] ?? 0);

// Fetch all quizzes for filter dropdown
$quizzes = $db->query("SELECT id, title FROM quizzes ORDER BY created_at DESC")->fetchAll();

if (!$selected_quiz_id && count($quizzes) > 0) {
    $selected_quiz_id = $quizzes[0]['id'];
}

// Fetch Top 10 Leaderboard
$leaderboard = [];
if ($selected_quiz_id) {
    $stmt = $db->prepare("SELECT r.*, s.name as student_name, s.student_id as student_code, s.department, s.profile_image 
                          FROM rankings r 
                          JOIN students s ON r.student_id = s.id 
                          WHERE r.quiz_id = ? 
                          ORDER BY r.rank ASC LIMIT 10");
    $stmt->execute([$selected_quiz_id]);
    $leaderboard = $stmt->fetchAll();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-trophy text-warning me-2"></i>Campus Leaderboard</h3>
        <p class="text-muted mb-0">Top performing students ranked by score and speed.</p>
    </div>
    
    <!-- Quiz Selector Dropdown -->
    <form method="GET" action="leaderboard.php" class="d-flex gap-2">
        <select name="quiz_id" class="form-select fw-semibold" onchange="this.form.submit()">
            <?php foreach ($quizzes as $q): ?>
                <option value="<?= $q['id'] ?>" <?= $q['id'] == $selected_quiz_id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($q['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Rank</th>
                                <th>Student</th>
                                <th>Department</th>
                                <th>Score</th>
                                <th>Percentage</th>
                                <th>Time Taken</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($leaderboard) > 0): ?>
                                <?php foreach ($leaderboard as $row): 
                                    $rank = $row['rank'];
                                    $rank_class = $rank <= 3 ? "rank-{$rank}" : "bg-light text-dark";
                                ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="rank-badge <?= $rank_class ?>"><?= $rank ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 38px; height: 38px;">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($row['student_name']) ?></div>
                                                    <small class="text-muted"><?= htmlspecialchars($row['student_code']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-secondary-subtle text-dark"><?= htmlspecialchars($row['department']) ?></span></td>
                                        <td class="fw-bold text-primary fs-5"><?= number_format($row['score'], 2) ?></td>
                                        <td class="fw-bold text-success"><?= $row['percentage'] ?>%</td>
                                        <td class="text-muted small">
                                            <i class="far fa-clock me-1"></i> <?= floor($row['time_taken_seconds'] / 60) ?>m <?= $row['time_taken_seconds'] % 60 ?>s
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">No leaderboard rankings generated for this quiz yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
