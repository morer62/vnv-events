# Waterfront membership payment ledger - stage 3 (not live)

This stage prepares the payment-to-membership boundary. It is deliberately **not** a checkout launch. `WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED` remains off by default. There is no public payment endpoint, no provider adapter, and no UI action that can invoke this ledger yet.

## Architecture and safety

- The separate Waterfront database now has additive `club_membership_checkouts` and `club_membership_terms` tables. They reference the signed offer and user; they do not hold card data or create a fictitious VNV event order.
- `MembershipPayments` accepts a provider gateway. A future production gateway must create a hosted checkout and **retrieve** its session directly from Stripe before calling reconciliation. Browser redirects and browser-supplied payment statuses cannot call reconciliation.
- The ledger requires an issued, signed, hash-verified agreement; an approved request; the same member, amount, USD currency, provider account and checkout session; a succeeded intent; and a fully captured, unrefunded charge. A repeated provider notification returns the existing term without extending it twice.
- A verified first payment starts a one-year term. An early renewal starts when the current paid term ends; a late renewal starts when payment is verified. The member's effective status becomes `expired` after the last paid term, preventing private member access while preserving the account and signed records. Expired members may still request review of a renewal.
- If county or capacity is invalid at settlement, access is **not** granted. This is a paid-but-unfulfilled exception requiring operator review and a refund or a documented capacity decision. A live checkout must not be enabled until that exception is operationally handled and capacity is reserved or otherwise protected before charging.
- Suspended members cannot receive new links or be activated by a late payment notification. Suspended access is not automatically refundable, per the business rule; a charge made before suspension still requires manual financial reconciliation.

## Tested locally

- `php tests/membership-payments.php`: 21 checks, including unsigned-offer rejection, provider-account isolation, unpaid return, wrong amount/member, refunded-charge rejection, webhook replay, renewal timing, expiry, and capacity stop. The provider is a deterministic fake; no real payment was made.
- Existing `club.php`, `membership-requests.php`, and `membership-offers.php` suites continue to pass.

## Gates before production

1. Verify a restorable backup of the dedicated Waterfront database. Run `php bin/club.php migrate` only after the backup and restoration rehearsal; the schema is additive and `CREATE TABLE IF NOT EXISTS`.
2. Add Level 1-owned payment-provider configuration and a live provider adapter using the approved VNV Stripe/checkout pattern. Level 4 may issue a private link but cannot configure the destination account.
3. Register and verify a dedicated signed webhook; retrieve payment details from the provider; reconcile refunds and paid-but-unfulfilled exceptions. Add a scheduled reconciliation path so a missed webhook does not strand a paid member.
4. Add the private link to staff and member views only after the above checks, then test in Stripe sandbox with a disposable member and signed contract. Do not use a real customer or card for QA.
5. Confirm expiry behavior throughout reservations, invitations, waitlist, partner benefits, and capacity reports. Deliver the signed PDF copy to customer and operator and test mail. Review the public membership copy.

Rollback: leave the feature flag off, deploy the previous Git revision, and retain the additive tables and signed records for audit. Never delete paid or signed records as part of rollback.
