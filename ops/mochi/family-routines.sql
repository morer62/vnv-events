CREATE TABLE IF NOT EXISTS mochi_routines (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    id TEXT NOT NULL,
    settings TEXT NOT NULL,
    PRIMARY KEY (profile_id,id)
);
