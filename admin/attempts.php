<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$attempts = $db->query("SELECT a.*, s.name as student_name, s.student_id as student_code, s.department, q.title as quiz_title, q.total_marks 
                        FROM quiz_attempts a 
                        JOIN students s ON a.student_id = s.id 
                        JOIN quizzes q ON a.quiz_id = q.id 
                        ORDER BY a.created_at DESC")->fetchAll();
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Live Supervision & Quiz Attempts</h1>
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
                                    <th>ID</th>
                                    <th>Student</th>
                                    <th>Quiz Title</th>
                                    <th>Score / Total</th>
                                    <th>Percentage</th>
                                    <th>Status</th>
                                    <th>Warnings</th>
                                    <th>IP Address</th>
                                    <th>Start Time</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attempts as $row): ?>
                                    <tr>
                                        <td>#<?= $row['id'] ?></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['student_name']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($row['student_code']) ?> (<?= htmlspecialchars($row['department']) ?>)</small>
                                        </td>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['quiz_title']) ?></td>
                                        <td>
                                            <strong><?= number_format($row['score'], 2) ?></strong> / <?= number_format($row['total_marks'], 0) ?>
                                        </td>
                                        <td><span class="badge bg-primary"><?= $row['percentage'] ?>%</span></td>
                                        <td>
                                            <?php if ($row['status'] === 'completed'): ?>
                                                <span class="badge bg-success">Completed</span>
                                            <?php elseif ($row['status'] === 'in_progress'): ?>
                                                <span class="badge bg-warning text-dark"><i class="fas fa-spinner fa-spin me-1"></i> In Progress</span>
                                            <?php elseif ($row['status'] === 'terminated_cheating'): ?>
                                                <span class="badge bg-danger"><i class="fas fa-ban me-1"></i> Terminated (Cheat)</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?= ucfirst($row['status']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['warning_count'] > 0): ?>
                                                <span class="badge bg-danger pulse"><?= $row['warning_count'] ?> Warnings</span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted">0</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><code><?= htmlspecialchars($row['ip_address'] ?? 'N/A') ?></code></td>
                                        <td class="small text-muted"><?= date('M d, H:i', strtotime($row['start_time'])) ?></td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="resetAttempt(<?= $row['student_id'] ?>, <?= $row['quiz_id'] ?>, '<?= htmlspecialchars(addslashes($row['student_name'])) ?>')" title="Reset Attempt">
                                                <i class="fas fa-undo me-1"></i> Reset
                                            </button>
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
