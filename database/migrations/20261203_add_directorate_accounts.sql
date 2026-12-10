ALTER TABLE `users`
  ADD COLUMN `directorate_id` TINYINT UNSIGNED NULL AFTER `full_name`;

ALTER TABLE `service_requests`
  ADD INDEX `idx_request_directorate` (`directorate_id`);

INSERT INTO `roles` (`role_name`, `display_name`, `description`)
VALUES (
  'directorate_officer',
  'Directorate Officer',
  'Views service requests assigned to the officer''s directorate.'
)
ON DUPLICATE KEY UPDATE
  `display_name` = VALUES(`display_name`),
  `description` = VALUES(`description`);
