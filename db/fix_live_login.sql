-- Run once on live (Hostinger phpMyAdmin) if admin login fails after a deploy.
-- Step 1: allow full bcrypt hashes (local XAMPP usually already has this).

ALTER TABLE `r_control`
  MODIFY `password` VARCHAR(255) NOT NULL;

-- Step 2: reset password to the default SHA1 hash for Ici@#$321Uk
-- (Skip if you use a different admin password and set ADMIN_RECOVERY_SHA1 in .env instead.)

UPDATE `r_control`
SET
  `username` = 'iciuk@gmail.com',
  `password` = 'c2c67969b8686684153ea04c17bed63ecc5c4639'
WHERE `id` = 1;