<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart Diagnostics</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        h1 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
        h2 { color: #667eea; margin-top: 30px; }
        .test-section { background: #f8f9fa; padding: 20px; margin: 15px 0; border-radius: 8px; border-left: 4px solid #667eea; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        button { padding: 12px 24px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; margin: 5px; }
        button:hover { background: #5568d3; }
        pre { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 5px; overflow: auto; font-size: 12px; }
        .result { margin-top: 15px; padding: 15px; background: white; border-radius: 5px; border: 1px solid #ddd; }
        .status-badge { display: inline-block; padding: 5px 10px; border-radius: 15px; font-size: 12px; margin: 5px 0; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-error { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛒 Cart System Diagnostics</h1>
        <p>This page will help diagnose and fix cart issues.</p>

        <!-- Server-side Tests -->
        <h2>📋 Server-Side Tests</h2>
        
        <div class="test-section">
            <h3>✅ Test 1: Database Connection</h3>
            <?php
            try {
                require_once 'config/database.php';
                $db = new Database();
                echo '<span class="success">✓ Database connected successfully</span><br>';
                
                // Check products table
                $db->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
                $result = $db->single();
                echo '<span class="success">✓ Found ' . $result['count'] . ' active products</span><br>';
                
            } catch (Exception $e) {
                echo '<span class="error">✗ Database error: ' . $e->getMessage() . '</span>';
            }
            ?>
        </div>

        <div class="test-section">
            <h3>✅ Test 2: Cart Table Structure</h3>
            <?php
            try {
                $db->query("DESCRIBE cart");
                $columns = $db->resultset();
                echo '<span class="success">✓ Cart table exists with ' . count($columns) . ' columns</span><br>';
                echo '<details><summary>Show columns</summary><pre>';
                foreach ($columns as $col) {
                    echo sprintf("%-20s %-20s %s\n", $col['Field'], $col['Type'], $col['Null']);
                }
                echo '</pre></details>';
                
                // Check for required columns
                $required_columns = ['id', 'session_id', 'product_id', 'quantity', 'size', 'color'];
                $existing_columns = array_column($columns, 'Field');
                $missing = array_diff($required_columns, $existing_columns);
                
                if (empty($missing)) {
                    echo '<span class="success">✓ All required columns present</span>';
                } else {
                    echo '<span class="error">✗ Missing columns: ' . implode(', ', $missing) . '</span><br>';
                    echo '<span class="warning">⚠ Run fix_cart_complete.sql to add missing columns</span>';
                }
                
            } catch (Exception $e) {
                echo '<span class="error">✗ Error: ' . $e->getMessage() . '</span>';
            }
            ?>
        </div>

        <div class="test-section">
            <h3>✅ Test 3: PHP Session</h3>
            <?php
            echo '<span class="success">✓ Session ID: ' . session_id() . '</span><br>';
            echo '<span class="success">✓ Session status: ' . (session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive') . '</span>';
            ?>
        </div>

        <!-- Client-side Tests -->
        <h2>💻 Client-Side Tests</h2>

        <div class="test-section">
            <h3>Test 4: Cart API - Add Product</h3>
            <button onclick="testAddToCart()">Test Add to Cart</button>
            <div id="addResult" class="result" style="display:none;"></div>
        </div>

        <div class="test-section">
            <h3>Test 5: Cart API - Get Count</h3>
            <button onclick="testGetCount()">Test Get Cart Count</button>
            <div id="countResult" class="result" style="display:none;"></div>
        </div>

        <div class="test-section">
            <h3>Test 6: Cart API - Get Items</h3>
            <button onclick="testGetItems()">Test Get Cart Items</button>
            <div id="itemsResult" class="result" style="display:none;"></div>
        </div>

        <div class="test-section">
            <h3>Test 7: Add Product with Size & Color</h3>
            <button onclick="testAddWithOptions()">Test with Options</button>
            <div id="optionsResult" class="result" style="display:none;"></div>
        </div>

        <h2>🔧 Quick Fixes</h2>
        <div class="test-section">
            <p>If tests are failing, try these fixes:</p>
            <ol>
                <li><strong>Database Structure:</strong> Run <code>fix_cart_complete.sql</code> or <code>fix_cart_database.php</code></li>
                <li><strong>PHP Errors:</strong> Check <code>cart_errors.log</code> in the root directory</li>
                <li><strong>Browser Console:</strong> Press F12 and check for JavaScript errors</li>
                <li><strong>Session Issues:</strong> Clear browser cache and cookies</li>
            </ol>
        </div>
    </div>

    <script>
        // Initialize session
        if (!sessionStorage.getItem('cart_session')) {
            sessionStorage.setItem('cart_session', 'cart_' + Math.random().toString(36).substr(2, 9));
        }
        console.log('Cart Session ID:', sessionStorage.getItem('cart_session'));

        async function testAddToCart() {
            const resultDiv = document.getElementById('addResult');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<p>⏳ Testing...</p>';
            
            const testData = {
                action: 'add',
                product_id: 1,
                quantity: 1,
                session_id: sessionStorage.getItem('cart_session')
            };
            
            console.log('Sending:', testData);
            
            try {
                const response = await fetch('api/cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(testData)
                });
                
                console.log('Response status:', response.status);
                const text = await response.text();
                console.log('Response text:', text);
                
                const data = JSON.parse(text);
                console.log('Parsed data:', data);
                
                if (data.success) {
                    resultDiv.innerHTML = `
                        <span class="success">✓ Success!</span><br>
                        <strong>Message:</strong> ${data.message}<br>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                } else {
                    resultDiv.innerHTML = `
                        <span class="error">✗ Failed</span><br>
                        <strong>Error:</strong> ${data.message}<br>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                }
            } catch (error) {
                console.error('Error:', error);
                resultDiv.innerHTML = `<span class="error">✗ Error: ${error.message}</span>`;
            }
        }

        async function testGetCount() {
            const resultDiv = document.getElementById('countResult');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<p>⏳ Testing...</p>';
            
            try {
                const url = `api/cart.php?action=count&session_id=${sessionStorage.getItem('cart_session')}`;
                console.log('Fetching:', url);
                
                const response = await fetch(url);
                const data = await response.json();
                console.log('Count data:', data);
                
                if (data.success) {
                    resultDiv.innerHTML = `
                        <span class="success">✓ Success!</span><br>
                        <strong>Cart Count:</strong> ${data.count} items<br>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                } else {
                    resultDiv.innerHTML = `<span class="error">✗ Failed: ${data.message}</span>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<span class="error">✗ Error: ${error.message}</span>`;
            }
        }

        async function testGetItems() {
            const resultDiv = document.getElementById('itemsResult');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<p>⏳ Testing...</p>';
            
            try {
                const url = `api/cart.php?action=get&session_id=${sessionStorage.getItem('cart_session')}`;
                const response = await fetch(url);
                const data = await response.json();
                console.log('Items data:', data);
                
                if (data.success) {
                    resultDiv.innerHTML = `
                        <span class="success">✓ Success!</span><br>
                        <strong>Items:</strong> ${data.items.length}<br>
                        <strong>Total:</strong> ₦${data.total}<br>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                } else {
                    resultDiv.innerHTML = `<span class="error">✗ Failed: ${data.message}</span>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<span class="error">✗ Error: ${error.message}</span>`;
            }
        }

        async function testAddWithOptions() {
            const resultDiv = document.getElementById('optionsResult');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<p>⏳ Testing...</p>';
            
            const testData = {
                action: 'add',
                product_id: 1,
                quantity: 2,
                size: 'Large',
                color: 'Red',
                session_id: sessionStorage.getItem('cart_session')
            };
            
            console.log('Sending with options:', testData);
            
            try {
                const response = await fetch('api/cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(testData)
                });
                
                const data = await response.json();
                console.log('Response with options:', data);
                
                if (data.success) {
                    resultDiv.innerHTML = `
                        <span class="success">✓ Success!</span><br>
                        <strong>Added:</strong> Product 1, Size: Large, Color: Red<br>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                } else {
                    resultDiv.innerHTML = `
                        <span class="error">✗ Failed</span><br>
                        <strong>Error:</strong> ${data.message}<br>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                }
            } catch (error) {
                resultDiv.innerHTML = `<span class="error">✗ Error: ${error.message}</span>`;
            }
        }
    </script>
</body>
</html>

