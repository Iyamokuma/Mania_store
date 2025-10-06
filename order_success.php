<?php
session_start();
require_once 'config/database.php';

$order_id = $_GET['order_id'] ?? 0;

if (!$order_id) {
    header('Location: index.php');
    exit;
}

try {
    $db = new Database();
    
    // Get order details
    $db->query("
        SELECT o.*, 
               GROUP_CONCAT(oi.product_name SEPARATOR ', ') as products,
               COUNT(oi.id) as item_count
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.id = :order_id
        GROUP BY o.id
    ");
    $db->bind(':order_id', $order_id);
    $order = $db->single();
    
    if (!$order) {
        header('Location: index.php');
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
    
    $page_title = 'Order Confirmation';
    
} catch (Exception $e) {
    header('Location: index.php');
    exit;
}
?>

<?php include 'header.php'; ?>

<style>
    .success-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 40px 20px;
        text-align: center;
    }
    
    .success-icon {
        width: 100px;
        height: 100px;
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 30px;
        animation: bounce 0.6s ease;
    }
    
    .success-icon ion-icon {
        font-size: 50px;
        color: white;
    }
    
    @keyframes bounce {
        0%, 20%, 50%, 80%, 100% {
            transform: translateY(0);
        }
        40% {
            transform: translateY(-10px);
        }
        60% {
            transform: translateY(-5px);
        }
    }
    
    .success-title {
        font-size: 2.5rem;
        font-weight: 700;
        color: #28a745;
        margin-bottom: 15px;
    }
    
    .success-message {
        font-size: 1.2rem;
        color: #666;
        margin-bottom: 40px;
    }
    
    .order-details {
        background: white;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
        text-align: left;
    }
    
    .order-info {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .info-group h4 {
        color: #333;
        margin-bottom: 10px;
        font-size: 1.1rem;
    }
    
    .info-group p {
        color: #666;
        margin: 5px 0;
    }
    
    .order-items {
        border-top: 2px solid #f0f0f0;
        padding-top: 20px;
    }
    
    .order-item {
        display: flex;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .order-item:last-child {
        border-bottom: none;
    }
    
    .order-item img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
        margin-right: 15px;
    }
    
    .order-item-details {
        flex: 1;
    }
    
    .order-item-name {
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .order-item-price {
        color: #666;
        font-size: 14px;
    }
    
    .order-item-quantity {
        color: #666;
        font-size: 14px;
    }
    
    .order-item-subtotal {
        font-weight: 600;
        color: #333;
    }
    
    .order-total {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 10px;
        margin-top: 20px;
        text-align: right;
    }
    
    .total-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    
    .total-row.final {
        font-weight: 700;
        font-size: 1.2rem;
        color: #333;
        border-top: 2px solid #e9ecef;
        padding-top: 10px;
        margin-top: 10px;
    }
    
    .action-buttons {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 30px;
    }
    
    .btn {
        padding: 12px 30px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        transition: all 0.3s ease;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        text-decoration: none;
        color: white;
    }
    
    .btn-outline {
        background: transparent;
        color: #667eea;
        border: 2px solid #667eea;
    }
    
    .btn-outline:hover {
        background: #667eea;
        color: white;
        text-decoration: none;
    }
    
    .status-badge {
        display: inline-block;
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 20px;
    }
    
    .status-paid {
        background: #d4edda;
        color: #155724;
    }
    
    .status-processing {
        background: #fff3cd;
        color: #856404;
    }
    
    @media (max-width: 768px) {
        .order-info {
            grid-template-columns: 1fr;
        }
        
        .action-buttons {
            flex-direction: column;
            align-items: center;
        }
        
        .btn {
            width: 100%;
            max-width: 300px;
            justify-content: center;
        }
    }
</style>

<main class="main">
    <div class="success-container">
        <div class="success-icon">
            <ion-icon name="checkmark-outline"></ion-icon>
        </div>
        
        <h1 class="success-title">Order Confirmed!</h1>
        <p class="success-message">Thank you for your purchase. Your order has been successfully placed and payment confirmed.</p>
        
        <div class="order-details">
            <div class="status-badge status-<?php echo $order['payment_status']; ?>">
                Payment: <?php echo ucfirst($order['payment_status']); ?> | Status: <?php echo ucfirst($order['order_status']); ?>
            </div>
            
            <div class="order-info">
                <div class="info-group">
                    <h4>Order Information</h4>
                    <p><strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
                    <p><strong>Order Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></p>
                    <p><strong>Payment Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
                    <?php if ($order['payment_reference']): ?>
                    <p><strong>Payment Reference:</strong> <?php echo htmlspecialchars($order['payment_reference']); ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="info-group">
                    <h4>Delivery Information</h4>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($order['customer_address']); ?></p>
                </div>
            </div>
            
            <div class="order-items">
                <h4>Order Items (<?php echo $order['item_count']; ?> items)</h4>
                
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
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>₦<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Shipping:</span>
                    <span>Free</span>
                </div>
                <div class="total-row final">
                    <span>Total:</span>
                    <span>₦<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
            </div>
        </div>
        
        <div class="action-buttons">
            <a href="index.php" class="btn btn-primary">
                <ion-icon name="home-outline" style="margin-right: 8px;"></ion-icon>
                Continue Shopping
            </a>
            <a href="orders.php" class="btn btn-outline">
                <ion-icon name="list-outline" style="margin-right: 8px;"></ion-icon>
                View My Orders
            </a>
        </div>
        
        <div style="margin-top: 40px; padding: 20px; background: #f8f9fa; border-radius: 10px; text-align: left;">
            <h4 style="color: #333; margin-bottom: 15px;">What's Next?</h4>
            <ul style="color: #666; line-height: 1.6;">
                <li>You will receive an email confirmation shortly</li>
                <li>We will process your order within 1-2 business days</li>
                <li>You will receive tracking information once your order ships</li>
                <li>Expected delivery time: 3-5 business days</li>
            </ul>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
