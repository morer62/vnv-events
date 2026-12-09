# Waterfront membership — Stripe sandbox boundary (stage 4)

This stage reuses VNV's Stripe Checkout + Connect pattern and PHPMailer SMTP transport, but **does not copy credentials into Git or the Waterfront database**. It is test-mode only; live keys are rejected by the gateway. The feature remains off unless all server gates are explicitly enabled. No VNV event order is created.

## Private configuration

Map the approved VNV test configuration into Waterfront's private server environment:

| VNV private setting | Waterfront private setting |
| --- | --- |
| `STRIPE_KEY` (must begin `sk_test_`) | `WATERFRONT_STRIPE_KEY` |
| `MAIL_HOST` / `MAIL_PORT` / `MAIL_ENCRYPTION` | `WATERFRONT_SMTP_HOST` / `WATERFRONT_SMTP_PORT` / `WATERFRONT_SMTP_SECURITY` |
| `MAIL_USERNAME` / `MAIL_PASSWORD` / `MAIL_FROM_EMAIL` | `WATERFRONT_SMTP_USER` / `WATERFRONT_SMTP_PASSWORD` / `WATERFRONT_FROM_EMAIL` |

`WATERFRONT_STRIPE_WEBHOOK_SECRET` must be obtained from a **dedicated Waterfront Connect webhook endpoint**. A VNV webhook signing secret cannot be reused for a different endpoint. Keep `WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED=0` and `WATERFRONT_TEST_CHECKOUT_ENABLED=0` until the production database backup/restore rehearsal and provider setup are complete.

The Level 1 Payment settings panel selects only a test connected-account destination. It does not show or store secrets. Enabling it requires a test key, a webhook signing secret, both server gates, and a Stripe account that has completed test onboarding and can accept charges. Level 4 may generate a private test checkout for a signed offer but cannot change the destination or secrets. The member sees only their own signed offer and link while the gate is open. Closing the gate hides links; it does not cancel an already-issued Stripe session, so webhook reconciliation remains active for any in-flight test payment.

## Local QA on 2026-12-09

- The existing VNV `sk_test_` key authenticated successfully against Stripe's test API. No secret was displayed or saved. The two VNV-labeled connected test accounts returned `charges_enabled=false` and `details_submitted=false`. Attempting a disposable $1 test Checkout session was rejected by Stripe before a session or charge was created because the selected connected account lacks a business name. Therefore a full provider-backed test payment is **not yet proven**.
- The existing local VNV SMTP values were mapped transiently to Waterfront's mailer and a test message to the owner was attempted. The SMTP provider rejected authentication, so **no message was sent and inbox delivery is not verified**. The production mail configuration may differ; verify it separately without copying passwords into Git.
- Automated checks: `club.php` 133, `membership-requests.php` 17, `membership-offers.php` 21, `membership-payments.php` 29. Mounted HTTP smoke passes, including POST-only/unsigned-webhook rejection. PHP lint and Composer security audit pass. The payment ledger uses a fake gateway in automated tests; no real card or charge was used.

## Still required before any paid launch

1. Verify a restorable backup of the dedicated Waterfront database before `php bin/club.php migrate`; restore into a disposable database and compare key counts.
2. Complete test onboarding of the intended Stripe connected account. Register the dedicated Connect webhook at `/club/membership-webhook.php`, select Checkout session events, and set its own private signing secret. Run a disposable signed-offer test payment with Stripe test card data, verify one term and idempotent webhook replay, then exercise refund/exception review.
3. Correct or replace the private SMTP credentials and prove SMTP acceptance and inbox receipt. Deliver the signed PDF to both the member and club operator with an auditable failure/retry path.
4. Prevent or operationally resolve the paid-but-unfulfilled case when capacity fills between link issuance and settlement. Add missed-webhook reconciliation, refund handling, and expired-session handling.
5. Only after those checks, review public paid-membership copy and enable the workflow deliberately. Live Stripe keys remain unsupported in this stage.

Rollback: keep both gates off and revert the application revision if necessary. Preserve signed PDFs, checkout records and payment terms for audit; never delete financial records as a rollback shortcut.
