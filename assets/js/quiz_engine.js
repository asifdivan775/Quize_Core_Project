/**
 * Quiz Engine JS - Handles Timer, Navigation, Auto-Save, and Submissions
 */

class QuizEngine {
    constructor(config) {
        this.attemptId = config.attemptId;
        this.quizId = config.quizId;
        this.timerType = config.timerType || 'total'; // 'total' or 'per_question'
        this.totalSeconds = config.totalSeconds || 1800;
        this.perQuestionSeconds = config.perQuestionSeconds || 15;
        this.totalQuestions = config.totalQuestions;
        this.currentIndex = 0; // 0-indexed
        
        this.timerInterval = null;
        this.init();
    }

    init() {
        this.startTimer();
        this.bindEvents();
        this.updateQuestionView();
    }

    startTimer() {
        const timerDisplay = $('#timerDisplay');

        this.timerInterval = setInterval(() => {
            if (this.totalSeconds <= 0) {
                clearInterval(this.timerInterval);
                this.onTimeExpired();
                return;
            }

            this.totalSeconds--;
            
            const minutes = Math.floor(this.totalSeconds / 60);
            const seconds = this.totalSeconds % 60;
            
            const formatted = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            timerDisplay.text(formatted);

            if (this.totalSeconds <= 60) {
                timerDisplay.removeClass('bg-primary bg-success').addClass('bg-danger text-white pulse');
            }
        }, 1000);
    }

    onTimeExpired() {
        Swal.fire({
            icon: 'info',
            title: 'Time Expired!',
            text: 'Your time for this quiz has expired. Submitting your answers now...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            timer: 2000
        }).then(() => {
            this.submitQuiz('timed_out');
        });
    }

    bindEvents() {
        const self = this;

        // Auto Save on Option Click or Fill Blank Change
        $(document).on('change', '.answer-input', function() {
            const questionId = $(this).data('question-id');
            const qType = $(this).data('type');
            
            let selectedOptions = [];
            let textAnswer = '';

            if (qType === 'mcq' || qType === 'tf') {
                selectedOptions.push($(this).val());
            } else if (qType === 'multi_select') {
                $(`.answer-input[data-question-id="${questionId}"]:checked`).each(function() {
                    selectedOptions.push($(this).val());
                });
            } else if (qType === 'fill_blank') {
                textAnswer = $(this).val();
            }

            self.saveAnswer(questionId, selectedOptions, textAnswer);
            self.markPaletteAnswered(questionId, selectedOptions.length > 0 || textAnswer.trim() !== '');
        });

        // Navigation
        $('#btnNext').on('click', () => {
            if (this.currentIndex < this.totalQuestions - 1) {
                this.currentIndex++;
                this.updateQuestionView();
            }
        });

        $('#btnPrev').on('click', () => {
            if (this.currentIndex > 0) {
                this.currentIndex--;
                this.updateQuestionView();
            }
        });

        // Palette Jump
        $('.palette-btn').on('click', function() {
            const idx = $(this).data('index');
            self.currentIndex = idx;
            self.updateQuestionView();
        });

        // Manual Submit Button
        $('#btnSubmitQuiz').on('click', () => {
            Swal.fire({
                title: 'Submit Quiz?',
                text: 'Are you sure you want to submit your quiz? You cannot modify your answers after submission.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Submit Quiz'
            }).then((result) => {
                if (result.isConfirmed) {
                    self.submitQuiz('completed');
                }
            });
        });

        // Offline / Online Detection
        window.addEventListener('offline', () => {
            $('#networkStatus').removeClass('d-none bg-success').addClass('bg-danger').text('Offline: Reconnecting...');
        });
        window.addEventListener('online', () => {
            $('#networkStatus').removeClass('bg-danger').addClass('bg-success').text('Back Online!').delay(2000).fadeOut();
        });
    }

    saveAnswer(questionId, selectedOptions, textAnswer) {
        $('#saveStatus').html('<span class="text-warning"><i class="fas fa-spinner fa-spin"></i> Saving...</span>');

        $.ajax({
            url: '../ajax/save_answer.php',
            type: 'POST',
            data: {
                attempt_id: this.attemptId,
                question_id: questionId,
                selected_options: selectedOptions.join(','),
                text_answer: textAnswer
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    $('#saveStatus').html('<span class="text-success"><i class="fas fa-check-circle"></i> Saved</span>');
                } else {
                    $('#saveStatus').html('<span class="text-danger"><i class="fas fa-exclamation-circle"></i> Save Error</span>');
                }
            },
            error: function() {
                $('#saveStatus').html('<span class="text-danger"><i class="fas fa-wifi"></i> Connection Error</span>');
            }
        });
    }

    updateQuestionView() {
        $('.question-block').addClass('d-none');
        $(`#questionBlock_${this.currentIndex}`).removeClass('d-none');

        // Update Prev / Next Buttons
        if (this.currentIndex === 0) {
            $('#btnPrev').addClass('disabled').attr('disabled', true);
        } else {
            $('#btnPrev').removeClass('disabled').attr('disabled', false);
        }

        if (this.currentIndex === this.totalQuestions - 1) {
            $('#btnNext').addClass('d-none');
            $('#btnSubmitQuiz').removeClass('d-none');
        } else {
            $('#btnNext').removeClass('d-none');
            $('#btnSubmitQuiz').addClass('d-none');
        }

        // Highlight Active Palette Item
        $('.palette-btn').removeClass('active border-primary border-3');
        $(`.palette-btn[data-index="${this.currentIndex}"]`).addClass('active border-primary border-3');
    }

    markPaletteAnswered(questionId, isAnswered) {
        const btn = $(`#palette_btn_${questionId}`);
        if (isAnswered) {
            btn.removeClass('btn-outline-secondary').addClass('btn-success text-white');
        } else {
            btn.removeClass('btn-success text-white').addClass('btn-outline-secondary');
        }
    }

    submitQuiz(finalStatus = 'completed') {
        clearInterval(this.timerInterval);

        $.ajax({
            url: '../ajax/submit_quiz.php',
            type: 'POST',
            data: {
                attempt_id: this.attemptId,
                status: finalStatus
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.location.href = `quiz_result.php?attempt_id=${res.attempt_id}`;
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Submission failed due to a network error. Please contact admin.', 'error');
            }
        });
    }
}
