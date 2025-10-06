# Cart Fix Instructions

## Problem
Unable to add products to cart.

## Solution Steps

### Step 1: Run Diagnostics (RECOMMENDED)
Open in your browser:
```
http://localhost/casmart-master/cart_diagnostics.php
```

This page will:
- ✅ Test database connection
- ✅ Check cart table structure
- ✅ Test cart API endpoints
- ✅ Show detailed error messages
- ✅ Provide specific fix recommendations

### Step 2: Fix Database Structure (if needed)

**Option A: Using PHP Script**
```bash
php fix_cart_database.php
```

**Option B: Using SQL File**
Run this in phpMyAdmin or MySQL:
```bash
mysql -u root -p maniafinds_db < fix_cart_complete.sql
```

### Step 3: Test Cart Functionality

1. Open: `http://localhost/casmart-master/cart_diagnostics.php`
2. Click all test buttons
3. Verify all tests pass (green ✓)

### Step 4: Test on Product Page

1. Go to any product detail page
2. Select size/color (if required)
3. Click "Add to Cart"
4. Check for success notification
5. Verify cart count increases

## Common Issues & Fixes

### Issue 1: Database Connection Error
**Solution:** 
- Start XAMPP (Apache + MySQL)
- Check database credentials in `config/database.php`

### Issue 2: Missing Cart Table Columns
**Solution:**
- Run `fix_cart_database.php`
- Or manually run `fix_cart_complete.sql`

### Issue 3: Session Not Working
**Solution:**
- Clear browser cache
- Check browser console (F12) for errors
- Verify session_id in sessionStorage

### Issue 4: JSON Parse Error
**Solution:**
- Check `cart_errors.log` file
- Look for PHP errors in Apache error log

## Updated Files

The following files have been fixed:

1. ✅ `api/cart.php` - Added session support, better error handling, logging
2. ✅ `product_detail.php` - Fixed addToCart function
3. ✅ `assets/js/cart.js` - Improved session handling
4. ✅ `index.php` - Removed cart buttons from homepage

## Key Improvements

- ✅ Session management fixed
- ✅ Better NULL handling for size/color
- ✅ Comprehensive error logging
- ✅ Diagnostic tools included
- ✅ Better user feedback

## Testing Checklist

- [ ] Can add product without size/color
- [ ] Can add product with size only
- [ ] Can add product with color only  
- [ ] Can add product with both size and color
- [ ] Cart count updates correctly
- [ ] Cart persists across page refreshes
- [ ] Multiple items can be added
- [ ] Quantity can be updated
- [ ] Items can be removed

## Need Help?

1. Check browser console (F12) for JavaScript errors
2. Check `cart_errors.log` for PHP errors
3. Run `cart_diagnostics.php` for detailed testing
4. Check Apache error logs in XAMPP

## Quick Start Commands

```bash
# Start XAMPP services
# Open XAMPP Control Panel and start Apache + MySQL

# Test database connection
php -r "require 'config/database.php'; new Database(); echo 'Connected!';"

# Fix cart database
php fix_cart_database.php

# Run diagnostics
# Open: http://localhost/casmart-master/cart_diagnostics.php
```

## Success Indicators

When everything is working, you should see:
- ✅ "Product added to cart successfully!" notification
- ✅ Cart count badge increases
- ✅ No errors in browser console
- ✅ All diagnostic tests pass

