ALTER TABLE event_execution_karaoke_stage
  ADD COLUMN IF NOT EXISTS player_error SMALLINT UNSIGNED NULL AFTER video_id;
