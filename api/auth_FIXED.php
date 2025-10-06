<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // TODO: Change to specific domain in production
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
            $email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);
            $password = $input['password'] ?? '';
            $session_id = $input['session_id'] ?? '';
            
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                exit;
            }
            
            if (empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Email and password are required']);
                exit;
            }
            
            // Get user from database
            $db->query("SELECT * FROM users WHERE email = :email");
            $db->bind(':email', $email);
            $user = $db->single();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Password is correct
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
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
            }
            
        } elseif ($action === 'register') {
            $name = trim($input['name'] ?? '');
            $email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);
            $phone = trim($input['phone'] ?? '');
            $address = trim($input['address'] ?? '');
            $password = $input['password'] ?? '';
            $session_id = $input['session_id'] ?? '';
            
            // Validate inputs
            if (empty($name) || empty($email) || empty($phone) || empty($address) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'All fields are required']);
                exit;
            }
            
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                exit;
            }
            
            // Validate password strength
            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
                exit;
            }
            
            // Validate phone number (basic check)
            if (!preg_match('/^[0-9+\-() ]{8,20}$/', $phone)) {
                echo json_encode(['success' => false, 'message' => 'Invalid phone number format']);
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
            
            // Hash password using bcrypt
            $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            
            // Create new user
            $db->query("INSERT INTO users (name, email, phone, address, password_hash) 
                       VALUES (:name, :email, :phone, :address, :password_hash)");
            $db->bind(':name', $name);
            $db->bind(':email', $email);
            $db->bind(':phone', $phone);
            $db->bind(':address', $address);
            $db->bind(':password_hash', $password_hash);
            $db->execute();
            
            $user_id = $db->lastInsertId();
            
            // Get the created user
            $db->query("SELECT id, name, email, phone, address, created_at FROM users WHERE id = :id");
            $db->bind(':id', $user_id);
            $user = $db->single();
            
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
    // Log error for debugging (don't expose to user)
    error_log('Auth Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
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
        
        foreach ($guest_items as $item) {
            // Check if user already has this product with same variant/size/color in cart
            $db->query("SELECT * FROM cart 
                       WHERE user_id = :user_id 
                       AND product_id = :product_id 
                       AND COALESCE(variation_id, 0) = COALESCE(:variation_id, 0)
                       AND COALESCE(selected_size, '') = COALESCE(:size, '')
                       AND COALESCE(selected_color, '') = COALESCE(:color, '')");
            $db->bind(':user_id', $user_id);
            $db->bind(':product_id', $item['product_id']);
            $db->bind(':variation_id', $item['variation_id']);
            $db->bind(':size', $item['selected_size']);
            $db->bind(':color', $item['selected_color']);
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
            'message' => $merged_count > 0 ? "Successfully merged $merged_count items to your cart" : "Cart merged"
        ];
        
    } catch (Exception $e) {
        error_log('Cart merge error: ' . $e->getMessage());
        return ['count' => 0, 'message' => 'Error merging cart'];
    }
}
?>
