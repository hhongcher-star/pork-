-- Existing installations: run once to retain the delivery fee and gift on each order.
ALTER TABLE orders ADD COLUMN shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER payment_method, ADD COLUMN gift_description VARCHAR(255) NULL AFTER shipping_fee;
