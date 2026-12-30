ALTER TABLE mochi_album ADD COLUMN drawing_id TEXT;
ALTER TABLE mochi_album ADD COLUMN template TEXT;
ALTER TABLE mochi_album ADD COLUMN strokes TEXT;
ALTER TABLE mochi_album ADD COLUMN version INTEGER NOT NULL DEFAULT 0;
ALTER TABLE mochi_album ADD COLUMN completed INTEGER NOT NULL DEFAULT 1;
ALTER TABLE mochi_album ADD COLUMN updated_at INTEGER;
CREATE UNIQUE INDEX mochi_drawing_uuid ON mochi_album(profile_id,drawing_id);
CREATE TABLE mochi_drawing_templates (
    id INTEGER PRIMARY KEY,
    name_es TEXT NOT NULL,
    name_en TEXT NOT NULL,
    regions TEXT NOT NULL,
    published INTEGER NOT NULL DEFAULT 0
);
ALTER TABLE mochi_usage_days ADD COLUMN draw INTEGER NOT NULL DEFAULT 0;
