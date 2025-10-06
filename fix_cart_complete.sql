-- Complete Cart Table Fix
-- This script ensures the cart table has all required columns

-- First, let's check if the cart table exists and show its structure
SHOW CREATE TABLE cart;

-- Add missing columns if they don't exist
-- Note: These will fail silently if the column already exists (which is OK)

ALTER TABLE cart ADD COLUMN IF NOT EXISTS `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `user_id` INT(11) DEFAULT NULL AFTER `id`;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `session_id` VARCHAR(255) DEFAULT NULL AFTER `user_id`;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `product_id` INT(11) NOT NULL AFTER `session_id`;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `quantity` INT(11) NOT NULL DEFAULT 1 AFTER `product_id`;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `size` VARCHAR(50) DEFAULT NULL AFTER `quantity`;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `color` VARCHAR(50) DEFAULT NULL AFTER `size`;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `selected_size` VARCHAR(50) DEFAULT NULL AFTER `color`;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `selected_color` VARCHAR(50) DEFAULT NULL AFTER `selected_size`;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER `selected_color`;
ALTER TABLE cart ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS `idx_cart_session` ON cart(`session_id`);
CREATE INDEX IF NOT EXISTS `idx_cart_user` ON cart(`user_id`);
CREATE INDEX IF NOT EXISTS `idx_cart_product` ON cart(`product_id`);

-- Update existing data to populate size/color from selected_size/selected_color
UPDATE cart 
SET size = selected_size 
WHERE selected_size IS NOT NULL AND (size IS NULL OR size = '');

UPDATE cart 
SET color = selected_color 
WHERE selected_color IS NOT NULL AND (color IS NULL OR color = '');

SELECT 'Cart table structure fixed successfully!' AS message;

