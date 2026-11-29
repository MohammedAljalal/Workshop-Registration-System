-- Workshop Registration System Database Schema and Initial Data

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- Database creation
CREATE DATABASE IF NOT EXISTS `workshop_registration_system`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `workshop_registration_system`;

-- Drop old tables if they exist
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `certificates`;
DROP TABLE IF EXISTS `workshop_reviews`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `registrations`;
DROP TABLE IF EXISTS `workshops`;
DROP TABLE IF EXISTS `users`;

-- Users table (admin and students)
CREATE TABLE `users` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `full_name`  VARCHAR(150)     NOT NULL,
  `email`      VARCHAR(200)     NOT NULL,
  `password`   VARCHAR(255)     NOT NULL,
  `role`       ENUM('admin','student') NOT NULL DEFAULT 'student',
  `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Workshops table
CREATE TABLE `workshops` (
  `id`             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `title`          VARCHAR(200)      NOT NULL,
  `description`    TEXT              NOT NULL,
  `workshop_date`  DATE              NOT NULL,
  `start_time`     TIME              NOT NULL,
  `end_time`       TIME              NOT NULL,
  `location`       VARCHAR(200)      NOT NULL,
  `capacity`       SMALLINT UNSIGNED NOT NULL,
  `created_by`     INT UNSIGNED      NOT NULL,
  `created_at`     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_workshops_date` (`workshop_date`),
  KEY `idx_workshops_created_by` (`created_by`),
  CONSTRAINT `fk_workshops_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registrations table
CREATE TABLE `registrations` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED  NOT NULL,
  `workshop_id`   INT UNSIGNED  NOT NULL,
  `status`        ENUM('registered','cancelled','waitlist') NOT NULL DEFAULT 'registered',
  `registered_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_active_registration` (`user_id`, `workshop_id`, `status`),
  KEY `idx_registrations_user`     (`user_id`),
  KEY `idx_registrations_workshop` (`workshop_id`),
  KEY `idx_registrations_status`   (`status`),
  CONSTRAINT `fk_registrations_user`     FOREIGN KEY (`user_id`)     REFERENCES `users`     (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_registrations_workshop` FOREIGN KEY (`workshop_id`) REFERENCES `workshops` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Attendance tracking table
CREATE TABLE `attendance` (
  `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `registration_id`   INT UNSIGNED  NOT NULL,
  `attendance_status` ENUM('present','absent','not_marked') NOT NULL DEFAULT 'not_marked',
  `attendance_date`   DATE          NULL DEFAULT NULL,
  `updated_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance_registration` (`registration_id`),
  KEY `idx_attendance_status` (`attendance_status`),
  CONSTRAINT `fk_attendance_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Issued certificates table
CREATE TABLE `certificates` (
  `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `registration_id`   INT UNSIGNED  NOT NULL,
  `certificate_code`  VARCHAR(50)   NOT NULL,
  `issued_at`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cert_registration` (`registration_id`),
  UNIQUE KEY `uq_cert_code` (`certificate_code`),
  CONSTRAINT `fk_cert_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Workshop reviews and ratings table
CREATE TABLE `workshop_reviews` (
  `id`          INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `workshop_id` INT UNSIGNED      NOT NULL,
  `user_id`     INT UNSIGNED      NOT NULL,
  `rating`      TINYINT UNSIGNED  NOT NULL,
  `comment`     TEXT              NULL,
  `created_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_workshop_review` (`user_id`, `workshop_id`),
  KEY `idx_reviews_workshop` (`workshop_id`),
  CONSTRAINT `fk_reviews_workshop` FOREIGN KEY (`workshop_id`) REFERENCES `workshops` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_user`     FOREIGN KEY (`user_id`)     REFERENCES `users`     (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit activity logs table
CREATE TABLE `activity_logs` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `action`     VARCHAR(100) NOT NULL,
  `details`    TEXT         NULL,
  `ip_address` VARCHAR(45)  NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_user` (`user_id`),
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System notifications table
CREATE TABLE `notifications` (
  `id`              INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED      NOT NULL,
  `type`            VARCHAR(50)       NOT NULL,
  `recipient_email` VARCHAR(200)      NOT NULL,
  `subject`         VARCHAR(255)      NOT NULL,
  `message`         TEXT              NOT NULL,
  `status`          ENUM('sent','queued','failed') NOT NULL DEFAULT 'sent',
  `sent_at`         DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`),
  KEY `idx_notifications_type` (`type`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed data for testing

-- 1. Default user accounts
-- Admin:    admin@workshop.local / Admin@1234
-- Students: ahmed@student.local, sara@student.local, etc. / Student@1234
INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'System Administrator', 'admin@workshop.local', '$2y$12$Chh89meZ197eL4OiSdMSoOvqIb/B8VbYDQdaJ./T1Ls.1hF4ilMlS', 'admin', '2026-11-01 09:00:00'),
(2, 'Ahmed Al-Rashidi',     'ahmed@student.local',  '$2y$12$7VK156MmqehPEmr1ynVAMOgmahDG9xoFnKNdcUfhWRVXk9IUdOTPe', 'student', '2026-11-02 10:15:00'),
(3, 'Sara Al-Zahrani',      'sara@student.local',   '$2y$12$7VK156MmqehPEmr1ynVAMOgmahDG9xoFnKNdcUfhWRVXk9IUdOTPe', 'student', '2026-11-02 11:30:00'),
(4, 'Mohammed Al-Otaibi',   'moh@student.local',    '$2y$12$7VK156MmqehPEmr1ynVAMOgmahDG9xoFnKNdcUfhWRVXk9IUdOTPe', 'student', '2026-11-03 08:45:00'),
(5, 'Noura Al-Shehri',      'noura@student.local',  '$2y$12$7VK156MmqehPEmr1ynVAMOgmahDG9xoFnKNdcUfhWRVXk9IUdOTPe', 'student', '2026-11-04 14:20:00'),
(6, 'Khalid Al-Ghamdi',     'khalid@student.local', '$2y$12$7VK156MmqehPEmr1ynVAMOgmahDG9xoFnKNdcUfhWRVXk9IUdOTPe', 'student', '2026-11-05 16:00:00');

-- 2. Sample workshops
INSERT INTO `workshops` (`id`, `title`, `description`, `workshop_date`, `start_time`, `end_time`, `location`, `capacity`, `created_by`, `created_at`) VALUES
(1, 'Web Application Development with PHP & MySQL', 
    'A hands-on, practical deep dive into modern full-stack web engineering using PHP 8, MySQL PDO prepared statements, relational database architecture, and secure session management. Participants will build production-grade web modules.', 
    DATE_ADD(CURDATE(), INTERVAL 7 DAY), '10:00:00', '13:00:00', 'Computer Lab 3, College of Computing', 30, 1, '2026-11-10 09:30:00'),

(2, 'Cloud Architecture on AWS & Google Cloud', 
    'Explore modern cloud computing infrastructure, container deployment, serverless computing, and scalable database clustering on Google Cloud Platform and Amazon Web Services.', 
    DATE_ADD(CURDATE(), INTERVAL 14 DAY), '14:00:00', '17:00:00', 'Main Auditorium, Building B', 25, 1, '2026-11-11 11:00:00'),

(3, 'Cybersecurity Fundamentals: Defense & Auditing', 
    'Comprehensive training covering network security monitoring, web penetration testing, OWASP Top 10 vulnerabilities defense, SQL injection prevention, and secure coding practices.', 
    DATE_ADD(CURDATE(), INTERVAL 21 DAY), '09:00:00', '12:00:00', 'Cybersecurity Center, Room 204', 20, 1, '2026-11-12 13:15:00'),

(4, 'UI/UX Design Systems & Prototyping with Figma', 
    'Learn user research, interface prototyping, accessible color systems, responsive layouts, design tokens, and developer handoff using industry standard design tools.', 
    DATE_ADD(CURDATE(), INTERVAL 28 DAY), '11:00:00', '14:00:00', 'Innovation Hub, Design Studio A', 15, 1, '2026-11-13 15:45:00'),

(5, 'Specialized Machine Learning with Python Bootcamp', 
    'Intensive workshop focusing on supervised and unsupervised learning algorithms, scikit-learn, and neural network classification. Limited seats for high-impact mentor guidance.', 
    DATE_ADD(CURDATE(), INTERVAL 3 DAY), '15:00:00', '18:00:00', 'AI Research Lab, Room 102', 2, 1, '2026-11-14 10:00:00'),

(6, 'Git Version Control & Modern DevOps Pipelines', 
    'Master professional Git branching strategies, pull requests review, merge conflict resolution, and CI/CD automated deployment workflows.', 
    DATE_SUB(CURDATE(), INTERVAL 5 DAY), '10:00:00', '13:00:00', 'Virtual Conference Room 1', 20, 1, '2026-11-01 10:00:00');

-- 3. Initial registrations
INSERT INTO `registrations` (`id`, `user_id`, `workshop_id`, `status`, `registered_at`) VALUES
(1, 2, 1, 'registered', '2026-11-15 10:00:00'),
(2, 3, 1, 'registered', '2026-11-15 11:20:00'),
(3, 4, 1, 'registered', '2026-11-16 09:10:00'),
(4, 5, 1, 'registered', '2026-11-16 14:05:00'),
(5, 2, 2, 'registered', '2026-11-17 12:00:00'),
(6, 4, 2, 'registered', '2026-11-17 13:45:00'),
(7, 6, 2, 'registered', '2026-11-18 16:30:00'),
(8, 3, 3, 'registered', '2026-11-18 08:30:00'),
(9, 5, 3, 'registered', '2026-11-18 10:15:00'),
(10, 6, 3, 'registered', '2026-11-19 11:00:00'),
(11, 2, 5, 'registered', '2026-11-19 14:00:00'),
(12, 3, 5, 'registered', '2026-11-19 15:30:00'),
(13, 3, 2, 'cancelled',  '2026-11-17 12:30:00'),
(14, 2, 6, 'registered', '2026-11-02 11:00:00'),
(15, 3, 6, 'registered', '2026-11-02 12:00:00'),
(16, 4, 6, 'registered', '2026-11-03 10:30:00'),
(17, 5, 6, 'registered', '2026-11-03 15:00:00');

-- 4. Attendance records
INSERT INTO `attendance` (`id`, `registration_id`, `attendance_status`, `attendance_date`, `updated_at`) VALUES
(1, 14, 'present', DATE_SUB(CURDATE(), INTERVAL 5 DAY), '2026-11-25 13:10:00'),
(2, 15, 'present', DATE_SUB(CURDATE(), INTERVAL 5 DAY), '2026-11-25 13:10:00'),
(3, 16, 'absent',  DATE_SUB(CURDATE(), INTERVAL 5 DAY), '2026-11-25 13:10:00'),
(4, 17, 'present', DATE_SUB(CURDATE(), INTERVAL 5 DAY), '2026-11-25 13:10:00'),
(5, 1,  'present', CURDATE(), CURRENT_TIMESTAMP),
(6, 2,  'not_marked', NULL,   CURRENT_TIMESTAMP),
(7, 3,  'not_marked', NULL,   CURRENT_TIMESTAMP),
(8, 4,  'not_marked', NULL,   CURRENT_TIMESTAMP);

-- 5. Certificates
INSERT INTO `certificates` (`id`, `registration_id`, `certificate_code`, `issued_at`) VALUES
(1, 14, 'CERT-2026-W6-U2-A89F', '2026-11-25 14:00:00'),
(2, 15, 'CERT-2026-W6-U3-B71C', '2026-11-25 14:00:00'),
(3, 17, 'CERT-2026-W6-U5-C43D', '2026-11-25 14:00:00');

-- 6. Workshop reviews
INSERT INTO `workshop_reviews` (`id`, `workshop_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(1, 6, 2, 5, 'Outstanding workshop! The Git branching strategies and hands-on conflict resolution exercises were extremely practical.', '2026-11-26 14:00:00'),
(2, 6, 3, 5, 'Well organized, excellent instructor explanations and great team collaboration.', '2026-11-26 15:30:00');

-- 7. Activity logs
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'SYSTEM_INIT', 'Workshop Registration System initialized with core modules.', '127.0.0.1', '2026-11-01 09:00:00'),
(2, 1, 'WORKSHOP_CREATED', 'Created workshop: Web Application Development with PHP & MySQL', '127.0.0.1', '2026-11-10 09:30:00'),
(3, 1, 'ATTENDANCE_MARKED', 'Recorded attendance for Workshop 6: 3 Present, 1 Absent', '127.0.0.1', '2026-11-25 13:10:00');

-- 8. Sample notifications
INSERT INTO `notifications` (`id`, `user_id`, `type`, `recipient_email`, `subject`, `message`, `status`, `sent_at`) VALUES
(1, 2, 'REGISTRATION_CONFIRMED', 'ahmed@student.local', 'Registration Confirmed: Web Application Development with PHP & MySQL', 'Dear Ahmed Al-Ghamdi,\n\nYour registration for the workshop "Web Application Development with PHP & MySQL" on 2026-11-20 has been confirmed.\n\nLocation: Lab Building B - Room 102.\nPlease make sure to arrive 10 minutes before the session starts.\n\nBest regards,\nWorkshop Management Team', 'sent', '2026-11-15 10:00:05'),
(2, 3, 'WAITLIST_JOINED', 'sara@student.local', 'Waiting List Confirmation: Advanced Cybersecurity & Ethical Hacking', 'Dear Sara Al-Harbi,\n\nYou have been placed on the waiting list for "Advanced Cybersecurity & Ethical Hacking". If an enrolled student cancels their registration, you will be automatically enrolled and notified immediately.\n\nBest regards,\nWorkshop Management Team', 'sent', '2026-11-18 10:15:02');

COMMIT;
