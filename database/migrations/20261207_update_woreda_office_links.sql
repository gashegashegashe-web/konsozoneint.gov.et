ALTER TABLE `woreda_offices`
  ADD COLUMN `office_website` VARCHAR(255) NULL AFTER `office_description`,
  ADD COLUMN `office_telegram` VARCHAR(255) NULL AFTER `office_website`,
  ADD COLUMN `office_facebook` VARCHAR(255) NULL AFTER `office_telegram`;

UPDATE `woreda_offices`
SET
  `office_telegram` = 'https://t.me/kzInTD',
  `office_facebook` = 'https://www.facebook.com/profile.php?id=61596765226934'
WHERE `office_key` = 'karat-zuria';
