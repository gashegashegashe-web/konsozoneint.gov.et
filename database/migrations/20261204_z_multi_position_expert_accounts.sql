SET @expert_account_position_index_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND INDEX_NAME = 'uq_users_directorate_expert_position'
);

SET @expert_account_position_index_sql = IF(
  @expert_account_position_index_exists > 0,
  'ALTER TABLE `users` DROP INDEX `uq_users_directorate_expert_position`',
  'SELECT 1'
);

PREPARE expert_account_position_index_statement FROM @expert_account_position_index_sql;
EXECUTE expert_account_position_index_statement;
DEALLOCATE PREPARE expert_account_position_index_statement;

CREATE TABLE IF NOT EXISTS `expert_account_position_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `position_assignment_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_account_position_assignment` (`position_assignment_id`),
  INDEX `idx_account_position_user` (`user_id`),
  CONSTRAINT `fk_account_position_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_account_position_assignment` FOREIGN KEY (`position_assignment_id`) REFERENCES `expert_position_assignments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `expert_account_position_assignments` (`user_id`, `position_assignment_id`)
SELECT u.id, epa.id
FROM users u
JOIN user_roles ur ON ur.user_id = u.id
JOIN roles r ON r.id = ur.role_id
JOIN expert_position_assignments epa
  ON epa.directorate_id = u.directorate_id
 AND epa.position_name = u.expert_position
WHERE r.role_name = 'expert_contributor'
  AND (u.expert_id IS NULL OR u.expert_id = epa.expert_id);

UPDATE users u
JOIN expert_account_position_assignments uepa ON uepa.user_id = u.id
JOIN expert_position_assignments epa ON epa.id = uepa.position_assignment_id
SET u.expert_id = epa.expert_id
WHERE u.expert_id IS NULL;
