<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePayrollTipDistributions extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS payroll_tip_distributions (
    id_payment BIGINT UNSIGNED NOT NULL,
    id_owner BIGINT UNSIGNED NOT NULL,
    id_order BIGINT UNSIGNED NOT NULL,
    event_date DATE NULL,
    amount_cents BIGINT UNSIGNED NOT NULL,
    split_mode VARCHAR(12) NOT NULL,
    confirmed_by BIGINT UNSIGNED NOT NULL,
    confirmed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_payment),
    KEY idx_payroll_tip_order (id_owner, id_order),
    KEY idx_payroll_tip_history (id_owner, confirmed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS payroll_tip_shares (
    id_payment BIGINT UNSIGNED NOT NULL,
    id_user BIGINT UNSIGNED NOT NULL,
    weight INT UNSIGNED NOT NULL,
    amount_cents BIGINT UNSIGNED NOT NULL,
    paid_at DATETIME NULL,
    paid_by BIGINT UNSIGNED NULL,
    PRIMARY KEY (id_payment, id_user),
    KEY idx_payroll_tip_recipient (id_user, id_payment),
    CONSTRAINT fk_payroll_tip_distribution FOREIGN KEY (id_payment)
        REFERENCES payroll_tip_distributions (id_payment) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL);
    }

    public function down(): void
    {
        if ((int)$this->fetchRow('SELECT COUNT(*) AS total FROM payroll_tip_distributions')['total'] > 0) {
            throw new RuntimeException('Payroll tip history exists. Refusing to delete it.');
        }
        $this->execute('DROP TABLE IF EXISTS payroll_tip_shares');
        $this->execute('DROP TABLE IF EXISTS payroll_tip_distributions');
    }
}
