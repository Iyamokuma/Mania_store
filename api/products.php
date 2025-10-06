<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

$db = new Database();

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            // Get single product
            $id = intval($_GET['id']);
            $db->query("SELECT * FROM products WHERE id = :id AND status = 'active'");
            $db->bind(':id', $id);
            $product = $db->single();
            
            if ($product) {
                echo json_encode(['success' => true, 'product' => $product]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Product not found']);
            }
        } else {
            // Get all products
            $category = $_GET['category'] ?? '';
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            
            $query = "SELECT * FROM products WHERE status = 'active'";
            if ($category) {
                $query .= " AND category = :category";
            }
            $query .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            
            $db->query($query);
            if ($category) {
                $db->bind(':category', $category);
            }
            $db->bind(':limit', $limit);
            $db->bind(':offset', $offset);
            
            $products = $db->resultset();
            echo json_encode(['success' => true, 'products' => $products]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        break;
}
?>
