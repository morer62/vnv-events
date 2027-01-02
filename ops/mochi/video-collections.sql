ALTER TABLE mochi_video_lists ADD COLUMN default_profile INTEGER REFERENCES mochi_child_profiles(id) ON DELETE CASCADE;
ALTER TABLE mochi_video_lists ADD COLUMN mascot TEXT NOT NULL DEFAULT 'rana';
ALTER TABLE mochi_video_lists ADD COLUMN color TEXT NOT NULL DEFAULT 'mint';
CREATE UNIQUE INDEX mochi_default_video_list ON mochi_video_lists(default_profile);
CREATE TABLE mochi_video_list_profiles (
    list_id INTEGER NOT NULL REFERENCES mochi_video_lists(id) ON DELETE CASCADE,
    profile_id INTEGER NOT NULL REFERENCES mochi_child_profiles(id) ON DELETE CASCADE,
    PRIMARY KEY(list_id,profile_id)
);
CREATE INDEX mochi_list_viewers ON mochi_video_list_profiles(profile_id);
CREATE VIEW mochi_visible_videos AS
    SELECT l.owner_id, v.profile_id, i.video_key
    FROM mochi_video_lists l JOIN mochi_video_list_profiles v ON v.list_id=l.id
    JOIN mochi_video_list_items i ON i.list_id=l.id
    JOIN mochi_child_profiles p ON p.id=v.profile_id AND p.owner_id=l.owner_id;
ALTER TABLE mochi_family_videos ADD COLUMN destination INTEGER REFERENCES mochi_video_lists(id) ON DELETE SET NULL;
ALTER TABLE mochi_family_videos ADD COLUMN language TEXT NOT NULL DEFAULT 'both';
ALTER TABLE mochi_family_videos ADD COLUMN youtube TEXT;
CREATE UNIQUE INDEX mochi_youtube_per_family ON mochi_family_videos(owner_id,youtube) WHERE youtube IS NOT NULL;
INSERT INTO mochi_video_list_profiles(list_id,profile_id)
    SELECT l.id,p.id FROM mochi_video_lists l JOIN mochi_child_profiles p ON p.owner_id=l.owner_id
    WHERE EXISTS(SELECT 1 FROM mochi_video_list_items WHERE list_id=l.id)
    AND NOT EXISTS(SELECT 1 FROM mochi_video_list_items i WHERE i.list_id=l.id
        AND NOT EXISTS(SELECT 1 FROM mochi_video_options o WHERE o.profile_id=p.id AND o.video_key=i.video_key AND o.enabled=1));
INSERT INTO mochi_video_lists(owner_id,title,default_profile)
    SELECT owner_id,'',id FROM mochi_child_profiles;
INSERT INTO mochi_video_list_profiles(list_id,profile_id)
    SELECT id,default_profile FROM mochi_video_lists WHERE default_profile IS NOT NULL;
INSERT INTO mochi_video_list_items(list_id,video_key,position)
    SELECT l.id,o.video_key,ROW_NUMBER() OVER(PARTITION BY l.id ORDER BY o.pinned DESC,o.rowid)
    FROM mochi_video_lists l JOIN mochi_video_options o ON o.profile_id=l.default_profile WHERE o.enabled=1;
CREATE TRIGGER mochi_new_default_video_list AFTER INSERT ON mochi_child_profiles BEGIN
    INSERT INTO mochi_video_lists(owner_id,title,default_profile) VALUES(NEW.owner_id,'',NEW.id);
    INSERT INTO mochi_video_list_profiles(list_id,profile_id)
        SELECT id,NEW.id FROM mochi_video_lists WHERE default_profile=NEW.id;
END;