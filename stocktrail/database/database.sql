-- StockTrail: database setup (Phase 2)
-- Import once in phpMyAdmin (Import tab) or: mysql -u root < database.sql
-- To reset: DROP DATABASE stocktrail_db; then import again.

CREATE DATABASE IF NOT EXISTS stocktrail_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stocktrail_db;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  quantity INT UNSIGNED NOT NULL DEFAULT 0,
  reorder_level INT UNSIGNED NOT NULL DEFAULT 5,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  archived_at TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT chk_product_price CHECK (price >= 0),
  CONSTRAINT chk_product_quantity CHECK (quantity >= 0),
  CONSTRAINT chk_product_reorder CHECK (reorder_level >= 0),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id)
    REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  type ENUM('in','out') NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  note VARCHAR(255) NULL,
  user_id INT UNSIGNED NOT NULL,
  date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_movement_qty CHECK (quantity > 0),
  INDEX idx_movement_date (date, id),
  CONSTRAINT fk_mv_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_mv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Sample accounts (CHANGE THESE PASSWORDS after the demo)
--   admin / Admin@123
--   staff / Staff@123
INSERT INTO users (name, username, password, role) VALUES
('Store Admin', 'admin', '$2y$10$rmbshbp4WQU7xipY/aE/aeYOatF64fWU07oMuSyH8UfCoqlQYicQO', 'admin'),
('Store Staff', 'staff', '$2y$10$AU9arLvEzdFrPjEBfZwjLuIqUZRD6LmYGPiq3YfB7wHSVzUrJC1TG', 'staff');

INSERT INTO categories (name) VALUES ('Beverages'), ('Snacks'), ('Canned Goods'), ('Household');

INSERT INTO products (name, category_id, price, quantity, reorder_level) VALUES
('Bottled Water 500ml', 1, 15.00, 120, 30),
('Instant Coffee 3in1', 1, 8.50, 4, 20),
('Potato Chips Large', 2, 45.00, 35, 10),
('Chocolate Bar', 2, 25.00, 6, 10),
('Sardines in Tomato Sauce', 3, 22.00, 60, 15),
('Corned Beef 150g', 3, 38.00, 12, 12),
('Dishwashing Liquid 500ml', 4, 55.00, 18, 8),
('Laundry Soap Bar', 4, 18.00, 3, 10);

-- Starting stock is recorded as stock in, so history matches the quantity.
INSERT INTO stock_movements (product_id, type, quantity, note, user_id)
SELECT id, 'in', quantity, 'Initial stock', 1 FROM products;
