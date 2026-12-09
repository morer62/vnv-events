# Membership workflow — stage 1

This stage is deliberately non-financial. It adds a reviewed application and renewal queue without changing any existing membership, contract, order, ticket, or payment record. `WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED` defaults to `0` and must remain off on production until the complete paid workflow is tested and the Waterfront database has a verified backup and restore rehearsal.

- Verified pending member accounts already represent initial interest. Level 1 and Level 4 can mark an application `offer_pending` or `declined`; this does **not** set `club_users.status=active`.
- Active members can request renewal. Repeated clicks reuse the existing open request; Level 1 and Level 4 can review it. A request neither extends a term nor creates a checkout.
- When the flag is on, the legacy direct `member-status=active` action is blocked. Suspension remains available. Existing active test accounts and their records are unchanged.
- `MembershipRequests::renewalDates()` calculates a future one-year term from the later of the verified payment timestamp and the current expiry. This is only date arithmetic; it never grants access.
- The new table is additive, isolated to the Waterfront database and safe to leave in place during a code rollback.

Before enabling or publishing a paid offer: implement a Level 1 editable contract and signed immutable PDF, a tenant-scoped VNV payment adapter using short-lived references and provider-verified callbacks, durable idempotent reconciliation, membership term records, a manual complimentary path with an audit reason, automatic access expiry/suspension rules, and upcoming-renewal display. Do not infer payment from a browser return or copy VNV order rows into the Waterfront database. Reconcile the live public copy that currently says founding membership is free only when the actual paid journey is ready.

Local verification: `php tests/club.php`, `php tests/membership-requests.php`, and `node tests/http.mjs --mounted`. These tests use disposable databases; they do not prove production payment or email delivery.
