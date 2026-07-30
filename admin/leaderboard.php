<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$selected_quiz_id = intval($_GET['quiz_id'] ?? 0);
$quizzes = $db->query("SELECT id, title FROM quizzes ORDER BY created_at DESC")->fetchAll();

if (!$selected_quiz_id && count($quizzes) > 0) {
    $selected_quiz_id = $quizzes[0]['id'];
}

$leaderboard = [];
if ($selected_quiz_id) {
    $stmt = $db->prepare("SELECT r.*, s.name as student_name, s.student_id as student_code, s.department 
                          FROM rankings r 
                          JOIN students s ON r.student_id = s.id 
                          WHERE r.quiz_id = ? 
                          ORDER BY r.rank ASC LIMIT 20");
    $stmt->execute([$selected_quiz_id]);
    $leaderboard = $stmt->fetchAll();
}
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Leaderboard & Rankings</h1>
                </div>
                <div class="col-sm-6 text-end">
                    <form method="GET" class="d-inline-block">
                        <select name="quiz_id" class="form-select fw-bold" onchange="this.form.submit()">
                            <?php foreach ($quizzes as $q): ?>
                                <option value="<?= $q['id'] ?>" <?= $q['id'] == $selected_quiz_id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($q['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card elevation-2">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Rank</th>
                                    <th>Student</th>
                                    <th>Department</th>
                                    <th>Score</th>
                                    <th>Percentage</th>
                                    <th>Time Taken</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leaderboard as $row): ?>
                                    <tr>
                                        <td><span class="rank-badge bg-primary text-white"><?= $row['rank'] ?></span></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['student_name']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($row['student_code']) ?></small>
                                        </td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($row['department']) ?></span></td>
                                        <td class="fw-bold text-primary fs-5"><?= number_format($row['score'], 2) ?></td>
                                        <td class="fw-bold text-success"><?= $row['percentage'] ?>%</td>
                                        <td class="small text-muted"><?= floor($row['time_taken_seconds'] / 60) ?>m <?= $row['time_taken_seconds'] % 60 ?>s</td>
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
