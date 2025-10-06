<?php
session_start();

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Get product ID from URL
$product_id = $_GET['id'] ?? 0;

if (!$product_id) {
    header('Location: products.php');
    exit;
}

try {
    require_once '../config/database.php';
    $db = new Database();
    
    // Get product details
    $db->query("SELECT * FROM products WHERE id = :id");
    $db->bind(':id', $product_id);
    $product = $db->single();
    
    if (!$product) {
        header('Location: products.php');
        exit;
    }
    
} catch (Exception $e) {
    $error_message = "Error loading product: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Detail - <?php echo htmlspecialchars($product['name']); ?> - Maniafinds Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding-top: 20px;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateX(5px);
        }
        .sidebar .nav-link i { margin-right: 10px; }
        .main-content { padding: 30px; }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 15px 20px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }
        .product-image-main {
            width: 100%;
            max-width: 400px;
            height: 400px;
            object-fit: cover;
            border-radius: 15px;
            border: 3px solid #e9ecef;
        }
        .product-image-thumb {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #dee2e6;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .product-image-thumb:hover {
            border-color: #667eea;
            transform: scale(1.05);
        }
        .product-image-thumb.active {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.3);
        }
        .info-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .info-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }
        .info-value {
            color: #6c757d;
            margin-bottom: 15px;
        }
        .badge-custom {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9em;
        }
        .back-btn {
            background: #6c757d;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
        }
        .back-btn:hover {
            background: #5a6268;
            color: white;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar">
                <div class="text-center text-white mb-4">
                    <h4>🛍️ Maniafinds</h4>
                    <small>Admin Panel</small>
                </div>
                
                <nav class="nav flex-column">
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link active" href="products.php">
                        <i class="fas fa-box"></i> Products
                    </a>
                    <a class="nav-link" href="orders.php">
                        <i class="fas fa-shopping-cart"></i> Orders
                    </a>
                    <a class="nav-link" href="payments.php">
                        <i class="fas fa-credit-card"></i> Payments
                    </a>
                    <a class="nav-link" href="../index.php" target="_blank">
                        <i class="fas fa-external-link-alt"></i> View Website
                    </a>
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <a href="products.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Products
                </a>
                
                <div class="row">
                    <!-- Product Images -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-images"></i> Product Images</h5>
                            </div>
                            <div class="card-body text-center">
                                <img src="../assets/images/<?php echo htmlspecialchars($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     class="product-image-main mb-3" id="mainImage">
                                
                                <!-- Image Gallery -->
                                <div class="image-gallery">
                                    <?php
                                    $images = [$product['image']]; // Start with primary image
                                    if (!empty($product['additional_images'])) {
                                        $additional = explode(',', $product['additional_images']);
                                        $images = array_merge($images, $additional);
                                    }
                                    ?>
                                    
                                    <?php foreach ($images as $index => $image): ?>
                                        <img src="../assets/images/<?php echo htmlspecialchars(trim($image)); ?>" 
                                             alt="Product Image <?php echo $index + 1; ?>" 
                                             class="product-image-thumb <?php echo $index === 0 ? 'active' : ''; ?> me-2"
                                             onclick="changeMainImage(this, '<?php echo htmlspecialchars(trim($image)); ?>')"
                                             data-image="<?php echo htmlspecialchars(trim($image)); ?>">
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product Information -->
                    <div class="col-md-6">
                        <div class="info-card">
                            <h3 class="mb-3"><?php echo htmlspecialchars($product['name']); ?></h3>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-label">Category</div>
                                    <div class="info-value"><?php echo htmlspecialchars($product['category']); ?></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-label">Status</div>
                                    <div class="info-value">
                                        <span class="badge bg-<?php echo $product['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($product['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-label">Price</div>
                                    <div class="info-value">
                                        <strong class="text-primary fs-5">₦<?php echo number_format($product['price'], 2); ?></strong>
                                        <?php if ($product['original_price']): ?>
                                            <br><small class="text-decoration-line-through text-muted">₦<?php echo number_format($product['original_price'], 2); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-label">Stock Quantity</div>
                                    <div class="info-value">
                                        <span class="badge bg-<?php echo $product['stock_quantity'] <= 5 ? 'danger' : ($product['stock_quantity'] <= 10 ? 'warning' : 'success'); ?> fs-6">
                                            <?php echo $product['stock_quantity']; ?> units
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($product['badge'])): ?>
                                <div class="info-label">Badge</div>
                                <div class="info-value">
                                    <span class="badge bg-<?php echo $product['badge'] === 'Sale' ? 'danger' : ($product['badge'] === 'New' ? 'success' : 'primary'); ?> badge-custom">
                                        <?php echo htmlspecialchars($product['badge']); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($product['description'])): ?>
                                <div class="info-label">Description</div>
                                <div class="info-value"><?php echo nl2br(htmlspecialchars($product['description'])); ?></div>
                            <?php endif; ?>
                            
                            <!-- Variants Information -->
                            <?php if (!empty($product['sizes']) || !empty($product['colors'])): ?>
                                <div class="info-label">Available Options</div>
                                <div class="info-value">
                                    <?php if (!empty($product['sizes'])): ?>
                                        <div class="mb-2">
                                            <span class="badge bg-info me-2">
                                                <i class="fas fa-ruler"></i> Sizes: <?php echo htmlspecialchars($product['sizes']); ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($product['colors'])): ?>
                                        <div>
                                            <span class="badge bg-warning">
                                                <i class="fas fa-palette"></i> Colors: <?php echo htmlspecialchars($product['colors']); ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="info-label">Created</div>
                            <div class="info-value"><?php echo date('F j, Y \a\t g:i A', strtotime($product['created_at'])); ?></div>
                            
                            <?php if ($product['updated_at'] !== $product['created_at']): ?>
                                <div class="info-label">Last Updated</div>
                                <div class="info-value"><?php echo date('F j, Y \a\t g:i A', strtotime($product['updated_at'])); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="text-center">
                            <button class="btn btn-primary me-2" onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                                <i class="fas fa-edit"></i> Edit Product
                            </button>
                            <a href="products.php" class="btn btn-secondary">
                                <i class="fas fa-list"></i> Back to List
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeMainImage(thumbElement, imagePath) {
            // Update main image
            document.getElementById('mainImage').src = '../assets/images/' + imagePath;
            
            // Update active thumbnail
            document.querySelectorAll('.product-image-thumb').forEach(thumb => {
                thumb.classList.remove('active');
            });
            thumbElement.classList.add('active');
        }
        
        function editProduct(product) {
            // Redirect to products page with edit modal
            window.location.href = 'products.php?edit=' + product.id;
        }
    </script>
</body>
</html>
