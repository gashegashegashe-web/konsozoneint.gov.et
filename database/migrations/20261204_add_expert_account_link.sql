ALTER TABLE `users`
  ADD COLUMN `expert_id` INT UNSIGNED NULL AFTER `directorate_id`,
  ADD INDEX `idx_users_expert` (`expert_id`);

ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_expert`
  FOREIGN KEY (`expert_id`) REFERENCES `experts` (`id`) ON DELETE SET NULL;
