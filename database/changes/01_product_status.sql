-- Migration 01: add products.product_status (pending / approved / rejected)
-- For people who ALREADY imported the database. Do NOT drop the DB.
-- phpMyAdmin: select the sarawakian_roots database -> SQL tab -> paste -> Go.
-- Safe to run more than once: it skips what already exists and never
-- overwrites approvals the admin has made after the first run.
USE sarawakian_roots;

-- 1. column (only if missing)
SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'product_status');
SET @sql = IF(@has_col = 0,
  "ALTER TABLE products ADD COLUMN product_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER product_available",
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. index (only if missing)
SET @has_idx = (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND INDEX_NAME = 'idx_products_status');
SET @sql = IF(@has_idx = 0, 'ALTER TABLE products ADD KEY idx_products_status (product_status)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 3. backfill the sample products, ONLY on the run that added the column
UPDATE products SET product_status = 'approved' WHERE @has_col = 0;
UPDATE products SET product_status = 'pending'  WHERE @has_col = 0 AND product_id = 2018;
UPDATE products SET product_status = 'rejected' WHERE @has_col = 0 AND product_id IN (2020, 2021, 2022);
