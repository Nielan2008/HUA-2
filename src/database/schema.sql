-- Ontmoet de Oudegracht — databaseschema (MySQL/MariaDB, utf8mb4)
CREATE DATABASE IF NOT EXISTS oudegracht CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE oudegracht;

DROP TABLE IF EXISTS password_resets, quiz_item_translations, quiz_items, hotspot_media, hotspot_translations,
  hotspots, route_points, settings, audit_log, login_attempts, users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','editor') NOT NULL DEFAULT 'editor',
  must_change_pw TINYINT(1) NOT NULL DEFAULT 0,   -- na aanmaken/reset door beheerder eerst eigen wachtwoord kiezen
  totp_secret VARCHAR(64) NULL,                   -- 2FA-sleutel (base32), alleen gezet als 2FA aan staat
  totp_last_step BIGINT NULL,                     -- laatst gebruikte code, tegen hergebruik
  last_login DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,            -- sha256 van de token; de token zelf staat alleen in de e-mail
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(30) NOT NULL,
  entity VARCHAR(30) NOT NULL,
  entity_id INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('login','2fa','reset') NOT NULL DEFAULT 'login',
  ip VARCHAR(45) NOT NULL,
  email VARCHAR(190) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (kind, ip, created_at),
  INDEX (kind, email, created_at)
) ENGINE=InnoDB;

CREATE TABLE settings (
  `key` VARCHAR(50) NOT NULL,
  lang CHAR(2) NOT NULL DEFAULT '',
  value TEXT NOT NULL,
  PRIMARY KEY (`key`, lang)
) ENGINE=InnoDB;

CREATE TABLE hotspots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  lat DECIMAL(9,6) NOT NULL,
  lng DECIMAL(9,6) NOT NULL,
  video_time DECIMAL(7,2) NOT NULL,
  video_x DECIMAL(5,2) NULL,          -- klikbaar punt in de film, % van de breedte (leeg = geen punt)
  video_y DECIMAL(5,2) NULL,          -- % van de hoogte
  window_before DECIMAL(5,2) NOT NULL DEFAULT 4,
  window_after DECIMAL(5,2) NOT NULL DEFAULT 8,
  sound_file VARCHAR(120) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE hotspot_translations (
  hotspot_id INT NOT NULL,
  lang CHAR(2) NOT NULL,
  title VARCHAR(120) NOT NULL,
  summary VARCHAR(250) NOT NULL,
  body TEXT NOT NULL,
  source_ref VARCHAR(250) NOT NULL DEFAULT '',
  PRIMARY KEY (hotspot_id, lang),
  FOREIGN KEY (hotspot_id) REFERENCES hotspots(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE hotspot_media (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hotspot_id INT NOT NULL,
  type ENUM('then','now','source') NOT NULL,
  file VARCHAR(120) NOT NULL,
  alt_nl VARCHAR(250) NOT NULL,
  alt_en VARCHAR(250) NOT NULL DEFAULT '',
  credit VARCHAR(250) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (hotspot_id) REFERENCES hotspots(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE route_points (
  id INT AUTO_INCREMENT PRIMARY KEY,
  video_time DECIMAL(7,2) NOT NULL UNIQUE,
  lat DECIMAL(9,6) NOT NULL,
  lng DECIMAL(9,6) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE quiz_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hotspot_id INT NOT NULL,
  type ENUM('find','choice') NOT NULL DEFAULT 'find',
  correct_answer TINYINT NOT NULL DEFAULT 0,
  FOREIGN KEY (hotspot_id) REFERENCES hotspots(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quiz_item_translations (
  quiz_item_id INT NOT NULL,
  lang CHAR(2) NOT NULL,
  question VARCHAR(250) NOT NULL,
  options_json TEXT NOT NULL,
  feedback VARCHAR(250) NOT NULL DEFAULT '',
  PRIMARY KEY (quiz_item_id, lang),
  FOREIGN KEY (quiz_item_id) REFERENCES quiz_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;
