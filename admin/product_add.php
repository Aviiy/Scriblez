<?php
require_once '../config/config.php';

if (!isAdmin()) {
    redirect('admin/login.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name']);
    $description = sanitizeInput($_POST['description']);
    $price = (float)$_POST['price'];
    $discount_price = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
    $category_id = (int)$_POST['category_id'];
    $stock_quantity = (int)$_POST['stock_quantity'];
    $sizes = isset($_POST['sizes']) ? $_POST['sizes'] : [];
    $colors = isset($_POST['colors']) ? $_POST['colors'] : [];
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
    
    if (empty($sizes)) {
        $errors[] = 'Please select at least one size';
    }
    
    if (empty($colors)) {
        $errors[] = 'Please select at least one color';
    }
    
    // Check if category exists
    if ($category_id > 0) {
        $db = new Database();
        $db->query('SELECT id FROM categories WHERE id = :id AND status = "active"');
        $db->bind(':id', $category_id);
        if (!$db->single()) {
            $errors[] = 'Selected category does not exist';
        }
    }
    
    if (empty($errors)) {
        try {
            $db = new Database();
            $db->beginTransaction();
            
            // Insert product
            $db->query('INSERT INTO products (name, description, price, discount_price, category_id, stock_quantity, sizes, colors, featured, status) 
                       VALUES (:name, :description, :price, :discount_price, :category_id, :stock_quantity, :sizes, :colors, :featured, :status)');
            $db->bind(':name', $name);
            $db->bind(':description', $description);
            $db->bind(':price', $price);
            $db->bind(':discount_price', $discount_price);
            $db->bind(':category_id', $category_id);
            $db->bind(':stock_quantity', $stock_quantity);
            $db->bind(':sizes', json_encode($sizes));
            $db->bind(':colors', json_encode($colors));
            $db->bind(':featured', $featured);
            $db->bind(':status', $status);
            $db->execute();
            
            $product_id = $db->lastInsertId();
            
            // Handle image uploads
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
                                    // Insert image record
                                    $image_url = 'assets/images/products/' . $new_file_name;
                                    $is_primary = ($key === 0) ? 1 : 0; // First image is primary
                                    
                                    $db->query('INSERT INTO product_images (product_id, image_url, is_primary, alt_text) 
                                               VALUES (:product_id, :image_url, :is_primary, :alt_text)');
                                    $db->bind(':product_id', $product_id);
                                    $db->bind(':image_url', $image_url);
                                    $db->bind(':is_primary', $is_primary);
                                    $db->bind(':alt_text', $name . ' - Image ' . ($key + 1));
                                    $db->execute();
                                }
                            }
                        }
                    }
                }
            }
            
            $db->endTransaction();
            
            setFlashMessage('success', 'Product added successfully!');
            redirect('admin/products.php');
            
        } catch (Exception $e) {
            $db->cancelTransaction();
            $errors[] = 'Failed to add product. Please try again.';
        }
    }
    
    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

// Get categories for dropdown
$db = new Database();
$db->query('SELECT * FROM categories WHERE status = "active" ORDER BY name');
$categories = $db->resultset();

$pageTitle = 'Add Product - Admin Panel';
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Add New Product</h1>
        <a href="products.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Products
        </a>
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
                                   placeholder="Enter product name" value="<?php echo $_POST['name'] ?? ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea class="form-control" name="description" rows="4" required 
                                      placeholder="Enter detailed product description"><?php echo $_POST['description'] ?? ''; ?></textarea>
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

                <!-- Product Images -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Product Images</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Product Images</label>
                            <input type="file" class="form-control" name="images[]" multiple accept="image/*" id="imageInput">
                            <small class="text-muted">
                                Select multiple images. First image will be the primary image. 
                                Supported formats: JPG, PNG, GIF, WebP. Max size: 5MB per image.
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
                                       <?php echo (isset($_POST['featured'])) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="featured">
                                    Featured Product
                                </label>
                                <small class="form-text text-muted">Featured products appear on homepage</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SEO Preview -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">SEO Preview</h6>
                    </div>
                    <div class="card-body">
                        <div id="seoPreview">
                            <h6 class="text-primary mb-1" id="seoTitle">Product Name</h6>
                            <small class="text-success" id="seoUrl">scriblez.com/product/product-name</small>
                            <p class="text-muted small mb-0 mt-1" id="seoDescription">Product description will appear here...</p>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="card shadow">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="fas fa-save"></i> Add Product
                        </button>
                        
                        <a href="products.php" class="btn btn-secondary w-100">
                            <i class="fas fa-times"></i> Cancel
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
                            ${i === 0 ? '<span class="badge bg-primary">Primary</span>' : ''}
                        </div>
                    </div>
                `;
                
                preview.appendChild(col);
            };
            
            reader.readAsDataURL(file);
        }
    }
});

// SEO Preview functionality
function updateSEOPreview() {
    const name = document.querySelector('input[name="name"]').value || 'Product Name';
    const description = document.querySelector('textarea[name="description"]').value || 'Product description will appear here...';
    
    document.getElementById('seoTitle').textContent = name;
    document.getElementById('seoUrl').textContent = 'scriblez.com/product/' + name.toLowerCase().replace(/[^a-z0-9]+/g, '-');
    document.getElementById('seoDescription').textContent = description.substring(0, 160) + (description.length > 160 ? '...' : '');
}

document.querySelector('input[name="name"]').addEventListener('input', updateSEOPreview);
document.querySelector('textarea[name="description"]').addEventListener('input', updateSEOPreview);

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
</script>

<?php include 'includes/admin_footer.php'; ?>
