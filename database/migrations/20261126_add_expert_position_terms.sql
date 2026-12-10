ALTER TABLE `experts`
  ADD COLUMN `start_date` DATE NULL AFTER `photo_path`,
  ADD COLUMN `end_date` DATE NULL AFTER `start_date`,
  ADD INDEX `idx_expert_position_term` (`job_title`, `start_date`, `end_date`);

UPDATE `experts`
SET `start_date` = DATE(`created_at`)
WHERE `start_date` IS NULL;
