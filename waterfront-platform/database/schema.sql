-- A fresh Waterfront database only. IDs and relationships do not reference VNV.
CREATE TABLE IF NOT EXISTS club_users (
    id CHAR(32) PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(10) NOT NULL DEFAULT 'member',
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    created_at BIGINT NOT NULL,
    verified_at BIGINT,
    terms_version VARCHAR(24) NOT NULL,
    terms_at BIGINT NOT NULL
);
CREATE TABLE IF NOT EXISTS club_tokens (
    digest CHAR(64) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    purpose VARCHAR(16) NOT NULL,
    expires_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_limits (
    bucket CHAR(64) PRIMARY KEY,
    hits INT NOT NULL,
    expires_at BIGINT NOT NULL
);
CREATE TABLE IF NOT EXISTS club_experiences (
    id CHAR(32) PRIMARY KEY,
    title VARCHAR(140) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(24) NOT NULL,
    location VARCHAR(160) NOT NULL,
    starts_at BIGINT NOT NULL,
    ends_at BIGINT NOT NULL,
    deadline BIGINT NOT NULL,
    capacity INT NOT NULL,
    status VARCHAR(12) NOT NULL,
    method VARCHAR(12) NOT NULL
);
CREATE TABLE IF NOT EXISTS club_reservations (
    id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    experience_id CHAR(32) NOT NULL,
    status VARCHAR(12) NOT NULL,
    created_at BIGINT NOT NULL,
    checked_in_at BIGINT,
    UNIQUE (experience_id, user_id),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id)
);
CREATE TABLE IF NOT EXISTS club_staff_assignments (
    experience_id CHAR(32) NOT NULL,
    user_id CHAR(32) NOT NULL,
    PRIMARY KEY (experience_id, user_id),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id)
);
CREATE TABLE IF NOT EXISTS club_editorial_marks (
    user_id CHAR(32) NOT NULL,
    item_key VARCHAR(70) NOT NULL,
    PRIMARY KEY (user_id, item_key),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_notices (
    id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    kind VARCHAR(32) NOT NULL,
    title VARCHAR(160) NOT NULL,
    created_at BIGINT NOT NULL,
    read_at BIGINT,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_audit (
    id CHAR(32) PRIMARY KEY,
    actor_id CHAR(32),
    action VARCHAR(40) NOT NULL,
    subject VARCHAR(40),
    created_at BIGINT NOT NULL,
    FOREIGN KEY (actor_id) REFERENCES club_users(id) ON DELETE SET NULL
);
