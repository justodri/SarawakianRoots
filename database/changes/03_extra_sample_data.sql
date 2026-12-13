-- Migration 03: extra sample data (5th seller + 9 approved products)
-- For people who ALREADY imported the seed. Run AFTER 01 and 02.
-- Safe to run more than once (INSERT IGNORE skips rows that exist).
-- Test login: bawi@gmail.com (same password as the other seed sellers).
USE sarawakian_roots;

INSERT IGNORE INTO users (user_id, full_name, user_email, password_hash, user_phone, user_address, address_postcode, address_city, address_state, user_role, user_status, account_created) VALUES
(10010, 'Bawi Wiba', 'bawi@gmail.com', '$2y$10$avtHMp9DTqWALFzBl3siYeYbpVM9qO/4SIt4Tw6Rub5h0rSk7ZJT6', '0136677889', 'No. 5, Jalan Pantai, Taman Bayu', '93450', 'Kuching', 'Sarawak', 'seller', 'active', '2026-11-20 09:00:00');

INSERT IGNORE INTO seller_profiles (seller_id, user_id, shop_name, description, verification_status, verification_fee, shop_verified) VALUES
(3005, 10010, 'Rumah Anyam Sarawak', 'Hand-woven mats, baskets and home goods from Sarawak weavers', 'approved', 30.00, 1);

INSERT IGNORE INTO products (product_id, category_id, seller_id, product_name, description, product_price, product_stock, image, product_available, product_status, posted_at) VALUES
(2023, 2, 3005, 'Anyam Rattan Coaster Set (4 pcs)', 'Hand-woven rattan coasters for hot and cold drinks.', 24.00, 70, NULL, 1, 'approved', '2026-11-21 09:00:00'),
(2024, 2, 3005, 'Bidayuh Bamboo Basket Small', 'Small lidded bamboo basket for keepsakes.', 42.00, 30, NULL, 1, 'approved', '2026-11-21 09:30:00'),
(2025, 2, 3005, 'Woven Tikar Floor Mat 1m', 'Traditional pandan-leaf mat, natural dye.', 85.00, 18, NULL, 1, 'approved', '2026-11-21 10:00:00'),
(2026, 3, 3005, 'Songket-Trim Table Runner', 'Table runner with Sarawak songket trim.', 58.00, 22, NULL, 1, 'approved', '2026-11-22 11:00:00'),
(2027, 3, 3005, 'Pua Kumbu Pattern Scarf', 'Light scarf printed with pua kumbu motifs.', 39.00, 40, NULL, 1, 'approved', '2026-11-22 11:30:00'),
(2028, 5, 3005, 'Hornbill Bamboo Bookmark', 'Laser-cut bamboo bookmark with hornbill motif.', 9.00, 150, NULL, 1, 'approved', '2026-11-23 10:00:00'),
(2029, 5, 3005, 'Sarawak Map Linen Tea Towel', 'Cotton-linen tea towel with illustrated map.', 22.00, 55, NULL, 1, 'approved', '2026-11-23 10:30:00'),
(2030, 5, 3005, 'Rainforest Postcard Pack (8 pcs)', 'Eight postcards of Sarawak rainforest scenes.', 14.00, 100, NULL, 1, 'approved', '2026-11-24 12:00:00'),
(2031, 1, 3005, 'Sarawak Pepper Gift Trio', 'Black, white and green peppercorns, 50g each.', 33.00, 48, NULL, 1, 'approved', '2026-11-24 12:30:00');
