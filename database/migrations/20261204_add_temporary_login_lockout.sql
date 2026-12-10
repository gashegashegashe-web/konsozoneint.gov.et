ALTER TABLE `users`
  ADD COLUMN `login_lockout_until` DATETIME NULL AFTER `failed_login_attempts`;
