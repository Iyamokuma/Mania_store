<?php
session_start();
header('Content-Type: application/json');

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

try {
    require_once '../../config/database.php';
    $db = new Database();
    
    $product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
    
    if (!$product_id) {
        throw new Exception('Product ID is required');
    }
    
    // Get variants for the product
    $db->query("SELECT * FROM product_variants WHERE product_id = :product_id ORDER BY id ASC");
    $db->bind(':product_id', $product_id);
    $variants = $db->resultset();
    
    $response['success'] = true;
    $response['variants'] = $variants;
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
