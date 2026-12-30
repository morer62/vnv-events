ALTER TABLE mochi_plans ADD COLUMN video_max_bytes INTEGER NOT NULL DEFAULT 1073741824;
ALTER TABLE mochi_plans ADD COLUMN family_max_bytes INTEGER NOT NULL DEFAULT 5368709120;
ALTER TABLE mochi_plans ADD COLUMN video_max_seconds INTEGER NOT NULL DEFAULT 1800;

CREATE TABLE mochi_family_videos (
    id TEXT PRIMARY KEY, owner_id INTEGER NOT NULL REFERENCES users(id),
    status TEXT NOT NULL CHECK(status IN ('uploading','queued','processing','ready','saved','failed')),
    bytes INTEGER NOT NULL, uploaded INTEGER NOT NULL DEFAULT 0, duration INTEGER,
    title TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', words TEXT NOT NULL DEFAULT '[]',
    cover INTEGER NOT NULL DEFAULT 1, audio_only INTEGER NOT NULL DEFAULT 0,
    created_at INTEGER NOT NULL, updated_at INTEGER NOT NULL
);
CREATE INDEX mochi_family_video_owner ON mochi_family_videos(owner_id,created_at);
CREATE TABLE mochi_video_options (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    video_key TEXT NOT NULL, enabled INTEGER NOT NULL, finish INTEGER NOT NULL DEFAULT 0,
    seconds INTEGER NOT NULL DEFAULT 0, pinned INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,video_key)
);
