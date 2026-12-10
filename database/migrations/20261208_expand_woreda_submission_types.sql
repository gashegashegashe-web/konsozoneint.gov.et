ALTER TABLE `woreda_submissions`
  MODIFY COLUMN `submission_type` ENUM('report', 'plan', 'letter', 'checklist', 'resource') NOT NULL;
