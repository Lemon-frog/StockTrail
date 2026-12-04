-- ONE-TIME upgrade for an existing StockTrail database. Back up first.
-- Select the existing database in phpMyAdmin before importing this script.
ALTER TABLE products ADD COLUMN archived_at TIMESTAMP NULL DEFAULT NULL AFTER created_at;
