# VNV Events working rules

## Git first

Before editing a checkout with an upstream, run `git pull --ff-only`. If local work prevents the pull, preserve it and use a separate worktree based on the updated upstream. Report the branch that received changes.

## Catalog and public Store

For work on `vnvevents.com`, run `php bin/console vnv:catalog:check` at the start of the task in an environment that can reach the production VNV database. Report failed or unverifiable rules at the start of the response. Do not repair unrelated findings without a request. `--offline` is only a partial, local-source check; it does not verify HTTP status or current public sitemaps. `--all` prints every affected product/URL. The command is read-only.

The site has four layers: division (`/services/*`), subpillar, service landing, and product (`/product/*`). `/store-categories/` is the complete product catalog, grouped under the four divisions and subpillars. Gourmet To Go is the only direct-purchase store; its products also belong in the complete catalog.

Audit all twelve requirements:

1. Every published VNV Store product appears in the complete catalog under its division and subpillar. Gourmet To Go items say `Order online` and link to checkout.
2. No catalog card appears without a published product.
3. Each product has exactly one division and subpillar: Gourmet & Hospitality, Visual Experiences, Entertainment & Media, or Planning & Coordination.
4. Product names are short, without price or SEO copy.
5. Use traceable real product photographs; report logos, AI renders, missing images, and unverified provenance.
6. Show a base price or priced options; otherwise say `Request a quote`.
7. Product titles follow `[Name] — Menu, Options & Pricing | VNV Events`.
8. Where a service landing exists, link product to landing with `See the full experience →` and landing to product with `View options & pricing →`.
9. Planning, coordination, and production prices come from the Store-backed shared source, not page literals.
10. Landing prices equal the corresponding published product base prices; add-ons do not set the base `From` price.
11. Every sitemap URL returns HTTP 200 and a nonexistent URL returns HTTP 404.
12. New landings appear in `sitemap-pages.xml` and new products in `sitemap-store.xml`.

Before changing a price, creating or unpublishing a product, or changing a URL, show the proposed diff to Jonathan and obtain his direction. Do not write customer-facing copy without copy he has supplied; report what is missing. Do not mark a rule green when its data source was unavailable.
