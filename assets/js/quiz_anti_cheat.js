/**
 * Anti-Cheating Engine for Online Quiz Management System
 * Enforces Fullscreen, Tab Switching Detection, Keyboard & Context Menu Blocking,
 * and 3-Warning Termination Rule.
 */

class QuizAntiCheat {
    constructor(config) {
        this.attemptId = config.attemptId;
        this.quizId = config.quizId;
        this.studentId = config.studentId;
        this.maxWarnings = config.maxWarnings || 3;
        this.currentWarnings = config.currentWarnings || 0;
        this.isTerminated = false;
        this.onTerminate = config.onTerminate || function() {};
        
        this.init();
    }

    init() {
        if (this.isTerminated) return;

        // 1. Force Fullscreen Request
        this.requestFullScreen();

        // 2. Event Listeners
        this.bindTabSwitchListeners();
        this.bindKeyboardListeners();
        this.bindContextMenuListeners();
        this.bindFullScreenListeners();
    }

    requestFullScreen() {
        const docEl = document.documentElement;
        if (docEl.requestFullscreen) {
            docEl.requestFullscreen().catch(err => console.log(err));
        } else if (docEl.mozRequestFullScreen) { // Firefox
            docEl.mozRequestFullScreen();
        } else if (docEl.webkitRequestFullscreen) { // Chrome, Safari
            docEl.webkitRequestFullscreen();
        } else if (docEl.msRequestFullscreen) { // IE/Edge
            docEl.msRequestFullscreen();
        }
    }

    handleViolation(type, details) {
        if (this.isTerminated) return;

        this.currentWarnings++;

        // Log Warning via AJAX
        $.ajax({
            url: '../ajax/log_warning.php',
            type: 'POST',
            data: {
                attempt_id: this.attemptId,
                quiz_id: this.quizId,
                student_id: this.studentId,
                warning_type: type,
                warning_number: this.currentWarnings,
                details: details
            },
            dataType: 'json',
            success: (res) => {
                console.log('Warning logged:', res);
            }
        });

        if (this.currentWarnings >= this.maxWarnings) {
            this.terminateQuiz(type, details);
        } else {
            Swal.fire({
                icon: 'warning',
                title: `Warning ${this.currentWarnings} of ${this.maxWarnings}`,
                html: `<strong class="text-danger">Cheating/Violation Detected!</strong><br>${details}<br><small class="text-muted">Note: Reaching ${this.maxWarnings} warnings will immediately terminate your quiz.</small>`,
                allowOutsideClick: false,
                allowEscapeKey: false,
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'I Understand & Return to Quiz'
            }).then(() => {
                this.requestFullScreen();
            });
        }
    }

    terminateQuiz(type, details) {
        this.isTerminated = true;
        
        Swal.fire({
            icon: 'error',
            title: 'Quiz Terminated!',
            html: `<h4 class="text-danger mt-2">Terminated Due To Cheating</h4>
                   <p>Maximum warning limit (${this.maxWarnings}) exceeded.</p>
                   <p><strong>Reason:</strong> ${details}</p>
                   <p class="small text-muted">Your current answers have been saved and submitted automatically.</p>`,
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false
        });

        // Submit Quiz automatically with status terminated_cheating
        if (typeof this.onTerminate === 'function') {
            this.onTerminate('terminated_cheating');
        }
    }

    bindTabSwitchListeners() {
        let isWindowBlurred = false;

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.handleViolation('tab_switch', 'Switched to another tab or minimized browser window.');
            }
        });

        window.addEventListener('blur', () => {
            if (!isWindowBlurred && !document.hidden) {
                isWindowBlurred = true;
                setTimeout(() => { isWindowBlurred = false; }, 1000);
                this.handleViolation('window_blur', 'Focus lost from quiz window (Alt+Tab or Window switch).');
            }
        });
    }

    bindKeyboardListeners() {
        document.addEventListener('keydown', (e) => {
            // Block F12
            if (e.keyCode === 123) {
                e.preventDefault();
                this.handleViolation('dev_tools', 'F12 (Developer Tools) disabled.');
                return false;
            }

            // Block Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C
            if (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74 || e.keyCode === 67)) {
                e.preventDefault();
                this.handleViolation('dev_tools', 'Developer Tools shortcut disabled.');
                return false;
            }

            // Block Ctrl+U (View Source)
            if (e.ctrlKey && e.keyCode === 85) {
                e.preventDefault();
                this.handleViolation('view_source', 'View Source shortcut (Ctrl+U) disabled.');
                return false;
            }

            // Block Ctrl+S (Save), Ctrl+P (Print)
            if (e.ctrlKey && (e.keyCode === 83 || e.keyCode === 80)) {
                e.preventDefault();
                this.handleViolation('shortcut_key', 'Save/Print shortcut disabled.');
                return false;
            }

            // Block Copy (Ctrl+C), Paste (Ctrl+V), Cut (Ctrl+X), Select All (Ctrl+A)
            if (e.ctrlKey && (e.keyCode === 67 || e.keyCode === 86 || e.keyCode === 88 || e.keyCode === 65)) {
                e.preventDefault();
                this.handleViolation('clipboard_action', 'Clipboard shortcut (Copy/Paste/Cut/Select) disabled.');
                return false;
            }
        });
    }

    bindContextMenuListeners() {
        // Disable Right Click
        document.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            this.handleViolation('context_menu', 'Right click menu is disabled.');
            return false;
        });

        // Disable Text Selection & Drag
        document.addEventListener('selectstart', (e) => e.preventDefault());
        document.addEventListener('dragstart', (e) => e.preventDefault());
    }

    bindFullScreenListeners() {
        const handleFSChange = () => {
            const isFS = document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement;
            if (!isFS && !this.isTerminated) {
                this.handleViolation('exit_fullscreen', 'Exited Full Screen mode.');
            }
        };

        document.addEventListener('fullscreenchange', handleFSChange);
        document.addEventListener('webkitfullscreenchange', handleFSChange);
        document.addEventListener('mozfullscreenchange', handleFSChange);
        document.addEventListener('MSFullscreenChange', handleFSChange);
    }
}
