CREATE TABLE mochi_video_lists (
    id INTEGER PRIMARY KEY, owner_id INTEGER NOT NULL REFERENCES users(id), title TEXT NOT NULL
);
CREATE TABLE mochi_video_list_items (
    list_id INTEGER NOT NULL REFERENCES mochi_video_lists(id) ON DELETE CASCADE,
    video_key TEXT NOT NULL, position INTEGER NOT NULL, PRIMARY KEY(list_id,video_key)
);
CREATE INDEX mochi_video_list_owner ON mochi_video_lists(owner_id);
CREATE UNIQUE INDEX mochi_one_daily_video ON mochi_video_options(profile_id) WHERE pinned=1;
