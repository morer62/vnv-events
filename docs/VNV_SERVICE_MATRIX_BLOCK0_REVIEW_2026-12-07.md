# VNV service matrix — Block 0 release and review

Date: December 7, 2026 (America/New_York)

## Released

- Production `main` was fast-forwarded through `5e7a4230` via the cPanel Git checkout. No database writes or migrations were run.
- Missing public routes now return HTTP 404 instead of displaying a 404 page with HTTP 200.
- Division card destinations, the approved Appetizer card line, the duplicate Live Food Stations photo, and the Entertainment & Media card set were corrected as specified in Block 0.
- The three existing subpillar pages now use an existing page photograph instead of the default logo for `og:image`.
- The server's generated sitemap changes and cPanel-generated Waterfront PHP settings were preserved; none of the incoming release files overlapped them.

## Verification

- PHP contract tests passed locally and on the production server.
- Browser QA passed on all four division pages at 360 px, 390 px and 1440 px, including no horizontal overflow, card destination responses, image loading, canonical metadata and opening/closing the existing New Request modal.
- The three affected subpillar pages and their social images returned HTTP 200.
- `https://vnvevents.com/__vnv_nonexistent_qa_20261207/` returned HTTP 404 after deployment.
- Production `vnv:catalog:check --offline` successfully read **55 published VNV-visible products** both before and after Block 0. The local Windows checkout could not connect because its available DSN points to `localhost` while no MySQL server is listening there; production DB access is working.

## Review queue — not changed in Block 0

The production catalog check still reports failures unrelated to the Block 0 page corrections. Counts below are audit findings, not necessarily distinct products:

- Rule 1: 43 findings, including published products missing from Full catalog and Gourmet To Go cards without direct checkout/“Order online”.
- Rule 2: 3 findings, including synthetic production catalog cards without a matching published product.
- Rule 3: 44 division/subpillar presentation or assignment findings.
- Rule 4: 18 product names needing short-name editorial review.
- Rule 5: 58 photograph-provenance findings; the check cannot certify an image merely because it exists in the website.
- Rules 7–9: product-page title/bridge and production price-source gaps.
- Rule 10: 19 price-alignment findings, including add-ons that the raw minimum-price check may mistake for a base offer. **Do not change Store prices or publish new price claims before reviewing each product and showing the proposed diff.**
- Rule 11 was not fully verified by the offline command: it examined the 660-URL sitemap snapshot but skipped the full HTTP sweep. The Block 0 missing-route check was verified separately by HTTP.

DJ example for price review: published `store_products` row `dj-sound-services-for-events` has `price=0`; active Social & Corporate variation has `price=250`, `promo_price=220` per hour and a three-hour minimum. The public “From $660 for 3 hours” is $220 × 3. Other active variations are $250/hour (three-hour minimum) and $400/hour (four-hour minimum). `VnvCommercialCatalog` still contains a `$750 for 3 hours` fallback; this was **not** changed in Block 0. The audit's raw `$220` comparison does not account for the three-hour minimum.

## Next gate

Block A can be scoped using the now-confirmed production product inventory. Product names, prices, inclusions, minimums and image provenance need individual review before publishing its landings. The prompt requires approval between blocks and before any new publication.
