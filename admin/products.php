<?php
session_start();

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Handle product deletion
if (isset($_POST['delete_product'])) {
    try {
        require_once '../config/database.php';
        $db = new Database();
        
        $product_id = $_POST['product_id'];
        $db->query("DELETE FROM products WHERE id = :id");
        $db->bind(':id', $product_id);
        $db->execute();
        
        $success_message = "Product deleted successfully!";
    } catch (Exception $e) {
        $error_message = "Error deleting product: " . $e->getMessage();
    }
}

// Handle add/edit product
if (isset($_POST['save_product'])) {
    try {
        require_once '../config/database.php';
        $db = new Database();
        
        $product_id = $_POST['product_id'] ?? 0;
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $original_price = $_POST['original_price'] ?: null;
        $category = $_POST['category'];
        $stock_quantity = $_POST['stock_quantity'];
        $badge = $_POST['badge'];
        
        // Handle primary image upload
        $primary_image = $_POST['existing_image'] ?? 'product-1.jpg';
        if (!empty($_FILES['primary_image']['name'])) {
            $target_dir = "../assets/images/";
            $primary_image = basename($_FILES['primary_image']['name']);
            $target_file = $target_dir . $primary_image;
            
            if (move_uploaded_file($_FILES['primary_image']['tmp_name'], $target_file)) {
                // Primary image uploaded successfully
            } else {
                $primary_image = $_POST['existing_image'] ?? 'product-1.jpg';
            }
        }
        
        // Handle deleted images
        if (!empty($_POST['deleted_images'])) {
            $deleted_ids = explode(',', $_POST['deleted_images']);
            foreach ($deleted_ids as $img_id) {
                if (!empty($img_id)) {
                    // Delete from database
                    $db->query("DELETE FROM product_images WHERE id = :id");
                    $db->bind(':id', $img_id);
                    $db->execute();
                }
            }
        }
        
        // Handle new additional images upload
        $target_dir = "../assets/images/";
        $additional_images_str = '';
        
        // Get product variations
        $product_variations = [];
        if (!empty($_POST['product_variations'])) {
            $product_variations = json_decode($_POST['product_variations'], true);
        }
        
        // Get variant options (legacy)
        $sizes = $_POST['sizes'] ?? '';
        $colors = $_POST['colors'] ?? '';
        
        if ($product_id > 0) {
            // Update existing product
            $db->query("UPDATE products SET name = :name, description = :description, price = :price, original_price = :original_price, category = :category, stock_quantity = :stock_quantity, badge = :badge, image = :image, additional_images = :additional_images, sizes = :sizes, colors = :colors WHERE id = :id");
            $db->bind(':id', $product_id);
        } else {
            // Add new product
            $db->query("INSERT INTO products (name, description, price, original_price, category, stock_quantity, badge, image, additional_images, sizes, colors, status) VALUES (:name, :description, :price, :original_price, :category, :stock_quantity, :badge, :image, :additional_images, :sizes, :colors, 'active')");
        }
        
        $db->bind(':name', $name);
        $db->bind(':description', $description);
        $db->bind(':price', $price);
        $db->bind(':original_price', $original_price);
        $db->bind(':category', $category);
        $db->bind(':stock_quantity', $stock_quantity);
        $db->bind(':badge', $badge);
        $db->bind(':image', $primary_image);
        $db->bind(':additional_images', $additional_images_str);
        $db->bind(':sizes', $sizes);
        $db->bind(':colors', $colors);
        
        if (!$db->execute()) {
            throw new Exception('Failed to save product');
        }
        
        // Get the product ID (for new products, get the last inserted ID)
        if ($product_id == 0) {
            $product_id = $db->lastInsertId();
        }
        
        // Handle product variations (only after product is successfully saved)
        if (!empty($product_variations) && $product_id > 0) {
            // Delete existing variations for this product
            $db->query("DELETE FROM product_variants WHERE product_id = :product_id");
            $db->bind(':product_id', $product_id);
            $db->execute();
            
            // Insert new variations
            foreach ($product_variations as $variation) {
                // Validate variation data
                if (empty($variation['name']) || empty($variation['price']) || empty($variation['stock'])) {
                    continue; // Skip invalid variations
                }
                
                $db->query("INSERT INTO product_variants (product_id, variant_name, variant_value, price, original_price, stock_quantity, sku, status) VALUES (:product_id, :variant_name, :variant_value, :price, :original_price, :stock_quantity, :sku, :status)");
                $db->bind(':product_id', $product_id);
                $db->bind(':variant_name', $variation['name']);
                $db->bind(':variant_value', $variation['name']); // Use name as value for variations
                $db->bind(':price', floatval($variation['price']));
                $db->bind(':original_price', !empty($variation['original_price']) ? floatval($variation['original_price']) : null);
                $db->bind(':stock_quantity', intval($variation['stock']));
                $db->bind(':sku', ''); // Can be added later
                $db->bind(':status', 'active');
                
                if (!$db->execute()) {
                    throw new Exception('Failed to save variation: ' . $variation['name']);
                }
            }
        }
        
        // Handle new product images upload
        $image_success_msg = '';
        error_log("=== ADMIN PRODUCTS IMAGE UPLOAD DEBUG ===");
        error_log("Product ID: " . $product_id);
        error_log("FILES array: " . print_r($_FILES, true));
        
        if (!empty($_FILES['new_product_images']['name'][0]) && $product_id > 0) {
            $upload_errors = [];
            $uploaded_count = 0;
            
            error_log("Starting image upload for " . count($_FILES['new_product_images']['name']) . " images");
            
            for ($i = 0; $i < count($_FILES['new_product_images']['name']); $i++) {
                error_log("Processing image $i: " . $_FILES['new_product_images']['name'][$i]);
                
                if ($_FILES['new_product_images']['error'][$i] === UPLOAD_ERR_OK) {
                    // Clean filename and add timestamp
                    $original_name = basename($_FILES['new_product_images']['name'][$i]);
                    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
                    $filename = time() . '_' . uniqid() . '.' . $extension;
                    $target_file = $target_dir . $filename;
                    
                    error_log("Original: $original_name, New filename: $filename, Target: $target_file");
                    
                    // Verify it's an image
                    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    if (!in_array(strtolower($extension), $allowed_types)) {
                        $upload_errors[] = "File $original_name is not a valid image type";
                        error_log("ERROR: Invalid file type for $original_name");
                        continue;
                    }
                    
                    // Try to upload
                    if (move_uploaded_file($_FILES['new_product_images']['tmp_name'][$i], $target_file)) {
                        error_log("File moved successfully to $target_file");
                        
                        // Insert into product_images table
                        try {
                            $db->query("INSERT INTO product_images (product_id, image_path, alt_text, sort_order, created_at) VALUES (:product_id, :image_path, :alt_text, :sort_order, NOW())");
                            $db->bind(':product_id', $product_id);
                            $db->bind(':image_path', $filename);
                            $db->bind(':alt_text', $name . ' - Image ' . ($i + 1));
                            $db->bind(':sort_order', $i);
                            $db->execute();
                            $uploaded_count++;
                            error_log("Database insert successful for $filename");
                        } catch (Exception $e) {
                            $upload_errors[] = "Database error for $original_name: " . $e->getMessage();
                            error_log("ERROR: Database insert failed: " . $e->getMessage());
                            // Delete the uploaded file if database insert failed
                            if (file_exists($target_file)) {
                                unlink($target_file);
                            }
                        }
                    } else {
                        $upload_errors[] = "Failed to move uploaded file: $original_name (check folder permissions)";
                        error_log("ERROR: move_uploaded_file failed for $original_name");
                        error_log("Temp file: " . $_FILES['new_product_images']['tmp_name'][$i]);
                        error_log("Target: $target_file");
                        error_log("Target dir exists: " . (file_exists($target_dir) ? 'yes' : 'no'));
                        error_log("Target dir writable: " . (is_writable($target_dir) ? 'yes' : 'no'));
                    }
                } else {
                    $upload_errors[] = "Upload error for file " . $_FILES['new_product_images']['name'][$i] . ": Error code " . $_FILES['new_product_images']['error'][$i];
                    error_log("ERROR: Upload error code " . $_FILES['new_product_images']['error'][$i] . " for " . $_FILES['new_product_images']['name'][$i]);
                }
            }
            
            // Add upload results to success message
            if ($uploaded_count > 0) {
                $image_success_msg = " + $uploaded_count additional image(s) uploaded!";
                error_log("SUCCESS: $uploaded_count images uploaded");
            }
            if (!empty($upload_errors)) {
                $error_message = (isset($error_message) ? $error_message . '<br>' : '') . "Image upload issues: " . implode(', ', $upload_errors);
                error_log("ERRORS: " . implode(', ', $upload_errors));
            }
        } else {
            if ($product_id == 0) {
                error_log("WARNING: Product ID is 0, cannot upload images");
            }
            if (empty($_FILES['new_product_images']['name'][0])) {
                error_log("INFO: No additional images to upload");
            }
        }
        
        error_log("=== END IMAGE UPLOAD DEBUG ===");
        
        $success_message = ($_POST['product_id'] > 0) ? "Product updated successfully!" : "Product added successfully!";
        if (isset($image_success_msg)) {
            $success_message .= $image_success_msg;
        }
    } catch (Exception $e) {
        $error_message = "Error saving product: " . $e->getMessage();
    }
}

// Get products and categories
try {
    require_once '../config/database.php';
    $db = new Database();
    
    // Get filter
    $category_filter = $_GET['category'] ?? '';
    
    // Get products with variant count
    $query = "SELECT p.*, 
                     COUNT(pv.id) as variant_count,
                     GROUP_CONCAT(DISTINCT pv.variant_name SEPARATOR ', ') as variant_names
              FROM products p 
              LEFT JOIN product_variants pv ON p.id = pv.product_id 
              WHERE 1=1";
    $params = [];
    
    if ($category_filter) {
        $query .= " AND p.category = :category";
        $params[':category'] = $category_filter;
    }
    
    $query .= " GROUP BY p.id ORDER BY p.created_at DESC";
    
    $db->query($query);
    foreach ($params as $param => $value) {
        $db->bind($param, $value);
    }
    $products = $db->resultset();
    
    // Get categories
    $db->query("SELECT DISTINCT name FROM categories ORDER BY name ASC");
    $categories = $db->resultset();
    
} catch (Exception $e) {
    $products = [];
    $categories = [];
    $error_message = "Database error: " . $e->getMessage();
}

// Get product for editing
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    foreach ($products as $product) {
        if ($product['id'] == $edit_id) {
            $edit_product = $product;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Maniafinds Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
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
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        .badge {
            padding: 8px 12px;
            border-radius: 20px;
        }
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        /* Enhanced Product Display Styles */
        .product-details {
            max-width: 300px;
        }
        
        .product-name {
            color: #2c3e50;
            font-size: 1.1em;
            line-height: 1.3;
        }
        
        .product-description {
            color: #6c757d;
            line-height: 1.4;
        }
        
        .product-variants {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        
        .product-variants .badge {
            font-size: 0.75em;
            padding: 4px 8px;
        }
        
        .product-badge .badge {
            font-size: 0.8em;
            padding: 5px 10px;
        }
        
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .product-image-link {
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .product-image-link:hover .product-image {
            border-color: #667eea;
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        /* Image Preview Styles */
        #imagePreviewSection {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
        }
        
        #imagePreviewContainer img {
            border: 2px solid #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        /* Variants Section Styles */
        #variantsSection {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        
        /* Variant Management Modal Styles */
        .variant-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            margin-bottom: 15px;
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .variant-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px 10px 0 0;
        }
        
        .variant-card .card-body {
            padding: 20px;
        }
        
        .variant-badge {
            font-size: 0.8em;
            padding: 4px 8px;
            margin: 2px;
        }
        
        .btn-group .btn {
            margin-right: 2px;
        }
        
        .btn-group .btn:last-child {
            margin-right: 0;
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-box"></i> Product Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal">
                        <i class="fas fa-plus"></i> Add Product
                    </button>
                </div>
                
                <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Filter Section -->
                <div class="filter-section">
                    <form method="GET" class="row align-items-end">
                        <div class="col-md-4">
                            <label for="category" class="form-label">Filter by Category</label>
                            <select class="form-select" name="category" id="category" onchange="this.form.submit()">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['name']); ?>" 
                                        <?php echo $category_filter === $cat['name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex gap-2">
                                <a href="products.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Clear Filter
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Products Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-list"></i> Products 
                            <?php if ($category_filter): ?>
                                - <?php echo htmlspecialchars($category_filter); ?>
                            <?php endif; ?>
                            (<?php echo count($products); ?> items)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($products)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Product Details</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td>
                                            <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="product-image-link">
                                                <img src="../assets/images/<?php echo htmlspecialchars($product['image']); ?>" 
                                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                                     class="product-image"
                                                     title="Click to view product details">
                                            </a>
                                        </td>
                                        <td>
                                            <div class="product-details">
                                                <strong class="product-name"><?php echo htmlspecialchars($product['name']); ?></strong>
                                                <?php if ($product['description']): ?>
                                                    <div class="product-description text-muted small mt-1">
                                                        <?php echo htmlspecialchars(substr($product['description'], 0, 150)); ?>
                                                        <?php if (strlen($product['description']) > 150): ?>...<?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- Variants Display -->
                                                <?php if ($product['variant_count'] > 0): ?>
                                                    <div class="product-variants mt-2">
                                                        <span class="badge bg-success me-1">
                                                            <i class="fas fa-layer-group"></i> <?php echo $product['variant_count']; ?> Variants
                                                        </span>
                                                        <?php if (!empty($product['variant_names'])): ?>
                                                            <span class="badge bg-info">
                                                                <i class="fas fa-tags"></i> <?php echo htmlspecialchars($product['variant_names']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php elseif (!empty($product['sizes']) || !empty($product['colors'])): ?>
                                                    <div class="product-variants mt-2">
                                                        <?php if (!empty($product['sizes'])): ?>
                                                            <span class="badge bg-info me-1">
                                                                <i class="fas fa-ruler"></i> Sizes: <?php echo htmlspecialchars($product['sizes']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                        <?php if (!empty($product['colors'])): ?>
                                                            <span class="badge bg-warning">
                                                                <i class="fas fa-palette"></i> Colors: <?php echo htmlspecialchars($product['colors']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- Badge Display -->
                                                <?php if (!empty($product['badge'])): ?>
                                                    <div class="product-badge mt-1">
                                                        <span class="badge bg-<?php echo $product['badge'] === 'Sale' ? 'danger' : ($product['badge'] === 'New' ? 'success' : 'primary'); ?>">
                                                            <?php echo htmlspecialchars($product['badge']); ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($product['category']); ?></td>
                                        <td>
                                            <strong>₦<?php echo number_format($product['price'], 2); ?></strong>
                                            <?php if ($product['original_price']): ?>
                                            <br><small class="text-muted text-decoration-line-through">₦<?php echo number_format($product['original_price'], 2); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $product['stock_quantity'] <= 5 ? 'danger' : ($product['stock_quantity'] <= 10 ? 'warning' : 'success'); ?>">
                                                <?php echo $product['stock_quantity']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $product['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($product['status']); ?>
                                            </span>
                                            <?php if ($product['badge']): ?>
                                            <br><span class="badge bg-info"><?php echo $product['badge']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-sm btn-outline-primary" onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-info" onclick="manageVariants(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')">
                                                    <i class="fas fa-layer-group"></i>
                                                </button>
                                                <a href="image_manager.php?product_id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-warning" title="Manage Images">
                                                    <i class="fas fa-images"></i>
                                                </a>
                                                <a href="product_manager.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-success" title="Advanced Edit">
                                                    <i class="fas fa-cogs"></i>
                                                </a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product?')">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <button type="submit" name="delete_product" class="btn btn-sm btn-outline-danger">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-box fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No products found</h5>
                            <p class="text-muted">Add your first product to get started!</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Product Modal -->
    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add/Edit Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="product_id" id="product_id">
                        <input type="hidden" name="existing_image" id="existing_image">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Product Name *</label>
                                    <input type="text" class="form-control" name="name" id="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category" class="form-label">Category *</label>
                                    <select class="form-select" name="category" id="category_select" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat['name']); ?>">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="price" class="form-label">Price (₦) *</label>
                                    <input type="number" class="form-control" name="price" id="price" step="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="original_price" class="form-label">Original Price (₦)</label>
                                    <input type="number" class="form-control" name="original_price" id="original_price" step="0.01">
                                    <small class="form-text text-muted">Leave empty if no discount</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="stock_quantity" class="form-label">Stock Quantity *</label>
                                    <input type="number" class="form-control" name="stock_quantity" id="stock_quantity" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="badge" class="form-label">Badge</label>
                                    <select class="form-select" name="badge" id="badge">
                                        <option value="">No Badge</option>
                                        <option value="New">New</option>
                                        <option value="Sale">Sale</option>
                                        <option value="Hot">Hot</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Multiple Images Section -->
                        <div class="mb-3">
                            <label class="form-label">Product Images</label>
                            <div class="row">
                                <div class="col-md-12">
                                    <label for="primary_image" class="form-label">Primary Image *</label>
                                    <input type="file" class="form-control" name="primary_image" id="primary_image" accept="image/*">
                                    <small class="form-text text-muted">Main product image (leave empty to keep existing)</small>
                                    <div id="currentPrimaryImage" class="mt-2" style="display: none;">
                                        <img src="" alt="Current" style="max-width: 100px; max-height: 100px; border-radius: 5px;">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Additional Images Management -->
                            <div class="mt-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-0">Additional Product Images (Gallery)</h6>
                                    <button type="button" class="btn btn-sm btn-success" onclick="document.getElementById('additionalImagesInput').click()">
                                        <i class="fas fa-plus me-1"></i>Add Images
                                    </button>
                                </div>
                                <input type="file" id="additionalImagesInput" accept="image/*" multiple style="display: none;" onchange="handleAdditionalImages(this)">
                                
                                <!-- Existing Product Images -->
                                <div id="existingImagesContainer" class="row g-3 mb-3">
                                    <!-- Existing images will be loaded here when editing -->
                                </div>
                                
                                <!-- New Images to Upload -->
                                <div id="newImagesContainer" class="row g-3">
                                    <!-- New images preview will appear here -->
                                </div>
                                
                                <input type="hidden" name="deleted_images" id="deletedImages" value="">
                                <div id="newImagesData"></div>
                            </div>
                        </div>
                        
                        <!-- Size and Color Options -->
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="enableVariants" name="enable_variants">
                                <label class="form-check-label" for="enableVariants">
                                    Enable Size & Color Options
                                </label>
                            </div>
                        </div>
                        
                        <div id="variantsSection" style="display: none;">
                            <h6>Product Variants</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="sizes" class="form-label">Available Sizes</label>
                                    <input type="text" class="form-control" name="sizes" id="sizes" placeholder="e.g., S, M, L, XL (comma separated)">
                                    <small class="form-text text-muted">Leave empty if no size options</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="colors" class="form-label">Available Colors</label>
                                    <input type="text" class="form-control" name="colors" id="colors" placeholder="e.g., Red, Blue, Black (comma separated)">
                                    <small class="form-text text-muted">Leave empty if no color options</small>
                                </div>
                            </div>
                        </div>

                        <!-- Product Variations -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">Product Variations (Up to 8)</h6>
                                <button type="button" class="btn btn-sm btn-primary" onclick="addProductVariation()">
                                    <i class="fas fa-plus me-1"></i>Add Variation
                                </button>
                            </div>
                            
                            <div id="productVariationsContainer">
                                <p class="text-muted">No variations added yet. Click "Add Variation" to create product variations with different prices and images.</p>
                            </div>
                            
                            <input type="hidden" name="product_variations" id="productVariationsData" value="[]">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_product" class="btn btn-primary">Save Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Variant Management Modal -->
    <div class="modal fade" id="variantModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Manage Product Variants</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 id="variantProductName">Product Variants</h6>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addVariant()">
                            <i class="fas fa-plus me-1"></i>Add Variant
                        </button>
                    </div>
                    
                    <div id="variantsContainer">
                        <p class="text-muted">No variants added yet. Click "Add Variant" to create product variations.</p>
                    </div>
                    
                    <input type="hidden" id="currentProductId" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="saveVariants()">Save Variants</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Product variations variables
        let productVariations = [];
        let variationCounter = 0;
        
        // Variant management variables
        let variants = [];
        let variantCounter = 0;
        
        // Toggle variants section
        document.getElementById('enableVariants').addEventListener('change', function() {
            const variantsSection = document.getElementById('variantsSection');
            variantsSection.style.display = this.checked ? 'block' : 'none';
        });
        
        // Add product variation
        function addProductVariation() {
            if (productVariations.length >= 8) {
                alert('Maximum 8 variations allowed per product');
                return;
            }
            
            const variationId = 'variation_' + (++variationCounter);
            const variation = {
                id: variationId,
                name: '',
                price: '',
                original_price: '',
                stock: '',
                image: '',
                description: ''
            };
            
            productVariations.push(variation);
            renderProductVariations();
        }
        
        // Render product variations
        function renderProductVariations() {
            const container = document.getElementById('productVariationsContainer');
            
            if (productVariations.length === 0) {
                container.innerHTML = '<p class="text-muted">No variations added yet. Click "Add Variation" to create product variations with different prices and images.</p>';
                return;
            }
            
            container.innerHTML = productVariations.map((variation, index) => `
                <div class="card mb-3" id="${variation.id}">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Variation ${index + 1}</h6>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeProductVariation('${variation.id}')">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Variation Name *</label>
                                    <input type="text" class="form-control" placeholder="e.g., Red T-Shirt, Blue Jeans" 
                                           value="${variation.name}" 
                                           onchange="updateProductVariation('${variation.id}', 'name', this.value)" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Variation Image *</label>
                                    <input type="file" class="form-control" accept="image/*" 
                                           onchange="uploadVariationImage('${variation.id}', this)" required>
                                    <small class="form-text text-muted">Upload a specific image for this variation</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Price (₦) *</label>
                                    <input type="number" step="0.01" class="form-control" 
                                           value="${variation.price}" 
                                           onchange="updateProductVariation('${variation.id}', 'price', this.value)" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Original Price (₦)</label>
                                    <input type="number" step="0.01" class="form-control" 
                                           value="${variation.original_price}" 
                                           onchange="updateProductVariation('${variation.id}', 'original_price', this.value)">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Stock *</label>
                                    <input type="number" class="form-control" 
                                           value="${variation.stock}" 
                                           onchange="updateProductVariation('${variation.id}', 'stock', this.value)" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Variation Description</label>
                            <textarea class="form-control" rows="2" placeholder="Optional description for this variation"
                                      onchange="updateProductVariation('${variation.id}', 'description', this.value)">${variation.description}</textarea>
                        </div>
                        
                        <!-- Image Preview -->
                        <div id="${variation.id}_preview" class="mt-2" style="display: none;">
                            <label class="form-label">Image Preview:</label>
                            <div class="text-center">
                                <img id="${variation.id}_img" src="" alt="Variation Preview" 
                                     style="max-width: 150px; max-height: 150px; object-fit: cover; border-radius: 8px; border: 2px solid #dee2e6;">
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }
        
        // Update product variation
        function updateProductVariation(variationId, field, value) {
            const variation = productVariations.find(v => v.id === variationId);
            if (variation) {
                variation[field] = value;
                updateProductVariationsData();
            }
        }
        
        // Remove product variation
        function removeProductVariation(variationId) {
            if (confirm('Are you sure you want to remove this variation?')) {
                productVariations = productVariations.filter(v => v.id !== variationId);
                renderProductVariations();
                updateProductVariationsData();
            }
        }
        
        // Upload variation image
        function uploadVariationImage(variationId, input) {
            const file = input.files[0];
            if (!file) return;
            
            // Validate file
            if (!file.type.startsWith('image/')) {
                alert('Please select an image file');
                return;
            }
            
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB');
                return;
            }
            
            // Create preview
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById(`${variationId}_preview`);
                const img = document.getElementById(`${variationId}_img`);
                
                img.src = e.target.result;
                preview.style.display = 'block';
                
                // Store the file for later upload
                const variation = productVariations.find(v => v.id === variationId);
                if (variation) {
                    variation.imageFile = file;
                    variation.image = file.name; // Temporary name
                }
            };
            reader.readAsDataURL(file);
        }
        
        // Update product variations data
        function updateProductVariationsData() {
            document.getElementById('productVariationsData').value = JSON.stringify(productVariations);
        }
        
        // Manage variants function
        function manageVariants(productId, productName) {
            document.getElementById('currentProductId').value = productId;
            document.getElementById('variantProductName').textContent = `Variants for: ${productName}`;
            
            // Load existing variants
            loadVariants(productId);
            
            // Show modal
            var modal = new bootstrap.Modal(document.getElementById('variantModal'));
            modal.show();
        }
        
        // Load existing variants
        function loadVariants(productId) {
            fetch(`api/load_variants.php?product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        variants = data.variants.map((variant, index) => ({
                            id: `variant_${index + 1}`,
                            variant_display_name: variant.variant_name,
                            name: variant.variant_name,
                            value: variant.variant_value,
                            price: variant.price,
                            original_price: variant.original_price,
                            stock: variant.stock_quantity,
                            sku: variant.sku,
                            status: variant.status,
                            images: []
                        }));
                        variantCounter = variants.length;
                        renderVariants();
                    } else {
                        variants = [];
                        variantCounter = 0;
                        renderVariants();
                    }
                })
                .catch(error => {
                    console.error('Error loading variants:', error);
                    variants = [];
                    variantCounter = 0;
                    renderVariants();
                });
        }
        
        // Add variant
        function addVariant() {
            if (variants.length >= 8) {
                alert('Maximum 8 variants allowed per product');
                return;
            }
            
            const variantId = 'variant_' + (++variantCounter);
            const variant = {
                id: variantId,
                variant_display_name: '',
                name: '',
                value: '',
                price: '',
                original_price: '',
                stock: '',
                sku: '',
                status: 'active',
                images: []
            };
            
            variants.push(variant);
            renderVariants();
        }
        
        // Render variants
        function renderVariants() {
            const container = document.getElementById('variantsContainer');
            
            if (variants.length === 0) {
                container.innerHTML = '<p class="text-muted">No variants added yet. Click "Add Variant" to create product variations.</p>';
                return;
            }
            
            container.innerHTML = variants.map(variant => `
                <div class="variant-card" id="${variant.id}">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Variant ${variants.indexOf(variant) + 1}</h6>
                        <button type="button" class="btn btn-sm btn-outline-light" onclick="removeVariant('${variant.id}')">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Variant Name *</label>
                                    <input type="text" class="form-control" placeholder="e.g., Red T-Shirt" 
                                           value="${variant.variant_display_name || ''}" 
                                           onchange="updateVariant('${variant.id}', 'variant_display_name', this.value)" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Variant Type (e.g., Size, Color)</label>
                                    <input type="text" class="form-control" placeholder="e.g., Size" 
                                           value="${variant.name}" 
                                           onchange="updateVariant('${variant.id}', 'name', this.value)">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Variant Value (e.g., Large, Red)</label>
                                    <input type="text" class="form-control" placeholder="e.g., Large" 
                                           value="${variant.value}" 
                                           onchange="updateVariant('${variant.id}', 'value', this.value)">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Price (₦) *</label>
                                    <input type="number" step="0.01" class="form-control" 
                                           value="${variant.price}" 
                                           onchange="updateVariant('${variant.id}', 'price', this.value)" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Original Price (₦)</label>
                                    <input type="number" step="0.01" class="form-control" 
                                           value="${variant.original_price}" 
                                           onchange="updateVariant('${variant.id}', 'original_price', this.value)">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Stock *</label>
                                    <input type="number" class="form-control" 
                                           value="${variant.stock}" 
                                           onchange="updateVariant('${variant.id}', 'stock', this.value)" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">SKU</label>
                                    <input type="text" class="form-control" 
                                           value="${variant.sku}" 
                                           onchange="updateVariant('${variant.id}', 'sku', this.value)">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-control" onchange="updateVariant('${variant.id}', 'status', this.value)">
                                        <option value="active" ${variant.status === 'active' ? 'selected' : ''}>Active</option>
                                        <option value="inactive" ${variant.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }
        
        // Update variant
        function updateVariant(variantId, field, value) {
            const variant = variants.find(v => v.id === variantId);
            if (variant) {
                variant[field] = value;
            }
        }
        
        // Remove variant
        function removeVariant(variantId) {
            if (confirm('Are you sure you want to remove this variant?')) {
                variants = variants.filter(v => v.id !== variantId);
                renderVariants();
            }
        }
        
        // Save variants
        function saveVariants() {
            const productId = document.getElementById('currentProductId').value;
            
            // Validate variants
            for (let variant of variants) {
                if (!variant.variant_display_name || !variant.price || !variant.stock) {
                    alert('Please fill in all required fields for all variants (Name, Price, Stock)');
                    return;
                }
            }
            
            // Send data to server
            fetch('api/save_variants.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    variants: variants
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Variants saved successfully!');
                    bootstrap.Modal.getInstance(document.getElementById('variantModal')).hide();
                    location.reload(); // Refresh the page to show updated variants
                } else {
                    alert('Error saving variants: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error saving variants: ' + error.message);
            });
        }
        
        // Image preview functionality
        document.getElementById('primary_image').addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewDiv = document.getElementById('currentPrimaryImage');
                    previewDiv.querySelector('img').src = e.target.result;
                    previewDiv.style.display = 'block';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
        
        // New images array to track files for upload
        let newImagesToUpload = [];
        let deletedImageIds = [];
        
        function previewImage(input, type) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewSection = document.getElementById('imagePreviewSection');
                    const container = document.getElementById('imagePreviewContainer');
                    
                    if (type === 'primary') {
                        container.innerHTML = `
                            <div class="col-md-3 mb-2">
                                <div class="position-relative">
                                    <img src="${e.target.result}" class="img-thumbnail" style="width: 100px; height: 100px; object-fit: cover;">
                                    <span class="badge bg-primary position-absolute top-0 start-0">Primary</span>
                                </div>
                            </div>
                        `;
                    }
                    
                    previewSection.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        function previewMultipleImages(input) {
            const previewSection = document.getElementById('imagePreviewSection');
            const container = document.getElementById('imagePreviewContainer');
            const primaryPreview = container.querySelector('.col-md-3');
            
            if (input.files && input.files.length > 0) {
                let additionalHtml = '';
                
                for (let i = 0; i < Math.min(input.files.length, 3); i++) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        additionalHtml += `
                            <div class="col-md-3 mb-2">
                                <div class="position-relative">
                                    <img src="${e.target.result}" class="img-thumbnail" style="width: 100px; height: 100px; object-fit: cover;">
                                    <span class="badge bg-secondary position-absolute top-0 start-0">Additional ${i + 1}</span>
                                </div>
                            </div>
                        `;
                        
                        // Update container with all images
                        if (primaryPreview) {
                            container.innerHTML = primaryPreview.outerHTML + additionalHtml;
                        } else {
                            container.innerHTML = additionalHtml;
                        }
                        
                        previewSection.style.display = 'block';
                    };
                    reader.readAsDataURL(input.files[i]);
                }
            }
        }
        
        // Handle additional images selection
        function handleAdditionalImages(input) {
            if (!input.files || input.files.length === 0) return;
            
            const container = document.getElementById('newImagesContainer');
            
            Array.from(input.files).forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const imageId = 'new_' + Date.now() + '_' + index;
                    newImagesToUpload.push({ id: imageId, file: file });
                    
                    const imageCard = document.createElement('div');
                    imageCard.className = 'col-md-3';
                    imageCard.id = imageId;
                    imageCard.innerHTML = `
                        <div class="card">
                            <img src="${e.target.result}" class="card-img-top" style="height: 150px; object-fit: cover;">
                            <div class="card-body p-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-success">New</span>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="removeNewImage('${imageId}')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    container.appendChild(imageCard);
                };
                reader.readAsDataURL(file);
            });
            
            // Reset input
            input.value = '';
        }
        
        // Remove newly added image (not yet uploaded)
        function removeNewImage(imageId) {
            // Remove from array
            newImagesToUpload = newImagesToUpload.filter(img => img.id !== imageId);
            // Remove from DOM
            document.getElementById(imageId).remove();
        }
        
        // Load existing images when editing product
        function loadExistingImages(productId) {
            console.log('Loading images for product ID:', productId);
            fetch(`api/get_product_images.php?product_id=${productId}`)
                .then(response => {
                    console.log('API Response status:', response.status);
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('API Response data:', data);
                    if (data.success && data.images) {
                        const container = document.getElementById('existingImagesContainer');
                        container.innerHTML = '';
                        
                        if (data.images.length === 0) {
                            container.innerHTML = '<div class="col-12"><p class="text-muted">No additional images yet. Click "+ Add Images" to add some!</p></div>';
                            return;
                        }
                        
                        data.images.forEach(image => {
                            const imageCard = document.createElement('div');
                            imageCard.className = 'col-md-3';
                            imageCard.id = 'existing_' + image.id;
                            imageCard.innerHTML = `
                                <div class="card">
                                    <img src="../assets/images/${image.image_path}" class="card-img-top" style="height: 150px; object-fit: cover;">
                                    <div class="card-body p-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">Image #${image.id}</small>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteExistingImage(${image.id})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            `;
                            container.appendChild(imageCard);
                        });
                    } else {
                        console.log('No images found or API returned error');
                        const container = document.getElementById('existingImagesContainer');
                        container.innerHTML = '<div class="col-12"><p class="text-muted">No additional images yet. Click "+ Add Images" to add some!</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error loading images:', error);
                    const container = document.getElementById('existingImagesContainer');
                    container.innerHTML = '<div class="col-12"><p class="text-muted">Error loading images. You can still add new images!</p></div>';
                });
        }
        
        // Delete existing image
        function deleteExistingImage(imageId) {
            if (confirm('Are you sure you want to delete this image?')) {
                // Add to deleted array
                deletedImageIds.push(imageId);
                document.getElementById('deletedImages').value = deletedImageIds.join(',');
                
                // Remove from DOM
                document.getElementById('existing_' + imageId).remove();
            }
        }
        
        // Handle form submission with images - ALWAYS use AJAX if there are images
        document.querySelector('#productModal form').addEventListener('submit', function(event) {
            // If there are new images to upload, use AJAX
            if (newImagesToUpload.length > 0) {
                event.preventDefault();
                
                console.log('=== Form submission with images (AJAX) ===');
                console.log('Number of new images:', newImagesToUpload.length);
                
                const form = event.target;
                const formData = new FormData(form);
                
                // Add new images to form data
                newImagesToUpload.forEach((img, index) => {
                    console.log(`Adding image ${index + 1}:`, img.file.name, `(${(img.file.size / 1024).toFixed(2)} KB)`);
                    formData.append('new_product_images[]', img.file);
                });
                
                console.log('FormData prepared, sending to server...');
                console.log('Form data contents:');
                for (let pair of formData.entries()) {
                    if (pair[1] instanceof File) {
                        console.log(`  ${pair[0]}: [File] ${pair[1].name} (${(pair[1].size / 1024).toFixed(2)} KB)`);
                    } else {
                        console.log(`  ${pair[0]}: ${pair[1]}`);
                    }
                }
                
                // Submit form with FormData
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    console.log('Server response status:', response.status);
                    console.log('Response headers:', response.headers);
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.text();
                })
                .then(data => {
                    console.log('Server response received:', data.substring(0, 500));
                    // Check if there's an error message in the response
                    if (data.includes('error') || data.includes('Error') || data.includes('Failed')) {
                        console.error('Server returned an error:', data);
                        alert('Product saved but there may have been issues with images. Please check the product and try again if needed.');
                    }
                    // Reload page to show updated data
                    console.log('Reloading page...');
                    window.location.reload();
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    alert('Error saving product: ' + error.message + '\n\nPlease check the console for more details.');
                });
            } else {
                console.log('=== Form submission without new images (normal POST) ===');
                // Let the form submit normally
            }
        });
        
        function editProduct(product) {
            // Reset images
            newImagesToUpload = [];
            deletedImageIds = [];
            document.getElementById('newImagesContainer').innerHTML = '';
            document.getElementById('deletedImages').value = '';
            
            document.getElementById('product_id').value = product.id;
            document.getElementById('name').value = product.name;
            document.getElementById('description').value = product.description || '';
            document.getElementById('price').value = product.price;
            document.getElementById('original_price').value = product.original_price || '';
            document.getElementById('category_select').value = product.category;
            document.getElementById('stock_quantity').value = product.stock_quantity;
            document.getElementById('badge').value = product.badge || '';
            document.getElementById('existing_image').value = product.image;
            
            // Show current primary image
            if (product.image) {
                const previewDiv = document.getElementById('currentPrimaryImage');
                previewDiv.querySelector('img').src = '../assets/images/' + product.image;
                previewDiv.style.display = 'block';
            }
            
            // Load existing additional images
            loadExistingImages(product.id);
            
            // Handle variants if they exist
            if (product.sizes || product.colors) {
                document.getElementById('enableVariants').checked = true;
                document.getElementById('variantsSection').style.display = 'block';
                document.getElementById('sizes').value = product.sizes || '';
                document.getElementById('colors').value = product.colors || '';
            }
            
            document.querySelector('#productModal .modal-title').textContent = 'Edit Product';
            
            var modal = new bootstrap.Modal(document.getElementById('productModal'));
            modal.show();
        }
        
        // Reset form when adding new product
        document.getElementById('productModal').addEventListener('hidden.bs.modal', function () {
            if (!document.getElementById('product_id').value) {
                document.querySelector('form').reset();
                document.querySelector('#productModal .modal-title').textContent = 'Add Product';
                document.getElementById('imagePreviewSection').style.display = 'none';
                document.getElementById('imagePreviewContainer').innerHTML = '';
                
                // Reset product variations
                productVariations = [];
                variationCounter = 0;
                renderProductVariations();
                
                // Reset variants section
                document.getElementById('variantsSection').style.display = 'none';
                document.getElementById('enableVariants').checked = false;
            }
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const primaryImage = document.getElementById('primary_image');
            const additionalImages = document.getElementById('additional_images');
            
            if (!primaryImage.files[0] && !document.getElementById('existing_image').value) {
                e.preventDefault();
                alert('Please select a primary image for the product.');
                return false;
            }
            
            if (additionalImages.files.length > 8) {
                e.preventDefault();
                alert('You can only upload up to 8 additional images.');
                return false;
            }
            
            // Validate product variations
            for (let variation of productVariations) {
                if (!variation.name || !variation.price || !variation.stock) {
                    e.preventDefault();
                    alert('Please fill in all required fields for all variations (Name, Price, Stock).');
                    return false;
                }
            }
        });
    </script>
</body>
</html>