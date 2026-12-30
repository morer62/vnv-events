CREATE TABLE mochi_album (
 id INTEGER PRIMARY KEY, profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id),
 kind TEXT NOT NULL, label TEXT NOT NULL, drawing BLOB, created_at INTEGER NOT NULL
);
CREATE INDEX mochi_album_profile ON mochi_album(profile_id,id);
