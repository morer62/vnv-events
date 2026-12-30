CREATE TABLE IF NOT EXISTS mochi_game_levels (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    game TEXT NOT NULL CHECK(game IN ('cars','leap')),
    level INTEGER NOT NULL CHECK(level BETWEEN 1 AND 60),
    stars INTEGER NOT NULL DEFAULT 0 CHECK(stars BETWEEN 0 AND 3),
    losses INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,game,level)
);
INSERT OR IGNORE INTO mochi_game_levels(profile_id,game,level,stars)
SELECT profile_id,'leap',level,MIN(3,star) FROM mochi_leap_progress WHERE level BETWEEN 1 AND 60;
