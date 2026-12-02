CREATE TABLE IF NOT EXISTS vnv_waterfront_applications (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 owner_id INT UNSIGNED NOT NULL,
 email VARCHAR(190) NOT NULL,
 name VARCHAR(150) NOT NULL,
 phone VARCHAR(32) NOT NULL,
 city VARCHAR(120) NOT NULL,
 county VARCHAR(40) NOT NULL,
 social_url VARCHAR(500) NOT NULL,
 experience VARCHAR(60) NOT NULL,
 message TEXT NOT NULL,
 status ENUM('APPLIED','APPROVED','DECLINED','WITHDRAWN') NOT NULL DEFAULT 'APPLIED',
 verification_hash CHAR(64) CHARACTER SET ascii NULL,
 verification_expires_at DATETIME NULL,
 verified_at DATETIME NULL,
 consent_at DATETIME NOT NULL,
 reviewed_at DATETIME NULL,
 reviewed_by INT UNSIGNED NULL,
 welcome_sent_at DATETIME NULL,
 member_id BIGINT UNSIGNED NULL,
 biography VARCHAR(1000) NOT NULL DEFAULT '',
 photo_key VARCHAR(64) NULL,
 interests VARCHAR(500) NOT NULL DEFAULT '',
 directory_opt_in TINYINT(1) NOT NULL DEFAULT 0,
 source VARCHAR(100) NULL,
 utm_campaign VARCHAR(100) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_waterfront_email (owner_id,email),
 UNIQUE KEY uq_waterfront_member (owner_id,member_id),
 KEY ix_waterfront_status (owner_id,status,created_at),
 FOREIGN KEY(member_id) REFERENCES vnv_break_members(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vnv_waterfront_club_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 owner_id INT UNSIGNED NOT NULL,
 title VARCHAR(160) NOT NULL,
 location VARCHAR(255) NOT NULL,
 starts_at DATETIME NOT NULL,
 price_cents INT UNSIGNED NOT NULL DEFAULT 0,
 status ENUM('DRAFT','PUBLISHED','CANCELLED') NOT NULL DEFAULT 'DRAFT',
 experience VARCHAR(60) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY ix_waterfront_club_upcoming (owner_id,status,starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vnv_waterfront_events (
 event_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 owner_id INT UNSIGNED NOT NULL,
 experience VARCHAR(60) NOT NULL,
 FOREIGN KEY(event_id) REFERENCES vnv_break_events(id),
 KEY ix_waterfront_event_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
