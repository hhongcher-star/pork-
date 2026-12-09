-- Existing installations with shipping_fee/gift_description: run once.
-- Old orders keep NULL for the region and discount details that were not recorded.
ALTER TABLE orders ADD COLUMN delivery_region VARCHAR(8) NULL AFTER payment_method, ADD COLUMN shipping_base_fee DECIMAL(10,2) NULL AFTER delivery_region, ADD COLUMN shipping_discount DECIMAL(10,2) NULL AFTER shipping_base_fee;
