CREATE TABLE mochi_endless (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    game TEXT NOT NULL CHECK(game IN ('brinca','fila')),
    level INTEGER NOT NULL DEFAULT 1 CHECK(level>=1),
    stars INTEGER NOT NULL DEFAULT 0 CHECK(stars>=0),
    record INTEGER NOT NULL DEFAULT 0,
    checkpoint INTEGER NOT NULL DEFAULT 0,
    playing INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,game)
);
CREATE TABLE mochi_friends (
    profile_id INTEGER PRIMARY KEY REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    choice INTEGER NOT NULL DEFAULT 0 CHECK(choice BETWEEN 0 AND 9)
);
