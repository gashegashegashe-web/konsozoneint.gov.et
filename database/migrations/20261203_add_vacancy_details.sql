ALTER TABLE `news`
  ADD COLUMN `vacancy_organization_title` VARCHAR(255) NULL AFTER `featured_image`,
  ADD COLUMN `vacancy_position_id` VARCHAR(100) NULL AFTER `vacancy_organization_title`,
  ADD COLUMN `vacancy_directorate` VARCHAR(200) NULL AFTER `vacancy_position_id`,
  ADD COLUMN `vacancy_salary` VARCHAR(120) NULL AFTER `vacancy_directorate`,
  ADD COLUMN `vacancy_employment_type` VARCHAR(100) NULL AFTER `vacancy_salary`,
  ADD COLUMN `vacancy_contact_phone` VARCHAR(50) NULL AFTER `vacancy_employment_type`,
  ADD COLUMN `vacancy_document_path` VARCHAR(255) NULL AFTER `vacancy_contact_phone`,
  ADD COLUMN `vacancy_education_level` VARCHAR(150) NULL AFTER `vacancy_document_path`,
  ADD COLUMN `vacancy_field_of_study` VARCHAR(255) NULL AFTER `vacancy_education_level`,
  ADD COLUMN `vacancy_application_period` VARCHAR(150) NULL AFTER `vacancy_field_of_study`,
  ADD COLUMN `vacancy_duty_station` VARCHAR(200) NULL AFTER `vacancy_application_period`,
  ADD COLUMN `vacancy_experience` VARCHAR(255) NULL AFTER `vacancy_duty_station`,
  ADD UNIQUE KEY `uq_news_vacancy_position_id` (`vacancy_position_id`);
