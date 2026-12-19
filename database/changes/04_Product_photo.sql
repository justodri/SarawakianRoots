-- Migration 04: Add Products Photos 
-- For people who ALREADY imported the seed. Run AFTER 03.

USE sarawakian_roots;

INSERT INTO `products` (`product_id`, `category_id`, `seller_id`, `product_name`, `description`, `product_price`, `product_stock`, `image`, `product_available`, `product_status`, `posted_at`) VALUES
(2001, 2, 3001, 'Iban Geometric Beaded Choker', 'Hand-strung glass bead choker crafted by Borneo Atelier artists.', 38.00, 35, 'prod_f02c19dcb6478d6b3ffd5a44.jpg', 1, 'approved', '2026-11-01 10:00:00'),
(2002, 2, 3001, 'Handwoven Penan Rattan Tote', 'Sturdy everyday tote woven from natural Borneo rattan.', 74.00, 20, 'prod_92d68807dda1486cc9bc9caf.jpg', 1, 'approved', '2026-11-01 10:15:00'),
(2003, 2, 3001, 'Enggang Hornbill Wood Relief', 'Carved hardwood wall relief inspired by Sarawak hornbill motifs.', 115.00, 12, 'prod_4fe757699cbde8ba1dfeb70d.jpg', 1, 'approved', '2026-11-02 11:00:00'),
(2004, 3, 3001, 'Handloom Pua Kumbu Shawl', 'Traditional indigo and crimson woven shawl from Sarawak.', 145.00, 15, 'prod_1c31a6ceeb8141069de728db.jpg', 1, 'approved', '2026-11-02 14:20:00'),
(2005, 3, 3001, 'Borneo Batik Sarong Skirt', 'Lightweight sarong featuring contemporary Bornean botanical prints.', 68.00, 28, 'prod_28469e8c88230360e72ae5ea.jpg', 1, 'approved', '2026-11-03 09:30:00'),
(2006, 5, 3001, 'Kuching Waterfront Enamel Pin', 'Collectible hard-enamel pin celebrating Kuching landmarks.', 16.00, 90, 'prod_de47b5cab9840d722d85e92c.jpg', 1, 'approved', '2026-11-04 16:00:00'),
(2007, 1, 3002, 'Samarahan Liberica Whole Beans 250g', 'Small-batch roasted Sarawak Liberica beans with bold cocoa notes.', 28.00, 65, 'prod_eb7d2d70e349b1512affee36.jpg', 1, 'approved', '2026-09-20 08:30:00'),
(2008, 1, 3002, 'Kopi O Kampung Drip Pouches (10 pcs)', 'Convenient pour-over bags of traditional Sarawak roasted coffee.', 21.00, 80, 'prod_9ea893bae66b68745b81e26b.jpg', 1, 'approved', '2026-09-20 09:00:00'),
(2009, 1, 3002, 'Butter-Roasted Coffee Almonds 180g', 'Crunchy roasted almonds coated in sweet coffee glaze.', 19.50, 50, 'prod_a96ccaccb7e04a57bc6f5693.jpg', 1, 'approved', '2026-09-25 13:15:00'),
(2010, 1, 3002, 'Spiced Gula Apong Coffee Biscuits', 'Crisp tea biscuits sweetened with Sarawak nipah palm sugar.', 14.00, 75, 'prod_dc8fb10f36051f576be5827d.jpg', 1, 'approved', '2026-10-01 11:45:00'),
(2011, 5, 3002, 'Lepak Ceramic Mug - Samarahan Edition', 'Matte stoneware mug for hot kopi O or teh C peng.', 32.00, 40, 'prod_da8aa738f4e7730a71a33230.jpg', 1, 'approved', '2026-10-05 15:10:00'),
(2012, 1, 3002, 'Cold Brew Kopi Concentrate 500ml', 'Chilled concentrate ready to mix with milk or ice.', 26.00, 0, 'prod_124264ad9dcb0e6cafe5c252.jpg', 0, 'approved', '2026-10-10 12:00:00'),
(2013, 1, 3003, 'Heritage Kuching Laksa Paste 300g', 'Rich aromatic spice paste for classic Sarawak laksa.', 15.00, 110, NULL, 1, 'approved', '2026-11-24 09:00:00'),
(2014, 1, 3003, 'Kek Lapis Masam Manis Roll', 'Classic Sarawak layered cake with tangy haw flakes.', 36.00, 30, NULL, 1, 'approved', '2026-11-24 10:30:00'),
(2015, 1, 3003, 'Sarawak White Peppercorn Jar 150g', 'Sun-dried Sarawak white peppercorns from Sarikei.', 17.50, 95, NULL, 1, 'approved', '2026-11-25 11:20:00'),
(2016, 1, 3003, 'Crispy Ikan Terubok Sambal 200g', 'Savory chili sambal packed with flaky salted terubok.', 22.50, 45, NULL, 1, 'approved', '2026-11-25 14:00:00'),
(2017, 1, 3003, 'Tebaloi Sago Snack Pack (20 pcs)', 'Traditional Melanau sago biscuits lightly toasted.', 12.50, 85, NULL, 1, 'approved', '2026-11-26 10:00:00'),
(2018, 4, 3003, 'Gawai Harvest Kuih Jala Gift Box', 'Festive lace pancakes and snacks for Gawai celebrations.', 29.00, 25, NULL, 0, 'approved', '2026-11-26 15:30:00'),
(2019, 5, 3003, 'Kuching Foodie Recipe Postcard Set', 'Set of 6 illustrated heritage recipe cards.', 10.00, 120, NULL, 1, 'approved', '2026-11-27 09:15:00'),
(2020, 3, 3004, 'Neo-Borneo Streetwear Graphic Tee', 'Heavyweight cotton tee blending modern streetwear and Borneo motifs.', 55.00, 40, NULL, 1, 'rejected', '2026-11-28 10:00:00'),
(2021, 2, 3004, 'Upcycled Bead & Paracord Keychain', 'Everyday carry keychain made with traditional beadwork.', 18.00, 60, NULL, 1, 'rejected', '2026-11-28 11:30:00'),
(2022, 5, 3004, 'Sarawak Identity Canvas Tote', 'Printed canvas tote bag featuring bold Sarawak typography.', 27.00, 50, NULL, 1, 'rejected', '2026-11-29 14:00:00'),
(2023, 2, 3005, 'Anyam Rattan Coaster Set (4 pcs)', 'Hand-woven rattan coasters for hot and cold drinks.', 24.00, 70, 'prod_19ecb5650bfdf9f7ef14ca12.jpg', 1, 'approved', '2026-11-21 09:00:00'),
(2024, 2, 3005, 'Bidayuh Bamboo Basket Small', 'Small lidded bamboo basket for keepsakes.', 42.00, 30, 'prod_d3fd737d37c2c606235adf98.jpg', 1, 'approved', '2026-11-21 09:30:00'),
(2025, 2, 3005, 'Woven Tikar Floor Mat 1m', 'Traditional pandan-leaf mat, natural dye.', 85.00, 18, 'prod_468eb416283b4df465277767.jpg', 1, 'approved', '2026-11-21 10:00:00'),
(2026, 3, 3005, 'Songket-Trim Table Runner', 'Table runner with Sarawak songket trim.', 58.00, 22, 'prod_c88a42f8c49bda43caeea05e.jpg', 1, 'approved', '2026-11-22 11:00:00'),
(2027, 3, 3005, 'Pua Kumbu Pattern Scarf', 'Light scarf printed with pua kumbu motifs.', 39.00, 40, 'prod_abc853312ed5f0690cfa26ef.jpg', 1, 'approved', '2026-11-22 11:30:00'),
(2028, 5, 3005, 'Hornbill Bamboo Bookmark', 'Laser-cut bamboo bookmark with hornbill motif.', 9.00, 150, 'prod_3bbed1761912d2a55e417efe.jpg', 1, 'approved', '2026-11-23 10:00:00'),
(2029, 5, 3005, 'Sarawak Map Linen Tea Towel', 'Cotton-linen tea towel with illustrated map.', 22.00, 55, 'prod_31cd058319f661ce94632f7b.jpg', 1, 'approved', '2026-11-23 10:30:00'),
(2030, 5, 3005, 'Rainforest Postcard Pack (8 pcs)', 'Eight postcards of Sarawak rainforest scenes.', 14.00, 100, 'prod_9b9dbdcc7329a051fac05ca6.jpg', 1, 'approved', '2026-11-24 12:00:00')
ON DUPLICATE KEY UPDATE
  `category_id` = VALUES(`category_id`),
  `seller_id` = VALUES(`seller_id`),
  `product_name` = VALUES(`product_name`),
  `description` = VALUES(`description`),
  `product_price` = VALUES(`product_price`),
  `product_stock` = VALUES(`product_stock`),
  `image` = VALUES(`image`),
  `product_available` = VALUES(`product_available`),
  `product_status` = VALUES(`product_status`),
  `posted_at` = VALUES(`posted_at`);