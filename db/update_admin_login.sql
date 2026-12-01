-- Run on server (phpMyAdmin) after importing iciuk_db / iciuk data.
-- Replace USERNAME and run: SELECT SHA1('your-new-password'); then paste the hash below.

UPDATE `r_control`
SET
  `username` = 'iciuk@gmail.com',
  `password` = 'c2c67969b8686684153ea04c17bed63ecc5c4639'
WHERE `id` = 1;