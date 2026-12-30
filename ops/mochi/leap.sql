ALTER TABLE mochi_child_profiles ADD COLUMN challenge_mode TEXT NOT NULL DEFAULT 'challenge';
ALTER TABLE mochi_child_profiles ADD COLUMN show_arrows INTEGER NOT NULL DEFAULT 0;
CREATE TABLE mochi_leap_progress (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id),
    level INTEGER NOT NULL, best_ms INTEGER, star INTEGER NOT NULL DEFAULT 0, skipped INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,level)
);
CREATE TABLE mochi_leap_attempts (
    id INTEGER PRIMARY KEY, profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id),
    level INTEGER NOT NULL, result TEXT NOT NULL, retried INTEGER NOT NULL DEFAULT 0, happened_at INTEGER NOT NULL
);
CREATE INDEX mochi_leap_profile_level ON mochi_leap_attempts(profile_id,level);
CREATE TABLE mochi_leap_help (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id), level INTEGER NOT NULL,
    PRIMARY KEY(profile_id,level)
);
