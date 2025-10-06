<?php
// Comprehensive cart database fix script
require_once 'config/database.php';

try {
    $db = new Database();
    
    echo "Fixing cart database structure...\n";
    
    // 1. Add missing columns if they don't exist
    $columns_to_add = [
        'size' => 'VARCHAR(50) DEFAULT NULL',
        'color' => 'VARCHAR(50) DEFAULT NULL',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    foreach ($columns_to_add as $column => $definition) {
        try {
            $db->query("ALTER TABLE cart ADD COLUMN `$column` $definition");
            $db->execute();
            echo "Added column: $column\n";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                echo "Column $column already exists\n";
            } else {
                echo "Error adding column $column: " . $e->getMessage() . "\n";
            }
        }
    }
    
    // 2. Add indexes for better performance
    $indexes = [
        'idx_cart_session' => 'session_id',
        'idx_cart_user' => 'user_id',
        'idx_cart_product' => 'product_id',
        'idx_cart_size_color' => 'size, color'
    ];
    
    foreach ($indexes as $index_name => $columns) {
        try {
            $db->query("CREATE INDEX `$index_name` ON cart ($columns)");
            $db->execute();
            echo "Added index: $index_name\n";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
                echo "Index $index_name already exists\n";
            } else {
                echo "Error adding index $index_name: " . $e->getMessage() . "\n";
            }
        }
    }
    
    // 3. Update existing data to populate new columns
    try {
        $db->query("UPDATE cart SET size = selected_size WHERE selected_size IS NOT NULL AND size IS NULL");
        $db->execute();
        echo "Updated size column from selected_size\n";
    } catch (Exception $e) {
        echo "Note: selected_size column may not exist: " . $e->getMessage() . "\n";
    }
    
    try {
        $db->query("UPDATE cart SET color = selected_color WHERE selected_color IS NOT NULL AND color IS NULL");
        $db->execute();
        echo "Updated color column from selected_color\n";
    } catch (Exception $e) {
        echo "Note: selected_color column may not exist: " . $e->getMessage() . "\n";
    }
    
    // 4. Test the cart functionality
    echo "\nTesting cart functionality...\n";
    
    // Test insert
    $test_session = 'test_' . time();
    $db->query("INSERT INTO cart (session_id, product_id, size, color, quantity, created_at) 
               VALUES (:session_id, :product_id, :size, :color, :quantity, NOW())");
    $db->bind(':session_id', $test_session);
    $db->bind(':product_id', 1);
    $db->bind(':size', 'Large');
    $db->bind(':color', 'Red');
    $db->bind(':quantity', 2);
    
    if ($db->execute()) {
        echo "✓ Test insert successful\n";
        
        // Test select
        $db->query("SELECT * FROM cart WHERE session_id = :session_id");
        $db->bind(':session_id', $test_session);
        $result = $db->single();
        
        if ($result) {
            echo "✓ Test select successful\n";
            echo "  - Size: " . ($result['size'] ?? 'NULL') . "\n";
            echo "  - Color: " . ($result['color'] ?? 'NULL') . "\n";
            echo "  - Quantity: " . $result['quantity'] . "\n";
        } else {
            echo "✗ Test select failed\n";
        }
        
        // Clean up test data
        $db->query("DELETE FROM cart WHERE session_id = :session_id");
        $db->bind(':session_id', $test_session);
        $db->execute();
        echo "✓ Test data cleaned up\n";
        
    } else {
        echo "✗ Test insert failed\n";
    }
    
    echo "\nCart database fix completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
