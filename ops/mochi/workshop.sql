CREATE TABLE mochi_workshop(
 profile_id INTEGER PRIMARY KEY REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
 practice TEXT NOT NULL DEFAULT '{}',
 stars INTEGER NOT NULL DEFAULT 0,
 reminders INTEGER NOT NULL DEFAULT 0,
 comments INTEGER NOT NULL DEFAULT 0,
 week_start TEXT NOT NULL
);
CREATE TABLE mochi_workshop_log(
 profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
 day TEXT NOT NULL, activity TEXT NOT NULL, stars INTEGER NOT NULL,
 PRIMARY KEY(profile_id,day,activity)
);
CREATE TABLE mochi_science_projects(id INTEGER PRIMARY KEY, data TEXT NOT NULL);
CREATE TABLE mochi_experiments(
 profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
 project TEXT NOT NULL, attempt INTEGER NOT NULL, steps TEXT NOT NULL DEFAULT '[]',
 started TEXT NOT NULL, finished INTEGER NOT NULL DEFAULT 0,
 PRIMARY KEY(profile_id,project,attempt)
);
CREATE TABLE mochi_science_photos(
 id INTEGER PRIMARY KEY AUTOINCREMENT, profile_id INTEGER NOT NULL, project TEXT NOT NULL,
 attempt INTEGER NOT NULL, day INTEGER NOT NULL, photo BLOB NOT NULL, comment TEXT,
 FOREIGN KEY(profile_id,project,attempt) REFERENCES mochi_experiments(profile_id,project,attempt) ON DELETE CASCADE,
 UNIQUE(profile_id,project,attempt,day)
);
CREATE TABLE mochi_seed_reminders(
 profile_id INTEGER NOT NULL, project TEXT NOT NULL, attempt INTEGER NOT NULL, day INTEGER NOT NULL,
 PRIMARY KEY(profile_id,project,attempt,day),
 FOREIGN KEY(profile_id,project,attempt) REFERENCES mochi_experiments(profile_id,project,attempt) ON DELETE CASCADE
);
