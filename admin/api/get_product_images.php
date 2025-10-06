<?php
header('Content-Type: application/json');

require_once '../../config/database.php';

try {
    $product_id = $_GET['product_id'] ?? 0;
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        exit;
    }
    
    $db = new Database();
    $db->query("SELECT id, product_id, image_path, alt_text, sort_order FROM product_images WHERE product_id = :product_id ORDER BY sort_order ASC, id ASC");
    $db->bind(':product_id', $product_id);
    $images = $db->resultset();
    
    echo json_encode([
        'success' => true,
        'images' => $images
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>

