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
(2031, 1, 3005, 'Sarawak Pepper Gift Trio', 'Black, white and green peppercorns, 50g each.', 33.00, 48, NULL, 1, 'approved', '2026-11-24 12:30:00'),
(2032, 2, 3001, 'Kenyah Wood Mask Wall Plaque', 'Hand-carved wooden mask inspired by Kenyah heritage motifs.', 92.00, 14, NULL, 1, 'approved', '2026-12-01 09:00:00'),
(2033, 3, 3001, 'Bidayuh Woven Sash Belt', 'Traditional handwoven sash crafted in earthy tones.', 48.00, 25, NULL, 1, 'approved', '2026-12-01 10:15:00'),
(2034, 5, 3001, 'Hornbill Brass Lapel Pin', 'Polished brass lapel pin shaped like a Sarawak hornbill.', 15.00, 85, NULL, 1, 'approved', '2026-12-02 11:30:00'),
(2035, 2, 3001, 'Hand-Strung Glass Bead Bracelet', 'Colorful artisan beadwork bracelet made in Kuching.', 26.00, 50, NULL, 1, 'approved', '2026-12-02 15:00:00'),
(2036, 1, 3002, 'Samarahan Kopi Drip Box (20 pcs)', 'Value pack of Sarawak roasted coffee drip bags.', 38.00, 50, NULL, 1, 'approved', '2026-12-03 08:45:00'),
(2037, 1, 3002, 'Gula Apong Roasted Cashews 200g', 'Crispy roasted cashews glazed with nipah palm sugar.', 24.50, 60, NULL, 1, 'approved', '2026-12-03 10:00:00'),
(2038, 5, 3002, 'Kopi Lepak Enamel Camp Mug', 'Lightweight speckled enamel mug for daily coffee.', 29.00, 45, NULL, 1, 'approved', '2026-12-04 14:20:00'),
(2039, 1, 3002, 'Sarawak Liberica Ground Coffee 250g', 'Medium-ground local coffee beans ready for moka pot or press.', 27.00, 55, NULL, 1, 'approved', '2026-12-04 16:00:00'),
(2040, 1, 3003, 'Sarawak Belacan Sambal Jar 220g', 'Savory fermented shrimp sambal made Kuching style.', 18.00, 75, NULL, 1, 'approved', '2026-12-05 09:10:00'),
(2041, 1, 3003, 'Kuih Cincin Crispy Pack (15 pcs)', 'Traditional crunchy Sarawak ring cookies.', 13.50, 90, NULL, 1, 'approved', '2026-12-05 11:00:00'),
(2042, 1, 3003, 'Heritage Kuching Food Sticker Sheet', 'Kiss-cut matte stickers of Sarawak dishes and snacks.', 8.50, 130, NULL, 1, 'approved', '2026-12-05 14:30:00'),
(2043, 1, 3003, 'Spiced Sarawak Pepper Crunch 140g', 'Savory snack mix seasoned with local white pepper.', 15.50, 70, NULL, 1, 'approved', '2026-12-06 08:30:00'),
(2044, 2, 3005, 'Handwoven Rattan Bread Basket', 'Oval woven rattan basket for table serving.', 34.00, 40, NULL, 1, 'approved', '2026-12-06 09:30:00'),
(2045, 3, 3005, 'Borneo Weave Cotton Shawl', 'Soft breathable shawl with subtle woven border.', 44.00, 32, NULL, 1, 'approved', '2026-12-06 13:15:00'),
(2046, 5, 3005, 'Sarawak Craft Magnet Trio', 'Set of three wooden magnets featuring local motifs.', 16.00, 110, NULL, 1, 'approved', '2026-12-07 15:00:00'),
(2047, 2, 3005, 'Rattan Tissue Box Cover', 'Hand-plaited natural rattan cover for standard tissue boxes.', 31.00, 38, NULL, 1, 'approved', '2026-12-08 09:20:00'),
(2048, 2, 3005, 'Pandan Woven Fruit Tray', 'Round woven tray crafted from natural pandan leaves.', 46.00, 24, NULL, 1, 'approved', '2026-12-08 11:40:00'),
(2049, 3, 3005, 'Songket Pattern Pocket Square', 'Folded silk-blend pocket square with traditional weave pattern.', 25.00, 60, NULL, 1, 'approved', '2026-12-09 10:10:00'),
(2050, 5, 3005, 'Borneo Flora Greeting Card Set (5 pcs)', 'Five illustrated cards with envelopes inspired by Sarawak plants.', 12.00, 95, NULL, 1, 'approved', '2026-12-09 14:45:00');