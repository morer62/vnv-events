-- Extend the existing Waterfront application record; do not alter legacy club members.
-- Run only after a verified backup and a staging rehearsal.
ALTER TABLE vnv_waterfront_applications
  ADD COLUMN IF NOT EXISTS vnv_user_id INT UNSIGNED NULL AFTER member_id,
  ADD COLUMN IF NOT EXISTS verification_user_id INT UNSIGNED NULL AFTER vnv_user_id,
  ADD COLUMN IF NOT EXISTS membership_order_id INT UNSIGNED NULL AFTER verification_user_id,
  ADD COLUMN IF NOT EXISTS membership_starts_at DATETIME NULL AFTER membership_order_id,
  ADD COLUMN IF NOT EXISTS membership_expires_at DATETIME NULL AFTER membership_starts_at,
  ADD COLUMN IF NOT EXISTS suspended_at DATETIME NULL AFTER membership_expires_at,
  ADD COLUMN IF NOT EXISTS suspension_reason VARCHAR(500) NULL AFTER suspended_at,
  ADD INDEX IF NOT EXISTS ix_waterfront_membership_order (owner_id, membership_order_id),
  ADD UNIQUE INDEX IF NOT EXISTS uq_waterfront_account (owner_id, vnv_user_id);

CREATE TABLE IF NOT EXISTS vnv_waterfront_membership_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  owner_id INT UNSIGNED NOT NULL,
  application_id BIGINT UNSIGNED NOT NULL,
  actor_id INT UNSIGNED NOT NULL,
  action VARCHAR(32) NOT NULL,
  reason VARCHAR(500) NULL,
  order_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_waterfront_membership_audit (owner_id, application_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE vnv_waterfront_club_events
  ADD COLUMN IF NOT EXISTS ends_at DATETIME NULL AFTER starts_at;

-- A private VNV order is used for agreement, signature and one-time annual
-- payment. Keep it out of every event-operations query from its first write.
ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS is_waterfront_membership TINYINT(1) NOT NULL DEFAULT 0;
