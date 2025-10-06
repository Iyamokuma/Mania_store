<?php
/**
 * Automatic Cart Fix Script
 * This script will automatically fix common cart issues
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 Automatic Cart Fix</h1>";
echo "<p>This script will automatically fix common cart issues...</p>";
echo "<hr>";

$fixes_applied = 0;
$errors = 0;

// Fix 1: Check and fix database connection
echo "<h2>Fix 1: Database Connection</h2>";
try {
    require_once 'config/database.php';
    $db = new Database();
    echo "✅ Database connection is working<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    echo "⚠️ Please start MySQL in XAMPP and check config/database.php<br>";
    $errors++;
    exit;
}

// Fix 2: Add missing cart table columns
echo "<h2>Fix 2: Cart Table Structure</h2>";
$columns_to_add = [
    ['name' => 'size', 'definition' => 'VARCHAR(50) DEFAULT NULL', 'after' => 'quantity'],
    ['name' => 'color', 'definition' => 'VARCHAR(50) DEFAULT NULL', 'after' => 'size'],
    ['name' => 'selected_size', 'definition' => 'VARCHAR(50) DEFAULT NULL', 'after' => 'color'],
    ['name' => 'selected_color', 'definition' => 'VARCHAR(50) DEFAULT NULL', 'after' => 'selected_size'],
    ['name' => 'created_at', 'definition' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP', 'after' => 'selected_color'],
    ['name' => 'updated_at', 'definition' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP', 'after' => 'created_at']
];

foreach ($columns_to_add as $col) {
    try {
        // Check if column exists
        $db->query("SHOW COLUMNS FROM cart LIKE '{$col['name']}'");
        $exists = $db->single();
        
        if (!$exists) {
            $sql = "ALTER TABLE cart ADD COLUMN {$col['name']} {$col['definition']}";
            if (isset($col['after'])) {
                $sql .= " AFTER {$col['after']}";
            }
            
            $db->query($sql);
            $db->execute();
            echo "✅ Added column: {$col['name']}<br>";
            $fixes_applied++;
        } else {
            echo "ℹ️ Column {$col['name']} already exists<br>";
        }
    } catch (Exception $e) {
        echo "⚠️ Could not add column {$col['name']}: " . $e->getMessage() . "<br>";
    }
}

// Fix 3: Add indexes
echo "<h2>Fix 3: Database Indexes</h2>";
$indexes = [
    'idx_cart_session' => 'session_id',
    'idx_cart_user' => 'user_id',
    'idx_cart_product' => 'product_id'
];

foreach ($indexes as $index_name => $column) {
    try {
        // Check if index exists
        $db->query("SHOW INDEX FROM cart WHERE Key_name = '$index_name'");
        $exists = $db->single();
        
        if (!$exists) {
            $db->query("CREATE INDEX $index_name ON cart($column)");
            $db->execute();
            echo "✅ Created index: $index_name<br>";
            $fixes_applied++;
        } else {
            echo "ℹ️ Index $index_name already exists<br>";
        }
    } catch (Exception $e) {
        echo "⚠️ Could not create index $index_name: " . $e->getMessage() . "<br>";
    }
}

// Fix 4: Update existing data
echo "<h2>Fix 4: Data Migration</h2>";
try {
    // Check if there are any records with selected_size but no size
    $db->query("SELECT COUNT(*) as count FROM cart WHERE selected_size IS NOT NULL AND (size IS NULL OR size = '')");
    $result = $db->single();
    
    if ($result['count'] > 0) {
        $db->query("UPDATE cart SET size = selected_size WHERE selected_size IS NOT NULL AND (size IS NULL OR size = '')");
        $db->execute();
        echo "✅ Migrated {$result['count']} size values<br>";
        $fixes_applied++;
    } else {
        echo "ℹ️ No size data to migrate<br>";
    }
    
    // Same for color
    $db->query("SELECT COUNT(*) as count FROM cart WHERE selected_color IS NOT NULL AND (color IS NULL OR color = '')");
    $result = $db->single();
    
    if ($result['count'] > 0) {
        $db->query("UPDATE cart SET color = selected_color WHERE selected_color IS NOT NULL AND (color IS NULL OR color = '')");
        $db->execute();
        echo "✅ Migrated {$result['count']} color values<br>";
        $fixes_applied++;
    } else {
        echo "ℹ️ No color data to migrate<br>";
    }
} catch (Exception $e) {
    echo "⚠️ Data migration issue: " . $e->getMessage() . "<br>";
}

// Fix 5: Test cart functionality
echo "<h2>Fix 5: Functionality Test</h2>";
try {
    $test_session = 'autofix_' . time();
    
    // Get first active product
    $db->query("SELECT * FROM products WHERE status = 'active' LIMIT 1");
    $product = $db->single();
    
    if (!$product) {
        echo "⚠️ No active products found to test with<br>";
    } else {
        // Test insert
        $db->query("INSERT INTO cart (session_id, product_id, quantity, created_at) 
                   VALUES (:session_id, :product_id, :quantity, NOW())");
        $db->bind(':session_id', $test_session);
        $db->bind(':product_id', $product['id']);
        $db->bind(':quantity', 1);
        $db->execute();
        
        echo "✅ Cart insert test passed<br>";
        
        // Test select
        $db->query("SELECT * FROM cart WHERE session_id = :session_id");
        $db->bind(':session_id', $test_session);
        $item = $db->single();
        
        if ($item) {
            echo "✅ Cart select test passed<br>";
            
            // Clean up
            $db->query("DELETE FROM cart WHERE session_id = :session_id");
            $db->bind(':session_id', $test_session);
            $db->execute();
            echo "✅ Test cleanup completed<br>";
            $fixes_applied++;
        } else {
            echo "❌ Cart select test failed<br>";
            $errors++;
        }
    }
} catch (Exception $e) {
    echo "❌ Cart test failed: " . $e->getMessage() . "<br>";
    $errors++;
}

// Summary
echo "<hr>";
echo "<h2>📊 Summary</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<p><strong>Fixes Applied:</strong> $fixes_applied</p>";
echo "<p><strong>Errors:</strong> $errors</p>";

if ($errors === 0) {
    echo "<p style='color: green; font-size: 18px; font-weight: bold;'>✅ All fixes applied successfully!</p>";
    echo "<p>Your cart should now be working. Try adding a product to cart.</p>";
    echo "<p><a href='cart_diagnostics.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>Run Full Diagnostics</a></p>";
} else {
    echo "<p style='color: red; font-size: 18px; font-weight: bold;'>⚠️ Some issues remain</p>";
    echo "<p>Please check the errors above and fix them manually.</p>";
}
echo "</div>";

echo "<hr>";
echo "<h2>🔗 Next Steps</h2>";
echo "<ol>";
echo "<li><a href='cart_diagnostics.php'>Run comprehensive diagnostics</a></li>";
echo "<li><a href='product_detail.php?id=1'>Test adding a product to cart</a></li>";
echo "<li>Check browser console (F12) for any JavaScript errors</li>";
echo "</ol>";
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h1, h2 { color: #333; }
    h1 { border-bottom: 3px solid #667eea; padding-bottom: 10px; }
    a { color: #667eea; }
</style>

