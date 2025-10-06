-- ============================================
-- UPDATE CATEGORIES TO MATCH NEW LIST
-- This script will update your categories table
-- ============================================

-- First, let's update existing categories
UPDATE `categories` SET `name` = 'Electronics & Gadgets', `description` = 'Latest gadgets and innovative electronics' WHERE `name` = 'Electronics';
UPDATE `categories` SET `name` = 'Beauty & Self-Care', `description` = 'Luxurious beauty essentials for your daily glow' WHERE `name` = 'Beauty & Care';
UPDATE `categories` SET `name` = 'Kids & Baby Products', `description` = 'Delightful products for your precious little ones' WHERE `name` = 'Kids & Baby';
UPDATE `categories` SET `name` = 'DIY & Home Tools', `description` = 'Essential tools and supplies for your DIY projects' WHERE `name` = 'DIY & Tools';

-- Add the new missing category: Car & Motorbike Accessories
INSERT INTO `categories` (`name`, `description`, `image`, `created_at`) 
VALUES ('Car & Motorbike Accessories', 'Essential accessories for your vehicle', 'category-car.jpg', NOW())
ON DUPLICATE KEY UPDATE `name` = `name`;

-- Delete any categories that are not in the new list (if any exist)
-- This is a safety measure - comment out if you want to keep old categories
-- DELETE FROM `categories` WHERE `name` NOT IN (
--     'Electronics & Gadgets',
--     'Fashion & Style',
--     'Home & Living',
--     'Beauty & Self-Care',
--     'Kids & Baby Products',
--     'Health & Wellness',
--     'Car & Motorbike Accessories',
--     'DIY & Home Tools',
--     'Sports & Travel',
--     'Tech & Office'
-- );

-- Update all products to use new category names
UPDATE `products` SET `category` = 'Electronics & Gadgets' WHERE `category` = 'Electronics';
UPDATE `products` SET `category` = 'Beauty & Self-Care' WHERE `category` = 'Beauty & Care';
UPDATE `products` SET `category` = 'Kids & Baby Products' WHERE `category` = 'Kids & Baby';
UPDATE `products` SET `category` = 'DIY & Home Tools' WHERE `category` = 'DIY & Tools';

-- Verify: Show all categories
SELECT * FROM `categories` ORDER BY `name` ASC;

SELECT 'Categories updated successfully!' AS message;
