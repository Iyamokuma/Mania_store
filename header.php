<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get cart count if database is available
$cart_count = 0;
if (isset($_SESSION['cart_session']) && class_exists('Database')) {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $db->query("SELECT COUNT(*) as count FROM cart WHERE session_id = :session_id");
        $db->bind(':session_id', $_SESSION['cart_session']);
        $result = $db->single();
        $cart_count = $result['count'] ?? 0;
    } catch (Exception $e) {
        $cart_count = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo isset($page_title) ? $page_title . ' - Maniafinds' : 'Maniafinds - Biggest shopping center'; ?></title>

  <!-- 
    - favicon
  -->
  <link rel="shortcut icon" href="./favicon.svg" type="image/svg+xml">

  <!-- 
    - custom css link
  -->
  <link rel="stylesheet" href="./assets/css/style.css">

  <!-- 
    - google font link
  -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>

  <!-- 
    - #HEADER
  -->

  <header class="header" data-header>
    <div class="container">

      <div class="overlay" data-overlay></div>

      <div class="header-search">
        <form method="GET" style="display: flex; width: 100%;">
          <input type="search" name="search" placeholder="Search Product..." class="input-field" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
          <button type="submit" class="search-btn" aria-label="Search">
            <ion-icon name="search-outline"></ion-icon>
          </button>
        </form>
      </div>

      <a href="index.php" class="logo">
        <img src="./assets/images/logo.svg" alt="Maniafinds logo" width="130" height="31">
      </a>

      <div class="header-actions">

        <div class="header-action-btn user-menu" onclick="showAuthModal()">
          <ion-icon name="person-outline" aria-hidden="true"></ion-icon>
          <p class="header-action-label">Sign in</p>
          <div class="user-dropdown" id="userDropdown" style="display: none;">
            <a href="#" onclick="logout()">Sign Out</a>
          </div>
        </div>

        <button class="header-action-btn">
          <ion-icon name="search-outline" aria-hidden="true"></ion-icon>
          <p class="header-action-label">Search</p>
        </button>

        <button class="header-action-btn" onclick="openCart()">
          <ion-icon name="cart-outline" aria-hidden="true"></ion-icon>
          <p class="header-action-label">Cart</p>
          <div class="btn-badge green" aria-hidden="true" id="cart-count"><?php echo $cart_count; ?></div>
        </button>

        <button class="header-action-btn">
          <ion-icon name="heart-outline" aria-hidden="true"></ion-icon>
          <p class="header-action-label">Wishlist</p>
          <div class="btn-badge" aria-hidden="true">2</div>
        </button>

      </div>

      <button class="nav-open-btn" data-nav-open-btn aria-label="Open Menu">
        <span></span>
        <span></span>
        <span></span>
      </button>

      <nav class="navbar" data-navbar>

        <div class="navbar-top">

          <a href="index.php" class="logo">
            <img src="./assets/images/logo.svg" alt="Maniafinds logo" width="130" height="31">
          </a>

          <button class="nav-close-btn" data-nav-close-btn aria-label="Close Menu">
            <ion-icon name="close-outline"></ion-icon>
          </button>

        </div>

        <ul class="navbar-list">

          <li>
            <a href="index.php#home" class="navbar-link">Home</a>
          </li>

          <li>
            <a href="index.php#categories" class="navbar-link">Categories</a>
          </li>

          <li>
            <a href="products.php" class="navbar-link">Products</a>
          </li>

          <li>
            <a href="index.php#blog" class="navbar-link">Blog</a>
          </li>

          <li>
            <a href="about.php" class="navbar-link">About</a>
          </li>

          <li>
            <a href="#" class="navbar-link">Contact</a>
          </li>

        </ul>

      </nav>

    </div>
  </header>
