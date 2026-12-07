# VNV service matrix — Block A preview (not published)

Date: December 7, 2026 (America/New_York)
Branch: `feature/vnv-service-matrix-a-ready-20261207`

## Prepared for visual review

- `/brunch-stations-south-florida/` and `/dessert-station-catering-south-florida/` use the shared division design and the exact customer-facing copy supplied for Block A.
- Their price/minimum display reads the published Store product and named base variation at render time. The $3 dessert add-on is excluded from the base display; the Store price record itself is not changed.
- Both pages reuse the existing New Request modal. Dessert selects its existing service key; Brunch opens the general request because its modal pill has no service key.
- Both products gain a reciprocal landing link and product-page-intent title. No product name, product URL, or Store price was edited.
- Local 390 px and 1440 px browser screenshots and a reference Pasta screenshot are under `artifacts/vnv-block-a-preview-20261207/` (not tracked). Local DB credentials were not available, so those screenshots show the safe “Request a quote” fallback rather than live Store pricing.

## Gates before release

- Confirm provenance/permission for the existing real-looking photographs `public/assets/images/service_photos/brunch_tation_lite.webp` and `dessert_station_2_lite.webp`. The catalog checker cannot certify image provenance.
- The published Dessert product has a $3 add-on that the generic minimum-price path may advertise as “From $3.” The prepared branch uses the named $21.77 base variation in affected presentation surfaces. Review this presentation diff before publication; no numeric Store value was changed.
- `candy-cart` remains a separately published product. The requested move to a Dessert add-on is **not** implemented; its FAQ claim must be reconciled with the Store relationship before publication.
- A broader Block A release needs verified real product photographs for Artisan Burger, Salad, Entrées & Sides, Bar & Beverage, Corporate Boxed Meals, Event Staffing, and the three Gourmet To Go box landings. Do not substitute unrelated, stock or AI images.
- The product name/variation/minimum and station inclusion data must be validated against the production Store before release. The local checkout has no production `DATABASE_URL`.
- The separate one-hour station setup brief supersedes an earlier draft on `feature/vnv-stations-setup-copy-20261207`; neither draft was deployed. That rule belongs to the subsequent approved release, with the new brief’s exact short line, landing block, FAQ and agreement clause.

## Checks

- `php tests/vnv_rich_landing_product_test.php` passed.
- `node tests/vnv_rich_landing_browser_test.js` passed at 390 px and 1440 px for Brunch and Dessert; no overflow, broken image or JS error, and New Request opened.
- `php -l src/views/public/pages/product/index.php` and `git diff --check` passed.
- Production `php bin/console vnv:catalog:check` (read-only) found 55 published VNV-visible products and 660 sitemap URLs. Only rules 6 and 12 passed; rules 1–5 and 7–11 have outstanding findings, including six sitemap URLs returning 301. These predate this unpublished branch.
- Local `--offline` remains inconclusive for DB-backed rules because this worktree has no `DATABASE_URL`.

No production deployment, Store write, product creation, URL change, or sitemap regeneration was performed in this Block A preview.
