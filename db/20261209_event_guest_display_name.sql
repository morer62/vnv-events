ALTER TABLE event_execution_spaces
  ADD COLUMN IF NOT EXISTS guest_display_name VARCHAR(120) NULL;
