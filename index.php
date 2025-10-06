<?php
session_start();
require_once 'config/database.php';

try {
    $db = new Database();
    
    // Get filter parameters
    $category_filter = $_GET['category'] ?? '';
    $search_filter = $_GET['search'] ?? '';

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

    $query .= " ORDER BY created_at DESC LIMIT 20";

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
    
    // Debug: Log the error
    error_log('Database connection failed: ' . $e->getMessage());
}

// Set page title for header
$page_title = 'Home';
?>

<?php include 'header.php'; ?>

  <main>
    <article>

      <!-- 
        - #HERO
      -->

      <section class="hero" id="home" style="background-image: url('./assets/images/hero-banner.jpg')">
        <div class="container">

          <div class="hero-content">

            <p class="hero-subtitle">maniafinds online store</p>

            <h2 class="h1 hero-title">Unrivalled Online Store</h2>

            <button class="btn btn-primary">Shop Now</button>

          </div>

        </div>
      </section>

      <!-- 
        - #SERVICE
      -->

      <section class="service">
        <div class="container">

          <ul class="service-list">


            <li class="service-item">
              <div class="service-item-icon">
                <img src="./assets/images/service-icon-3.svg" alt="Service icon">
              </div>

              <div class="service-content">
                <p class="service-item-title">Secure Payment</p>

                <p class="service-item-text">100% Secure Guarantee</p>
              </div>
            </li>

          </ul>

        </div>
      </section>

      <!-- 
        - #CATEGORY
      -->

      <section class="section category">
        <div class="container">
          
          <h2 class="h2 section-title">Shop by Category</h2>

          <ul class="category-list">
            <!-- Hardcoded categories with new images -->
            <li class="category-item">
              <figure class="category-banner">
                <img src="./assets/images/kids.jpg" alt="Kids & Baby" loading="lazy" width="510" height="600" class="w-100">
              </figure>
              <a href="?category=Kids%20%26%20Baby" class="btn btn-secondary">Kids & Baby</a>
            </li>
            <li class="category-item">
              <figure class="category-banner">
                <img src="./assets/images/tech-office.jpg" alt="Tech & Office" loading="lazy" width="510" height="600" class="w-100">
              </figure>
              <a href="?category=Tech%20%26%20Office" class="btn btn-secondary">Tech & Office</a>
            </li>
            <li class="category-item">
              <figure class="category-banner">
                <img src="./assets/images/beauty.jpg" alt="Beauty & Care" loading="lazy" width="510" height="600" class="w-100">
              </figure>
              <a href="?category=Beauty%20%26%20Care" class="btn btn-secondary">Beauty & Care</a>
            </li>
            <li class="category-item">
              <figure class="category-banner">
                <img src="./assets/images/healthh.jpg" alt="Health & Wellness" loading="lazy" width="510" height="600" class="w-100">
              </figure>
              <a href="?category=Health%20%26%20Wellness" class="btn btn-secondary">Health & Wellness</a>
            </li>
            <li class="category-item">
              <figure class="category-banner">
                <img src="./assets/images/home-living.jpg" alt="Home & Living" loading="lazy" width="510" height="600" class="w-100">
              </figure>
              <a href="?category=Home%20%26%20Living" class="btn btn-secondary">Home & Living</a>
            </li>
            <li class="category-item">
              <figure class="category-banner">
                <img src="./assets/images/electronics.jpg" alt="Electronics" loading="lazy" width="510" height="600" class="w-100">
              </figure>
              <a href="?category=Electronics" class="btn btn-secondary">Electronics</a>
            </li>
            <li class="category-item">
              <figure class="category-banner">
                <img src="./assets/images/faashion.jpg" alt="Fashion & Style" loading="lazy" width="510" height="600" class="w-100">
              </figure>
              <a href="?category=Fashion%20%26%20Style" class="btn btn-secondary">Fashion & Style</a>
            </li>
            <li class="category-item">
              <figure class="category-banner">
                <img src="./assets/images/sportss.jpg" alt="Sports & Travel" loading="lazy" width="510" height="600" class="w-100">
              </figure>
              <a href="?category=Sports%20%26%20Travel" class="btn btn-secondary">Sports & Travel</a>
            </li>
            <li class="category-item">
              <figure class="category-banner">
                <img src="./assets/images/toolss.jpg" alt="DIY & Tools" loading="lazy" width="510" height="600" class="w-100">
              </figure>
              <a href="?category=DIY%20%26%20Tools" class="btn btn-secondary">DIY & Tools</a>
            </li>
          </ul>

        </div>
      </section>

      <!-- 
        - #PRODUCT
      -->

      <section class="section product">
        <div class="container">

          <?php if ($category_filter): ?>
            <div class="filter-info">
              <h2 class="h2 section-title">
                <?php echo htmlspecialchars($category_filter); ?> Products
                <span class="product-count">(<?php echo count($products); ?> items)</span>
              </h2>
              <a href="index.php" class="clear-filter">← Back to All Products</a>
            </div>
          <?php elseif ($search_filter): ?>
            <div class="filter-info">
              <h2 class="h2 section-title">
                Search Results for "<?php echo htmlspecialchars($search_filter); ?>"
                <span class="product-count">(<?php echo count($products); ?> items)</span>
              </h2>
              <a href="index.php" class="clear-filter">← Clear Search</a>
            </div>
          <?php else: ?>
            <h2 class="h2 section-title">Products</h2> 
          <?php endif; ?>

          <ul class="filter-list">
            <li>
              <a href="index.php" class="filter-btn <?php echo !$category_filter ? 'active' : ''; ?>">All Products</a>
            </li>
            <?php if (!empty($categories)): ?>
              <?php foreach ($categories as $cat): ?>
              <li>
                <a href="?category=<?php echo urlencode($cat['name']); ?>" 
                   class="filter-btn <?php echo $category_filter === $cat['name'] ? 'active' : ''; ?>">
                  <?php echo htmlspecialchars($cat['name']); ?>
                </a>
              </li>
              <?php endforeach; ?>
            <?php else: ?>
              <!-- Fallback filter buttons for all categories -->
              <li>
                <a href="?category=Kids%20%26%20Baby" class="filter-btn">Kids & Baby</a>
              </li>
              <li>
                <a href="?category=Tech%20%26%20Office" class="filter-btn">Tech & Office</a>
              </li>
              <li>
                <a href="?category=Fashion%20%26%20Style" class="filter-btn">Fashion & Style</a>
              </li>
              <li>
                <a href="?category=Electronics" class="filter-btn">Electronics</a>
              </li>
              <li>
                <a href="?category=Home%20%26%20Living" class="filter-btn">Home & Living</a>
              </li>
              <li>
                <a href="?category=Sports%20%26%20Travel" class="filter-btn">Sports & Travel</a>
              </li>
              <li>
                <a href="?category=DIY%20%26%20Tools" class="filter-btn">DIY & Tools</a>
              </li>
              <li>
                <a href="?category=Beauty%20%26%20Care" class="filter-btn">Beauty & Care</a>
              </li>
              <li>
                <a href="?category=Health%20%26%20Wellness" class="filter-btn">Health & Wellness</a>
              </li>
            <?php endif; ?>
          </ul>

          <ul class="product-list">

            <?php if (!empty($products)): ?>
              <?php foreach ($products as $product): ?>
              <li>
                <div class="product-card" data-product-id="<?php echo $product['id']; ?>">

                  <figure class="card-banner">

                    <a href="product_detail.php?id=<?php echo $product['id']; ?>">
                      <?php $cardImg = !empty($product['image']) ? $product['image'] : 'product-1.jpg';
                        if (!file_exists('./assets/images/' . $cardImg)) { $cardImg = 'product-1.jpg'; }
                      ?>
                      <img src="./assets/images/<?php echo htmlspecialchars($cardImg); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy" width="800"
                        height="1034" class="w-100" onerror="this.onerror=null;this.src='./assets/images/product-1.jpg';">
                    </a>

                    <?php if ($product['discount_percentage'] > 0): ?>
                    <div class="card-badge red">-<?php echo $product['discount_percentage']; ?>%</div>
                    <?php elseif ($product['badge']): ?>
                    <div class="card-badge <?php echo $product['badge'] == 'New' ? 'green' : 'red'; ?>"><?php echo $product['badge']; ?></div>
                    <?php endif; ?>

                    <div class="card-actions">

                      <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="card-action-btn" aria-label="Quick view">
                        <ion-icon name="eye-outline"></ion-icon>
                      </a>


                      <button class="card-action-btn" aria-label="Add to Wishlist">
                        <ion-icon name="heart-outline"></ion-icon>
                      </button>

                    </div>

                  </figure>

                  <div class="card-content">
                    <h3 class="h4 card-title">
                      <a href="product_detail.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></a>
                    </h3>

                    <div class="card-price">
                      <data value="<?php echo $product['price']; ?>">₦<?php echo number_format($product['price'], 2); ?></data>

                      <?php if ($product['original_price']): ?>
                      <data value="<?php echo $product['original_price']; ?>">₦<?php echo number_format($product['original_price'], 2); ?></data>
                      <?php endif; ?>
                    </div>
                    
                    <div class="stock-info">
                      <span class="stock-count <?php echo $product['stock_quantity'] <= 5 ? 'low' : ''; ?> <?php echo $product['stock_quantity'] == 0 ? 'out' : ''; ?>">
                        <?php echo $product['stock_quantity'] > 0 ? $product['stock_quantity'] . ' in stock' : 'Out of stock'; ?>
                      </span>
                    </div>
                  </div>

                </div>
              </li>
              <?php endforeach; ?>
            <?php else: ?>
              <!-- Fallback to original static products -->
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-1.jpg" alt="Varsi Leather Bag" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-badge red"> -25%</div>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Varsi Leather Bag</a></h3>
                    <div class="card-price"><data value="48.75">₦4,875.00</data><data value="65.00">₦6,500.00</data></div>
                  </div>
                </div>
              </li>
              
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-2.jpg" alt="Fit Twill Shirt for Woman" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-badge green">New</div>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Fit Twill Shirt for Woman</a></h3>
                    <div class="card-price"><data value="62.00">₦6,200.00</data></div>
                  </div>
                </div>
              </li>
              
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-3.jpg" alt="Grand Atlantic Chukka Boots" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Grand Atlantic Chukka Boots</a></h3>
                    <div class="card-price"><data value="32.00">₦3,200.00</data></div>
                  </div>
                </div>
              </li>
              
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-4.jpg" alt="Women's Faux-Trim Shirt" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Women's Faux-Trim Shirt</a></h3>
                    <div class="card-price"><data value="84.00">₦8,400.00</data></div>
                  </div>
                </div>
              </li>
              
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-5.jpg" alt="Soft Touch Interlock Polo" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Soft Touch Interlock Polo</a></h3>
                    <div class="card-price"><data value="45.00">₦4,500.00</data></div>
                  </div>
                </div>
              </li>
              
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-6.jpg" alt="Maniafinds Smart Watch" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-badge red"> -21%</div>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Maniafinds Smart Watch</a></h3>
                    <div class="card-price"><data value="30.00">₦3,000.00</data><data value="38.00">₦3,800.00</data></div>
                  </div>
                </div>
              </li>
              
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-7.jpg" alt="Maniafinds Smart Glass" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-badge red"> -36%</div>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Maniafinds Smart Glass</a></h3>
                    <div class="card-price"><data value="25.00">₦2,500.00</data><data value="39.00">₦3,900.00</data></div>
                  </div>
                </div>
              </li>
              
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-8.jpg" alt="Cotton Shirt for Men" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-badge red"> -14%</div>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Cotton Shirt for Men</a></h3>
                    <div class="card-price"><data value="85.00">₦8,500.00</data><data value="99.00">₦9,900.00</data></div>
                  </div>
                </div>
              </li>
              
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-9.jpg" alt="Double-breasted Blazer" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Double-breasted Blazer</a></h3>
                    <div class="card-price"><data value="32.00">₦3,200.00</data></div>
                  </div>
                </div>
              </li>
              
              <li>
                <div class="product-card">
                  <figure class="card-banner">
                    <a href="#"><img src="./assets/images/product-10.jpg" alt="Ribbed Cotton Bodysuits" loading="lazy" width="800" height="1034" class="w-100"></a>
                    <div class="card-badge green">New</div>
                    <div class="card-actions">
                      <button class="card-action-btn" aria-label="Quick view"><ion-icon name="eye-outline"></ion-icon></button>
                      <button class="card-action-btn" aria-label="Add to Wishlist"><ion-icon name="heart-outline"></ion-icon></button>
                    </div>
                  </figure>
                  <div class="card-content">
                    <h3 class="h4 card-title"><a href="#">Ribbed Cotton Bodysuits</a></h3>
                    <div class="card-price"><data value="71.00">₦7,100.00</data></div>
                  </div>
                </div>
              </li>
            <?php endif; ?>

          </ul>

        </div>
      </section>

      <!-- 
        - #BLOG
      -->

      
      <!-- 
        - #NEWSLETTER
      -->

      <section class="section newsletter">
        <div class="container">

          <div class="newsletter-card" style="background-image: url('./assets/images/newsletter-bg.png')">

            <h2 class="card-title">Subscribe Newsletter</h2>

            <p class="card-text">
              Enter your email below to be the first to know about new collections and product launches.
            </p>

            <form action="" class="card-form">

              <div class="input-wrapper">
                <ion-icon name="mail-outline"></ion-icon>

                <input type="email" name="email" placeholder="Enter your email" required class="input-field">
              </div>

              <button type="submit" class="btn btn-primary w-100">
                <span>Subscribe</span>

                <ion-icon name="arrow-forward" aria-hidden="true"></ion-icon>
              </button>

            </form>

          </div>

        </div>
      </section>

    </article>
  </main>

<?php include 'footer.php'; ?>

  <style>
    /* Additional styles for the new features */
    .filter-info {
      margin-bottom: 30px;
      text-align: center;
    }

    .product-count {
      color: #666;
      font-size: 18px;
      font-weight: 400;
    }

    .clear-filter {
      display: inline-block;
      margin-top: 10px;
      color: #667eea;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s ease;
    }

    .clear-filter:hover {
      color: #764ba2;
      text-decoration: none;
    }

    .filter-list {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 10px;
      margin-bottom: 40px;
      padding: 0;
      list-style: none;
    }

    .filter-btn {
      padding: 10px 20px;
      border: 2px solid #e0e0e0;
      border-radius: 25px;
      background: white;
      color: #666;
      text-decoration: none;
      font-weight: 500;
      transition: all 0.3s ease;
      white-space: nowrap;
    }

    .filter-btn:hover,
    .filter-btn.active {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border-color: transparent;
      text-decoration: none;
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }



    .stock-info {
      margin-top: 10px;
      font-size: 12px;
    }

    .stock-count {
      color: #28a745;
      font-weight: 500;
    }

    .stock-count.low {
      color: #ffc107;
    }

    .stock-count.out {
      color: #dc3545;
    }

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
      max-width: 600px;
      max-height: 80vh;
      overflow-y: auto;
    }

    .modal-header {
      padding: 20px;
      border-bottom: 1px solid #ddd;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .modal-body {
      padding: 20px;
    }

    .modal-footer {
      padding: 20px;
      border-top: 1px solid #ddd;
      text-align: right;
    }

    .close {
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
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

    .cart-total {
      text-align: right;
      margin-top: 20px;
      padding-top: 20px;
      border-top: 2px solid #ddd;
    }

    .form-group {
      margin-bottom: 15px;
    }

    .form-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: bold;
    }

    .form-group input,
    .form-group textarea {
      width: 100%;
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 5px;
    }

            .form-group textarea {
            height: 80px;
            resize: vertical;
        }
        
        /* User menu dropdown */
        .user-menu {
            position: relative;
            cursor: pointer;
        }
        
        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            min-width: 120px;
            z-index: 1000;
        }
        
        .user-dropdown a {
            display: block;
            padding: 10px 15px;
            color: #333;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        
        .user-dropdown a:hover {
            background-color: #f8f9fa;
            text-decoration: none;
        }
        
        .user-dropdown a:first-child {
            border-radius: 8px 8px 0 0;
        }
        
        .user-dropdown a:last-child {
            border-radius: 0 0 8px 8px;
        }
        
        /* Make product images and titles clickable */
        .card-banner a {
          display: block;
          transition: transform 0.3s ease;
        }
        
        .card-banner a:hover {
          transform: scale(1.02);
        }
        
        .card-title a {
          color: inherit;
          text-decoration: none;
          transition: color 0.3s ease;
        }
        
        .card-title a:hover {
          color: var(--primary-color);
        }
        
        /* Quick view button styling */
        .card-action-btn[href] {
          text-decoration: none;
          display: flex;
          align-items: center;
          justify-content: center;
        }
  </style>

</body>

</html>
