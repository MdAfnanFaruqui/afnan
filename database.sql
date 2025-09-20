-- Internship Portal Database Schema
-- Created: September 2025
-- Version: 1.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- Create Database
CREATE DATABASE IF NOT EXISTS `internship_portal` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `internship_portal`;

-- Table: users
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `role` enum('student','company','admin') NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `email_verified` tinyint(1) DEFAULT 0,
  `verification_token` varchar(100) DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `role` (`role`),
  KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: student_profiles
CREATE TABLE `student_profiles` (
  `user_id` int(11) NOT NULL,
  `university` varchar(255) DEFAULT NULL,
  `degree` varchar(100) DEFAULT NULL,
  `graduation_year` year(4) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `resume_path` varchar(255) DEFAULT NULL,
  `gpa` decimal(3,2) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `linkedin_url` varchar(255) DEFAULT NULL,
  `github_url` varchar(255) DEFAULT NULL,
  `portfolio_url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_student_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: company_profiles
CREATE TABLE `company_profiles` (
  `user_id` int(11) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `company_size` enum('1-10','11-50','51-200','201-500','501-1000','1000+') DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `verification_documents` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  KEY `verified` (`verified`),
  KEY `industry` (`industry`),
  CONSTRAINT `fk_company_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: internships
CREATE TABLE `internships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `requirements` text DEFAULT NULL,
  `responsibilities` text DEFAULT NULL,
  `location` varchar(255) NOT NULL,
  `location_type` enum('remote','hybrid','onsite') DEFAULT 'onsite',
  `duration` varchar(50) NOT NULL,
  `stipend` decimal(10,2) DEFAULT NULL,
  `currency` varchar(3) DEFAULT 'USD',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `application_deadline` date NOT NULL,
  `max_applicants` int(11) DEFAULT 50,
  `skills_required` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `status` enum('pending','approved','rejected','expired','closed') DEFAULT 'pending',
  `featured` tinyint(1) DEFAULT 0,
  `views` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `company_id` (`company_id`),
  KEY `status` (`status`),
  KEY `application_deadline` (`application_deadline`),
  KEY `category` (`category`),
  KEY `location` (`location`),
  CONSTRAINT `fk_internship_company` FOREIGN KEY (`company_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: applications
CREATE TABLE `applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `cover_letter` text DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `status` enum('applied','under_review','shortlisted','accepted','rejected','withdrawn','completed') DEFAULT 'applied',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewer_notes` text DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `completion_certificate` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_application` (`internship_id`,`student_id`),
  KEY `student_id` (`student_id`),
  KEY `status` (`status`),
  KEY `applied_at` (`applied_at`),
  CONSTRAINT `fk_application_internship` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_application_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: reviews
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `overall_rating` int(1) NOT NULL CHECK (`overall_rating` >= 1 AND `overall_rating` <= 5),
  `work_environment_rating` int(1) NOT NULL CHECK (`work_environment_rating` >= 1 AND `work_environment_rating` <= 5),
  `learning_opportunities_rating` int(1) NOT NULL CHECK (`learning_opportunities_rating` >= 1 AND `learning_opportunities_rating` <= 5),
  `mentor_support_rating` int(1) NOT NULL CHECK (`mentor_support_rating` >= 1 AND `mentor_support_rating` <= 5),
  `work_life_balance_rating` int(1) NOT NULL CHECK (`work_life_balance_rating` >= 1 AND `work_life_balance_rating` <= 5),
  `stipend_satisfaction_rating` int(1) NOT NULL CHECK (`stipend_satisfaction_rating` >= 1 AND `stipend_satisfaction_rating` <= 5),
  `review_title` varchar(255) NOT NULL,
  `review_text` text NOT NULL,
  `pros` text DEFAULT NULL,
  `cons` text DEFAULT NULL,
  `tips` text DEFAULT NULL,
  `would_recommend` tinyint(1) NOT NULL,
  `is_anonymous` tinyint(1) DEFAULT 0,
  `is_approved` tinyint(1) DEFAULT 0,
  `admin_notes` text DEFAULT NULL,
  `helpful_count` int(11) DEFAULT 0,
  `reported_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_review` (`internship_id`,`student_id`),
  KEY `student_id` (`student_id`),
  KEY `is_approved` (`is_approved`),
  KEY `overall_rating` (`overall_rating`),
  CONSTRAINT `fk_review_internship` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_review_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: admin_logs
CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` enum('user','internship','review','application','system') NOT NULL,
  `target_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  KEY `action` (`action`),
  KEY `target_type` (`target_type`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `fk_log_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: notifications
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('application_status','new_internship','review_approved','system_alert') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `related_id` int(11) DEFAULT NULL,
  `related_type` enum('internship','application','review') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`),
  KEY `type` (`type`),
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: saved_internships
CREATE TABLE `saved_internships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `internship_id` int(11) NOT NULL,
  `saved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_saved` (`student_id`,`internship_id`),
  KEY `internship_id` (`internship_id`),
  CONSTRAINT `fk_saved_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_saved_internship` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Default Admin User
INSERT INTO `users` (`email`, `password`, `first_name`, `last_name`, `role`, `is_active`, `email_verified`) VALUES 
('admin@internportal.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System', 'Administrator', 'admin', 1, 1);

-- Insert Sample Data
INSERT INTO `users` (`email`, `password`, `first_name`, `last_name`, `role`, `phone`, `is_active`, `email_verified`) VALUES 
('john.doe@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Doe', 'student', '+1234567890', 1, 1),
('jane.smith@company.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Smith', 'company', '+1987654321', 1, 1),
('alice.wilson@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice', 'Wilson', 'student', '+1122334455', 1, 1);

INSERT INTO `student_profiles` (`user_id`, `university`, `degree`, `graduation_year`, `skills`, `gpa`, `bio`) VALUES 
(2, 'Stanford University', 'Computer Science', 2025, 'JavaScript, Python, React, Node.js', 3.85, 'Passionate software engineering student with experience in full-stack development.'),
(4, 'MIT', 'Data Science', 2026, 'Python, SQL, Machine Learning, Data Analysis', 3.92, 'Data science enthusiast with strong analytical and programming skills.');

INSERT INTO `company_profiles` (`user_id`, `company_name`, `industry`, `company_size`, `website`, `description`, `city`, `state`, `country`, `verified`) VALUES 
(3, 'TechCorp Solutions', 'Technology', '501-1000', 'https://techcorp.com', 'Leading software development company specializing in innovative web solutions.', 'San Francisco', 'California', 'USA', 1);

INSERT INTO `internships` (`company_id`, `title`, `description`, `requirements`, `location`, `duration`, `stipend`, `start_date`, `end_date`, `application_deadline`, `skills_required`, `category`, `status`) VALUES 
(3, 'Software Engineering Intern', 'Work on cutting-edge web applications using modern technologies. You will collaborate with our development team to build scalable solutions.', 'Computer Science major, knowledge of JavaScript, Git experience preferred', 'San Francisco, CA', '12 weeks', 3000.00, '2025-06-01', '2025-08-24', '2025-04-15', 'JavaScript, React, Node.js, Git', 'Technology', 'approved'),
(3, 'Data Science Intern', 'Analyze large datasets and build machine learning models to derive insights for our clients.', 'Statistics/Math major, Python and SQL knowledge required', 'Remote', '10 weeks', 2800.00, '2025-06-15', '2025-08-24', '2025-04-30', 'Python, SQL, Machine Learning, Statistics', 'Data Science', 'approved');

COMMIT;

-- Create Indexes for Performance
CREATE INDEX idx_internships_search ON internships(title, location, category, status);
CREATE INDEX idx_applications_student_status ON applications(student_id, status);
CREATE INDEX idx_reviews_approved_rating ON reviews(is_approved, overall_rating);
CREATE INDEX idx_users_role_active ON users(role, is_active);

-- Add Full Text Search Indexes
ALTER TABLE internships ADD FULLTEXT(title, description, requirements);
ALTER TABLE company_profiles ADD FULLTEXT(company_name, description);