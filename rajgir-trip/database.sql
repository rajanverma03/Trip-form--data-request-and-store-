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
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
