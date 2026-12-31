-- Run inside the deployment transaction. Keep all rows, including legacy game records.
CREATE TABLE mochi_friends_next (
    profile_id INTEGER PRIMARY KEY REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    choice INTEGER NOT NULL DEFAULT 0 CHECK(choice BETWEEN 0 AND 10)
);
CREATE TABLE mochi_endless_next (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    game TEXT NOT NULL CHECK(game IN ('brinca','fila','neon','aventura','encierra','arcoiris','flight','fruit','buddies')),
    level INTEGER NOT NULL DEFAULT 1 CHECK(level>=1),
    stars INTEGER NOT NULL DEFAULT 0 CHECK(stars>=0),
    record INTEGER NOT NULL DEFAULT 0,
    checkpoint INTEGER NOT NULL DEFAULT 0,
    playing INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,game)
);
CREATE TABLE mochi_game_levels_next (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    game TEXT NOT NULL CHECK(game IN ('cars','leap','flight','blocks','bouncing-ball','color-balloons','stars')),
    level INTEGER NOT NULL CHECK(level BETWEEN 1 AND 999999999),
    stars INTEGER NOT NULL DEFAULT 0 CHECK(stars BETWEEN 0 AND 3),
    losses INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,game,level)
);

CREATE TEMP TABLE mochi_check_copy (matched INTEGER CHECK(matched=1));
INSERT INTO mochi_friends_next SELECT * FROM mochi_friends;
INSERT INTO mochi_check_copy SELECT NOT EXISTS (
    SELECT * FROM mochi_friends EXCEPT SELECT * FROM mochi_friends_next
);
DROP TABLE mochi_friends;
ALTER TABLE mochi_friends_next RENAME TO mochi_friends;
INSERT INTO mochi_endless_next SELECT * FROM mochi_endless;
INSERT INTO mochi_check_copy SELECT NOT EXISTS (
    SELECT * FROM mochi_endless EXCEPT SELECT * FROM mochi_endless_next
);
DROP TABLE mochi_endless;
ALTER TABLE mochi_endless_next RENAME TO mochi_endless;
INSERT INTO mochi_game_levels_next SELECT * FROM mochi_game_levels;
INSERT INTO mochi_check_copy SELECT NOT EXISTS (
    SELECT * FROM mochi_game_levels EXCEPT SELECT * FROM mochi_game_levels_next
);
DROP TABLE mochi_game_levels;
ALTER TABLE mochi_game_levels_next RENAME TO mochi_game_levels;
DROP TABLE mochi_check_copy;
