SET @expert_delegation_type_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND COLUMN_NAME = 'assignment_type'
);

SET @expert_delegation_type_sql = IF(
  @expert_delegation_type_exists = 0,
  'ALTER TABLE `expert_account_position_assignments` ADD COLUMN `assignment_type` ENUM(''primary'', ''delegated'') NOT NULL DEFAULT ''delegated'' AFTER `position_assignment_id`',
  'SELECT 1'
);

PREPARE expert_delegation_type_statement FROM @expert_delegation_type_sql;
EXECUTE expert_delegation_type_statement;
DEALLOCATE PREPARE expert_delegation_type_statement;

SET @expert_delegation_backfill_sql = IF(
  @expert_delegation_type_exists = 0,
  'UPDATE `expert_account_position_assignments` eapa JOIN (SELECT user_id, MIN(id) AS primary_assignment_id FROM `expert_account_position_assignments` GROUP BY user_id) first_assignment ON first_assignment.user_id = eapa.user_id SET eapa.assignment_type = IF(eapa.id = first_assignment.primary_assignment_id, ''primary'', ''delegated'')',
  'SELECT 1'
);

PREPARE expert_delegation_backfill_statement FROM @expert_delegation_backfill_sql;
EXECUTE expert_delegation_backfill_statement;
DEALLOCATE PREPARE expert_delegation_backfill_statement;

SET @expert_home_position_backfill_sql = IF(
  @expert_delegation_type_exists = 0,
  'UPDATE `users` u JOIN `expert_account_position_assignments` eapa ON eapa.user_id = u.id AND eapa.assignment_type = ''primary'' JOIN `expert_position_assignments` epa ON epa.id = eapa.position_assignment_id SET u.directorate_id = epa.directorate_id, u.expert_position = epa.position_name WHERE u.directorate_id IS NULL OR u.expert_position IS NULL',
  'SELECT 1'
);

PREPARE expert_home_position_backfill_statement FROM @expert_home_position_backfill_sql;
EXECUTE expert_home_position_backfill_statement;
DEALLOCATE PREPARE expert_home_position_backfill_statement;

SET @expert_delegation_index_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND INDEX_NAME = 'idx_account_position_user'
    AND COLUMN_NAME = 'assignment_type'
);

SET @expert_delegation_index_sql = IF(
  @expert_delegation_index_exists = 0,
  'ALTER TABLE `expert_account_position_assignments` DROP INDEX `idx_account_position_user`, ADD INDEX `idx_account_position_user` (`user_id`, `assignment_type`)',
  'SELECT 1'
);

PREPARE expert_delegation_index_statement FROM @expert_delegation_index_sql;
EXECUTE expert_delegation_index_statement;
DEALLOCATE PREPARE expert_delegation_index_statement;
