-- Database schema for S.P. Jain College - Rajgir Trip Form
-- Import this file in phpMyAdmin or run it via MySQL CLI.

CREATE DATABASE IF NOT EXISTS `rajgir_trip`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `rajgir_trip`;

CREATE TABLE IF NOT EXISTS `trip_registrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `age` TINYINT UNSIGNED NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(15) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `roll_number` VARCHAR(30) NOT NULL,
  `other_info` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_roll_number` (`roll_number`),
  UNIQUE KEY `uniq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trip_photos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `registration_id` INT UNSIGNED NOT NULL,
  `file_name` VARCHAR(80) NOT NULL,
  `caption` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_trip_photos_registration`
    FOREIGN KEY (`registration_id`) REFERENCES `trip_registrations` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
