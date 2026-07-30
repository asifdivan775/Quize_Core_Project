<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Fetch Statistics
$total_students = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_quizzes = $db->query("SELECT COUNT(*) FROM quizzes")->fetchColumn();
$total_questions = $db->query("SELECT COUNT(*) FROM questions")->fetchColumn();
$active_quizzes = $db->query("SELECT COUNT(*) FROM quizzes WHERE status = 'published'")->fetchColumn();
$live_participants = $db->query("SELECT COUNT(*) FROM quiz_attempts WHERE status = 'in_progress'")->fetchColumn();
$completed_attempts = $db->query("SELECT COUNT(*) FROM quiz_attempts WHERE status = 'completed'")->fetchColumn();
$cheating_count = $db->query("SELECT COUNT(*) FROM quiz_attempts WHERE status = 'terminated_cheating'")->fetchColumn();

// Fetch Recent Logs
$recent_activities = $db->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 6")->fetchAll();
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Dashboard Overview</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Dashboard</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            
            <!-- Small boxes (Stat cards) -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info elevation-2">
                        <div class="inner">
                            <h3><?= $total_students ?></h3>
                            <p>Total Registered Students</p>
                        </div>
                        <div class="icon"><i class="fas fa-users"></i></div>
                        <a href="students.php" class="small-box-footer">Manage Students <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success elevation-2">
                        <div class="inner">
                            <h3><?= $active_quizzes ?> <sup style="font-size: 20px">/ <?= $total_quizzes ?></sup></h3>
                            <p>Active Quizzes</p>
                        </div>
                        <div class="icon"><i class="fas fa-layer-group"></i></div>
                        <a href="quizzes.php" class="small-box-footer">Manage Quizzes <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning elevation-2 text-dark">
                        <div class="inner">
                            <h3><?= $live_participants ?></h3>
                            <p>Live In-Progress Exams</p>
                        </div>
                        <div class="icon"><i class="fas fa-play-circle"></i></div>
                        <a href="attempts.php" class="small-box-footer text-dark">Live Supervision <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger elevation-2">
                        <div class="inner">
                            <h3><?= $cheating_count ?></h3>
                            <p>Cheating Terminations</p>
                        </div>
                        <div class="icon"><i class="fas fa-ban"></i></div>
                        <a href="warnings.php" class="small-box-footer">View Warning Logs <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row mt-3">
                <div class="col-md-7">
                    <div class="card card-primary card-outline elevation-2">
                        <div class="card-header">
                            <h3 class="card-title fw-bold"><i class="fas fa-chart-bar me-1"></i> Student Attempt Status Overview</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="attemptStatusChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="card card-success card-outline elevation-2">
                        <div class="card-header">
                            <h3 class="card-title fw-bold"><i class="fas fa-chart-pie me-1"></i> Quiz Distribution</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="quizDistributionChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity Table -->
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card elevation-2">
                        <div class="card-header border-0 bg-light">
                            <h3 class="card-title fw-bold"><i class="fas fa-history me-1"></i> Today's System Activity Logs</h3>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-striped table-valign-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>User Type</th>
                                        <th>Action</th>
                                        <th>Details</th>
                                        <th>IP Address</th>
                                        <th>Timestamp</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($recent_activities) > 0): ?>
                                        <?php foreach ($recent_activities as $log): ?>
                                            <tr>
                                                <td>
                                                    <span class="badge <?= $log['user_type'] === 'admin' ? 'bg-danger' : 'bg-primary' ?>">
                                                        <?= ucfirst($log['user_type']) ?>
                                                    </span>
                                                </td>
                                                <td class="fw-semibold text-dark"><?= htmlspecialchars($log['action']) ?></td>
                                                <td class="small text-muted"><?= htmlspecialchars($log['details']) ?></td>
                                                <td><code><?= htmlspecialchars($log['ip_address']) ?></code></td>
                                                <td class="small text-muted"><?= date('M d, H:i:s', strtotime($log['created_at'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-3 text-muted">No activities logged yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
$(document).ready(function() {
    // 1. Bar Chart: Attempt Status
    const ctx1 = document.getElementById('attemptStatusChart').getContext('2d');
    new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: ['Completed Attempts', 'Live In-Progress', 'Terminated (Cheating)'],
            datasets: [{
                label: 'Attempts Count',
                data: [<?= $completed_attempts ?>, <?= $live_participants ?>, <?= $cheating_count ?>],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });

    // 2. Pie Chart: Quiz Metrics
    const ctx2 = document.getElementById('quizDistributionChart').getContext('2d');
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: ['Active Quizzes', 'Total Quizzes', 'Total Questions'],
            datasets: [{
                data: [<?= $active_quizzes ?>, <?= $total_quizzes ?>, <?= $total_questions ?>],
                backgroundColor: ['#4f46e5', '#06b6d4', '#8b5cf6']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
});
</script>
