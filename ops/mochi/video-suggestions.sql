CREATE TABLE mochi_video_suggestions (
    video_id TEXT PRIMARY KEY REFERENCES mochi_family_videos(id) ON DELETE CASCADE,
    language TEXT NOT NULL CHECK(language IN ('es','en')),
    status TEXT NOT NULL CHECK(status IN ('queued','processing','ready','failed')),
    result TEXT, requested_at INTEGER NOT NULL
);
