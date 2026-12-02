# VNV Events commercial audit and 2027 restructuring

December 2, 2026 ? Internal implementation report

## Public site audit

The pre-release crawl followed the sitemap index and checked 636 unique public URLs. All resolved to HTTP 200 and none displayed the site's error heading. The crawl covered 44 site pages, 148 blog posts, 376 location pages and 68 store entries. It checked redirects, headings, metadata, canonical URLs and JSON-LD syntax. It did not judge every city's copy, every photograph or the editorial accuracy of every article.

| Area | Findings and implementation |
| --- | --- |
| Home | The positioning is ?One Team. Endless Experiences.? The existing hero video and header remain. Four photographic service cards lead to the catalog. The food links distinguish staffed catering, corporate boxed meals and Gourmet To Go. Cause on Cue points to the program while its application window is closed. |
| Services | Desktop and mobile navigation use the same directory as the catalog. The separate Productions navigation retains its current sections. Public links cover live food, staffing, d?cor, photo sets, branding, lighting, AV, DJ, photography and video, podcast production, planning and the existing production offers. |
| Store | The service directory gives each division links to relevant offers and existing category prices. Event product pages have VNV Events branding. Food pages and their checkout retain Gourmet To Go. Three new services use the existing request workflow. |
| Locations | Built-in, growth and legacy CMS location views share the four service cards. Canonical URLs consistently point to the existing slash-terminated location path where applicable. Existing location copy and addresses were preserved. |
| Productions and partnerships | Full production, corporate, sponsorship, Cause on Cue and original production pages retain their existing visual treatments and roles. The new routes link to these offers where appropriate. Cause on Cue submission policy is unchanged. |
| Podcast and blog | The podcast and blog entry routes and every sitemap-listed blog entry responded. The editorial content, publishing tools and existing packages were preserved. Podcast studio and production are reachable via Entertainment & Media. |
| Metadata | Moved the home title and description into the shared page metadata. Set distinct landing titles, descriptions, canonicals and social metadata for the new offers. 63 pre-release location canonical differences were slash formatting. The store had 39 canonical differences including formatting and five redirects linked to older Gourmet categories. The five legacy redirects now lead to a valid To Go section and are omitted from the sitemap. Product pages use their established non-slash canonical. |

## Commercial structure

| Division | Customer paths |
| --- | --- |
| Gourmet & Hospitality | Full-service catering, live stations, corporate boxed meals, bar, event staff and Gourmet To Go. |
| Visual Experiences | D?cor and floral design, immersive photo rooms, scenic sets, printing, LED, special effects, staging and dance floors. |
| Entertainment & Media | DJ, karaoke, audio and streaming, photography, video, photo booths and podcast studio. |
| Event Production | Planning, full production, corporate, fundraising, brand activations and infrastructure. |

The [complete catalog mapping](VNV_COMMERCIAL_CATALOG_AUDIT_2027.md) records 87 existing VNV products from the local snapshot, including inactive and draft entries. It lists legacy category, proposed division, price, minimum, inventory, active variants, purchase mode and photo status. Categories used by other storefronts, historical records, existing prices and stock were excluded from the migration. Products flagged for review in the mapping require an owner decision before bulk reclassification.

### New service landings and products

| Service | Commercial terms and integration |
| --- | --- |
| [Artisan Burger Station](https://vnvevents.com/artisan-burger-station-south-florida/) | From $19 per person. Quote-only catalog product in Catering Services. Availability, staffing, menu and minimum are confirmed before booking. |
| [Corporate Boxed Meals](https://vnvevents.com/corporate-boxed-meals-south-florida/) | From $13.50 per person. Quote-only delivery product in Catering Services. Menu, scale, schedule and delivery are confirmed before booking. The published track record describes the approximately 200-person diplomatic institution service without identifying the client. |
| [Immersive Event Experiences](https://vnvevents.com/immersive-event-experiences/) | Photo rooms from $1,000. Quote-only product linked to D?cor. Other scenic sets, stage equipment, floor wraps, digital displays and special effects require project-specific availability and pricing. |
| [Salad Station](https://vnvevents.com/salad-station-catering-south-florida/) | Existing catalog product and pricing, with a new dedicated landing and links to the current menu and minimum. |
| [Dessert Station](https://vnvevents.com/dessert-station-catering-south-florida/) | Existing catalog product and pricing, with a new dedicated landing and related crepes and To Go links. |

[Live Food Stations](https://vnvevents.com/catering-stations-south-florida/) now groups the individual stations and quote paths. [Gourmet To Go](https://vnvevents.com/gourmet-to-go) renders appetizer box sizes, pieces, guest range and current variant prices from the catalog. Only the existing eligible appetizer and dessert products enter direct To Go checkout.

## Visual assets and supplier research

- Reused the original live pasta service and dessert photography, plus existing d?cor, wedding photography and stage production images. The three new WebP thumbnails are optimized crops of existing assets. The existing trade-show concept image is labeled illustrative on the immersive page.
- No additional food imagery or substitute DJ portraits were produced. Real on-site burger and boxed meal photography remains a production dependency. The six immersive concepts still need dedicated visuals. Existing visual examples and their captions were preserved.
- Modular LED entrance shapes can be sourced locally. Establish lane width, installed dimensions, power, anchoring, vendor labor, insurance and teardown before offering a date. [Special Memories Florida](https://specialmemoriesfl.com/producto/led-tunnel-experience/)
- Check local printed SEG fabric, backlit displays and transport cases for exhibit and scenic walls. Ask whether a listing includes framing, print, lighting and case since these affect comparisons. [Graphink exhibit catalog](https://graphink.com/product-category/displays/trade-show-booths/) [Custom Tent Co modular displays](https://www.customtentco.com/trade-show-booths/seg-modular-displays)
- The Astera Titan 1m rental is a reference for pixel tubes with DMX capability. Confirm the power/data kit, mounting, restrictions and crew. Compare local LED walls, truss, decks and on-site support against the site plan. [Main Light Titan Tube](https://www.mainlight.com/rentals/astera-titan-tube-1m) [Blask Live Event Solutions](https://blaskus.com/)
- Amazon blocked automated catalog access in this review. Inflatable entrances, reflective balls and enclosed photo booths need a separately verified quote including safety, inflation, power, transport and setup. No supplier quote was represented as a VNV price. No orders were placed.
- The public divisions can also organize Instagram highlights as Gourmet, Visual, Entertainment and Production. No social accounts were modified.

## Orders, checkout and operations

Gourmet To Go continues to use Store Orders, the public cart and the existing kitchen and delivery settings. The checkout and delivery service already handle notice periods, delivery windows, zone eligibility and fees. Level 1 Store Orders already displays delivery assignments, editable delivery instructions and time, and authorized fee adjustments with an audit record. Its UI and repository are distinct from the older Event Orders creation form.

Corporate Boxed Meals is a staffed quote flow in this release. The old Event Orders form is built around event services, contract and start/end times. The manual order creation workflow with an explicit Gourmet To Go or Corporate Boxed Meals type, required arrival time and delivery fee carried through to a generated invoice was not shipped. Testing that path requires an isolated order fixture and checks of each invoice, taxes, totals, fee overrides and dispatch states. No payment, invoice or dispatch logic was changed by the public release. No live checkout or fees were charged during QA.

## QA and release

- Verified desktop and mobile navigation, all four links, one homepage heading, named quote selection, variant display and horizontal layout in a local browser. Verified new public landings, store, cart, podcast, blog and a legacy CMS location route locally.
- Passed the Gourmet landing, commercial Twig, store sitemap, SEO, archived orders and proposal UI/public link checks. Updated the SEO fixture to match the already-published Mommy & Daddy Break Club title. The club page itself is unchanged.
- Executed the actual catalog migration CLI twice against an isolated copy of the VNV catalog. Each of three additions appeared once with its correct price and category. Existing prices, stock and status were unchanged.
- Production verification and Search Console submissions are recorded in the release handoff after the cPanel update. Google uses the sitemap to find many URLs and offers separate recrawl requests for individual pages. [Google Search Central](https://developers.google.com/search/docs/crawling-indexing/ask-google-to-recrawl)

## Future work already identified

Prioritize manual order-to-invoice acceptance checks and photography before treating the new food programs as online checkout products. Review editorial depth for the locations and older store entries separately from the response and metadata audit. Confirm partner stock and realistic installation capacity before replacing availability requests with bookable inventory.
