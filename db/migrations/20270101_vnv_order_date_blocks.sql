-- VNV Events only. No changes to orders, contracts, payment records or shared tables.
CREATE TABLE IF NOT EXISTS vnv_order_date_blocks (
    id_owner BIGINT UNSIGNED NOT NULL,
    event_date DATE NOT NULL,
    is_blocked TINYINT UNSIGNED NOT NULL,
    updated_by BIGINT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_owner, event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
