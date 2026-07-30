<?php
require_once __DIR__ . '/includes/header.php';

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_pass = $_POST['current_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if (!password_verify($current_pass, $current_student['password'])) {
        $msg = "Incorrect current password.";
        $msg_type = "danger";
    } elseif (strlen($new_pass) < 6) {
        $msg = "New password must be at least 6 characters long.";
        $msg_type = "danger";
    } elseif ($new_pass !== $confirm_pass) {
        $msg = "New password and confirm password do not match.";
        $msg_type = "danger";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
        $upd = $db->prepare("UPDATE students SET password = ? WHERE id = ?");
        $upd->execute([$hashed, $student_id]);

        log_activity('student', $student_id, 'Changed Password', 'Updated account password.');
        $msg = "Password updated successfully.";
        $msg_type = "success";
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white p-4 border-0">
                <h4 class="fw-bold mb-0"><i class="fas fa-user-circle text-primary me-2"></i>My Student Profile</h4>
            </div>
            <div class="card-body p-4 pt-0">
                
                <?php if ($msg): ?>
                    <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-muted small fw-semibold">Full Name</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($current_student['name']) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small fw-semibold">Enrollment / Student ID</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($current_student['student_id']) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small fw-semibold">Email Address</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($current_student['email']) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small fw-semibold">Department</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($current_student['department']) ?>" readonly>
                    </div>
                </div>

                <hr class="my-4">

                <h5 class="fw-bold mb-3"><i class="fas fa-key text-warning me-2"></i>Change Password</h5>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-semibold">New Password</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-semibold">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold"><i class="fas fa-save me-1"></i> Update Password</button>
                </form>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
