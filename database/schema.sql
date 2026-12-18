CREATE DATABASE IF NOT EXISTS `keysprint` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `keysprint`;

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `profile_picture` VARCHAR(255) DEFAULT NULL,
  `is_admin` TINYINT(1) DEFAULT 0,
  `current_streak` INT DEFAULT 0,
  `max_streak` INT DEFAULT 0,
  `last_test_date` DATE DEFAULT NULL,
  `total_chars_typed` BIGINT DEFAULT 0,
  `total_words_typed` BIGINT DEFAULT 0,
  `total_practice_time` BIGINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Typing results table
CREATE TABLE IF NOT EXISTS `typing_results` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `wpm` INT NOT NULL,
  `accuracy` DECIMAL(5,2) NOT NULL,
  `correct_chars` INT NOT NULL,
  `incorrect_chars` INT NOT NULL,
  `duration` INT NOT NULL,
  `mode` VARCHAR(20) NOT NULL,
  `chart_data` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_results_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Custom Texts Table
CREATE TABLE IF NOT EXISTS `custom_texts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `content` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_custom_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Quotes Table
CREATE TABLE IF NOT EXISTS `quotes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `text` TEXT NOT NULL,
  `length_type` ENUM('short', 'medium', 'long') NOT NULL,
  `source` VARCHAR(100) DEFAULT 'Unknown',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Coding Snippets Table
CREATE TABLE IF NOT EXISTS `coding_snippets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `language` VARCHAR(20) NOT NULL,
  `code` TEXT NOT NULL,
  `difficulty` ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Achievements Table
CREATE TABLE IF NOT EXISTS `achievements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `badge_name` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `unlocked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_badge` (`user_id`, `badge_name`),
  CONSTRAINT `fk_badge_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Daily Challenges Table
CREATE TABLE IF NOT EXISTS `daily_challenges` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `challenge_date` DATE NOT NULL UNIQUE,
  `text_content` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Daily Challenge Scores
CREATE TABLE IF NOT EXISTS `challenge_scores` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `challenge_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `wpm` INT NOT NULL,
  `accuracy` DECIMAL(5,2) NOT NULL,
  `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_challenge` (`user_id`, `challenge_id`),
  CONSTRAINT `fk_score_challenge` FOREIGN KEY (`challenge_id`) REFERENCES `daily_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_score_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
