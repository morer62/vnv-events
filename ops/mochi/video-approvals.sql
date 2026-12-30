-- Existing family uploads keep their explicit assignments. Platform titles require a new approval.
UPDATE mochi_video_options SET enabled=0,pinned=0 WHERE video_key NOT LIKE 'family-%';
ALTER TABLE mochi_plans ADD COLUMN storage_limit_enabled INTEGER NOT NULL DEFAULT 0;
CREATE TABLE mochi_level_resets(
 profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
 game TEXT NOT NULL, previous INTEGER NOT NULL, applied INTEGER NOT NULL DEFAULT 0,
 expires INTEGER NOT NULL, PRIMARY KEY(profile_id,game)
);
CREATE TABLE mochi_level_positions(
 profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
 game TEXT NOT NULL, level INTEGER NOT NULL, PRIMARY KEY(profile_id,game)
);
