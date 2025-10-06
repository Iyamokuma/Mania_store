// Cart functionality
let cart = [];
let currentUser = null;
let guestCartItems = []; // Store guest cart items before login

// Initialize cart session
if (!sessionStorage.getItem('cart_session')) {
    sessionStorage.setItem('cart_session', 'cart_' + Math.random().toString(36).substr(2, 9));
}

// Check if user is logged in
if (localStorage.getItem('user_data')) {
    currentUser = JSON.parse(localStorage.getItem('user_data'));
    updateUserInterface();
    // Load user's cart items
    loadUserCart();
}

// Store guest cart items before login
function storeGuestCart() {
    if (!currentUser) {
        // Store current cart items as guest items
        guestCartItems = JSON.parse(localStorage.getItem('cart_items') || '[]');
    }
}

// Merge guest cart with user cart after login
async function mergeGuestCartWithUser() {
    if (guestCartItems.length > 0 && currentUser) {
        try {
            // Add each guest cart item to user's cart
            for (const item of guestCartItems) {
                await fetch('api/cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'add',
                        product_id: item.product_id,
                        quantity: item.quantity,
                        user_id: currentUser.id,
                        merge_guest: true
                    })
                });
            }
            
            // Clear guest cart items
            guestCartItems = [];
            localStorage.removeItem('cart_items');
            
            // Reload user's cart
            await loadUserCart();
            
            showNotification('Your previous cart items have been added to your account!', 'success');
        } catch (error) {
            console.error('Error merging guest cart:', error);
        }
    }
}

// Load user's cart items
async function loadUserCart() {
    if (currentUser) {
        try {
            const response = await fetch(`api/cart.php?action=get&user_id=${currentUser.id}`);
            const result = await response.json();
            
            if (result.success) {
                renderCartItems(result.items);
                updateCartTotal(result.total);
                // Update cart count with the actual count from the response
                updateCartCount(result.items.length);
                console.log('User cart loaded:', result.items.length, 'items');
            }
        } catch (error) {
            console.error('Error loading user cart:', error);
        }
    }
}

// Add item to cart
async function addToCart(productId, quantity = 1, size = null, color = null) {
    try {
        // Store guest cart if user is not logged in
        if (!currentUser) {
            storeGuestCart();
        }
        
        // Get or create session ID
        let sessionId = sessionStorage.getItem('cart_session');
        if (!sessionId) {
            sessionId = 'cart_' + Math.random().toString(36).substr(2, 9);
            sessionStorage.setItem('cart_session', sessionId);
        }
        
        const cartData = {
            action: 'add',
            product_id: productId,
            quantity: quantity,
            size: size,
            color: color,
            session_id: sessionId
        };
        
        // Add user_id if logged in
        if (currentUser) {
            cartData.user_id = currentUser.id;
        }
        
        console.log('Adding to cart:', cartData);
        
        const response = await fetch('api/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(cartData)
        });

        const result = await response.json();
        console.log('Cart response:', result);
        
        if (result.success) {
            // Update cart count immediately
            await updateCartCount();
            showNotification('Product added to cart!', 'success');
            
            // If user is logged in, reload their cart
            if (currentUser) {
                await loadUserCart();
                // Update cart count again after loading user cart
                await updateCartCount();
            } else {
                // For guest users, also update the cart items display
                loadCartItems();
            }
        } else {
            showNotification(result.message || 'Failed to add product to cart', 'error');
        }
    } catch (error) {
        console.error('Error adding to cart:', error);
        showNotification('Error adding product to cart', 'error');
    }
}

// Update cart item quantity
async function updateCartItem(productId, quantity, size = null, color = null) {
    try {
        const cartData = {
            action: 'update',
            product_id: productId,
            quantity: quantity,
            session_id: sessionStorage.getItem('cart_session')
        };
        
        // Add size and color if provided
        if (size) cartData.size = size;
        if (color) cartData.color = color;
        
        // Add user_id if logged in
        if (currentUser) {
            cartData.user_id = currentUser.id;
        }
        
        const response = await fetch('api/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(cartData)
        });

        const result = await response.json();
        
        if (result.success) {
            // Update cart count immediately
            await updateCartCount();
            
            if (currentUser) {
                await loadUserCart();
                // Update cart count again after loading user cart
                await updateCartCount();
            } else {
                loadCartItems();
            }
        } else {
            showNotification(result.message || 'Failed to update cart', 'error');
        }
    } catch (error) {
        console.error('Error updating cart:', error);
    }
}

// Remove item from cart
async function removeFromCart(productId, size = null, color = null) {
    try {
        const cartData = {
            action: 'remove',
            product_id: productId,
            session_id: sessionStorage.getItem('cart_session')
        };
        
        // Add size and color if provided
        if (size) cartData.size = size;
        if (color) cartData.color = color;
        
        // Add user_id if logged in
        if (currentUser) {
            cartData.user_id = currentUser.id;
        }
        
        const response = await fetch('api/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(cartData)
        });

        const result = await response.json();
        
        if (result.success) {
            // Update cart count immediately
            await updateCartCount();
            showNotification('Product removed from cart', 'info');
            
            if (currentUser) {
                await loadUserCart();
                // Update cart count again after loading user cart
                await updateCartCount();
            } else {
                loadCartItems();
            }
        } else {
            showNotification(result.message || 'Failed to remove product', 'error');
        }
    } catch (error) {
        console.error('Error removing from cart:', error);
    }
}

// Load cart items
async function loadCartItems() {
    try {
        if (currentUser) {
            // Load user's cart
            await loadUserCart();
        } else {
            // Load guest cart
            const response = await fetch(`api/cart.php?action=get&session_id=${sessionStorage.getItem('cart_session')}`);
            const result = await response.json();
            
            if (result.success) {
                renderCartItems(result.items);
                updateCartTotal(result.total);
                updateCartCount(result.items.length);
            }
        }
    } catch (error) {
        console.error('Error loading cart items:', error);
    }
}

// Render cart items in modal
function renderCartItems(items) {
    const cartItemsContainer = document.getElementById('cart-items');
    
    if (!items || items.length === 0) {
        cartItemsContainer.innerHTML = '<p style="text-align: center; color: #666;">Your cart is empty</p>';
        return;
    }

    cartItemsContainer.innerHTML = items.map(item => {
        // Build size and color display
        const sizeColorInfo = [];
        if (item.size || item.selected_size) {
            sizeColorInfo.push(`Size: ${item.size || item.selected_size}`);
        }
        if (item.color || item.selected_color) {
            sizeColorInfo.push(`Color: ${item.color || item.selected_color}`);
        }
        const sizeColorDisplay = sizeColorInfo.length > 0 
            ? `<div class="cart-item-options" style="color: #666; font-size: 0.9em; margin-top: 4px;">${sizeColorInfo.join(' • ')}</div>` 
            : '';
        
        return `
        <div class="cart-item">
            <img src="./assets/images/${item.image}" alt="${item.name}" onerror="this.onerror=null;this.src='./assets/images/product-1.jpg';">
            <div class="cart-item-details">
                <div class="cart-item-name">${item.name}</div>
                ${sizeColorDisplay}
                <div class="cart-item-price">₦${parseFloat(item.price).toLocaleString()}</div>
                <div class="quantity-controls">
                    <button class="quantity-btn" onclick="updateCartItem(${item.product_id}, ${item.quantity - 1}, '${item.size || item.selected_size || ''}', '${item.color || item.selected_color || ''}')">-</button>
                    <input type="number" class="quantity-input" value="${item.quantity}" 
                           onchange="updateCartItem(${item.product_id}, this.value, '${item.size || item.selected_size || ''}', '${item.color || item.selected_color || ''}')" min="1">
                    <button class="quantity-btn" onclick="updateCartItem(${item.product_id}, ${item.quantity + 1}, '${item.size || item.selected_size || ''}', '${item.color || item.selected_color || ''}')">+</button>
                    <button class="remove-btn" onclick="removeFromCart(${item.product_id}, '${item.size || item.selected_size || ''}', '${item.color || item.selected_color || ''}')">Remove</button>
                </div>
                <div class="item-total">Subtotal: ₦${(parseFloat(item.price) * item.quantity).toLocaleString()}</div>
            </div>
        </div>
        `;
    }).join('');
}

// Update cart total
function updateCartTotal(total) {
    const totalElement = document.getElementById('cart-total');
    if (totalElement) {
        totalElement.textContent = parseFloat(total).toLocaleString();
    }
}

// Update cart count in header
async function updateCartCount(count = null) {
    try {
        const cartCountElement = document.getElementById('cart-count');
        if (cartCountElement) {
            if (count !== null) {
                // Direct count update
                cartCountElement.textContent = count;
                console.log('Cart count updated directly:', count);
            } else {
                // Fetch count from API
                let url = 'api/cart.php?action=count';
                if (currentUser) {
                    url += `&user_id=${currentUser.id}`;
                } else {
                    url += `&session_id=${sessionStorage.getItem('cart_session')}`;
                }
                
                console.log('Fetching cart count from:', url);
                const response = await fetch(url);
                const result = await response.json();
                
                if (result.success) {
                    cartCountElement.textContent = result.count;
                    console.log('Cart count updated from API:', result.count);
                } else {
                    console.error('Failed to get cart count:', result.message);
                }
            }
        } else {
            console.warn('Cart count element not found');
        }
    } catch (error) {
        console.error('Error updating cart count:', error);
    }
}

// Force refresh cart count - useful for debugging
async function forceRefreshCartCount() {
    console.log('Force refreshing cart count...');
    console.log('Current user:', currentUser);
    console.log('Session ID:', sessionStorage.getItem('cart_session'));
    
    await updateCartCount();
}

// Open cart modal
function openCart() {
    loadCartItems();
    document.getElementById('cartModal').style.display = 'block';
}

// Close cart modal
function closeCart() {
    document.getElementById('cartModal').style.display = 'none';
}

// Open checkout modal
function checkout() {
    if (!currentUser) {
        closeCart();
        showNotification('Please sign in or create an account to checkout', 'info');
        showAuthModal();
        return;
    }
    
    // Redirect to checkout page instead of modal
    window.location.href = 'checkout.php';
}

// Close checkout modal
function closeCheckout() {
    document.getElementById('checkoutModal').style.display = 'none';
}

// Submit order
async function submitOrder() {
    if (!currentUser) {
        showNotification('Please sign in to place an order', 'error');
        return;
    }
    
    const orderData = {
        customer_name: currentUser.name,
        customer_email: currentUser.email,
        customer_phone: currentUser.phone,
        customer_address: currentUser.address,
        session_id: sessionStorage.getItem('cart_session')
    };

    try {
        const response = await fetch('api/checkout.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(orderData)
        });

        const result = await response.json();
        
        if (result.success) {
            showNotification('Order placed successfully! Order #' + result.order_number, 'success');
            closeCheckout();
            updateCartCount();
        } else {
            showNotification(result.message || 'Failed to place order', 'error');
        }
    } catch (error) {
        console.error('Error submitting order:', error);
        showNotification('Error placing order', 'error');
    }
}

// Show notification
function showNotification(message, type = 'info') {
    // Create notification element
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

// Authentication functions
function showAuthModal() {
    document.getElementById('authModal').style.display = 'block';
    showLoginForm();
}

function closeAuth() {
    document.getElementById('authModal').style.display = 'none';
}

function showLoginForm() {
    document.getElementById('loginForm').style.display = 'block';
    document.getElementById('registerForm').style.display = 'none';
    document.getElementById('authModalTitle').textContent = 'Welcome Back';
}

function showRegisterForm() {
    document.getElementById('loginForm').style.display = 'none';
    document.getElementById('registerForm').style.display = 'block';
    document.getElementById('authModalTitle').textContent = 'Create Account';
}

async function loginUser() {
    const email = document.getElementById('login_email').value;
    const password = document.getElementById('login_password').value;
    
    if (!email || !password) {
        showNotification('Please fill in all fields', 'error');
        return;
    }
    
    try {
        // Show loading state
        const loginBtn = document.querySelector('#loginForm .btn-auth');
        const originalText = loginBtn.innerHTML;
        loginBtn.innerHTML = '<ion-icon name="hourglass-outline"></ion-icon> Signing In...';
        loginBtn.disabled = true;
        
        // Store guest cart before login
        storeGuestCart();
        
        // Get current session ID for cart merging
        const sessionId = sessionStorage.getItem('cart_session');
        
        // Call authentication API
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'login',
                email: email,
                password: password,
                session_id: sessionId
            })
        });

        const result = await response.json();
        
        if (result.success) {
            currentUser = result.user;
            localStorage.setItem('user_data', JSON.stringify(result.user));
            
            // Check if cart was merged during login
            if (result.user.merged_cart_items) {
                const mergeResult = result.user.merged_cart_items;
                if (mergeResult.count > 0) {
                    showNotification(mergeResult.message, 'success');
                }
            }
            
            // Load user's cart (which now includes merged items)
            await loadUserCart();
            
            // Force update cart count after login
            await updateCartCount();
            
            updateUserInterface();
            closeAuth();
            showNotification('Welcome back! You are now signed in.', 'success');
        } else {
            showNotification(result.message || 'Login failed', 'error');
        }
        
    } catch (error) {
        console.error('Login error:', error);
        showNotification('Login failed. Please try again.', 'error');
    } finally {
        // Reset button state
        const loginBtn = document.querySelector('#loginForm .btn-auth');
        loginBtn.innerHTML = originalText;
        loginBtn.disabled = false;
    }
}

async function registerUser() {
    const name = document.getElementById('reg_name').value;
    const email = document.getElementById('reg_email').value;
    const phone = document.getElementById('reg_phone').value;
    const password = document.getElementById('reg_password').value;
    const address = document.getElementById('reg_address').value;
    
    if (!name || !email || !phone || !password || !address) {
        showNotification('Please fill in all fields', 'error');
        return;
    }
    
    try {
        // Show loading state
        const registerBtn = document.querySelector('#registerForm .btn-auth');
        const originalText = registerBtn.innerHTML;
        registerBtn.innerHTML = '<ion-icon name="hourglass-outline"></ion-icon> Creating Account...';
        registerBtn.disabled = true;
        
        // Store guest cart before registration
        storeGuestCart();
        
        // Get current session ID for cart merging
        const sessionId = sessionStorage.getItem('cart_session');
        
        // Call authentication API
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'register',
                name: name,
                email: email,
                phone: phone,
                password: password,
                address: address,
                session_id: sessionId
            })
        });

        const result = await response.json();
        
        if (result.success) {
            currentUser = result.user;
            localStorage.setItem('user_data', JSON.stringify(result.user));
            
            // Check if cart was merged during registration
            if (result.user.merged_cart_items) {
                const mergeResult = result.user.merged_cart_items;
                if (mergeResult.count > 0) {
                    showNotification(mergeResult.message, 'success');
                }
            }
            
            // Load user's cart (which now includes merged items)
            await loadUserCart();
            
            updateUserInterface();
            closeAuth();
            showNotification('Account created successfully! You are now signed in.', 'success');
        } else {
            showNotification(result.message || 'Registration failed', 'error');
        }
        
    } catch (error) {
        console.error('Registration error:', error);
        showNotification('Registration failed. Please try again.', 'error');
    } finally {
        // Reset button state
        const registerBtn = document.querySelector('#registerForm .btn-auth');
        registerBtn.innerHTML = originalText;
        registerBtn.disabled = false;
    }
}

function updateUserInterface() {
    const userMenu = document.querySelector('.user-menu');
    const signInBtn = userMenu?.querySelector('.header-action-label');
    const userDropdown = document.getElementById('userDropdown');
    
    if (currentUser && signInBtn) {
        // Update sign in button to show user name
        signInBtn.textContent = currentUser.name.split(' ')[0]; // Show first name
        
        // Change click handler to show dropdown instead of auth modal
        userMenu.onclick = function(event) {
            event.stopPropagation();
            toggleUserDropdown();
        };
        
        // Show dropdown
        if (userDropdown) {
            userDropdown.style.display = 'block';
        }
    } else if (signInBtn) {
        // Reset to sign in state
        signInBtn.textContent = 'Sign in';
        userMenu.onclick = showAuthModal;
        
        // Hide dropdown
        if (userDropdown) {
            userDropdown.style.display = 'none';
        }
    }
}

function toggleUserDropdown() {
    const dropdown = document.getElementById('userDropdown');
    if (dropdown) {
        dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    }
}

function loadCheckoutData() {
    if (currentUser) {
        const userDetails = document.getElementById('userDetails');
        userDetails.innerHTML = `
            <strong>${currentUser.name}</strong><br>
            ${currentUser.email}<br>
            ${currentUser.phone}<br>
            ${currentUser.address}
        `;
    }
}

function logout() {
    // Store current cart items before logout
    if (currentUser) {
        storeGuestCart();
    }
    
    currentUser = null;
    localStorage.removeItem('user_data');
    updateUserInterface();
    
    // Reload guest cart
    loadCartItems();
    
    showNotification('You have been signed out', 'info');
}

// Close modals when clicking outside
window.onclick = function(event) {
    const cartModal = document.getElementById('cartModal');
    const checkoutModal = document.getElementById('checkoutModal');
    const authModal = document.getElementById('authModal');
    const userDropdown = document.getElementById('userDropdown');
    
    if (event.target === cartModal) {
        closeCart();
    }
    
    if (event.target === checkoutModal) {
        closeCheckout();
    }
    
    if (event.target === authModal) {
        closeAuth();
    }
    
    // Close user dropdown when clicking outside
    if (userDropdown && !event.target.closest('.user-menu')) {
        userDropdown.style.display = 'none';
    }
}

// Initialize cart count on page load
document.addEventListener('DOMContentLoaded', function() {
    // Check if cart count element exists
    const cartCountElement = document.getElementById('cart-count');
    if (cartCountElement) {
        console.log('Cart count element found, initializing...');
        updateCartCount();
    } else {
        console.warn('Cart count element not found on page load');
        // Try again after a short delay
        setTimeout(() => {
            const retryElement = document.getElementById('cart-count');
            if (retryElement) {
                console.log('Cart count element found on retry, initializing...');
                updateCartCount();
            } else {
                console.error('Cart count element still not found after retry');
            }
        }, 1000);
    }
});