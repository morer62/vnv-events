ALTER TABLE mochi_child_profiles ADD COLUMN calm INTEGER NOT NULL DEFAULT 0;
ALTER TABLE mochi_child_profiles ADD COLUMN microphone INTEGER NOT NULL DEFAULT 0;
ALTER TABLE mochi_child_profiles ADD COLUMN color TEXT NOT NULL DEFAULT 'blue';
ALTER TABLE mochi_child_profiles ADD COLUMN family_word TEXT NOT NULL DEFAULT 'papá';
ALTER TABLE mochi_child_profiles ADD COLUMN writing_level INTEGER NOT NULL DEFAULT 1;
ALTER TABLE mochi_child_profiles ADD COLUMN read_aloud INTEGER NOT NULL DEFAULT 1;
ALTER TABLE mochi_child_profiles ADD COLUMN bedtime_music INTEGER NOT NULL DEFAULT 1;
ALTER TABLE mochi_usage_days ADD COLUMN seconds_used INTEGER NOT NULL DEFAULT 0;
UPDATE mochi_usage_days SET seconds_used=spent+(slot-1)*(SELECT session_minutes*60 FROM mochi_child_profiles WHERE id=profile_id);
CREATE TABLE mochi_rounds (
 id INTEGER PRIMARY KEY, profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id),
 game TEXT NOT NULL, started INTEGER NOT NULL, seconds INTEGER NOT NULL DEFAULT 0,
 completed INTEGER NOT NULL DEFAULT 0, repeated INTEGER NOT NULL DEFAULT 0, spoke INTEGER NOT NULL DEFAULT 0,
 stars INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX mochi_rounds_profile_game ON mochi_rounds(profile_id,game,started);
CREATE TABLE mochi_voice_turns (
 id INTEGER PRIMARY KEY, profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id),
 activity TEXT NOT NULL, word TEXT NOT NULL, spoken INTEGER NOT NULL, happened_at INTEGER NOT NULL
);
CREATE INDEX mochi_turns_profile ON mochi_voice_turns(profile_id,happened_at);
CREATE TABLE mochi_word_review (
 profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id), word TEXT NOT NULL,
 result INTEGER NOT NULL, PRIMARY KEY(profile_id,word)
);
