<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$warnings = $db->query("SELECT w.*, s.name as student_name, s.student_id as student_code, q.title as quiz_title 
                        FROM warnings w 
                        JOIN students s ON w.student_id = s.id 
                        JOIN quizzes q ON w.quiz_id = q.id 
                        ORDER BY w.timestamp DESC")->fetchAll();
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold text-danger"><i class="fas fa-shield-alt me-2"></i>Anti-Cheating Violation Logs</h1>
                </div>
                <div class="col-sm-6 text-end">
                    <a href="../reports/export.php?type=warnings_csv" class="btn btn-outline-danger shadow-sm">
                        <i class="fas fa-download me-1"></i> Export Cheating Report CSV
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card elevation-2 border-danger">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Timestamp</th>
                                    <th>Student</th>
                                    <th>Quiz</th>
                                    <th>Warning #</th>
                                    <th>Violation Type</th>
                                    <th>IP Address</th>
                                    <th>Violation Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($warnings as $w): ?>
                                    <tr>
                                        <td>#<?= $w['id'] ?></td>
                                        <td class="small text-muted"><?= date('M d, Y H:i:s', strtotime($w['timestamp'])) ?></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($w['student_name']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($w['student_code']) ?></small>
                                        </td>
                                        <td class="fw-semibold"><?= htmlspecialchars($w['quiz_title']) ?></td>
                                        <td>
                                            <span class="badge <?= $w['warning_number'] == 3 ? 'bg-danger fs-6' : 'bg-warning text-dark' ?>">
                                                Warning <?= $w['warning_number'] ?> of 3
                                            </span>
                                        </td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($w['warning_type']) ?></span></td>
                                        <td><code><?= htmlspecialchars($w['ip_address']) ?></code></td>
                                        <td class="small text-danger fw-medium"><?= htmlspecialchars($w['details']) ?></td>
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
