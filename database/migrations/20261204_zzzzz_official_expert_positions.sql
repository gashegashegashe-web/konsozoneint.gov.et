SET @expert_account_assignment_table_exists = (
  SELECT COUNT(*)
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
);

SET @official_position_type_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_account_position_assignments'
    AND COLUMN_NAME = 'assignment_type'
    AND COLUMN_TYPE LIKE '%''official''%'
);

SET @official_position_type_sql = IF(
  @expert_account_assignment_table_exists = 0 OR @official_position_type_exists > 0,
  'DO 0',
  'ALTER TABLE `expert_account_position_assignments` MODIFY COLUMN `assignment_type` ENUM(''primary'', ''official'', ''delegated'') NOT NULL DEFAULT ''delegated'''
);

PREPARE official_position_type_statement FROM @official_position_type_sql;
EXECUTE official_position_type_statement;
DEALLOCATE PREPARE official_position_type_statement;
