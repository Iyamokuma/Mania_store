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
require_once '../config/paystack.php';

try {
    $db = new Database();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $reference = $input['reference'] ?? '';
        $order_id = $input['order_id'] ?? 0;
        
        if (empty($reference) || !$order_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid payment reference']);
            exit;
        }
        
        // Verify payment with Paystack
        $curl = curl_init();
        
        curl_setopt_array($curl, array(
            CURLOPT_URL => PAYSTACK_VERIFY_URL . $reference,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
                "Content-Type: application/json"
            ],
        ));
        
        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);
        
        if ($err) {
            throw new Exception('Payment verification failed: ' . $err);
        }
        
        $result = json_decode($response, true);
        
        if (!$result['status']) {
            throw new Exception('Payment verification failed: ' . ($result['message'] ?? 'Unknown error'));
        }
        
        $transaction = $result['data'];
        
        // Check if payment was successful
        if ($transaction['status'] !== 'success') {
            echo json_encode(['success' => false, 'message' => 'Payment was not successful']);
            exit;
        }
        
        // Verify amount matches
        $expected_amount = $transaction['amount'] / 100; // Convert from kobo to naira
        
        // Get order details
        $db->query("SELECT * FROM orders WHERE id = :order_id");
        $db->bind(':order_id', $order_id);
        $order = $db->single();
        
        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }
        
        if (abs($order['total_amount'] - $expected_amount) > 0.01) {
            echo json_encode(['success' => false, 'message' => 'Payment amount mismatch']);
            exit;
        }
        
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Update order payment status
            $db->query("
                UPDATE orders 
                SET payment_status = 'paid', 
                    payment_reference = :reference,
                    payment_date = NOW(),
                    order_status = 'processing'
                WHERE id = :order_id
            ");
            $db->bind(':reference', $reference);
            $db->bind(':order_id', $order_id);
            $db->execute();
            
            // Update product stock
            $db->query("
                SELECT oi.product_id, oi.quantity 
                FROM order_items oi 
                WHERE oi.order_id = :order_id
            ");
            $db->bind(':order_id', $order_id);
            $order_items = $db->resultset();
            
            foreach ($order_items as $item) {
                $db->query("UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :id");
                $db->bind(':quantity', $item['quantity']);
                $db->bind(':id', $item['product_id']);
                $db->execute();
            }
            
            // Clear user's cart
            $db->query("DELETE FROM cart WHERE user_id = :user_id");
            $db->bind(':user_id', $_SESSION['user_id']);
            $db->execute();
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Payment verified successfully',
                'order_id' => $order_id,
                'reference' => $reference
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
