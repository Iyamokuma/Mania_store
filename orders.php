<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

try {
    $db = new Database();
    
    // Get user details
    $db->query("SELECT * FROM users WHERE id = :user_id");
    $db->bind(':user_id', $_SESSION['user_id']);
    $user = $db->single();
    
    if (!$user) {
        header('Location: index.php');
        exit;
    }
    
    // Get user's orders
    $db->query("
        SELECT o.*, 
               COUNT(oi.id) as item_count,
               SUM(oi.subtotal) as total_amount
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.customer_email = :email
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $db->bind(':email', $user['email']);
    $orders = $db->resultset();
    
    $page_title = 'My Orders';
    
} catch (Exception $e) {
    $orders = [];
    $error_message = "Error loading orders: " . $e->getMessage();
}
?>

<?php include 'header.php'; ?>

<style>
    .orders-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .orders-header {
        text-align: center;
        margin-bottom: 40px;
    }
    
    .orders-header h1 {
        font-size: 2.5rem;
        font-weight: 700;
        color: #333;
        margin-bottom: 10px;
    }
    
    .orders-header p {
        color: #666;
        font-size: 1.1rem;
    }
    
    .orders-list {
        display: grid;
        gap: 20px;
    }
    
    .order-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        transition: transform 0.3s ease;
    }
    
    .order-card:hover {
        transform: translateY(-2px);
    }
    
    .order-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .order-number {
        font-size: 1.2rem;
        font-weight: 600;
    }
    
    .order-date {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    
    .order-body {
        padding: 20px;
    }
    
    .order-info {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }
    
    .info-group h4 {
        color: #333;
        margin-bottom: 8px;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .info-group p {
        color: #666;
        margin: 0;
        font-size: 0.95rem;
    }
    
    .status-badges {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }
    
    .status-badge {
        padding: 6px 12px;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .status-paid {
        background: #d4edda;
        color: #155724;
    }
    
    .status-pending {
        background: #fff3cd;
        color: #856404;
    }
    
    .status-failed {
        background: #f8d7da;
        color: #721c24;
    }
    
    .status-processing {
        background: #cce5ff;
        color: #004085;
    }
    
    .status-shipped {
        background: #d1ecf1;
        color: #0c5460;
    }
    
    .status-delivered {
        background: #d4edda;
        color: #155724;
    }
    
    .status-cancelled {
        background: #f8d7da;
        color: #721c24;
    }
    
    .order-items {
        border-top: 1px solid #f0f0f0;
        padding-top: 15px;
    }
    
    .order-items h4 {
        color: #333;
        margin-bottom: 15px;
        font-size: 1rem;
    }
    
    .order-item {
        display: flex;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid #f8f9fa;
    }
    
    .order-item:last-child {
        border-bottom: none;
    }
    
    .order-item img {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 6px;
        margin-right: 12px;
    }
    
    .order-item-details {
        flex: 1;
    }
    
    .order-item-name {
        font-weight: 600;
        margin-bottom: 3px;
        font-size: 0.9rem;
    }
    
    .order-item-price {
        color: #666;
        font-size: 0.8rem;
    }
    
    .order-item-quantity {
        color: #666;
        font-size: 0.8rem;
    }
    
    .order-item-subtotal {
        font-weight: 600;
        color: #333;
        font-size: 0.9rem;
    }
    
    .order-total {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-top: 15px;
        text-align: right;
    }
    
    .total-amount {
        font-size: 1.2rem;
        font-weight: 700;
        color: #333;
    }
    
    .order-actions {
        display: flex;
        gap: 10px;
        margin-top: 15px;
    }
    
    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        font-size: 0.85rem;
        transition: all 0.3s ease;
    }
    
    .btn-primary {
        background: #667eea;
        color: white;
    }
    
    .btn-primary:hover {
        background: #5a6fd8;
        text-decoration: none;
        color: white;
    }
    
    .btn-outline {
        background: transparent;
        color: #667eea;
        border: 1px solid #667eea;
    }
    
    .btn-outline:hover {
        background: #667eea;
        color: white;
        text-decoration: none;
    }
    
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #666;
    }
    
    .empty-state ion-icon {
        font-size: 4rem;
        margin-bottom: 20px;
        opacity: 0.5;
    }
    
    .empty-state h3 {
        margin-bottom: 10px;
        color: #333;
    }
    
    .empty-state p {
        margin-bottom: 30px;
    }
    
    .btn-large {
        padding: 12px 30px;
        font-size: 1rem;
    }
    
    @media (max-width: 768px) {
        .order-info {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .order-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        
        .status-badges {
            flex-wrap: wrap;
        }
        
        .order-actions {
            flex-direction: column;
        }
    }
</style>

<main class="main">
    <div class="orders-container">
        <div class="orders-header">
            <h1>My Orders</h1>
            <p>Track your orders and view order history</p>
        </div>
        
        <?php if (!empty($orders)): ?>
        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <div class="order-number"><?php echo htmlspecialchars($order['order_number']); ?></div>
                        <div class="order-date"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></div>
                    </div>
                    <div class="status-badges">
                        <span class="status-badge status-<?php echo $order['payment_status']; ?>">
                            Payment: <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                        <span class="status-badge status-<?php echo $order['order_status']; ?>">
                            Order: <?php echo ucfirst($order['order_status']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="order-body">
                    <div class="order-info">
                        <div class="info-group">
                            <h4>Delivery Address</h4>
                            <p><?php echo htmlspecialchars($order['customer_address']); ?></p>
                        </div>
                        <div class="info-group">
                            <h4>Contact</h4>
                            <p><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                            <p><?php echo htmlspecialchars($order['customer_email']); ?></p>
                        </div>
                        <div class="info-group">
                            <h4>Payment Method</h4>
                            <p><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
                            <?php if ($order['payment_reference']): ?>
                            <p>Ref: <?php echo htmlspecialchars($order['payment_reference']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="order-items">
                        <h4>Order Items (<?php echo $order['item_count']; ?> items)</h4>
                        
                        <?php
                        // Get order items for this order
                        $db->query("
                            SELECT oi.*, p.image 
                            FROM order_items oi 
                            LEFT JOIN products p ON oi.product_id = p.id 
                            WHERE oi.order_id = :order_id
                        ");
                        $db->bind(':order_id', $order['id']);
                        $order_items = $db->resultset();
                        ?>
                        
                        <?php foreach ($order_items as $item): ?>
                        <div class="order-item">
                            <?php if ($item['image']): ?>
                            <img src="./assets/images/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                            <?php endif; ?>
                            <div class="order-item-details">
                                <div class="order-item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                <div class="order-item-price">₦<?php echo number_format($item['product_price'], 2); ?></div>
                                <div class="order-item-quantity">Quantity: <?php echo $item['quantity']; ?></div>
                            </div>
                            <div class="order-item-subtotal">₦<?php echo number_format($item['subtotal'], 2); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="order-total">
                        <div class="total-amount">Total: ₦<?php echo number_format($order['total_amount'], 2); ?></div>
                    </div>
                    
                    <div class="order-actions">
                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn btn-outline">
                            <ion-icon name="eye-outline" style="margin-right: 5px;"></ion-icon>
                            View Details
                        </a>
                        <?php if ($order['order_status'] === 'delivered'): ?>
                        <a href="#" class="btn btn-primary">
                            <ion-icon name="star-outline" style="margin-right: 5px;"></ion-icon>
                            Rate Order
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <ion-icon name="receipt-outline"></ion-icon>
            <h3>No Orders Yet</h3>
            <p>You haven't placed any orders yet. Start shopping to see your orders here!</p>
            <a href="index.php" class="btn btn-primary btn-large">
                <ion-icon name="storefront-outline" style="margin-right: 8px;"></ion-icon>
                Start Shopping
            </a>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>
