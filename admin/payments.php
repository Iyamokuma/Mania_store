<?php
session_start();

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Handle payment status update
if (isset($_POST['update_payment'])) {
    try {
        require_once '../config/database.php';
        $db = new Database();
        
        $order_id = $_POST['order_id'];
        $payment_status = $_POST['payment_status'];
        
        $db->query("UPDATE orders SET payment_status = :payment_status WHERE id = :id");
        $db->bind(':payment_status', $payment_status);
        $db->bind(':id', $order_id);
        $db->execute();
        
        $success_message = "Payment status updated successfully!";
    } catch (Exception $e) {
        $error_message = "Error updating payment: " . $e->getMessage();
    }
}

// Get payment data
try {
    require_once '../config/database.php';
    $db = new Database();
    
    $payment_filter = $_GET['payment_status'] ?? '';
    $query = "SELECT * FROM orders WHERE 1=1";
    $params = [];
    
    if ($payment_filter) {
        $query .= " AND payment_status = :payment_status";
        $params[':payment_status'] = $payment_filter;
    }
    
    $query .= " ORDER BY created_at DESC";
    
    $db->query($query);
    foreach ($params as $param => $value) {
        $db->bind($param, $value);
    }
    $payments = $db->resultset();
    
    // Get payment statistics
    $db->query("SELECT 
                    COUNT(*) as total_orders,
                    SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as paid_amount,
                    SUM(CASE WHEN payment_status = 'pending' THEN total_amount ELSE 0 END) as pending_amount,
                    COUNT(CASE WHEN payment_status = 'paid' THEN 1 END) as paid_count,
                    COUNT(CASE WHEN payment_status = 'pending' THEN 1 END) as pending_count,
                    COUNT(CASE WHEN payment_status = 'failed' THEN 1 END) as failed_count
                FROM orders");
    $stats = $db->single();
    
} catch (Exception $e) {
    $payments = [];
    $stats = [
        'total_orders' => 0,
        'paid_amount' => 0,
        'pending_amount' => 0,
        'paid_count' => 0,
        'pending_count' => 0,
        'failed_count' => 0
    ];
    $error_message = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Maniafinds Admin</title>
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
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-left: 4px solid;
            transition: transform 0.3s ease;
            margin-bottom: 20px;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card.paid { border-left-color: #28a745; }
        .stat-card.pending { border-left-color: #ffc107; }
        .stat-card.failed { border-left-color: #dc3545; }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .badge {
            padding: 8px 12px;
            border-radius: 20px;
        }
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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
                    <a class="nav-link" href="products.php">
                        <i class="fas fa-box"></i> Products
                    </a>
                    <a class="nav-link" href="orders.php">
                        <i class="fas fa-shopping-cart"></i> Orders
                    </a>
                    <a class="nav-link active" href="payments.php">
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
                    <h2><i class="fas fa-credit-card"></i> Payment Management</h2>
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
                
                <!-- Payment Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card paid">
                            <div class="stat-number text-success">₦<?php echo number_format($stats['paid_amount'], 2); ?></div>
                            <div class="stat-label">Total Revenue</div>
                            <small class="text-muted"><?php echo $stats['paid_count']; ?> paid orders</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card pending">
                            <div class="stat-number text-warning">₦<?php echo number_format($stats['pending_amount'], 2); ?></div>
                            <div class="stat-label">Pending Payments</div>
                            <small class="text-muted"><?php echo $stats['pending_count']; ?> pending orders</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card failed">
                            <div class="stat-number text-danger"><?php echo $stats['failed_count']; ?></div>
                            <div class="stat-label">Failed Payments</div>
                            <small class="text-muted">Requires attention</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $stats['total_orders']; ?></div>
                            <div class="stat-label">Total Orders</div>
                            <small class="text-muted">All time</small>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Section -->
                <div class="filter-section">
                    <form method="GET" class="row align-items-end">
                        <div class="col-md-4">
                            <label for="payment_status" class="form-label">Filter by Payment Status</label>
                            <select class="form-select" name="payment_status" id="payment_status" onchange="this.form.submit()">
                                <option value="">All Payments</option>
                                <option value="pending" <?php echo $payment_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo $payment_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="failed" <?php echo $payment_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="refunded" <?php echo $payment_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex gap-2">
                                <a href="payments.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Clear Filter
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Payments Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-list"></i> Payment Transactions 
                            <?php if ($payment_filter): ?>
                                - <?php echo ucfirst($payment_filter); ?>
                            <?php endif; ?>
                            (<?php echo count($payments); ?> transactions)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($payments)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Customer</th>
                                        <th>Amount</th>
                                        <th>Payment Status</th>
                                        <th>Order Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($payment['order_number']); ?></strong>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($payment['customer_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($payment['customer_email']); ?></small>
                                        </td>
                                        <td>
                                            <strong class="text-<?php echo $payment['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                                                ₦<?php echo number_format($payment['total_amount'], 2); ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $payment['payment_status'] === 'paid' ? 'success' : 
                                                    ($payment['payment_status'] === 'failed' ? 'danger' : 
                                                    ($payment['payment_status'] === 'refunded' ? 'info' : 'warning')); 
                                            ?>">
                                                <?php echo ucfirst($payment['payment_status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $payment['order_status'] === 'delivered' ? 'success' : 
                                                    ($payment['order_status'] === 'cancelled' ? 'danger' : 
                                                    ($payment['order_status'] === 'shipped' ? 'info' : 'warning')); 
                                            ?>">
                                                <?php echo ucfirst($payment['order_status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y', strtotime($payment['created_at'])); ?>
                                            <br><small class="text-muted"><?php echo date('g:i A', strtotime($payment['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#paymentModal" 
                                                    onclick="setPaymentForUpdate(<?php echo $payment['id']; ?>, '<?php echo $payment['payment_status']; ?>')">
                                                <i class="fas fa-edit"></i> Update
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-credit-card fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No payment transactions found</h5>
                            <p class="text-muted">Payment records will appear here once orders are placed.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Payment Update Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Payment Status</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="order_id" id="payment_order_id">
                        
                        <div class="mb-3">
                            <label for="payment_status" class="form-label">Payment Status</label>
                            <select class="form-select" name="payment_status" id="payment_status_select" required>
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="failed">Failed</option>
                                <option value="refunded">Refunded</option>
                            </select>
                        </div>
                        
                        <div class="alert alert-info">
                            <small>
                                <i class="fas fa-info-circle"></i>
                                <strong>Note:</strong> Changing payment status will affect order processing and reporting.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_payment" class="btn btn-primary">Update Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function setPaymentForUpdate(orderId, currentStatus) {
            document.getElementById('payment_order_id').value = orderId;
            document.getElementById('payment_status_select').value = currentStatus;
        }
    </script>
</body>
</html>