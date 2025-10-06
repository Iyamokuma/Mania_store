// Product variants and image gallery functionality
let selectedVariants = {};

// Change main image in product card
function changeMainImage(thumbnailElement, imageSrc) {
    const productCard = thumbnailElement.closest('.product-card');
    const mainImage = productCard.querySelector('.main-product-image');
    
    // Update main image
    mainImage.src = imageSrc;
    
    // Update active thumbnail
    const thumbnails = productCard.querySelectorAll('.thumbnail');
    thumbnails.forEach(thumb => thumb.classList.remove('active'));
    thumbnailElement.classList.add('active');
}

// Select variant
function selectVariant(productId, variantButton) {
    const productCard = variantButton.closest('.product-card');
    const variantGroup = variantButton.closest('.variant-group');
    
    // Remove active class from other variants in the same group
    const groupButtons = variantGroup.querySelectorAll('.variant-btn');
    groupButtons.forEach(btn => btn.classList.remove('selected'));
    
    // Add active class to selected variant
    variantButton.classList.add('selected');
    
    // Store selected variant
    const variantId = variantButton.dataset.variantId;
    const variantPrice = parseFloat(variantButton.dataset.variantPrice);
    const variantOriginalPrice = variantButton.dataset.variantOriginalPrice ? parseFloat(variantButton.dataset.variantOriginalPrice) : null;
    const variantStock = parseInt(variantButton.dataset.variantStock);
    const variantImages = JSON.parse(variantButton.dataset.variantImages || '[]');
    
    selectedVariants[productId] = {
        id: variantId,
        price: variantPrice,
        originalPrice: variantOriginalPrice,
        stock: variantStock,
        images: variantImages
    };
    
    // Update price display
    updateProductPrice(productCard, variantPrice, variantOriginalPrice);
    
    // Update stock display
    updateStockDisplay(productCard, variantStock);
    
    // Update images if variant has images
    if (variantImages.length > 0) {
        updateProductImages(productCard, variantImages);
    }
    
    // Update add to cart button
    updateAddToCartButton(productCard, productId, variantId, variantStock);
}

// Update product price display
function updateProductPrice(productCard, price, originalPrice) {
    const currentPriceElement = productCard.querySelector('.current-price');
    const originalPriceElement = productCard.querySelector('.original-price');
    
    if (currentPriceElement) {
        currentPriceElement.textContent = `₦${price.toLocaleString()}`;
        currentPriceElement.setAttribute('value', price);
    }
    
    if (originalPriceElement) {
        if (originalPrice && originalPrice > price) {
            originalPriceElement.textContent = `₦${originalPrice.toLocaleString()}`;
            originalPriceElement.setAttribute('value', originalPrice);
            originalPriceElement.style.display = 'inline';
        } else {
            originalPriceElement.style.display = 'none';
        }
    }
}

// Update stock display
function updateStockDisplay(productCard, stock) {
    const stockElement = productCard.querySelector('.stock-count');
    if (stockElement) {
        stockElement.textContent = `${stock} in stock`;
        
        // Update stock status classes
        stockElement.classList.remove('low', 'out');
        if (stock === 0) {
            stockElement.classList.add('out');
            stockElement.textContent = 'Out of stock';
        } else if (stock <= 5) {
            stockElement.classList.add('low');
        }
    }
}

// Update product images for variant
function updateProductImages(productCard, variantImages) {
    const mainImage = productCard.querySelector('.main-product-image');
    const thumbnailsContainer = productCard.querySelector('.image-thumbnails');
    
    if (variantImages.length > 0) {
        // Update main image to first variant image
        mainImage.src = `./assets/images/${variantImages[0].image_path}`;
        
        // Update thumbnails
        if (thumbnailsContainer) {
            thumbnailsContainer.innerHTML = variantImages.map((img, index) => `
                <div class="thumbnail ${index === 0 ? 'active' : ''}" 
                     onclick="changeMainImage(this, './assets/images/${img.image_path}')">
                    <img src="./assets/images/${img.image_path}" alt="Variant ${index + 1}">
                </div>
            `).join('');
        }
    }
}

// Update add to cart button
function updateAddToCartButton(productCard, productId, variantId, stock) {
    const addToCartBtn = productCard.querySelector('.cart-btn');
    if (addToCartBtn) {
        if (stock > 0) {
            addToCartBtn.disabled = false;
            addToCartBtn.style.opacity = '1';
            addToCartBtn.onclick = () => addToCart(productId, variantId, 1);
        } else {
            addToCartBtn.disabled = true;
            addToCartBtn.style.opacity = '0.5';
            addToCartBtn.onclick = null;
        }
    }
}

// Enhanced add to cart function with variant support
async function addToCartWithVariant(productId, variantId = null, quantity = 1) {
    try {
        const response = await fetch('./api/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_id: productId,
                variant_id: variantId,
                quantity: quantity
            })
        });

        const result = await response.json();
        
        if (result.success) {
            updateCartCount();
            showNotification('Item added to cart!', 'success');
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        console.error('Error adding to cart:', error);
        showNotification('Error adding item to cart', 'error');
    }
}

// Override the original addToCart function
function addToCart(productId, variantId = null, quantity = 1) {
    // If no variant specified, check if one is selected
    if (!variantId && selectedVariants[productId]) {
        variantId = selectedVariants[productId].id;
    }
    
    addToCartWithVariant(productId, variantId, quantity);
}

// Open product modal for detailed view
function openProductModal(productId) {
    // This would open a detailed product modal
    // For now, we'll show an alert
    showNotification('Product modal coming soon!', 'info');
}

// Initialize variant states on page load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize stock display classes
    document.querySelectorAll('.stock-count').forEach(stockElement => {
        const stockText = stockElement.textContent;
        const stockNumber = parseInt(stockText);
        
        if (stockNumber === 0) {
            stockElement.classList.add('out');
        } else if (stockNumber <= 5) {
            stockElement.classList.add('low');
        }
    });
    
    // Initialize variant buttons based on stock
    document.querySelectorAll('.variant-btn').forEach(button => {
        const stock = parseInt(button.dataset.variantStock);
        if (stock === 0) {
            button.classList.add('out-of-stock');
            button.disabled = true;
        }
    });
});

// Enhanced notification function with better positioning
function showVariantNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `variant-notification variant-notification-${type}`;
    notification.textContent = message;
    
    notification.style.cssText = `
        position: fixed;
        top: 80px;
        right: 20px;
        padding: 12px 20px;
        border-radius: 25px;
        color: white;
        font-weight: 500;
        z-index: 10000;
        max-width: 300px;
        word-wrap: break-word;
        animation: slideInRight 0.3s ease-in;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    `;
    
    // Set background color based on type
    switch (type) {
        case 'success':
            notification.style.background = 'linear-gradient(135deg, #28a745, #20c997)';
            break;
        case 'error':
            notification.style.background = 'linear-gradient(135deg, #dc3545, #fd7e14)';
            break;
        case 'warning':
            notification.style.background = 'linear-gradient(135deg, #ffc107, #fd7e14)';
            notification.style.color = '#212529';
            break;
        default:
            notification.style.background = 'linear-gradient(135deg, #17a2b8, #667eea)';
    }
    
    // Add animation keyframes if not already added
    if (!document.getElementById('variant-notification-styles')) {
        const style = document.createElement('style');
        style.id = 'variant-notification-styles';
        style.textContent = `
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }
    
    document.body.appendChild(notification);
    
    // Remove notification after 4 seconds
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 4000);
}
