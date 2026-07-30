<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $key => $val) {
        if ($key !== 'btn_save_settings') {
            $k_clean = sanitize_input($key);
            $v_clean = sanitize_input($val);
            $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
               ->execute([$k_clean, $v_clean]);
        }
    }
    log_activity('admin', $_SESSION['user_id'], 'Updated System Settings', 'Modified global platform settings.');
    $msg = "Settings updated successfully.";
}

// Fetch current settings
$settings_raw = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
$settings = [];
foreach ($settings_raw as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">System Configuration Settings</h1>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            
            <?php if ($msg): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-1"></i> <?= htmlspecialchars($msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card elevation-2">
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Portal Title</label>
                                <input type="text" name="site_title" class="form-control" value="<?= htmlspecialchars($settings['site_title'] ?? 'Core Quiz Management System') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Campus / Institution Name</label>
                                <input type="text" name="college_name" class="form-control" value="<?= htmlspecialchars($settings['college_name'] ?? 'Campus Intranet Academy') ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Maximum Anti-Cheating Warning Threshold</label>
                                <input type="number" name="max_warnings" class="form-control" value="<?= htmlspecialchars($settings['max_warnings'] ?? '3') ?>" min="1" max="10" required>
                                <small class="text-muted">Reaching this warning count will trigger auto-submission with status 'terminated_cheating'.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">System Notification Email</label>
                                <input type="email" name="smtp_email" class="form-control" value="<?= htmlspecialchars($settings['smtp_email'] ?? 'noreply@campus.edu') ?>" required>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" name="btn_save_settings" class="btn btn-primary px-5 py-2 fw-bold shadow"><i class="fas fa-save me-1"></i> Save Configuration</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
