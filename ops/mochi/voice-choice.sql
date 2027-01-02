CREATE TABLE mochi_voice_choice (
    id INTEGER PRIMARY KEY CHECK(id=1),
    active TEXT NOT NULL CHECK(active IN ('marin','coral','shimmer','cedar')),
    requested TEXT CHECK(requested IN ('marin','coral','shimmer','cedar')),
    pending INTEGER NOT NULL DEFAULT 0,
    last_error INTEGER NOT NULL DEFAULT 0
);
INSERT INTO mochi_voice_choice(id,active) VALUES(1,'marin');