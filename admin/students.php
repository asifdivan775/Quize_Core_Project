<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';

// Handle Add Student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_add_student'])) {
    $student_id = sanitize_input($_POST['student_id'] ?? '');
    $name = sanitize_input($_POST['name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $department = sanitize_input($_POST['department'] ?? 'Computer Science');
    $batch = sanitize_input($_POST['batch'] ?? '2024-2028');
    $password = $_POST['password'] ?? 'student123';

    if (empty($student_id) || empty($name) || empty($email)) {
        $error = "Student ID, Name, and Email are required.";
    } else {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO students (student_id, name, email, phone, department, batch, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
        try {
            $stmt->execute([$student_id, $name, $email, $phone, $department, $batch, $hashed]);
            log_activity('admin', $_SESSION['user_id'], 'Added Student', "Created student account for {$name} ({$student_id})");
            $msg = "Student registered successfully.";
        } catch (Exception $e) {
            $error = "Failed to add student. Student ID or Email may already exist.";
        }
    }
}

// Fetch all students
$students = $db->query("SELECT * FROM students ORDER BY created_at DESC")->fetchAll();
$quizzes = $db->query("SELECT id, title FROM quizzes ORDER BY created_at DESC")->fetchAll();
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 fw-bold">Student Management</h1>
                </div>
                <div class="col-sm-6 text-end d-flex justify-content-end gap-2">
                    <a href="../reports/export.php?type=students_csv" class="btn btn-outline-secondary shadow-sm">
                        <i class="fas fa-file-excel me-1"></i> Export Excel/CSV
                    </a>
                    <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddStudent">
                        <i class="fas fa-user-plus me-1"></i> Add Student
                    </button>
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

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-1"></i> <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card elevation-2">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Enrollment No</th>
                                    <th>Student Name</th>
                                    <th>Email</th>
                                    <th>Department</th>
                                    <th>Batch</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $stu): ?>
                                    <tr>
                                        <td>#<?= $stu['id'] ?></td>
                                        <td><code class="fw-bold fs-6 text-primary"><?= htmlspecialchars($stu['student_id']) ?></code></td>
                                        <td class="fw-bold text-dark"><?= htmlspecialchars($stu['name']) ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($stu['email']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($stu['department']) ?></span></td>
                                        <td class="small"><?= htmlspecialchars($stu['batch']) ?></td>
                                        <td>
                                            <?php if ($stu['status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Blocked</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group">
                                                <!-- Reset Attempt Modal Trigger -->
                                                <button type="button" class="btn btn-sm btn-outline-warning" onclick="openResetModal(<?= $stu['id'] ?>, '<?= htmlspecialchars(addslashes($stu['name'])) ?>')" title="Reset Quiz Attempt">
                                                    <i class="fas fa-undo me-1"></i> Reset Attempt
                                                </button>
                                                <!-- Block / Unblock Toggle -->
                                                <button type="button" class="btn btn-sm <?= $stu['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>" onclick="toggleStudentStatus(<?= $stu['id'] ?>, '<?= $stu['status'] ?>')" title="Toggle Status">
                                                    <i class="fas <?= $stu['status'] === 'active' ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                                </button>
                                            </div>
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

<!-- Modal: Add Student -->
<div class="modal fade" id="modalAddStudent" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2 text-primary"></i>Register New Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Student ID / Enrollment Number <span class="text-danger">*</span></label>
                        <input type="text" name="student_id" class="form-control" placeholder="e.g. STU1005" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Rahul Verma" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="rahul@campus.edu" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Department</label>
                            <select name="department" class="form-select">
                                <option value="Computer Science">Computer Science</option>
                                <option value="Information Technology">Information Technology</option>
                                <option value="Electrical Engineering">Electrical Engineering</option>
                                <option value="Mechanical Engineering">Mechanical Engineering</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Batch</label>
                            <input type="text" name="batch" class="form-control" value="2024-2028">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Default Password</label>
                        <input type="password" name="password" class="form-control" value="student123" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="btn_add_student" class="btn btn-primary fw-bold"><i class="fas fa-save me-1"></i> Register Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Reset Attempt -->
<div class="modal fade" id="modalResetAttempt" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-warning"><i class="fas fa-undo me-2"></i>Reset Student Quiz Attempt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="reset_student_id">
                <p>Reset attempt for student: <strong id="reset_student_name"></strong></p>
                <div class="mb-3">
                    <label class="form-label fw-bold">Select Quiz to Reset:</label>
                    <select id="reset_quiz_id" class="form-select" required>
                        <?php foreach ($quizzes as $q): ?>
                            <option value="<?= $q['id'] ?>"><?= htmlspecialchars($q['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <small class="text-muted">This will erase their attempt record so they can take the quiz again.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning fw-bold" onclick="confirmResetAttempt()"><i class="fas fa-check me-1"></i> Reset Attempt Now</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
function openResetModal(studentId, studentName) {
    $('#reset_student_id').val(studentId);
    $('#reset_student_name').text(studentName);
    $('#modalResetAttempt').modal('show');
}

function confirmResetAttempt() {
    const sId = $('#reset_student_id').val();
    const qId = $('#reset_quiz_id').val();
    const sName = $('#reset_student_name').text();

    resetAttempt(sId, qId, sName);
}
</script>
