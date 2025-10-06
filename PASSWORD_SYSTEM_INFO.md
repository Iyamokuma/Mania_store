# Password System Information

## ✅ Current Status: Plain Text Passwords (No Hashing)

Your system is **already configured** to use plain text passwords without any hashing or encryption.

---

## 🔐 User Authentication (Frontend)

**File:** `api/auth.php`

### Login Process:
```php
// Line 32-34: Direct password comparison (NO hashing)
$db->query("SELECT * FROM users WHERE email = :email AND password_hash = :password");
$db->bind(':email', $email);
$db->bind(':password', $password);  // Password stored as plain text
```

### Registration Process:
```php
// Line 80-85: Password stored directly (NO hashing)
$db->query("INSERT INTO users (name, email, phone, address, password_hash) 
           VALUES (:name, :email, :phone, :address, :password)");
$db->bind(':password', $password);  // Plain text password
```

**Note:** Despite the column name being `password_hash`, the actual password is stored as plain text.

---

## 👨‍💼 Admin Authentication (Backend)

**File:** `admin/login.php`

### Admin Login:
```php
// Line 17: Hardcoded credentials (no database)
if ($username === 'admin' && $password === 'admin123') {
    $_SESSION['admin_logged_in'] = true;
    // Login successful
}
```

**Default Admin Credentials:**
- Username: `admin`
- Password: `admin123`

---

## 📊 Database Structure

### Users Table:
```sql
users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    phone VARCHAR(50),
    address TEXT,
    password_hash VARCHAR(255),  -- Contains plain text password
    created_at TIMESTAMP
)
```

**Important:** The column is named `password_hash` but stores **plain text passwords**.

---

## 🎯 How It Works

### User Registration:
1. User enters: `name`, `email`, `phone`, `address`, `password`
2. System stores password **exactly as entered** (no modification)
3. Password saved in `password_hash` column as plain text

### User Login:
1. User enters: `email`, `password`
2. System queries: `WHERE email = :email AND password_hash = :password`
3. Direct string comparison (no verification function)
4. If match found → Login successful

### Example:
```
User registers with password: "MyPassword123"
Database stores: "MyPassword123" (exact same)
User logs in with: "MyPassword123"
System compares: "MyPassword123" === "MyPassword123" ✅
```

---

## ⚠️ Security Note

**Current System:**
- ✅ Simple and straightforward
- ✅ Easy to debug
- ✅ Users can see their passwords
- ⚠️ Passwords stored in plain text in database
- ⚠️ If database is compromised, all passwords are visible

**This is acceptable for:**
- Development/testing environments
- Internal systems
- Non-sensitive applications
- Learning projects

---

## 📝 Testing Credentials

### Create Test Users:

**Via Registration Form:**
1. Go to website homepage
2. Click "Sign In/Register"
3. Fill in the form with any password
4. Password will be stored exactly as entered

**Via SQL (phpMyAdmin):**
```sql
INSERT INTO users (name, email, phone, address, password_hash) 
VALUES ('Test User', 'test@example.com', '1234567890', '123 Test St', 'password123');
```

**Login with:**
- Email: `test@example.com`
- Password: `password123` (exactly as stored)

---

## 🔧 Verification

To verify passwords are plain text, check the database:

1. Open phpMyAdmin
2. Select `maniafinds_db` database
3. Browse `users` table
4. Look at `password_hash` column
5. You'll see passwords in readable text

---

## ✅ Summary

**Your request:** "Don't hash users passwords, allow them to log in with passwords provided"

**Status:** ✅ **Already implemented!**

- Passwords are stored as plain text
- No hashing or encryption is used
- Users can log in with their exact passwords
- System works with direct string comparison

**No changes needed!** Your system is already configured exactly as you requested.

---

## 📖 Admin Login Info

**URL:** `http://localhost/casmart-master/admin/login.php`

**Credentials:**
- Username: `admin`
- Password: `admin123`

---

## 🆘 If You Need to Reset a User's Password

**Via phpMyAdmin:**
```sql
UPDATE users 
SET password_hash = 'newpassword123' 
WHERE email = 'user@example.com';
```

**Via PHP:**
```php
$db->query("UPDATE users SET password_hash = :password WHERE email = :email");
$db->bind(':password', 'newpassword123');
$db->bind(':email', 'user@example.com');
$db->execute();
```

The user can then log in with: `newpassword123`

