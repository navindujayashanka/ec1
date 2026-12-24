-- ============================================================================
-- NovaMart Multi-Role Smart E-Commerce Marketplace Database Schema
-- Compatible with MySQL 5.7+ / MySQL 8+ / MariaDB (XAMPP phpMyAdmin ready)
-- Demo Password for ALL seeded accounts: password
--   Admin:    admin@novamart.com    / password
--   Seller:   seller@novamart.com   / password
--   Rider:    rider@novamart.com    / password
--   Customer: customer@novamart.com / password
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `novamart_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `novamart_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `user_activity`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `order_tracking_logs`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `wishlists`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `addresses`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users (Customer, Seller, Rider, Admin)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `role` ENUM('customer','seller','rider','admin') NOT NULL DEFAULT 'customer',
  `store_name` VARCHAR(140) DEFAULT NULL,
  `vehicle_info` VARCHAR(120) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `google_uid` VARCHAR(191) DEFAULT NULL,
  `status` ENUM('active','suspended') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`),
  UNIQUE KEY `uniq_users_google_uid` (`google_uid`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Saved Customer Addresses
-- ----------------------------------------------------------------------------
CREATE TABLE `addresses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `label` VARCHAR(50) NOT NULL DEFAULT 'Home',
  `recipient_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `street_address` VARCHAR(255) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `postal_code` VARCHAR(20) DEFAULT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_addresses_user` (`user_id`),
  CONSTRAINT `fk_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Categories
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-box',
  `accent_color` VARCHAR(30) NOT NULL DEFAULT '#06b6d4',
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Products
-- ----------------------------------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seller_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `brand` VARCHAR(100) DEFAULT NULL,
  `tags` VARCHAR(255) DEFAULT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `compare_price` DECIMAL(12,2) DEFAULT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `sold_count` INT NOT NULL DEFAULT 0,
  `views_count` INT NOT NULL DEFAULT 0,
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 4.50,
  `rating_count` INT NOT NULL DEFAULT 0,
  `is_flash_sale` TINYINT(1) NOT NULL DEFAULT 0,
  `flash_end` DATETIME DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('active','pending','hidden') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_products_slug` (`slug`),
  KEY `idx_products_cat` (`category_id`),
  KEY `idx_products_seller` (`seller_id`),
  KEY `idx_products_flash` (`is_flash_sale`),
  KEY `idx_products_price` (`price`),
  CONSTRAINT `fk_products_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Product Images
-- ----------------------------------------------------------------------------
CREATE TABLE `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(500) NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pimg_product` (`product_id`),
  CONSTRAINT `fk_pimg_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Shopping Cart Items (Guest + Logged-in)
-- ----------------------------------------------------------------------------
CREATE TABLE `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `session_token` VARCHAR(64) DEFAULT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cart_user` (`user_id`),
  KEY `idx_cart_token` (`session_token`),
  KEY `idx_cart_product` (`product_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Wishlists
-- ----------------------------------------------------------------------------
CREATE TABLE `wishlists` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_wishlist` (`user_id`, `product_id`),
  CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlist_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Coupons
-- ----------------------------------------------------------------------------
CREATE TABLE `coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `discount_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` DECIMAL(10,2) NOT NULL,
  `min_order` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `max_uses` INT NOT NULL DEFAULT 100,
  `used_count` INT NOT NULL DEFAULT 0,
  `expires_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_coupon_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Orders
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `tracking_number` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rider_id` INT UNSIGNED DEFAULT NULL,
  `recipient_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `shipping_address` VARCHAR(300) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `delivery_method` ENUM('standard','express') NOT NULL DEFAULT 'standard',
  `payment_method` ENUM('cod','card','bank') NOT NULL DEFAULT 'cod',
  `payment_status` ENUM('pending','paid','failed','verifying') NOT NULL DEFAULT 'pending',
  `coupon_code` VARCHAR(40) DEFAULT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `shipping_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `status` ENUM('pending','confirmed','packed','picked_up','out_for_delivery','delivered','failed','cancelled') NOT NULL DEFAULT 'pending',
  `cod_collected` TINYINT(1) NOT NULL DEFAULT 0,
  `delivery_proof` VARCHAR(255) DEFAULT NULL,
  `customer_note` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_order_number` (`order_number`),
  UNIQUE KEY `uniq_tracking_number` (`tracking_number`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_rider` (`rider_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_orders_rider` FOREIGN KEY (`rider_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Order Items
-- ----------------------------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `seller_id` INT UNSIGNED NOT NULL,
  `title_snapshot` VARCHAR(180) NOT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `quantity` INT NOT NULL,
  `line_total` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_oi_order` (`order_id`),
  KEY `idx_oi_product` (`product_id`),
  KEY `idx_oi_seller` (`seller_id`),
  CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_oi_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Payments
-- ----------------------------------------------------------------------------
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `method` ENUM('cod','card','bank') NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `transaction_ref` VARCHAR(120) DEFAULT NULL,
  `card_brand` VARCHAR(30) DEFAULT NULL,
  `card_last4` VARCHAR(4) DEFAULT NULL,
  `proof_image` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending','verifying','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pay_order` (`order_id`),
  CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Order Tracking Logs (Full Timeline)
-- ----------------------------------------------------------------------------
CREATE TABLE `order_tracking_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(40) NOT NULL,
  `location` VARCHAR(160) NOT NULL,
  `note` VARCHAR(255) NOT NULL,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_otl_order` (`order_id`),
  CONSTRAINT `fk_otl_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_otl_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. Product Reviews
-- ----------------------------------------------------------------------------
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rev_product` (`product_id`),
  CONSTRAINT `fk_rev_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. User Activity (Smart Recommendation & Trending Search Engine)
-- ----------------------------------------------------------------------------
CREATE TABLE `user_activity` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `session_token` VARCHAR(64) DEFAULT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `event_type` ENUM('view','click','search','cart','wishlist','purchase') NOT NULL,
  `search_query` VARCHAR(120) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ua_user` (`user_id`),
  KEY `idx_ua_token` (`session_token`),
  KEY `idx_ua_product` (`product_id`),
  KEY `idx_ua_event` (`event_type`),
  KEY `idx_ua_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. Notifications
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(120) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `type` ENUM('info','success','warning','deal') NOT NULL DEFAULT 'info',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- All demo accounts use password: "password"
-- Hash generated via PHP password_hash('password', PASSWORD_BCRYPT)
-- ============================================================================
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `store_name`, `vehicle_info`, `status`) VALUES
(1, 'Areeba Khan (Admin)', 'admin@novamart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0300-1110001', 'admin', 'NovaMart HQ', NULL, 'active'),
(2, 'TechPulse Official', 'seller@novamart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0300-2220002', 'seller', 'TechPulse Flagship Store', NULL, 'active'),
(3, 'Zainab Style Studio', 'seller2@novamart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0300-2220003', 'seller', 'Zainab Style & Living', NULL, 'active'),
(4, 'Bilal Ahmed (Rider)', 'rider@novamart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0301-3330004', 'rider', NULL, 'Honda CD-70 (LEA-2024)', 'active'),
(5, 'Hamza Raza (Rider)', 'rider2@novamart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0301-3330005', 'rider', NULL, 'Yamaha YBR-125 (KHI-8891)', 'active'),
(6, 'Ali Hassan', 'customer@novamart.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0321-4440006', 'customer', NULL, NULL, 'active');

INSERT INTO `addresses` (`user_id`, `label`, `recipient_name`, `phone`, `street_address`, `city`, `postal_code`, `is_default`) VALUES
(6, 'Home', 'Ali Hassan', '0321-4440006', 'House 42-B, Street 7, Gulberg III', 'Lahore', '54660', 1),
(6, 'Office', 'Ali Hassan', '0321-4440006', 'Floor 4, Arfa Software Technology Park', 'Lahore', '54000', 0);

INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `accent_color`, `description`) VALUES
(1, 'Electronics', 'electronics', 'fa-mobile-screen-button', '#06b6d4', 'Smartphones, earbuds, tablets & accessories'),
(2, 'Fashion', 'fashion', 'fa-shirt', '#ec4899', 'Modern streetwear, sneakers, watches & jackets'),
(3, 'Home & Living', 'home-living', 'fa-couch', '#f59e0b', 'Smart lamps, kitchenware & minimalist decor'),
(4, 'Gaming', 'gaming', 'fa-gamepad', '#6366f1', 'Mechanical keyboards, headsets & RGB gear'),
(5, 'Beauty & Care', 'beauty-care', 'fa-spa', '#f43f5e', 'Skincare serums, perfumes & grooming kits'),
(6, 'Sports & Fitness', 'sports-fitness', 'fa-dumbbell', '#10b981', 'Smartwatches, resistance gear & running shoes');

INSERT INTO `products`
(`id`,`seller_id`,`category_id`,`title`,`slug`,`brand`,`tags`,`description`,`price`,`compare_price`,`stock`,`sold_count`,`views_count`,`rating_avg`,`rating_count`,`is_flash_sale`,`flash_end`,`is_featured`,`status`)
VALUES
(1, 2, 1, 'Apex X12 5G Smartphone (8GB/256GB, AMOLED 120Hz)', 'apex-x12-5g-smartphone', 'Apex', 'phone,5g,smartphone,amoled,android,mobile', 'Flagship 6.7-inch 120Hz AMOLED display, 108MP OIS triple camera, 67W turbo charging, and all-day 5000mAh battery packed in a sleek matte glass chassis.', 46999.00, 59999.00, 14, 86, 620, 4.85, 24, 1, DATE_ADD(NOW(), INTERVAL 36 HOUR), 1, 'active'),
(2, 2, 1, 'PulseBuds Pro ANC Wireless Earbuds', 'pulsebuds-pro-anc-earbuds', 'SoundWave', 'earbuds,bluetooth,anc,wireless,audio,headphones', 'Active Noise Cancellation up to 42dB, spatial audio, transparency mode, 36-hour total battery life with USB-C fast charging case.', 6499.00, 11999.00, 9, 142, 910, 4.78, 38, 1, DATE_ADD(NOW(), INTERVAL 36 HOUR), 1, 'active'),
(3, 2, 1, 'NovaTab Mini 10.4" Wi-Fi Tablet (128GB)', 'novatab-mini-10-tablet', 'NovaTech', 'tablet,ipad,android,study,screen', 'Ultra-slim aluminum tablet with 2K eye-care display, quad Dolby speakers, and stylus support for students and creators.', 34500.00, 42000.00, 18, 41, 310, 4.65, 14, 0, NULL, 1, 'active'),
(4, 2, 4, 'Krypton RGB Mechanical Keyboard (Hot-Swap)', 'krypton-rgb-mechanical-keyboard', 'Krypton', 'keyboard,gaming,rgb,mechanical,switches', 'Compact 75% gasket-mounted mechanical keyboard with pre-lubed linear switches, per-key RGB backlighting, and tri-mode Bluetooth/2.4G/wired connectivity.', 8999.00, 13499.00, 7, 94, 540, 4.90, 29, 1, DATE_ADD(NOW(), INTERVAL 24 HOUR), 1, 'active'),
(5, 2, 4, 'Vortex 7.1 Surround Gaming Headset', 'vortex-gaming-headset', 'Vortex', 'headset,gaming,mic,rgb,sound', '50mm neodymium drivers, detachable noise-cancelling boom mic, cooling memory-foam ear cushions, and USB/3.5mm universal compatibility.', 5299.00, 7999.00, 25, 73, 410, 4.60, 17, 1, DATE_ADD(NOW(), INTERVAL 24 HOUR), 0, 'active'),
(6, 2, 4, 'Phantom Ultra-Light Wireless Gaming Mouse', 'phantom-wireless-gaming-mouse', 'Krypton', 'mouse,gaming,wireless,esports', 'Only 54 grams with a 26,000 DPI optical sensor, PTFE glide skates, and 80-hour rechargeable battery life.', 4499.00, 6500.00, 32, 58, 285, 4.72, 12, 0, NULL, 0, 'active'),
(7, 3, 2, 'Urban Edge Oversized Bomber Jacket', 'urban-edge-bomber-jacket', 'UrbanEdge', 'jacket,fashion,winter,streetwear,men', 'Water-resistant matte nylon shell with soft quilted lining, utility sleeve pocket, and tailored ribbed cuffs for effortless street style.', 4899.00, 7499.00, 19, 64, 380, 4.70, 21, 1, DATE_ADD(NOW(), INTERVAL 48 HOUR), 1, 'active'),
(8, 3, 2, 'CloudStride Knit Running Sneakers', 'cloudstride-knit-sneakers', 'StrideLab', 'shoes,sneakers,running,fashion,footwear', 'Breathable engineered knit upper paired with a shock-absorbing dual-density foam sole for all-day comfort.', 5599.00, 8200.00, 11, 118, 720, 4.82, 33, 1, DATE_ADD(NOW(), INTERVAL 48 HOUR), 1, 'active'),
(9, 3, 2, 'ChronoLux Minimalist Chronograph Watch', 'chronolux-minimalist-watch', 'ChronoLux', 'watch,luxury,fashion,strap,gift', 'Brushed stainless steel case, sapphire-coated mineral glass, Japanese quartz movement, and quick-release Italian leather strap.', 7299.00, 11500.00, 15, 49, 290, 4.75, 16, 0, NULL, 1, 'active'),
(10, 3, 3, 'Aurora Smart LED Ambient Desk Lamp', 'aurora-smart-led-lamp', 'LumiHome', 'lamp,led,smart,room,decor,desk', '16 million RGB colors, music sync mode, adjustable warm-to-cool white light, and built-in wireless phone charger base.', 3899.00, 5999.00, 6, 129, 805, 4.88, 41, 1, DATE_ADD(NOW(), INTERVAL 20 HOUR), 1, 'active'),
(11, 3, 3, 'AeroBrew Digital Pour-Over Coffee Maker', 'aerobrew-coffee-maker', 'BrewCraft', 'coffee,kitchen,appliance,home', 'Precision temperature control, reusable stainless steel filter, and insulated carafe that keeps coffee hot for 4 hours.', 9499.00, 12999.00, 14, 37, 240, 4.68, 11, 0, NULL, 0, 'active'),
(12, 3, 3, 'Nordic Ceramic Minimalist Dinnerware Set (12-Pc)', 'nordic-ceramic-dinnerware', 'LumiHome', 'kitchen,ceramic,plates,decor,home', 'Matte speckled stoneware dinner plates, side plates, and bowls—microwave and dishwasher safe for modern dining.', 6899.00, 9500.00, 22, 44, 198, 4.64, 9, 0, NULL, 0, 'active'),
(13, 3, 5, 'GlowLab Vitamin C + Hyaluronic Serum (30ml)', 'glowlab-vitamin-c-serum', 'GlowLab', 'serum,skincare,beauty,vitamin c,glow', 'Dermatologist-tested brightening serum with 15% Vitamin C, Ferulic Acid, and Hyaluronic Acid for radiant hydrated skin.', 2199.00, 3400.00, 40, 165, 950, 4.86, 52, 1, DATE_ADD(NOW(), INTERVAL 30 HOUR), 1, 'active'),
(14, 3, 5, 'Velvet Oud Eau De Parfum (100ml)', 'velvet-oud-perfume', 'AromaLux', 'perfume,fragrance,oud,beauty,gift', 'Long-lasting woody-amber signature scent blending bergamot, smoky oud, rose petals, and warm vanilla base notes.', 4599.00, 6900.00, 28, 72, 430, 4.79, 22, 0, NULL, 0, 'active'),
(15, 3, 5, 'ProTrim Titanium Grooming Kit (8-in-1)', 'protrim-titanium-grooming-kit', 'ApexCare', 'trimmer,grooming,beard,shaver', 'Waterproof cordless trimmer with self-sharpening titanium blades, LED battery indicator, and 90 minutes of runtime.', 3299.00, 4999.00, 19, 88, 360, 4.66, 19, 0, NULL, 0, 'active'),
(16, 2, 6, 'FitPulse AMOLED GPS Smartwatch', 'fitpulse-amoled-smartwatch', 'FitPulse', 'smartwatch,fitness,watch,health,gps', '1.43-inch vivid AMOLED display, SpO2 & heart-rate monitoring, 100+ workout modes, Bluetooth calling, and 12-day battery.', 8499.00, 12999.00, 8, 107, 680, 4.81, 30, 1, DATE_ADD(NOW(), INTERVAL 18 HOUR), 1, 'active'),
(17, 2, 6, 'FlexPro Resistance Band & Core Kit', 'flexpro-resistance-band-kit', 'FlexPro', 'fitness,gym,workout,bands,home gym', 'Heavy-duty natural latex loop and tube bands (up to 150 lbs), door anchor, ankle straps, and waterproof travel pouch.', 2499.00, 3999.00, 35, 91, 305, 4.62, 15, 0, NULL, 0, 'active'),
(18, 2, 1, 'MagCharge 20000mAh 65W Fast Power Bank', 'magcharge-65w-power-bank', 'NovaTech', 'powerbank,charger,usb-c,phone,laptop,fast charge', 'Charges laptops and phones at blazing 65W PD speed with a crisp digital wattage display and airline-safe cell protection.', 5999.00, 8999.00, 12, 112, 590, 4.83, 27, 1, DATE_ADD(NOW(), INTERVAL 40 HOUR), 1, 'active');

INSERT INTO `product_images` (`product_id`, `image_path`, `is_primary`, `sort_order`) VALUES
(1,  'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=900&q=80', 1, 0),
(2,  'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?auto=format&fit=crop&w=900&q=80', 1, 0),
(3,  'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=900&q=80', 1, 0),
(4,  'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=900&q=80', 1, 0),
(5,  'https://images.unsplash.com/photo-1599669454699-248893623440?auto=format&fit=crop&w=900&q=80', 1, 0),
(6,  'https://images.unsplash.com/photo-1527814050087-3793815479db?auto=format&fit=crop&w=900&q=80', 1, 0),
(7,  'https://images.unsplash.com/photo-1551028719-00167b16eac5?auto=format&fit=crop&w=900&q=80', 1, 0),
(8,  'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=80', 1, 0),
(9,  'https://images.unsplash.com/photo-1524592094714-0f0654e20314?auto=format&fit=crop&w=900&q=80', 1, 0),
(10, 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=80', 1, 0),
(11, 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80', 1, 0),
(12, 'https://images.unsplash.com/photo-1610701596007-11502861dcfa?auto=format&fit=crop&w=900&q=80', 1, 0),
(13, 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?auto=format&fit=crop&w=900&q=80', 1, 0),
(14, 'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=900&q=80', 1, 0),
(15, 'https://images.unsplash.com/photo-1621607512214-68297480165e?auto=format&fit=crop&w=900&q=80', 1, 0),
(16, 'https://images.unsplash.com/photo-1579586337278-3befd40fd17a?auto=format&fit=crop&w=900&q=80', 1, 0),
(17, 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=900&q=80', 1, 0),
(18, 'https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?auto=format&fit=crop&w=900&q=80', 1, 0);

INSERT INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_order`, `max_uses`, `used_count`, `expires_at`, `is_active`) VALUES
('NOVA10', 'percent', 10.00, 2000.00, 500, 18, DATE_ADD(NOW(), INTERVAL 90 DAY), 1),
('FLASH500', 'fixed', 500.00, 3000.00, 200, 42, DATE_ADD(NOW(), INTERVAL 30 DAY), 1),
('WELCOME15', 'percent', 15.00, 1500.00, 1000, 64, DATE_ADD(NOW(), INTERVAL 180 DAY), 1);

-- Seed 2 realistic orders with full tracking timeline
INSERT INTO `orders`
(`id`,`order_number`,`tracking_number`,`user_id`,`rider_id`,`recipient_name`,`phone`,`shipping_address`,`city`,`delivery_method`,`payment_method`,`payment_status`,`coupon_code`,`subtotal`,`discount_amount`,`shipping_fee`,`total_amount`,`status`,`cod_collected`,`customer_note`)
VALUES
(1, 'NM-261224-1042', 'TRK-2026-NV101', 6, 4, 'Ali Hassan', '0321-4440006', 'House 42-B, Street 7, Gulberg III', 'Lahore', 'express', 'cod', 'pending', 'FLASH500', 15498.00, 500.00, 550.00, 15548.00, 'out_for_delivery', 0, 'Please call before arriving.'),
(2, 'NM-261220-0988', 'TRK-2026-NV088', 6, 5, 'Ali Hassan', '0321-4440006', 'Floor 4, Arfa Software Technology Park', 'Lahore', 'standard', 'card', 'paid', 'NOVA10', 8499.00, 849.90, 0.00, 7649.10, 'delivered', 0, 'Delivered at reception.');

INSERT INTO `order_items` (`order_id`,`product_id`,`seller_id`,`title_snapshot`,`price`,`quantity`,`line_total`) VALUES
(1, 2, 2, 'PulseBuds Pro ANC Wireless Earbuds', 6499.00, 1, 6499.00),
(1, 4, 2, 'Krypton RGB Mechanical Keyboard (Hot-Swap)', 8999.00, 1, 8999.00),
(2, 16, 2, 'FitPulse AMOLED GPS Smartwatch', 8499.00, 1, 8499.00);

INSERT INTO `payments` (`order_id`,`user_id`,`method`,`amount`,`transaction_ref`,`card_brand`,`card_last4`,`status`) VALUES
(1, 6, 'cod', 15548.00, 'COD-NV101', NULL, NULL, 'pending'),
(2, 6, 'card', 7649.10, 'TXN-CARD-883421', 'Visa', '4242', 'paid');

INSERT INTO `order_tracking_logs` (`order_id`,`status`,`location`,`note`,`updated_by`,`created_at`) VALUES
(1, 'pending', 'NovaMart Online', 'Order placed successfully by customer.', 6, DATE_SUB(NOW(), INTERVAL 26 HOUR)),
(1, 'confirmed', 'TechPulse Flagship Warehouse', 'Order confirmed, quality checked & sealed for dispatch.', 2, DATE_SUB(NOW(), INTERVAL 18 HOUR)),
(1, 'picked_up', 'Lahore Central Sort Hub', 'Parcel handed over to rider Bilal Ahmed.', 4, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(1, 'out_for_delivery', 'Gulberg III Delivery Zone', 'Rider is on the way to your delivery address.', 4, DATE_SUB(NOW(), INTERVAL 45 MINUTE)),
(2, 'pending', 'NovaMart Online', 'Order placed and card payment verified.', 6, DATE_SUB(NOW(), INTERVAL 96 HOUR)),
(2, 'confirmed', 'TechPulse Flagship Warehouse', 'Packed and ready for pickup.', 2, DATE_SUB(NOW(), INTERVAL 84 HOUR)),
(2, 'picked_up', 'Lahore Central Sort Hub', 'Picked up by rider Hamza Raza.', 5, DATE_SUB(NOW(), INTERVAL 70 HOUR)),
(2, 'out_for_delivery', 'Ferozepur Road Zone', 'Out for delivery.', 5, DATE_SUB(NOW(), INTERVAL 62 HOUR)),
(2, 'delivered', 'Arfa Tower Reception', 'Delivered safely and signed by reception.', 5, DATE_SUB(NOW(), INTERVAL 60 HOUR));

INSERT INTO `reviews` (`product_id`,`user_id`,`rating`,`comment`) VALUES
(1, 6, 5, 'Super crisp 120Hz display and battery easily lasts a full day! Fast delivery from NovaMart.'),
(2, 6, 5, 'Noise cancellation is genuinely impressive at this price. Bass feels punchy.'),
(4, 6, 5, 'Typing sound is buttery smooth right out of the box. RGB modes look sick in dark mode!'),
(10, 6, 5, 'Wireless charger + ambient lamp completely upgraded my desk setup.');

INSERT INTO `user_activity` (`user_id`,`session_token`,`product_id`,`category_id`,`event_type`,`search_query`) VALUES
(6, 'seed-token-1', 1, 1, 'view', NULL),
(6, 'seed-token-1', 2, 1, 'click', NULL),
(6, 'seed-token-1', 4, 4, 'cart', NULL),
(NULL, 'seed-token-2', NULL, NULL, 'search', 'smartphone'),
(NULL, 'seed-token-2', NULL, NULL, 'search', 'earbuds'),
(NULL, 'seed-token-2', NULL, NULL, 'search', 'keyboard'),
(NULL, 'seed-token-2', NULL, NULL, 'search', 'smartwatch'),
(NULL, 'seed-token-2', NULL, NULL, 'search', 'sneakers');

INSERT INTO `notifications` (`user_id`,`title`,`message`,`type`,`link`) VALUES
(6, 'Out for Delivery!', 'Your order TRK-2026-NV101 is on the way with rider Bilal Ahmed.', 'info', 'customer/track.php?t=TRK-2026-NV101'),
(6, 'Flash Deal Alert', 'Save up to 45% on PulseBuds Pro & Apex X12 today only!', 'deal', 'index.php#flash-deals');

-- ----------------------------------------------------------------------------
-- 16. Promotional & Seasonal Offers (Editable/Removable by Admin/Staff)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `offers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `badge` VARCHAR(60) NOT NULL DEFAULT 'LIMITED OFFER',
  `subtitle` VARCHAR(255) NOT NULL,
  `coupon_code` VARCHAR(40) DEFAULT NULL,
  `discount_text` VARCHAR(60) NOT NULL DEFAULT 'UP TO 50% OFF',
  `theme_gradient` VARCHAR(180) NOT NULL DEFAULT 'linear-gradient(135deg, #ec4899 0%, #f59e0b 100%)',
  `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-gift',
  `link_url` VARCHAR(255) NOT NULL DEFAULT 'category.php?flash=1',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. After-Sales Claims (Refund Requests & Warranty Claims)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `after_sales_claims` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `claim_number` VARCHAR(40) NOT NULL,
  `order_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `type` ENUM('refund','warranty') NOT NULL DEFAULT 'refund',
  `reason` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `refund_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `evidence_image` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('submitted','under_review','approved','processing','completed','rejected') NOT NULL DEFAULT 'submitted',
  `resolution_note` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_claim_number` (`claim_number`),
  KEY `idx_claims_order` (`order_id`),
  KEY `idx_claims_user` (`user_id`),
  CONSTRAINT `fk_claims_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claims_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. Claim Tracking Logs (Full Timeline for Refunds & Warranties)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `claim_tracking_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `claim_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(40) NOT NULL,
  `note` VARCHAR(255) NOT NULL,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ctl_claim` (`claim_id`),
  CONSTRAINT `fk_ctl_claim` FOREIGN KEY (`claim_id`) REFERENCES `after_sales_claims` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ctl_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `offers` (`title`,`badge`,`subtitle`,`coupon_code`,`discount_text`,`theme_gradient`,`icon`,`link_url`,`is_active`,`is_demo`) VALUES
('🎄 Christmas Mega Sale', 'HOLIDAY SPECIAL', 'Save big on electronics, gaming gear, winter jackets & gifts this season!', 'NOVA10', 'UP TO 55% OFF', 'linear-gradient(135deg, #b91c1c 0%, #065f46 100%)', 'fa-sleigh', 'category.php?flash=1', 1, 1),
('🎁 New Year Tech Drop', 'SEASONAL OFFER', 'Smartphones, ANC earbuds & smartwatches with bonus flash vouchers.', 'FLASH500', 'FLAT RS. 500 OFF', 'linear-gradient(135deg, #06b6d4 0%, #6366f1 100%)', 'fa-champagne-glasses', 'category.php?slug=electronics', 1, 1),
('🔥 Weekend Free Express', 'LIMITED TIME', 'Unlock free express doorstep delivery on all orders above Rs. 3,000.', 'WELCOME15', 'EXTRA 15% OFF', 'linear-gradient(135deg, #ec4899 0%, #f59e0b 100%)', 'fa-bolt', 'category.php?slug=fashion', 1, 1),
('🎮 Gamer Winter Carnival', 'BUNDLE DEAL', 'RGB keyboards, 7.1 headsets & ultra-light mice at record-low prices.', 'FLASH500', 'UP TO 40% OFF', 'linear-gradient(135deg, #4f46e5 0%, #ec4899 100%)', 'fa-gamepad', 'category.php?slug=gaming', 1, 1);

INSERT INTO `after_sales_claims` (`id`,`claim_number`,`order_id`,`user_id`,`type`,`reason`,`description`,`refund_amount`,`status`,`resolution_note`) VALUES
(1, 'CLM-2026-W201', 2, 6, 'warranty', 'Battery Drain Issue', 'Smartwatch battery drops rapidly after 18 hours instead of advertised multi-day standby.', 0.00, 'approved', 'Approved for complimentary replacement inspection.'),
(2, 'CLM-2026-R102', 1, 6, 'refund', 'Delayed Shipment Inquiry', 'Requesting partial shipping fee refund check due to minor transit delay.', 550.00, 'under_review', 'Support team is checking rider hub timestamp logs.');

INSERT INTO `claim_tracking_logs` (`claim_id`,`status`,`note`,`updated_by`,`created_at`) VALUES
(1, 'submitted', 'Warranty claim CLM-2026-W201 submitted by customer.', 6, DATE_SUB(NOW(), INTERVAL 40 HOUR)),
(1, 'under_review', 'Technical support team reviewing purchase receipt and warranty serial.', 1, DATE_SUB(NOW(), INTERVAL 26 HOUR)),
(1, 'approved', 'Claim approved! Pickup or replacement dispatch scheduled.', 1, DATE_SUB(NOW(), INTERVAL 8 HOUR)),
(2, 'submitted', 'Refund request CLM-2026-R102 submitted by customer.', 6, DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(2, 'under_review', 'Reviewing delivery SLA timestamps with courier hub.', 1, DATE_SUB(NOW(), INTERVAL 3 HOUR));
