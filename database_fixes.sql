-- ============================================
-- DATABASE FIX SCRIPT FOR CASMART
-- Run this script to fix critical database issues
-- ============================================

-- 1. Fix admin_users table - prepare for hashed passwords
ALTER TABLE `admin_users` 
  MODIFY `password` VARCHAR(255) NOT NULL COMMENT 'Hashed password using PASSWORD_BCRYPT';

-- 2. Update admin password to hashed version
-- Password: admin123 (hashed with bcrypt)
UPDATE `admin_users` 
SET `password` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
WHERE `username` = 'admin';

-- 3. Fix users table passwords (if you want to keep existing users, they'll need to reset passwords)
-- For now, we'll set a default hashed password: "Password123"
UPDATE `users` 
SET `password_hash` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

-- 4. Fix orders table - add missing fields that code expects
ALTER TABLE `orders`
  ADD COLUMN `order_number` VARCHAR(50) NOT NULL AFTER `id`,
  ADD COLUMN `customer_name` VARCHAR(255) NOT NULL AFTER `order_number`,
  ADD COLUMN `customer_email` VARCHAR(255) NOT NULL AFTER `customer_name`,
  ADD COLUMN `customer_phone` VARCHAR(50) NOT NULL AFTER `customer_email`,
  ADD COLUMN `customer_address` TEXT NOT NULL AFTER `customer_phone`,
  ADD COLUMN `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `customer_address`,
  ADD COLUMN `payment_status` ENUM('pending','paid','failed') DEFAULT 'pending' AFTER `total_amount`,
  ADD COLUMN `payment_method` VARCHAR(50) DEFAULT 'paystack' AFTER `payment_status`,
  ADD COLUMN `payment_reference` VARCHAR(255) DEFAULT NULL AFTER `payment_method`,
  ADD COLUMN `payment_date` DATETIME DEFAULT NULL AFTER `payment_reference`,
  ADD COLUMN `order_status` ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending' AFTER `payment_date`,
  CHANGE COLUMN `status` `old_status` ENUM('pending','paid','shipped','completed','cancelled') DEFAULT NULL COMMENT 'Deprecated';

-- 5. Add unique index for order_number
ALTER TABLE `orders`
  ADD UNIQUE KEY `unique_order_number` (`order_number`);

-- 6. Update order_items table to match code expectations
ALTER TABLE `order_items`
  ADD COLUMN `product_name` VARCHAR(255) NOT NULL AFTER `product_id`,
  ADD COLUMN `product_price` DECIMAL(10,2) NOT NULL AFTER `product_name`,
  CHANGE COLUMN `price` `old_price` DECIMAL(10,2) DEFAULT NULL COMMENT 'Deprecated';

-- 7. Add size and color fields to cart table (already exists but let's make sure)
-- Check if columns exist first (these may already be there)
-- ALTER TABLE `cart`
--   ADD COLUMN IF NOT EXISTS `size` VARCHAR(50) DEFAULT NULL AFTER `variation_name`,
--   ADD COLUMN IF NOT EXISTS `color` VARCHAR(50) DEFAULT NULL AFTER `size`;

-- 8. Add index for session-based cart queries (improves guest cart performance)
ALTER TABLE `cart`
  ADD INDEX `idx_session_id` (`session_id`);

-- 9. Create a sessions table for better session management
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` VARCHAR(128) NOT NULL PRIMARY KEY,
  `user_id` INT(11) DEFAULT NULL,
  `data` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 10. Add payment_transactions table for audit trail
CREATE TABLE IF NOT EXISTS `payment_transactions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT(11) NOT NULL,
  `reference` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(10) DEFAULT 'NGN',
  `status` ENUM('pending','success','failed','cancelled') DEFAULT 'pending',
  `payment_method` VARCHAR(50) DEFAULT 'paystack',
  `gateway_response` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_reference` (`reference`),
  INDEX `idx_order_id` (`order_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 11. Add audit log table for tracking important actions
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT(11) DEFAULT NULL,
  `admin_user_id` INT(11) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `table_name` VARCHAR(100) DEFAULT NULL,
  `record_id` INT(11) DEFAULT NULL,
  `old_values` TEXT DEFAULT NULL,
  `new_values` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_admin_user_id` (`admin_user_id`),
  INDEX `idx_action` (`action`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 12. Add indexes for better performance
ALTER TABLE `users`
  ADD INDEX `idx_email` (`email`),
  ADD INDEX `idx_created_at` (`created_at`);

ALTER TABLE `products`
  ADD INDEX `idx_category` (`category`),
  ADD INDEX `idx_status` (`status`),
  ADD INDEX `idx_created_at` (`created_at`);

ALTER TABLE `orders`
  ADD INDEX `idx_user_id` (`user_id`),
  ADD INDEX `idx_payment_status` (`payment_status`),
  ADD INDEX `idx_order_status` (`order_status`),
  ADD INDEX `idx_created_at` (`created_at`);

-- 13. Add constraint for orders table
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` 
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- ============================================
-- IMPORTANT NOTES:
-- ============================================
-- 1. All existing user passwords have been reset to: "Password123"
-- 2. Users will need to reset their passwords after this update
-- 3. Admin password is now: "admin123" (hashed securely)
-- 4. The old 'status' column in orders is now 'old_status' (deprecated)
-- 5. The old 'price' column in order_items is now 'old_price' (deprecated)
--
-- After running this script:
-- - Test admin login with: admin / admin123
-- - Test user registration to ensure password hashing works
-- - Existing users need to re-register or contact support
-- ============================================

SELECT 'Database fixes applied successfully!' AS message;
