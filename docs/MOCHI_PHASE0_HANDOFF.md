# Mochi Play · phase 0 handoff

This is a private trial, not a public launch. The child-facing product is distinct from the existing VNV business assistant named Mochi. It reuses the VNV PHP kernel, account/session system, `SiteContext`, repository connection, and panel routing, with a separate `SITE_KEY=mochi`, host and database. No VNV Events or Waterfront production tables are migrated by this branch.

## Available in this branch

- `mochi.jonnys.media/mochi-play`: parent opens a TV-sized play screen and creates child profiles using an authenticated Level 1 session. A tablet/phone can pair with the five-digit code at `/mochi-play?remote=1` without a child login. The code rotates every 60 seconds; three wrong attempts block a source for 10 minutes.
- `/panel/mochi`: the Level 1 parent can edit language, step and sensory settings, pause/resume/end an active session, and download a factual report. The source does not send child profiles, activity, names, or notes to an AI provider.
- Four playable phase-0 models with original generated cover art: bouncing ball, jumping car, color balloons, lane run. The screen and remote share server-authoritative state; attempts and idle periods are recorded for the private report.
- Five pre-generated generic Spanish voice clips with the OpenAI Cedar voice. Only fixed phrases were sent to TTS; no child data was used. Voice is off until the parent activates it on the play screen. The UI is responsible for making it clear that the voice is AI-generated before launch.

Ten-model design inventory (only the first four are implemented): bouncing ball, jumping car, color balloons, lane run, shape collection, picture matching, sound/animal identification, sequence builder, count the stars, and cooperative story choices. The latter six are candidates, not advertised or published games.

## Security and privacy boundaries

- `MochiPlaySite::requireSite()` rejects the wrong tenant or host. Level 1 is bound to the configured owner and an explicitly verified account session.
- Pairing and device tokens are stored as hashes. The tablet token is an HttpOnly, Secure, SameSite=Strict cookie. The public remote cannot enumerate profiles or reports. No microphone, camera, geolocation, third-party analytics, or child data in AI calls.
- Generic art and voice assets were generated offline. The game endpoint reads and writes only the isolated Mochi database. Reports are factual local computations, not behavioral diagnoses.
- This does not establish a provider zero-data-retention agreement. Any AI interpretation of individual play records remains disabled until that status and parental consent are confirmed.

## Verification

`php tests/mochi_pairing_test.php` passed 31 checks on SQLite, including owner isolation, pairing lockout, token hashes, game actions, parent controls, and report isolation. `node tests/mochi_browser_test.js` passed a disposable local browser test covering screen/remote pairing, voice asset delivery, play, and parent pause/resume. Screenshots are generated locally in `artifacts/mochi/` and are not committed.

## Release gates

1. Provision and back up the isolated Mochi database and verify its `SITE_KEY`, host, owner ID, and a unique `MOCHI_PAIRING_SECRET`. Apply `db/20261207_mochi_phase0_pairing.sql` only there.
2. Verify the existing VNV authentication and password recovery routes on the Mochi tenant. Do not substitute a new login system or seed a child login.
3. Complete native Manager and Player variants from the VNV mobile repository, register their Apple/Android app identifiers, and test the native pairing flow against the isolated HTTPS host. Web pairing is not proof of native cookie behavior.
4. Conduct real-device parent/child usability and accessibility QA; check audio content, volume and motion limits, session expiry and error recovery. Obtain permission before any public exposure outside the private test network.
5. Keep individual AI analysis off until the external provider's retention status is documented and the family consent flow is approved.

No production migration, DNS change, public deployment, or App Store submission is included in this branch.
