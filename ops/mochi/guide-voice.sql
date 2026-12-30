ALTER TABLE mochi_child_profiles ADD COLUMN guide_voice INTEGER NOT NULL DEFAULT 1 CHECK (guide_voice IN (0,1));
