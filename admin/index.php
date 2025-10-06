<?php
session_start();

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Get dashboard statistics
try {
    require_once '../config/database.php';
    $db = new Database();
    
    // Get product count
    $db->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
    $product_count = $db->single()['count'] ?? 0;
    
    // Get category count
    $db->query("SELECT COUNT(*) as count FROM categories");
    $category_count = $db->single()['count'] ?? 0;
    
    // Get order count
    $db->query("SELECT COUNT(*) as count FROM orders");
    $order_count = $db->single()['count'] ?? 0;
    
    // Get total revenue
    $db->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'");
    $total_revenue = $db->single()['total'] ?? 0;
    
    // Get recent orders
    $db->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5");
    $recent_orders = $db->resultset();
    
    // Get low stock products
    $db->query("SELECT * FROM products WHERE stock_quantity <= 5 AND status = 'active' ORDER BY stock_quantity ASC LIMIT 5");
    $low_stock = $db->resultset();
    
} catch (Exception $e) {
    $product_count = 0;
    $category_count = 0;
    $order_count = 0;
    $total_revenue = 0;
    $recent_orders = [];
    $low_stock = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Maniafinds</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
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
        
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        
        .main-content {
            padding: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-left: 4px solid;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.products { border-left-color: #28a745; }
        .stat-card.categories { border-left-color: #007bff; }
        .stat-card.orders { border-left-color: #ffc107; }
        .stat-card.revenue { border-left-color: #dc3545; }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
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
        
        .table {
            margin-bottom: 0;
        }
        
        .badge {
            padding: 8px 12px;
            border-radius: 20px;
        }
        
        .navbar-brand {
            font-weight: bold;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .quick-actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .quick-actions .btn {
            border-radius: 25px;
            padding: 10px 25px;
            font-weight: 500;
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
                    <a class="nav-link active" href="index.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link" href="products.php">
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
                <!-- Welcome Section -->
                <div class="welcome-card">
                    <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?>! 👋</h2>
                    <p>Here's what's happening with your store today.</p>
                    <div class="quick-actions">
                        <a href="products.php" class="btn btn-light">
                            <i class="fas fa-plus"></i> Add Product
                        </a>
                        <a href="orders.php" class="btn btn-outline-light">
                            <i class="fas fa-list"></i> View Orders
                        </a>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card products">
                            <div class="stat-number text-success"><?php echo number_format($product_count); ?></div>
                            <div class="stat-label">Total Products</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card categories">
                            <div class="stat-number text-primary"><?php echo number_format($category_count); ?></div>
                            <div class="stat-label">Categories</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card orders">
                            <div class="stat-number text-warning"><?php echo number_format($order_count); ?></div>
                            <div class="stat-label">Total Orders</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card revenue">
                            <div class="stat-number text-danger">₦<?php echo number_format($total_revenue, 2); ?></div>
                            <div class="stat-label">Revenue</div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Orders and Low Stock -->
                <div class="row">
                    <div class="col-md-7 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-shopping-cart"></i> Recent Orders</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recent_orders)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Order #</th>
                                                <th>Customer</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_orders as $order): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                                <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $order['order_status'] === 'delivered' ? 'success' : 
                                                            ($order['order_status'] === 'pending' ? 'warning' : 'info'); 
                                                    ?>">
                                                        <?php echo ucfirst($order['order_status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <p class="text-muted text-center">No orders yet</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-5 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Low Stock Alert</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($low_stock)): ?>
                                    <?php foreach ($low_stock as $product): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                                        <div>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($product['category']); ?></small>
                                        </div>
                                        <span class="badge bg-danger"><?php echo $product['stock_quantity']; ?> left</span>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                <p class="text-muted text-center">All products are well stocked! 🎉</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>