<?php
// TEMPORARY DEBUG VERSION - Shows actual errors
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

try {
    $db = new Database();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? '';
        $session_id = $_GET['session_id'] ?? '';
        $user_id = $_GET['user_id'] ?? '';
        
        if ($action === 'get') {
            // Get cart items - support both session_id and user_id
            if ($user_id) {
                // Get user's cart
                $db->query("
                    SELECT c.*, p.name, p.price, p.image, (c.quantity * p.price) as subtotal 
                    FROM cart c 
                    JOIN products p ON c.product_id = p.id 
                    WHERE c.user_id = :user_id
                ");
                $db->bind(':user_id', $user_id);
            } else {
                // Get guest cart
                $db->query("
                    SELECT c.*, p.name, p.price, p.image, (c.quantity * p.price) as subtotal 
                    FROM cart c 
                    JOIN products p ON c.product_id = p.id 
                    WHERE c.session_id = :session_id
                ");
                $db->bind(':session_id', $session_id);
            }
            
            $items = $db->resultset();
            $total = array_sum(array_column($items, 'subtotal'));
            
            echo json_encode([
                'success' => true,
                'items' => $items,
                'total' => $total
            ]);
            
        } elseif ($action === 'count') {
            // Get cart count - support both session_id and user_id
            if ($user_id) {
                $db->query("SELECT COUNT(*) as count FROM cart WHERE user_id = :user_id");
                $db->bind(':user_id', $user_id);
            } else {
                $db->query("SELECT COUNT(*) as count FROM cart WHERE session_id = :session_id");
                $db->bind(':session_id', $session_id);
            }
            
            $result = $db->single();
            
            echo json_encode([
                'success' => true,
                'count' => $result['count'] ?? 0
            ]);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        
        if ($action === 'add') {
            $product_id = $input['product_id'] ?? 0;
            $quantity = max(1, intval($input['quantity'] ?? 1));
            $session_id = $input['session_id'] ?? '';
            $user_id = $input['user_id'] ?? '';
            $size = isset($input['size']) && $input['size'] !== '' ? trim($input['size']) : null;
            $color = isset($input['color']) && $input['color'] !== '' ? trim($input['color']) : null;
            
            // Check if product exists and has stock
            $db->query("SELECT * FROM products WHERE id = :id AND status = 'active'");
            $db->bind(':id', $product_id);
            $product = $db->single();
            
            if (!$product) {
                echo json_encode(['success' => false, 'message' => 'Product not found']);
                exit;
            }
            
            if ($product['stock_quantity'] < $quantity) {
                echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
                exit;
            }
            
            // Check if item already in cart (match by product + size + color)
            // Using COALESCE to handle NULL values properly
            if ($user_id) {
                $db->query("SELECT * FROM cart 
                           WHERE user_id = :user_id 
                           AND product_id = :product_id 
                           AND COALESCE(size, '') = :size
                           AND COALESCE(color, '') = :color");
                $db->bind(':user_id', $user_id);
            } else {
                $db->query("SELECT * FROM cart 
                           WHERE session_id = :session_id 
                           AND product_id = :product_id 
                           AND COALESCE(size, '') = :size
                           AND COALESCE(color, '') = :color");
                $db->bind(':session_id', $session_id);
            }
            $db->bind(':product_id', $product_id);
            $db->bind(':size', $size ?? '');
            $db->bind(':color', $color ?? '');
            $existing = $db->single();
            
            if ($existing) {
                // Update quantity
                $new_quantity = $existing['quantity'] + $quantity;
                if ($product['stock_quantity'] < $new_quantity) {
                    echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
                    exit;
                }
                
                $db->query("UPDATE cart SET quantity = :quantity WHERE id = :id");
                $db->bind(':quantity', $new_quantity);
                $db->bind(':id', $existing['id']);
                $db->execute();
            } else {
                // Add new item - insert into both columns for compatibility
                if ($user_id) {
                    $db->query("INSERT INTO cart (user_id, product_id, size, color, selected_size, selected_color, quantity) 
                               VALUES (:user_id, :product_id, :size, :color, :size, :color, :quantity)");
                    $db->bind(':user_id', $user_id);
                } else {
                    $db->query("INSERT INTO cart (session_id, product_id, size, color, selected_size, selected_color, quantity) 
                               VALUES (:session_id, :product_id, :size, :color, :size, :color, :quantity)");
                    $db->bind(':session_id', $session_id);
                }
                $db->bind(':product_id', $product_id);
                $db->bind(':size', $size);
                $db->bind(':color', $color);
                $db->bind(':quantity', $quantity);
                $db->execute();
            }
            
            echo json_encode(['success' => true, 'message' => 'Product added to cart']);
            
        } elseif ($action === 'update') {
            $product_id = $input['product_id'] ?? 0;
            $quantity = max(1, intval($input['quantity'] ?? 1));
            $session_id = $input['session_id'] ?? '';
            $user_id = $input['user_id'] ?? '';
            $size = $input['size'] ?? null;
            $color = $input['color'] ?? null;
            
            // Check stock
            $db->query("SELECT stock_quantity FROM products WHERE id = :id");
            $db->bind(':id', $product_id);
            $product = $db->single();
            
            if ($product && $product['stock_quantity'] < $quantity) {
                echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
                exit;
            }
            
            // Update cart item - matches size and color
            if ($user_id) {
                $db->query("UPDATE cart 
                           SET quantity = :quantity 
                           WHERE user_id = :user_id 
                           AND product_id = :product_id
                           AND COALESCE(size, '') = :size
                           AND COALESCE(color, '') = :color");
                $db->bind(':user_id', $user_id);
            } else {
                $db->query("UPDATE cart 
                           SET quantity = :quantity 
                           WHERE session_id = :session_id 
                           AND product_id = :product_id
                           AND COALESCE(size, '') = :size
                           AND COALESCE(color, '') = :color");
                $db->bind(':session_id', $session_id);
            }
            $db->bind(':quantity', $quantity);
            $db->bind(':product_id', $product_id);
            $db->bind(':size', $size ?? '');
            $db->bind(':color', $color ?? '');
            $db->execute();
            
            echo json_encode(['success' => true]);
            
        } elseif ($action === 'remove') {
            $product_id = $input['product_id'] ?? 0;
            $session_id = $input['session_id'] ?? '';
            $user_id = $input['user_id'] ?? '';
            $size = $input['size'] ?? null;
            $color = $input['color'] ?? null;
            
            // Remove cart item - matches size and color
            if ($user_id) {
                $db->query("DELETE FROM cart 
                           WHERE user_id = :user_id 
                           AND product_id = :product_id
                           AND COALESCE(size, '') = :size
                           AND COALESCE(color, '') = :color");
                $db->bind(':user_id', $user_id);
            } else {
                $db->query("DELETE FROM cart 
                           WHERE session_id = :session_id 
                           AND product_id = :product_id
                           AND COALESCE(size, '') = :size
                           AND COALESCE(color, '') = :color");
                $db->bind(':session_id', $session_id);
            }
            $db->bind(':product_id', $product_id);
            $db->bind(':size', $size ?? '');
            $db->bind(':color', $color ?? '');
            $db->execute();
            
            echo json_encode(['success' => true]);
        }
    }
    
} catch (Exception $e) {
    // DEBUG MODE - Show the actual error
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>
