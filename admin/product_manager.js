// Product Manager JavaScript
let additionalImages = [];
let variants = [];
let variantCounter = 0;

document.addEventListener('DOMContentLoaded', function() {
    initializeCharacterCounter();
    initializeImageUploads();
    initializeExistingData();
});

// Character counter for description
function initializeCharacterCounter() {
    const description = document.getElementById('description');
    const charCount = document.getElementById('charCount');
    const charCounter = document.getElementById('charCounter');
    
    function updateCounter() {
        const count = description.value.length;
        charCount.textContent = count;
        
        charCounter.className = 'char-counter';
        if (count > 120) {
            charCounter.classList.add('warning');
        }
        if (count > 140) {
            charCounter.classList.add('danger');
        }
    }
    
    description.addEventListener('input', updateCounter);
    updateCounter(); // Initial count
}

// Initialize image upload functionality
function initializeImageUploads() {
    // Primary image upload
    const primaryUpload = document.getElementById('primaryImageUpload');
    primaryUpload.addEventListener('click', () => {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.onchange = (e) => uploadImage(e.target.files[0], 'primary');
        input.click();
    });
    
    // Additional images upload - use event delegation to ensure it works
    setupAdditionalImageUpload();
    
    // Drag and drop for primary image
    setupDragAndDrop(primaryUpload, (files) => {
        if (files.length > 0) {
            uploadImage(files[0], 'primary');
        }
    });
    
    // Drag and drop for additional images
    const additionalUpload = document.getElementById('additionalImagesUpload');
    setupDragAndDrop(additionalUpload, (files) => {
        Array.from(files).forEach(file => {
            if (additionalImages.length < 8) {
                uploadImage(file, 'additional');
            }
        });
    });
}

// Setup drag and drop functionality
function setupDragAndDrop(element, callback) {
    element.addEventListener('dragover', (e) => {
        e.preventDefault();
        element.classList.add('dragover');
    });
    
    element.addEventListener('dragleave', () => {
        element.classList.remove('dragover');
    });
    
    element.addEventListener('drop', (e) => {
        e.preventDefault();
        element.classList.remove('dragover');
        callback(e.dataTransfer.files);
    });
}

// Upload image
async function uploadImage(file, type) {
    return new Promise((resolve, reject) => {
        if (!file) {
            reject(new Error('No file provided'));
            return;
        }
        
        // Validate file
        if (!file.type.startsWith('image/')) {
            const error = 'Please select an image file';
            alert(error);
            reject(new Error(error));
            return;
        }
        
        if (file.size > 5 * 1024 * 1024) {
            const error = 'File size must be less than 5MB';
            alert(error);
            reject(new Error(error));
            return;
        }
        
        const formData = new FormData();
        formData.append('image', file);
        
        showUploadProgress(true);
        
        fetch('upload_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                console.log('Upload successful:', result.filename, 'Type:', type);
                if (type === 'primary') {
                    setPrimaryImage(result.filename);
                } else if (type === 'additional') {
                    console.log('Adding additional image:', result.filename);
                    addAdditionalImage(result.filename);
                } else if (type.startsWith('variant-')) {
                    const variantId = type.split('-')[1];
                    addVariantImage(variantId, result.filename);
                }
                resolve(result);
            } else {
                console.error('Upload failed:', result.message);
                alert('Upload failed: ' + result.message);
                reject(new Error(result.message));
            }
        })
        .catch(error => {
            console.error('Upload error:', error);
            alert('Upload error: ' + error.message);
            reject(error);
        })
        .finally(() => {
            showUploadProgress(false);
        });
    });
}

// Show/hide upload progress
function showUploadProgress(show) {
    // You can implement a loading indicator here
    console.log('Upload progress:', show ? 'Starting' : 'Complete');
}

// Set primary image
function setPrimaryImage(filename) {
    document.getElementById('primaryImagePath').value = filename;
    
    const preview = document.getElementById('primaryImagePreview');
    preview.innerHTML = `
        <div class="uploaded-image">
            <img src="../assets/images/${filename}" alt="Primary">
            <button type="button" class="remove-image" onclick="removePrimaryImage()">×</button>
        </div>
    `;
}

// Remove primary image
function removePrimaryImage() {
    document.getElementById('primaryImagePath').value = '';
    document.getElementById('primaryImagePreview').innerHTML = '';
}

// Add additional image
function addAdditionalImage(filename) {
    console.log('addAdditionalImage called with:', filename);
    console.log('Current additionalImages array:', additionalImages);
    
    if (additionalImages.length >= 8) {
        console.log('Maximum images reached, rejecting:', filename);
        alert('Maximum 8 additional images allowed');
        return;
    }
    
    // Check if image already exists
    if (additionalImages.includes(filename)) {
        console.log('Image already exists, rejecting:', filename);
        alert('This image has already been added');
        return;
    }
    
    console.log('Adding image to array:', filename);
    additionalImages.push(filename);
    console.log('Updated additionalImages array:', additionalImages);
    
    updateAdditionalImagesDisplay();
    updateAdditionalImagesData();
}

// Remove additional image
function removeAdditionalImage(filename) {
    additionalImages = additionalImages.filter(img => img !== filename);
    updateAdditionalImagesDisplay();
    updateAdditionalImagesData();
}

// Update additional images display
function updateAdditionalImagesDisplay() {
    console.log('updateAdditionalImagesDisplay called with images:', additionalImages);
    
    const preview = document.getElementById('additionalImagesPreview');
    const uploadArea = document.getElementById('additionalImagesUpload');
    
    if (!preview || !uploadArea) {
        console.error('Preview or upload area not found!');
        return;
    }
    
    // Show uploaded images
    preview.innerHTML = additionalImages.map(filename => `
        <div class="uploaded-image">
            <img src="../assets/images/${filename}" alt="Additional">
            <button type="button" class="remove-image" onclick="removeAdditionalImage('${filename}')">×</button>
        </div>
    `).join('');
    
    // Update upload area visibility and text
    if (additionalImages.length >= 8) {
        uploadArea.style.display = 'none';
        console.log('Upload area hidden - max images reached');
    } else {
        uploadArea.style.display = 'flex';
        const uploadText = uploadArea.querySelector('p');
        if (uploadText) {
            uploadText.textContent = `Click or drag to upload additional images (${additionalImages.length}/8)`;
        }
        console.log('Upload area visible - can add more images');
    }
}

// Update additional images data
function updateAdditionalImagesData() {
    document.getElementById('additionalImagesData').value = JSON.stringify(additionalImages);
}

// Setup additional image upload with event delegation
function setupAdditionalImageUpload() {
    // Use event delegation to ensure the click event works even after DOM updates
    document.addEventListener('click', (e) => {
        if (e.target.closest('#additionalImagesUpload')) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Additional images upload clicked, current count:', additionalImages.length);
            
            if (additionalImages.length >= 8) {
                alert('Maximum 8 additional images allowed');
                return;
            }
            
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.multiple = true;
            input.onchange = (e) => {
                console.log('Files selected:', e.target.files.length);
                const files = Array.from(e.target.files);
                console.log('Processing files:', files.map(f => f.name));
                
                // Upload files sequentially to avoid race conditions
                uploadFilesSequentially(files, 0);
            };
            input.click();
        }
    });
}

// Upload files sequentially to avoid race conditions
async function uploadFilesSequentially(files, index) {
    if (index >= files.length) {
        console.log('All files processed');
        return;
    }
    
    const file = files[index];
    console.log(`Uploading file ${index + 1}/${files.length}:`, file.name);
    
    if (additionalImages.length >= 8) {
        console.log('Maximum images reached, skipping remaining files');
        return;
    }
    
    try {
        await uploadImage(file, 'additional');
        // Wait a bit before processing the next file
        setTimeout(() => {
            uploadFilesSequentially(files, index + 1);
        }, 500);
    } catch (error) {
        console.error('Upload failed for file:', file.name, error);
        // Continue with next file even if this one failed
        setTimeout(() => {
            uploadFilesSequentially(files, index + 1);
        }, 500);
    }
}

// Add variant
function addVariant() {
    if (variants.length >= 8) {
        alert('Maximum 8 variants allowed per product');
        return;
    }
    
    const variantId = 'variant_' + (++variantCounter);
    const variant = {
        id: variantId,
        variant_display_name: '',
        name: '',
        value: '',
        price: '',
        original_price: '',
        stock: '',
        sku: '',
        status: 'active',
        images: []
    };
    
    variants.push(variant);
    renderVariant(variant);
    updateVariantsData();
}

// Render variant
function renderVariant(variant) {
    const container = document.getElementById('variantsContainer');
    
    const variantHtml = `
        <div class="variant-item" id="${variant.id}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Variant</h6>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeVariant('${variant.id}')">
                    <i class="fas fa-trash"></i> Remove
                </button>
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Variant Name *</label>
                        <input type="text" class="form-control" placeholder="e.g., Red T-Shirt" 
                               value="${variant.variant_display_name || ''}" onchange="updateVariant('${variant.id}', 'variant_display_name', this.value)" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Variant Type (e.g., Size, Color)</label>
                        <input type="text" class="form-control" placeholder="e.g., Size" 
                               value="${variant.name}" onchange="updateVariant('${variant.id}', 'name', this.value)">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Variant Value (e.g., Large, Red)</label>
                        <input type="text" class="form-control" placeholder="e.g., Large" 
                               value="${variant.value}" onchange="updateVariant('${variant.id}', 'value', this.value)">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Price (₦)</label>
                        <input type="number" step="0.01" class="form-control" 
                               value="${variant.price}" onchange="updateVariant('${variant.id}', 'price', this.value)">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Original Price (₦)</label>
                        <input type="number" step="0.01" class="form-control" 
                               value="${variant.original_price}" onchange="updateVariant('${variant.id}', 'original_price', this.value)">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Stock</label>
                        <input type="number" class="form-control" 
                               value="${variant.stock}" onchange="updateVariant('${variant.id}', 'stock', this.value)">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" onchange="updateVariant('${variant.id}', 'status', this.value)">
                            <option value="active" ${variant.status === 'active' ? 'selected' : ''}>Active</option>
                            <option value="inactive" ${variant.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Variant Images (Up to 8)</label>
                <div class="image-upload-area" onclick="uploadVariantImage('${variant.id}')">
                    <i class="fas fa-images fa-2x text-muted mb-2"></i>
                    <p>Click to upload variant images</p>
                    <small class="text-muted">Up to 8 images per variant</small>
                </div>
                <div class="variant-images" id="${variant.id}_images">
                    ${variant.images.map(img => `
                        <div class="uploaded-image">
                            <img src="../assets/images/${img}" alt="Variant">
                            <button type="button" class="remove-image" onclick="removeVariantImage('${variant.id}', '${img}')">×</button>
                        </div>
                    `).join('')}
                </div>
            </div>
        </div>
    `;
    
    if (container.querySelector('p.text-muted')) {
        container.innerHTML = '';
    }
    
    container.insertAdjacentHTML('beforeend', variantHtml);
}

// Update variant data
function updateVariant(variantId, field, value) {
    const variant = variants.find(v => v.id === variantId);
    if (variant) {
        variant[field] = value;
        updateVariantsData();
    }
}

// Remove variant
function removeVariant(variantId) {
    if (confirm('Are you sure you want to remove this variant?')) {
        variants = variants.filter(v => v.id !== variantId);
        document.getElementById(variantId).remove();
        updateVariantsData();
        
        if (variants.length === 0) {
            document.getElementById('variantsContainer').innerHTML = 
                '<p class="text-muted">No variants added yet. Variants allow customers to choose different options like size, color, etc.</p>';
        }
    }
}

// Upload variant image
function uploadVariantImage(variantId) {
    const variant = variants.find(v => v.id === variantId);
    if (!variant) return;
    
    if (variant.images.length >= 8) {
        alert('Maximum 8 images per variant');
        return;
    }
    
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.multiple = true;
    input.onchange = (e) => {
        Array.from(e.target.files).forEach(file => {
            if (variant.images.length < 8) {
                uploadImage(file, `variant-${variantId}`);
            }
        });
    };
    input.click();
}

// Add variant image
function addVariantImage(variantId, filename) {
    const variant = variants.find(v => v.id === variantId);
    if (variant && variant.images.length < 8) {
        variant.images.push(filename);
        updateVariantImagesDisplay(variantId);
        updateVariantsData();
    }
}

// Remove variant image
function removeVariantImage(variantId, filename) {
    const variant = variants.find(v => v.id === variantId);
    if (variant) {
        variant.images = variant.images.filter(img => img !== filename);
        updateVariantImagesDisplay(variantId);
        updateVariantsData();
    }
}

// Update variant images display
function updateVariantImagesDisplay(variantId) {
    const variant = variants.find(v => v.id === variantId);
    if (!variant) return;
    
    const container = document.getElementById(`${variantId}_images`);
    container.innerHTML = variant.images.map(img => `
        <div class="uploaded-image">
            <img src="../assets/images/${img}" alt="Variant">
            <button type="button" class="remove-image" onclick="removeVariantImage('${variantId}', '${img}')">×</button>
        </div>
    `).join('');
}

// Update variants data
function updateVariantsData() {
    document.getElementById('variantsData').value = JSON.stringify(variants);
}

// Initialize existing data (for edit mode)
function initializeExistingData() {
    // Initialize additional images from existing data
    const existingImages = document.querySelectorAll('#additionalImagesPreview .uploaded-image img');
    existingImages.forEach(img => {
        const src = img.src;
        const filename = src.substring(src.lastIndexOf('/') + 1);
        if (!additionalImages.includes(filename)) {
            additionalImages.push(filename);
        }
    });
    updateAdditionalImagesData();
}

// Form validation before submit
document.getElementById('productForm').addEventListener('submit', function(e) {
    const primaryImage = document.getElementById('primaryImagePath').value;
    if (!primaryImage) {
        e.preventDefault();
        alert('Primary image is required');
        return false;
    }
    
    const name = document.getElementById('name').value.trim();
    if (!name) {
        e.preventDefault();
        alert('Product name is required');
        return false;
    }
    
    const description = document.getElementById('description').value.trim();
    if (!description) {
        e.preventDefault();
        alert('Product description is required');
        return false;
    }
    
    if (description.length > 150) {
        e.preventDefault();
        alert('Description must be 150 characters or less');
        return false;
    }
    
    return true;
});
