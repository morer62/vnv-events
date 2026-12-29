-- Nullable columns preserve all existing orders. NULL billing address = legacy order.
-- An empty string is an explicit choice to bill at the event address.
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS event_end_date DATE NULL,
    ADD COLUMN IF NOT EXISTS service_date DATE NULL,
    ADD COLUMN IF NOT EXISTS invoice_billing_address VARCHAR(500) NULL;

CREATE TABLE IF NOT EXISTS vnv_order_feedback (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_owner INT NOT NULL,
    id_order INT NOT NULL,
    id_client INT NOT NULL,
    body VARCHAR(2000) NOT NULL,
    submission_key CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    archived_at DATETIME NULL,
    archived_by INT NULL,
    UNIQUE KEY uq_feedback_submission (id_owner,id_order,submission_key),
    KEY feedback_inbox (id_owner,archived_at,id),
    KEY feedback_order (id_owner,id_order,id_client)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A unique claim precedes the external charge. If its outcome is unknown, a second
-- tab must not charge the customer again. Do not retain source tokens or card data.
CREATE TABLE IF NOT EXISTS vnv_order_tip_attempts (
    id_order INT NOT NULL PRIMARY KEY,
    id_owner INT NOT NULL,
    id_client INT NOT NULL,
    attempt_key CHAR(32) NOT NULL,
    amount_cents BIGINT UNSIGNED NOT NULL,
    provider VARCHAR(16) NOT NULL,
    state VARCHAR(16) NOT NULL DEFAULT 'processing',
    payment_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY tip_attempts_owner (id_owner,state,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
