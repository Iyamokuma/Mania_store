<?php
session_start();
require_once 'config/database.php';
require_once 'config/paystack.php';

// Check if user is logged in - if not, we'll show auth modal
$user_logged_in = isset($_SESSION['user_id']);
$show_checkout = false;
$user = null;
$cart_items = [];
$subtotal = 0;
$shipping = 0;
$total = 0;

try {
    $db = new Database();
    
    if ($user_logged_in) {
        // Get user details
        $db->query("SELECT * FROM users WHERE id = :user_id");
        $db->bind(':user_id', $_SESSION['user_id']);
        $user = $db->single();
        
        if ($user) {
            // Get cart items for logged in user
            $db->query("
                SELECT c.*, p.name, p.price, p.image, (c.quantity * p.price) as subtotal 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE c.user_id = :user_id
            ");
            $db->bind(':user_id', $_SESSION['user_id']);
            $cart_items = $db->resultset();
            
            if (!empty($cart_items)) {
                // Calculate totals
                $subtotal = array_sum(array_column($cart_items, 'subtotal'));
                $shipping = 0; // Free shipping for now
                $total = $subtotal + $shipping;
                $show_checkout = true;
            }
        }
    } else {
        // Guest user - get cart items by session
        $session_id = sessionStorage.getItem('cart_session') ?? '';
        if (!empty($session_id)) {
            $db->query("
                SELECT c.*, p.name, p.price, p.image, (c.quantity * p.price) as subtotal 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE c.session_id = :session_id
            ");
            $db->bind(':session_id', $session_id);
            $cart_items = $db->resultset();
            
            if (!empty($cart_items)) {
                $subtotal = array_sum(array_column($cart_items, 'subtotal'));
                $shipping = 0;
                $total = $subtotal + $shipping;
            }
        }
    }
    
    // Set page title
    $page_title = 'Checkout';
    
} catch (Exception $e) {
    // Don't redirect, just show error
    $page_title = 'Checkout';
}
?>

<?php include 'header.php'; ?>

<style>
    .checkout-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .checkout-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 40px;
        margin-top: 30px;
    }
    
    .checkout-form {
        background: white;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .order-summary {
        background: white;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        height: fit-content;
        position: sticky;
        top: 20px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }
    
    .form-group input,
    .form-group textarea,
    .form-group select {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 16px;
        transition: border-color 0.3s ease;
    }
    
    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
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
    
    .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .summary-row.total {
        font-weight: 700;
        font-size: 18px;
        color: #333;
        border-bottom: none;
        border-top: 2px solid #e9ecef;
        margin-top: 10px;
        padding-top: 15px;
    }
    
    .payment-methods {
        margin-top: 30px;
    }
    
    .payment-method {
        display: flex;
        align-items: center;
        padding: 15px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        margin-bottom: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .payment-method:hover {
        border-color: #667eea;
    }
    
    .payment-method.selected {
        border-color: #667eea;
        background: rgba(102, 126, 234, 0.05);
    }
    
    .payment-method input[type="radio"] {
        margin-right: 15px;
        width: auto;
    }
    
    .payment-method-icon {
        width: 40px;
        height: 40px;
        margin-right: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8f9fa;
        border-radius: 8px;
    }
    
    .payment-method-details h4 {
        margin: 0 0 5px 0;
        font-size: 16px;
    }
    
    .payment-method-details p {
        margin: 0;
        color: #666;
        font-size: 14px;
    }
    
    .checkout-btn {
        width: 100%;
        padding: 18px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 12px;
        font-size: 18px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 20px;
    }
    
    .checkout-btn:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    
    .checkout-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    .back-to-cart {
        display: inline-flex;
        align-items: center;
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
        margin-bottom: 20px;
        transition: color 0.3s ease;
    }
    
    .back-to-cart:hover {
        color: #764ba2;
        text-decoration: none;
    }
    
    .back-to-cart ion-icon {
        margin-right: 8px;
    }
    
    @media (max-width: 768px) {
        .checkout-grid {
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        .form-row {
            grid-template-columns: 1fr;
        }
    }
    
    /* Auth Modal Styles */
    .auth-required {
        max-width: 500px;
        margin: 60px auto;
        padding: 40px;
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        text-align: center;
    }
    
    .auth-required ion-icon {
        font-size: 64px;
        color: #667eea;
        margin-bottom: 20px;
    }
    
    .auth-required h2 {
        color: #333;
        margin-bottom: 15px;
    }
    
    .auth-required p {
        color: #666;
        margin-bottom: 30px;
    }
    
    .auth-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
        border-bottom: 2px solid #f0f0f0;
    }
    
    .auth-tab {
        flex: 1;
        padding: 15px;
        background: none;
        border: none;
        border-bottom: 3px solid transparent;
        color: #666;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .auth-tab.active {
        color: #667eea;
        border-bottom-color: #667eea;
    }
    
    .auth-form {
        display: none;
        text-align: left;
    }
    
    .auth-form.active {
        display: block;
    }
    
    .auth-form .form-group {
        margin-bottom: 20px;
    }
    
    .auth-form label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }
    
    .auth-form input {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 16px;
    }
    
    .auth-form input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .auth-btn {
        width: 100%;
        padding: 15px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .auth-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
</style>

<main class="main">
    <div class="checkout-container">
        <a href="index.php" class="back-to-cart">
            <ion-icon name="arrow-back-outline"></ion-icon>
            Back to Cart
        </a>
        
        <?php if (!$user_logged_in): ?>
            <!-- Show Auth Required Message -->
            <div class="auth-required">
                <ion-icon name="lock-closed-outline"></ion-icon>
                <h2>Sign In Required</h2>
                <p>Please sign in or create an account to continue with checkout</p>
                
                <div class="auth-tabs">
                    <button class="auth-tab active" onclick="showAuthTab('login')">Sign In</button>
                    <button class="auth-tab" onclick="showAuthTab('register')">Create Account</button>
                </div>
                
                <!-- Login Form -->
                <form id="loginForm" class="auth-form active" onsubmit="handleLogin(event)">
                    <div class="form-group">
                        <label for="login_email">Email</label>
                        <input type="email" id="login_email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="login_password">Password</label>
                        <input type="password" id="login_password" name="password" required>
                    </div>
                    <button type="submit" class="auth-btn">Sign In</button>
                </form>
                
                <!-- Register Form -->
                <form id="registerForm" class="auth-form" onsubmit="handleRegister(event)">
                    <div class="form-group">
                        <label for="reg_name">Full Name</label>
                        <input type="text" id="reg_name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="reg_email">Email</label>
                        <input type="email" id="reg_email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="reg_phone">Phone</label>
                        <input type="tel" id="reg_phone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label for="reg_address">Address</label>
                        <input type="text" id="reg_address" name="address" required>
                    </div>
                    <div class="form-group">
                        <label for="reg_password">Password</label>
                        <input type="password" id="reg_password" name="password" required>
                    </div>
                    <button type="submit" class="auth-btn">Create Account</button>
                </form>
            </div>
        <?php else: ?>
            <!-- Show Checkout Form -->
            <h1>Checkout</h1>
            
            <div class="checkout-grid">
            <!-- Checkout Form -->
            <div class="checkout-form">
                <h2>Shipping Information</h2>
                
                <form id="checkoutForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars(explode(' ', $user['name'])[0]); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars(isset(explode(' ', $user['name'])[1]) ? explode(' ', $user['name'])[1] : ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Delivery Address *</label>
                        <textarea id="address" name="address" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">City *</label>
                            <input type="text" id="city" name="city" required>
                        </div>
                        <div class="form-group">
                            <label for="state">State *</label>
                            <select id="state" name="state" required>
                                <option value="">Select State</option>
                                <option value="Abia">Abia</option>
                                <option value="Adamawa">Adamawa</option>
                                <option value="Akwa Ibom">Akwa Ibom</option>
                                <option value="Anambra">Anambra</option>
                                <option value="Bauchi">Bauchi</option>
                                <option value="Bayelsa">Bayelsa</option>
                                <option value="Benue">Benue</option>
                                <option value="Borno">Borno</option>
                                <option value="Cross River">Cross River</option>
                                <option value="Delta">Delta</option>
                                <option value="Ebonyi">Ebonyi</option>
                                <option value="Edo">Edo</option>
                                <option value="Ekiti">Ekiti</option>
                                <option value="Enugu">Enugu</option>
                                <option value="FCT">FCT</option>
                                <option value="Gombe">Gombe</option>
                                <option value="Imo">Imo</option>
                                <option value="Jigawa">Jigawa</option>
                                <option value="Kaduna">Kaduna</option>
                                <option value="Kano">Kano</option>
                                <option value="Katsina">Katsina</option>
                                <option value="Kebbi">Kebbi</option>
                                <option value="Kogi">Kogi</option>
                                <option value="Kwara">Kwara</option>
                                <option value="Lagos">Lagos</option>
                                <option value="Nasarawa">Nasarawa</option>
                                <option value="Niger">Niger</option>
                                <option value="Ogun">Ogun</option>
                                <option value="Ondo">Ondo</option>
                                <option value="Osun">Osun</option>
                                <option value="Oyo">Oyo</option>
                                <option value="Plateau">Plateau</option>
                                <option value="Rivers">Rivers</option>
                                <option value="Sokoto">Sokoto</option>
                                <option value="Taraba">Taraba</option>
                                <option value="Yobe">Yobe</option>
                                <option value="Zamfara">Zamfara</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="postal_code">Postal Code</label>
                        <input type="text" id="postal_code" name="postal_code">
                    </div>
                    
                    <h3 style="margin-top: 40px; margin-bottom: 20px;">Payment Method</h3>
                    
                    <div class="payment-methods">
                        <div class="payment-method selected" onclick="selectPaymentMethod('paystack')">
                            <input type="radio" name="payment_method" value="paystack" checked>
                            <div class="payment-method-icon">
                                <ion-icon name="card-outline" style="font-size: 24px; color: #667eea;"></ion-icon>
                            </div>
                            <div class="payment-method-details">
                                <h4>Pay with Card</h4>
                                <p>Secure payment via Paystack (Visa, Mastercard, Verve)</p>
                            </div>
                        </div>
                        
                        <div class="payment-method" onclick="selectPaymentMethod('bank_transfer')">
                            <input type="radio" name="payment_method" value="bank_transfer">
                            <div class="payment-method-icon">
                                <ion-icon name="business-outline" style="font-size: 24px; color: #667eea;"></ion-icon>
                            </div>
                            <div class="payment-method-details">
                                <h4>Bank Transfer</h4>
                                <p>Pay directly to our bank account</p>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Order Summary -->
            <div class="order-summary">
                <h2>Order Summary</h2>
                
                <div class="order-items">
                    <?php foreach ($cart_items as $item): ?>
                    <div class="order-item">
                        <?php $orderImg = !empty($item['image']) ? $item['image'] : 'product-1.jpg';
                          if (!file_exists('./assets/images/' . $orderImg)) { $orderImg = 'product-1.jpg'; }
                        ?>
                        <img src="./assets/images/<?php echo htmlspecialchars($orderImg); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" onerror="this.onerror=null;this.src='./assets/images/product-1.jpg';">
                        <div class="order-item-details">
                            <div class="order-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <?php 
                            // Display size and color if available
                            $options = [];
                            if (!empty($item['size']) || !empty($item['selected_size'])) {
                                $options[] = 'Size: ' . htmlspecialchars($item['size'] ?? $item['selected_size']);
                            }
                            if (!empty($item['color']) || !empty($item['selected_color'])) {
                                $options[] = 'Color: ' . htmlspecialchars($item['color'] ?? $item['selected_color']);
                            }
                            if (!empty($options)): ?>
                            <div class="order-item-options" style="color: #666; font-size: 13px; margin: 3px 0;">
                                <?php echo implode(' • ', $options); ?>
                            </div>
                            <?php endif; ?>
                            <div class="order-item-price">₦<?php echo number_format($item['price'], 2); ?></div>
                            <div class="order-item-quantity">Qty: <?php echo $item['quantity']; ?></div>
                        </div>
                        <div class="order-item-subtotal">₦<?php echo number_format($item['subtotal'], 2); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span>₦<?php echo number_format($subtotal, 2); ?></span>
                </div>
                
                <div class="summary-row">
                    <span>Shipping:</span>
                    <span>Free</span>
                </div>
                
                <div class="summary-row total">
                    <span>Total:</span>
                    <span>₦<?php echo number_format($total, 2); ?></span>
                </div>
                
                <button class="checkout-btn" onclick="proceedToPayment()">
                    <ion-icon name="card-outline" style="margin-right: 8px;"></ion-icon>
                    Proceed to Payment
                </button>
            </div>
        </div>
    </div>
        <?php endif; ?>
    </div>
</main>

<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
// Auth tab switching
function showAuthTab(tab) {
    // Update tabs
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
    event.target.classList.add('active');
    
    // Update forms
    document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
    document.getElementById(tab === 'login' ? 'loginForm' : 'registerForm').classList.add('active');
}

// Handle login
async function handleLogin(e) {
    e.preventDefault();
    
    const form = e.target;
    const btn = form.querySelector('.auth-btn');
    const originalText = btn.textContent;
    
    btn.disabled = true;
    btn.textContent = 'Signing in...';
    
    try {
        const formData = new FormData(form);
        const sessionId = sessionStorage.getItem('cart_session');
        
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'login',
                email: formData.get('email'),
                password: formData.get('password'),
                session_id: sessionId
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Save user data
            localStorage.setItem('user_data', JSON.stringify(result.user));
            
            // Show success message and reload
            showNotification('Login successful! Reloading...', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(result.message || 'Login failed', 'error');
            btn.disabled = false;
            btn.textContent = originalText;
        }
    } catch (error) {
        console.error('Login error:', error);
        showNotification('Login failed. Please try again.', 'error');
        btn.disabled = false;
        btn.textContent = originalText;
    }
}

// Handle registration
async function handleRegister(e) {
    e.preventDefault();
    
    const form = e.target;
    const btn = form.querySelector('.auth-btn');
    const originalText = btn.textContent;
    
    btn.disabled = true;
    btn.textContent = 'Creating account...';
    
    try {
        const formData = new FormData(form);
        const sessionId = sessionStorage.getItem('cart_session');
        
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'register',
                name: formData.get('name'),
                email: formData.get('email'),
                phone: formData.get('phone'),
                address: formData.get('address'),
                password: formData.get('password'),
                session_id: sessionId
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Save user data
            localStorage.setItem('user_data', JSON.stringify(result.user));
            
            // Show success message and reload
            showNotification('Account created successfully! Reloading...', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(result.message || 'Registration failed', 'error');
            btn.disabled = false;
            btn.textContent = originalText;
        }
    } catch (error) {
        console.error('Registration error:', error);
        showNotification('Registration failed. Please try again.', 'error');
        btn.disabled = false;
        btn.textContent = originalText;
    }
}

function selectPaymentMethod(method) {
    // Remove selected class from all payment methods
    document.querySelectorAll('.payment-method').forEach(el => {
        el.classList.remove('selected');
        el.querySelector('input[type="radio"]').checked = false;
    });
    
    // Add selected class to clicked method
    event.currentTarget.classList.add('selected');
    event.currentTarget.querySelector('input[type="radio"]').checked = true;
}

async function proceedToPayment() {
    const form = document.getElementById('checkoutForm');
    const formData = new FormData(form);
    
    // Validate form
    const requiredFields = ['first_name', 'last_name', 'email', 'phone', 'address', 'city', 'state'];
    for (const field of requiredFields) {
        if (!formData.get(field)) {
            showNotification('Please fill in all required fields', 'error');
            return;
        }
    }
    
    const paymentMethod = formData.get('payment_method');
    
    if (paymentMethod === 'paystack') {
        await processPaystackPayment(formData);
    } else if (paymentMethod === 'bank_transfer') {
        await processBankTransfer(formData);
    }
}

async function processPaystackPayment(formData) {
    try {
        // Disable button
        const btn = document.querySelector('.checkout-btn');
        btn.disabled = true;
        btn.innerHTML = '<ion-icon name="hourglass-outline"></ion-icon> Processing...';
        
        // Create order first
        const orderData = {
            customer_name: formData.get('first_name') + ' ' + formData.get('last_name'),
            customer_email: formData.get('email'),
            customer_phone: formData.get('phone'),
            customer_address: formData.get('address') + ', ' + formData.get('city') + ', ' + formData.get('state'),
            payment_method: 'paystack'
        };
        
        const response = await fetch('api/create_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(orderData)
        });
        
        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.message);
        }
        
        // Initialize Paystack
        const handler = PaystackPop.setup({
            key: '<?php echo PAYSTACK_PUBLIC_KEY; ?>',
            email: formData.get('email'),
            amount: <?php echo $total * 100; ?>, // Amount in kobo
            currency: 'NGN',
            ref: result.order_number,
            callback: function(response) {
                // Payment successful
                verifyPayment(response.reference, result.order_id);
            },
            onClose: function() {
                // Payment cancelled
                showNotification('Payment was cancelled', 'info');
                btn.disabled = false;
                btn.innerHTML = '<ion-icon name="card-outline"></ion-icon> Proceed to Payment';
            }
        });
        
        handler.openIframe();
        
    } catch (error) {
        console.error('Payment error:', error);
        showNotification('Payment failed: ' + error.message, 'error');
        
        // Re-enable button
        const btn = document.querySelector('.checkout-btn');
        btn.disabled = false;
        btn.innerHTML = '<ion-icon name="card-outline"></ion-icon> Proceed to Payment';
    }
}

async function verifyPayment(reference, orderId) {
    try {
        const response = await fetch('api/verify_payment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                reference: reference,
                order_id: orderId
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Payment successful! Your order has been placed.', 'success');
            setTimeout(() => {
                window.location.href = 'order_success.php?order_id=' + orderId;
            }, 2000);
        } else {
            showNotification('Payment verification failed: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Verification error:', error);
        showNotification('Payment verification failed', 'error');
    }
}

async function processBankTransfer(formData) {
    try {
        // Disable button
        const btn = document.querySelector('.checkout-btn');
        btn.disabled = true;
        btn.innerHTML = '<ion-icon name="hourglass-outline"></ion-icon> Processing...';
        
        // Create order
        const orderData = {
            customer_name: formData.get('first_name') + ' ' + formData.get('last_name'),
            customer_email: formData.get('email'),
            customer_phone: formData.get('phone'),
            customer_address: formData.get('address') + ', ' + formData.get('city') + ', ' + formData.get('state'),
            payment_method: 'bank_transfer'
        };
        
        const response = await fetch('api/create_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(orderData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Order created successfully! Please complete bank transfer.', 'success');
            setTimeout(() => {
                window.location.href = 'bank_transfer.php?order_id=' + result.order_id;
            }, 2000);
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        console.error('Bank transfer error:', error);
        showNotification('Order creation failed: ' + error.message, 'error');
        
        // Re-enable button
        const btn = document.querySelector('.checkout-btn');
        btn.disabled = false;
        btn.innerHTML = '<ion-icon name="card-outline"></ion-icon> Proceed to Payment';
    }
}

// Show notification function
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <span>${message}</span>
        <button onclick="this.parentElement.remove()">&times;</button>
    `;
    
    // Add styles if not already added
    if (!document.getElementById('notification-styles')) {
        const style = document.createElement('style');
        style.id = 'notification-styles';
        style.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                border-radius: 5px;
                color: white;
                z-index: 10000;
                display: flex;
                align-items: center;
                justify-content: space-between;
                min-width: 300px;
                animation: slideIn 0.3s ease;
            }
            
            .notification-success { background-color: #28a745; }
            .notification-error { background-color: #dc3545; }
            .notification-info { background-color: #17a2b8; }
            
            .notification button {
                background: none;
                border: none;
                color: white;
                font-size: 18px;
                cursor: pointer;
                margin-left: 10px;
            }
            
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
        `;
        document.head.appendChild(style);
    }
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}
</script>

<?php include 'footer.php'; ?>
