-- Only the isolated Mochi SQLite database uses this migration.
ALTER TABLE users ADD COLUMN username TEXT COLLATE NOCASE;
CREATE UNIQUE INDEX mochi_child_username ON users(username) WHERE username IS NOT NULL;
ALTER TABLE mochi_child_profiles ADD COLUMN birth_year INTEGER;
ALTER TABLE mochi_child_profiles ADD COLUMN avatar TEXT NOT NULL DEFAULT 'bear';
ALTER TABLE mochi_child_profiles ADD COLUMN communication TEXT NOT NULL DEFAULT '';
ALTER TABLE mochi_child_profiles ADD COLUMN interests TEXT NOT NULL DEFAULT '';
ALTER TABLE mochi_child_profiles ADD COLUMN sessions_per_day INTEGER NOT NULL DEFAULT 2;
ALTER TABLE mochi_child_profiles ADD COLUMN bedtime INTEGER NOT NULL DEFAULT 1;
ALTER TABLE mochi_play_sessions ADD COLUMN device_access INTEGER NOT NULL DEFAULT 0;

CREATE TABLE mochi_plans (
    code TEXT PRIMARY KEY, label TEXT NOT NULL, cents INTEGER NOT NULL, duration_days INTEGER
);
INSERT INTO mochi_plans VALUES ('friends','Amigos',0,NULL);
CREATE TABLE mochi_family_plans (
    adult_id INTEGER PRIMARY KEY REFERENCES users(id), plan_code TEXT NOT NULL REFERENCES mochi_plans(code),
    registered_at INTEGER
);
INSERT INTO mochi_family_plans (adult_id,plan_code,registered_at)
SELECT u.id,'friends',c.accepted_at FROM users u LEFT JOIN mochi_adult_consents c ON c.adult_id=u.id
WHERE u.level IN (1,2);
CREATE TABLE mochi_usage_days (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id), day TEXT NOT NULL,
    slot INTEGER NOT NULL DEFAULT 1, spent INTEGER NOT NULL DEFAULT 0,
    last_tick INTEGER NOT NULL DEFAULT 0, last_activity INTEGER NOT NULL DEFAULT 0,
    bonus INTEGER NOT NULL DEFAULT 0, bonus_slot INTEGER NOT NULL DEFAULT 1, bedtime_used INTEGER NOT NULL DEFAULT 0,
    bedtime_session INTEGER, grace_until INTEGER NOT NULL DEFAULT 0, grace_session INTEGER, warnings INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,day)
);
CREATE TABLE mochi_content_progress (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id), content_key TEXT NOT NULL,
    percent INTEGER NOT NULL, updated_at INTEGER NOT NULL, PRIMARY KEY(profile_id,content_key)
);
CREATE INDEX mochi_sessions_by_profile ON mochi_play_sessions(profile_id,started_at);
CREATE INDEX mochi_device_access ON mochi_play_sessions(screen_token_hash) WHERE device_access=1;
UPDATE mochi_play_sessions SET device_access=1 WHERE code_expires_at=0 AND status IN ('ACTIVE','PAUSED');
