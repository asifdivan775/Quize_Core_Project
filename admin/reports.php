<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$quizzes = $db->query("SELECT id, title FROM quizzes ORDER BY created_at DESC")->fetchAll();
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Reports & Analytics Center</h1>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row g-4">
                
                <!-- Card 1: Student Performance Report -->
                <div class="col-md-6">
                    <div class="card elevation-2 h-100">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0 fw-bold"><i class="fas fa-user-graduate me-2"></i>Student Performance Report</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">Export complete student database including registration status, department, and score metrics.</p>
                            <div class="d-flex gap-2">
                                <a href="../reports/export.php?type=students_csv" class="btn btn-outline-success"><i class="fas fa-file-csv me-1"></i> Download CSV</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Quiz Attempt Report -->
                <div class="col-md-6">
                    <div class="card elevation-2 h-100">
                        <div class="card-header bg-info text-white">
                            <h5 class="card-title mb-0 fw-bold"><i class="fas fa-file-alt me-2"></i>Quiz Attempt Summary Report</h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="../reports/export.php" target="_blank">
                                <input type="hidden" name="type" value="quiz_attempts_csv">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Select Quiz:</label>
                                    <select name="quiz_id" class="form-select">
                                        <option value="0">All Quizzes</option>
                                        <?php foreach ($quizzes as $q): ?>
                                            <option value="<?= $q['id'] ?>"><?= htmlspecialchars($q['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-info text-white"><i class="fas fa-download me-1"></i> Export Attempts CSV</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Anti-Cheating Log Report -->
                <div class="col-md-6">
                    <div class="card elevation-2 h-100">
                        <div class="card-header bg-danger text-white">
                            <h5 class="card-title mb-0 fw-bold"><i class="fas fa-exclamation-triangle me-2"></i>Anti-Cheating & Warning Report</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">Export all cheating violation records, warnings count, student details, IP addresses, and timestamps.</p>
                            <a href="../reports/export.php?type=warnings_csv" class="btn btn-outline-danger"><i class="fas fa-file-csv me-1"></i> Download Violation Log CSV</a>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Questions Bank Export -->
                <div class="col-md-6">
                    <div class="card elevation-2 h-100">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="card-title mb-0 fw-bold"><i class="fas fa-question-circle me-2"></i>Question Bank Export</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">Export all questions and option keys for archival or offline editing.</p>
                            <a href="../reports/export.php?type=questions_csv" class="btn btn-outline-dark"><i class="fas fa-file-csv me-1"></i> Download Question Bank CSV</a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
