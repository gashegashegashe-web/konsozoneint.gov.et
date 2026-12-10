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

INSERT INTO `gallery_images` (`gallery_id`, `media_path`, `sort_order`)
SELECT g.`id`, g.`media_path`, 0
FROM `gallery` g
LEFT JOIN `gallery_images` gi
  ON gi.`gallery_id` = g.`id`
 AND gi.`media_path` = g.`media_path`
WHERE gi.`id` IS NULL;
