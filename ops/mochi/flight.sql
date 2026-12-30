CREATE TABLE mochi_flight (
    profile_id INTEGER PRIMARY KEY REFERENCES mochi_child_profiles(id),
    checkpoint INTEGER NOT NULL DEFAULT 0, record INTEGER NOT NULL DEFAULT 0, points INTEGER NOT NULL DEFAULT 0
);
