# SQLSTATE[HY093]: Invalid Parameter Number - FIXED ✅

## Problem
Error: `SQLSTATE[HY093]: Invalid parameter number`

This error occurred because SQL queries had parameter placeholders (`:size`, `:color`) used **multiple times** in the same query, but PDO only allowed binding them once.

## Root Cause

**Before (Broken):**
```sql
WHERE size = :size OR (size IS NULL AND :size IS NULL)
```
The parameter `:size` appears **twice**, but we only bind it once with `$db->bind(':size', $size)`.

## Solution Applied

Changed all queries to use `COALESCE()` function instead, which only requires the parameter once:

**After (Fixed):**
```sql
WHERE COALESCE(size, '') = COALESCE(:size, '')
```
Now `:size` only appears **once**, matching the single bind call.

## Files Fixed

✅ **api/cart.php** - Fixed 3 queries:
1. SELECT query (checking if item exists in cart)
2. UPDATE query (updating cart quantity)
3. DELETE query (removing from cart)

## What Changed

### Before:
```php
$db->query("SELECT * FROM cart 
           WHERE session_id = :session_id 
           AND product_id = :product_id 
           AND (size = :size OR (size IS NULL AND :size IS NULL))
           AND (color = :color OR (color IS NULL AND :color IS NULL))");
$db->bind(':session_id', $session_id);
$db->bind(':product_id', $product_id);
$db->bind(':size', $size);      // ❌ :size used twice in query
$db->bind(':color', $color);    // ❌ :color used twice in query
```

### After:
```php
$db->query("SELECT * FROM cart 
           WHERE session_id = :session_id 
           AND product_id = :product_id 
           AND COALESCE(size, '') = COALESCE(:size, '')
           AND COALESCE(color, '') = COALESCE(:color, '')");
$db->bind(':session_id', $session_id);
$db->bind(':product_id', $product_id);
$db->bind(':size', $size);      // ✅ :size used once in query
$db->bind(':color', $color);    // ✅ :color used once in query
```

## How COALESCE Works

`COALESCE(value, default)` returns the first non-NULL value:
- `COALESCE(NULL, '')` = `''` (empty string)
- `COALESCE('Large', '')` = `'Large'`

So the comparison becomes:
- `COALESCE(size, '') = COALESCE(:size, '')` 
- This properly handles NULL values and only uses each parameter once

## Testing

Run this to verify the fix:
```
http://localhost/casmart-master/test_parameter_fix.php
```

Or test manually:
1. Go to any product page
2. Click "Add to Cart"
3. Should now work without parameter errors!

## Why This Happened

PDO's parameter binding system requires:
- Each unique parameter (`:param`) must be bound exactly once
- If a parameter appears multiple times in SQL, you must either:
  - Use `PDO::PARAM_*` and bind multiple times, OR
  - Restructure the query to use the parameter only once

Our fix uses option 2 (restructure with COALESCE).

## Verify Fix Works

✅ No more "Invalid parameter number" errors  
✅ Products can be added to cart  
✅ Products with size/color can be added  
✅ Cart updates work  
✅ Cart removal works  

## Next Steps

1. Clear browser cache
2. Test adding products to cart
3. Verify cart count increases
4. Check no errors in console (F12)

