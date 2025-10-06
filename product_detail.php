<?php
session_start();
require_once 'config/database.php';

// Get product ID from URL
$product_id = $_GET['id'] ?? 0;

if (!$product_id) {
    header('Location: index.php');
    exit;
}

try {
    $db = new Database();
    
    // Get product details
    $db->query("SELECT * FROM products WHERE id = :id AND status = 'active'");
    $db->bind(':id', $product_id);
    $product = $db->single();
    
    if (!$product) {
        header('Location: index.php');
        exit;
    }
    
    // Get product variations
    $db->query("SELECT * FROM product_variants WHERE product_id = :product_id AND status = 'active' ORDER BY id ASC");
    $db->bind(':product_id', $product_id);
    $product_variations = $db->resultset();
    
    // Get product images
    $db->query("SELECT * FROM product_images WHERE product_id = :product_id ORDER BY sort_order ASC, id ASC");
    $db->bind(':product_id', $product_id);
    $product_images = $db->resultset();
    
    // Parse size and color options
    $available_sizes = !empty($product['available_sizes']) ? explode(',', $product['available_sizes']) : [];
    $available_colors = !empty($product['available_colors']) ? explode(',', $product['available_colors']) : [];
    $color_codes = !empty($product['color_codes']) ? explode(',', $product['color_codes']) : [];
    
    // Clean up arrays
    $available_sizes = array_map('trim', $available_sizes);
    $available_colors = array_map('trim', $available_colors);
    $color_codes = array_map('trim', $color_codes);
    
    // Get related products from same category
    $db->query("SELECT * FROM products WHERE category = :category AND id != :id AND status = 'active' LIMIT 4");
    $db->bind(':category', $product['category']);
    $db->bind(':id', $product_id);
    $related_products = $db->resultset();
    
    // Set page title for header
    $page_title = htmlspecialchars($product['name']);
    
} catch (Exception $e) {
    header('Location: index.php');
    exit;
}
?>

<?php include 'header.php'; ?>
    
    <style>
        .product-detail-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .product-detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 60px;
        }
        
        .product-images {
            position: relative;
        }
        
        .main-image {
            width: 100%;
            height: 500px;
            object-fit: cover;
            border-radius: 15px;
            border: 2px solid #e9ecef;
            margin-bottom: 20px;
        }
        
        .image-gallery {
            display: flex;
            gap: 15px;
            overflow-x: auto;
            padding: 10px 0;
            margin-top: 10px;
        }
        
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #dee2e6;
            cursor: pointer;
            transition: all 0.3s ease;
            flex-shrink: 0;
            position: relative;
        }
        
        .thumbnail:hover {
            border-color: #667eea;
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        .thumbnail.active {
            border-color: #667eea;
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.5);
        }
        
        .thumbnail::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border-radius: 6px;
            background: rgba(102, 126, 234, 0.1);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .thumbnail.active::after {
            opacity: 1;
        }
        
        .no-additional-images {
            text-align: center;
            padding: 20px;
            color: #6c757d;
            font-style: italic;
        }
        
        .no-additional-images p {
            margin: 0;
        }
        
        .no-options-info {
            margin-bottom: 30px;
        }
        
        .no-options-info .alert {
            border-radius: 12px;
            border: none;
            padding: 20px;
        }
        
        .size-color-selection h3 .text-danger {
            font-size: 1.2rem;
        }
        
        .selection-group h4 .text-danger {
            font-size: 1rem;
        }
        
        .size-color-selection .text-muted {
            font-size: 0.95rem;
        }
        
        .product-info h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .product-category {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 20px;
            display: block;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .product-category:hover {
            color: #764ba2;
        }
        
        .product-badge-display {
            margin-bottom: 20px;
        }
        
        .badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-sale {
            background: #e74c3c;
            color: white;
        }
        
        .badge-new {
            background: #27ae60;
            color: white;
        }
        
        .badge-hot {
            background: #f39c12;
            color: white;
        }
        
        .description-section {
            margin-bottom: 30px;
        }
        
        .description-section h3 {
            color: #2c3e50;
            font-size: 1.3rem;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .product-description {
            color: #6c757d;
            line-height: 1.6;
            margin-bottom: 0;
            font-size: 1.1rem;
        }
        
        .price-section {
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .current-price {
            font-size: 2.5rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .original-price {
            font-size: 1.3rem;
            color: #6c757d;
            text-decoration: line-through;
        }
        
        .discount-badge {
            background: #e74c3c;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .stock-info {
            margin-bottom: 30px;
        }
        
        .stock-info h3 {
            color: #2c3e50;
            font-size: 1.3rem;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .stock-badge {
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
        }
        
        .stock-high { background: #d4edda; color: #155724; }
        .stock-medium { background: #fff3cd; color: #856404; }
        .stock-low { background: #f8d7da; color: #721c24; }
        
        .product-variants {
            margin-bottom: 30px;
        }
        
        .product-variants h3 {
            color: #2c3e50;
            font-size: 1.3rem;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .variant-option {
            margin-bottom: 25px;
        }
        
        .variant-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 15px;
            display: block;
            font-size: 1.1rem;
        }
        
        .variant-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .variant-btn {
            padding: 10px 20px;
            border: 2px solid #e9ecef;
            background: white;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.95rem;
        }
        
        .variant-btn:hover,
        .variant-btn.selected {
            border-color: #667eea;
            background: #667eea;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        /* Product Variations Styles */
        .product-variations {
            margin-bottom: 30px;
        }
        
        .product-variations h3 {
            color: #2c3e50;
            font-size: 1.3rem;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .variations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .variation-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .variation-card:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }
        
        .variation-card.selected {
            border-color: #667eea;
            background: #f8f9ff;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .variation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .variation-name {
            color: #2c3e50;
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
        }
        
        .variation-price {
            color: #667eea;
            font-size: 1.2rem;
            font-weight: 700;
        }
        
        .variation-original-price {
            color: #6c757d;
            font-size: 1rem;
            text-decoration: line-through;
            margin-bottom: 10px;
        }
        
        .variation-stock {
            margin-bottom: 15px;
        }
        
        .select-variation-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .select-variation-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .select-variation-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: #6c757d;
        }
        
        .select-variation-btn.selected {
            background: #28a745;
        }
        
        /* Product Selection Styles */
        .product-selection {
            margin-bottom: 30px;
        }
        
        .product-selection h3 {
            color: #2c3e50;
            font-size: 1.3rem;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .selection-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .product-option-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .product-option-card:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }
        
        .product-option-card.selected {
            border-color: #667eea;
            background: #f8f9ff;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .option-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .option-name {
            color: #2c3e50;
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
        }
        
        .option-price {
            color: #667eea;
            font-size: 1.2rem;
            font-weight: 700;
        }
        
        .option-original-price {
            color: #6c757d;
            font-size: 1rem;
            text-decoration: line-through;
            margin-bottom: 10px;
        }
        
        .option-stock {
            margin-bottom: 15px;
        }
        
        .select-option-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .select-option-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .select-option-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: #6c757d;
        }
        
        .select-option-btn.selected {
            background: #28a745;
        }
        
        /* Current Selection Display */
        .current-selection {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .current-selection h3 {
            color: #2c3e50;
            font-size: 1.3rem;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .selected-option-display {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .selected-name {
            color: #2c3e50;
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        .selected-price {
            color: #667eea;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .selected-stock {
            display: flex;
            align-items: center;
        }
        
        /* Size and Color Selection Styles */
        .size-color-selection {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
            border: 1px solid #e9ecef;
        }
        
        .size-color-selection h3 {
            color: #2c3e50;
            font-size: 1.3rem;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .selection-group {
            margin-bottom: 25px;
        }
        
        .selection-group h4 {
            color: #495057;
            font-size: 1.1rem;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .size-options, .color-options {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .size-option {
            padding: 12px 20px;
            border: 2px solid #e9ecef;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.95rem;
            min-width: 50px;
            text-align: center;
        }
        
        .size-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .size-option.selected {
            border-color: #667eea;
            background: #667eea;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        .color-option {
            position: relative;
            width: 60px;
            height: 60px;
            border: 3px solid #e9ecef;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .color-option:hover {
            border-color: #667eea;
            transform: scale(1.1);
        }
        
        .color-option.selected {
            border-color: #667eea;
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        .color-option .color-name {
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.8rem;
            font-weight: 500;
            color: #495057;
            white-space: nowrap;
        }
        
        .color-option.selected .color-name {
            color: #667eea;
            font-weight: 600;
        }
        
        .selected-options {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .selected-options h4 {
            color: #2c3e50;
            font-size: 1.1rem;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .selected-info {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .selected-info span {
            padding: 8px 16px;
            background: #f8f9fa;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.9rem;
            border: 1px solid #e9ecef;
        }
        
        .selected-size {
            color: #667eea;
            border-color: #667eea;
        }
        
        .selected-color {
            color: #495057;
        }
        
        .add-to-cart-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            border: 2px solid #e9ecef;
        }
        
        .add-to-cart-section h3 {
            color: #2c3e50;
            font-size: 1.3rem;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .quantity-selector {
            margin-bottom: 25px;
        }
        
        .quantity-selector label {
            display: block;
            font-weight: 600;
            color: #495057;
            margin-bottom: 10px;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 8px;
        }
        
        .quantity-btn {
            width: 45px;
            height: 45px;
            border: 2px solid #e9ecef;
            background: white;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }
        
        .quantity-btn:hover:not(:disabled) {
            border-color: #667eea;
            color: #667eea;
            transform: scale(1.05);
        }
        
        .quantity-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .quantity-display {
            font-size: 1.3rem;
            font-weight: 600;
            min-width: 60px;
            text-align: center;
            color: #2c3e50;
        }
        
        .quantity-hint {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .add-to-cart-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }
        
        .add-to-cart-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .add-to-cart-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: #6c757d;
        }
        
        .out-of-stock-note {
            color: #dc3545;
            font-size: 0.95rem;
            text-align: center;
            font-style: italic;
        }
        
        /* Search Overlay */
        .search-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 9999;
            display: none;
        }
        
        .search-overlay-container {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            padding: 20px;
        }
        
        .search-overlay-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            width: 100%;
            max-width: 500px;
        }
        
        .search-overlay-content form {
            display: flex;
            gap: 10px;
        }
        
        .search-overlay-content input {
            flex: 1;
            padding: 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1.1rem;
        }
        
        .search-overlay-content button {
            padding: 15px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.1rem;
        }
        
        /* Modal Styles */
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px 10px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .modal-footer {
            padding: 20px;
            border-top: 1px solid #e9ecef;
            text-align: right;
        }
        
        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            opacity: 0.7;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            margin-left: 10px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        /* Cart Sidebar */
        .cart-sidebar {
            position: fixed;
            top: 0;
            right: -400px;
            width: 400px;
            height: 100vh;
            background: white;
            box-shadow: -5px 0 15px rgba(0,0,0,0.1);
            transition: right 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .cart-sidebar.open {
            right: 0;
        }
        
        .cart-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .close-cart {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }
        
        .cart-items {
            padding: 20px;
        }
        
        .cart-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .cart-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            margin-right: 15px;
            border-radius: 8px;
        }
        
        .cart-item-details {
            flex: 1;
        }
        
        .cart-item-name {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .cart-item-price {
            color: #666;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
        }
        
        .quantity-btn {
            background: #007bff;
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
        }
        
        .quantity-input {
            width: 50px;
            text-align: center;
            border: 1px solid #ddd;
            padding: 5px;
        }
        
        .remove-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .cart-footer {
            padding: 20px;
            border-top: 1px solid #e9ecef;
            background: #f8f9fa;
        }
        
        .checkout-btn {
            width: 100%;
            padding: 15px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
        }
        
        .related-products {
            margin-top: 60px;
        }
        
        .related-products h2 {
            text-align: center;
            margin-bottom: 40px;
            color: #2c3e50;
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }
        
        .related-product {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .related-product:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .related-product img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        
        .related-product-info {
            padding: 20px;
        }
        
        .related-product h3 {
            margin-bottom: 10px;
            color: #2c3e50;
        }
        
        .related-product .price {
            color: #667eea;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        @media (max-width: 768px) {
            .product-detail-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .main-image {
                height: 300px;
            }
            
            .product-info h1 {
                font-size: 2rem;
            }
        }
    </style>

    <!-- Main Content -->
    <main class="main">
        <div class="product-detail-container">
            <div class="product-detail-grid">
                <!-- Product Images -->
                <div class="product-images">
                    <?php 
                    $mainImageFile = !empty($product['image']) ? $product['image'] : 'product-1.jpg';
                    if (!file_exists('./assets/images/' . $mainImageFile)) {
                        $mainImageFile = 'product-1.jpg';
                    }
                    ?>
                    <img src="./assets/images/<?php echo htmlspecialchars($mainImageFile); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         class="main-image" id="mainImage"
                         onerror="this.onerror=null;this.src='./assets/images/product-1.jpg';">
                    
                    <div class="image-gallery">
                        <?php
                        // Combine primary image with additional images
                        $all_images = [];
                        
                        // Add primary image first
                        if (!empty($product['primary_image'])) {
                            $all_images[] = [
                                'path' => $product['primary_image'],
                                'alt' => $product['name'] . ' - Main Image'
                            ];
                        } elseif (!empty($product['image'])) {
                            $all_images[] = [
                                'path' => $product['image'],
                                'alt' => $product['name'] . ' - Main Image'
                            ];
                        }
                        
                        // Add additional images from product_images table
                        foreach ($product_images as $img) {
                            $all_images[] = [
                                'path' => $img['image_path'],
                                'alt' => $img['alt_text'] ?: $product['name'] . ' - Image ' . ($img['sort_order'] + 1)
                            ];
                        }
                        ?>
                        
                        <?php if (count($all_images) > 1): ?>
                            <?php foreach ($all_images as $index => $image): ?>
                                <img src="./assets/images/<?php echo htmlspecialchars($image['path']); ?>" 
                                     alt="<?php echo htmlspecialchars($image['alt']); ?>" 
                                     class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>"
                                     onclick="changeMainImage(this, '<?php echo htmlspecialchars($image['path']); ?>')"
                                     data-image="<?php echo htmlspecialchars($image['path']); ?>"
                                     title="Click to view this image"
                                     onerror="this.onerror=null;this.src='./assets/images/product-1.jpg';">
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Show a message if no additional images -->
                            <div class="no-additional-images">
                                <p>No additional images available</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Product Information -->
                <div class="product-info">
                    <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <!-- Category Link -->
                    <a href="./index.php?category=<?php echo urlencode($product['category']); ?>" class="product-category">
                        <ion-icon name="pricetag-outline" style="margin-right: 5px;"></ion-icon>
                        <?php echo htmlspecialchars($product['category']); ?>
                    </a>
                    
                    <!-- Product Badge -->
                    <?php if (!empty($product['badge'])): ?>
                        <div class="product-badge-display">
                            <span class="badge <?php echo $product['badge'] === 'Sale' ? 'badge-sale' : ($product['badge'] === 'New' ? 'badge-new' : 'badge-hot'); ?>">
                                <?php echo htmlspecialchars($product['badge']); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Product Description -->
                    <?php if (!empty($product['description'])): ?>
                        <div class="description-section">
                            <h3>Description</h3>
                            <p class="product-description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Size and Color Selection -->
                    <?php if (!empty($available_sizes) || !empty($available_colors)): ?>
                        <div class="size-color-selection">
                            <h3>Choose Your Options <span class="text-danger">*</span></h3>
                            <p class="text-muted mb-3">Please select your preferred options before adding to cart</p>
                            
                            <?php if (!empty($available_sizes)): ?>
                                <div class="selection-group">
                                    <h4>Size <span class="text-danger">*</span></h4>
                                    <div class="size-options">
                                        <?php foreach ($available_sizes as $size): ?>
                                            <button type="button" class="size-option" data-size="<?php echo htmlspecialchars($size); ?>" onclick="selectSize('<?php echo htmlspecialchars($size); ?>')" aria-pressed="false">
                                                <?php echo htmlspecialchars($size); ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($available_colors)): ?>
                                <div class="selection-group">
                                    <h4>Color <span class="text-danger">*</span></h4>
                                    <div class="color-options">
                                        <?php foreach ($available_colors as $index => $color): ?>
                                            <button type="button" class="color-option" 
                                                    data-color="<?php echo htmlspecialchars($color); ?>" 
                                                    data-color-code="<?php echo isset($color_codes[$index]) ? htmlspecialchars($color_codes[$index]) : '#000000'; ?>"
                                                    onclick="selectColor('<?php echo htmlspecialchars($color); ?>', '<?php echo isset($color_codes[$index]) ? htmlspecialchars($color_codes[$index]) : '#000000'; ?>')"
                                                    style="background-color: <?php echo isset($color_codes[$index]) ? htmlspecialchars($color_codes[$index]) : '#000000'; ?>">
                                                <span class="color-name"><?php echo htmlspecialchars($color); ?></span>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Selected Options Display -->
                            <div class="selected-options" id="selectedOptions" style="display: none;">
                                <h4>Selected Options</h4>
                                <div class="selected-info">
                                    <span class="selected-size" id="selectedSizeDisplay"></span>
                                    <span class="selected-color" id="selectedColorDisplay"></span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    
                    
                    
                    
                    <!-- Product Variants -->
                    <?php if (!empty($product['sizes']) || !empty($product['colors'])): ?>
                        <div class="product-variants">
                            <h3>Product Options</h3>
                            
                            <?php if (!empty($product['sizes'])): ?>
                                <div class="variant-option">
                                    <label class="variant-label">
                                        <ion-icon name="resize-outline" style="margin-right: 5px;"></ion-icon>
                                        Select Size:
                                    </label>
                                    <div class="variant-buttons">
                                        <?php 
                                        $sizes = explode(',', $product['sizes']);
                                        foreach ($sizes as $size): 
                                            $size = trim($size);
                                            if (!empty($size)):
                                        ?>
                                            <button type="button" class="variant-btn" data-variant="size" data-value="<?php echo htmlspecialchars($size); ?>" onclick="selectVariantSize('<?php echo htmlspecialchars($size); ?>')">
                                                <?php echo htmlspecialchars($size); ?>
                                            </button>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($product['colors'])): ?>
                                <div class="variant-option">
                                    <label class="variant-label">
                                        <ion-icon name="color-palette-outline" style="margin-right: 5px;"></ion-icon>
                                        Select Color:
                                    </label>
                                    <div class="variant-buttons">
                                        <?php 
                                        $colors = explode(',', $product['colors']);
                                        foreach ($colors as $color): 
                                            $color = trim($color);
                                            if (!empty($color)):
                                        ?>
                                            <button type="button" class="variant-btn" data-variant="color" data-value="<?php echo htmlspecialchars($color); ?>" onclick="selectVariantColor('<?php echo htmlspecialchars($color); ?>')">
                                                <?php echo htmlspecialchars($color); ?>
                                            </button>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Product Variations (New System) -->
                    <?php if (!empty($product_variations)): ?>
                        <div class="product-variations">
                            <h3>Available Variations</h3>
                            <div class="variations-grid">
                                <?php foreach ($product_variations as $variation): ?>
                                    <div class="product-option-card variation-option" 
                                         data-variation-id="<?php echo $variation['id']; ?>" 
                                         data-variation-price="<?php echo $variation['price']; ?>"
                                         data-variation-stock="<?php echo $variation['stock_quantity']; ?>"
                                         onclick="selectVariation(<?php echo $variation['id']; ?>, '<?php echo htmlspecialchars($variation['variant_name']); ?>', <?php echo $variation['price']; ?>, <?php echo $variation['stock_quantity']; ?>)">
                                        <div class="option-header">
                                            <h4 class="option-name"><?php echo htmlspecialchars($variation['variant_name']); ?></h4>
                                            <div class="option-price">₦<?php echo number_format($variation['price'], 2); ?></div>
                                        </div>
                                        
                                        <?php if ($variation['original_price'] && $variation['original_price'] > $variation['price']): ?>
                                            <div class="option-original-price">₦<?php echo number_format($variation['original_price'], 2); ?></div>
                                        <?php endif; ?>
                                        
                                        <div class="option-stock">
                                            <span class="stock-badge <?php echo $variation['stock_quantity'] <= 5 ? 'stock-low' : ($variation['stock_quantity'] <= 10 ? 'stock-medium' : 'stock-high'); ?>">
                                                <ion-icon name="<?php echo $variation['stock_quantity'] > 0 ? 'checkmark-circle' : 'close-circle'; ?>-outline" style="margin-right: 5px;"></ion-icon>
                                                <?php echo $variation['stock_quantity'] > 0 ? $variation['stock_quantity'] . ' in stock' : 'Out of stock'; ?>
                                            </span>
                                        </div>
                                        
                                        <button class="select-option-btn" id="variationBtn<?php echo $variation['id']; ?>" 
                                                <?php echo $variation['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                            <ion-icon name="checkmark-outline" style="margin-right: 5px;"></ion-icon>
                                            <?php echo $variation['stock_quantity'] > 0 ? 'Select This Variation' : 'Out of Stock'; ?>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Add to Cart Section -->
                    <div class="add-to-cart-section">
                        <h3>Add to Cart</h3>
                        
                        <div class="quantity-selector">
                            <label>Quantity:</label>
                            <div class="quantity-controls">
                                <button class="quantity-btn" onclick="changeQuantity(-1)" <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>-</button>
                                <span class="quantity-display" id="quantityDisplay">1</span>
                                <button class="quantity-btn" onclick="changeQuantity(1)" <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>+</button>
                            </div>
                            <small class="quantity-hint">Max: <?php echo $product['stock_quantity']; ?> units</small>
                        </div>
                        
                        <button class="add-to-cart-btn" onclick="addToCart(<?php echo $product['id']; ?>)" <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                            <ion-icon name="bag-outline" style="margin-right: 8px;"></ion-icon>
                            <?php 
                            if ($product['stock_quantity'] <= 0) {
                                echo 'Out of Stock';
                            } elseif (!empty($available_sizes) || !empty($available_colors)) {
                                echo 'Add to Cart (Select Options First)';
                            } else {
                                echo 'Add to Cart';
                            }
                            ?>
                        </button>
                        
                        <?php if ($product['stock_quantity'] <= 0): ?>
                            <p class="out-of-stock-note">This product is currently out of stock. Please check back later.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Related Products -->
            <?php if (!empty($related_products)): ?>
                <div class="related-products">
                    <h2>Related Products</h2>
                    <div class="related-grid">
                        <?php foreach ($related_products as $related): ?>
                            <a href="product_detail.php?id=<?php echo $related['id']; ?>" class="related-product">
                                <img src="./assets/images/<?php echo htmlspecialchars($related['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($related['name']); ?>">
                                <div class="related-product-info">
                                    <h3><?php echo htmlspecialchars($related['name']); ?></h3>
                                    <p class="price">₦<?php echo number_format($related['price'], 2); ?></p>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
      </div>
    </main>

    <script>
        // Global variables
        let selectedOption = {
            type: 'main', // 'main' or 'variation'
            id: null,
            name: '<?php echo htmlspecialchars($product['name']); ?> (Main)',
            price: <?php echo $product['price']; ?>,
            stock: <?php echo $product['stock_quantity']; ?>,
            originalPrice: <?php echo $product['original_price'] ?: 'null'; ?>
        };
        let currentQuantity = 1;
        
        // Change main image
        function changeMainImage(thumbnail, imagePath) {
            const mainImage = document.getElementById('mainImage');
            
            // Add loading effect
            mainImage.style.opacity = '0.5';
            mainImage.style.transition = 'opacity 0.3s ease';
            
            // Update image source
            mainImage.src = './assets/images/' + imagePath;
            
            // Update active thumbnail
            document.querySelectorAll('.thumbnail').forEach(thumb => thumb.classList.remove('active'));
            thumbnail.classList.add('active');
            
            // Restore opacity after image loads
            mainImage.onload = function() {
                mainImage.style.opacity = '1';
            };
            
            // Add smooth transition effect
            mainImage.style.transform = 'scale(1.02)';
            setTimeout(() => {
                mainImage.style.transform = 'scale(1)';
            }, 200);
        }
        
        // Add keyboard navigation for image gallery
        function handleImageGalleryKeyboard(event) {
            const thumbnails = document.querySelectorAll('.thumbnail');
            const activeThumbnail = document.querySelector('.thumbnail.active');
            
            if (!activeThumbnail || thumbnails.length <= 1) return;
            
            const currentIndex = Array.from(thumbnails).indexOf(activeThumbnail);
            let newIndex = currentIndex;
            
            switch(event.key) {
                case 'ArrowLeft':
                    newIndex = currentIndex > 0 ? currentIndex - 1 : thumbnails.length - 1;
                    break;
                case 'ArrowRight':
                    newIndex = currentIndex < thumbnails.length - 1 ? currentIndex + 1 : 0;
                    break;
                case 'Enter':
                case ' ':
                    event.preventDefault();
                    return; // Let the click handler work
            }
            
            if (newIndex !== currentIndex) {
                event.preventDefault();
                const newThumbnail = thumbnails[newIndex];
                const imagePath = newThumbnail.getAttribute('data-image');
                changeMainImage(newThumbnail, imagePath);
            }
        }
        
        // Add touch/swipe support for mobile
        let touchStartX = 0;
        let touchEndX = 0;
        
        function handleTouchStart(event) {
            touchStartX = event.changedTouches[0].screenX;
        }
        
        function handleTouchEnd(event) {
            touchEndX = event.changedTouches[0].screenX;
            handleSwipe();
        }
        
        function handleSwipe() {
            const thumbnails = document.querySelectorAll('.thumbnail');
            const activeThumbnail = document.querySelector('.thumbnail.active');
            
            if (!activeThumbnail || thumbnails.length <= 1) return;
            
            const currentIndex = Array.from(thumbnails).indexOf(activeThumbnail);
            const swipeThreshold = 50;
            const swipeDistance = touchEndX - touchStartX;
            
            if (Math.abs(swipeDistance) > swipeThreshold) {
                let newIndex = currentIndex;
                
                if (swipeDistance > 0) {
                    // Swipe right - previous image
                    newIndex = currentIndex > 0 ? currentIndex - 1 : thumbnails.length - 1;
                } else {
                    // Swipe left - next image
                    newIndex = currentIndex < thumbnails.length - 1 ? currentIndex + 1 : 0;
                }
                
                if (newIndex !== currentIndex) {
                    const newThumbnail = thumbnails[newIndex];
                    const imagePath = newThumbnail.getAttribute('data-image');
                    changeMainImage(newThumbnail, imagePath);
                }
            }
        }
        
        // Select main product
        function selectMainProduct() {
            // Remove previous selections
            clearAllSelections();
            
            // Select main product
            const mainCard = document.getElementById('mainProductOption');
            const mainBtn = document.getElementById('mainProductBtn');
            
            mainCard.classList.add('selected');
            mainBtn.classList.add('selected');
            mainBtn.innerHTML = '<ion-icon name="checkmark-outline" style="margin-right: 5px;"></ion-icon>Selected';
            
            // Update selected option
            selectedOption = {
                type: 'main',
                id: null,
                name: '<?php echo htmlspecialchars($product['name']); ?> (Main)',
                price: <?php echo $product['price']; ?>,
                stock: <?php echo $product['stock_quantity']; ?>,
                originalPrice: <?php echo $product['original_price'] ?: 'null'; ?>
            };
            
            // Update display
            updateSelectionDisplay();
            updateQuantityControls();
        }
        
        // Clear all selections
        function clearAllSelections() {
            // Clear main product selection
            const mainCard = document.getElementById('mainProductOption');
            const mainBtn = document.getElementById('mainProductBtn');
            
            if (mainCard) {
                mainCard.classList.remove('selected');
                mainBtn.classList.remove('selected');
                mainBtn.innerHTML = '<ion-icon name="checkmark-outline" style="margin-right: 5px;"></ion-icon>Select Main Product';
            }
            
            // Clear variation selections
            document.querySelectorAll('.variation-option').forEach(card => {
                card.classList.remove('selected');
                const btn = card.querySelector('.select-option-btn');
                if (btn) {
                    btn.classList.remove('selected');
                    btn.innerHTML = '<ion-icon name="checkmark-outline" style="margin-right: 5px;"></ion-icon>Select This Variation';
                }
            });
        }
        
        // Change quantity
        function changeQuantity(change) {
            const maxStock = selectedOption.stock;
            const newQuantity = currentQuantity + change;
            
            if (newQuantity >= 1 && newQuantity <= maxStock) {
                currentQuantity = newQuantity;
                document.getElementById('quantityDisplay').textContent = currentQuantity;
                updateQuantityControls();
            }
        }
        
        // Update quantity controls
        function updateQuantityControls() {
            const minusBtn = document.querySelector('.quantity-btn:first-child');
            const plusBtn = document.querySelector('.quantity-btn:last-child');
            const quantityHint = document.querySelector('.quantity-hint');
            
            if (minusBtn && plusBtn) {
                minusBtn.disabled = currentQuantity <= 1;
                plusBtn.disabled = currentQuantity >= selectedOption.stock;
            }
            
            if (quantityHint) {
                quantityHint.textContent = `Max: ${selectedOption.stock} units`;
            }
        }
        
        // Select variation
        function selectVariation(variationId, variationName, variationPrice, variationStock) {
            // Remove previous selections
            clearAllSelections();
            
            // Select current variation
            const selectedCard = document.querySelector(`[data-variation-id="${variationId}"]`);
            const selectedBtn = document.getElementById(`variationBtn${variationId}`);
            
            selectedCard.classList.add('selected');
            selectedBtn.classList.add('selected');
            selectedBtn.innerHTML = '<ion-icon name="checkmark-outline" style="margin-right: 5px;"></ion-icon>Selected';
            
            // Update selected option
            selectedOption = {
                type: 'variation',
                id: variationId,
                name: variationName,
                price: variationPrice,
                stock: variationStock,
                originalPrice: null // Variations don't have original price in current setup
            };
            
            // Update display
            updateSelectionDisplay();
            
            // Reset quantity if it exceeds new stock
            if (currentQuantity > variationStock) {
                currentQuantity = 1;
                document.getElementById('quantityDisplay').textContent = currentQuantity;
            }
            
            updateQuantityControls();
        }
        
        // Update selection display
        function updateSelectionDisplay() {
            const selectedName = document.getElementById('selectedName');
            const selectedPrice = document.getElementById('selectedPrice');
            const selectedStock = document.getElementById('selectedStock');
            
            if (selectedName) {
                selectedName.textContent = selectedOption.name;
            }
            
            if (selectedPrice) {
                selectedPrice.textContent = '₦' + selectedOption.price.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }
            
            if (selectedStock) {
                const stockClass = selectedOption.stock <= 5 ? 'stock-low' : (selectedOption.stock <= 10 ? 'stock-medium' : 'stock-high');
                const iconName = selectedOption.stock > 0 ? 'checkmark-circle' : 'close-circle';
                const stockText = selectedOption.stock > 0 ? selectedOption.stock + ' in stock' : 'Out of stock';
                
                selectedStock.innerHTML = `<span class="stock-badge ${stockClass}"><ion-icon name="${iconName}-outline" style="margin-right: 5px;"></ion-icon>${stockText}</span>`;
            }
        }
        
        // Update price display
        function updatePriceDisplay(price) {
            const priceElement = document.querySelector('.current-price');
            if (priceElement) {
                priceElement.textContent = '₦' + price.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }
        }
        
        // Update stock display
        function updateStockDisplay(stock) {
            const stockElement = document.querySelector('.stock-badge');
            if (stockElement) {
                const stockClass = stock <= 5 ? 'stock-low' : (stock <= 10 ? 'stock-medium' : 'stock-high');
                const iconName = stock > 0 ? 'checkmark-circle' : 'close-circle';
                const stockText = stock > 0 ? stock + ' in stock' : 'Out of stock';
                
                stockElement.className = 'stock-badge ' + stockClass;
                stockElement.innerHTML = `<ion-icon name="${iconName}-outline" style="margin-right: 5px;"></ion-icon>${stockText}`;
            }
        }
        
        // Size and Color Selection Functions
        let selectedSize = null;
        let selectedColor = null;
        let selectedColorCode = null;
        
        function selectSize(size) {
            // Remove previous size selection
            document.querySelectorAll('.size-option').forEach(btn => {
                btn.classList.remove('selected');
            });
            
            // Select current size
            const selectedBtn = document.querySelector(`[data-size="${size}"]`);
            selectedBtn.classList.add('selected');
            
            selectedSize = size;
            updateSelectedOptionsDisplay();
        }
        
        function selectColor(color, colorCode) {
            // Remove previous color selection
            document.querySelectorAll('.color-option').forEach(btn => {
                btn.classList.remove('selected');
            });
            
            // Select current color
            const selectedBtn = document.querySelector(`[data-color="${color}"]`);
            selectedBtn.classList.add('selected');
            
            selectedColor = color;
            selectedColorCode = colorCode;
            updateSelectedOptionsDisplay();
        }
        
        function updateSelectedOptionsDisplay() {
            const selectedOptionsDiv = document.getElementById('selectedOptions');
            const selectedSizeDisplay = document.getElementById('selectedSizeDisplay');
            const selectedColorDisplay = document.getElementById('selectedColorDisplay');
            const addToCartBtn = document.querySelector('.add-to-cart-btn');
            
            if (selectedSize || selectedColor) {
                selectedOptionsDiv.style.display = 'block';
                
                if (selectedSizeDisplay && selectedSize) {
                    selectedSizeDisplay.textContent = `Size: ${selectedSize}`;
                }
                
                if (selectedColorDisplay && selectedColor) {
                    selectedColorDisplay.textContent = `Color: ${selectedColor}`;
                }
            } else {
                selectedOptionsDiv.style.display = 'none';
            }
            
            // Update add to cart button text
            updateAddToCartButtonText();
        }
        
        function updateAddToCartButtonText() {
            const addToCartBtn = document.querySelector('.add-to-cart-btn');
            if (!addToCartBtn) return;
            
            const hasSizes = <?php echo !empty($available_sizes) ? 'true' : 'false'; ?>;
            const hasColors = <?php echo !empty($available_colors) ? 'true' : 'false'; ?>;
            
            if (addToCartBtn.disabled) {
                addToCartBtn.innerHTML = '<ion-icon name="bag-outline" style="margin-right: 8px;"></ion-icon>Out of Stock';
            } else if (hasSizes || hasColors) {
                const needsSize = hasSizes && !selectedSize;
                const needsColor = hasColors && !selectedColor;
                
                if (needsSize || needsColor) {
                    addToCartBtn.innerHTML = '<ion-icon name="bag-outline" style="margin-right: 8px;"></ion-icon>Add to Cart (Select Options First)';
                } else {
                    addToCartBtn.innerHTML = '<ion-icon name="bag-outline" style="margin-right: 8px;"></ion-icon>Add to Cart';
                }
            } else {
                addToCartBtn.innerHTML = '<ion-icon name="bag-outline" style="margin-right: 8px;"></ion-icon>Add to Cart';
            }
        }
        
        // Variant button handlers (for product['sizes'] and product['colors'] fields)
        function selectVariantSize(size) {
            // Remove previous size selection from variant buttons
            document.querySelectorAll('.variant-btn[data-variant="size"]').forEach(btn => {
                btn.classList.remove('selected');
            });
            
            // Select current size
            const selectedBtn = document.querySelector(`.variant-btn[data-variant="size"][data-value="${size}"]`);
            if (selectedBtn) {
                selectedBtn.classList.add('selected');
            }
            
            selectedSize = size;
            updateSelectedOptionsDisplay();
            
            // Also update main size buttons if they exist
            document.querySelectorAll('.size-option').forEach(btn => {
                btn.classList.remove('selected');
                if (btn.getAttribute('data-size') === size) {
                    btn.classList.add('selected');
                }
            });
        }
        
        function selectVariantColor(color) {
            // Remove previous color selection from variant buttons
            document.querySelectorAll('.variant-btn[data-variant="color"]').forEach(btn => {
                btn.classList.remove('selected');
            });
            
            // Select current color
            const selectedBtn = document.querySelector(`.variant-btn[data-variant="color"][data-value="${color}"]`);
            if (selectedBtn) {
                selectedBtn.classList.add('selected');
            }
            
            selectedColor = color;
            selectedColorCode = null; // variant buttons don't have color codes
            updateSelectedOptionsDisplay();
            
            // Also update main color buttons if they exist
            document.querySelectorAll('.color-option').forEach(btn => {
                btn.classList.remove('selected');
                if (btn.getAttribute('data-color') === color) {
                    btn.classList.add('selected');
                }
            });
        }
        
        // Add to cart
        function addToCart(productId) {
            // Check if size and color are required
            const hasSizes = <?php echo !empty($available_sizes) ? 'true' : 'false'; ?>;
            const hasColors = <?php echo !empty($available_colors) ? 'true' : 'false'; ?>;
            
            // Validate required selections
            if (hasSizes && !selectedSize) {
                showNotification('Please select a size before adding to cart', 'error');
                highlightRequiredSelections();
                return;
            }
            
            if (hasColors && !selectedColor) {
                showNotification('Please select a color before adding to cart', 'error');
                highlightRequiredSelections();
                return;
            }
            
            // Get session ID from sessionStorage or generate one
            let sessionId = sessionStorage.getItem('cart_session');
            if (!sessionId) {
                sessionId = 'cart_' + Math.random().toString(36).substr(2, 9);
                sessionStorage.setItem('cart_session', sessionId);
            }
            
            // Get user ID
            let userId = null;
            try {
                if (localStorage.getItem('user_data')) {
                    const u = JSON.parse(localStorage.getItem('user_data'));
                    userId = u?.id || null;
                }
            } catch (e) {
                console.error('Error parsing user data:', e);
            }

            // Prepare cart data
            const cartData = {
                action: 'add',
                product_id: productId,
                quantity: currentQuantity,
                size: selectedSize || null,
                color: selectedColor || null,
                session_id: sessionId,
                user_id: userId
            };
            
            // Call cart API
            console.log('Adding product to cart:', cartData);
            fetch('api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(cartData)
            })
            .then(response => {
                console.log('Cart API response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('Cart API response data:', data);
                if (data.success) {
                    showNotification('Product added to cart successfully!', 'success');
                    updateCartCount();
                } else {
                    showNotification('Error adding to cart: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(error => {
                console.error('Cart API error:', error);
                showNotification('Error adding to cart: ' + error.message, 'error');
            });
        }
        
        // Highlight required selections when validation fails
        function highlightRequiredSelections() {
            const hasSizes = <?php echo !empty($available_sizes) ? 'true' : 'false'; ?>;
            const hasColors = <?php echo !empty($available_colors) ? 'true' : 'false'; ?>;
            
            if (hasSizes && !selectedSize) {
                const sizeSection = document.querySelector('.size-color-selection .selection-group:first-child');
                if (sizeSection) {
                    sizeSection.style.border = '2px solid #dc3545';
                    sizeSection.style.borderRadius = '8px';
                    sizeSection.style.padding = '10px';
                    sizeSection.style.backgroundColor = '#fff5f5';
                    
                    // Remove highlight after 3 seconds
                    setTimeout(() => {
                        sizeSection.style.border = '';
                        sizeSection.style.borderRadius = '';
                        sizeSection.style.padding = '';
                        sizeSection.style.backgroundColor = '';
                    }, 3000);
                }
            }
            
            if (hasColors && !selectedColor) {
                const colorSection = document.querySelector('.size-color-selection .selection-group:last-child');
                if (colorSection) {
                    colorSection.style.border = '2px solid #dc3545';
                    colorSection.style.borderRadius = '8px';
                    colorSection.style.padding = '10px';
                    colorSection.style.backgroundColor = '#fff5f5';
                    
                    // Remove highlight after 3 seconds
                    setTimeout(() => {
                        colorSection.style.border = '';
                        colorSection.style.borderRadius = '';
                        colorSection.style.padding = '';
                        colorSection.style.backgroundColor = '';
                    }, 3000);
                }
            }
        }
        
        // Show notification
        function showNotification(message, type) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.textContent = message;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                border-radius: 8px;
                color: white;
                font-weight: 600;
                z-index: 10000;
                animation: slideIn 0.3s ease;
                ${type === 'success' ? 'background: #28a745;' : 'background: #dc3545;'}
            `;
            
            document.body.appendChild(notification);
            
            // Remove after 3 seconds
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
        
        // Update cart count
        function updateCartCount() {
            fetch('api/cart.php?action=count')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const cartCount = document.querySelector('.cart-count');
                        if (cartCount) {
                            cartCount.textContent = data.count;
                        }
                    }
                });
        }
        
        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            // Set initial quantity buttons state
            const minusBtn = document.querySelector('.quantity-btn:first-child');
            const plusBtn = document.querySelector('.quantity-btn:last-child');
            
            if (minusBtn && plusBtn) {
                minusBtn.disabled = currentQuantity <= 1;
                plusBtn.disabled = currentQuantity >= <?php echo $product['stock_quantity']; ?>;
            }
            
            // Add event listeners for image gallery
            const mainImage = document.getElementById('mainImage');
            if (mainImage) {
                // Add keyboard navigation
                mainImage.addEventListener('keydown', handleImageGalleryKeyboard);
                mainImage.setAttribute('tabindex', '0'); // Make it focusable
                
                // Add touch events for mobile swipe
                mainImage.addEventListener('touchstart', handleTouchStart, false);
                mainImage.addEventListener('touchend', handleTouchEnd, false);
                
                // Add click to focus for keyboard navigation
                mainImage.addEventListener('click', function() {
                    this.focus();
                });
            }
            
            // Add keyboard navigation to thumbnails
            const thumbnails = document.querySelectorAll('.thumbnail');
            thumbnails.forEach((thumb, index) => {
                thumb.setAttribute('tabindex', '0');
                thumb.setAttribute('role', 'button');
                thumb.setAttribute('aria-label', `View image ${index + 1}`);
                
                thumb.addEventListener('keydown', function(event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        const imagePath = this.getAttribute('data-image');
                        changeMainImage(this, imagePath);
                    }
                });
            });
            
            // Add smooth scrolling to image gallery
            const imageGallery = document.querySelector('.image-gallery');
            if (imageGallery) {
                imageGallery.addEventListener('scroll', function() {
                    // Add any scroll-based effects here if needed
                });
            }
            
            // Initialize add to cart button text
            updateAddToCartButtonText();
        });
    </script>

<?php include 'footer.php'; ?>
