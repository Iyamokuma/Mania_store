<?php
session_start();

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
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        
        if ($action === 'login') {
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';
            $session_id = $input['session_id'] ?? '';
            
            if (empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Email and password are required']);
                exit;
            }
            
            // For demo purposes, we'll use simple authentication
            // In production, you should use proper password hashing and verification
            $db->query("SELECT * FROM users WHERE email = :email AND password_hash = :password");
            $db->bind(':email', $email);
            $db->bind(':password', $password);
            $user = $db->single();
            
            if ($user) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                
                // Remove password from response
                unset($user['password_hash']);
                
                // Merge guest cart with user cart if session_id provided
                if (!empty($session_id)) {
                    $merged_items = mergeGuestCartToUser($db, $session_id, $user['id']);
                    $user['merged_cart_items'] = $merged_items;
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'user' => $user
                ]);
            } else{
                echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
            }
            
        } elseif ($action === 'register') {
            $name = $input['name'] ?? '';
            $email = $input['email'] ?? '';
            $phone = $input['phone'] ?? '';
            $address = $input['address'] ?? '';
            $password = $input['password'] ?? '';
            $session_id = $input['session_id'] ?? '';
            
            if (empty($name) || empty($email) || empty($phone) || empty($address) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'All fields are required']);
                exit;
            }
            
            // Check if email already exists
            $db->query("SELECT id FROM users WHERE email = :email");
            $db->bind(':email', $email);
            $existing = $db->single();
            
            if ($existing) {
                echo json_encode(['success' => false, 'message' => 'Email already registered']);
                exit;
            }
            
            // Create new user
            $db->query("INSERT INTO users (name, email, phone, address, password_hash) VALUES (:name, :email, :phone, :address, :password)");
            $db->bind(':name', $name);
            $db->bind(':email', $email);
            $db->bind(':phone', $phone);
            $db->bind(':address', $address);
            $db->bind(':password', $password);
            $db->execute();
            
            $user_id = $db->lastInsertId();
            
            // Get the created user
            $db->query("SELECT * FROM users WHERE id = :id");
            $db->bind(':id', $user_id);
            $user = $db->single();
            
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            
            // Remove password from response
            unset($user['password_hash']);
            
            // Merge guest cart with user cart if session_id provided
            if (!empty($session_id)) {
                $merged_items = mergeGuestCartToUser($db, $session_id, $user['id']);
                $user['merged_cart_items'] = $merged_items;
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Registration successful',
                'user' => $user
            ]);
            
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Merge guest cart items to user cart
 * @param Database $db Database instance
 * @param string $session_id Guest session ID
 * @param int $user_id User ID
 * @return array Merged items count
 */
function mergeGuestCartToUser($db, $session_id, $user_id) {
    try {
        // Get guest cart items
        $db->query("SELECT * FROM cart WHERE session_id = :session_id");
        $db->bind(':session_id', $session_id);
        $guest_items = $db->resultset();
        
        if (empty($guest_items)) {
            return ['count' => 0, 'message' => 'No guest cart items to merge'];
        }
        
        $merged_count = 0;
        $skipped_count = 0;
        
        foreach ($guest_items as $item) {
            // Check if user already has this product in cart
            $db->query("SELECT * FROM cart WHERE user_id = :user_id AND product_id = :product_id");
            $db->bind(':user_id', $user_id);
            $db->bind(':product_id', $item['product_id']);
            $existing = $db->single();
            
            if ($existing) {
                // User already has this product, update quantity
                $new_quantity = $existing['quantity'] + $item['quantity'];
                $db->query("UPDATE cart SET quantity = :quantity WHERE id = :id");
                $db->bind(':quantity', $new_quantity);
                $db->bind(':id', $existing['id']);
                $db->execute();
                
                // Delete guest cart item
                $db->query("DELETE FROM cart WHERE id = :id");
                $db->bind(':id', $item['id']);
                $db->execute();
                
                $merged_count++;
            } else {
                // User doesn't have this product, transfer it
                $db->query("UPDATE cart SET session_id = NULL, user_id = :user_id WHERE id = :id");
                $db->bind(':user_id', $user_id);
                $db->bind(':id', $item['id']);
                $db->execute();
                
                $merged_count++;
            }
        }
        
        return [
            'count' => $merged_count,
            'skipped' => $skipped_count,
            'message' => "Successfully merged $merged_count items to your cart"
        ];
        
    } catch (Exception $e) {
        return ['count' => 0, 'message' => 'Error merging cart: ' . $e->getMessage()];
    }
}
?>
