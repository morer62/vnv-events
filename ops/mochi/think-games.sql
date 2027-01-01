-- Run inside the deployment transaction. Preserve all levels, stars and checkpoints.
CREATE TABLE mochi_endless_next (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    game TEXT NOT NULL CHECK(game IN ('tubos','autobuses','vuelta','brinca','fila','neon','aventura','encierra','arcoiris','flight','fruit','buddies','pandilla','memoria','lengua')),
    level INTEGER NOT NULL DEFAULT 1 CHECK(level>=1),
    stars INTEGER NOT NULL DEFAULT 0 CHECK(stars>=0),
    record INTEGER NOT NULL DEFAULT 0,
    checkpoint INTEGER NOT NULL DEFAULT 0,
    playing INTEGER NOT NULL DEFAULT 0,
    details TEXT NOT NULL DEFAULT '{}',
    PRIMARY KEY(profile_id,game)
);

CREATE TEMP TABLE mochi_check_copy (matched INTEGER CHECK(matched=1));
INSERT INTO mochi_endless_next(profile_id,game,level,stars,record,checkpoint,playing) SELECT * FROM mochi_endless;
INSERT INTO mochi_check_copy SELECT NOT EXISTS (
    SELECT * FROM mochi_endless EXCEPT SELECT profile_id,game,level,stars,record,checkpoint,playing FROM mochi_endless_next
);
DROP TABLE mochi_endless;
ALTER TABLE mochi_endless_next RENAME TO mochi_endless;
DROP TABLE mochi_check_copy;
