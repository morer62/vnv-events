ALTER TABLE store_orders
    ADD COLUMN operational_order_type VARCHAR(32) NULL AFTER pricing_mode;
