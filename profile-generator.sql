-- ============================================================
--  Database: profile_generator
--  Compatible with: XAMPP / MySQL / MariaDB
--  Run this in phpMyAdmin or MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS `profile_generator`
  CHARACTER SET utf8
  COLLATE utf8_general_ci;

USE `profile_generator`;

-- ------------------------------------------------------------
-- Table: users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)  NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- Table: profiles
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `profiles` (
  `id`                INT(11)      NOT NULL AUTO_INCREMENT,
  `user_id`           INT(11)      NOT NULL,
  `fullname`          VARCHAR(100) NOT NULL,
  `age`               INT(3)       NOT NULL,
  `course`            VARCHAR(100) NOT NULL,
  `favorite_language` VARCHAR(50)  NOT NULL DEFAULT 'PHP',
  `bio`               TEXT         NOT NULL,
  `photo`             VARCHAR(255)          DEFAULT NULL,
  `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- Admin account
--   username : Lawrence
--   password : lawrence123  (bcrypt hash)
-- ⚠️  Keep your password safe!
-- ------------------------------------------------------------
INSERT INTO `users` (`username`, `password`) VALUES (
  'Lawrence',
  '$2y$10$ZXoDpD5AXPgbLzcLOEhL6.GVIV4ykMc4IDR.RR15PBPWy3A.g8LGC'
);