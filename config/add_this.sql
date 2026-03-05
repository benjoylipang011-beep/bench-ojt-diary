-- Run this in phpMyAdmin to add login/logout tracking to users table
ALTER TABLE `users`
    ADD COLUMN `last_login`  timestamp NULL DEFAULT NULL AFTER `updated_at`,
    ADD COLUMN `last_logout` timestamp NULL DEFAULT NULL AFTER `last_login`;