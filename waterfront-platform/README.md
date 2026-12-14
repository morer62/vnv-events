# The Waterfront Mom Club — independent platform

This branch contains a runnable club and private event gallery, **not** a cutover or a store release. The existing public Waterfront landing, existing applicant records, VNV customer login, payments and live ticket sales are unchanged. This service does not import their tables or read their credentials.

## Club CRM

**Club management → CRM** separates **Sponsors & Media** and **Members**. Each subcategory chooses a Sponsor, Media, or Member form. **CRM Settings** manages subcategories, stages and outreach statuses. Changes to outreach status or stage preserve the prior values, author, date and change note. A prospect's CRM membership status is informational; it never changes membership access or billing.

Run `php bin/club.php migrate` from this directory to add the form fields and groups. Existing leads, IDs, history and archives are preserved. Legacy subcategories can be assigned a form in CRM Settings; their leads remain in **All leads** until then. No contacts are imported. The browser workflow test is `node tests/crm-browser.mjs` (a disposable local SQLite database; set `WATERFRONT_QA_CHROME` if needed).

## Implemented

- Standalone PHP 8.2 service, PDO schema and API. Separate site cookie, hashed revocable mobile tokens, adult/terms acceptance, verified registration, password recovery, approved member access, name editing and account deletion. Local email capture is enabled only with `WATERFRONT_ENV=local`.
- Responsive English portal, existing Waterfront film and ivory/navy/sea-green visual identity. The editorial section includes seven tips rotating on the Eastern Time calendar (not an indefinite editorial calendar), six sample regional ideas and three category checkboxes. Approved members can mark a tip or save an activity. Editorial drafts are available in local development; publish only after editorial review, then turn on `WATERFRONT_EDITORIAL_ENABLED`.
- Independent operations for admins, event-assigned staff and members. Free experience drafts/publishing/cancellation, capacity, complimentary invitations, RSVP and waiting list, reservations, staff-only check-in without double processing and an in-product notification inbox.
- County-based approval for Broward, Miami-Dade and Palm Beach with configurable default limits of 200 active members per county and 600 overall. Administrators assign/move a county and may adjust limits, but cannot approve beyond capacity or lower a limit below current active membership. New signup forms collect a county and an optional active-member referral code; older clients without that field remain able to register, but require an administrator county assignment before approval. Referrals never bypass membership review. Existing active accounts without county remain active and count toward the total.
- Preferred Partners directory with the four approved categories, member-only published profiles, optional confirmed benefits, and Level 1 category/partner editing, ordering and draft/publication controls on web and native. No businesses were seeded. Category and logo image URLs must be approved Waterfront media or Cloudinary images; direct image uploads and verified production photography remain a release gate.
- Separate native Expo app, signed-in Home, Discover, My Events, Memories and Profile, club film onboarding, SecureStore, foreground refresh, account deletion, inbox and brand launcher/splash assets. Staff and administrator destinations are role-scoped. No subscriptions, internal payments or external paid checkout are enabled. Email confirmation and password-reset links land on the corresponding web page; the app handles requesting the links and sign-in.
- Private profile with optional bio and area. Only the display name is shared to support opt-in tag requests between checked-in adult attendees of the same opened gallery. Private connections require both adults to opt in and both to have checked in at the same completed event; requests can be accepted, declined, removed or blocked. Turning the feature off deletes outstanding requests and connections. There is no public directory, forum, feed or chat. Direct messages were not activated pending the product decision.
- Level 1 opens an album after the event ends. Images are decoded, resized and stored without the original or file metadata. Only checked-in members can access images, and uploads remain private to the submitting member and moderators until approved. Members can remove their own photos or tags, report content or its uploader, and block/unblock. The launch guideline prohibits identifiable minors in member uploads; an adult's permission is required for each identifiable adult shown.
- Expo project: [@vnv_developers/waterfront-mom-club](https://expo.dev/accounts/vnv_developers/projects/waterfront-mom-club). The proposed iOS and Android identifiers are `com.vnvevents.waterfrontmomclub`; availability in Apple and Google and native signing still require verification. This is not the existing VNV Events app.

## Verified production boundary (December 2026)

`ophyra_waterfront` is a dedicated production database. Its physical tables are `club_users`, `club_experiences`, `club_reservations` and the related `club_*` records. A read-only `users` view maps the separate club identity to the familiar VNV columns and levels 1/4/5. This is **not** the physical VNV Events `users` table and does not import its customers. Password hashing uses the same VNV `HashService`; accounts remain independently administered. Do not rename live tables or copy VNV users as a shortcut: reservations, audit records and private-gallery foreign keys depend on their existing IDs.

The production web login and admin pages were exercised with both authorized Level 1 accounts using private local configuration. That does not prove a member RSVP on the live site: no real experience or Level 5 account has yet been published there. The isolated HTTP suite covers signup, verification, approval, event draft/edit/publication, staff assignment, RSVP, waitlist, check-in and moderation. Native production authorization needs its own post-deployment smoke: some cPanel PHP handlers strip `Authorization`, so the app also sends a dedicated bearer header. `tests/production-smoke.mjs` checks both web and native API sessions without logging passwords or tokens.

Remaining release gates include direct media uploads, sponsors/Partnership Manager, the VNV paid-ticket bridge, actual event content and imagery, device QA and store review. Store-distribution builds were created on December 5, but before the later connections, county and partner checkpoints; new signed builds of the current branch and submission verification are still required. Preview builds and Metro exports are not proof of store availability. Keep editorial and community features disabled until verified as described below.

## Reproduce in development (Windows)

From the `waterfront-platform` directory:

```powershell
composer install --no-interaction
$env:WATERFRONT_ENV = 'local'
$env:WATERFRONT_URL = 'http://127.0.0.1:8098'
$env:WATERFRONT_DSN = 'sqlite:' + (Join-Path $env:TEMP ('waterfront-dev-' + [guid]::NewGuid().ToString('N') + '.sqlite'))
php bin/club.php migrate
php -S 127.0.0.1:8098 -t public
```

Local transactional email is captured outside the public directory under `var/` (or an isolated `WATERFRONT_CAPTURE_DIR`). Use disposable test addresses only. A user must confirm their email before `php bin/club.php grant admin <verified-club-email>` or `grant staff` can elevate them. Use `php bin/club.php assign <experience-id> <verified-staff-email>` to restrict staff to an event. Keep these commands inside the relevant environment.

Run `php tests/club.php` for isolated DB scenarios and `node tests/http.mjs` for an automatically launched loopback HTTP fixture, including a private multipart photo upload. In `mobile/`, run `npm ci`, `npm test`, `npx expo install --check`, and each platform's export command. Metro exports and debug builds are **not** production IPA/AAB files. An Android emulator uses the host alias or an explicit `adb reverse` rather than the computer's loopback address. Native distribution testers should use a trusted HTTPS staging URL in `EXPO_PUBLIC_WATERFRONT_URL`; no credentials go in an `EXPO_PUBLIC_*` variable.

For EAS from `mobile/`, set `EAS_NO_VCS=1` and `EAS_PROJECT_ROOT` to the absolute `mobile/` path. The local `.easignore` allows only app code, package metadata and assets, so no unrelated server files, environment files or native scratch builds are uploaded. Use `preview` for an internal Android APK, `ios-simulator` for an unsigned iOS simulator build, and `production` only once store signing, review metadata and physical-device QA are ready.

## VNV integration boundary

The existing VNV commerce ticket confirmation expects a VNV login and selected tickets in the checkout browser session. Do not use this endpoint as if it were a guest service API. The legacy Break Club also implements a separate Stripe checkout with its own registration and pricing rules; those are references, not an existing integration contract for the new club.

Before enabling paid admissions, implement a narrowly scoped VNV adapter for configured VNV event IDs. Exchange only short-lived checkout references server-to-server. The adapter must verify the financial provider event, write ticket/attendance events to a durable outbox, and let Waterfront consume canonical payment/ticket states idempotently. Authenticate both server sides; correlate each ticket to a mapped event and reservation, not to an email-only guess or checkout-return query. Test out-of-order delivery, replay, duplicate purchases, partial/full refunds and revoked tickets in a sandbox, and rehearse a recovery/reconciliation run. Avoid schema dependencies on the VNV database and changes to existing live checkout.

## Release gates and rollback

1. Stage under a trusted HTTPS host. Use the dedicated Waterfront MySQL database and least-privilege credentials. Set private environment explicitly; only this service's `public/` belongs in the web document root. Verify both bearer-header paths through the hosting stack and configure expired-token/rate pruning, monitored email, backup/restore, log redaction and limited administrative access. A production database exists; end-to-end SMTP delivery still requires separate verification.
2. Before any switch, finish the paid VNV ticket bridge, QR ticket display, push and the remaining profile/admin details. Verify accessibility on devices, content accuracy and consent/privacy copy. Keep `WATERFRONT_COMMUNITY_ENABLED=0` until the moderation owner, backups and response process are verified on the staging deployment. Run the idempotent schema migration even if the gallery is disabled. Keep the approved existing public landing at its current root until the transition for existing applicants is agreed. Do not copy their accounts automatically. Neither public forums nor an attendee-follow graph are launch requirements.
3. Deploy code through the established Git workflow, not FTP. A staging alias may point separately to `waterfront-platform/public`; the eventual app URL must match `EXPO_PUBLIC_WATERFRONT_URL`. Rollback: unmount the new service or remove the new landing links and return to the previous web release. Keep the dedicated DB/private backups intact; do not roll back by wiping tables or changing VNV authentication.
4. Keep the app store listings separate and under the existing VNV Events accounts. Confirm seller identity and package/signing availability in each console. Produce store-signed IPA/AAB, test on devices against HTTPS staging, prepare actual screenshots and reviewer access, and complete disclosures against the final feature set. Describe photographs as user-generated content and disclose the applicable account, profile, reservation and photo data; do not reuse the existing VNV app's answers. The in-app and web deletion routes must reach the live standalone account system. Do not submit a demo that leads to missing or unfinished services.

Policy references: [Apple App Review Guidelines](https://developer.apple.com/app-store/review/guidelines/) and [Google Play account deletion](https://support.google.com/googleplay/android-developer/answer/13327111).

## cPanel: Waterfront member sign-in and dashboard

The existing public landing stays at `/`. After the standard VNV `main` deploy, `/login/` and `/dashboard/` are stable aliases. They use existing VNV member access until the standalone portal is promoted. The independent portal itself is served at `/club/` and `/club/api.php`; only a small set of public entry files lives under `public/waterfront`. Do not add a second vhost or move the existing media, `.htaccess` or PHP settings. The standalone source, credentials, dependencies and uploads must remain above the document root.

1. In cPanel Terminal, verify the server path, branch, current commit and diff against `origin/main`. From `/home/ophyra/public_html/vnvevents.com` use the normal `git pull --ff-only origin main`; do not overwrite hosting-specific files. Use the subdomain's production PHP 8.2+ for CLI and web with `pdo_mysql`, `gd` and `fileinfo`.
2. Create a dedicated MySQL database and user through the authorized hosting workflow. Inside `waterfront-platform/`, install dependencies with `composer install --no-dev --no-interaction` and set a private `.env` based on `.env.example`. Use `WATERFRONT_ENV=production`, `WATERFRONT_URL=https://waterfront.vnvevents.com/club`, the dedicated DB and TLS SMTP credentials. Do not substitute VNV's existing database or copy its application records. Keep editorial and community flags off until their content and moderation are approved.
3. Run `php bin/club.php migrate`. Confirm `/club/api.php?action=home` returns JSON 200, `/club/index.php?view=login` displays the login form, and private source and configuration are not retrievable over HTTP. Test delivered verification/reset emails, registration, sign-in and dashboard with a controlled account; confirm access stays pending until review. Grant the admin role only to the authorized verified Waterfront account. Rehearse retention and backups before promoting. The existing VNV panel and approval records are still available to returning users; they are not implicitly Waterfront accounts.
4. Only after verification and an agreed path for existing members, create the empty file `waterfront-platform/var/portal-ready` from the checkout root. `/login/` and `/dashboard/` will then redirect into `/club/`. To roll back the links, remove that marker without changing the old site or deleting the dedicated DB. Keep the marker, `.env` and database backups out of Git.

Level 1 can initialize SMTP encryption storage from **Settings → SMTP Providers** when no provider exists. This creates `waterfront-platform/var/smtp-settings.key` outside the web root with restricted permissions. Include that file in the private backup together with the Waterfront database: losing it makes saved SMTP credentials unreadable. If an existing provider was encrypted with `WATERFRONT_SMTP_SETTINGS_KEY`, retain that original environment key instead; the screen will not silently rotate it. SMTP activation still requires a successful test message and inbox confirmation.

From `waterfront-platform/`, `node tests/http.mjs --mounted` exercises the actual cPanel entry files, access aliases before cutover, namespaced cookies, web sign-in through dashboard, email link paths and bearer-protected API requests. The test uses only a disposable SQLite database on loopback.

### Public website interest inbox

The public home offers a join invitation once per tab, followed by the Express interest dialog using VNV's shared request progress and reCAPTCHA integration. It confirms coverage in Broward, Miami-Dade, or Palm Beach County by address, city or ZIP. Autocomplete uses local city options and the existing Google Places credentials; neither the exact address nor household coordinates are stored. A verified request is recorded in `club_website_requests` independently of account creation, membership or orders. “Send & sign up” and “Send & sign in” save the same request and redirect to the existing authentication pages. Only Waterfront Level 1 can see or manage the inbox. Existing verified-link applications and membership requests remain where they were.

For the initial inbox deployment, run the additive `php waterfront-platform/bin/club.php migrate`. Confirm the public VNV reCAPTCHA key accepts Waterfront and the configured server Maps key supports Geocoding and Places autocomplete. The built-in city options work without Google. The map shows the area or a known city center, not a visitor's address. Roll back code via Git if needed; keep the request table so no submissions are lost.

Run `node tests/website-interest.mjs` from `waterfront-platform/` for the real public wizard, router and SQLite persistence on loopback, with a fixture CAPTCHA service. Use `node tests/http.mjs --mounted --browser` for the authenticated queue, status transitions, and role restrictions.

### Founding memberships and annual billing

Deploy with Git and run `php waterfront-platform/bin/club.php migrate` to add the pricing and onboarding tables. The migration seeds $290 annual member pricing and the $101.50 first-year founding rate. It preserves registrations created through January 15, 2027 Eastern and leaves the online gate closed, the precise opening time unset and sponsor pricing blank. Registered founding prices are snapshotted; changing settings affects new eligible registrations, not previous registrations or authorized amounts.

Level 1 configures prices and the Eastern opening time under **Settings → Membership Pricing & Payments**. Approve the application to put a fixed annual charge in its owner's account; no order estimate or document is required for this flow. Approve organizations in Sponsor profiles first and review a vendor's first experience, monthly commitment and preferred pricing. Payment remains unavailable until the Level 1 switch, the scheduled time and the already-existing live Stripe provider, webhook and private server gate are all ready. The member starts hosted checkout from their own account. The existing payment ledger records verification and Level 1 separately activates the term. No public checkout, automatic renewal or card storage is introduced. Closing checkout stops new redirects; a checkout already open at Stripe can still complete.

Test with `php tests/annual-billing.php` and the mounted HTTP suite. After deploy, run the production smoke with `--web-only --annual` to confirm the Level 1 settings, public founding offer and signup choices without creating a real applicant or charge.

To enroll a new authorized Waterfront operator from the hosting terminal, run `php bin/club.php invite-admin operator@example.org "Operator Name"`. A pending Level 1 account has no working password or permissions until its holder sets a password with the one-hour activation link. Renewal invalidates the earlier invitation and is allowed only while the same administrator is pending. Do not send passwords or activation links in chat, grant roles from VNV's database, or use the command to overwrite an existing account.

## Complimentary membership and tickets (no payment setup)

- Level 1 can approve a verified applicant in **Users → Members → Grant complimentary membership**. Select the member, a valid-through date, and add an internal reason. The member sees the resulting access and dates in their private profile.
- On the web, **Membership requests** also lists verified applicants and renewal requests. Level 5 can request renewal in **Profile → Club access** without checkout; Level 4 can review the queue, but Level 1 grants access. Granting a valid member renewal preserves the current term, starts the next term at its expiry, and marks the open request completed.
- For a sponsor, Level 1 first approves their profile in **Sponsors**, then grants complimentary sponsor access. A sponsor profile alone does not grant privileges. Suspended users cannot receive new terms until restored.
- In **Experiences**, save your custom ticket tiers and allocations on a draft, then select **Publish for manual admissions**. Level 1 assigns a complimentary ticket to an eligible member from the published event. Both the tier and total attendance limits apply. Confirmed tickets appear in **My Events** and in the assigned team's check-in roster.
- These actions do not create a payment or start checkout. Apply the normal additive database migration before deploying endpoints that use the new tables.

## Private area architecture

Waterfront reuses VNV Events' AdminKit `template/css/app.css`, `assets/css/vnv-panel.css` and the same wrapper/sidebar/navbar/content/footer ordering. `src/panel-layout.php` is the thin Waterfront adapter: it receives the authenticated Waterfront role and uses only Waterfront links, cookies and data. Do not extend the commercial Twig template directly: its menus, session helpers, tracking and notification endpoints assume the VNV business application. The public landing and media are unchanged. A sparse development checkout needs `public/template/css` and `public/assets/css`, as well as `waterfront-platform`.

- Level 1: Overview metrics, verified-member search and approvals, event drafts/publication, complimentary invitations, reservations/check-in, and moderation when enabled.
- Level 4: Assigned events and their rosters; no member directory or administration controls.
- Level 5: Home and upcoming plans, Discover, My Events, Memories when enabled, notifications and profile settings. The app keeps the VNV-style native drawer and bottom destinations with its independent session.
- Password setup and recovery accept a minimum of eight characters while rejecting numeric-only and common passwords. The visibility control never submits the form. No existing password was changed by this release.

### VNV identity contract in the independent database

- `php bin/club.php migrate` adds the `users` read model to the dedicated Waterfront database. It exposes familiar VNV identity columns (`id`, `name`, `email`, `password`, `level`, `is_active`), retaining the existing IDs and projecting Level 1/4/5 from the respective club roles. `club_users` remains the physical write table; renaming it is not required and its reservation, staff, gallery, and audit foreign keys remain intact.
- Login, member registration, password reset and administrator activation reuse the original `App\Services\HashService` (bcrypt). Existing Waterfront hashes remain valid. The password column is never returned in API profiles or selected for authenticated sessions. A verified member pending event access keeps the same limited dashboard; suspension still revokes access. Do not reuse the VNV browser session or point the club adapter at the VNV database.
- The view is installed additively; before migration the adapter reads the same projection from `club_users` so code can be rolled out first. A code rollback to the preceding release does not require removing the view. Aliases `/login/` and `/dashboard/` continue to use the Waterfront login, password recovery, and signed-in panel.
