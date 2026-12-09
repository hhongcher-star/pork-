-- Existing installations: allow orders without a requested delivery date.
ALTER TABLE orders MODIFY COLUMN delivery_date DATE NULL;
