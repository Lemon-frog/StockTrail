-- ONE-TIME upgrade of the original Phase 1 schema. Back up first; stop app traffic.
-- In phpMyAdmin SELECT your existing database before importing this script.
-- Run the preflight queries in README.md separately BEFORE importing.
-- Existing unassigned products are assigned to Uncategorized, without changing quantities.
INSERT INTO categories(name) SELECT 'Uncategorized' WHERE EXISTS (SELECT 1 FROM products WHERE category_id IS NULL) AND NOT EXISTS (SELECT 1 FROM categories WHERE name='Uncategorized');
UPDATE products SET category_id=(SELECT id FROM categories WHERE name='Uncategorized') WHERE category_id IS NULL;
ALTER TABLE products DROP FOREIGN KEY fk_products_category, MODIFY category_id INT UNSIGNED NOT NULL, ADD CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT, ADD CONSTRAINT chk_product_price CHECK (price >= 0), ADD CONSTRAINT chk_product_quantity CHECK (quantity >= 0), ADD CONSTRAINT chk_product_reorder CHECK (reorder_level >= 0);
ALTER TABLE stock_movements ADD CONSTRAINT chk_movement_qty CHECK (quantity > 0), ADD INDEX idx_movement_date (date,id);
