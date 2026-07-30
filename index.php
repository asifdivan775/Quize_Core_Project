<?php
/**
 * Main Landing Page - Secure Online Quiz Management System
 */

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect if already logged in
if (isAdminLoggedIn()) {
    header("Location: admin/index.php");
    exit;
} elseif (isStudentLoggedIn()) {
    header("Location: student/index.php");
    exit;
}

$db = getDB();
$active_quizzes = $db->query("SELECT id, title, department, duration_minutes, total_marks FROM quizzes WHERE status = 'published' ORDER BY created_at DESC LIMIT 6")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Online Quiz Management System</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">

    <!-- Header Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-gradient-primary shadow-sm py-3">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="index.php">
                <i class="fas fa-shield-alt me-2"></i>Campus Intranet Quiz Portal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMenu">
                <div class="ms-auto d-flex gap-2">
                    <a href="student_login.php" class="btn btn-light fw-semibold text-primary"><i class="fas fa-user-graduate me-1"></i> Student Login</a>
                    <a href="login.php" class="btn btn-outline-light fw-semibold"><i class="fas fa-user-shield me-1"></i> Admin Portal</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="py-5 bg-gradient-dark text-white text-center">
        <div class="container py-4">
            <span class="badge bg-primary px-3 py-2 rounded-pill mb-3 text-uppercase tracking-wider">Intranet Exam Platform</span>
            <h1 class="display-4 fw-bold mb-3">Secure, Automated & Fair Quiz Management</h1>
            <p class="lead text-light opacity-75 max-w-2xl mx-auto mb-4">
                Empowering campus assessments with real-time anti-cheating tab switch protection, instant auto-save, dynamic timer controls, and automated grading.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="student_login.php" class="btn btn-primary btn-lg px-4 shadow"><i class="fas fa-sign-in-alt me-2"></i> Take Active Quiz</a>
                <a href="login.php" class="btn btn-outline-light btn-lg px-4"><i class="fas fa-lock me-2"></i> Admin Panel</a>
            </div>
        </div>
    </section>

    <!-- Active Quizzes Section -->
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold mb-1">Available Active Quizzes</h3>
                    <p class="text-muted mb-0">Select your active department quiz to begin examination.</p>
                </div>
                <span class="badge bg-success px-3 py-2 fs-6"><i class="fas fa-wifi me-1"></i> System Operational</span>
            </div>

            <div class="row g-4">
                <?php if (count($active_quizzes) > 0): ?>
                    <?php foreach ($active_quizzes as $quiz): ?>
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-sm rounded-3 hover-top">
                                <div class="card-body p-4">
                                    <span class="badge bg-primary-subtle text-primary mb-2"><?= htmlspecialchars($quiz['department']) ?></span>
                                    <h5 class="card-title fw-bold text-dark mb-3"><?= htmlspecialchars($quiz['title']) ?></h5>
                                    
                                    <div class="d-flex justify-content-between text-muted mb-3 small">
                                        <span><i class="far fa-clock me-1"></i> <?= $quiz['duration_minutes'] ?> Mins</span>
                                        <span><i class="fas fa-award me-1"></i> <?= number_format($quiz['total_marks'], 0) ?> Marks</span>
                                    </div>

                                    <a href="student_login.php" class="btn btn-outline-primary w-100 fw-medium">
                                        <i class="fas fa-pen-nib me-1"></i> Login & Start Quiz
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="lead text-muted">No active quizzes published at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- System Features Overview -->
    <section class="py-5 bg-white border-top">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Intelligent Campus Anti-Cheating & Integrity</h2>
                <p class="text-muted">Built from the ground up for zero-compromise exam administration.</p>
            </div>
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="p-4 rounded-3 bg-light h-100">
                        <div class="icon-box mb-3 text-primary fs-2"><i class="fas fa-eye-slash"></i></div>
                        <h5 class="fw-bold">Anti-Cheating Guard</h5>
                        <p class="text-muted mb-0">Detects tab switches, Alt+Tab, window blur, and blocks right-click & key combinations (F12, Ctrl+C/V).</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-4 rounded-3 bg-light h-100">
                        <div class="icon-box mb-3 text-success fs-2"><i class="fas fa-cloud-upload-alt"></i></div>
                        <h5 class="fw-bold">Instant Auto-Save</h5>
                        <p class="text-muted mb-0">Answers are saved instantly in the background via AJAX with automatic connection loss recovery.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-4 rounded-3 bg-light h-100">
                        <div class="icon-box mb-3 text-warning fs-2"><i class="fas fa-user-lock"></i></div>
                        <h5 class="fw-bold">1 Attempt Lock Rule</h5>
                        <p class="text-muted mb-0">Strict database lock enforcing 1 attempt per student with manual admin reset authorization.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="py-4 bg-dark text-white-50 text-center">
        <div class="container">
            <p class="mb-0">&copy; <?= date('Y') ?> Secure Online Quiz Management System | Core PHP & MySQL</p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
