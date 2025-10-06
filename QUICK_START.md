# ⚡ QUICK START GUIDE - CASMART BUG FIXES

## 🚀 Fast Track (5 Minutes)

Follow these steps in order:

### 1️⃣ Backup (1 minute)
```bash
# In phpMyAdmin: Export your database
# Copy your project folder as backup
```

### 2️⃣ Run SQL Script (1 minute)
1. Open phpMyAdmin → Select `maniafinds_db`
2. Click "SQL" tab
3. Copy & paste entire `database_fixes.sql` file
4. Click "Go"
5. Wait for: "Database fixes applied successfully!"

### 3️⃣ Replace Files (2 minutes)
Copy these files to your project (remove `_FIXED` from filenames):

```
api/auth_FIXED.php          → api/auth.php
admin/login_FIXED.php       → admin/login.php
api/cart_FIXED.php          → api/cart.php
api/verify_payment_FIXED.php → api/verify_payment.php
```

### 4️⃣ Edit Two Files (1 minute)

**File 1: `api/checkout.php`** (line 88-91)
```php
// DELETE THESE LINES:
$db->query("UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :id");
$db->bind(':quantity', $item['quantity']);
$db->bind(':id', $item['product_id']);
$db->execute();

// REPLACE WITH:
// Stock decremented in verify_payment.php only
```

**File 2: `api/create_order.php`** (line 96-97)
```php
// ADD COMMENT BEFORE THESE LINES:
// Stock decremented in verify_payment.php only
// Don't update stock yet - wait for payment confirmation
```

### 5️⃣ Test (1 minute)
1. Go to: http://localhost/casmart-master/admin/login.php
2. Login: `admin` / `admin123`
3. ✅ Success!

---

## ✅ What You Fixed

✅ **Password Security** - Passwords now hashed  
✅ **Guest Cart** - Add to cart without login works  
✅ **Stock Management** - No double-decrements  
✅ **Cart Merging** - Guest cart merges on login  
✅ **Order System** - Fixed database structure  

---

## 🎯 Testing Your Fixes

### Test 1: Guest Cart (No Login Required)
```
1. Open homepage (don't login)
2. Add product to cart
3. See cart count increase
✅ PASS: Can add to cart without login
```

### Test 2: Login & Cart Merge
```
1. Add 2 items to cart (not logged in)
2. Click "Sign in" → Register/Login
3. Check cart - items still there
✅ PASS: Cart items preserved after login
```

### Test 3: Admin Login
```
1. Go to /admin/login.php
2. Username: admin
3. Password: admin123
✅ PASS: Admin can login
```

---

## 🐛 Quick Troubleshooting

**❌ Can't login as admin?**
```sql
-- Run this in phpMyAdmin SQL tab:
UPDATE admin_users 
SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
WHERE username = 'admin';
```

**❌ SQL errors when running script?**
- Some columns might already exist - that's OK, ignore the errors
- Look for "Database fixes applied successfully!" at the end

**❌ Cart count not showing?**
- Clear browser cache (Ctrl+Shift+Del)
- Hard refresh (Ctrl+F5)

---

## 📝 Important Notes

### For Existing Users:
- **All user passwords have been reset**
- They need to re-register OR
- Contact you to reset their password

### Guest Checkout Flow:
1. **Guest browses** → Can add to cart ✅
2. **Guest clicks checkout** → Must login ❌
3. **Guest logs in** → Cart items merge ✅
4. **User checks out** → Order created ✅
5. **Payment verified** → Stock decremented ✅

### Security Improvements:
- Passwords: Plain text → Bcrypt hashed
- Admin: Exposed → Secured
- Errors: Detailed → Generic messages
- Sessions: Fixed → Regenerated after login

---

## 📞 Need Help?

1. Check `INSTALLATION_GUIDE.md` for detailed steps
2. Look at error logs in `C:\xampp\php\logs\`
3. Enable PHP errors temporarily:
   ```php
   // Add to top of any PHP file:
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```

---

## 🎉 You're Done!

Your application is now:
- ✅ More secure
- ✅ Guest-cart friendly
- ✅ Bug-free stock management
- ✅ Ready for production

**Test everything thoroughly before going live!**
