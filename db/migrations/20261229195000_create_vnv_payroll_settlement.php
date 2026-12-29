<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateVnvPayrollSettlement extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS vnv_payroll_platform (
    owner_id BIGINT UNSIGNED PRIMARY KEY,
    provider_id BIGINT UNSIGNED NOT NULL,
    platform_id VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin;
CREATE TABLE IF NOT EXISTS vnv_payroll_recipients (
    owner_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    platform_id VARCHAR(100) NOT NULL,
    account_id VARCHAR(100) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (owner_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin;
CREATE TABLE IF NOT EXISTS vnv_payroll_approvers (
    owner_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    granted_by BIGINT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    enabled TINYINT NOT NULL,
    PRIMARY KEY (owner_id,user_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS vnv_payroll_settlements (
    id CHAR(32) PRIMARY KEY,
    owner_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    amount_cents BIGINT UNSIGNED NOT NULL,
    hourly_rate DECIMAL(10,2) NOT NULL,
    hours_ids TEXT NOT NULL,
    notes TEXT NOT NULL,
    method VARCHAR(12) NOT NULL,
    platform_id VARCHAR(100) NULL,
    recipient_id VARCHAR(100) NULL,
    reference_id VARCHAR(100) NULL,
    status VARCHAR(16) NOT NULL,
    payment_id BIGINT UNSIGNED NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reference (owner_id,method,reference_id),
    KEY pending_by_user (owner_id,user_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
CREATE TABLE IF NOT EXISTS vnv_payroll_locks (
    hour_id BIGINT UNSIGNED PRIMARY KEY,
    settlement_id CHAR(32) NOT NULL,
    KEY settlement_hours (settlement_id)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin;
SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Payroll history must be retained. Disable the feature without dropping tables.');
    }
}
