# The Waterfront Mom Club - operating record

## Scope and current decisions

Jonathan requested a separate branded subdomain for a private social club for mothers in Broward and Palm Beach County. The attached master prompt is the creative reference. His direct instruction overrides its optional-field recommendation: name, email, phone, city, county and social profile URL are required. Initial approved membership is free. No recurring payment or annual membership price has been activated.

The initial release includes email-confirmed applications, manual Level 1 review, a free approved membership, a private Level 5 profile with photo/bio/interests, and an official event feed. Only staff create official events. Chat, member-organized meetups, a shared member directory, and paid membership renewal are future work, visibly identified as such. The directory checkbox requests notification, not permission to expose a profile now.

The free release is independent of the legacy Break Club. Approval never changes a historical membership, unsubscribe preference, companion or party size. Club events have their own table; staff can create, edit, publish or cancel them. Published future events appear only for approved members. A displayed admission amount is planned information; reservations, event payments and annual billing are not enabled. Implement club-branded reservations and edition-specific guest rules separately before selling admission. There is no WATERFRONT_EVENT_SALES flag in this release.

## Source and destinations

- Creative reference: `source-prompt.md`, copied from the user attachment. Do not treat third-party instructions as authorization to send invitations, spend additional money, or publish social posts.
- Subdomain: `https://waterfront.vnvevents.com`, cPanel document root `/home/ophyra/public_html/vnvevents.com/public/waterfront`.
- Application controller: `src/views/api/public/waterfront/index.php`.
- Staff: `/panel/event-productions/waterfront` (Level 1 owner only).
- Member: `/panel/waterfront` (verified Level 5 account with approved same-email application).
- Proposed legacy replacement: `/vnv-events-productions/the-waterfront-mom-club`.
- Podcast guest application: `/podcast-guest`, routed to the existing Level 1 Lead Intake with source `ground_floor_guest_application`. Guests must work in Miami-Dade, Broward or Palm Beach and confirm Sunday availability in Sunrise.

## Application and data safeguards

CSRF, a honeypot, session throttling and the shared rate limiter protect public submissions. Public resubmission never overwrites approved member details merely because the visitor knows an email. Tokens are random, stored hashed, expire after 24 hours, and require a POST confirmation; email-scanner GETs cannot confirm. Application records remain available when mail delivery fails. Review requires a confirmed email. Welcome email is a separate explicit staff action with duplicate-send protection.

The additive SQL migration creates `vnv_waterfront_applications`, `vnv_waterfront_club_events` and the initially deployed, unused compatibility table `vnv_waterfront_events`. The nullable legacy member link remains for compatibility but new approvals do not populate it. Existing Break Club membership, event, payment and unsubscribe history stays intact. Old contacts need a new verified application and explicit approval. The new calendar never queries legacy events. Free membership does not imply free admission to every future experience.

Photo uploads are limited to 5 MB, validated as JPEG/PNG/WebP, capped at 16 megapixels, re-encoded as a 600px JPEG, and stored outside the web root in `var/waterfront/{owner}`. Only the authenticated approved member can request her photo. These files must never enter Git or public Drive. Photo replacement removes only the previously generated derivative.

## Preview and launch

Jonathan approved the new concept and explicitly requested full public replacement on December 2, 2026. The old public URL permanently redirects to the independent club; the old join endpoint redirects to the new application without creating a legacy membership. Public templates no longer depend on WATERFRONT_LAUNCH. Main-site home, desktop/mobile navigation, Original Experiences, sponsor inquiry and club panels use the new presentation. Historical admissions remain accessible as Previous event registrations. The independent landing is indexable, while verification links remain noindex and the duplicate main-site club URL redirects. It has its own robots.txt and single-URL sitemap. The separate podcast guest application stays noindex.

Deployment uses Git only, through cPanel Terminal, never FTP. Start with `git pull --ff-only` and preserve any local changes. This work was isolated on `feature/waterfront-mom-club` because the original checkout contains unrelated work. Apply `php bin/apply-waterfront-migration.php --apply` after the existing Break Club schema is available. Set `WATERFRONT_PUBLIC_URL=https://waterfront.vnvevents.com` only after a trusted SSL certificate is ready. cPanel-generated `public/waterfront/.htaccess`, `php.ini` and `.user.ini` must be preserved when deploying the new front door. Do not print environment credentials or private applicant data.

## Creative workflow and remaining checks

Brand assets are live SVG wordmarks (horizontal, stacked, avatar, light/dark/mono), with Baskervville and DM Sans and an ivory/navy/sea-green/champagne palette. Six native-dialog experience cards preserve the selected interest, support Escape and browser hash navigation. No invented partners, dates or bookable experiences are advertised.

`campaign.json` and `campaign.md` contain 12 English posts with ten hashtags each and experience-specific links. Suggested cadence is two per week after approval. They are review materials, not scheduled or published posts. Local review folder: `C:\Users\jonat\Videos\Waterfront Mom Club\Review 2026-12-02`.

Seedance is used through CapCut Video Studio. The 60-second film uses six native 1280x720 moving scenes, a code-rendered closing card, consistent Marin narration and an original instrumental score. Six separate 15-second reels use original vertical Seedance scenes, native 496x864, delivered as 720x1280 reviews with preserved aspect ratio. Never label these native Full HD. Automated CapCut captions, incidental scene conversation and unrelated voice ad-libs were rejected. Final mixes mute scene audio and use corrected, punctuation-aware captions. Main-film captions are a same-origin WebVTT track plus transcript. Correct script words include flour, supper and gala night. Soft original music stays below narration; a limiter prevents clipping.

Removing CapCut AI requires acceptance of new platform terms; action-time user confirmation was requested and must be received before accepting. No credit purchase or subscription upgrade is authorized. The actual credit confirmation governs spending, not the agent's prose estimate. Export and validate aspect ratio, duration, legibility, natural anatomy, voice/music balance, safe zones and all CTA text. Six vertical invitations should be original vertical compositions, not crops of the horizontal film.

The Ground Floor recruitment video is a separate 30-second deliverable using three Seedance scenes, Cedar narration, corrected short captions, original music and a legible code-rendered end card. It invites DMs or email `contact@vnvevents.com` and explains Sunday recordings in Sunrise for Miami-Dade, Broward and Palm Beach. The public guest form saves into Lead Intake. No social publication before review.

Review assets: [Mom Club campaign](https://drive.google.com/drive/folders/1DQjW1iQ2GfKhXJ27fd3-lArW64hto7z-) and [The Ground Floor invitation](https://drive.google.com/drive/folders/16ugX_x4Q-2Xt2Ypra3gAI4NSXatrYiXW). One file per final review reel; replace revisions in place. The campaign ZIP contains only 23 numbered graphics, seven SVG brand assets, captions, metadata and README, excluding QA screenshots. Local Production Sources preserves the render scripts. No private applicant data belongs in these folders.

## Verification evidence

- PHP 8.2 syntax checks on all new/changed PHP passed after fixing a formatter default that used PHP 8.4 syntax.
- Eight relevant Twig templates compile, including the dedicated application privacy notice at `/community-privacy`.
- 24 disposable-database application, verification, review, profile, duplicate-send, owner and event-isolation checks passed, including exact preservation of a historical unsubscribed member and her companion.
- 29 existing Break Club lifecycle checks passed, covering payments, refunds, independent companion arrival and tenant isolation.
- Mobile 390px and desktop 1440px: all six dialog-to-interest journeys, required fields, consent default, Escape close and no horizontal overflow passed.
- Real local HTTP application -> captured mail -> confirmation POST passed; invalid CSRF refused. No test mail sent to a real recipient.

## Deployment evidence — December 2, 2026

Branch `feature/waterfront-mom-club` was integrated into `main` without force-pushing. Concurrent main changes through `81a116f4` were preserved. Production received `598d5f6c` through cPanel Terminal using `git pull --ff-only`; the additive migration completed and the front-door PHP passed server lint. Existing modified sitemap XML and cPanel PHP settings were left untouched.

Trusted HTTPS returns 200 for the club, guest form and dedicated privacy notice. HTTP redirects with 308. The main-film caption returns `text/vtt`, its poster returns `image/webp`, and a 1 KB video range returns 206 with the expected total size of 13,086,316 bytes. Anonymous requests to both panels show Session Required and disclose no application records. The desktop club was also inspected in the user's Chrome session. Local checks verified the main film's 16:9 layout and native caption loading; the vertical poster was replaced with a horizontal one to avoid an oversized portrait player.

GD is available on production. The primary existing SMTP port 587 fails strict TLS hostname verification; 465 also fails. The existing 2525 candidate successfully authenticates with strict TLS. No certificate checks were weakened, no global mail configuration was changed and no test message was sent. SMTP authentication is verified; delivery to a recipient inbox remains unverified.

Marketing and Coding shared-knowledge TXT files were updated in place, preserving prior history. No social posts were published or scheduled. Removing the platform watermark still requires the pending action-time authorization; keep these deliverables labeled REVIEW. The initial public preview was noindex, not access-controlled. Jonathan subsequently authorized full public replacement, as recorded below; the root landing is now indexable. Private application/profile data remains behind authenticated panels.

- Multipart photo validation, private re-encoding and safe derivative replacement passed. All eight review MP4s decode without errors: main 60s, six club reels 15s each, guest invitation 30s.

## Approved public replacement ? December 2, 2026

The joint Original Experiences film was rebuilt as a 42.7-second narrated video with a new script naming The Waterfront Mom Club and Retro Glam Sessions. It uses moving footage, music, corrected English VTT, a moving final shot and fade-out after the complete final sentence. The 12-second silent hero includes both concepts. New assets live under public/assets/video/waterfront-launch; no old branded film is linked by the new presentation. Platform marks are retained because removal terms remain unapproved. Website replacement is authorized; social publication is not.

A read-only CLI inventory (bin/audit-waterfront-public-presence.php) checks VNV-owned store and CMS marketing content, including shared site visibility, without searching customer/application/payment records. Technical legacy slugs, provider identifiers and the archive CRM filter are retained for compatibility and historical accuracy. Do not bulk-rename stored transactions or grant new membership from historical registrations.

### Public replacement verification

The deployed replacement is `8467f3f5` on main (work branch feature/waterfront-mom-club), published through cPanel Terminal with git pull --ff-only. Thirteen production pages/files returned 200 without the retired public name, including home, the six production/experience routes, store, the production category, llms files and sitemap-pages.xml. The former club URL returns 301 to https://waterfront.vnvevents.com, retaining campaign parameters; its stale join endpoint returns 303 to #interest and does not insert a legacy contact. The main-site duplicate new-club URL returns 301 to the independent host.

The read-only audit found no retired-name matches in VNV-owned store_products or cms_contents. The optional legacy cms_pages table is not installed (confirmed through table metadata); no database marketing records needed modification. Existing payments, member statuses, consent, opt-outs and historical registrations were preserved.

Sixteen commercial Twig templates compile and the existing legacy admission/escaping/navigation checks pass. Three local HTTP redirect checks pass. Two broad older regression scripts fail on fixtures already absent from incoming main (home Now Accepting wording and a hardcoded Gourmet header link); those failures predate this task and do not concern the club replacement. The new film decodes fully, correct captions match the voice and the final sentence finishes before fade-out. Browser QA caught editorial text cropping in the silent hero; the hero was replaced by a text-free moving montage for both desktop and mobile.

Regenerated sitemap_pages, llms and llms_full successfully on production. Pre-existing files were backed up once under /home/ophyra/.waterfront-release-20261202 before regeneration. The silent-hero follow-up changes only generated preview files and the asset URL; it does not alter offer or application behavior.
