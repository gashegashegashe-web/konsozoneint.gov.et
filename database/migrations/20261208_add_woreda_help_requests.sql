CREATE TABLE IF NOT EXISTS `woreda_help_requests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `office_id` TINYINT UNSIGNED NOT NULL,
  `submitted_by` INT UNSIGNED NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` MEDIUMTEXT NOT NULL,
  `status` ENUM('submitted', 'under_review', 'responded', 'closed') NOT NULL DEFAULT 'submitted',
  `admin_response` TEXT NULL,
  `responded_by` INT UNSIGNED NULL,
  `responded_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_woreda_help_request_office` FOREIGN KEY (`office_id`) REFERENCES `woreda_offices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_help_request_submitter` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_help_request_responder` FOREIGN KEY (`responded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_woreda_help_request_office_created` (`office_id`, `created_at`),
  INDEX `idx_woreda_help_request_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
