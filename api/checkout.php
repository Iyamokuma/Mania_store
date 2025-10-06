<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

try {
    $db = new Database();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $customer_name = $input['customer_name'] ?? '';
        $customer_email = $input['customer_email'] ?? '';
        $customer_phone = $input['customer_phone'] ?? '';
        $customer_address = $input['customer_address'] ?? '';
        $session_id = $input['session_id'] ?? '';
        
        if (empty($customer_name) || empty($customer_email) || empty($customer_phone) || empty($customer_address)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }
        
        // Get cart items
        $db->query("
            SELECT c.*, p.name, p.price 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.session_id = :session_id
        ");
        $db->bind(':session_id', $session_id);
        $cart_items = $db->resultset();
        
        if (empty($cart_items)) {
            echo json_encode(['success' => false, 'message' => 'Cart is empty']);
            exit;
        }
        
        // Calculate total
        $total_amount = 0;
        foreach ($cart_items as $item) {
            $total_amount += $item['price'] * $item['quantity'];
        }
        
        // Generate order number
        $order_number = 'MF' . date('Ymd') . rand(1000, 9999);
        
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Create order
            $db->query("
                INSERT INTO orders (order_number, customer_name, customer_email, customer_phone, customer_address, total_amount, payment_status, order_status) 
                VALUES (:order_number, :customer_name, :customer_email, :customer_phone, :customer_address, :total_amount, 'pending', 'pending')
            ");
            $db->bind(':order_number', $order_number);
            $db->bind(':customer_name', $customer_name);
            $db->bind(':customer_email', $customer_email);
            $db->bind(':customer_phone', $customer_phone);
            $db->bind(':customer_address', $customer_address);
            $db->bind(':total_amount', $total_amount);
            $db->execute();
            
            $order_id = $db->lastInsertId();
            
            // Create order items
            foreach ($cart_items as $item) {
                $db->query("
                    INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal) 
                    VALUES (:order_id, :product_id, :product_name, :product_price, :quantity, :subtotal)
                ");
                $db->bind(':order_id', $order_id);
                $db->bind(':product_id', $item['product_id']);
                $db->bind(':product_name', $item['name']);
                $db->bind(':product_price', $item['price']);
                $db->bind(':quantity', $item['quantity']);
                $db->bind(':subtotal', $item['price'] * $item['quantity']);
                $db->execute();
                
                // Update product stock
                $db->query("UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :id");
                $db->bind(':quantity', $item['quantity']);
                $db->bind(':id', $item['product_id']);
                $db->execute();
            }
            
            // Clear cart
            $db->query("DELETE FROM cart WHERE session_id = :session_id");
            $db->bind(':session_id', $session_id);
            $db->execute();
            
            $db->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Order placed successfully',
                'order_number' => $order_number,
                'order_id' => $order_id
            ]);
            
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>