-- Run once on the server (phpMyAdmin) before bcrypt auto-upgrade on login works.
ALTER TABLE `r_control`
  MODIFY `password` VARCHAR(255) NOT NULL;