# Secure Online Quiz Management System

A complete, production-ready, enterprise-grade Online Quiz Management System built with **Core PHP 8.x**, **MySQL (phpMyAdmin)**, **HTML5**, **CSS3**, **Bootstrap 5**, **JavaScript (ES6)**, **jQuery**, **AJAX**, and **AdminLTE 3**.

Designed specifically for college campus intranets, online testing centers, and automated examination environments.

---

## Key Technical Specifications & Features

- **Core PHP (No Frameworks)**: Pure modular Core PHP 8.x with strict PDO prepared statements protection.
- **Database (`das_Quize`)**: Normalized MySQL relational schema with foreign key cascades, performance indexes, and sample dataset.
- **Strict 1 Student = 1 Quiz Attempt Enforcement**:
  - Enforces single attempt validation per student per quiz.
  - Displays notice: *"You have already attended this quiz. Multiple attempts are not allowed."*
  - Admin can manually reset attempt allowance for any student.
- **Anti-Cheating & Exam Lockdown Engine (`assets/js/quiz_anti_cheat.js`)**:
  - **Fullscreen Auto-Lock**: Requests full screen on start and logs violations if exited.
  - **Tab & Focus Switch Detection**: Monitors `visibilitychange`, `blur`, and `Alt+Tab`.
  - **Shortcut & DevTools Blocking**: Disables right-click, F12, Ctrl+Shift+I/J/C, Ctrl+U, Ctrl+S, Ctrl+P, Ctrl+C, Ctrl+V, Ctrl+X, Ctrl+A.
  - **3 Warning Rule & Termination**: Logs IP, timestamp, warning count (1, 2, 3) and automatically terminates & auto-submits quiz on the 3rd violation with status `Terminated Due To Cheating`.
- **Timer Engine**:
  - Supports **Total Quiz Timer** or **Per Question Timer** (e.g. 15 seconds per question).
  - Server-side and client-side auto-submit upon expiration.
- **Instant Auto-Save & Recovery**:
  - AJAX background saving (`ajax/save_answer.php`) per selection.
  - Network disconnect detection and automatic recovery when back online.
- **Question Bank Flexibility**:
  - Multiple Choice (MCQ)
  - True / False
  - Multiple Select
  - Fill in the Blank
  - Image Questions
  - Fixed or Randomized Question & Option shuffling.
- **Admin Panel (AdminLTE 3 Dashboard)**:
  - Analytics cards & Chart.js graphs.
  - Quiz Manager (Add, Edit, Delete, Publish, Close, Duplicate).
  - Student Manager (Block/Unblock, Password Reset, Reset Attempt, Add/Edit).
  - CSV Bulk Import & Export for Questions and Students.
  - Anti-Cheating Supervision Logs & Exportable PDF/CSV Reports.
- **Student Portal & Results**:
  - Active, Scheduled, and Completed Quiz Dashboard.
  - Result Report with Score, Percentage, Grade, and Download Result PDF Certificate.
  - Department & Campus Leaderboards.

---

## Installation & Setup Guide

### Prerequisites
- XAMPP / WAMP / LAMP / MAMP server running **PHP 8.x** and **MySQL**.
- Web server running on `localhost`.

### Step 1: Import Database Schema
1. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
2. Create a new database named **`das_Quize`** (or let `database/quiz.sql` create it automatically).
3. Import the file located at: `database/quiz.sql`.

### Step 2: Database Configuration
Verify connection parameters in `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'das_Quize');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Step 3: Access Default Credentials

#### Admin Panel Portal:
- **URL**: `http://localhost/Quize_Core_Project/login.php` (or `http://localhost/Quize_Core_Project/admin/`)
- **Username**: `admin`
- **Password**: `admin123`

#### Student Portal:
- **URL**: `http://localhost/Quize_Core_Project/student_login.php` (or `http://localhost/Quize_Core_Project/student/`)
- **Student ID**: `STU1001`
- **Password**: `student123`

---

## Folder Structure

```
Quize_Core_Project/
├── admin/                     # AdminLTE Control Panel
│   ├── includes/              # Header, Sidebar, Footer components
│   ├── index.php              # Analytics Dashboard
│   ├── quizzes.php            # Manage Quizzes
│   ├── quiz_add.php           # Add Quiz
│   ├── quiz_edit.php          # Edit Quiz
│   ├── questions.php          # Question Bank & CSV Import/Export
│   ├── question_add.php       # Add Question
│   ├── question_edit.php      # Edit Question
│   ├── students.php           # Manage Students & Attempt Resets
│   ├── attempts.php           # Supervision & Attempts Log
│   ├── warnings.php           # Cheating Violation Logs
│   ├── reports.php            # Export Reports & Analytics
│   ├── settings.php           # System Configuration
│   └── leaderboard.php        # Campus Rankings
├── student/                   # Student Exam Interface
│   ├── includes/              # Header & Footer templates
│   ├── index.php              # Student Dashboard
│   ├── start_quiz.php         # Quiz Instructions & 1-Attempt Check
│   ├── take_quiz.php          # Exam Lockdown Engine + Timer + Auto-Save
│   ├── quiz_result.php        # Detailed Result & PDF Certificate
│   ├── leaderboard.php        # Top 10 Student Rankings
│   └── profile.php            # Profile & Password Update
├── ajax/                      # Asynchronous AJAX Endpoints
│   ├── save_answer.php        # Instant Answer Saver
│   ├── log_warning.php        # Anti-Cheating Log & Termination
│   ├── submit_quiz.php        # Quiz Submission Handler
│   ├── admin_ajax.php         # Admin Actions (Reset attempt, block, etc.)
│   └── student_ajax.php       # OTP & Password Recovery
├── assets/                    # Static Assets
│   ├── css/                   # Custom Styling & Bootstrap 5
│   └── js/                    # Anti-Cheat engine & Quiz engine scripts
├── config/                    # System Configurations
│   ├── database.php           # PDO MySQL Singleton Connection (das_Quize)
│   └── session.php            # CSRF, Auth Guards & Session Timeouts
├── includes/                  # Core Utilities & Helpers
│   ├── functions.php          # Calculations, Scoring, Activity Logger
│   └── mailer.php             # OTP Email Dispatcher Simulation
├── database/                  # SQL Schema
│   └── quiz.sql               # Database DDL & Sample Data
├── reports/                   # Export Generators
│   └── export.php             # CSV & Printable PDF Result Generator
├── index.php                  # Public Portal Landing Page
├── login.php                  # Admin Login
├── student_login.php          # Student Login (Enrollment No)
├── forgot_password.php        # Forgot Password OTP Reset
├── logout.php                 # System Logout Handler
└── README.md                  # Complete System Documentation
```

---

## Security Best Practices Implemented
1. **PDO Prepared Statements**: 100% parameter binding against SQL Injection.
2. **XSS Sanitization**: `htmlspecialchars()` applied to user-generated inputs.
3. **CSRF Tokens**: Cryptographic token validation on all POST actions.
4. **Bcrypt Password Hashing**: Passwords stored via `password_hash()` with `PASSWORD_BCRYPT`.
5. **Anti-Cheating Guard**: Comprehensive tab switch & keyboard lockdown.
