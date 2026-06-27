-- Migration to support Guest Checkout
ALTER TABLE cart_items MODIFY user_id INT NULL;
ALTER TABLE orders MODIFY user_id INT NULL;
