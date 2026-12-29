CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, lastname TEXT NOT NULL DEFAULT '',
    email TEXT UNIQUE COLLATE NOCASE, password TEXT NOT NULL, level INTEGER NOT NULL CHECK(level IN (1,2,5)),
    id_owner INTEGER NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, membership_type TEXT NOT NULL DEFAULT 'FREE',
    phone TEXT NOT NULL DEFAULT '', phone_validation INTEGER NOT NULL DEFAULT 0, phone_code TEXT, membership_due_date TEXT,
    allow_chat_with_clients INTEGER NOT NULL DEFAULT 0, api_token TEXT, password_updated INTEGER NOT NULL DEFAULT 1,
    CHECK(level<>5 OR (email IS NULL AND api_token IS NULL))
);
CREATE TABLE IF NOT EXISTS user_roles(user_id INTEGER, role_id INTEGER);
CREATE TABLE IF NOT EXISTS user_feature_permissions(id_user INTEGER, feature_slug TEXT);
CREATE TABLE IF NOT EXISTS mochi_family_members (
    profile_id INTEGER PRIMARY KEY REFERENCES mochi_child_profiles(id), adult_id INTEGER NOT NULL REFERENCES users(id),
    child_id INTEGER NOT NULL UNIQUE REFERENCES users(id), legacy_id TEXT UNIQUE
);
CREATE INDEX IF NOT EXISTS mochi_family_adults ON mochi_family_members(adult_id);
CREATE TABLE IF NOT EXISTS mochi_family_invites (
    code_hash TEXT PRIMARY KEY, created_by INTEGER NOT NULL REFERENCES users(id),
    expires_at INTEGER NOT NULL, used_at INTEGER, used_by INTEGER REFERENCES users(id)
);
CREATE TABLE IF NOT EXISTS mochi_login_limits (
    source_hash TEXT PRIMARY KEY, attempts INTEGER NOT NULL, expires_at INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS mochi_adult_consents (
    adult_id INTEGER PRIMARY KEY REFERENCES users(id),
    accepted_at INTEGER NOT NULL, version TEXT NOT NULL
);
