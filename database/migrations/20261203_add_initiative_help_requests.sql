CREATE TABLE IF NOT EXISTS `initiative_help_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `initiative_slug` VARCHAR(100) NOT NULL,
  `initiative_title` VARCHAR(200) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('New', 'Contacted', 'Resolved', 'Closed') NOT NULL DEFAULT 'New',
  `updated_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_initiative_help_slug_created` (`initiative_slug`, `created_at`),
  KEY `idx_initiative_help_status_created` (`status`, `created_at`),
  CONSTRAINT `fk_initiative_help_requests_admin` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
