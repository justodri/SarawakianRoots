-- Migration 02 (from M5's request, made safe to re-run)
--   1. order statuses -> pending_payment, confirmed, processing, completed, cancelled, failed
--   2. order_items.seller_earning (+ money CHECK)
--   3. settings table (commission_rate, delivery_fee, service_fee)
-- For people who ALREADY imported the database. Do NOT drop the DB.
-- phpMyAdmin: select the sarawakian_roots database -> SQL tab -> paste -> Go.
-- Run AFTER 01_product_status.sql. Running it again does nothing.
-- Status mapping: pending->pending_payment, paid->confirmed, shipped->processing,
--   delivered->completed, refunded->cancelled (shipping details stay in `deliveries`).
USE sarawakian_roots;

-- ===== 1. ORDER STATUSES =====
SET @needs = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'order_status'
    AND COLUMN_TYPE NOT LIKE '%pending_payment%');

-- 1a. widen the ENUM so old and new values can exist together
SET @sql = IF(@needs = 1,
  "ALTER TABLE orders MODIFY order_status ENUM('pending','paid','processing','shipped','delivered','cancelled','refunded','pending_payment','confirmed','completed','failed') NOT NULL DEFAULT 'pending'",
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 1b. map old values to new ones (only on the run that changes the ENUM)
UPDATE orders SET order_status = CASE order_status
    WHEN 'pending'   THEN 'pending_payment'
    WHEN 'paid'      THEN 'confirmed'
    WHEN 'shipped'   THEN 'processing'
    WHEN 'delivered' THEN 'completed'
    WHEN 'refunded'  THEN 'cancelled'
    ELSE order_status END
WHERE @needs = 1;

-- 1c. shrink the ENUM to the brief's statuses + index for the admin filter
SET @sql = IF(@needs = 1,
  "ALTER TABLE orders MODIFY order_status ENUM('pending_payment','confirmed','processing','completed','cancelled','failed') NOT NULL DEFAULT 'pending_payment', ADD KEY idx_orders_status (order_status)",
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 1d. same mapping in the history table (VARCHAR columns)
UPDATE order_status_history SET
  old_status = CASE old_status
    WHEN 'pending' THEN 'pending_payment' WHEN 'paid' THEN 'confirmed'
    WHEN 'shipped' THEN 'processing' WHEN 'delivered' THEN 'completed'
    WHEN 'refunded' THEN 'cancelled' ELSE old_status END,
  new_status = CASE new_status
    WHEN 'pending' THEN 'pending_payment' WHEN 'paid' THEN 'confirmed'
    WHEN 'shipped' THEN 'processing' WHEN 'delivered' THEN 'completed'
    WHEN 'refunded' THEN 'cancelled' ELSE new_status END
WHERE @needs = 1;

-- processing -> shipped became processing -> processing: remove those rows
DELETE FROM order_status_history WHERE @needs = 1 AND old_status = new_status;

-- ===== 2. SELLER EARNING =====
SET @has_se = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'seller_earning');
SET @sql = IF(@has_se = 0,
  'ALTER TABLE order_items ADD COLUMN seller_earning decimal(10,2) NOT NULL DEFAULT 0.00 AFTER commission_amount',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- backfill only on the run that added the column
UPDATE order_items SET seller_earning = ROUND(quantity * unit_price - commission_amount, 2) WHERE @has_se = 0;

SET @has_chk = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND CONSTRAINT_NAME = 'chk_oi_money');
SET @sql = IF(@has_chk = 0,
  'ALTER TABLE order_items ADD CONSTRAINT chk_oi_money CHECK (unit_price > 0 AND commission_rate BETWEEN 0 AND 30 AND commission_amount >= 0 AND seller_earning >= 0)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ===== 3. SETTINGS =====
CREATE TABLE IF NOT EXISTS settings (
  setting_key   VARCHAR(50)  NOT NULL,
  setting_value VARCHAR(255) NOT NULL,
  updated_by    INT(10) UNSIGNED DEFAULT NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- INSERT IGNORE: never overwrites a value the admin has already changed
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('commission_rate', '10.00'),
  ('delivery_fee',    '8.00'),
  ('service_fee',     '2.00');
