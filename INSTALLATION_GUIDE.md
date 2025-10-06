# 🛠️ CASMART BUG FIX - INSTALLATION GUIDE

## 📋 Overview
This guide will help you fix all critical bugs in your Casmart project. Follow these steps carefully.

---

## ⚠️ BEFORE YOU START

### 1. Backup Your Database
```bash
# In phpMyAdmin, go to Export tab and download your current database
# OR use command line:
mysqldump -u root -p maniafinds_db > backup_$(date +%Y%m%d).sql
```

### 2. Backup Your Files
```bash
# Create a backup of your entire project folder
cp -r C:\xampp\htdocs\casmart-master C:\xampp\htdocs\casmart-master-backup
```

---

## 🔧 STEP-BY-STEP INSTALLATION

### STEP 1: Run Database Fixes

1. **Open phpMyAdmin**
   - Go to http://localhost/phpmyadmin
   - Select your database: `maniafinds_db`

2. **Run the SQL Script**
   - Click on the "SQL" tab
   - Copy the entire contents of `database_fixes.sql`
   - Paste into the SQL editor
   - Click "Go" to execute

3. **Verify Changes**
   - Check if new columns were added to `orders` table:
     - `order_number`, `customer_name`, `customer_email`, etc.
   - Check if `payment_transactions` table was created
   - Check if admin password was updated

**Expected Output:**
```
Database fixes applied successfully!
```

---

### STEP 2: Replace PHP Files

**Replace these files with the FIXED versions:**

1. **api/auth.php**
   ```bash
   # Delete old file
   # Copy api/auth_FIXED.php to api/auth.php
   ```

2. **admin/login.php**
   ```bash
   # Delete old file  
   # Copy admin/login_FIXED.php to admin/login.php
   ```

3. **api/cart.php**
   ```bash
   # Delete old file
   # Copy api/cart_FIXED.php to api/cart.php
   ```

4. **api/verify_payment.php**
   ```bash
   # Delete old file
   # Copy api/verify_payment_FIXED.php to api/verify_payment.php
   ```

---

### STEP 3: Update Checkout Flow (Remove Duplicate Stock Decrement)

**Edit `api/checkout.php`** - Remove lines 88-91:

**BEFORE:**
```php
// Update product stock
$db->query("UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :id");
$db->bind(':quantity', $item['quantity']);
$db->bind(':id', $item['product_id']);
$db->execute();
```

**AFTER:**
```php
// Stock will be decremented in verify_payment.php after payment confirmation
// Do NOT decrement stock here for guest checkout
```

**Edit `api/create_order.php`** - Add comment at lines 96-97:

```php
// Stock will be decremented in verify_payment.php after payment confirmation
// Do NOT decrement stock here
```

---

### STEP 4: Create .htaccess for Security

Create a new file `.htaccess` in your root directory:

```apache
# Prevent directory browsing
Options -Indexes

# Protect sensitive files
<FilesMatch "\.(sql|log|env|ini)$">
    Order allow,deny
    Deny from all
</FilesMatch>

# Enable HTTPS redirect (uncomment when you have SSL)
# RewriteEngine On
# RewriteCond %{HTTPS} off
# RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Set security headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
</IfModule>
```

---

### STEP 5: Create Environment Configuration

Create `config/.env.php`:

```php
<?php
// Environment Configuration
// IMPORTANT: Never commit this file to version control

define('DB_HOST', 'localhost');
define('DB_NAME', 'maniafinds_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Paystack Configuration
define('PAYSTACK_PUBLIC_KEY', 'your_public_key_here');
define('PAYSTACK_SECRET_KEY', 'your_secret_key_here');

// Security
define('CSRF_TOKEN_SECRET', bin2hex(random_bytes(32)));
define('SESSION_LIFETIME', 7200); // 2 hours

// Site Configuration
define('SITE_URL', 'http://localhost/casmart-master');
define('ENVIRONMENT', 'development'); // development or production
?>
```

Update `config/database.php` to use environment variables:

```php
<?php
// Load environment configuration
require_once __DIR__ . '/.env.php';

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    // ... rest of the file stays the same
}
?>
```

---

## ✅ STEP 6: Testing

### Test 1: Admin Login
1. Go to: http://localhost/casmart-master/admin/login.php
2. Login with:
   - Username: `admin`
   - Password: `admin123`
3. ✅ Should log in successfully

### Test 2: User Registration
1. Go to: http://localhost/casmart-master/
2. Click "Sign in" → "Create Account"
3. Fill in the form and register
4. ✅ Should register successfully and merge guest cart

### Test 3: Guest Cart (WITHOUT LOGIN)
1. Open homepage WITHOUT logging in
2. Add 2-3 products to cart
3. Click cart icon
4. ✅ Should show cart count and items

### Test 4: Guest to User Cart Merge
1. Add items to cart WITHOUT logging in (see cart count increase)
2. Click "Sign in" and login/register
3. ✅ Guest cart items should merge with user cart
4. ✅ Cart count should remain the same or increase

### Test 5: Checkout Flow
1. Add items to cart
2. Login
3. Go to checkout
4. Place order
5. ✅ Should create order with unique order number
6. ✅ Stock should NOT change yet (only after payment)

### Test 6: Payment Verification
1. After placing order, verify payment
2. ✅ Stock should decrease
3. ✅ Cart should be cleared
4. ✅ Order status should change to "processing"

---

## 🔍 STEP 7: Verify Database Changes

Run these SQL queries to verify:

```sql
-- Check if orders table has new columns
DESCRIBE orders;
-- Should show: order_number, customer_name, customer_email, payment_status, etc.

-- Check if admin password is hashed
SELECT username, password FROM admin_users WHERE username = 'admin';
-- Password should start with $2y$ (bcrypt hash)

-- Check if users passwords are hashed
SELECT email, password_hash FROM users LIMIT 1;
-- password_hash should start with $2y$ (bcrypt hash)

-- Check if payment_transactions table exists
SHOW TABLES LIKE 'payment_transactions';
-- Should return 1 row

-- Check cart table structure
DESCRIBE cart;
-- Should have: session_id, user_id, selected_size, selected_color columns
```

---

## 🚨 IMPORTANT NOTES

### Guest Cart Functionality
Your cart system now works as follows:

1. **Guest Users (Not Logged In):**
   - ✅ Can browse products
   - ✅ Can add items to cart (stored with session_id)
   - ✅ Can view cart
   - ❌ Cannot checkout (login required)

2. **When Guest Logs In:**
   - ✅ Guest cart automatically merges with user cart
   - ✅ No items are lost
   - ✅ Quantities are combined if same product

3. **Logged-In Users:**
   - ✅ Can add to cart (stored with user_id)
   - ✅ Can checkout
   - ✅ Cart persists across sessions

### Security Improvements
- ✅ Passwords now hashed with bcrypt
- ✅ SQL injection protected with prepared statements
- ✅ Input validation added
- ✅ Error messages don't expose sensitive info
- ✅ Session regeneration after login

### Stock Management
- ✅ Stock decremented ONLY after successful payment
- ✅ No race conditions or double decrements
- ✅ Transaction rollback if stock insufficient

---

## 🐛 TROUBLESHOOTING

### Issue: "Call to undefined function password_hash()"
**Solution:** You need PHP 5.5 or higher. Check your PHP version:
```bash
php -v
```

### Issue: "Table 'maniafinds_db.payment_transactions' doesn't exist"
**Solution:** Re-run the `database_fixes.sql` script.

### Issue: "Cannot login with admin/admin123"
**Solution:** The password hash might not have updated. Run:
```sql
UPDATE admin_users 
SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
WHERE username = 'admin';
```

### Issue: "Cart count not updating"
**Solution:** 
1. Clear browser cache and cookies
2. Check browser console for JavaScript errors
3. Verify `cart.js` is loaded

### Issue: "Existing users can't login"
**Solution:** Their passwords were plain text and have been reset. They need to:
- Re-register with a new account, OR
- You need to manually hash their passwords

---

## 📊 WHAT WAS FIXED

### Critical Issues Fixed:
1. ✅ **Password Security** - All passwords now hashed with bcrypt
2. ✅ **Stock Management** - Single source of truth (verify_payment.php)
3. ✅ **Guest Cart** - Works without login, merges on login
4. ✅ **Cart Variants** - Size/color properly handled in updates/removes
5. ✅ **Order Numbers** - Now unique and properly generated
6. ✅ **Database Structure** - Orders table now has all required fields
7. ✅ **Input Validation** - Email, phone, passwords validated
8. ✅ **Error Handling** - Proper logging without exposing sensitive info
9. ✅ **Session Security** - Session regeneration after login

### Remaining Improvements (Optional):
- [ ] Add CSRF token protection
- [ ] Implement rate limiting
- [ ] Add email verification
- [ ] Set up HTTPS
- [ ] Add product reviews system
- [ ] Implement wishlist functionality

---

## 📞 SUPPORT

If you encounter any issues:

1. Check the error logs:
   - PHP errors: `C:\xampp\php\logs\php_error_log`
   - Apache errors: `C:\xampp\apache\logs\error.log`

2. Enable error reporting in `config/database.php`:
   ```php
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```

3. Check browser console for JavaScript errors

---

## ✨ SUCCESS CHECKLIST

After completing all steps, verify:

- [ ] Database backup created
- [ ] SQL script executed successfully
- [ ] All FIXED files copied
- [ ] Admin can login with admin/admin123
- [ ] New users can register
- [ ] Guests can add to cart without login
- [ ] Guest cart merges when user logs in
- [ ] Cart count updates correctly
- [ ] Checkout requires login
- [ ] Stock only decrements after payment verified
- [ ] Order numbers are unique

---

## 🎉 CONGRATULATIONS!

Your Casmart application is now more secure and bug-free! 

**Next Steps:**
1. Test thoroughly in development
2. Update production environment
3. Monitor error logs for issues
4. Consider implementing the optional improvements

**Remember:** Always backup before making changes to production!
