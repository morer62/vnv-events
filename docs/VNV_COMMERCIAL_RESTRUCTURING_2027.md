# VNV Events commercial audit and 2027 restructuring

Internal implementation report for December 2, 2026

## Public site audit

The pre-release crawl followed the sitemap index and checked 636 unique public URLs. All resolved to HTTP 200 and none displayed the site's error heading. The crawl covered 44 site pages, 148 blog posts, 376 location pages and 68 store entries. It checked redirects, headings, metadata, canonical URLs and JSON-LD syntax. It did not judge every city's copy, every photograph or the editorial accuracy of every article.

| Area | Findings and implementation |
| --- | --- |
| Home | The positioning is **One Team. Endless Experiences.** The existing hero video and header remain. Four photographic service cards lead to the catalog. The food links distinguish staffed catering, corporate boxed meals and Gourmet To Go. Cause on Cue points to the program while its application window is closed. |
| Services | Desktop and mobile navigation use the same directory as the catalog. The separate Productions navigation retains its current sections. Public links cover live food, staffing, décor, photo sets, branding, lighting, AV, DJ, photography and video, podcast production, planning and the existing production offers. |
| Store | The service directory gives each division links to relevant offers and existing category prices. The legacy /store and /store/home addresses redirect to this directory and retain campaign parameters. The cart and checkout keep their established URLs. Event product pages have VNV Events branding. Food pages and their checkout retain Gourmet To Go. Three new services use the existing request workflow. |
| Locations | Built-in, growth and legacy CMS location views share the four service cards. Canonical URLs consistently point to the existing slash-terminated location path where applicable. Existing location copy and addresses were preserved. |
| Productions and partnerships | Full production, corporate, sponsorship, Cause on Cue and original production pages retain their existing visual treatments and roles. The new routes link to these offers where appropriate. Cause on Cue submission policy is unchanged. |
| Podcast and blog | The podcast and blog entry routes and every sitemap-listed blog entry responded. The editorial content, publishing tools and existing packages were preserved. Podcast studio and production are reachable via Entertainment & Media. |
| Metadata | Moved the home title and description into the shared page metadata. Set distinct landing titles, descriptions, canonicals and social metadata for the new offers. 63 pre-release location canonical differences were slash formatting. The store had 39 canonical differences including formatting and five redirects linked to older Gourmet categories. The five legacy redirects now lead to a valid To Go section and are omitted from the sitemap. Product pages use their established non-slash canonical. |

## Commercial structure

| Division | Customer paths |
| --- | --- |
| Gourmet & Hospitality | Full-service catering, live stations, corporate boxed meals, bar, event staff and Gourmet To Go. |
| Visual Experiences | Décor and floral design, immersive photo rooms, scenic sets, printing, LED, special effects, staging and dance floors. |
| Entertainment & Media | DJ, karaoke, audio and streaming, photography, video, photo booths and podcast studio. |
| Event Production | Planning, full production, corporate, fundraising, brand activations and infrastructure. |

The [complete catalog mapping](VNV_COMMERCIAL_CATALOG_AUDIT_2027.md) records 87 existing VNV products from the local snapshot, including inactive and draft entries. It lists legacy category, proposed division, price, minimum, inventory, active variants, purchase mode and photo status. Categories used by other storefronts, historical records, existing prices and stock were excluded from the migration. The mapping proposes a division for every audited record, including legacy products with no database category. Several public quote listings carry a per-person price in their name and a zero structured base price. The attachment provides no replacement price for those records, so they keep the current quote workflow.

### New service landings and products

| Service | Commercial terms and integration |
| --- | --- |
| [Artisan Burger Station](https://vnvevents.com/artisan-burger-station-south-florida/) | From $19 per person. Quote-only catalog product in Catering Services. Availability, staffing, menu and minimum are confirmed before booking. |
| [Corporate Boxed Meals](https://vnvevents.com/corporate-boxed-meals-south-florida/) | From $13.50 per person. Quote-only delivery product in Catering Services. Menu, scale, schedule and delivery are confirmed before booking. The published track record describes the approximately 200-person diplomatic institution service without identifying the client. |
| [Immersive Event Experiences](https://vnvevents.com/immersive-event-experiences/) | Photo rooms from $1,000. Quote-only product linked to Décor. Other scenic sets, stage equipment, floor wraps, digital displays and special effects require project-specific availability and pricing. |
| [Salad Station](https://vnvevents.com/salad-station-catering-south-florida/) | Existing catalog product and pricing, with a new dedicated landing and links to the current menu and minimum. |
| [Dessert Station](https://vnvevents.com/dessert-station-catering-south-florida/) | Existing catalog product and pricing, with a new dedicated landing and related crepes and To Go links. |

[Live Food Stations](https://vnvevents.com/catering-stations-south-florida/) now groups the individual stations and quote paths. [Gourmet To Go](https://vnvevents.com/gourmet-to-go) renders appetizer box sizes, pieces, guest range and current variant prices from the catalog. Only the existing eligible appetizer and dessert products enter direct To Go checkout.

## Visual assets and supplier research

- Reused the original live pasta service and dessert photography, plus existing décor, wedding photography and stage production images. The three new WebP thumbnails are optimized crops of existing assets. The immersive landing now illustrates five attainable setup concepts with optimized WebP assets.
- Real on-site burger and boxed meal photography remains a production dependency. Five new immersive images use the built-in ImageGen tool. The landing labels them as AI-generated concepts. Each concept is separate from the VNV portfolio.
- Modular LED entrance shapes can be sourced locally. Establish lane width, installed dimensions, power, anchoring, vendor labor, insurance and teardown before offering a date. [Special Memories Florida](https://specialmemoriesfl.com/producto/led-tunnel-experience/)
- Check local printed SEG fabric, backlit displays and transport cases for exhibit and scenic walls. Ask whether a listing includes framing, print, lighting and case since these affect comparisons. [Graphink exhibit catalog](https://graphink.com/product-category/displays/trade-show-booths/) [Custom Tent Co modular displays](https://www.customtentco.com/trade-show-booths/seg-modular-displays)
- The Astera Titan 1m rental is a reference for pixel tubes with DMX capability. Confirm the power/data kit, mounting, restrictions and crew. Compare local LED walls, truss, decks and on-site support against the site plan. [Main Light Titan Tube](https://www.mainlight.com/rentals/astera-titan-tube-1m) [Blask Live Event Solutions](https://blaskus.com/)
- Amazon blocked automated catalog access in this review. Inflatable entrances, reflective balls and enclosed photo booths need a separately verified quote including safety, inflation, power, transport and setup. No supplier quote was represented as a VNV price. No orders were placed.
- The public divisions can also organize Instagram highlights as Gourmet, Visual, Entertainment and Production. No social accounts were modified.

## Orders, checkout and operations

The live Gourmet To Go storefront was configured to pause new orders and still show the menu. The existing pause remains active. Gourmet To Go uses Store Orders, the public cart and the existing kitchen and delivery settings. The checkout and delivery service already handle notice periods, delivery windows, zone eligibility and fees. Level 1 Store Orders already displays delivery assignments, editable delivery instructions and time, and authorized fee adjustments with an audit record. Its UI and repository are distinct from the older Event Orders creation form.

Level 1 Store Orders can now filter by scheduled pickup or delivery as well as creation date. The scheduled view shows the promised time when it exists and uses the requested time otherwise. The board displays each delivery fee alongside the order total. Event Orders links directly to the scheduled food order view.

Corporate Boxed Meals uses the existing quote workflow. Its form captures the required delivery time and records the originating landing page. The old Event Orders form is built around event services, contract and start/end times. The manual order creation workflow with an explicit Gourmet To Go or Corporate Boxed Meals type, required arrival time and delivery fee carried through to a generated invoice was not shipped. Testing that path requires an isolated order fixture and checks of each invoice, taxes, totals, fee overrides and dispatch states. The cart now rejects quote-only products before checkout. The existing payment guard uses the same eligibility check, and the catalog CTAs open the specific availability request. Invoice and dispatch logic were not modified. No live checkout or fees were charged during QA.

## QA and release

- Verified desktop and mobile navigation, all four links, one homepage heading, named quote selection, variant display and horizontal layout in a local browser. Verified new public landings, store, cart, podcast, blog and a legacy CMS location route locally.
- Passed the Gourmet landing, commercial Twig, store sitemap, SEO, archived orders and proposal UI/public link checks. Updated the SEO fixture to match the already-published Mommy & Daddy Break Club title. The club page itself is unchanged.
- Verified the existing delivery window, time zone, delivery fee and free-delivery threshold against a scratch copy of the configuration. Tested both date filters with synthetic orders under separate owners and sites. The new public quote form used the existing time input and origin tracking. In the authorized Level 1 production session, the scheduled filter returned three historical orders. An isolated HTTP test passed for direct To Go, quote-only and mixed selections.
- Executed the actual catalog migration CLI twice against an isolated copy of the VNV catalog. Each of three additions appeared once with its correct price and category. Existing prices, stock and status were unchanged.
- Deployed release `8055d12` to production via cPanel. The catalog CLI verified three quote-only products. Regenerated sitemap pages (50 URLs), store (66) and locations (376). Together with the blog (148), 640 sitemap URLs responded with HTTP 200, matched their canonicals and exposed titles and descriptions. Release `88d866a` corrected the two remaining crawl findings. A repeat crawl found zero HTTP errors, redirects, canonical mismatches, missing title or description fields, missing or duplicate H1s, and malformed JSON-LD across the 640 URLs. Release `1d7bc31` delivered the operations filter and request source tracking. Release `50d703a` delivered the cart eligibility guard. The store alias update was tested for 301 status, preservation of campaign parameters, and independent access to the cart.

### Confirmed in Google Search Console

Google accepted the updated sitemap index and nine individual recrawl requests on December 2, 2026. The sitemap covers all 640 public URLs. A recrawl request can be accepted before a page appears in Search. [Google Search Central](https://developers.google.com/search/docs/crawling-indexing/ask-google-to-recrawl)

| URL | Search Console result |
| --- | --- |
| `/` | Request accepted |
| `/store-categories/` | Request accepted |
| `/gourmet-to-go` | Request accepted |
| `/catering-stations-south-florida/` | Request accepted |
| `/artisan-burger-station-south-florida/` | Request accepted |
| `/corporate-boxed-meals-south-florida/` | Request accepted |
| `/immersive-event-experiences/` | Request accepted |
| `/salad-station-catering-south-florida/` | Request accepted |
| `/dessert-station-catering-south-florida/` | Request accepted |

### Generated concept assets

Optimized files are stored in `public/assets/images/commercial-2027/`. These are the ImageGen prompts used for the visual assets.

- `metallic-photo-room.webp` · Use case: photorealistic-natural. Asset: an illustrative event production concept for VNV Events. Photoreal walk-in event photo room made of three modular scenic walls. View through a real open entry. Chrome and silver balloons anchored to the side walls, two large mirrored spheres on the floor on low invisible-looking stabilizers, translucent drape, restrained indigo highlights, soft warm key light and believable subtle reflections. Open space for group photos. No floating objects. Landscape 3:2. Commercial event photographer, eye-level wide angle 28mm, clean natural textures, realistic physical setup on the floor, no people, no logos, no food, no watermark. Photograph a concept installation in a contemporary South Florida convention-hotel space.
- `modular-led-tunnel.webp` · Use case: photorealistic-natural. Asset: an illustrative event production concept for VNV Events. Photoreal modular RGB tunnel at a premium trade show. Eight evenly spaced matte aluminum rectangular portals with slim diffused linear LEDs blending warm white, violet and cyan. Show a wide and level walkway, low-profile covered cabling on modular feet, plain convention hall visible at the far end. Plausible 10-foot tall hireable installation. Clear depth and balanced lighting. Landscape 3:2. Commercial event photographer, eye-level wide angle 28mm, clean natural textures, realistic physical setup on the floor, no people, no logos, no food, no watermark. Photograph a concept installation in a contemporary South Florida convention-hotel space.
- `magazine-cover-photo-set.webp` · Use case: photorealistic-natural. Asset: an illustrative event production concept for VNV Events. Photoreal freestanding walk-in magazine cover photo set with a black modular front frame, concealed warm-white strip lights and a deep cobalt printed scenic back wall. The frame forms the cover composition, with delicate minimal geometric graphics but no legible letters. Adjacent trim walls show how a sponsor could add their own graphics. Show believable material, base plates and accessible entry. Landscape 3:2. Commercial event photographer, eye-level wide angle 28mm, clean natural textures, realistic physical setup on the floor, no people, no logos, no food, no watermark. Photograph a concept installation in a contemporary South Florida convention-hotel space.
- `themed-scenic-office.webp` · Use case: photorealistic-natural. Asset: illustrative event production concept for VNV Events. A walk-in mid-century broadcast office photo set in a modest South Florida ballroom, built from believable printed modular scenic walls rather than the real room, warm walnut-toned wall panels, tactile carpet, a modest era-appropriate desk and amber lighting. Show the enclosing panel edge and access aisles. Elegantly staged for a retro party, faithful materials and realistic scale, neither a presidential office nor a recognizable set. Landscape 3:2. Camera eye level, 30mm, clean photoreal commercial event photography. No people, no food, no logos, no text, no watermark.
- `sponsor-activation-set.webp` · Use case: photorealistic-natural. Asset: illustrative event production concept for VNV Events. A credible sponsor engagement installation for a South Florida conference with a 16-foot curved printed fabric backwall in saturated ultramarine and coral with abstract graphics, freestanding branded lightboxes with blank graphic surfaces ready for custom marks, a discreet reception plinth, and open floor for small groups. Show setup before guests arrive. High-end natural documentary editorial lens, natural room light and crisp matte material, fully achievable construction. Landscape 3:2. Camera eye level, 30mm, clean photoreal commercial event photography. No people, no food, no logos, no text, no watermark.

## Future work already identified

Prioritize manual order-to-invoice acceptance checks and photography before treating the new food programs as online checkout products. Review editorial depth for the locations and older store entries separately from the response and metadata audit. Confirm partner stock and realistic installation capacity before replacing availability requests with bookable inventory.
