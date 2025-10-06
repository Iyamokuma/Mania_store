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
        $user_id = $input['user_id'] ?? ($_SESSION['user_id'] ?? null); // Get from input or session
        
        if (empty($reference) || !$order_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid payment reference']);
            exit;
        }
        
        // Get order details first
        $db->query("SELECT * FROM orders WHERE id = :order_id");
        $db->bind(':order_id', $order_id);
        $order = $db->single();
        
        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }
        
        // Check if payment already verified
        if ($order['payment_status'] === 'paid') {
            echo json_encode([
                'success' => true,
                'message' => 'Payment already verified',
                'order_id' => $order_id,
                'reference' => $reference
            ]);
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
        
        // Verify amount matches (convert from kobo to naira)
        $paid_amount = $transaction['amount'] / 100;
        
        if (abs($order['total_amount'] - $paid_amount) > 0.01) {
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
            
            // Get order items
            $db->query("
                SELECT oi.product_id, oi.quantity 
                FROM order_items oi 
                WHERE oi.order_id = :order_id
            ");
            $db->bind(':order_id', $order_id);
            $order_items = $db->resultset();
            
            // Update product stock (ONLY HERE - single source of truth)
            foreach ($order_items as $item) {
                // Check if stock is sufficient before decrementing
                $db->query("SELECT stock_quantity FROM products WHERE id = :id");
                $db->bind(':id', $item['product_id']);
                $product = $db->single();
                
                if ($product['stock_quantity'] < $item['quantity']) {
                    throw new Exception('Insufficient stock for product ID: ' . $item['product_id']);
                }
                
                $db->query("UPDATE products 
                           SET stock_quantity = stock_quantity - :quantity 
                           WHERE id = :id AND stock_quantity >= :quantity");
                $db->bind(':quantity', $item['quantity']);
                $db->bind(':id', $item['product_id']);
                $db->execute();
                
                if ($db->rowCount() === 0) {
                    throw new Exception('Failed to update stock for product ID: ' . $item['product_id']);
                }
            }
            
            // Clear user's cart (check both user_id and session from order)
            if ($user_id) {
                $db->query("DELETE FROM cart WHERE user_id = :user_id");
                $db->bind(':user_id', $user_id);
                $db->execute();
            } elseif (!empty($order['session_id'])) {
                $db->query("DELETE FROM cart WHERE session_id = :session_id");
                $db->bind(':session_id', $order['session_id']);
                $db->execute();
            }
            
            // Log payment transaction
            $db->query("INSERT INTO payment_transactions 
                       (order_id, reference, amount, currency, status, payment_method, gateway_response) 
                       VALUES (:order_id, :reference, :amount, :currency, 'success', 'paystack', :response)");
            $db->bind(':order_id', $order_id);
            $db->bind(':reference', $reference);
            $db->bind(':amount', $paid_amount);
            $db->bind(':currency', $transaction['currency']);
            $db->bind(':response', json_encode($transaction));
            $db->execute();
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Payment verified successfully',
                'order_id' => $order_id,
                'order_number' => $order['order_number'],
                'reference' => $reference
            ]);
            
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
    }
    
} catch (Exception $e) {
    error_log('Payment verification error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Payment verification failed. Please contact support.']);
}
?>
