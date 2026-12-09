CREATE TABLE IF NOT EXISTS event_execution_karaoke_stage (
  id_space INT UNSIGNED NOT NULL,
  stage_token CHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  announcement VARCHAR(400) NULL,
  qr_url VARCHAR(900) NULL,
  playback ENUM('IDLE','PLAYING','UNAVAILABLE') NOT NULL DEFAULT 'IDLE',
  active_request_id INT UNSIGNED NULL,
  video_id CHAR(11) CHARACTER SET ascii COLLATE ascii_bin NULL,
  revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_space),
  UNIQUE KEY uq_karaoke_stage_token (stage_token),
  CONSTRAINT fk_karaoke_stage_space FOREIGN KEY (id_space) REFERENCES event_execution_spaces(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
