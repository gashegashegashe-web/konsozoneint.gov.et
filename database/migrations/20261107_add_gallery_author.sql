ALTER TABLE `gallery`
  ADD COLUMN `author_id` INT UNSIGNED NULL AFTER `is_featured`,
  ADD CONSTRAINT `fk_gallery_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD INDEX `idx_gallery_author` (`author_id`);
