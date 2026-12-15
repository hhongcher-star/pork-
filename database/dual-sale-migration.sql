-- Apply once only if the earlier sales-unit migration has already been applied.
ALTER TABLE products ADD COLUMN package_price DECIMAL(10,2) NULL;
UPDATE products SET package_price = price_per_kg WHERE sale_unit = 'package';
