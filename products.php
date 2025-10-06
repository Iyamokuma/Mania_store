<?php
session_start();
require_once 'config/database.php';

try {
    $db = new Database();
    
    // Get filter parameters
    $category_filter = $_GET['category'] ?? '';
    $search_filter = $_GET['search'] ?? '';
    $sort_by = $_GET['sort'] ?? 'newest';
    $price_min = $_GET['min_price'] ?? '';
    $price_max = $_GET['max_price'] ?? '';
    $page = max(1, intval($_GET['page'] ?? 1));
    $per_page = 12;
    $offset = ($page - 1) * $per_page;
    
    // Build query based on filters
    $query = "SELECT * FROM products WHERE status = 'active'";
    $params = [];
    
    if ($category_filter) {
        $query .= " AND category = :category";
        $params[':category'] = $category_filter;
    }
    
    if ($search_filter) {
        $query .= " AND (name LIKE :search OR description LIKE :search)";
        $params[':search'] = '%' . $search_filter . '%';
    }
    
    if ($price_min !== '') {
        $query .= " AND price >= :min_price";
        $params[':min_price'] = floatval($price_min);
    }
    
    if ($price_max !== '') {
        $query .= " AND price <= :max_price";
        $params[':max_price'] = floatval($price_max);
    }
    
    // Add sorting
    switch ($sort_by) {
        case 'price_low':
            $query .= " ORDER BY price ASC";
            break;
        case 'price_high':
            $query .= " ORDER BY price DESC";
            break;
        case 'name_az':
            $query .= " ORDER BY name ASC";
            break;
        case 'name_za':
            $query .= " ORDER BY name DESC";
            break;
        case 'oldest':
            $query .= " ORDER BY created_at ASC";
            break;
        default:
            $query .= " ORDER BY created_at DESC";
    }
    
    // Get total count for pagination
    $count_query = str_replace("SELECT *", "SELECT COUNT(*) as total", $query);
    $db->query($count_query);
    foreach ($params as $param => $value) {
        $db->bind($param, $value);
    }
    $total_result = $db->single();
    $total_products = $total_result['total'] ?? 0;
    $total_pages = ceil($total_products / $per_page);
    
    // Add pagination
    $query .= " LIMIT :limit OFFSET :offset";
    $params[':limit'] = $per_page;
    $params[':offset'] = $offset;
    
    $db->query($query);
    foreach ($params as $param => $value) {
        $db->bind($param, $value);
    }
    $products = $db->resultset();
    
    // Get all categories for navigation
    $db->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $db->resultset();
    
    // Get cart count
    $cart_count = 0;
    if (isset($_SESSION['cart_session'])) {
        $db->query("SELECT COUNT(*) as count FROM cart WHERE session_id = :session_id");
        $db->bind(':session_id', $_SESSION['cart_session']);
        $result = $db->single();
        $cart_count = $result['count'] ?? 0;
    }
    
} catch (Exception $e) {
    // If database connection fails, use empty arrays
    $products = [];
    $categories = [];
    $cart_count = 0;
    $category_filter = '';
    $search_filter = '';
    $sort_by = 'newest';
    $price_min = '';
    $price_max = '';
    $page = 1;
    $total_pages = 1;
    $total_products = 0;
}

// Set page title for header
$page_title = 'All Products';
?>

<?php include 'header.php'; ?>

<style>
    .products-page {
        padding: 40px 0;
    }
    
    .page-header {
        text-align: center;
        margin-bottom: 40px;
    }
    
    .page-title {
        font-size: 2.5rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 10px;
    }
    
    .page-subtitle {
        color: #6c757d;
        font-size: 1.1rem;
    }
    
    .filters-section {
        background: #f8f9fa;
        padding: 30px;
        border-radius: 15px;
        margin-bottom: 40px;
        border: 2px solid #e9ecef;
    }
    
    .filters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        align-items: end;
    }
    
    .filter-group {
        display: flex;
        flex-direction: column;
    }
    
    .filter-group label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 8px;
        font-size: 0.9rem;
    }
    
    .filter-group select,
    .filter-group input {
        padding: 12px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 1rem;
        transition: border-color 0.3s ease;
    }
    
    .filter-group select:focus,
    .filter-group input:focus {
        outline: none;
        border-color: #667eea;
    }
    
    .price-range {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .price-range input {
        width: 100px;
    }
    
    .price-range span {
        color: #6c757d;
        font-weight: 500;
    }
    
    .filter-buttons {
        display: flex;
        gap: 15px;
        align-items: end;
    }
    
    .btn-filter {
        padding: 12px 24px;
        background: #667eea;
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .btn-filter:hover {
        background: #5a6fd8;
        transform: translateY(-2px);
    }
    
    .btn-clear {
        padding: 12px 24px;
        background: #6c757d;
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .btn-clear:hover {
        background: #5a6268;
        transform: translateY(-2px);
    }
    
    .results-info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding: 20px;
        background: white;
        border-radius: 10px;
        border: 2px solid #e9ecef;
    }
    
    .results-count {
        color: #6c757d;
        font-size: 1rem;
    }
    
    .sort-options {
        display: flex;
        gap: 15px;
        align-items: center;
    }
    
    .sort-options label {
        font-weight: 600;
        color: #495057;
        font-size: 0.9rem;
    }
    
    .sort-options select {
        padding: 8px 16px;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        font-size: 0.9rem;
    }
    
    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 30px;
        margin-bottom: 40px;
    }
    
    .product-card {
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        border: 2px solid #e9ecef;
    }
    
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        border-color: #667eea;
    }
    
    .card-banner {
        position: relative;
        overflow: hidden;
    }
    
    .card-banner img {
        width: 100%;
        height: 300px;
        object-fit: cover;
        transition: transform 0.3s ease;
    }
    
    .product-card:hover .card-banner img {
        transform: scale(1.05);
    }
    
    .card-badge {
        position: absolute;
        top: 15px;
        left: 15px;
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        color: white;
    }
    
    .card-badge.red { background: #e74c3c; }
    .card-badge.green { background: #27ae60; }
    .card-badge.blue { background: #3498db; }
    
    .card-actions {
        position: absolute;
        bottom: 15px;
        right: 15px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        opacity: 0;
        transform: translateY(20px);
        transition: all 0.3s ease;
    }
    
    .product-card:hover .card-actions {
        opacity: 1;
        transform: translateY(0);
    }
    
    .card-action-btn {
        width: 45px;
        height: 45px;
        border: none;
        border-radius: 50%;
        background: white;
        color: #667eea;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    .card-action-btn:hover {
        background: #667eea;
        color: white;
        transform: scale(1.1);
    }
    
    .card-content {
        padding: 20px;
    }
    
    .card-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 10px;
        line-height: 1.4;
    }
    
    .card-title a {
        color: inherit;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    
    .card-title a:hover {
        color: #667eea;
    }
    
    .product-description {
        color: #6c757d;
        font-size: 0.9rem;
        line-height: 1.5;
        margin-bottom: 15px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .card-price {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
    }
    
    .card-price data {
        font-size: 1.3rem;
        font-weight: 700;
        color: #667eea;
    }
    
    .card-price data:last-child {
        font-size: 1rem;
        color: #6c757d;
        text-decoration: line-through;
    }
    
    .stock-info {
        margin-bottom: 15px;
    }
    
    .stock-count {
        font-size: 0.85rem;
        font-weight: 500;
        padding: 4px 12px;
        border-radius: 15px;
        display: inline-block;
    }
    
    .stock-count.high {
        background: #d4edda;
        color: #155724;
    }
    
    .stock-count.medium {
        background: #fff3cd;
        color: #856404;
    }
    
    .stock-count.low {
        background: #f8d7da;
        color: #721c24;
    }
    
    .stock-count.out {
        background: #f8d7da;
        color: #721c24;
    }
    
    .add-to-cart-btn {
        width: 100%;
        padding: 12px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .add-to-cart-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }
    
    .add-to-cart-btn:disabled {
        background: #6c757d;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }
    
    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        margin-top: 40px;
    }
    
    .pagination a,
    .pagination span {
        padding: 12px 18px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        text-decoration: none;
        color: #495057;
        font-weight: 500;
        transition: all 0.3s ease;
        min-width: 45px;
        text-align: center;
    }
    
    .pagination a:hover {
        border-color: #667eea;
        color: #667eea;
        transform: translateY(-2px);
    }
    
    .pagination .current {
        background: #667eea;
        color: white;
        border-color: #667eea;
    }
    
    .pagination .disabled {
        color: #6c757d;
        cursor: not-allowed;
        opacity: 0.5;
    }
    
    .no-products {
        text-align: center;
        padding: 60px 20px;
        color: #6c757d;
    }
    
    .no-products h3 {
        font-size: 1.5rem;
        margin-bottom: 15px;
        color: #495057;
    }
    
    .no-products p {
        margin-bottom: 20px;
    }
    
    .btn-primary {
        padding: 12px 24px;
        background: #667eea;
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        display: inline-block;
        transition: all 0.3s ease;
    }
    
    .btn-primary:hover {
        background: #5a6fd8;
        transform: translateY(-2px);
        text-decoration: none;
        color: white;
    }
    
    @media (max-width: 768px) {
        .filters-grid {
            grid-template-columns: 1fr;
        }
        
        .results-info {
            flex-direction: column;
            gap: 15px;
            text-align: center;
        }
        
        .products-grid {
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .page-title {
            font-size: 2rem;
        }
    }
</style>

<main class="products-page">
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">All Products</h1>
            <p class="page-subtitle">Discover our complete collection of amazing products</p>
        </div>
        
        <!-- Filters Section -->
        <div class="filters-section">
            <form method="GET" action="products.php">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="category">Category</label>
                        <select name="category" id="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['name']); ?>" 
                                        <?php echo $category_filter === $cat['name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="search">Search</label>
                        <input type="search" name="search" id="search" 
                               placeholder="Search products..." 
                               value="<?php echo htmlspecialchars($search_filter); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label>Price Range</label>
                        <div class="price-range">
                            <input type="number" name="min_price" placeholder="Min" 
                                   value="<?php echo htmlspecialchars($price_min); ?>" step="0.01">
                            <span>to</span>
                            <input type="number" name="max_price" placeholder="Max" 
                                   value="<?php echo htmlspecialchars($price_max); ?>" step="0.01">
                        </div>
                    </div>
                    
                    <div class="filter-group">
                        <label for="sort">Sort By</label>
                        <select name="sort" id="sort">
                            <option value="newest" <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="oldest" <?php echo $sort_by === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="price_low" <?php echo $sort_by === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort_by === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="name_az" <?php echo $sort_by === 'name_az' ? 'selected' : ''; ?>>Name: A to Z</option>
                            <option value="name_za" <?php echo $sort_by === 'name_za' ? 'selected' : ''; ?>>Name: Z to A</option>
                        </select>
                    </div>
                    
                    <div class="filter-buttons">
                        <button type="submit" class="btn-filter">Apply Filters</button>
                        <a href="products.php" class="btn-clear">Clear All</a>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Results Info -->
        <div class="results-info">
            <div class="results-count">
                Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products
                <?php if ($category_filter): ?>
                    in <strong><?php echo htmlspecialchars($category_filter); ?></strong>
                <?php endif; ?>
                <?php if ($search_filter): ?>
                    matching "<strong><?php echo htmlspecialchars($search_filter); ?></strong>"
                <?php endif; ?>
            </div>
            
            <div class="sort-options">
                <label for="sort-top">Sort:</label>
                <select id="sort-top" onchange="window.location.href=this.value">
                    <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'newest'])); ?>" 
                            <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'oldest'])); ?>" 
                            <?php echo $sort_by === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_low'])); ?>" 
                            <?php echo $sort_by === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_high'])); ?>" 
                            <?php echo $sort_by === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                    <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'name_az'])); ?>" 
                            <?php echo $sort_by === 'name_az' ? 'selected' : ''; ?>>Name: A to Z</option>
                    <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'name_za'])); ?>" 
                            <?php echo $sort_by === 'name_za' ? 'selected' : ''; ?>>Name: Z to A</option>
                </select>
            </div>
        </div>
        
        <!-- Products Grid -->
        <?php if (!empty($products)): ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card" data-product-id="<?php echo $product['id']; ?>">
                        <figure class="card-banner">
                            <a href="product_detail.php?id=<?php echo $product['id']; ?>">
                                <img src="./assets/images/<?php echo htmlspecialchars($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     loading="lazy">
                            </a>
                            
                            <?php if ($product['discount_percentage'] > 0): ?>
                                <div class="card-badge red">-<?php echo $product['discount_percentage']; ?>%</div>
                            <?php elseif ($product['badge']): ?>
                                <div class="card-badge <?php echo $product['badge'] === 'New' ? 'green' : 'blue'; ?>">
                                    <?php echo htmlspecialchars($product['badge']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-actions">
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>" 
                                   class="card-action-btn" aria-label="Quick view">
                                    <ion-icon name="eye-outline"></ion-icon>
                                </a>
                                
                                <button class="card-action-btn" aria-label="Add to Wishlist">
                                    <ion-icon name="heart-outline"></ion-icon>
                                </button>
                            </div>
                        </figure>
                        
                        <div class="card-content">
                            <h3 class="card-title">
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </a>
                            </h3>
                            
                            <?php if ($product['description']): ?>
                                <p class="product-description">
                                    <?php echo htmlspecialchars($product['description']); ?>
                                </p>
                            <?php endif; ?>
                            
                            <div class="card-price">
                                <data value="<?php echo $product['price']; ?>">
                                    ₦<?php echo number_format($product['price'], 2); ?>
                                </data>
                                
                                <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                                    <data value="<?php echo $product['original_price']; ?>">
                                        ₦<?php echo number_format($product['original_price'], 2); ?>
                                    </data>
                                <?php endif; ?>
                            </div>
                            
                            <div class="stock-info">
                                <span class="stock-count <?php echo $product['stock_quantity'] <= 5 ? 'low' : ($product['stock_quantity'] <= 10 ? 'medium' : 'high'); ?> <?php echo $product['stock_quantity'] == 0 ? 'out' : ''; ?>">
                                    <?php echo $product['stock_quantity'] > 0 ? $product['stock_quantity'] . ' in stock' : 'Out of stock'; ?>
                                </span>
                            </div>
                            
                            <button class="add-to-cart-btn" 
                                    onclick="addToCart(<?php echo $product['id']; ?>)" 
                                    <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                <ion-icon name="bag-outline" style="margin-right: 8px;"></ion-icon>
                                <?php echo $product['stock_quantity'] > 0 ? 'Add to Cart' : 'Out of Stock'; ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                            <ion-icon name="chevron-back-outline"></ion-icon>
                        </a>
                    <?php else: ?>
                        <span class="disabled">
                            <ion-icon name="chevron-back-outline"></ion-icon>
                        </span>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                            <ion-icon name="chevron-forward-outline"></ion-icon>
                        </a>
                    <?php else: ?>
                        <span class="disabled">
                            <ion-icon name="chevron-forward-outline"></ion-icon>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <!-- No Products Found -->
            <div class="no-products">
                <h3>No Products Found</h3>
                <p>
                    <?php if ($search_filter || $category_filter || $price_min || $price_max): ?>
                        No products match your current filters. Try adjusting your search criteria.
                    <?php else: ?>
                        No products are currently available. Please check back later.
                    <?php endif; ?>
                </p>
                <a href="products.php" class="btn-primary">View All Products</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>
