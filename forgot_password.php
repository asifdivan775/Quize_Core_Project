<?php
/**
 * Student Forgot Password with OTP Validation
 */

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password OTP | Online Quiz System</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-gradient-dark d-flex align-items-center justify-content-center min-vh-100 py-5">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card auth-card shadow-lg p-3">
                    <div class="card-header text-center pb-0 border-0">
                        <div class="avatar bg-warning text-dark rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fas fa-key fa-2x"></i>
                        </div>
                        <h4 class="fw-bold mb-1">Reset Password</h4>
                        <p class="text-muted small">Verify OTP via Registered Email</p>
                    </div>
                    
                    <div class="card-body">

                        <!-- Step 1: Request OTP -->
                        <form id="formRequestOtp">
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-semibold">Student ID or Registered Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-envelope text-muted"></i></span>
                                    <input type="text" id="req_identifier" class="form-control" placeholder="STU1001 or rahul@student.edu" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                <i class="fas fa-paper-plane me-1"></i> Send OTP Code
                            </button>
                        </form>

                        <!-- Step 2: Reset Form (Hidden initially) -->
                        <form id="formResetPassword" class="d-none mt-3">
                            <div class="alert alert-info py-2 small" id="otpNotice"></div>
                            
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-semibold">Enter 6-Digit OTP</label>
                                <input type="text" id="reset_otp" class="form-control text-center tracking-widest fw-bold fs-5" placeholder="123456" maxlength="6" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-semibold">New Password</label>
                                <input type="password" id="reset_new_pass" class="form-control" placeholder="••••••••" required>
                            </div>

                            <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                                <i class="fas fa-check-circle me-1"></i> Verify & Reset Password
                            </button>
                        </form>

                    </div>
                    
                    <div class="card-footer bg-transparent text-center border-0 pt-0">
                        <a href="student_login.php" class="text-muted small text-decoration-none"><i class="fas fa-arrow-left me-1"></i> Back to Student Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery & SweetAlert2 -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    let currentIdentifier = '';

    $('#formRequestOtp').on('submit', function(e) {
        e.preventDefault();
        currentIdentifier = $('#req_identifier').val().trim();

        Swal.fire({title: 'Generating OTP...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});

        $.ajax({
            url: 'ajax/student_ajax.php',
            type: 'POST',
            data: { action: 'request_otp', identifier: currentIdentifier },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    Swal.fire('OTP Sent!', res.message, 'success');
                    $('#formRequestOtp').addClass('d-none');
                    $('#formResetPassword').removeClass('d-none');
                    $('#otpNotice').text(`OTP sent to your email. (Simulated OTP: ${res.simulated_otp})`);
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            }
        });
    });

    $('#formResetPassword').on('submit', function(e) {
        e.preventDefault();
        const otp = $('#reset_otp').val().trim();
        const newPass = $('#reset_new_pass').val();

        Swal.fire({title: 'Verifying OTP...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});

        $.ajax({
            url: 'ajax/student_ajax.php',
            type: 'POST',
            data: {
                action: 'reset_password_otp',
                identifier: currentIdentifier,
                otp: otp,
                new_password: newPass
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    Swal.fire('Success!', res.message, 'success').then(() => {
                        window.location.href = 'student_login.php';
                    });
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            }
        });
    });
    </script>
</body>
</html>
