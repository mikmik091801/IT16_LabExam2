SET SQL_MODE = "STRICT_ALL_TABLES,NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `infosec_lab`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `infosec_lab`;

-- Drop old objects (order matters because of the foreign key).
DROP TABLE IF EXISTS `audit_log`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `users`;

-- ---------------------------------------------------------------------
-- Users (application accounts)
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(100) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,           -- bcrypt hash, NOT plaintext
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Default admin. Password is 'admin123' stored as a bcrypt hash.
-- (Change this after first login; the hash was produced by password_hash().)
INSERT INTO `users` (`username`, `password`) VALUES
('admin', '$2y$10$6J2lSSUTa.I46xDVJrdGzOw6mHLvbHFI/DnNnztqQ9wKVECX17W.y');

-- ---------------------------------------------------------------------
-- Courses (normalized out of students to remove redundancy)
-- ---------------------------------------------------------------------
CREATE TABLE `courses` (
  `course_id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_code`        VARCHAR(20)  NOT NULL,
  `course_name`        VARCHAR(100) NOT NULL,
  `course_description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`course_id`),
  UNIQUE KEY `uq_courses_code` (`course_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `courses` (`course_code`, `course_name`, `course_description`) VALUES
('BSIT', 'BS Information Technology', 'Bachelor of Science in Information Technology'),
('BSCS', 'BS Computer Science',       'Bachelor of Science in Computer Science'),
('BSIS', 'BS Information Systems',    'Bachelor of Science in Information Systems');

-- ---------------------------------------------------------------------
-- Students (references courses via foreign key)
-- ---------------------------------------------------------------------
CREATE TABLE `students` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` VARCHAR(50)  NOT NULL,
  `fullname`   VARCHAR(100) NOT NULL,
  `email`      VARCHAR(100) NOT NULL,
  `course_id`  INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_student_id` (`student_id`),
  UNIQUE KEY `uq_students_email` (`email`),
  KEY `idx_students_course` (`course_id`),
  CONSTRAINT `fk_students_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `students` (`student_id`, `fullname`, `email`, `course_id`) VALUES
('2021-0001', 'Juan Dela Cruz', 'juan@example.com',
   (SELECT course_id FROM courses WHERE course_code = 'BSIT'));

-- ---------------------------------------------------------------------
-- Audit log (records security-relevant events)
-- ---------------------------------------------------------------------
CREATE TABLE `audit_log` (
  `log_id`     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `action`     VARCHAR(100) NOT NULL,       -- e.g. LOGIN_SUCCESS, DELETE_STUDENT
  `details`    VARCHAR(255) DEFAULT NULL,
  `ip_address` VARCHAR(45)  DEFAULT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
