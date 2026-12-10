ALTER TABLE `rd_papers`
  ADD COLUMN `objectives` TEXT NULL AFTER `abstract`,
  ADD COLUMN `methodology` TEXT NULL AFTER `objectives`,
  ADD COLUMN `expected_outcomes` TEXT NULL AFTER `methodology`,
  ADD COLUMN `community_impact` TEXT NULL AFTER `expected_outcomes`;
