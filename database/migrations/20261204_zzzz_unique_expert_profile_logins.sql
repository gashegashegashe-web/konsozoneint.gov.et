ALTER TABLE `users` MODIFY `full_name` VARCHAR(150) NOT NULL;

SET @expert_profile_unique_index_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND INDEX_NAME = 'uq_users_expert_profile'
    AND NON_UNIQUE = 0
);

SET @add_expert_profile_unique_index_sql = IF(
  @expert_profile_unique_index_exists = 0,
  'ALTER TABLE `users` ADD UNIQUE KEY `uq_users_expert_profile` (`expert_id`)',
  'SELECT 1'
);

PREPARE add_expert_profile_unique_index_statement FROM @add_expert_profile_unique_index_sql;
EXECUTE add_expert_profile_unique_index_statement;
DEALLOCATE PREPARE add_expert_profile_unique_index_statement;
