-- SarawakianRoots seed data. Run AFTER schema.sql.
USE sarawakian_roots;
SET NAMES utf8mb4;

INSERT INTO users (user_id, full_name, user_email, password_hash, user_phone, user_address, address_postcode, address_city, address_state, user_role, user_status, account_created) VALUES
(10001, 'SarawakianRoots', 'admin@sarawakianroots.my', '$2y$10$JU/xUzIGzs6W0dBXfRpFrewGLjHusDxxN1zCyTluumZ/tmhhHFF7a', '082998867', 'No. 18, SarawakianRoots HQ, Jalan Padungan', '93100', 'Kuching', 'Sarawak', 'admin', 'active', '2026-09-01 05:00:00'),
(10002, 'Audrey Cool', 'audrey@gmail.com', '$2y$10$lj01I71hts43u2SUiK2z1.5RA0pBi1KFNK9amIaebTtaPQR732RiG', '0106630335', 'No. 08, Jalan Apple, Taman Appleland', '93400', 'Kuching', 'Sarawak', 'seller', 'active', '2026-10-31 15:30:57'),
(10003, 'Jilly Brightall', 'jilly@gmail.com', '$2y$10$iuBnNcSTiGM1gP5oPkn/oeM/GBJkL/SOuJrIA5MhAeaVHmBGptz.q', '0145504321', 'No. 10, Jalan Bawi, Taman SnowyFloof', '93350', 'Kuching', 'Sarawak', 'buyer', 'active', '2026-10-27 16:31:01'),
(10004, 'Haziq Heyo', 'haziq@gmail.com', '$2y$10$9kAgiddY/YroTZBk6RLF6.JxoJe/FgK8EPYbCNwWS29oQ7UNWly9C', '0198867123', 'No. 50, Jalan Meow, Taman Cuking', '93123', 'Samarahan', 'Sarawak', 'seller', 'active', '2026-09-15 10:10:59'),
(10005, 'Danish Hi', 'danish@gmail.com', '$2y$10$PmNZcoet7AwGmSryb3GKX.plI6/S7QHH4J25HiuYYU302MNyYgCGK', '0174451920', 'No. 67, Jalan Bing, Taman Wow', '93300', 'Miri', 'Sarawak', 'buyer', 'active', '2026-11-11 00:30:45'),
(10006, 'Aeman Hye', 'aeman@gmail.com', '$2y$10$kkNwImqmdc3c/AWqLdwrXuJceBwjtgiFtAdb41L.ulkU8VIz5ulH.', '0112233445', 'No. 101, Jalan Invincible, Taman Visible', '94500', 'Serian', 'Sarawak', 'seller', 'active', '2026-11-23 19:40:11'),
(10007, 'Darryl Rrly', 'darryl@gmail.com', '$2y$10$Xsr15jX92MAeWtBst8pP2eWBncWaCPPgEAakIMLV6htrPqD2tXpVy', '0189922114', 'No. 13, Jalan Burger King, Taman Lettuce', '93210', 'Kuching', 'Sarawak', 'buyer', 'active', '2026-12-01 20:21:12'),
(10008, 'Izz Isit', 'izz@gmail.com', '$2y$10$dg0Dorg9SWZYvoUYpHIZ.Oe9C385o7aXtah7SICnNoRR.hqAZVoXe', '0123344556', 'No. 21, Jalan Freddy Fazbear, Taman Chica', '90000', 'Samarahan', 'Sarawak', 'seller', 'suspended', '2026-11-30 00:00:01'),
(10009, 'Mal Were', 'mal@gmail.com', '$2y$10$RPSeyzBYRukLA5tKDonLiuBjsdmnQuK1p3b/7EDjoW/2h7UfPLUze', '0157788990', 'No. 9, Jalan Low, Taman High', '94000', 'Kuching', 'Sarawak', 'buyer', 'suspended', '2026-12-01 00:00:05'),
(10010, 'Bawi Wiba', 'bawi@gmail.com', '$2y$10$avtHMp9DTqWALFzBl3siYeYbpVM9qO/4SIt4Tw6Rub5h0rSk7ZJT6', '0136677889', 'No. 5, Jalan Pantai, Taman Bayu', '93450', 'Kuching', 'Sarawak', 'seller', 'active', '2026-11-20 09:00:00');

INSERT INTO seller_profiles (seller_id, user_id, shop_name, description, verification_status, verification_fee, shop_verified) VALUES
(3001, 10002, 'Borneo Atelier', 'Bornean artists shared workspace to create iconic crafts', 'approved', 50.00, 1),
(3002, 10004, 'Samarahan Coffee Lepak', 'Local brewed coffee beans made from Sarawak', 'approved', 50.00, 1),
(3003, 10006, 'Kuching Foodie', 'Collection of Sarawak''s history through food', 'pending', 150.00, 0),
(3004, 10008, 'Yolorism', 'Recreation of Sarawak''s identity', 'rejected', 0.00, 0),
(3005, 10010, 'Rumah Anyam Sarawak', 'Hand-woven mats, baskets and home goods from Sarawak weavers', 'approved', 30.00, 1);

INSERT INTO categories (category_id, name, description, status_active, created_at) VALUES
(1, 'Food & Snacks', 'Traditional Sarawak snacks, cakes, and dried goods', 1, '2026-09-09 00:12:34'),
(2, 'Handicrafts', 'Bead Accessories, Rattan Bags, Wood Carvings, etc', 1, '2026-09-09 00:34:21'),
(3, 'Fashion', 'Traditional Costumes, Sarong, Pua Kumbu, etc', 1, '2026-09-09 00:54:32'),
(4, 'Seasonal', 'Exclusive only during festival season', 0, '2026-09-09 05:00:00'),
(5, 'Souvenir', 'Bring home memories from Sarawak', 1, '2026-09-09 06:55:21');

INSERT INTO products (product_id, category_id, seller_id, product_name, description, product_price, product_stock, image, product_available, product_status, posted_at) VALUES
(2001, 2, 3001, 'Iban Geometric Beaded Choker', 'Hand-strung glass bead choker crafted by Borneo Atelier artists.', 38.00, 35, NULL, 1, 'approved', '2026-11-01 10:00:00'),
(2002, 2, 3001, 'Handwoven Penan Rattan Tote', 'Sturdy everyday tote woven from natural Borneo rattan.', 74.00, 20, NULL, 1, 'approved', '2026-11-01 10:15:00'),
(2003, 2, 3001, 'Enggang Hornbill Wood Relief', 'Carved hardwood wall relief inspired by Sarawak hornbill motifs.', 115.00, 12, NULL, 1, 'approved', '2026-11-02 11:00:00'),
(2004, 3, 3001, 'Handloom Pua Kumbu Shawl', 'Traditional indigo and crimson woven shawl from Sarawak.', 145.00, 15, NULL, 1, 'approved', '2026-11-02 14:20:00'),
(2005, 3, 3001, 'Borneo Batik Sarong Skirt', 'Lightweight sarong featuring contemporary Bornean botanical prints.', 68.00, 28, NULL, 1, 'approved', '2026-11-03 09:30:00'),
(2006, 5, 3001, 'Kuching Waterfront Enamel Pin', 'Collectible hard-enamel pin celebrating Kuching landmarks.', 16.00, 90, NULL, 1, 'approved', '2026-11-04 16:00:00'),
(2007, 1, 3002, 'Samarahan Liberica Whole Beans 250g', 'Small-batch roasted Sarawak Liberica beans with bold cocoa notes.', 28.00, 65, NULL, 1, 'approved', '2026-09-20 08:30:00'),
(2008, 1, 3002, 'Kopi O Kampung Drip Pouches (10 pcs)', 'Convenient pour-over bags of traditional Sarawak roasted coffee.', 21.00, 80, NULL, 1, 'approved', '2026-09-20 09:00:00'),
(2009, 1, 3002, 'Butter-Roasted Coffee Almonds 180g', 'Crunchy roasted almonds coated in sweet coffee glaze.', 19.50, 50, NULL, 1, 'approved', '2026-09-25 13:15:00'),
(2010, 1, 3002, 'Spiced Gula Apong Coffee Biscuits', 'Crisp tea biscuits sweetened with Sarawak nipah palm sugar.', 14.00, 75, NULL, 1, 'approved', '2026-10-01 11:45:00'),
(2011, 5, 3002, 'Lepak Ceramic Mug - Samarahan Edition', 'Matte stoneware mug for hot kopi O or teh C peng.', 32.00, 40, NULL, 1, 'approved', '2026-10-05 15:10:00'),
(2012, 1, 3002, 'Cold Brew Kopi Concentrate 500ml', 'Chilled concentrate ready to mix with milk or ice.', 26.00, 0, NULL, 0, 'approved', '2026-10-10 12:00:00'),
(2013, 1, 3003, 'Heritage Kuching Laksa Paste 300g', 'Rich aromatic spice paste for classic Sarawak laksa.', 15.00, 110, NULL, 1, 'approved', '2026-11-24 09:00:00'),
(2014, 1, 3003, 'Kek Lapis Masam Manis Roll', 'Classic Sarawak layered cake with tangy haw flakes.', 36.00, 30, NULL, 1, 'approved', '2026-11-24 10:30:00'),
(2015, 1, 3003, 'Sarawak White Peppercorn Jar 150g', 'Sun-dried Sarawak white peppercorns from Sarikei.', 17.50, 95, NULL, 1, 'approved', '2026-11-25 11:20:00'),
(2016, 1, 3003, 'Crispy Ikan Terubok Sambal 200g', 'Savory chili sambal packed with flaky salted terubok.', 22.50, 45, NULL, 1, 'approved', '2026-11-25 14:00:00'),
(2017, 1, 3003, 'Tebaloi Sago Snack Pack (20 pcs)', 'Traditional Melanau sago biscuits lightly toasted.', 12.50, 85, NULL, 1, 'approved', '2026-11-26 10:00:00'),
(2018, 4, 3003, 'Gawai Harvest Kuih Jala Gift Box', 'Festive lace pancakes and snacks for Gawai celebrations.', 29.00, 25, NULL, 0, 'pending', '2026-11-26 15:30:00'),
(2019, 5, 3003, 'Kuching Foodie Recipe Postcard Set', 'Set of 6 illustrated heritage recipe cards.', 10.00, 120, NULL, 1, 'approved', '2026-11-27 09:15:00'),
(2020, 3, 3004, 'Neo-Borneo Streetwear Graphic Tee', 'Heavyweight cotton tee blending modern streetwear and Borneo motifs.', 55.00, 40, NULL, 1, 'rejected', '2026-11-28 10:00:00'),
(2021, 2, 3004, 'Upcycled Bead & Paracord Keychain', 'Everyday carry keychain made with traditional beadwork.', 18.00, 60, NULL, 1, 'rejected', '2026-11-28 11:30:00'),
(2022, 5, 3004, 'Sarawak Identity Canvas Tote', 'Printed canvas tote bag featuring bold Sarawak typography.', 27.00, 50, NULL, 1, 'rejected', '2026-11-29 14:00:00'),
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

INSERT INTO vouchers (voucher_id, voucher_code, discount_type, discount_value, min_spend, expiry_date, first_purchase_only, voucher_status) VALUES
(401, 'BORNEO10', 'percent', 10.00, 40.00, '2026-12-31', 1, 'active'),
(402, 'KOPI5', 'fixed', 5.00, 35.00, '2026-12-31', 0, 'active'),
(403, 'GAWAI2026', 'percent', 15.00, 60.00, '2026-06-15', 0, 'expired');

INSERT INTO carts (cart_id, user_id, created_at) VALUES
(501, 10003, '2026-11-29 19:10:00'),
(502, 10005, '2026-11-29 21:05:00'),
(503, 10007, '2026-11-30 08:40:00');

INSERT INTO cart_items (cart_item_id, cart_id, product_id, quantity) VALUES
(5001, 501, 2007, 1),
(5002, 501, 2010, 2),
(5003, 502, 2002, 1),
(5004, 503, 2013, 2),
(5005, 503, 2015, 1);

INSERT INTO orders (order_id, user_id, voucher_id, order_status, subtotal, delivery_fee, service_fee, discount_amount, total, shipping_name, shipping_phone, shipping_address, shipping_postcode, shipping_city, shipping_state, order_created) VALUES
(6001, 10003, 401, 'completed', 112.00, 8.00, 1.50, 11.20, 110.30, 'Jilly Brightall', '0145504321', 'No. 10, Jalan Bawi, Taman SnowyFloof', '93350', 'Kuching', 'Sarawak', '2026-10-28 11:00:00'),
(6002, 10005, NULL, 'processing', 68.50, 10.00, 1.50, 0.00, 80.00, 'Danish Hi', '0174451920', 'No. 67, Jalan Bing, Taman Wow', '93300', 'Miri', 'Sarawak', '2026-11-18 15:20:00'),
(6003, 10007, 402, 'processing', 96.00, 12.00, 2.00, 5.00, 105.00, 'Darryl Rrly', '0189922114', 'No. 13, Jalan Burger King, Taman Lettuce', '93210', 'Kuching', 'Sarawak', '2026-11-27 10:10:00'),
(6004, 10003, NULL, 'pending_payment', 53.50, 8.00, 1.50, 0.00, 63.00, 'Jilly Brightall', '0145504321', 'No. 10, Jalan Bawi, Taman SnowyFloof', '93350', 'Kuching', 'Sarawak', '2026-11-29 17:45:00'),
(6005, 10005, NULL, 'cancelled', 145.00, 12.00, 2.00, 0.00, 159.00, 'Danish Hi', '0174451920', 'No. 67, Jalan Bing, Taman Wow', '93300', 'Miri', 'Sarawak', '2026-11-14 09:05:00'),
(6006, 10007, NULL, 'completed', 52.00, 8.00, 1.50, 0.00, 61.50, 'Darryl Rrly', '0189922114', 'No. 13, Jalan Burger King, Taman Lettuce', '93210', 'Kuching', 'Sarawak', '2026-11-05 13:30:00');

INSERT INTO order_items (order_item_id, order_id, product_id, seller_id, quantity, unit_price, commission_rate, commission_amount, seller_earning) VALUES
(6101, 6001, 2001, 3001, 1, 38.00, 10.00, 3.80, 34.20),
(6102, 6001, 2002, 3001, 1, 74.00, 10.00, 7.40, 66.60),
(6103, 6002, 2007, 3002, 1, 28.00, 8.00, 2.24, 25.76),
(6104, 6002, 2008, 3002, 1, 21.00, 8.00, 1.68, 19.32),
(6105, 6002, 2009, 3002, 1, 19.50, 8.00, 1.56, 17.94),
(6106, 6003, 2005, 3001, 1, 68.00, 10.00, 6.80, 61.20),
(6107, 6003, 2007, 3002, 1, 28.00, 8.00, 2.24, 25.76),
(6108, 6004, 2014, 3003, 1, 36.00, 8.00, 2.88, 33.12),
(6109, 6004, 2015, 3003, 1, 17.50, 8.00, 1.40, 16.10),
(6110, 6005, 2004, 3001, 1, 145.00, 10.00, 14.50, 130.50),
(6111, 6006, 2008, 3002, 2, 21.00, 8.00, 3.36, 38.64),
(6112, 6006, 2019, 3003, 1, 10.00, 8.00, 0.80, 9.20);

INSERT INTO payments (payment_id, order_id, method, payment_status, amount, transaction_ref, paid_at) VALUES
(7001, 6001, 'fpx', 'success', 110.30, 'TXN-20261028-7001', '2026-10-28 11:03:00'),
(7002, 6002, 'ewallet', 'success', 80.00, 'TXN-20261118-7002', '2026-11-18 15:22:00'),
(7003, 6003, 'card', 'success', 105.00, 'TXN-20261127-7003', '2026-11-27 10:12:00'),
(7004, 6004, 'cod', 'pending', 63.00, NULL, NULL),
(7005, 6005, 'fpx', 'failed', 159.00, 'TXN-20261114-7005', NULL),
(7006, 6006, 'ewallet', 'success', 61.50, 'TXN-20261105-7006', '2026-11-05 13:32:00');

INSERT INTO deliveries (delivery_id, order_id, seller_id, courier_type, tracking_number, delivery_status, shipped_at, delivered_at) VALUES
(8001, 6001, 3001, 'J&T Express', 'JT800100001', 'delivered', '2026-10-29 09:00:00', '2026-10-31 14:20:00'),
(8002, 6002, 3002, 'Pos Laju', 'PL800200002', 'shipped', '2026-11-19 10:30:00', NULL),
(8003, 6003, 3001, NULL, NULL, 'preparing', NULL, NULL),
(8004, 6003, 3002, NULL, NULL, 'preparing', NULL, NULL),
(8005, 6006, 3002, 'J&T Express', 'JT800500006', 'delivered', '2026-11-06 08:45:00', '2026-11-08 16:00:00'),
(8006, 6006, 3003, 'J&T Express', 'JT800600006', 'delivered', '2026-11-06 09:15:00', '2026-11-08 16:05:00');

INSERT INTO order_status_history (history_id, order_id, changed_by, old_status, new_status, changed_at) VALUES
(8501, 6001, 10003, NULL, 'pending_payment', '2026-10-28 11:00:00'),
(8502, 6001, 10003, 'pending_payment', 'confirmed', '2026-10-28 11:03:00'),
(8503, 6001, 10002, 'confirmed', 'processing', '2026-10-28 15:00:00'),
(8505, 6001, 10002, 'processing', 'completed', '2026-10-31 14:20:00'),
(8506, 6002, 10005, NULL, 'pending_payment', '2026-11-18 15:20:00'),
(8507, 6002, 10005, 'pending_payment', 'confirmed', '2026-11-18 15:22:00'),
(8508, 6002, 10004, 'confirmed', 'processing', '2026-11-19 08:30:00'),
(8510, 6003, 10007, NULL, 'pending_payment', '2026-11-27 10:10:00'),
(8511, 6003, 10007, 'pending_payment', 'confirmed', '2026-11-27 10:12:00'),
(8512, 6003, 10002, 'confirmed', 'processing', '2026-11-27 14:00:00'),
(8513, 6004, 10003, NULL, 'pending_payment', '2026-11-29 17:45:00'),
(8514, 6005, 10005, NULL, 'pending_payment', '2026-11-14 09:05:00'),
(8515, 6005, 10005, 'pending_payment', 'cancelled', '2026-11-14 09:20:00'),
(8516, 6006, 10007, NULL, 'pending_payment', '2026-11-05 13:30:00'),
(8517, 6006, 10007, 'pending_payment', 'confirmed', '2026-11-05 13:32:00'),
(8518, 6006, 10004, 'confirmed', 'processing', '2026-11-06 08:45:00'),
(8519, 6006, 10004, 'processing', 'completed', '2026-11-08 16:00:00');

INSERT INTO seller_payouts (payout_id, seller_id, order_id, gross_amount, commission_amount, net_amount, payout_status, released_at) VALUES
(9001, 3001, 6001, 112.00, 11.20, 100.80, 'released', '2026-11-05 10:00:00'),
(9002, 3002, 6002, 68.50, 5.48, 63.02, 'pending', NULL),
(9003, 3002, 6006, 42.00, 3.36, 38.64, 'released', '2026-11-15 10:00:00'),
(9004, 3003, 6006, 10.00, 0.80, 9.20, 'released', '2026-11-15 10:00:00');

INSERT INTO loyalty_transactions (loyalty_id, user_id, order_id, points, loyalty_type, created_at) VALUES
(9201, 10003, 6001, 112, 'earned', '2026-10-31 14:20:00'),
(9202, 10007, 6006, 52, 'earned', '2026-11-08 16:05:00'),
(9203, 10005, 6002, 68, 'earned', '2026-11-19 10:30:00'),
(9204, 10003, NULL, 25, 'adjusted', '2026-11-20 11:00:00'),
(9205, 10007, NULL, -10, 'expired', '2026-11-29 00:00:00');

INSERT INTO reviews (review_id, user_id, product_id, rating, comment, created_at) VALUES
(9401, 10003, 2001, 5, 'Super crisp beadwork and fits comfortably.', '2026-11-01 18:00:00'),
(9402, 10003, 2002, 5, 'Strong weave and roomy enough for daily market runs.', '2026-11-02 12:15:00'),
(9403, 10007, 2008, 4, 'Rich roasted aroma, very convenient drip pouches.', '2026-11-10 19:40:00'),
(9404, 10007, 2019, 5, 'Cute recipe cards with clear local ingredients.', '2026-11-11 09:20:00');

INSERT INTO featured_placements (placement_id, seller_id, product_id, placement_type, weekly_fee, start_date, end_date, placement_status) VALUES
(9601, 3001, 2004, 'homepage', 20.00, '2026-11-30', '2026-12-06', 'active'),
(9602, 3002, 2007, 'search', 10.00, '2026-11-25', '2026-12-01', 'active'),
(9603, 3003, 2014, 'category', 15.00, '2026-11-01', '2026-11-14', 'ended');

INSERT INTO audit_logs (audit_id, admin_id, entity_type, entity_id, field_name, old_value, new_value, created_at) VALUES
(9801, 10001, 'seller_profiles', 3001, 'verification_status', 'pending', 'approved', '2026-11-01 08:00:00'),
(9802, 10001, 'seller_profiles', 3002, 'verification_status', 'pending', 'approved', '2026-11-01 08:15:00'),
(9803, 10001, 'seller_profiles', 3004, 'verification_status', 'pending', 'rejected', '2026-11-29 12:00:00'),
(9804, 10001, 'users', 10008, 'user_status', 'active', 'suspended', '2026-11-30 00:05:00'),
(9805, 10001, 'users', 10009, 'user_status', 'active', 'suspended', '2026-12-01 00:10:00');

INSERT INTO settings (setting_key, setting_value, updated_by) VALUES
('commission_rate', '10.00', NULL),
('delivery_fee', '8.00', NULL),
('service_fee', '2.00', NULL);