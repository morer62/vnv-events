-- Browser-scoped guest ownership. Existing user records keep their current ownership.
ALTER TABLE event_execution_music_requests
  ADD COLUMN IF NOT EXISTS guest_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  ADD INDEX IF NOT EXISTS idx_event_guest_music (id_space,guest_key,created_at);

ALTER TABLE event_execution_photos
  ADD COLUMN IF NOT EXISTS guest_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  ADD INDEX IF NOT EXISTS idx_event_guest_photos (id_space,guest_key,deleted_at);

CREATE TABLE IF NOT EXISTS event_execution_code_attempts (
  ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  window_start INT UNSIGNED NOT NULL,
  failures INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (ip_hash,window_start),
  KEY idx_event_code_window (window_start)
) ENGINE=InnoDB;
