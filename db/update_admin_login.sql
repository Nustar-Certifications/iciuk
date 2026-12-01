-- Run on server (phpMyAdmin) after importing iciuk_db / iciuk_ici data
-- Admin: iciuk@gmail.com / Ici@#$321Uk (stored as SHA1)

UPDATE `r_control`
SET
  `username` = 'iciuk@gmail.com',
  `password` = 'c2c67969b8686684153ea04c17bed63ecc5c4639'
WHERE `id` = 1;