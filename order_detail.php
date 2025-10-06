<?php
session_start();
require_once 'config/database.php';

$order_id = $_GET['id'] ?? 0;

if (!$order_id) {
    header('Location: orders.php');
    exit;
}

try {
    $db = new Database();
    
    // Get order details
    $db->query("
        SELECT o.*, 
               COUNT(oi.id) as item_count
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.id = :order_id
        GROUP BY o.id
    ");
    $db->bind(':order_id', $order_id);
    $order = $db->single();
    
    if (!$order) {
        header('Location: orders.php');
        exit;
    }
    
    // Get order items
    $db->query("
        SELECT oi.*, p.image 
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = :order_id
    ");
    $db->bind(':order_id', $order_id);
    $order_items = $db->resultset();
    
    $page_title = 'Order Details - ' . $order['order_number'];
    
} catch (Exception $e) {
    header('Location: orders.php');
    exit;
}
?>

<?php include 'header.php'; ?>

<style>
    .order-detail-container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .back-link {
        display: inline-flex;
        align-items: center;
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
        margin-bottom: 20px;
        transition: color 0.3s ease;
    }
    
    .back-link:hover {
        color: #764ba2;
        text-decoration: none;
    }
    
    .back-link ion-icon {
        margin-right: 8px;
    }
    
    .order-header {
        background: white;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }
    
    .order-title {
        font-size: 2rem;
        font-weight: 700;
        color: #333;
        margin-bottom: 10px;
    }
    
    .order-subtitle {
        color: #666;
        font-size: 1.1rem;
        margin-bottom: 20px;
    }
    
    .status-badges {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .status-badge {
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.9rem;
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
    
    .order-info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
        margin-bottom: 30px;
    }
    
    .info-section {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 10px;
    }
    
    .info-section h3 {
        color: #333;
        margin-bottom: 15px;
        font-size: 1.2rem;
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 10px;
    }
    
    .info-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        padding: 5px 0;
    }
    
    .info-label {
        font-weight: 600;
        color: #555;
    }
    
    .info-value {
        color: #666;
        text-align: right;
    }
    
    .order-items-section {
        background: white;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }
    
    .section-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #333;
        margin-bottom: 20px;
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 10px;
    }
    
    .order-item {
        display: flex;
        align-items: center;
        padding: 20px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .order-item:last-child {
        border-bottom: none;
    }
    
    .order-item img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 10px;
        margin-right: 20px;
    }
    
    .order-item-details {
        flex: 1;
    }
    
    .order-item-name {
        font-weight: 600;
        margin-bottom: 8px;
        font-size: 1.1rem;
    }
    
    .order-item-price {
        color: #666;
        margin-bottom: 5px;
    }
    
    .order-item-quantity {
        color: #666;
        font-size: 0.9rem;
    }
    
    .order-item-subtotal {
        font-weight: 700;
        color: #333;
        font-size: 1.1rem;
    }
    
    .order-summary {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 10px;
        margin-top: 20px;
    }
    
    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        padding: 5px 0;
    }
    
    .summary-row.total {
        font-weight: 700;
        font-size: 1.2rem;
        color: #333;
        border-top: 2px solid #e9ecef;
        padding-top: 15px;
        margin-top: 15px;
    }
    
    .timeline-section {
        background: white;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .timeline {
        position: relative;
        padding-left: 30px;
    }
    
    .timeline::before {
        content: '';
        position: absolute;
        left: 15px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e9ecef;
    }
    
    .timeline-item {
        position: relative;
        margin-bottom: 30px;
    }
    
    .timeline-item::before {
        content: '';
        position: absolute;
        left: -22px;
        top: 5px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #667eea;
        border: 3px solid white;
        box-shadow: 0 0 0 3px #e9ecef;
    }
    
    .timeline-item.completed::before {
        background: #28a745;
    }
    
    .timeline-item.current::before {
        background: #ffc107;
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(255, 193, 7, 0); }
        100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); }
    }
    
    .timeline-content h4 {
        margin: 0 0 5px 0;
        color: #333;
        font-size: 1.1rem;
    }
    
    .timeline-content p {
        margin: 0;
        color: #666;
        font-size: 0.9rem;
    }
    
    @media (max-width: 768px) {
        .order-info-grid {
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        .order-item {
            flex-direction: column;
            text-align: center;
        }
        
        .order-item img {
            margin-right: 0;
            margin-bottom: 15px;
        }
    }
</style>

<main class="main">
    <div class="order-detail-container">
        <a href="orders.php" class="back-link">
            <ion-icon name="arrow-back-outline"></ion-icon>
            Back to Orders
        </a>
        
        <div class="order-header">
            <h1 class="order-title"><?php echo htmlspecialchars($order['order_number']); ?></h1>
            <p class="order-subtitle">Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?></p>
            
            <div class="status-badges">
                <span class="status-badge status-<?php echo $order['payment_status']; ?>">
                    Payment: <?php echo ucfirst($order['payment_status']); ?>
                </span>
                <span class="status-badge status-<?php echo $order['order_status']; ?>">
                    Order: <?php echo ucfirst($order['order_status']); ?>
                </span>
            </div>
        </div>
        
        <div class="order-info-grid">
            <div class="info-section">
                <h3>Order Information</h3>
                <div class="info-item">
                    <span class="info-label">Order Number:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Order Date:</span>
                    <span class="info-value"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Payment Method:</span>
                    <span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></span>
                </div>
                <?php if ($order['payment_reference']): ?>
                <div class="info-item">
                    <span class="info-label">Payment Reference:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['payment_reference']); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($order['payment_date']): ?>
                <div class="info-item">
                    <span class="info-label">Payment Date:</span>
                    <span class="info-value"><?php echo date('M j, Y g:i A', strtotime($order['payment_date'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="info-section">
                <h3>Delivery Information</h3>
                <div class="info-item">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Phone:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['customer_phone']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Address:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['customer_address']); ?></span>
                </div>
            </div>
        </div>
        
        <div class="order-items-section">
            <h2 class="section-title">Order Items (<?php echo $order['item_count']; ?> items)</h2>
            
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
            
            <div class="order-summary">
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span>₦<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping:</span>
                    <span>Free</span>
                </div>
                <div class="summary-row total">
                    <span>Total:</span>
                    <span>₦<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
            </div>
        </div>
        
        <div class="timeline-section">
            <h2 class="section-title">Order Timeline</h2>
            
            <div class="timeline">
                <div class="timeline-item completed">
                    <div class="timeline-content">
                        <h4>Order Placed</h4>
                        <p><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></p>
                    </div>
                </div>
                
                <?php if ($order['payment_status'] === 'paid'): ?>
                <div class="timeline-item completed">
                    <div class="timeline-content">
                        <h4>Payment Confirmed</h4>
                        <p><?php echo $order['payment_date'] ? date('M j, Y g:i A', strtotime($order['payment_date'])) : 'Payment successful'; ?></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($order['order_status'] === 'processing'): ?>
                <div class="timeline-item current">
                    <div class="timeline-content">
                        <h4>Processing</h4>
                        <p>Your order is being prepared for shipment</p>
                    </div>
                </div>
                <?php elseif (in_array($order['order_status'], ['shipped', 'delivered'])): ?>
                <div class="timeline-item completed">
                    <div class="timeline-content">
                        <h4>Processing</h4>
                        <p>Order has been processed</p>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($order['order_status'] === 'shipped'): ?>
                <div class="timeline-item current">
                    <div class="timeline-content">
                        <h4>Shipped</h4>
                        <p>Your order is on its way</p>
                    </div>
                </div>
                <?php elseif ($order['order_status'] === 'delivered'): ?>
                <div class="timeline-item completed">
                    <div class="timeline-content">
                        <h4>Shipped</h4>
                        <p>Order has been shipped</p>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($order['order_status'] === 'delivered'): ?>
                <div class="timeline-item completed">
                    <div class="timeline-content">
                        <h4>Delivered</h4>
                        <p>Your order has been delivered successfully</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
