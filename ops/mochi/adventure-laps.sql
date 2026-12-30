-- SQLite requires a table rebuild to extend its CHECK constraint.
-- Keep existing per-profile records and verify the copy before swapping the table.
CREATE TABLE mochi_game_levels_next (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    game TEXT NOT NULL CHECK(game IN ('cars','leap','flight','blocks','bouncing-ball','color-balloons','stars')),
    level INTEGER NOT NULL CHECK(level BETWEEN 1 AND CASE WHEN game='leap' THEN 60 WHEN game='stars' THEN 20 ELSE 999999999 END),
    stars INTEGER NOT NULL DEFAULT 0 CHECK(stars BETWEEN 0 AND 3),
    losses INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,game,level)
);
INSERT INTO mochi_game_levels_next SELECT * FROM mochi_game_levels;
CREATE TEMP TABLE mochi_check_copy (matched INTEGER CHECK(matched=1));
INSERT INTO mochi_check_copy SELECT NOT EXISTS (
    SELECT * FROM mochi_game_levels EXCEPT SELECT * FROM mochi_game_levels_next
);
DROP TABLE mochi_game_levels;
ALTER TABLE mochi_game_levels_next RENAME TO mochi_game_levels;
DROP TABLE mochi_check_copy;
