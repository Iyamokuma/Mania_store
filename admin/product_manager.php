<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$db = new Database();
$message = '';
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_edit = $product_id > 0;

// Get categories
$db->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $db->resultset();

$product = null;
$product_images = [];
$product_variants = [];

if ($is_edit) {
    // Get product details
    $db->query("SELECT * FROM products WHERE id = :id");
    $db->bind(':id', $product_id);
    $product = $db->single();
    
    if (!$product) {
        header('Location: products.php');
        exit;
    }
    
    // Get product images
    $db->query("SELECT * FROM product_images WHERE product_id = :product_id ORDER BY sort_order ASC");
    $db->bind(':product_id', $product_id);
    $product_images = $db->resultset();
    
    // Get product variants
    $db->query("SELECT * FROM product_variants WHERE product_id = :product_id ORDER BY variant_name, variant_value");
    $db->bind(':product_id', $product_id);
    $product_variants = $db->resultset();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = floatval($_POST['price']);
        $original_price = !empty($_POST['original_price']) ? floatval($_POST['original_price']) : null;
        $category = trim($_POST['category']);
        $badge = trim($_POST['badge']);
        $stock_quantity = intval($_POST['stock_quantity']);
        $primary_image = trim($_POST['primary_image']);
        $available_sizes = trim($_POST['available_sizes']);
        $available_colors = trim($_POST['available_colors']);
        $color_codes = trim($_POST['color_codes']);
        
        // Validate description length
        if (strlen($description) > 150) {
            throw new Exception('Description must be 150 characters or less');
        }
        
        $discount = 0;
        if ($original_price && $original_price > $price) {
            $discount = round((($original_price - $price) / $original_price) * 100);
        }
        
        if ($is_edit) {
            // Update product
            $db->query("UPDATE products SET name = :name, description = :description, price = :price, original_price = :original_price, category = :category, badge = :badge, discount_percentage = :discount, stock_quantity = :stock, primary_image = :primary_image, available_sizes = :sizes, available_colors = :colors, color_codes = :color_codes WHERE id = :id");
            $db->bind(':id', $product_id);
        } else {
            // Create product
            $db->query("INSERT INTO products (name, description, price, original_price, category, badge, discount_percentage, stock_quantity, primary_image, image, available_sizes, available_colors, color_codes) VALUES (:name, :description, :price, :original_price, :category, :badge, :discount, :stock, :primary_image, :primary_image, :sizes, :colors, :color_codes)");
        }
        
        $db->bind(':name', $name);
        $db->bind(':description', $description);
        $db->bind(':price', $price);
        $db->bind(':original_price', $original_price);
        $db->bind(':category', $category);
        $db->bind(':badge', $badge);
        $db->bind(':discount', $discount);
        $db->bind(':stock', $stock_quantity);
        $db->bind(':primary_image', $primary_image);
        $db->bind(':sizes', $available_sizes);
        $db->bind(':colors', $available_colors);
        $db->bind(':color_codes', $color_codes);
        
        if (!$db->execute()) {
            throw new Exception('Failed to save product');
        }
        
        if (!$is_edit) {
            $product_id = $db->lastInsertId();
        }
        
        // Handle additional images
        if (!empty($_POST['additional_images'])) {
            // Delete existing additional images
            $db->query("DELETE FROM product_images WHERE product_id = :product_id");
            $db->bind(':product_id', $product_id);
            $db->execute();
            
            $additional_images = json_decode($_POST['additional_images'], true);
            foreach ($additional_images as $index => $image) {
                $db->query("INSERT INTO product_images (product_id, image_path, alt_text, sort_order) VALUES (:product_id, :image_path, :alt_text, :sort_order)");
                $db->bind(':product_id', $product_id);
                $db->bind(':image_path', $image);
                $db->bind(':alt_text', $name . ' - Image ' . ($index + 1));
                $db->bind(':sort_order', $index);
                $db->execute();
            }
        }
        
        // Handle variants
        if (!empty($_POST['variants'])) {
            // Delete existing variants
            $db->query("DELETE FROM product_variants WHERE product_id = :product_id");
            $db->bind(':product_id', $product_id);
            $db->execute();
            
            $variants = json_decode($_POST['variants'], true);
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
                
                $variant_id = $db->lastInsertId();
                
                // Handle variant images
                if (!empty($variant['images'])) {
                    foreach ($variant['images'] as $index => $image) {
                        $db->query("INSERT INTO variant_images (variant_id, image_path, alt_text, sort_order) VALUES (:variant_id, :image_path, :alt_text, :sort_order)");
                        $db->bind(':variant_id', $variant_id);
                        $db->bind(':image_path', $image);
                        $db->bind(':alt_text', $variant['value'] . ' - Image ' . ($index + 1));
                        $db->bind(':sort_order', $index);
                        $db->execute();
                    }
                }
            }
        }
        
        $message = '<div class="alert alert-success">Product saved successfully!</div>';
        
        // Refresh data
        if ($is_edit) {
            $db->query("SELECT * FROM products WHERE id = :id");
            $db->bind(':id', $product_id);
            $product = $db->single();
            
            $db->query("SELECT * FROM product_images WHERE product_id = :product_id ORDER BY sort_order ASC");
            $db->bind(':product_id', $product_id);
            $product_images = $db->resultset();
            
            $db->query("SELECT * FROM product_variants WHERE product_id = :product_id ORDER BY variant_name, variant_value");
            $db->bind(':product_id', $product_id);
            $product_variants = $db->resultset();
        }
        
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Product - Maniafinds Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            margin: 5px 0;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .image-upload-area {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
        }
        .image-upload-area:hover {
            border-color: #667eea;
            background-color: #f8f9ff;
        }
        .image-upload-area.dragover {
            border-color: #667eea;
            background-color: #e3f2fd;
        }
        .uploaded-image {
            position: relative;
            display: inline-block;
            margin: 5px;
        }
        .uploaded-image img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #ddd;
        }
        .remove-image {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            font-size: 12px;
            cursor: pointer;
        }
        .variant-item {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            background: white;
        }
        .variant-images {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        .char-counter {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .char-counter.warning {
            color: #ff9800;
        }
        .char-counter.danger {
            color: #f44336;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white">Maniafinds Admin</h4>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt me-2"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="products.php">
                                <i class="fas fa-box me-2"></i>
                                Products
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <i class="fas fa-shopping-cart me-2"></i>
                                Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="payments.php">
                                <i class="fas fa-credit-card me-2"></i>
                                Payments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="categories.php">
                                <i class="fas fa-tags me-2"></i>
                                Categories
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>
                                Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-<?php echo $is_edit ? 'edit' : 'plus'; ?> me-2"></i>
                        <?php echo $is_edit ? 'Edit' : 'Add New'; ?> Product
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="products.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Back to Products
                        </a>
                    </div>
                </div>

                <?php echo $message; ?>

                <form method="POST" id="productForm">
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Basic Information -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Basic Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="name" class="form-label">Product Name *</label>
                                                <input type="text" class="form-control" name="name" id="name" 
                                                       value="<?php echo $product ? htmlspecialchars($product['name']) : ''; ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="category" class="form-label">Category *</label>
                                                <select class="form-control" name="category" required>
                                                    <option value="">Select Category</option>
                                                    <?php foreach ($categories as $category): ?>
                                                    <option value="<?php echo htmlspecialchars($category['name']); ?>"
                                                            <?php echo ($product && $product['category'] === $category['name']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($category['name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Product Description (Max 150 characters) *</label>
                                        <textarea class="form-control" name="description" id="description" rows="3" 
                                                  maxlength="150" required><?php echo $product ? htmlspecialchars($product['description']) : ''; ?></textarea>
                                        <div class="char-counter" id="charCounter">
                                            <span id="charCount">0</span>/150 characters
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="price" class="form-label">Price (₦) *</label>
                                                <input type="number" step="0.01" class="form-control" name="price" 
                                                       value="<?php echo $product ? $product['price'] : ''; ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="original_price" class="form-label">Original Price (₦)</label>
                                                <input type="number" step="0.01" class="form-control" name="original_price" 
                                                       value="<?php echo $product ? $product['original_price'] : ''; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="stock_quantity" class="form-label">Stock Quantity *</label>
                                                <input type="number" class="form-control" name="stock_quantity" 
                                                       value="<?php echo $product ? $product['stock_quantity'] : ''; ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Size and Color Options -->
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="available_sizes" class="form-label">Available Sizes</label>
                                                <input type="text" class="form-control" name="available_sizes" id="available_sizes"
                                                       placeholder="e.g., S,M,L,XL (comma-separated)"
                                                       value="<?php echo $product ? htmlspecialchars($product['available_sizes']) : ''; ?>">
                                                <small class="form-text text-muted">Enter sizes separated by commas (e.g., S,M,L,XL)</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="available_colors" class="form-label">Available Colors</label>
                                                <input type="text" class="form-control" name="available_colors" id="available_colors"
                                                       placeholder="e.g., Red,Blue,Black,White (comma-separated)"
                                                       value="<?php echo $product ? htmlspecialchars($product['available_colors']) : ''; ?>">
                                                <small class="form-text text-muted">Enter colors separated by commas (e.g., Red,Blue,Black,White)</small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="mb-3">
                                                <label for="color_codes" class="form-label">Color Codes (Optional)</label>
                                                <input type="text" class="form-control" name="color_codes" id="color_codes"
                                                       placeholder="e.g., #FF0000,#0000FF,#000000,#FFFFFF (comma-separated)"
                                                       value="<?php echo $product ? htmlspecialchars($product['color_codes']) : ''; ?>">
                                                <small class="form-text text-muted">Enter hex color codes in the same order as colors (e.g., #FF0000,#0000FF,#000000,#FFFFFF)</small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="badge" class="form-label">Badge</label>
                                        <select class="form-control" name="badge">
                                            <option value="">None</option>
                                            <option value="New" <?php echo ($product && $product['badge'] === 'New') ? 'selected' : ''; ?>>New</option>
                                            <option value="Sale" <?php echo ($product && $product['badge'] === 'Sale') ? 'selected' : ''; ?>>Sale</option>
                                            <option value="Hot" <?php echo ($product && $product['badge'] === 'Hot') ? 'selected' : ''; ?>>Hot</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Product Images -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-images me-2"></i>Product Images</h5>
                                </div>
                                <div class="card-body">
                                    <!-- Primary Image -->
                                    <div class="mb-4">
                                        <label class="form-label">Primary Image *</label>
                                        <div class="image-upload-area" id="primaryImageUpload">
                                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                            <p>Click or drag to upload primary image</p>
                                            <small class="text-muted">Supported: JPG, PNG, GIF, WebP (Max 5MB)</small>
                                        </div>
                                        <input type="hidden" name="primary_image" id="primaryImagePath" 
                                               value="<?php echo $product ? $product['primary_image'] : ''; ?>">
                                        <div id="primaryImagePreview" class="mt-3">
                                            <?php if ($product && $product['primary_image']): ?>
                                                <div class="uploaded-image">
                                                    <img src="../assets/images/<?php echo $product['primary_image']; ?>" alt="Primary">
                                                    <button type="button" class="remove-image" onclick="removePrimaryImage()">×</button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Additional Images -->
                                    <div class="mb-3">
                                        <label class="form-label">Additional Images (Optional - Up to 8)</label>
                                        <div class="image-upload-area" id="additionalImagesUpload">
                                            <i class="fas fa-images fa-3x text-muted mb-3"></i>
                                            <p>Click or drag to upload additional images</p>
                                            <small class="text-muted">You can upload up to 8 additional images</small>
                                        </div>
                                        <input type="hidden" name="additional_images" id="additionalImagesData" value="[]">
                                        <div id="additionalImagesPreview" class="mt-3">
                                            <?php foreach ($product_images as $img): ?>
                                                <div class="uploaded-image">
                                                    <img src="../assets/images/<?php echo $img['image_path']; ?>" alt="Additional">
                                                    <button type="button" class="remove-image" onclick="removeAdditionalImage('<?php echo $img['image_path']; ?>')">×</button>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Product Variants -->
                            <div class="card mb-4">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="fas fa-layer-group me-2"></i>Product Variants (Up to 8)</h5>
                                    <button type="button" class="btn btn-sm btn-primary" onclick="addVariant()">
                                        <i class="fas fa-plus me-1"></i>Add Variant
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div id="variantsContainer">
                                        <?php if (empty($product_variants)): ?>
                                            <p class="text-muted">No variants added yet. Variants allow customers to choose different options like size, color, etc.</p>
                                        <?php else: ?>
                                            <?php foreach ($product_variants as $variant): ?>
                                                <!-- Variant items will be populated by JavaScript -->
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <input type="hidden" name="variants" id="variantsData" value="[]">
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <!-- Actions -->
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-cogs me-2"></i>Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-save me-2"></i>
                                            <?php echo $is_edit ? 'Update Product' : 'Create Product'; ?>
                                        </button>
                                        <a href="products.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                    </div>
                                    
                                    <hr>
                                    
                                    <div class="small text-muted">
                                        <p><strong>Tips:</strong></p>
                                        <ul>
                                            <li>Primary image is required</li>
                                            <li>Description limited to 150 characters</li>
                                            <li>Up to 8 additional images per product</li>
                                            <li>Up to 8 variants per product</li>
                                            <li>Each variant can have up to 8 images</li>
                                            <li>All prices in Nigerian Naira (₦)</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="product_manager.js"></script>
</body>
</html>
