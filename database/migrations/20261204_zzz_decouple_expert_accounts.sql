SET @expert_position_foreign_key = (
  SELECT CONSTRAINT_NAME
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_position_assignments'
    AND COLUMN_NAME = 'expert_id'
    AND REFERENCED_TABLE_NAME = 'experts'
  LIMIT 1
);

SET @drop_expert_position_foreign_key_sql = IF(
  @expert_position_foreign_key IS NULL,
  'SELECT 1',
  CONCAT('ALTER TABLE `expert_position_assignments` DROP FOREIGN KEY `', REPLACE(@expert_position_foreign_key, '`', '``'), '`')
);

PREPARE drop_expert_position_foreign_key_statement FROM @drop_expert_position_foreign_key_sql;
EXECUTE drop_expert_position_foreign_key_statement;
DEALLOCATE PREPARE drop_expert_position_foreign_key_statement;

SET @expert_position_nullable = (
  SELECT IS_NULLABLE
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_position_assignments'
    AND COLUMN_NAME = 'expert_id'
);

SET @make_expert_position_nullable_sql = IF(
  @expert_position_nullable = 'NO',
  'ALTER TABLE `expert_position_assignments` MODIFY `expert_id` INT UNSIGNED NULL',
  'SELECT 1'
);

PREPARE make_expert_position_nullable_statement FROM @make_expert_position_nullable_sql;
EXECUTE make_expert_position_nullable_statement;
DEALLOCATE PREPARE make_expert_position_nullable_statement;

SET @expert_position_foreign_key_exists = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'expert_position_assignments'
    AND CONSTRAINT_NAME = 'fk_expert_position_profile'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);

SET @add_expert_position_foreign_key_sql = IF(
  @expert_position_foreign_key_exists = 0,
  'ALTER TABLE `expert_position_assignments` ADD CONSTRAINT `fk_expert_position_profile` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`id`) ON DELETE SET NULL',
  'SELECT 1'
);

PREPARE add_expert_position_foreign_key_statement FROM @add_expert_position_foreign_key_sql;
EXECUTE add_expert_position_foreign_key_statement;
DEALLOCATE PREPARE add_expert_position_foreign_key_statement;

SET @request_account_column_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'service_requests'
    AND COLUMN_NAME = 'assigned_expert_account_id'
);

SET @add_request_account_column_sql = IF(
  @request_account_column_exists = 0,
  'ALTER TABLE `service_requests` ADD COLUMN `assigned_expert_account_id` INT UNSIGNED NULL AFTER `assigned_expert_id`',
  'SELECT 1'
);

PREPARE add_request_account_column_statement FROM @add_request_account_column_sql;
EXECUTE add_request_account_column_statement;
DEALLOCATE PREPARE add_request_account_column_statement;

SET @request_account_index_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'service_requests'
    AND INDEX_NAME = 'idx_request_expert_account'
);

SET @add_request_account_index_sql = IF(
  @request_account_index_exists = 0,
  'ALTER TABLE `service_requests` ADD INDEX `idx_request_expert_account` (`assigned_expert_account_id`)',
  'SELECT 1'
);

PREPARE add_request_account_index_statement FROM @add_request_account_index_sql;
EXECUTE add_request_account_index_statement;
DEALLOCATE PREPARE add_request_account_index_statement;

SET @request_account_foreign_key_exists = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'service_requests'
    AND CONSTRAINT_NAME = 'fk_request_expert_account'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);

SET @add_request_account_foreign_key_sql = IF(
  @request_account_foreign_key_exists = 0,
  'ALTER TABLE `service_requests` ADD CONSTRAINT `fk_request_expert_account` FOREIGN KEY (`assigned_expert_account_id`) REFERENCES `users` (`id`) ON DELETE SET NULL',
  'SELECT 1'
);

PREPARE add_request_account_foreign_key_statement FROM @add_request_account_foreign_key_sql;
EXECUTE add_request_account_foreign_key_statement;
DEALLOCATE PREPARE add_request_account_foreign_key_statement;

UPDATE service_requests sr
SET sr.assigned_expert_account_id = (
  SELECT MIN(u.id)
  FROM users u
  JOIN user_roles ur ON ur.user_id = u.id
  JOIN roles r ON r.id = ur.role_id
  WHERE u.expert_id = sr.assigned_expert_id
    AND r.role_name = 'expert_contributor'
)
WHERE sr.assigned_expert_account_id IS NULL
  AND sr.assigned_expert_id IS NOT NULL;
