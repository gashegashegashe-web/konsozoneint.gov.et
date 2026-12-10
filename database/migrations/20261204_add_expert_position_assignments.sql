CREATE TABLE IF NOT EXISTS `expert_position_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `expert_id` INT UNSIGNED NOT NULL,
  `directorate_id` TINYINT UNSIGNED NOT NULL,
  `position_name` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_expert_position_directorate` (`directorate_id`, `position_name`),
  INDEX `idx_expert_position_profile` (`expert_id`),
  CONSTRAINT `fk_expert_position_profile` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
