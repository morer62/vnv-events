-- VNV Events only. Idempotent, additive Store entry for a quote-only rental.
-- staffing2.jpg is an existing bar-service photograph, not a photograph of the counter.
INSERT INTO store_products (
    id_owner, site_key, slug, name, short_description, description,
    product_type, price, currency_code, is_public, status, purchase_mode,
    allow_immediate_payment, allow_recurring_purchase, fulfillment_type,
    product_role, main_image
)
SELECT 2, 'vnvevents', 'mobile-bar-rental', 'Mobile Bar Rental',
       'A finished bar counter for your event. Includes delivery, setup and pickup by our team.',
       'A finished bar counter your guests can walk up to. Rental is $250 per event and includes delivery, setup and pickup by our team. Bartender service, alcohol, ice, cups and glassware are separate.',
       'FIXED', 250.00, 'USD', 1, 'ACTIVE', 'REQUEST', 0, 0, 'SERVICE',
       'MAIN', '/assets/images/staffing2.jpg'
WHERE NOT EXISTS (
    SELECT 1 FROM store_products
    WHERE id_owner = 2 AND site_key = 'vnvevents' AND slug = 'mobile-bar-rental'
);

INSERT INTO store_products_categories (id_owner, id_product, id_category)
SELECT 2, product.id, category.id
FROM store_products AS product
JOIN store_categories AS category
  ON category.id_owner = 2
 AND category.site_key = 'vnvevents'
 AND category.slug = 'bar-beverage'
WHERE product.id_owner = 2
  AND product.site_key = 'vnvevents'
  AND product.slug = 'mobile-bar-rental'
  AND NOT EXISTS (
      SELECT 1 FROM store_products_categories AS link
      WHERE link.id_product = product.id AND link.id_category = category.id
  );

-- Contextual bar-service photo only; do not label it as the rental counter.
INSERT INTO store_product_media (
    id_owner, site_key, id_product, slot, image_url, alt_text,
    is_real_photo, status, sort_order
)
SELECT 2, 'vnvevents', product.id, 'HERO', '/assets/images/staffing2.jpg',
       'Bartender preparing a drink; mobile bar counter photo available on request',
       0, 'ACTIVE', 10
FROM store_products AS product
WHERE product.id_owner = 2
  AND product.site_key = 'vnvevents'
  AND product.slug = 'mobile-bar-rental'
  AND NOT EXISTS (
      SELECT 1 FROM store_product_media AS media
      WHERE media.id_product = product.id
        AND media.id_owner = product.id_owner
        AND media.site_key = product.site_key
        AND media.slot = 'HERO'
  );
