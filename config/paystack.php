<?php
// Paystack Configuration
// Replace these with your actual Paystack keys

// Test keys (for development)
define('PAYSTACK_PUBLIC_KEY', 'pk_test_your_paystack_public_key_here');
define('PAYSTACK_SECRET_KEY', 'sk_test_your_paystack_secret_key_here');

// Live keys (for production) - uncomment and use these for live environment
// define('PAYSTACK_PUBLIC_KEY', 'pk_live_your_paystack_public_key_here');
// define('PAYSTACK_SECRET_KEY', 'sk_live_your_paystack_secret_key_here');

// Paystack API endpoints
define('PAYSTACK_VERIFY_URL', 'https://api.paystack.co/transaction/verify/');
define('PAYSTACK_INITIALIZE_URL', 'https://api.paystack.co/transaction/initialize');

// Currency settings
define('CURRENCY', 'NGN');
define('CURRENCY_SYMBOL', '₦');

// Payment settings
define('PAYMENT_SUCCESS_URL', 'order_success.php');
define('PAYMENT_FAILED_URL', 'checkout.php?error=payment_failed');

// Email settings for order notifications
define('ADMIN_EMAIL', 'admin@maniafinds.com');
define('FROM_EMAIL', 'noreply@maniafinds.com');
define('FROM_NAME', 'Maniafinds Store');
?>
