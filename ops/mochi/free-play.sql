ALTER TABLE mochi_usage_days ADD COLUMN stories INTEGER NOT NULL DEFAULT 0;
ALTER TABLE mochi_usage_days ADD COLUMN extra_seconds INTEGER NOT NULL DEFAULT 0;
ALTER TABLE mochi_usage_days ADD COLUMN mission_stars INTEGER NOT NULL DEFAULT 0;
UPDATE mochi_child_profiles SET time_plan=json_set(time_plan,'$.enabled',json('false')) WHERE json_valid(time_plan);
