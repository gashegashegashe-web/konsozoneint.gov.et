CREATE TABLE IF NOT EXISTS `rd_submission_controls` (
  `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  `proposal_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `paper_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `innovation_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_by` INT UNSIGNED NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rd_submission_controls_admin` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `rd_submission_controls` (`id`) VALUES (1);
