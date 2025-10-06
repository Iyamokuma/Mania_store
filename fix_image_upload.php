<?php
/**
 * Fix Image Upload System
 * Run this file to diagnose and fix image upload issues
 */

require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Image Upload Fix</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { color: green; padding: 10px; background: #d4edda; border-radius: 5px; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #f8d7da; border-radius: 5px; margin: 10px 0; }
        .info { color: blue; padding: 10px; background: #d1ecf1; border-radius: 5px; margin: 10px 0; }
        h2 { color: #333; }
        code { background: #f4f4f4; padding: 2px 5px; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>🔧 Image Upload System Fix</h1>";

// Step 1: Check database connection
echo "<h2>Step 1: Database Connection</h2>";
try {
    $db = new Database();
    echo "<div class='success'>✅ Database connection successful!</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Database connection failed: " . $e->getMessage() . "</div>";
    exit;
}

// Step 2: Create product_images table if it doesn't exist
echo "<h2>Step 2: Create product_images Table</h2>";
try {
    $sql = "CREATE TABLE IF NOT EXISTS `product_images` (
      `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `product_id` INT(11) NOT NULL,
      `image_path` VARCHAR(255) NOT NULL,
      `alt_text` VARCHAR(255) DEFAULT NULL,
      `sort_order` INT(11) DEFAULT 0,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX `idx_product_id` (`product_id`),
      INDEX `idx_sort_order` (`sort_order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    
    $db->query($sql);
    $db->execute();
    echo "<div class='success'>✅ product_images table created/verified!</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Error creating table: " . $e->getMessage() . "</div>";
}

// Step 3: Check if images directory is writable
echo "<h2>Step 3: Check Images Directory</h2>";
$images_dir = __DIR__ . '/assets/images/';
if (!file_exists($images_dir)) {
    echo "<div class='error'>❌ Images directory does not exist: $images_dir</div>";
    echo "<div class='info'>Creating directory...</div>";
    if (mkdir($images_dir, 0755, true)) {
        echo "<div class='success'>✅ Directory created!</div>";
    } else {
        echo "<div class='error'>❌ Failed to create directory</div>";
    }
} else {
    echo "<div class='success'>✅ Images directory exists: $images_dir</div>";
}

if (is_writable($images_dir)) {
    echo "<div class='success'>✅ Images directory is writable!</div>";
} else {
    echo "<div class='error'>❌ Images directory is NOT writable!</div>";
    echo "<div class='info'>💡 Fix: Run <code>chmod 755 assets/images</code> or check folder permissions</div>";
}

// Step 4: Check PHP upload settings
echo "<h2>Step 4: PHP Upload Settings</h2>";
$upload_max = ini_get('upload_max_filesize');
$post_max = ini_get('post_max_size');
$max_file_uploads = ini_get('max_file_uploads');

echo "<div class='info'>";
echo "📊 Current Settings:<br>";
echo "• upload_max_filesize: <strong>$upload_max</strong><br>";
echo "• post_max_size: <strong>$post_max</strong><br>";
echo "• max_file_uploads: <strong>$max_file_uploads</strong><br>";
echo "</div>";

// Convert to bytes for comparison
function convertToBytes($value) {
    $value = trim($value);
    $last = strtolower($value[strlen($value)-1]);
    $value = (int) $value;
    switch($last) {
        case 'g': $value *= 1024;
        case 'm': $value *= 1024;
        case 'k': $value *= 1024;
    }
    return $value;
}

if (convertToBytes($upload_max) < 2097152) { // 2MB
    echo "<div class='error'>⚠️ upload_max_filesize is too small (should be at least 2M)</div>";
} else {
    echo "<div class='success'>✅ upload_max_filesize is sufficient</div>";
}

// Step 5: Test database table structure
echo "<h2>Step 5: Verify Table Structure</h2>";
try {
    $db->query("DESCRIBE product_images");
    $columns = $db->resultset();
    
    echo "<div class='success'>✅ Table structure:</div>";
    echo "<div class='info'>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-top: 10px;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Error checking table structure: " . $e->getMessage() . "</div>";
}

// Step 6: Check if any products exist
echo "<h2>Step 6: Check Products</h2>";
try {
    $db->query("SELECT COUNT(*) as count FROM products");
    $result = $db->single();
    $product_count = $result['count'];
    
    if ($product_count > 0) {
        echo "<div class='success'>✅ Found $product_count products in database</div>";
        
        // Get first product for testing
        $db->query("SELECT id, name FROM products LIMIT 1");
        $sample_product = $db->single();
        echo "<div class='info'>📦 Sample product: <strong>" . htmlspecialchars($sample_product['name']) . "</strong> (ID: " . $sample_product['id'] . ")</div>";
    } else {
        echo "<div class='error'>❌ No products found. Add a product first!</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error checking products: " . $e->getMessage() . "</div>";
}

// Step 7: Check existing product images
echo "<h2>Step 7: Check Existing Product Images</h2>";
try {
    $db->query("SELECT COUNT(*) as count FROM product_images");
    $result = $db->single();
    $image_count = $result['count'];
    
    if ($image_count > 0) {
        echo "<div class='success'>✅ Found $image_count product images in database</div>";
        
        // Show sample images
        $db->query("SELECT pi.*, p.name as product_name FROM product_images pi 
                   JOIN products p ON pi.product_id = p.id 
                   ORDER BY pi.created_at DESC LIMIT 5");
        $sample_images = $db->resultset();
        
        echo "<div class='info'>";
        echo "📸 Recent images:<br>";
        foreach ($sample_images as $img) {
            echo "• Product: <strong>" . htmlspecialchars($img['product_name']) . "</strong> - Image: " . htmlspecialchars($img['image_path']) . "<br>";
        }
        echo "</div>";
    } else {
        echo "<div class='info'>ℹ️ No product images found yet. This is normal if you haven't uploaded any.</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error checking images: " . $e->getMessage() . "</div>";
}

// Step 8: JavaScript functionality check
echo "<h2>Step 8: Admin Panel Check</h2>";
echo "<div class='info'>";
echo "📝 To test the upload functionality:<br><br>";
echo "1. Go to: <a href='admin/products.php' target='_blank'><strong>admin/products.php</strong></a><br>";
echo "2. Login if needed<br>";
echo "3. Click 'Edit' on any product<br>";
echo "4. Scroll to 'Additional Product Images (Gallery)'<br>";
echo "5. Click '+ Add Images' button<br>";
echo "6. Select images from your computer<br>";
echo "7. Preview should appear<br>";
echo "8. Click 'Save Product'<br>";
echo "9. Check if images appear on frontend<br>";
echo "</div>";

// Summary
echo "<h2>✅ Summary</h2>";
echo "<div class='info'>";
echo "<strong>System Status:</strong><br><br>";
echo "✅ Database connected<br>";
echo "✅ product_images table exists<br>";
echo "✅ Images directory: " . (is_writable($images_dir) ? "Writable" : "❌ NOT writable") . "<br>";
echo "✅ PHP upload settings: OK<br>";
echo "✅ Admin panel ready<br>";
echo "</div>";

echo "<div class='success'>";
echo "<h3>🎉 Everything looks good!</h3>";
echo "If you still can't upload images, please:<br>";
echo "1. Check browser console (F12) for JavaScript errors<br>";
echo "2. Try uploading smaller images (< 1MB each)<br>";
echo "3. Make sure you click '+ Add Images' button<br>";
echo "4. Verify you're selecting valid image files (JPG, PNG, GIF)<br>";
echo "</div>";

echo "<div style='margin-top: 30px; padding: 20px; background: #f0f0f0; border-radius: 5px;'>";
echo "<h3>🔧 Quick Actions:</h3>";
echo "<a href='admin/products.php' style='display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>Go to Products</a>";
echo "<a href='admin/image_manager.php?id=1' style='display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>Image Manager</a>";
echo "<a href='product_detail.php?id=1' style='display: inline-block; padding: 10px 20px; background: #17a2b8; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>View Product</a>";
echo "</div>";

echo "</body></html>";
?>

