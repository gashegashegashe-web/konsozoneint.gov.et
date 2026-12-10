CREATE TABLE IF NOT EXISTS `directorate_leadership_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `directorate_id` TINYINT UNSIGNED NOT NULL,
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `ended_at` DATETIME NULL,
  `ended_by` INT UNSIGNED NULL,
  `end_reason` VARCHAR(255) NULL,
  `active_directorate_id` TINYINT UNSIGNED
    GENERATED ALWAYS AS (IF(`ended_at` IS NULL, `directorate_id`, NULL)) STORED,
  UNIQUE KEY `uq_active_directorate_leader` (`active_directorate_id`),
  INDEX `idx_directorate_leader_user` (`user_id`, `ended_at`),
  CONSTRAINT `fk_directorate_leader_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `directorate_leadership_assignments` (`user_id`, `directorate_id`)
SELECT DISTINCT u.`id`, u.`directorate_id`
FROM `users` u
JOIN `user_roles` ur ON ur.`user_id` = u.`id`
JOIN `roles` r ON r.`id` = ur.`role_id`
WHERE r.`role_name` = 'directorate_officer'
  AND u.`status` = 'active'
  AND u.`directorate_id` IS NOT NULL
  AND NOT EXISTS (
    SELECT 1
    FROM `directorate_leadership_assignments` dla
    WHERE dla.`user_id` = u.`id`
      AND dla.`ended_at` IS NULL
  );
