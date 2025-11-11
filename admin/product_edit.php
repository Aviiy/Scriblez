<?php
require_once '../config/config.php';

if (!isAdmin()) {
    redirect('admin/login.php');
}

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    setFlashMessage('error', 'Invalid product ID');
    redirect('admin/products.php');
}

$db = new Database();

// Get product details
$db->query('SELECT * FROM products WHERE id = :id');
$db->bind(':id', $product_id);
$product = $db->single();

if (!$product) {
    setFlashMessage('error', 'Product not found');
    redirect('admin/products.php');
}

// Get product images
$db->query('SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, id ASC');
$db->bind(':product_id', $product_id);
$product_images = $db->resultset();

// Parse JSON fields
$sizes = json_decode($product->sizes, true) ?: [];
$colors = json_decode($product->colors, true) ?: [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name']);
    $description = sanitizeInput($_POST['description']);
    $price = (float)$_POST['price'];
    $discount_price = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
    $category_id = (int)$_POST['category_id'];
    $stock_quantity = (int)$_POST['stock_quantity'];
    $new_sizes = isset($_POST['sizes']) ? $_POST['sizes'] : [];
    $new_colors = isset($_POST['colors']) ? $_POST['colors'] : [];
    $featured = isset($_POST['featured']) ? 1 : 0;
    $status = $_POST['status'];
    
    $errors = [];
    
    // Validation
    if (empty($name)) {
        $errors[] = 'Product name is required';
    }
    
    if (empty($description)) {
        $errors[] = 'Product description is required';
    }
    
    if ($price <= 0) {
        $errors[] = 'Price must be greater than 0';
    }
    
    if ($discount_price && $discount_price >= $price) {
        $errors[] = 'Discount price must be less than regular price';
    }
    
    if ($category_id <= 0) {
        $errors[] = 'Please select a category';
    }
    
    if ($stock_quantity < 0) {
        $errors[] = 'Stock quantity cannot be negative';
    }
    
    if (empty($new_sizes)) {
        $errors[] = 'Please select at least one size';
    }
    
    if (empty($new_colors)) {
        $errors[] = 'Please select at least one color';
    }
    
    // Check if category exists
    if ($category_id > 0) {
        $db->query('SELECT id FROM categories WHERE id = :id AND status = "active"');
        $db->bind(':id', $category_id);
        if (!$db->single()) {
            $errors[] = 'Selected category does not exist';
        }
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Update product
            $db->query('UPDATE products SET 
                       name = :name, 
                       description = :description, 
                       price = :price, 
                       discount_price = :discount_price, 
                       category_id = :category_id, 
                       stock_quantity = :stock_quantity, 
                       sizes = :sizes, 
                       colors = :colors, 
                       featured = :featured, 
                       status = :status,
                       updated_at = CURRENT_TIMESTAMP
                       WHERE id = :id');
            $db->bind(':name', $name);
            $db->bind(':description', $description);
            $db->bind(':price', $price);
            $db->bind(':discount_price', $discount_price);
            $db->bind(':category_id', $category_id);
            $db->bind(':stock_quantity', $stock_quantity);
            $db->bind(':sizes', json_encode($new_sizes));
            $db->bind(':colors', json_encode($new_colors));
            $db->bind(':featured', $featured);
            $db->bind(':status', $status);
            $db->bind(':id', $product_id);
            $db->execute();
            
            // Handle image deletions
            if (isset($_POST['delete_images'])) {
                foreach ($_POST['delete_images'] as $image_id) {
                    $image_id = (int)$image_id;
                    
                    // Get image path before deletion
                    $db->query('SELECT image_url FROM product_images WHERE id = :id AND product_id = :product_id');
                    $db->bind(':id', $image_id);
                    $db->bind(':product_id', $product_id);
                    $image = $db->single();
                    
                    if ($image) {
                        // Delete file
                        $file_path = '../' . $image->image_url;
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                        
                        // Delete database record
                        $db->query('DELETE FROM product_images WHERE id = :id');
                        $db->bind(':id', $image_id);
                        $db->execute();
                    }
                }
            }
            
            // Handle new image uploads
            if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                $upload_dir = '../assets/images/products/';
                
                // Create directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    if (!empty($tmp_name)) {
                        $file_name = $_FILES['images']['name'][$key];
                        $file_size = $_FILES['images']['size'][$key];
                        $file_type = $_FILES['images']['type'][$key];
                        $file_error = $_FILES['images']['error'][$key];
                        
                        if ($file_error === UPLOAD_ERR_OK) {
                            if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
                                $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
                                $new_file_name = 'product_' . $product_id . '_' . time() . '_' . $key . '.' . $file_extension;
                                $upload_path = $upload_dir . $new_file_name;
                                
                                if (move_uploaded_file($tmp_name, $upload_path)) {
                                    // Check if this should be primary (if no primary image exists)
                                    $db->query('SELECT COUNT(*) as count FROM product_images WHERE product_id = :product_id AND is_primary = 1');
                                    $db->bind(':product_id', $product_id);
                                    $primary_count = $db->single()->count;
                                    
                                    $is_primary = ($primary_count == 0 && $key == 0) ? 1 : 0;
                                    
                                    // Insert image record
                                    $image_url = 'assets/images/products/' . $new_file_name;
                                    
                                    $db->query('INSERT INTO product_images (product_id, image_url, is_primary, alt_text) 
                                               VALUES (:product_id, :image_url, :is_primary, :alt_text)');
                                    $db->bind(':product_id', $product_id);
                                    $db->bind(':image_url', $image_url);
                                    $db->bind(':is_primary', $is_primary);
                                    $db->bind(':alt_text', $name . ' - Image');
                                    $db->execute();
                                }
                            }
                        }
                    }
                }
            }
            
            // Handle primary image change
            if (isset($_POST['primary_image']) && !empty($_POST['primary_image'])) {
                $new_primary_id = (int)$_POST['primary_image'];
                
                // Remove primary from all images
                $db->query('UPDATE product_images SET is_primary = 0 WHERE product_id = :product_id');
                $db->bind(':product_id', $product_id);
                $db->execute();
                
                // Set new primary
                $db->query('UPDATE product_images SET is_primary = 1 WHERE id = :id AND product_id = :product_id');
                $db->bind(':id', $new_primary_id);
                $db->bind(':product_id', $product_id);
                $db->execute();
            }
            
            $db->endTransaction();
            
            setFlashMessage('success', 'Product updated successfully!');
            redirect('admin/product_edit.php?id=' . $product_id);
            
        } catch (Exception $e) {
            $db->cancelTransaction();
            $errors[] = 'Failed to update product. Please try again.';
        }
    }
    
    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
} else {
    // Pre-populate form with existing data
    $_POST['name'] = $product->name;
    $_POST['description'] = $product->description;
    $_POST['price'] = $product->price;
    $_POST['discount_price'] = $product->discount_price;
    $_POST['category_id'] = $product->category_id;
    $_POST['stock_quantity'] = $product->stock_quantity;
    $_POST['sizes'] = $sizes;
    $_POST['colors'] = $colors;
    $_POST['featured'] = $product->featured;
    $_POST['status'] = $product->status;
}

// Get categories for dropdown
$db->query('SELECT * FROM categories WHERE status = "active" ORDER BY name');
$categories = $db->resultset();

$pageTitle = 'Edit Product - Admin Panel';
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Product: <?php echo htmlspecialchars($product->name); ?></h1>
        <div>
            <a href="../product.php?id=<?php echo $product_id; ?>" class="btn btn-info me-2" target="_blank">
                <i class="fas fa-eye"></i> View Product
            </a>
            <a href="products.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Products
            </a>
        </div>
    </div>

    <?php 
    $flash = getFlashMessage();
    if ($flash): 
    ?>
        <div class="alert alert-<?php echo $flash['type'] == 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show">
            <?php echo $flash['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="row">
            <div class="col-lg-8">
                <!-- Basic Information -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Basic Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Product Name *</label>
                            <input type="text" class="form-control" name="name" required 
                                   placeholder="Enter product name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea class="form-control" name="description" rows="4" required 
                                      placeholder="Enter detailed product description"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category *</label>
                                <select class="form-select" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category->id; ?>" 
                                            <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category->id) ? 'selected' : ''; ?>>
                                        <?php echo $category->name; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Stock Quantity *</label>
                                <input type="number" class="form-control" name="stock_quantity" min="0" required 
                                       placeholder="0" value="<?php echo $_POST['stock_quantity'] ?? ''; ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pricing -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Pricing</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Regular Price (₹) *</label>
                                <input type="number" class="form-control" name="price" step="0.01" min="0" required 
                                       placeholder="0.00" value="<?php echo $_POST['price'] ?? ''; ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Discount Price (₹)</label>
                                <input type="number" class="form-control" name="discount_price" step="0.01" min="0" 
                                       placeholder="0.00 (Optional)" value="<?php echo $_POST['discount_price'] ?? ''; ?>">
                                <small class="text-muted">Leave empty if no discount</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Product Variants -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Product Variants</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Available Sizes *</label>
                                <div class="size-checkboxes">
                                    <?php 
                                    $available_sizes = ['S', 'M', 'L', 'XL', 'XXL'];
                                    $selected_sizes = $_POST['sizes'] ?? [];
                                    ?>
                                    <?php foreach ($available_sizes as $size): ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" name="sizes[]" 
                                               value="<?php echo $size; ?>" id="size_<?php echo $size; ?>"
                                               <?php echo in_array($size, $selected_sizes) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="size_<?php echo $size; ?>">
                                            <?php echo $size; ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Available Colors *</label>
                                <div class="color-checkboxes">
                                    <?php 
                                    $available_colors = ['Black', 'White', 'Grey', 'Navy', 'Red', 'Blue', 'Green'];
                                    $selected_colors = $_POST['colors'] ?? [];
                                    ?>
                                    <?php foreach ($available_colors as $color): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="colors[]" 
                                               value="<?php echo $color; ?>" id="color_<?php echo strtolower($color); ?>"
                                               <?php echo in_array($color, $selected_colors) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="color_<?php echo strtolower($color); ?>">
                                            <?php echo $color; ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Images -->
                <?php if (!empty($product_images)): ?>
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Current Images</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($product_images as $image): ?>
                            <div class="col-md-3 mb-3">
                                <div class="card">
                                    <img src="../<?php echo $image->image_url; ?>" class="card-img-top" 
                                         style="height: 150px; object-fit: cover;" alt="Product Image">
                                    <div class="card-body p-2">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="primary_image" 
                                                   value="<?php echo $image->id; ?>" id="primary_<?php echo $image->id; ?>"
                                                   <?php echo $image->is_primary ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="primary_<?php echo $image->id; ?>">
                                                <small>Primary</small>
                                            </label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="delete_images[]" 
                                                   value="<?php echo $image->id; ?>" id="delete_<?php echo $image->id; ?>">
                                            <label class="form-check-label text-danger" for="delete_<?php echo $image->id; ?>">
                                                <small>Delete</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Add New Images -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Add New Images</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Upload New Images</label>
                            <input type="file" class="form-control" name="images[]" multiple accept="image/*" id="imageInput">
                            <small class="text-muted">
                                Select multiple images. Supported formats: JPG, PNG, GIF, WebP. Max size: 5MB per image.
                            </small>
                        </div>
                        
                        <div id="imagePreview" class="row"></div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <!-- Product Settings -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Product Settings</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active" <?php echo (isset($_POST['status']) && $_POST['status'] == 'active') ? 'selected' : ''; ?>>
                                    Active
                                </option>
                                <option value="inactive" <?php echo (isset($_POST['status']) && $_POST['status'] == 'inactive') ? 'selected' : ''; ?>>
                                    Inactive
                                </option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="featured" id="featured" 
                                       <?php echo (isset($_POST['featured']) && $_POST['featured']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="featured">
                                    Featured Product
                                </label>
                                <small class="form-text text-muted">Featured products appear on homepage</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Product Info -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Product Info</h6>
                    </div>
                    <div class="card-body">
                        <p><strong>Product ID:</strong> <?php echo $product->id; ?></p>
                        <p><strong>Created:</strong> <?php echo date('M j, Y', strtotime($product->created_at)); ?></p>
                        <p><strong>Last Updated:</strong> <?php echo date('M j, Y g:i A', strtotime($product->updated_at)); ?></p>
                        <p><strong>Current Images:</strong> <?php echo count($product_images); ?></p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="card shadow">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="fas fa-save"></i> Update Product
                        </button>
                        
                        <a href="../product.php?id=<?php echo $product_id; ?>" class="btn btn-info w-100 mb-2" target="_blank">
                            <i class="fas fa-eye"></i> View Product
                        </a>
                        
                        <a href="products.php" class="btn btn-secondary w-100">
                            <i class="fas fa-arrow-left"></i> Back to Products
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// Image preview functionality
document.getElementById('imageInput').addEventListener('change', function(e) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    
    const files = e.target.files;
    
    for (let i = 0; i < files.length; i++) {
        const file = files[i];
        
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                const col = document.createElement('div');
                col.className = 'col-md-3 mb-3';
                
                col.innerHTML = `
                    <div class="card">
                        <img src="${e.target.result}" class="card-img-top" style="height: 150px; object-fit: cover;">
                        <div class="card-body p-2">
                            <small class="text-muted">${file.name}</small>
                        </div>
                    </div>
                `;
                
                preview.appendChild(col);
            };
            
            reader.readAsDataURL(file);
        }
    }
});

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const sizes = document.querySelectorAll('input[name="sizes[]"]:checked');
    const colors = document.querySelectorAll('input[name="colors[]"]:checked');
    
    if (sizes.length === 0) {
        e.preventDefault();
        alert('Please select at least one size');
        return false;
    }
    
    if (colors.length === 0) {
        e.preventDefault();
        alert('Please select at least one color');
        return false;
    }
    
    const price = parseFloat(document.querySelector('input[name="price"]').value);
    const discountPrice = parseFloat(document.querySelector('input[name="discount_price"]').value);
    
    if (discountPrice && discountPrice >= price) {
        e.preventDefault();
        alert('Discount price must be less than regular price');
        return false;
    }
});

// Confirm image deletion
document.addEventListener('change', function(e) {
    if (e.target.type === 'checkbox' && e.target.name === 'delete_images[]') {
        if (e.target.checked) {
            if (!confirm('Are you sure you want to delete this image? This action cannot be undone.')) {
                e.target.checked = false;
            }
        }
    }
});
</script>

<?php include 'includes/admin_footer.php'; ?>
