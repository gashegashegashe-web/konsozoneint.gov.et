-- ========================================================
-- Konso Zone Innovation and Technology Office
-- Database Schema: konso_karat_innovation_db
-- Compatibility: MySQL 5.7+, MySQL 8.0+, MariaDB 10.3+
-- Engine: InnoDB, Charset: utf8mb4, Collation: utf8mb4_unicode_ci
-- ========================================================

CREATE DATABASE IF NOT EXISTS `konso_karat_innovation_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `konso_karat_innovation_db`;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. ROLES TABLE
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_name` VARCHAR(50) NOT NULL UNIQUE,
  `display_name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. USERS TABLE
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `directorate_id` TINYINT UNSIGNED NULL,
  `expert_id` INT UNSIGNED NULL,
  `expert_position` VARCHAR(150) NULL,
  `phone` VARCHAR(30) NULL,
  `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
  `failed_login_attempts` TINYINT UNSIGNED DEFAULT 0,
  `login_lockout_until` DATETIME NULL,
  `last_login` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_email` (`email`),
  INDEX `idx_users_status` (`status`),
  UNIQUE KEY `uq_users_expert_profile` (`expert_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. USER_ROLES TABLE
CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_id` INT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `role_id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. ORGANIZATION PROFILE TABLE
CREATE TABLE IF NOT EXISTS `organization_profile` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `org_name_en` VARCHAR(255) NOT NULL,
  `org_name_am` VARCHAR(255) NULL,
  `woreda` VARCHAR(100) DEFAULT 'Konso Zone',
  `zone` VARCHAR(100) DEFAULT 'Konso Zone',
  `region` VARCHAR(100) DEFAULT 'South Ethiopia Regional State',
  `country` VARCHAR(60) DEFAULT 'Ethiopia',
  `head_name` VARCHAR(120) NULL,
  `head_title` VARCHAR(120) NULL,
  `head_message` TEXT NULL,
  `head_image` VARCHAR(255) NULL,
  `vision` TEXT NULL,
  `mission` TEXT NULL,
  `strategic_objectives` TEXT NULL,
  `core_values` TEXT NULL,
  `background_history` TEXT NULL,
  `establishment_responsibilities` TEXT NULL,
  `regional_alignment_text` TEXT NULL,
  `national_mint_alignment_text` TEXT NULL,
  `address` VARCHAR(255) NULL,
  `phone_primary` VARCHAR(50) NULL,
  `phone_secondary` VARCHAR(50) NULL,
  `email_official` VARCHAR(120) NULL,
  `working_hours` VARCHAR(150) NULL,
  `google_maps_embed` TEXT NULL,
  `facebook_url` VARCHAR(255) NULL,
  `telegram_url` VARCHAR(255) NULL,
  `youtube_url` VARCHAR(255) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. TECHNOLOGY CATEGORIES TABLE
CREATE TABLE IF NOT EXISTS `technology_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(80) NOT NULL UNIQUE,
  `name` VARCHAR(120) NOT NULL,
  `description` TEXT NULL,
  `icon_class` VARCHAR(50) DEFAULT 'bi-cpu',
  `sort_order` INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. TECHNOLOGIES TABLE
CREATE TABLE IF NOT EXISTS `technologies` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `short_introduction` TEXT NOT NULL,
  `problem_addressed` TEXT NOT NULL,
  `proposed_solution` TEXT NOT NULL,
  `technical_specifications` TEXT NULL,
  `materials_equipment` TEXT NULL,
  `development_process` TEXT NULL,
  `benefits_applications` TEXT NULL,
  `innovator_or_team` VARCHAR(255) NULL,
  `featured_image` VARCHAR(255) NULL,
  `video_url` VARCHAR(255) NULL,
  `development_date` DATE NULL,
  `status` ENUM('published', 'draft', 'archived') DEFAULT 'published',
  `is_featured` TINYINT(1) DEFAULT 0,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tech_category` FOREIGN KEY (`category_id`) REFERENCES `technology_categories` (`id`) ON DELETE RESTRICT,
  INDEX `idx_tech_status` (`status`),
  INDEX `idx_tech_featured` (`is_featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. EXPERTS TABLE
CREATE TABLE IF NOT EXISTS `experts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `full_name_am` VARCHAR(150) NULL,
  `job_title` VARCHAR(150) NOT NULL,
  `department` VARCHAR(150) NOT NULL,
  `category` ENUM('ICT Expert', 'Software Developer', 'Network Engineer', 'Electronics & Electrical', 'Innovation & Technology', 'R&D Expert', 'Engineering & Manufacturing', 'Technical Trainer') DEFAULT 'ICT Expert',
  `educational_qualification` VARCHAR(255) NOT NULL,
  `specialization` VARCHAR(255) NOT NULL,
  `work_experience_years` INT UNSIGNED DEFAULT 1,
  `technical_skills` TEXT NOT NULL,
  `certifications` TEXT NULL,
  `major_projects` TEXT NULL,
  `research_interests` TEXT NULL,
  `professional_biography` TEXT NOT NULL,
  `official_email` VARCHAR(120) NULL,
  `phone` VARCHAR(50) NULL,
  `photo_path` VARCHAR(255) NULL,
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `status` ENUM('active', 'inactive', 'on_leave') DEFAULT 'active',
  `is_featured` TINYINT(1) DEFAULT 0,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_expert_status` (`status`),
  INDEX `idx_expert_position_term` (`job_title`, `start_date`, `end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expert_position_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `expert_id` INT UNSIGNED NULL,
  `directorate_id` TINYINT UNSIGNED NOT NULL,
  `position_name` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_expert_position_directorate` (`directorate_id`, `position_name`),
  INDEX `idx_expert_position_profile` (`expert_id`),
  CONSTRAINT `fk_expert_position_profile` FOREIGN KEY (`expert_id`) REFERENCES `experts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expert_account_position_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `position_assignment_id` INT UNSIGNED NOT NULL,
  `assignment_type` ENUM('primary', 'official', 'delegated') NOT NULL DEFAULT 'delegated',
  `has_assignment_letter` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `ended_at` DATETIME NULL,
  `ended_by` INT UNSIGNED NULL,
  `end_reason` VARCHAR(255) NULL,
  `active_position_assignment_id` INT UNSIGNED
    GENERATED ALWAYS AS (IF(`ended_at` IS NULL, `position_assignment_id`, NULL)) STORED,
  UNIQUE KEY `uq_active_position_assignment` (`active_position_assignment_id`),
  INDEX `idx_account_position_slot` (`position_assignment_id`),
  INDEX `idx_account_position_user` (`user_id`, `ended_at`, `assignment_type`),
  CONSTRAINT `fk_account_position_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_account_position_assignment` FOREIGN KEY (`position_assignment_id`) REFERENCES `expert_position_assignments` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `directorate_leadership_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `directorate_id` TINYINT UNSIGNED NOT NULL,
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `ended_at` DATETIME NULL,
  `ended_by` INT UNSIGNED NULL,
  `end_reason` VARCHAR(255) NULL,
  `active_directorate_id` TINYINT UNSIGNED
    GENERATED ALWAYS AS (IF(`ended_at` IS NULL, `directorate_id`, NULL)) STORED,
  UNIQUE KEY `uq_active_directorate_leader` (`active_directorate_id`),
  INDEX `idx_directorate_leader_user` (`user_id`, `ended_at`),
  CONSTRAINT `fk_directorate_leader_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. SERVICES TABLE
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_group` ENUM('ICT & Digital Services', 'Innovation & Technology Development', 'Emerging Technology Services', 'Capacity Building & Training', 'Institutional & Community Support') NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `short_description` TEXT NOT NULL,
  `detailed_description` TEXT NULL,
  `benefits` TEXT NULL,
  `target_users` VARCHAR(255) NULL,
  `service_requirements` TEXT NULL,
  `estimated_delivery_time` VARCHAR(100) NULL,
  `icon_class` VARCHAR(50) DEFAULT 'bi-gear-wide-connected',
  `status` ENUM('active', 'paused') DEFAULT 'active',
  `is_featured` TINYINT(1) DEFAULT 0,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_services_category` (`category_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. SERVICE REQUESTS TABLE
CREATE TABLE IF NOT EXISTS `service_requests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `tracking_code` VARCHAR(32) NOT NULL UNIQUE,
  `service_id` INT UNSIGNED NULL,
  `directorate_id` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `full_name` VARCHAR(150) NOT NULL,
  `institution_name` VARCHAR(200) NULL,
  `phone` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `woreda_kebele` VARCHAR(150) NULL,
  `problem_description` TEXT NOT NULL,
  `preferred_date` DATE NULL,
  `supporting_document_path` VARCHAR(255) NULL,
  `status` ENUM('Submitted', 'Under Review', 'Accepted', 'In Progress', 'Completed', 'Rejected') DEFAULT 'Submitted',
  `priority` ENUM('Normal', 'Urgent', 'Low') DEFAULT 'Normal',
  `assigned_expert_id` INT UNSIGNED NULL,
  `assigned_expert_account_id` INT UNSIGNED NULL,
  `admin_feedback` TEXT NULL,
  `submitted_ip` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_request_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_request_expert` FOREIGN KEY (`assigned_expert_id`) REFERENCES `experts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_request_expert_account` FOREIGN KEY (`assigned_expert_account_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_request_status` (`status`),
  INDEX `idx_request_tracking` (`tracking_code`),
  INDEX `idx_request_expert_account` (`assigned_expert_account_id`),
  INDEX `idx_request_directorate` (`directorate_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. PROJECTS TABLE
CREATE TABLE IF NOT EXISTS `projects` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `project_type` ENUM('Completed', 'Ongoing', 'Proposed', 'Student Innovation', 'Community-based', 'Institutional', 'R&D') NOT NULL,
  `objectives` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `implementation_status` VARCHAR(100) DEFAULT 'Ongoing',
  `progress_percentage` TINYINT UNSIGNED DEFAULT 0,
  `responsible_expert_id` INT UNSIGNED NULL,
  `collaborators_partners` VARCHAR(255) NULL,
  `key_results_impact` TEXT NULL,
  `budget_or_funding` VARCHAR(150) NULL,
  `start_date` DATE NULL,
  `completion_date` DATE NULL,
  `featured_image` VARCHAR(255) NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_project_expert` FOREIGN KEY (`responsible_expert_id`) REFERENCES `experts` (`id`) ON DELETE SET NULL,
  INDEX `idx_project_type` (`project_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_posts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `content` MEDIUMTEXT NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `media_path` VARCHAR(255) NOT NULL,
  `media_type` ENUM('image', 'video') NOT NULL,
  `status` ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
  `author_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_project_post_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_project_post_status_category` (`status`, `category`),
  INDEX `idx_project_post_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `woreda_offices` (
  `id` TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `office_key` VARCHAR(40) NOT NULL UNIQUE,
  `office_name` VARCHAR(180) NOT NULL,
  `office_name_am` VARCHAR(180) NOT NULL DEFAULT '',
  `office_description` TEXT NULL,
  `office_website` VARCHAR(255) NULL,
  `office_telegram` VARCHAR(255) NULL,
  `office_facebook` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `woreda_office_users` (
  `office_id` TINYINT UNSIGNED PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_woreda_office_user_office` FOREIGN KEY (`office_id`) REFERENCES `woreda_offices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_office_user_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `woreda_submissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `office_id` TINYINT UNSIGNED NOT NULL,
  `submitted_by` INT UNSIGNED NOT NULL,
  `submission_type` ENUM('report', 'plan', 'letter', 'checklist', 'resource') NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `content` MEDIUMTEXT NOT NULL,
  `attachment_path` VARCHAR(255) NULL,
  `status` ENUM('submitted', 'under_review', 'revision_requested', 'accepted') NOT NULL DEFAULT 'submitted',
  `admin_feedback` TEXT NULL,
  `reviewed_by` INT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_woreda_submission_office` FOREIGN KEY (`office_id`) REFERENCES `woreda_offices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_submission_user` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_submission_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_woreda_submission_office_created` (`office_id`, `created_at`),
  INDEX `idx_woreda_submission_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `woreda_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `office_id` TINYINT UNSIGNED NOT NULL,
  `message_type` VARCHAR(100) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `content` MEDIUMTEXT NOT NULL,
  `attachment_path` VARCHAR(255) NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_woreda_message_office` FOREIGN KEY (`office_id`) REFERENCES `woreda_offices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_message_author` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_woreda_message_office_created` (`office_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `woreda_help_requests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `office_id` TINYINT UNSIGNED NOT NULL,
  `submitted_by` INT UNSIGNED NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` MEDIUMTEXT NOT NULL,
  `status` ENUM('submitted', 'under_review', 'responded', 'closed') NOT NULL DEFAULT 'submitted',
  `admin_response` TEXT NULL,
  `responded_by` INT UNSIGNED NULL,
  `responded_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_woreda_help_request_office` FOREIGN KEY (`office_id`) REFERENCES `woreda_offices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_help_request_submitter` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_woreda_help_request_responder` FOREIGN KEY (`responded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_woreda_help_request_office_created` (`office_id`, `created_at`),
  INDEX `idx_woreda_help_request_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. NEWS & ACTIVITIES TABLE
CREATE TABLE IF NOT EXISTS `news` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `news_type` ENUM('Office Activity', 'Exhibition', 'Competition', 'Training', 'Workshop', 'Research', 'Community', 'Official Announcement', 'Vacancy') DEFAULT 'Office Activity',
  `summary` TEXT NOT NULL,
  `content` LONGTEXT NOT NULL,
  `featured_image` VARCHAR(255) NULL,
  `featured_video` VARCHAR(255) NULL,
  `vacancy_organization_title` VARCHAR(255) NULL,
  `vacancy_position_id` VARCHAR(100) NULL,
  `vacancy_directorate` VARCHAR(200) NULL,
  `vacancy_salary` VARCHAR(120) NULL,
  `vacancy_employment_type` VARCHAR(100) NULL,
  `vacancy_contact_phone` VARCHAR(50) NULL,
  `vacancy_document_path` VARCHAR(255) NULL,
  `vacancy_education_level` VARCHAR(150) NULL,
  `vacancy_field_of_study` VARCHAR(255) NULL,
  `vacancy_application_period` VARCHAR(150) NULL,
  `vacancy_duty_station` VARCHAR(200) NULL,
  `vacancy_experience` VARCHAR(255) NULL,
  `publication_date` DATE NOT NULL,
  `status` ENUM('published', 'draft') DEFAULT 'published',
  `views_count` INT UNSIGNED DEFAULT 0,
  `author_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_news_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  UNIQUE KEY `uq_news_vacancy_position_id` (`vacancy_position_id`),
  INDEX `idx_news_date` (`publication_date`),
  INDEX `idx_news_type` (`news_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. GALLERY TABLE
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `category` ENUM('Technology Demonstration', 'Innovation Exhibition', 'Training Activity', 'Expert Activity', 'Project Implementation', 'Community Technology') NOT NULL,
  `media_type` ENUM('image', 'video') DEFAULT 'image',
  `media_path` VARCHAR(255) NOT NULL,
  `caption` TEXT NULL,
  `event_date` DATE NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `author_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_gallery_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_gallery_author` (`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gallery_images` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `gallery_id` INT UNSIGNED NOT NULL,
  `media_path` VARCHAR(255) NOT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_gallery_images_gallery` FOREIGN KEY (`gallery_id`) REFERENCES `gallery` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `uq_gallery_image_path` (`gallery_id`, `media_path`),
  INDEX `idx_gallery_images_order` (`gallery_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. CONTACT MESSAGES TABLE
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sender_name` VARCHAR(150) NOT NULL,
  `sender_email` VARCHAR(120) NOT NULL,
  `sender_phone` VARCHAR(50) NULL,
  `subject` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `replied_at` DATETIME NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_message_replies` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `message_id` INT UNSIGNED NOT NULL,
  `admin_id` INT UNSIGNED NULL,
  `reply_text` MEDIUMTEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_contact_reply_message` FOREIGN KEY (`message_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contact_reply_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_contact_reply_message` (`message_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. AUDIT LOGS TABLE
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `table_affected` VARCHAR(60) NULL,
  `record_id` INT UNSIGNED NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. RESEARCH AND DEVELOPMENT MODULE
CREATE TABLE IF NOT EXISTS `rd_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `icon` VARCHAR(50) DEFAULT 'Microscope',
  `description` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rd_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rd_publications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `authors` VARCHAR(255) NOT NULL,
  `institution` VARCHAR(200) NOT NULL,
  `category_slug` VARCHAR(100) NOT NULL,
  `category_name` VARCHAR(150) NOT NULL,
  `abstract` TEXT NOT NULL,
  `objectives` TEXT NULL,
  `methodology` TEXT NULL,
  `expected_outcomes` TEXT NULL,
  `community_impact` TEXT NULL,
  `keywords` VARCHAR(255) NOT NULL,
  `publication_date` DATE NOT NULL,
  `doi_or_ref` VARCHAR(100) NOT NULL,
  `status` VARCHAR(50) DEFAULT 'Published',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rd_publications_status_date` (`status`, `publication_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rd_proposals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(50) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `category_slug` VARCHAR(100) NOT NULL,
  `category_name` VARCHAR(150) NOT NULL,
  `researcher_name` VARCHAR(150) NOT NULL,
  `institution` VARCHAR(200) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(50) NOT NULL,
  `abstract` TEXT NOT NULL,
  `objectives` TEXT NULL,
  `methodology` TEXT NULL,
  `expected_outcomes` TEXT NULL,
  `file_name` VARCHAR(255) NULL,
  `status` ENUM('Pending Review', 'Under Review', 'Approved', 'Published', 'Rejected', 'Revision Requested') DEFAULT 'Pending Review',
  `internal_comments` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rd_proposals_reference` (`reference_code`),
  KEY `idx_rd_proposals_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rd_papers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(50) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `author_name` VARCHAR(150) NOT NULL,
  `institution` VARCHAR(200) NOT NULL,
  `phone` VARCHAR(50) NULL,
  `email` VARCHAR(120) NULL,
  `category_slug` VARCHAR(100) NOT NULL,
  `category_name` VARCHAR(150) NOT NULL,
  `abstract` TEXT NOT NULL,
  `keywords` VARCHAR(255) NOT NULL,
  `publication_date` DATE NULL,
  `file_name` VARCHAR(255) NULL,
  `status` ENUM('Pending Review', 'Under Review', 'Approved', 'Published', 'Rejected', 'Revision Requested') DEFAULT 'Pending Review',
  `internal_comments` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rd_papers_reference` (`reference_code`),
  KEY `idx_rd_papers_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rd_innovations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(50) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `innovator_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NULL,
  `category_slug` VARCHAR(100) NOT NULL,
  `category_name` VARCHAR(150) NOT NULL,
  `problem_addressed` TEXT NOT NULL,
  `proposed_solution` TEXT NOT NULL,
  `expected_benefits` TEXT NULL,
  `file_name` VARCHAR(255) NULL,
  `status` ENUM('Pending Review', 'Under Review', 'Approved', 'Published', 'Rejected', 'Revision Requested') DEFAULT 'Pending Review',
  `internal_comments` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rd_innovations_reference` (`reference_code`),
  KEY `idx_rd_innovations_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rd_contacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(50) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `institution` VARCHAR(200) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(50) NULL,
  `inquiry_type` VARCHAR(100) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('Unread', 'Replied', 'In Discussion', 'Archived') DEFAULT 'In Discussion',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rd_contacts_reference` (`reference_code`),
  KEY `idx_rd_contacts_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rd_submission_controls` (
  `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  `proposal_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `paper_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `innovation_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_by` INT UNSIGNED NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rd_submission_controls_admin` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `rd_submission_controls` (`id`) VALUES (1);

CREATE TABLE IF NOT EXISTS `initiative_help_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `initiative_slug` VARCHAR(100) NOT NULL,
  `initiative_title` VARCHAR(200) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('New', 'Contacted', 'Resolved', 'Closed') NOT NULL DEFAULT 'New',
  `updated_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_initiative_help_slug_created` (`initiative_slug`, `created_at`),
  KEY `idx_initiative_help_status_created` (`status`, `created_at`),
  CONSTRAINT `fk_initiative_help_requests_admin` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_visitor_counter` (
  `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  `visitor_count` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `site_visitor_counter` (`id`, `visitor_count`) VALUES (1, 0);

SET FOREIGN_KEY_CHECKS = 1;
