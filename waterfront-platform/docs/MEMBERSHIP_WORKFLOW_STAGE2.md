# Waterfront membership agreement - stage 2

This stage extends the reviewed membership request queue from stage 1. It does **not** collect payment or activate membership. The flag `WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED` remains off by default.

## Existing architecture reused

- The VNV Level 1 / Level 4 / Level 5 identity projection, shared password verifier, panel shell, CSRF, rate limiter, and audit log remain in place.
- The commercial sequence follows VNV's offer -> customer signature -> retained PDF pattern. VNV's event `order-access` rows were not reused because they require an event date, manager, and event service. No fictional event order is created for club membership.
- The operator enters the exact concept, USD total, and approved agreement text. No legal terms or membership price are seeded by code.
- Level 1 and Level 4 may prepare and issue the agreement. Only Level 1 may change settings or users. An issued agreement cannot be edited.
- The verified member sees the offer in their existing account, consents explicitly, and signs with a typed name or sanitized raster signature. The signed PDF is stored in the Waterfront database with a SHA-256 digest. Only that member and active staff may read it.
- Signing never marks the member active and never creates a paid term. A self-service account deletion that would erase a signed agreement is rejected for operator handling.

## Verification

- `php tests/club.php`: 133 existing checks passed.
- `php tests/membership-requests.php`: 17 checks passed.
- `php tests/membership-offers.php`: 21 checks passed, including access control, immutable offer, PDF integrity, replay rejection, and no activation on signature.
- `node tests/http.mjs --mounted`: passed against a disposable database.
- `composer audit`: no advisories with Dompdf 3.1.6.
- Local Chrome visual review: pending member sees issued offer and signature form in Profile & Settings. The generated PDF was rendered and visually checked using a disposable example.

## Still required before live paid membership

1. Verified Waterfront database backup **and restoration rehearsal** before the schema migration.
2. Tenant-scoped provider settings owned by Level 1, a private payment link, provider-verified callback or lookup, durable idempotency, and payment reconciliation. A browser return alone must never grant access.
3. Membership term/expiry records. A paid renewal begins at the later of verified payment time and the current expiry.
4. Explicit, audited complimentary/manual-payment paths, with appropriate separation of Level 1 and Level 4 authority.
5. Customer and operator delivery of the signed PDF, and live SMTP tests. The copy is currently available inside the member and staff accounts only.
6. Reconcile existing public free-membership wording when the paid journey is complete; do not advertise a payment link yet.
