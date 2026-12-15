-- Apply once to an existing database after making a backup.
-- Legacy products and order items remain weight-based.
ALTER TABLE products
    ADD COLUMN sale_unit VARCHAR(10) NOT NULL DEFAULT 'weight',
    ADD COLUMN package_price DECIMAL(10,2) NULL,
    ADD COLUMN weight_step_g INT UNSIGNED NOT NULL DEFAULT 100,
    ADD COLUMN package_weight_g INT UNSIGNED NULL;
ALTER TABLE order_items
    ADD COLUMN sale_unit VARCHAR(10) NOT NULL DEFAULT 'weight',
    ADD COLUMN package_price DECIMAL(10,2) NULL,
    ADD COLUMN package_count INT UNSIGNED NULL,
    ADD COLUMN package_weight_g INT UNSIGNED NULL;
