<?php
/**
 * Admin Panel Login Portal
 */

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';

if (isAdminLoggedIn()) {
    header("Location: admin/index.php");
    exit;
}

$error = $_GET['error'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = "CSRF validation error.";
    } else {
        $username = sanitize_input($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = "Please enter admin username/email and password.";
        } else {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM admins WHERE (username = ? OR email = ?) AND status = 'active' LIMIT 1");
            $stmt->execute([$username, $username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['user_name'] = $admin['name'];
                $_SESSION['user_email'] = $admin['email'];
                $_SESSION['user_role'] = $admin['role']; // superadmin/admin

                log_activity('admin', $admin['id'], 'Admin Login', 'Logged into AdminLTE control panel.');
                header("Location: admin/index.php");
                exit;
            } else {
                $error = "Invalid admin username or password.";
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
    <title>Admin Login | Quiz Control Center</title>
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
                        <div class="avatar bg-dark text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-user-shield fa-2x text-warning"></i>
                        </div>
                        <h4 class="fw-bold mb-1">Admin Panel</h4>
                        <p class="text-muted small">Campus System Management</p>
                    </div>
                    
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger py-2 small" role="alert">
                                <i class="fas fa-exclamation-circle me-1"></i> <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="login.php">
                            <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-semibold">Admin Username / Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-user text-muted"></i></span>
                                    <input type="text" name="username" class="form-control" placeholder="admin" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-semibold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-dark w-100 py-2 fw-semibold mt-2 shadow-sm">
                                <i class="fas fa-key me-1"></i> Authorize Admin Access
                            </button>
                        </form>
                    </div>
                    
                    <div class="card-footer bg-transparent text-center border-0 pt-0">
                        <a href="index.php" class="text-muted small text-decoration-none"><i class="fas fa-arrow-left me-1"></i> Return to Main Page</a>
                    </div>
                </div>
                <div class="text-center mt-3 text-white-50 small">
                    <p>Demo Admin: Username: <code>admin</code> | Password: <code>admin123</code></p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
