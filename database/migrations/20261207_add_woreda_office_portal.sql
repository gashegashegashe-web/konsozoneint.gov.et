INSERT INTO `roles` (`role_name`, `display_name`, `description`)
VALUES (
  'woreda_office',
  'Woreda Office',
  'Submits office reports, plans, and resources and receives guidance from zonal administrators.'
)
ON DUPLICATE KEY UPDATE
  `display_name` = VALUES(`display_name`),
  `description` = VALUES(`description`);

CREATE TABLE IF NOT EXISTS `woreda_offices` (
  `id` TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `office_key` VARCHAR(40) NOT NULL UNIQUE,
  `office_name` VARCHAR(180) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `woreda_offices` (`id`, `office_key`, `office_name`) VALUES
(1, 'karat-town', 'Karat Town Administrative Innovation and Technology Office'),
(2, 'karat-zuria', 'Karat Zuria Woreda Innovation and Technology Office'),
(3, 'kena', 'Kena Woreda Innovation and Technology Office'),
(4, 'zegen-zuria', 'Zegen Zuria Woreda Innovation and Technology Office'),
(5, 'kolme', 'Kolme Woreda Innovation and Technology Office')
ON DUPLICATE KEY UPDATE `office_name` = VALUES(`office_name`);

CREATE TABLE IF NOT EXISTS `woreda_office_users` (
  `office_id` TINYINT UNSIGNED PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_woreda_office_user_office` FOREIGN KEY (`office_id`) REFERENCES `woreda_offices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_office_user_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `woreda_submissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `office_id` TINYINT UNSIGNED NOT NULL,
  `submitted_by` INT UNSIGNED NOT NULL,
  `submission_type` ENUM('report', 'plan', 'resource') NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `content` MEDIUMTEXT NOT NULL,
  `attachment_path` VARCHAR(255) NULL,
  `status` ENUM('submitted', 'under_review', 'revision_requested', 'accepted') NOT NULL DEFAULT 'submitted',
  `admin_feedback` TEXT NULL,
  `reviewed_by` INT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_woreda_submission_office` FOREIGN KEY (`office_id`) REFERENCES `woreda_offices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_submission_user` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_submission_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_woreda_submission_office_created` (`office_id`, `created_at`),
  INDEX `idx_woreda_submission_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `woreda_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `office_id` TINYINT UNSIGNED NOT NULL,
  `message_type` ENUM('checklist', 'official_letter', 'plan', 'feedback') NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `content` MEDIUMTEXT NOT NULL,
  `attachment_path` VARCHAR(255) NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_woreda_message_office` FOREIGN KEY (`office_id`) REFERENCES `woreda_offices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_message_author` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_woreda_message_office_created` (`office_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
