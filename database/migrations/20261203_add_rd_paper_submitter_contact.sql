ALTER TABLE `rd_papers`
  ADD COLUMN `phone` VARCHAR(50) NULL AFTER `institution`,
  ADD COLUMN `email` VARCHAR(120) NULL AFTER `phone`;
