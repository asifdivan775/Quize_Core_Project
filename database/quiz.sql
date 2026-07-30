-- Secure Online Quiz Management System Schema
-- Database: das_Quize
-- phpMyAdmin compatible version (no CREATE DATABASE)

-- 1. Admins Table
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('superadmin', 'admin', 'moderator') DEFAULT 'admin',
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Students Table
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` VARCHAR(50) NOT NULL UNIQUE, -- Enrollment Number
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `department` VARCHAR(100) NOT NULL DEFAULT 'Computer Science',
  `batch` VARCHAR(50) DEFAULT '2024-2028',
  `password` VARCHAR(255) NOT NULL,
  `status` ENUM('active', 'blocked', 'inactive') DEFAULT 'active',
  `profile_image` VARCHAR(255) DEFAULT 'default_avatar.png',
  `reset_otp` VARCHAR(10) DEFAULT NULL,
  `otp_expiry` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_student_id` (`student_id`),
  INDEX `idx_department` (`department`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Quizzes Table
CREATE TABLE IF NOT EXISTS `quizzes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `department` VARCHAR(100) DEFAULT 'All',
  `duration_minutes` INT NOT NULL DEFAULT 30,
  `timer_type` ENUM('total', 'per_question') DEFAULT 'total',
  `per_question_seconds` INT DEFAULT 15,
  `total_marks` DECIMAL(8,2) DEFAULT 100.00,
  `passing_marks` DECIMAL(8,2) DEFAULT 40.00,
  `correct_mark` DECIMAL(5,2) DEFAULT 2.00,
  `negative_mark` DECIMAL(5,2) DEFAULT 0.00,
  `random_questions` TINYINT(1) DEFAULT 1,
  `random_options` TINYINT(1) DEFAULT 1,
  `start_time` DATETIME DEFAULT NULL,
  `end_time` DATETIME DEFAULT NULL,
  `status` ENUM('draft', 'scheduled', 'published', 'closed') DEFAULT 'published',
  `created_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_quiz_status` (`status`),
  INDEX `idx_quiz_dept` (`department`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Questions Table
CREATE TABLE IF NOT EXISTS `questions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` INT NOT NULL,
  `question_text` TEXT NOT NULL,
  `question_type` ENUM('mcq', 'tf', 'multi_select', 'fill_blank') DEFAULT 'mcq',
  `mark` DECIMAL(5,2) DEFAULT 2.00,
  `image` VARCHAR(255) DEFAULT NULL,
  `explanation` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
  INDEX `idx_question_quiz` (`quiz_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Options Table
CREATE TABLE IF NOT EXISTS `options` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `question_id` INT NOT NULL,
  `option_text` TEXT NOT NULL,
  `option_image` VARCHAR(255) DEFAULT NULL,
  `is_correct` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE,
  INDEX `idx_option_question` (`question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Quiz Attempts Table
CREATE TABLE IF NOT EXISTS `quiz_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `quiz_id` INT NOT NULL,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME DEFAULT NULL,
  `submit_time` DATETIME DEFAULT NULL,
  `score` DECIMAL(8,2) DEFAULT 0.00,
  `total_questions` INT DEFAULT 0,
  `correct_answers` INT DEFAULT 0,
  `wrong_answers` INT DEFAULT 0,
  `unattempted` INT DEFAULT 0,
  `percentage` DECIMAL(5,2) DEFAULT 0.00,
  `grade` VARCHAR(10) DEFAULT 'F',
  `status` ENUM('in_progress', 'completed', 'terminated_cheating', 'timed_out') DEFAULT 'in_progress',
  `warning_count` INT DEFAULT 0,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `browser_info` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_student_quiz` (`student_id`, `quiz_id`),
  INDEX `idx_attempt_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Answers Table
CREATE TABLE IF NOT EXISTS `answers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `attempt_id` INT NOT NULL,
  `question_id` INT NOT NULL,
  `selected_option_ids` TEXT DEFAULT NULL, -- CSV or JSON of selected option IDs
  `text_answer` TEXT DEFAULT NULL, -- For fill_blank
  `is_correct` TINYINT(1) DEFAULT 0,
  `marks_awarded` DECIMAL(5,2) DEFAULT 0.00,
  `saved_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_attempt_question` (`attempt_id`, `question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Warnings Table (Anti-Cheating Log)
CREATE TABLE IF NOT EXISTS `warnings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `attempt_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `quiz_id` INT NOT NULL,
  `warning_type` VARCHAR(100) NOT NULL, -- e.g. 'tab_switch', 'exit_fullscreen', 'context_menu', 'shortcut_key'
  `warning_number` INT NOT NULL, -- 1, 2, or 3
  `timestamp` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
  INDEX `idx_warning_attempt` (`attempt_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Rankings Table
CREATE TABLE IF NOT EXISTS `rankings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `score` DECIMAL(8,2) NOT NULL,
  `percentage` DECIMAL(5,2) NOT NULL,
  `time_taken_seconds` INT NOT NULL,
  `rank` INT NOT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `calculated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  INDEX `idx_rank_quiz` (`quiz_id`, `rank`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Notifications Table
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_type` ENUM('student', 'admin', 'all') DEFAULT 'student',
  `user_id` INT DEFAULT NULL, -- NULL means all users of that user_type
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(50) DEFAULT 'info',
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Activity Logs Table
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_type` ENUM('admin', 'student') NOT NULL,
  `user_id` INT NOT NULL,
  `action` VARCHAR(150) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert System Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_title', 'Core Quiz Management System'),
('college_name', 'Campus Intranet Academy'),
('max_warnings', '3'),
('allow_resume', '1'),
('smtp_email', 'noreply@campus.edu'),
('default_department', 'Computer Science')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- Insert Default Super Admin (Password: admin123)
-- Hash generated via password_hash('admin123', PASSWORD_BCRYPT)
INSERT INTO `admins` (`id`, `name`, `email`, `username`, `password`, `role`, `status`) VALUES
(1, 'System Administrator', 'admin@campus.edu', 'admin', '$2y$10$dB/C4v/mz.SRH2MiZue8M.YL0gdSNb8GRG1o0aw1caZrfU4aqzz9S', 'superadmin', 'active')
ON DUPLICATE KEY UPDATE `password` = VALUES(`password`), `status` = VALUES(`status`);

-- Insert Sample Students (Passwords: student123)
INSERT INTO `students` (`id`, `student_id`, `name`, `email`, `phone`, `department`, `batch`, `password`, `status`) VALUES
(1, 'STU1001', 'Rahul Sharma', 'rahul@student.edu', '9876543210', 'Computer Science', '2024-2028', '$2y$10$H9HUJ.olmzi3y5dfMUQC7OLTYGQx25mjg5vS0K75MJNESmV7dM36W', 'active'),
(2, 'STU1002', 'Priya Patel', 'priya@student.edu', '9876543211', 'Information Technology', '2024-2028', '$2y$10$H9HUJ.olmzi3y5dfMUQC7OLTYGQx25mjg5vS0K75MJNESmV7dM36W', 'active')
ON DUPLICATE KEY UPDATE `password` = VALUES(`password`), `status` = VALUES(`status`);

-- Insert Sample Quiz
INSERT INTO `quizzes` (`id`, `title`, `description`, `department`, `duration_minutes`, `timer_type`, `per_question_seconds`, `total_marks`, `passing_marks`, `correct_mark`, `negative_mark`, `random_questions`, `random_options`, `status`) VALUES
(1, 'Core PHP & Web Technologies Assessment', 'Comprehensive evaluation of Core PHP 8, MySQL PDO, Security practices, and HTML5/JS concepts.', 'All', 15, 'total', 15, 10.00, 4.00, 2.00, 0.50, 1, 1, 'published')
ON DUPLICATE KEY UPDATE `id` = `id`;

-- Insert Sample Questions for Quiz 1
INSERT INTO `questions` (`id`, `quiz_id`, `question_text`, `question_type`, `mark`, `explanation`) VALUES
(1, 1, 'Which function in Core PHP is used to create a secure password hash using modern algorithms?', 'mcq', 2.00, 'password_hash() creates a secure password hash using strong algorithms like bcrypt or Argon2.'),
(2, 1, 'Prepared statements in PDO protect against SQL Injection attacks.', 'tf', 2.00, 'Prepared statements parameterize inputs so SQL commands cannot be altered by malicious code.'),
(3, 1, 'Which of the following are valid HTML5 semantic tags? (Select all that apply)', 'multi_select', 2.00, '<header>, <article>, and <footer> are HTML5 semantic tags.'),
(4, 1, 'In PHP, the superglobal array used to access form data submitted via POST is $_______.', 'fill_blank', 2.00, '$_POST is the superglobal variable containing POST payload.'),
(5, 1, 'What will be the output of `echo count([1, 2, 3]);` in PHP?', 'mcq', 2.00, 'The count() function returns the number of elements in an array, which is 3.')
ON DUPLICATE KEY UPDATE `id` = `id`;

-- Insert Options for Question 1
INSERT INTO `options` (`question_id`, `option_text`, `is_correct`) VALUES
(1, 'md5()', 0),
(1, 'sha1()', 0),
(1, 'password_hash()', 1),
(1, 'crypt_secret()', 0);

-- Options for Question 2 (True / False)
INSERT INTO `options` (`question_id`, `option_text`, `is_correct`) VALUES
(2, 'True', 1),
(2, 'False', 0);

-- Options for Question 3 (Multi Select)
INSERT INTO `options` (`question_id`, `option_text`, `is_correct`) VALUES
(3, '<header>', 1),
(3, '<article>', 1),
(3, '<footer>', 1),
(3, '<container>', 0);

-- Options for Question 4 (Fill in the blank correct answer string stored in text)
INSERT INTO `options` (`question_id`, `option_text`, `is_correct`) VALUES
(4, 'POST', 1);

-- Options for Question 5
INSERT INTO `options` (`question_id`, `option_text`, `is_correct`) VALUES
(5, '2', 0),
(5, '3', 1),
(5, '4', 0),
(5, '1', 0);
