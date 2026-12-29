CREATE TABLE IF NOT EXISTS mochi_adult_consents (
    adult_id INTEGER PRIMARY KEY REFERENCES users(id),
    accepted_at INTEGER NOT NULL,
    version TEXT NOT NULL
);
