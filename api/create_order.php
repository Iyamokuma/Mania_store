<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

session_start();
require_once '../config/database.php';

try {
    $db = new Database();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'User not logged in']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        $customer_name = $input['customer_name'] ?? '';
        $customer_email = $input['customer_email'] ?? '';
        $customer_phone = $input['customer_phone'] ?? '';
        $customer_address = $input['customer_address'] ?? '';
        $payment_method = $input['payment_method'] ?? 'paystack';
        
        if (empty($customer_name) || empty($customer_email) || empty($customer_phone) || empty($customer_address)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }
        
        // Get cart items
        $db->query("
            SELECT c.*, p.name, p.price 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = :user_id
        ");
        $db->bind(':user_id', $_SESSION['user_id']);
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
                INSERT INTO orders (order_number, customer_name, customer_email, customer_phone, customer_address, total_amount, payment_status, order_status, payment_method) 
                VALUES (:order_number, :customer_name, :customer_email, :customer_phone, :customer_address, :total_amount, 'pending', 'pending', :payment_method)
            ");
            $db->bind(':order_number', $order_number);
            $db->bind(':customer_name', $customer_name);
            $db->bind(':customer_email', $customer_email);
            $db->bind(':customer_phone', $customer_phone);
            $db->bind(':customer_address', $customer_address);
            $db->bind(':total_amount', $total_amount);
            $db->bind(':payment_method', $payment_method);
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
            }
            
            // Don't clear cart yet - wait for payment confirmation
            // Don't update stock yet - wait for payment confirmation
            
            $db->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Order created successfully',
                'order_number' => $order_number,
                'order_id' => $order_id,
                'total_amount' => $total_amount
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
