-- Extend the existing per-child progress table and verify all old rows before swapping.
CREATE TABLE mochi_endless_next (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    game TEXT NOT NULL CHECK(game IN ('brinca','fila','neon','aventura','encierra','arcoiris')),
    level INTEGER NOT NULL DEFAULT 1 CHECK(level>=1),
    stars INTEGER NOT NULL DEFAULT 0 CHECK(stars>=0),
    record INTEGER NOT NULL DEFAULT 0,
    checkpoint INTEGER NOT NULL DEFAULT 0,
    playing INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,game)
);
INSERT INTO mochi_endless_next SELECT * FROM mochi_endless;
CREATE TEMP TABLE mochi_verify_endless (matched INTEGER CHECK(matched=1));
INSERT INTO mochi_verify_endless SELECT NOT EXISTS (
    SELECT * FROM mochi_endless EXCEPT SELECT * FROM mochi_endless_next
);
DROP TABLE mochi_endless;
ALTER TABLE mochi_endless_next RENAME TO mochi_endless;
DROP TABLE mochi_verify_endless;
