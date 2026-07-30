/**
 * Admin Panel Helpers & DataTables / Chart.js Initializers
 */

$(document).ready(function() {
    // Initialize DataTables
    if ($.fn.DataTable) {
        $('.datatable').DataTable({
            responsive: true,
            lengthChange: true,
            autoWidth: false,
            pageLength: 10,
            order: [[0, 'desc']],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search records..."
            }
        });
    }

    // Auto-dismiss alerts after 5s
    setTimeout(function() {
        $('.alert-dismissible').fadeOut('slow');
    }, 5000);
});

// Admin Reset Attempt Confirmation
function resetAttempt(studentId, quizId, studentName) {
    Swal.fire({
        title: 'Reset Quiz Attempt?',
        html: `Are you sure you want to reset the attempt for <strong>${studentName}</strong>?<br>This will delete their existing attempt and allow them to take the quiz again.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Reset Attempt'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '../ajax/admin_ajax.php',
                type: 'POST',
                data: {
                    action: 'reset_attempt',
                    student_id: studentId,
                    quiz_id: quizId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        Swal.fire('Reset Done!', res.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                }
            });
        }
    });
}

// Block / Unblock Student
function toggleStudentStatus(studentId, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'blocked' : 'active';
    const actionLabel = newStatus === 'blocked' ? 'Block' : 'Unblock';

    Swal.fire({
        title: `${actionLabel} Student?`,
        text: `Do you want to ${actionLabel.toLowerCase()} this student?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: newStatus === 'blocked' ? '#ef4444' : '#10b981',
        confirmButtonText: `Yes, ${actionLabel}`
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '../ajax/admin_ajax.php',
                type: 'POST',
                data: {
                    action: 'toggle_student_status',
                    student_id: studentId,
                    status: newStatus
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        Swal.fire('Updated!', res.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                }
            });
        }
    });
}
