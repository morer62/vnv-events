-- Add VNV-only quotation products. Existing catalog prices and stock stay intact.
INSERT INTO store_products (
    id_owner, site_key, slug, name, short_description, product_type, price,
    currency_code, is_public, status, purchase_mode, allow_immediate_payment,
    allow_recurring_purchase, fulfillment_type, product_role, main_image
)
SELECT 2, 'vnvevents', offer.slug, offer.name, offer.description, 'FIXED', offer.price,
       'USD', 1, 'ACTIVE', 'REQUEST', 0, 0, offer.fulfillment, 'MAIN', offer.image
FROM (
    SELECT 'artisan-burger-station' AS slug, 'Artisan Burger Station' AS name,
           'On-site artisan burgers from $19 per person. Menu, minimum and staffing are confirmed in your quote.' AS description,
           19.00 AS price, 'SERVICE' AS fulfillment, NULL AS image
    UNION ALL
    SELECT 'corporate-boxed-meals', 'Corporate Boxed Meals',
           'Individually packaged breakfasts and lunches from $13.50 per person. Menu, capacity and delivery require confirmation.',
           13.50, 'DELIVERY', NULL
    UNION ALL
    SELECT 'immersive-photo-rooms', 'Immersive Photo Rooms',
           'Walk-in photo sets from $1,000. Check availability for design, fabrication, installation and breakdown.',
           1000.00, 'SERVICE', NULL
) AS offer
WHERE NOT EXISTS (
    SELECT 1 FROM store_products AS existing
    WHERE existing.id_owner = 2
      AND existing.site_key IN ('vnvevents', 'shared', 'global', 'all_sites')
      AND existing.slug = offer.slug
);

INSERT INTO store_products_categories (id_owner, id_product, id_category)
SELECT 2, product.id, MIN(category.id)
FROM store_products AS product
JOIN store_categories AS category
  ON category.id_owner = product.id_owner
 AND category.site_key = product.site_key
 AND category.slug = CASE WHEN product.slug = 'immersive-photo-rooms' THEN 'balloons-and-flower' ELSE 'catering-services' END
WHERE product.id_owner = 2
  AND product.site_key = 'vnvevents'
  AND product.purchase_mode = 'REQUEST'
  AND product.slug IN ('artisan-burger-station', 'corporate-boxed-meals', 'immersive-photo-rooms')
  AND NOT EXISTS (
    SELECT 1 FROM store_products_categories AS link
    WHERE link.id_product = product.id AND link.id_category = category.id
)
GROUP BY product.id;
