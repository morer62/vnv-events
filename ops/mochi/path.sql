CREATE TABLE IF NOT EXISTS mochi_path_state (
    profile_id INTEGER PRIMARY KEY REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    level INTEGER NOT NULL DEFAULT 1 CHECK(level BETWEEN 1 AND 10),
    placement INTEGER NOT NULL DEFAULT 1,
    finished INTEGER NOT NULL DEFAULT 0,
    review_day TEXT,
    missed TEXT NOT NULL DEFAULT '[]',
    run TEXT,
    celebration TEXT,
    revision INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS mochi_path_days (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    level INTEGER NOT NULL CHECK(level BETWEEN 1 AND 10),
    goal INTEGER NOT NULL CHECK(goal BETWEEN 1 AND 13),
    day TEXT NOT NULL,
    PRIMARY KEY(profile_id,level,goal,day)
);
CREATE TABLE IF NOT EXISTS mochi_path_words (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    language TEXT NOT NULL CHECK(language IN ('es','en')),
    word TEXT NOT NULL,
    concept TEXT NOT NULL,
    step INTEGER NOT NULL CHECK(step BETWEEN 1 AND 4),
    day TEXT NOT NULL,
    PRIMARY KEY(profile_id,language,word,step,day)
);
CREATE TABLE IF NOT EXISTS mochi_path_checks (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    item TEXT NOT NULL,
    PRIMARY KEY(profile_id,item)
);
