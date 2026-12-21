-- Test databases and users of the Plafmora R7 fixtures. Run once on the AWS
-- test server as the database administrator, AFTER replacing every
-- CHANGE_ME_... with a fresh random password (never commit the real ones):
--   sed 's/CHANGE_ME_MAIN/.../; ...' prepare.sql | mysql
-- Only databases named plf_fx_* are created; nothing else is touched.

CREATE DATABASE IF NOT EXISTS plf_fx_main   CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS plf_fx_second CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS plf_fx_l10    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Laravel 11 site.
CREATE USER IF NOT EXISTS 'plf_fx_main'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME_MAIN';
CREATE USER IF NOT EXISTS 'plf_fx_main'@'localhost' IDENTIFIED BY 'CHANGE_ME_MAIN';
GRANT ALL PRIVILEGES ON plf_fx_main.*  TO 'plf_fx_main'@'127.0.0.1', 'plf_fx_main'@'localhost';

-- Second connection (l11/multi-connection).
CREATE USER IF NOT EXISTS 'plf_fx_second'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME_SECOND';
CREATE USER IF NOT EXISTS 'plf_fx_second'@'localhost' IDENTIFIED BY 'CHANGE_ME_SECOND';
GRANT ALL PRIVILEGES ON plf_fx_second.* TO 'plf_fx_second'@'127.0.0.1', 'plf_fx_second'@'localhost';

-- Laravel 10 site (L15).
CREATE USER IF NOT EXISTS 'plf_fx_l10'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME_L10';
CREATE USER IF NOT EXISTS 'plf_fx_l10'@'localhost' IDENTIFIED BY 'CHANGE_ME_L10';
GRANT ALL PRIVILEGES ON plf_fx_l10.* TO 'plf_fx_l10'@'127.0.0.1', 'plf_fx_l10'@'localhost';

FLUSH PRIVILEGES;
