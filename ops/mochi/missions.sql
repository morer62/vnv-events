ALTER TABLE mochi_child_profiles ADD COLUMN math_level INTEGER NOT NULL DEFAULT 1;
ALTER TABLE mochi_child_profiles ADD COLUMN reading_level INTEGER NOT NULL DEFAULT 1;
ALTER TABLE mochi_rounds ADD COLUMN voluntary INTEGER NOT NULL DEFAULT 0;
CREATE TABLE mochi_skills (
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id),
    skill TEXT NOT NULL CHECK(skill IN ('reading','math')),
    level INTEGER NOT NULL CHECK(level BETWEEN 1 AND 5),
    streak INTEGER NOT NULL DEFAULT 0, assisted INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(profile_id,skill)
);
CREATE TABLE mochi_mission_results (
    round_id INTEGER NOT NULL REFERENCES mochi_rounds(id),
    number INTEGER NOT NULL, assisted INTEGER NOT NULL, target TEXT NOT NULL,
    PRIMARY KEY(round_id,number)
);
