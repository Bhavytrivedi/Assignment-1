-- MementoWall — The Living Memory Wall
-- Relational MySQL / MariaDB Schema (InnoDB, utf8mb4)

CREATE DATABASE IF NOT EXISTS mementowall_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mementowall_db;

CREATE TABLE IF NOT EXISTS visitors (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_uuid CHAR(36) NOT NULL,
    name VARCHAR(80) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    status ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_visit DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_visitors_uuid (visitor_uuid),
    UNIQUE KEY uq_visitors_token_hash (token_hash),
    KEY idx_visitors_status (status),
    KEY idx_visitors_last_visit (last_visit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_uuid CHAR(36) NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NULL,
    theme ENUM('wedding', 'birthday', 'college', 'corporate', 'festival', 'celebration', 'midnight', 'minimal') NOT NULL DEFAULT 'midnight',
    start_date DATE NULL,
    end_date DATE NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_events_uuid (event_uuid),
    KEY idx_events_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS photos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    photo_uuid CHAR(36) NOT NULL,
    visitor_id INT UNSIGNED NOT NULL,
    event_id INT UNSIGNED NULL,
    stored_filename VARCHAR(100) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(50) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    caption VARCHAR(240) NULL,
    consent TINYINT(1) NOT NULL DEFAULT 0,
    consent_at DATETIME NULL,
    status ENUM('pending', 'approved', 'rejected', 'hidden') NOT NULL DEFAULT 'pending',
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_photos_uuid (photo_uuid),
    UNIQUE KEY uq_photos_filename (stored_filename),
    KEY idx_photos_status_consent (status, consent),
    KEY idx_photos_visitor (visitor_id),
    KEY idx_photos_event (event_id),
    KEY idx_photos_uploaded (uploaded_at),
    CONSTRAINT fk_photos_visitor FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE,
    CONSTRAINT fk_photos_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS slideshow_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    mode ENUM('cinematic', 'collage', 'grid', 'spotlight') NOT NULL DEFAULT 'cinematic',
    theme ENUM('wedding', 'birthday', 'college', 'corporate', 'festival', 'celebration', 'midnight', 'minimal') NOT NULL DEFAULT 'midnight',
    photo_duration INT UNSIGNED NOT NULL DEFAULT 10,
    transition ENUM('fade', 'slide', 'zoom') NOT NULL DEFAULT 'fade',
    show_names TINYINT(1) NOT NULL DEFAULT 1,
    show_captions TINYINT(1) NOT NULL DEFAULT 1,
    shuffle TINYINT(1) NOT NULL DEFAULT 0,
    loop_on TINYINT(1) NOT NULL DEFAULT 1,
    celebrate_new TINYINT(1) NOT NULL DEFAULT 1,
    events_enabled TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('playing', 'paused') NOT NULL DEFAULT 'playing',
    command_action VARCHAR(20) NULL,
    command_seq INT UNSIGNED NOT NULL DEFAULT 0,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_type ENUM('visitor', 'admin', 'system') NOT NULL DEFAULT 'system',
    actor_label VARCHAR(80) NOT NULL,
    action VARCHAR(60) NOT NULL,
    details VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO slideshow_settings (
    id, mode, theme, photo_duration, transition,
    show_names, show_captions, shuffle, loop_on,
    celebrate_new, events_enabled, status, command_seq, version
) VALUES (
    1, 'cinematic', 'midnight', 10, 'fade',
    1, 1, 0, 1,
    1, 1, 'playing', 0, 1
);
