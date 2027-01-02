-- Run inside the deployment transaction. Preserve all levels, stars and checkpoints.
CREATE TABLE mochi_endless_next (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    game TEXT NOT NULL CHECK(game IN ('tubos','autobuses','vuelta','brinca','fila','neon','aventura','encierra','arcoiris','flight','fruit','buddies','pandilla','memoria','lengua','blocks','color-balloons')),
    level INTEGER NOT NULL DEFAULT 1 CHECK(level>=1),
    stars INTEGER NOT NULL DEFAULT 0 CHECK(stars>=0),
    record INTEGER NOT NULL DEFAULT 0,
    checkpoint INTEGER NOT NULL DEFAULT 0,
    playing INTEGER NOT NULL DEFAULT 0,
    details TEXT NOT NULL DEFAULT '{}',
    PRIMARY KEY(profile_id,game)
);

CREATE TEMP TABLE mochi_check_copy (matched INTEGER CHECK(matched=1));
INSERT INTO mochi_endless_next SELECT * FROM mochi_endless;
INSERT INTO mochi_check_copy SELECT NOT EXISTS (
    SELECT * FROM mochi_endless EXCEPT SELECT * FROM mochi_endless_next
);
DROP TABLE mochi_endless;
ALTER TABLE mochi_endless_next RENAME TO mochi_endless;
DROP TABLE mochi_check_copy;
-- The original level rows still hold the earned stars. Only seed the next playable level.
INSERT INTO mochi_endless(profile_id,game,level)
SELECT profile_id,game,MAX(level)+1 FROM mochi_game_levels
WHERE game IN ('blocks','color-balloons') AND stars>0
GROUP BY profile_id,game;
