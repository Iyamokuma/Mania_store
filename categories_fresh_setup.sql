-- ============================================
-- FRESH CATEGORY SETUP
-- This creates your 10 categories from scratch
-- Use this if you want a clean setup
-- ============================================

-- First, backup existing product category associations
CREATE TEMPORARY TABLE temp_product_categories AS
SELECT id, category FROM products;

-- Clear existing categories
TRUNCATE TABLE `categories`;

-- Insert all 10 categories in the correct order
INSERT INTO `categories` (`id`, `name`, `description`, `image`, `created_at`) VALUES
(1, 'Electronics & Gadgets', 'Latest gadgets and innovative electronics for your tech lifestyle', 'category-electronics.jpg', NOW()),
(2, 'Fashion & Style', 'Trendy fashion pieces to express your unique style', 'category-fashion.jpg', NOW()),
(3, 'Home & Living', 'Transform your space with stylish home essentials and decor', 'category-home.jpg', NOW()),
(4, 'Beauty & Self-Care', 'Luxurious beauty essentials for your daily glow and wellness', 'category-beauty.jpg', NOW()),
(5, 'Kids & Baby Products', 'Delightful and safe products for your precious little ones', 'category-kids.jpg', NOW()),
(6, 'Health & Wellness', 'Premium health products for your wellbeing journey', 'category-health.jpg', NOW()),
(7, 'Car & Motorbike Accessories', 'Essential accessories and upgrades for your vehicle', 'category-car.jpg', NOW()),
(8, 'DIY & Home Tools', 'Essential tools and supplies for all your DIY projects', 'category-tools.jpg', NOW()),
(9, 'Sports & Travel', 'Gear up for your next adventure and active lifestyle', 'category-sports.jpg', NOW()),
(10, 'Tech & Office', 'Cutting-edge technology for modern productivity and work', 'category-office.jpg', NOW());

-- Update existing products with old category names to new names
UPDATE `products` SET `category` = 'Electronics & Gadgets' WHERE `category` IN ('Electronics', 'Gadgets', 'electronics');
UPDATE `products` SET `category` = 'Beauty & Self-Care' WHERE `category` IN ('Beauty & Care', 'Beauty', 'beauty');
UPDATE `products` SET `category` = 'Kids & Baby Products' WHERE `category` IN ('Kids & Baby', 'Kids', 'Baby');
UPDATE `products` SET `category` = 'DIY & Home Tools' WHERE `category` IN ('DIY & Tools', 'DIY', 'Tools');

-- Verify categories
SELECT 
    id,
    name,
    description,
    (SELECT COUNT(*) FROM products WHERE products.category = categories.name) AS product_count
FROM categories 
ORDER BY id ASC;

SELECT '✅ 10 Categories created successfully!' AS status;
SELECT 'Next step: Upload category images to /assets/images/' AS reminder;
