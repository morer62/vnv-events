-- Apply only to the isolated mochi.jonnys.media database after a verified backup.
-- Never run this against the VNV Events, Waterfront, or Ophyra databases.
CREATE TABLE IF NOT EXISTS mochi_child_profiles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    owner_id INT UNSIGNED NOT NULL,
    display_name VARCHAR(80) NOT NULL,
    language ENUM('es','en') NOT NULL DEFAULT 'es',
    step ENUM('M1','M2','M3') NOT NULL DEFAULT 'M1',
    session_minutes TINYINT UNSIGNED NOT NULL DEFAULT 15,
    brightness TINYINT UNSIGNED NOT NULL DEFAULT 80,
    motion TINYINT UNSIGNED NOT NULL DEFAULT 80,
    volume TINYINT UNSIGNED NOT NULL DEFAULT 70,
    hint_fade_after TINYINT UNSIGNED NOT NULL DEFAULT 5,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_mochi_profile_owner (owner_id,id),
    CHECK (session_minutes BETWEEN 5 AND 30)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mochi_play_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    profile_id BIGINT UNSIGNED NOT NULL,
    screen_token_hash CHAR(64) CHARACTER SET ascii NOT NULL,
    tablet_token_hash CHAR(64) CHARACTER SET ascii NULL,
    code_hash CHAR(64) CHARACTER SET ascii NOT NULL,
    code_expires_at BIGINT UNSIGNED NOT NULL,
    status ENUM('PAIRING','ACTIVE','PAUSED','ENDED') NOT NULL DEFAULT 'PAIRING',
    started_at BIGINT UNSIGNED NOT NULL,
    paired_at BIGINT UNSIGNED NULL,
    paused_at BIGINT UNSIGNED NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    ended_at BIGINT UNSIGNED NULL,
    end_reason VARCHAR(32) NULL,
    phase ENUM('HOME','GAME','CONTINUE') NOT NULL DEFAULT 'HOME',
    game_key VARCHAR(32) NULL,
    selection_index TINYINT UNSIGNED NOT NULL DEFAULT 0,
    rounds_completed INT UNSIGNED NOT NULL DEFAULT 0,
    correct_streak TINYINT UNSIGNED NOT NULL DEFAULT 0,
    miss_streak TINYINT UNSIGNED NOT NULL DEFAULT 0,
    hints_enabled TINYINT UNSIGNED NOT NULL DEFAULT 1,
    last_input_at BIGINT UNSIGNED NULL,
    idle_noted_at BIGINT UNSIGNED NULL,
    prompt_started_at BIGINT UNSIGNED NULL,
    state_revision INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_mochi_screen_token (screen_token_hash),
    UNIQUE KEY uq_mochi_tablet_token (tablet_token_hash),
    KEY ix_mochi_pair_lookup (code_hash,status,code_expires_at),
    KEY ix_mochi_profile_sessions (profile_id,status,started_at),
    FOREIGN KEY (profile_id) REFERENCES mochi_child_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mochi_play_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    session_id BIGINT UNSIGNED NOT NULL,
    input_id CHAR(36) CHARACTER SET ascii NOT NULL,
    event_type VARCHAR(32) NOT NULL,
    game_key VARCHAR(32) NULL,
    requested VARCHAR(16) NULL,
    pressed VARCHAR(16) NULL,
    correct TINYINT UNSIGNED NULL,
    assisted TINYINT UNSIGNED NULL,
    response_ms INT UNSIGNED NULL,
    happened_at BIGINT UNSIGNED NOT NULL,
    UNIQUE KEY uq_mochi_input (session_id,input_id),
    KEY ix_mochi_event_time (session_id,happened_at),
    FOREIGN KEY (session_id) REFERENCES mochi_play_sessions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mochi_pair_attempts (
    source_hash CHAR(64) CHARACTER SET ascii NOT NULL PRIMARY KEY,
    failures TINYINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at BIGINT UNSIGNED NOT NULL,
    blocked_until BIGINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
