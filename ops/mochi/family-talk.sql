CREATE TABLE IF NOT EXISTS mochi_talk_settings (
    profile_id INTEGER PRIMARY KEY REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    words_per_day INTEGER NOT NULL DEFAULT 5,
    first INTEGER NOT NULL DEFAULT 0,
    recording INTEGER NOT NULL DEFAULT 0,
    home_words TEXT NOT NULL DEFAULT '[]',
    scope TEXT NOT NULL UNIQUE
);
CREATE TABLE IF NOT EXISTS mochi_talk_days (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    day TEXT NOT NULL,
    language TEXT NOT NULL,
    words TEXT NOT NULL,
    PRIMARY KEY(profile_id,day,language)
);
CREATE TABLE IF NOT EXISTS mochi_talk_practice (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    day TEXT NOT NULL,
    word TEXT NOT NULL,
    result TEXT NOT NULL,
    seconds INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,day,word)
);
