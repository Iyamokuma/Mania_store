<?php
/**
 * Quick Category Checker
 * Run this file to see current categories in your database
 * URL: http://localhost/casmart-master/check_categories.php
 */

require_once 'config/database.php';

echo "<html><head><title>Category Checker</title>";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 40px; background: #f5f5f5; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    h1 { color: #667eea; margin-bottom: 30px; }
    .category { padding: 15px; margin: 10px 0; background: #f8f9fa; border-left: 4px solid #667eea; border-radius: 5px; }
    .category-name { font-size: 18px; font-weight: bold; color: #333; }
    .category-desc { color: #666; margin-top: 5px; font-size: 14px; }
    .category-count { color: #667eea; font-size: 14px; margin-top: 5px; }
    .stats { background: #667eea; color: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
    .stats h2 { margin: 0 0 10px 0; }
    .error { background: #e74c3c; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
    .success { background: #2ecc71; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
    .warning { background: #f39c12; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
</style></head><body>";

echo "<div class='container'>";
echo "<h1>📊 Category Checker</h1>";

try {
    $db = new Database();
    
    // Get all categories
    $db->query("SELECT * FROM categories ORDER BY id ASC");
    $categories = $db->resultset();
    
    $total_categories = count($categories);
    
    // Expected categories
    $expected_categories = [
        'Electronics & Gadgets',
        'Fashion & Style',
        'Home & Living',
        'Beauty & Self-Care',
        'Kids & Baby Products',
        'Health & Wellness',
        'Car & Motorbike Accessories',
        'DIY & Home Tools',
        'Sports & Travel',
        'Tech & Office'
    ];
    
    // Check status
    if ($total_categories === 10) {
        echo "<div class='success'>✅ You have exactly 10 categories (Correct!)</div>";
    } else if ($total_categories < 10) {
        echo "<div class='warning'>⚠️ You have {$total_categories} categories. Expected: 10</div>";
    } else {
        echo "<div class='error'>❌ You have {$total_categories} categories. Expected: 10</div>";
    }
    
    // Display statistics
    echo "<div class='stats'>";
    echo "<h2>Statistics</h2>";
    echo "<p>Total Categories: <strong>{$total_categories}</strong></p>";
    
    // Count total products
    $db->query("SELECT COUNT(*) as count FROM products");
    $product_count = $db->single()['count'];
    echo "<p>Total Products: <strong>{$product_count}</strong></p>";
    echo "</div>";
    
    // Display all categories
    echo "<h2>Current Categories</h2>";
    
    foreach ($categories as $index => $category) {
        // Get product count for this category
        $db->query("SELECT COUNT(*) as count FROM products WHERE category = :category");
        $db->bind(':category', $category['name']);
        $cat_products = $db->single()['count'];
        
        // Check if this is an expected category
        $is_expected = in_array($category['name'], $expected_categories);
        $status_icon = $is_expected ? "✅" : "⚠️";
        
        echo "<div class='category' style='border-left-color: " . ($is_expected ? "#2ecc71" : "#f39c12") . "'>";
        echo "<div class='category-name'>{$status_icon} " . ($index + 1) . ". " . htmlspecialchars($category['name']) . "</div>";
        echo "<div class='category-desc'>" . htmlspecialchars($category['description'] ?? 'No description') . "</div>";
        echo "<div class='category-count'>📦 {$cat_products} products | 🖼️ Image: {$category['image']}</div>";
        echo "</div>";
    }
    
    // Check for missing categories
    $current_names = array_column($categories, 'name');
    $missing = array_diff($expected_categories, $current_names);
    
    if (!empty($missing)) {
        echo "<div class='warning'>";
        echo "<h3>⚠️ Missing Categories</h3>";
        echo "<ul>";
        foreach ($missing as $missing_cat) {
            echo "<li>" . htmlspecialchars($missing_cat) . "</li>";
        }
        echo "</ul>";
        echo "<p><strong>Solution:</strong> Run <code>update_categories.sql</code> or <code>categories_fresh_setup.sql</code></p>";
        echo "</div>";
    }
    
    // Check for unexpected categories
    $unexpected = array_diff($current_names, $expected_categories);
    if (!empty($unexpected)) {
        echo "<div class='warning'>";
        echo "<h3>⚠️ Unexpected Categories (Not in your list)</h3>";
        echo "<ul>";
        foreach ($unexpected as $unexp_cat) {
            echo "<li>" . htmlspecialchars($unexp_cat) . "</li>";
        }
        echo "</ul>";
        echo "<p>These categories should be renamed or removed.</p>";
        echo "</div>";
    }
    
    // Final recommendation
    if ($total_categories === 10 && empty($missing) && empty($unexpected)) {
        echo "<div class='success'>";
        echo "<h3>🎉 Perfect! Your categories are correctly configured!</h3>";
        echo "<p>All 10 categories match your requirements.</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<h3>❌ Database Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<hr style='margin: 30px 0;'>";
echo "<p style='text-align: center; color: #666;'>";
echo "<small>Run this file to check your categories anytime: <code>http://localhost/casmart-master/check_categories.php</code></small>";
echo "</p>";

echo "</div></body></html>";
?>
