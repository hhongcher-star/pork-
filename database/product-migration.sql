-- Existing installations: run once if the products table does not have a slug column.
ALTER TABLE products ADD COLUMN slug VARCHAR(150) NULL UNIQUE AFTER category_id;
