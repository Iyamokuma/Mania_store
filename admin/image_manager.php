<?php
session_start();

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$product_id = $_GET['product_id'] ?? 0;
$message = '';
$error_message = '';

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
    
    // Get existing product images
    $db->query("SELECT * FROM product_images WHERE product_id = :product_id ORDER BY sort_order ASC, id ASC");
    $db->bind(':product_id', $product_id);
    $product_images = $db->resultset();
    
    // Handle image upload
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_images'])) {
        $uploaded_images = [];
        
        if (!empty($_FILES['images']['name'][0])) {
            $target_dir = "../assets/images/";
            
            for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $filename = 'product_' . $product_id . '_' . uniqid() . '_' . time() . '_' . $i . '.jpg';
                    $target_file = $target_dir . $filename;
                    
                    // Validate file type
                    $imageFileType = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                        if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $target_file)) {
                            $uploaded_images[] = $filename;
                        }
                    }
                }
            }
            
            // Save to database
            foreach ($uploaded_images as $index => $image) {
                $db->query("INSERT INTO product_images (product_id, image_path, alt_text, sort_order) VALUES (:product_id, :image_path, :alt_text, :sort_order)");
                $db->bind(':product_id', $product_id);
                $db->bind(':image_path', $image);
                $db->bind(':alt_text', $product['name'] . ' - Image ' . (count($product_images) + $index + 1));
                $db->bind(':sort_order', count($product_images) + $index);
                $db->execute();
            }
            
            if (!empty($uploaded_images)) {
                $message = count($uploaded_images) . ' image(s) uploaded successfully!';
                // Refresh images
                $db->query("SELECT * FROM product_images WHERE product_id = :product_id ORDER BY sort_order ASC, id ASC");
                $db->bind(':product_id', $product_id);
                $product_images = $db->resultset();
            }
        }
    }
    
    // Handle image deletion
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_image'])) {
        $image_id = $_POST['image_id'];
        
        // Get image path
        $db->query("SELECT image_path FROM product_images WHERE id = :id AND product_id = :product_id");
        $db->bind(':id', $image_id);
        $db->bind(':product_id', $product_id);
        $image = $db->single();
        
        if ($image) {
            // Delete from database
            $db->query("DELETE FROM product_images WHERE id = :id");
            $db->bind(':id', $image_id);
            $db->execute();
            
            // Delete file
            $file_path = "../assets/images/" . $image['image_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            $message = 'Image deleted successfully!';
            
            // Refresh images
            $db->query("SELECT * FROM product_images WHERE product_id = :product_id ORDER BY sort_order ASC, id ASC");
            $db->bind(':product_id', $product_id);
            $product_images = $db->resultset();
        }
    }
    
    // Handle reordering
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reorder_images'])) {
        $image_orders = $_POST['image_order'] ?? [];
        
        foreach ($image_orders as $image_id => $sort_order) {
            $db->query("UPDATE product_images SET sort_order = :sort_order WHERE id = :id AND product_id = :product_id");
            $db->bind(':sort_order', $sort_order);
            $db->bind(':id', $image_id);
            $db->bind(':product_id', $product_id);
            $db->execute();
        }
        
        $message = 'Image order updated successfully!';
        
        // Refresh images
        $db->query("SELECT * FROM product_images WHERE product_id = :product_id ORDER BY sort_order ASC, id ASC");
        $db->bind(':product_id', $product_id);
        $product_images = $db->resultset();
    }
    
} catch (Exception $e) {
    $error_message = "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Images - <?php echo htmlspecialchars($product['name']); ?> - Admin</title>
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
        .image-preview {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #dee2e6;
        }
        .image-item {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        .image-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }
        .sortable-handle {
            cursor: move;
            color: #6c757d;
        }
        .sortable-handle:hover {
            color: #667eea;
        }
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        .upload-area:hover {
            border-color: #667eea;
            background: #f0f2ff;
        }
        .upload-area.dragover {
            border-color: #667eea;
            background: #e8f0ff;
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
                    <div>
                        <h2><i class="fas fa-images"></i> Manage Images</h2>
                        <p class="text-muted"><?php echo htmlspecialchars($product['name']); ?></p>
                    </div>
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Upload New Images -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-upload"></i> Upload New Images</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" id="uploadForm">
                            <div class="upload-area" id="uploadArea">
                                <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                <h5>Drag & Drop Images Here</h5>
                                <p class="text-muted">or click to select files</p>
                                <input type="file" name="images[]" id="imageInput" multiple accept="image/*" style="display: none;">
                                <button type="button" class="btn btn-primary" onclick="document.getElementById('imageInput').click()">
                                    <i class="fas fa-folder-open"></i> Choose Files
                                </button>
                            </div>
                            <div class="mt-3">
                                <button type="submit" name="upload_images" class="btn btn-success">
                                    <i class="fas fa-upload"></i> Upload Images
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Current Images -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-images"></i> Current Images (<?php echo count($product_images); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($product_images)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-image fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No additional images</h5>
                                <p class="text-muted">Upload some images to get started</p>
                            </div>
                        <?php else: ?>
                            <form method="POST" id="reorderForm">
                                <div class="row" id="imageList">
                                    <?php foreach ($product_images as $index => $image): ?>
                                        <div class="col-md-4 col-lg-3 mb-3" data-image-id="<?php echo $image['id']; ?>">
                                            <div class="image-item">
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="fas fa-grip-vertical sortable-handle me-2"></i>
                                                    <small class="text-muted">Order: <?php echo $image['sort_order'] + 1; ?></small>
                                                </div>
                                                <img src="../assets/images/<?php echo htmlspecialchars($image['image_path']); ?>" 
                                                     alt="<?php echo htmlspecialchars($image['alt_text']); ?>" 
                                                     class="image-preview w-100 mb-2">
                                                <div class="text-center">
                                                    <button type="button" class="btn btn-sm btn-danger" 
                                                            onclick="deleteImage(<?php echo $image['id']; ?>)">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </div>
                                                <input type="hidden" name="image_order[<?php echo $image['id']; ?>]" 
                                                       value="<?php echo $image['sort_order']; ?>" class="sort-order">
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-center mt-3">
                                    <button type="submit" name="reorder_images" class="btn btn-primary">
                                        <i class="fas fa-sort"></i> Update Order
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        // Drag and drop functionality
        const uploadArea = document.getElementById('uploadArea');
        const imageInput = document.getElementById('imageInput');
        
        uploadArea.addEventListener('click', () => imageInput.click());
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            imageInput.files = files;
        });
        
        // Sortable functionality
        const imageList = document.getElementById('imageList');
        if (imageList) {
            new Sortable(imageList, {
                handle: '.sortable-handle',
                animation: 150,
                onEnd: function(evt) {
                    // Update sort order values
                    const items = imageList.querySelectorAll('[data-image-id]');
                    items.forEach((item, index) => {
                        const sortInput = item.querySelector('.sort-order');
                        if (sortInput) {
                            sortInput.value = index;
                        }
                    });
                }
            });
        }
        
        // Delete image function
        function deleteImage(imageId) {
            if (confirm('Are you sure you want to delete this image?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="delete_image" value="1">' +
                                '<input type="hidden" name="image_id" value="' + imageId + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // File input change handler
        imageInput.addEventListener('change', function() {
            const files = this.files;
            if (files.length > 0) {
                uploadArea.innerHTML = '<i class="fas fa-check-circle fa-3x text-success mb-3"></i>' +
                                     '<h5 class="text-success">' + files.length + ' file(s) selected</h5>' +
                                     '<p class="text-muted">Click "Upload Images" to proceed</p>';
            }
        });
    </script>
</body>
</html>
