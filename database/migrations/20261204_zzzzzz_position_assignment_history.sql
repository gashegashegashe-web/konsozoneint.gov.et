SET @assignment_history_has_end_date = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND COLUMN_NAME = 'ended_at'
);
SET @assignment_history_sql = IF(
  @assignment_history_has_end_date = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD COLUMN `ended_at` DATETIME NULL AFTER `created_at`',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;

SET @assignment_history_has_ended_by = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND COLUMN_NAME = 'ended_by'
);
SET @assignment_history_sql = IF(
  @assignment_history_has_ended_by = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD COLUMN `ended_by` INT UNSIGNED NULL AFTER `ended_at`',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;

SET @assignment_history_has_reason = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND COLUMN_NAME = 'end_reason'
);
SET @assignment_history_sql = IF(
  @assignment_history_has_reason = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD COLUMN `end_reason` VARCHAR(255) NULL AFTER `ended_by`',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;

SET @assignment_history_has_letter = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND COLUMN_NAME = 'has_assignment_letter'
);
SET @assignment_history_sql = IF(
  @assignment_history_has_letter = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD COLUMN `has_assignment_letter` TINYINT(1) NOT NULL DEFAULT 0 AFTER `assignment_type`',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;
UPDATE `expert_account_position_assignments`
SET `has_assignment_letter` = 1
WHERE `assignment_type` = 'delegated' AND `has_assignment_letter` = 0;

SET @assignment_history_has_active_slot = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND COLUMN_NAME = 'active_position_assignment_id'
);
SET @assignment_history_sql = IF(
  @assignment_history_has_active_slot = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD COLUMN `active_position_assignment_id` INT UNSIGNED GENERATED ALWAYS AS (IF(`ended_at` IS NULL, `position_assignment_id`, NULL)) STORED AFTER `end_reason`',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;

SET @assignment_history_has_slot_index = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND INDEX_NAME = 'idx_account_position_slot'
);
SET @assignment_history_sql = IF(
  @assignment_history_has_slot_index = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD INDEX `idx_account_position_slot` (`position_assignment_id`)',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;

SET @assignment_history_has_old_unique = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND INDEX_NAME = 'uq_account_position_assignment'
);
SET @assignment_history_sql = IF(
  @assignment_history_has_old_unique > 0,
  'ALTER TABLE `expert_account_position_assignments` DROP INDEX `uq_account_position_assignment`',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;

SET @assignment_history_has_active_unique = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND INDEX_NAME = 'uq_active_position_assignment'
);
SET @assignment_history_sql = IF(
  @assignment_history_has_active_unique = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD UNIQUE KEY `uq_active_position_assignment` (`active_position_assignment_id`)',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;

SET @assignment_history_has_user_index = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND INDEX_NAME = 'idx_account_position_user'
);
SET @assignment_history_sql = IF(
  @assignment_history_has_user_index > 0,
  'ALTER TABLE `expert_account_position_assignments` DROP INDEX `idx_account_position_user`, ADD INDEX `idx_account_position_user` (`user_id`, `ended_at`, `assignment_type`)',
  'ALTER TABLE `expert_account_position_assignments` ADD INDEX `idx_account_position_user` (`user_id`, `ended_at`, `assignment_type`)'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;

SET @assignment_history_user_fk_rule = (
  SELECT rc.DELETE_RULE
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  JOIN information_schema.KEY_COLUMN_USAGE kcu
    ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
   AND kcu.TABLE_NAME = rc.TABLE_NAME
   AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
    AND rc.TABLE_NAME = 'expert_account_position_assignments'
    AND kcu.COLUMN_NAME = 'user_id'
  LIMIT 1
);
SET @assignment_history_user_fk_name = (
  SELECT rc.CONSTRAINT_NAME
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  JOIN information_schema.KEY_COLUMN_USAGE kcu
    ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
   AND kcu.TABLE_NAME = rc.TABLE_NAME
   AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
    AND rc.TABLE_NAME = 'expert_account_position_assignments'
    AND kcu.COLUMN_NAME = 'user_id'
  LIMIT 1
);
SET @assignment_history_sql = IF(
  @assignment_history_user_fk_rule IS NOT NULL AND @assignment_history_user_fk_rule <> 'RESTRICT',
  CONCAT('ALTER TABLE `expert_account_position_assignments` DROP FOREIGN KEY `', @assignment_history_user_fk_name, '`'),
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;
SET @assignment_history_user_fk_exists = (
  SELECT COUNT(*)
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  JOIN information_schema.KEY_COLUMN_USAGE kcu
    ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
   AND kcu.TABLE_NAME = rc.TABLE_NAME
   AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
    AND rc.TABLE_NAME = 'expert_account_position_assignments'
    AND kcu.COLUMN_NAME = 'user_id'
);
SET @assignment_history_sql = IF(
  @assignment_history_user_fk_exists = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD CONSTRAINT `fk_account_position_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;

SET @assignment_history_slot_fk_rule = (
  SELECT rc.DELETE_RULE
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  JOIN information_schema.KEY_COLUMN_USAGE kcu
    ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
   AND kcu.TABLE_NAME = rc.TABLE_NAME
   AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
    AND rc.TABLE_NAME = 'expert_account_position_assignments'
    AND kcu.COLUMN_NAME = 'position_assignment_id'
  LIMIT 1
);
SET @assignment_history_slot_fk_name = (
  SELECT rc.CONSTRAINT_NAME
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  JOIN information_schema.KEY_COLUMN_USAGE kcu
    ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
   AND kcu.TABLE_NAME = rc.TABLE_NAME
   AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
    AND rc.TABLE_NAME = 'expert_account_position_assignments'
    AND kcu.COLUMN_NAME = 'position_assignment_id'
  LIMIT 1
);
SET @assignment_history_sql = IF(
  @assignment_history_slot_fk_rule IS NOT NULL AND @assignment_history_slot_fk_rule <> 'RESTRICT',
  CONCAT('ALTER TABLE `expert_account_position_assignments` DROP FOREIGN KEY `', @assignment_history_slot_fk_name, '`'),
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;
SET @assignment_history_slot_fk_exists = (
  SELECT COUNT(*)
  FROM information_schema.REFERENTIAL_CONSTRAINTS rc
  JOIN information_schema.KEY_COLUMN_USAGE kcu
    ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
   AND kcu.TABLE_NAME = rc.TABLE_NAME
   AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
  WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
    AND rc.TABLE_NAME = 'expert_account_position_assignments'
    AND kcu.COLUMN_NAME = 'position_assignment_id'
);
SET @assignment_history_sql = IF(
  @assignment_history_slot_fk_exists = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD CONSTRAINT `fk_account_position_assignment` FOREIGN KEY (`position_assignment_id`) REFERENCES `expert_position_assignments` (`id`) ON DELETE RESTRICT',
  'DO 0'
);
PREPARE assignment_history_statement FROM @assignment_history_sql;
EXECUTE assignment_history_statement;
DEALLOCATE PREPARE assignment_history_statement;
