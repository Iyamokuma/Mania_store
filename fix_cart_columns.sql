-- ============================================
-- FIX CART COLUMNS ERROR
-- Run this to add missing 'size' and 'color' columns
-- ============================================

-- Add 'size' and 'color' columns if they don't exist
ALTER TABLE `cart`
  ADD COLUMN `size` VARCHAR(50) DEFAULT NULL AFTER `variation_image`,
  ADD COLUMN `color` VARCHAR(50) DEFAULT NULL AFTER `size`;

-- Update existing data to populate new columns from selected_* columns
UPDATE `cart` 
SET `size` = `selected_size`, 
    `color` = `selected_color`
WHERE `selected_size` IS NOT NULL OR `selected_color` IS NOT NULL;

-- Add index for better performance
ALTER TABLE `cart`
  ADD INDEX `idx_size_color` (`size`, `color`);

SELECT 'Cart columns fixed! You can now add products to cart.' AS message;
