# Waterfront architecture reuse — 2026-12-05

This checklist distinguishes implemented reuse from requirements that are still open. Waterfront keeps its own database, authentication session, API and Expo identifiers; this work does not merge those with VNV Events or Victoria Venezuela.

| Source inspected | Waterfront implementation | Status and reason |
| --- | --- | --- |
| VNV web `src/views/templates/base.admin.twig`, `layout/sidebarLayout.html.twig`, `layout/headerLayout.html.twig` | `src/panel-layout.php`, `public/panel.css`, VNV AdminKit assets served by `public/assets.php` | Adapted wrapper/sidebar/header/content/footer and role-based links for the standalone PHP portal. Directly bootstrapping commercial Twig would also bring in VNV tenants, sessions and routes. |
| VNV mobile `src/navigation/navigators/PanelNavigator.js` and `src/Layouts/Panel/DrawerAction/index.js` | `mobile/App.js` (`Drawer.Navigator`, `ClubDrawer`) | Adapted grouped, role-scoped drawer. Level 1, 4 and 5 only see their authorized destinations. |
| VNV mobile `src/Layouts/Panel/BottomAction/BottomActions.js` | `mobile/App.js` (`ClubBottomActions`) | Adapted persistent icon/label bar, with the Waterfront destinations and safe-area spacing. |
| VNV mobile `src/Root.js` and `src/components/IntroVideo/IntroVideo.js`; Victoria mobile `App.js` | `mobile/App.js` (`IntroScreen`, session restoration and guest stack) | Adapted intro lifecycle, skip/failsafe and authenticated bypass. The approved Waterfront film is bundled as a 7.2-second, silent 540p clip with a bundled still fallback. No unrelated slideshow. |
| VNV mobile login navigation and secure session handling | `mobile/App.js`, `mobile/src/client.mjs` | Same guest/authenticated navigation separation; Waterfront uses its own API and SecureStore token. VNV login cookies or account hashes are not reused across tenants. |

## Verified in this iteration

- Web: Level 1, 4 and 5 navigation checked in desktop, tablet and 390 px mobile browser. Drawer opens inside the viewport, closes by button and Escape, and has no browser page errors. The responsive fix overrides AdminKit's inherited negative sidebar margin.
- Native Android emulator: the Level 1 drawer opens, and Experiences, Members, Check-in and Profile screens respond from navigation. System-bar contrast was corrected. A 25-second emulator recording showed the bundled film rendering and then transitioning to Sign In; a static poster remains visible until its first frame. This is development-emulator evidence, not physical-device or store evidence.
- Automated after the partner-directory checkpoint (`ce8e155e`): 133 PHP checks, the isolated and mounted HTTP suites, eight native unit tests, `npx expo install --check`, and Android/iOS JavaScript exports pass. These exports only check JavaScript bundles; they are not new IPA/AAB builds or store uploads. `composer audit` reported no advisories. `npm audit --omit=dev --audit-level=high` exited successfully but reported three low-severity transitive `minimatch` advisories.

## Build and deployment provenance

- Expo shows store-distribution iOS build `8f02d7ab-6513-46d0-83a1-ae7a6185eaf3` and Android build `aa4e236b-4950-4ea0-b23f-2ce1c7cb61d5` finished on December 5. Both started before the later branch checkpoints for connections, county controls and Preferred Partners. They therefore do **not** contain the complete current branch, and neither is proof of TestFlight/Play publication.
- The live `/club/api.php?action=home` and login page returned HTTP 200 on December 5. The anonymous API response intentionally omits member-only partner data, so it cannot establish whether this checkpoint was deployed. A deployment revision and authenticated member smoke are still needed. No production schema migration, media upload or payment action was performed in this iteration.

## Still open before a production/store release

- The current independent backend supports free RSVP, invitations, staff check-in, county-based membership capacity/referrals, a member-only Preferred Partners directory and Level 1 editorial controls, moderated private galleries and opt-in private connections limited to checked-in attendees of the same completed event. Connections have no public directory or chat and are disabled with the rest of the community module in production by default. Preferred Partners has no seeded businesses or direct image upload. It does **not** yet implement sponsors, Partnership Manager, paid VNV ticket synchronization, QR tickets, Cloudinary reuse for upload, push or the proposed $89 founding event workflow. Do not present them as shipped.
- The earlier January 14/Saint Patrick Palace/$89 proposal is not a confirmed production event. Following the owner's clarification, the HTTP suite now models a disposable launch-brunch test on a Wednesday in January, 10:00 AM–1:00 PM Eastern (January 13, 2027 at the current date). It uses an unconfirmed local QA venue and no price or charge. The fixture is published only inside the disposable test database to verify RSVP and check-in; no public event was created.
- The Android and iOS navigation changes need physical-device QA, accessibility review, production API checks, store metadata/privacy review and signed builds before submission. No TestFlight or Play release is implied by a successful local export.
- The standalone portal and approved root landing have different release paths. Do not replace the live landing or migrate live accounts merely to publish navigation changes.

Rollback of this refactor is a code rollback of the Waterfront branch. Its database schema and existing records were not changed by the navigation work.
