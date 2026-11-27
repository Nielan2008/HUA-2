-- Voor een bestaande database (zonder data te verliezen): mysql -u root < src/database/migratie-beveiliging.sql
USE oudegracht;
ALTER TABLE users
  ADD COLUMN must_change_pw TINYINT(1) NOT NULL DEFAULT 0 AFTER role,
  ADD COLUMN totp_secret VARCHAR(64) NULL AFTER must_change_pw,
  ADD COLUMN totp_last_step BIGINT NULL AFTER totp_secret;
ALTER TABLE login_attempts
  ADD COLUMN kind ENUM('login','2fa','reset') NOT NULL DEFAULT 'login' AFTER id,
  ADD COLUMN email VARCHAR(190) NULL AFTER ip,
  DROP INDEX ip,
  ADD INDEX (kind, ip, created_at),
  ADD INDEX (kind, email, created_at);
CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
-- Video-punten (toegevoegd 27 nov) voor wie die nog niet heeft:
ALTER TABLE hotspots ADD COLUMN IF NOT EXISTS video_x DECIMAL(5,2) NULL AFTER video_time, ADD COLUMN IF NOT EXISTS video_y DECIMAL(5,2) NULL AFTER video_x;
