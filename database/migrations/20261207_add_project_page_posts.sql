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
