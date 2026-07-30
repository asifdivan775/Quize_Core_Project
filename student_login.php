<?php
/**
 * Student Login Portal
 */

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';

if (isStudentLoggedIn()) {
    header("Location: student/index.php");
    exit;
}

$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = "CSRF Token validation failed.";
    } else {
        $student_id = sanitize_input($_POST['student_id'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($student_id) || empty($password)) {
            $error = "Please enter your Student ID / Enrollment Number and password.";
        } else {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM students WHERE (student_id = ? OR email = ?) LIMIT 1");
            $stmt->execute([$student_id, $student_id]);
            $student = $stmt->fetch();

            if (!$student) {
                $error = "No student account found with this Student ID/Enrollment Number.";
            } elseif ($student['status'] === 'blocked') {
                $error = "Your account has been blocked by the Administrator. Please contact campus admin.";
            } elseif (password_verify($password, $student['password'])) {
                // Successful Auth
                $_SESSION['user_id'] = $student['id'];
                $_SESSION['student_code'] = $student['student_id'];
                $_SESSION['user_name'] = $student['name'];
                $_SESSION['user_email'] = $student['email'];
                $_SESSION['user_role'] = 'student';
                $_SESSION['department'] = $student['department'];

                log_activity('student', $student['id'], 'Student Login', 'Logged into student portal.');
                header("Location: student/index.php");
                exit;
            } else {
                $error = "Invalid password entered.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login | Online Quiz System</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-gradient-dark d-flex align-items-center justify-content-center min-vh-100 py-5">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card auth-card shadow-lg p-3">
                    <div class="card-header text-center pb-0 border-0">
                        <div class="avatar bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-user-graduate fa-2x"></i>
                        </div>
                        <h4 class="fw-bold mb-1">Student Portal</h4>
                        <p class="text-muted small">Enter Enrollment No & Password</p>
                    </div>
                    
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger py-2 small" role="alert">
                                <i class="fas fa-exclamation-circle me-1"></i> <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success py-2 small" role="alert">
                                <i class="fas fa-check-circle me-1"></i> <?= htmlspecialchars($success) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="student_login.php">
                            <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-semibold">Student ID / Enrollment Number</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-id-card text-muted"></i></span>
                                    <input type="text" name="student_id" class="form-control" placeholder="e.g. STU1001" value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>" required autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between">
                                    <label class="form-label text-muted small fw-semibold">Password</label>
                                    <a href="forgot_password.php" class="small text-decoration-none text-primary">Forgot Password?</a>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mt-2 shadow-sm">
                                <i class="fas fa-sign-in-alt me-1"></i> Login to Portal
                            </button>
                        </form>
                    </div>
                    
                    <div class="card-footer bg-transparent text-center border-0 pt-0">
                        <a href="index.php" class="text-muted small text-decoration-none"><i class="fas fa-arrow-left me-1"></i> Back to Main Page</a>
                    </div>
                </div>
                
                <div class="text-center mt-3 text-white-50 small">
                    <p>Demo Credentials: Student ID: <code>STU1001</code> | Password: <code>student123</code></p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
