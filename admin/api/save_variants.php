<?php
session_start();
header('Content-Type: application/json');

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

try {
    require_once '../../config/database.php';
    $db = new Database();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['product_id']) || !isset($input['variants'])) {
        throw new Exception('Invalid input data');
    }
    
    $product_id = intval($input['product_id']);
    $variants = $input['variants'];
    
    // Validate product exists
    $db->query("SELECT id FROM products WHERE id = :id");
    $db->bind(':id', $product_id);
    $product = $db->single();
    
    if (!$product) {
        throw new Exception('Product not found');
    }
    
    // Delete existing variants
    $db->query("DELETE FROM product_variants WHERE product_id = :product_id");
    $db->bind(':product_id', $product_id);
    $db->execute();
    
    // Insert new variants
    foreach ($variants as $variant) {
        $db->query("INSERT INTO product_variants (product_id, variant_name, variant_value, price, original_price, stock_quantity, sku, status) VALUES (:product_id, :variant_name, :variant_value, :price, :original_price, :stock_quantity, :sku, :status)");
        $db->bind(':product_id', $product_id);
        $db->bind(':variant_name', $variant['variant_display_name'] ?? $variant['name']);
        $db->bind(':variant_value', $variant['value']);
        $db->bind(':price', floatval($variant['price']));
        $db->bind(':original_price', !empty($variant['original_price']) ? floatval($variant['original_price']) : null);
        $db->bind(':stock_quantity', intval($variant['stock']));
        $db->bind(':sku', $variant['sku'] ?? '');
        $db->bind(':status', $variant['status'] ?? 'active');
        
        if (!$db->execute()) {
            throw new Exception('Failed to save variant');
        }
    }
    
    $response['success'] = true;
    $response['message'] = 'Variants saved successfully';
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
