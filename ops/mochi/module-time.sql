ALTER TABLE mochi_child_profiles ADD COLUMN time_plan TEXT NOT NULL DEFAULT '{"weekdays":{"videos":10,"games":15,"studio":15},"weekend":{"videos":10,"games":15,"studio":15},"refills":2}';
ALTER TABLE mochi_usage_days ADD COLUMN videos INTEGER NOT NULL DEFAULT 0;
ALTER TABLE mochi_usage_days ADD COLUMN games INTEGER NOT NULL DEFAULT 0;
ALTER TABLE mochi_usage_days ADD COLUMN studio INTEGER NOT NULL DEFAULT 0;
ALTER TABLE mochi_usage_days ADD COLUMN refills INTEGER NOT NULL DEFAULT 0;
ALTER TABLE mochi_usage_days ADD COLUMN active_module TEXT;
ALTER TABLE mochi_usage_days ADD COLUMN active_session INTEGER;
ALTER TABLE mochi_usage_days ADD COLUMN grace_module TEXT;

-- The previous clock had one balance. Attribute it once to the most recent timed activity.
CREATE TEMP TABLE previous AS
    SELECT d.profile_id,d.day,(
        SELECT e.game_key FROM mochi_play_events e JOIN mochi_play_sessions s ON s.id=e.session_id
        WHERE s.profile_id=d.profile_id AND e.happened_at<=d.last_tick
          AND e.event_type IN ('content_start','content_progress','round_complete','word_turn','studio_complete')
          AND e.game_key NOT LIKE 'book-%' AND e.game_key NOT LIKE 'story-%'
        ORDER BY e.happened_at DESC,e.id DESC LIMIT 1
    ) AS activity
    FROM mochi_usage_days d WHERE d.seconds_used>0;
UPDATE mochi_usage_days AS d SET
    videos=CASE WHEN (SELECT activity FROM previous WHERE profile_id=d.profile_id AND day=d.day) LIKE 'episode-%' OR (SELECT activity FROM previous WHERE profile_id=d.profile_id AND day=d.day) LIKE 'custom-%' THEN d.seconds_used ELSE 0 END,
    studio=CASE WHEN (SELECT activity FROM previous WHERE profile_id=d.profile_id AND day=d.day) IN ('paint','letters','write','album') THEN d.seconds_used ELSE 0 END,
    games=CASE WHEN (SELECT activity FROM previous WHERE profile_id=d.profile_id AND day=d.day) LIKE 'episode-%' OR (SELECT activity FROM previous WHERE profile_id=d.profile_id AND day=d.day) LIKE 'custom-%'
        OR (SELECT activity FROM previous WHERE profile_id=d.profile_id AND day=d.day) IN ('paint','letters','write','album') THEN 0 ELSE d.seconds_used END,
    grace_until=0,grace_session=NULL
WHERE d.seconds_used>0;
DROP TABLE previous;
