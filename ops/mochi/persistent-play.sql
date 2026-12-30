ALTER TABLE mochi_play_sessions ADD COLUMN checkpoint TEXT;
UPDATE mochi_play_sessions SET device_access=0 WHERE status='ENDED';
UPDATE mochi_play_sessions SET expires_at=MAX(started_at,COALESCE(last_input_at,0),CAST(strftime('%s','now') AS INTEGER))+31536000
WHERE device_access=1 AND code_expires_at=0 AND status IN ('ACTIVE','PAUSED');
