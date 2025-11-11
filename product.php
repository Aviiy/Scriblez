<?php
require_once 'config/config.php';

// Get product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    redirect('shop.php');
}

// Get product details
$db = new Database();
$db->query('SELECT p.*, c.name as category_name 
           FROM products p 
           LEFT JOIN categories c ON p.category_id = c.id
           WHERE p.id = :id AND p.status = "active"');
$db->bind(':id', $product_id);
$product = $db->single();

if (!$product) {
    redirect('shop.php');
}

// Get product images
$db->query('SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, id ASC');
$db->bind(':product_id', $product_id);
$product_images = $db->resultset();

// Get related products
$db->query('SELECT p.*, pi.image_url 
           FROM products p 
           LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
           WHERE p.category_id = :category_id AND p.id != :product_id AND p.status = "active"
           ORDER BY RAND() 
           LIMIT 4');
$db->bind(':category_id', $product->category_id);
$db->bind(':product_id', $product_id);
$related_products = $db->resultset();

// Parse JSON fields
$sizes = json_decode($product->sizes, true) ?: [];
$colors = json_decode($product->colors, true) ?: [];

$pageTitle = $product->name . ' - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="shop.php">Shop</a></li>
            <li class="breadcrumb-item"><a href="shop.php?category=<?php echo $product->category_id; ?>"><?php echo $product->category_name; ?></a></li>
            <li class="breadcrumb-item active"><?php echo $product->name; ?></li>
        </ol>
    </nav>
    
    <div class="row">
        <!-- Product Images -->
        <div class="col-lg-6 mb-4">
            <div class="product-gallery">
                <?php if (!empty($product_images)): ?>
                    <img src="<?php echo $product_images[0]->image_url; ?>" 
                         class="main-image img-fluid" 
                         alt="<?php echo $product->name; ?>">
                    
                    <?php if (count($product_images) > 1): ?>
                    <div class="thumbnail-images mt-3">
                        <?php foreach ($product_images as $index => $image): ?>
                        <img src="<?php echo $image->image_url; ?>" 
                             class="thumbnail img-fluid <?php echo $index === 0 ? 'active' : ''; ?>" 
                             alt="<?php echo $image->alt_text ?: $product->name; ?>">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <img src="assets/images/placeholder.jpg" class="main-image img-fluid" alt="<?php echo $product->name; ?>">
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Product Details -->
        <div class="col-lg-6">
            <h1 class="mb-3"><?php echo $product->name; ?></h1>
            <p class="text-muted mb-3"><?php echo $product->category_name; ?></p>
            
            <div class="price-section mb-4">
                <?php if ($product->discount_price): ?>
                    <h3 class="product-price text-accent d-inline"><?php echo formatPrice($product->discount_price); ?></h3>
                    <span class="product-original-price fs-5 ms-3"><?php echo formatPrice($product->price); ?></span>
                    <span class="badge bg-danger ms-2">
                        <?php echo round((($product->price - $product->discount_price) / $product->price) * 100); ?>% OFF
                    </span>
                <?php else: ?>
                    <h3 class="product-price text-accent"><?php echo formatPrice($product->price); ?></h3>
                <?php endif; ?>
            </div>
            
            <div class="product-description mb-4">
                <p><?php echo nl2br($product->description); ?></p>
            </div>
            
            <?php if (isLoggedIn()): ?>
            <form class="add-to-cart-form" method="POST" action="cart_handler.php">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo $product->id; ?>">
                
                <!-- Size Selection -->
                <?php if (!empty($sizes)): ?>
                <div class="size-options mb-3">
                    <label class="form-label fw-bold">Size:</label>
                    <div class="size-selection">
                        <?php foreach ($sizes as $size): ?>
                        <div class="size-option">
                            <input type="radio" name="size" value="<?php echo $size; ?>" id="size_<?php echo $size; ?>" required>
                            <label for="size_<?php echo $size; ?>"><?php echo $size; ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Color Selection -->
                <?php if (!empty($colors)): ?>
                <div class="color-options mb-3">
                    <label class="form-label fw-bold">Color:</label>
                    <div class="color-selection">
                        <?php foreach ($colors as $color): ?>
                        <div class="color-option">
                            <input type="radio" name="color" value="<?php echo $color; ?>" id="color_<?php echo $color; ?>" required>
                            <label for="color_<?php echo $color; ?>"><?php echo $color; ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Quantity -->
                <div class="quantity-section mb-4">
                    <label class="form-label fw-bold">Quantity:</label>
                    <div class="quantity-controls">
                        <button type="button" class="btn btn-outline-secondary">-</button>
                        <input type="number" name="quantity" value="1" min="1" max="10" class="form-control quantity-input">
                        <button type="button" class="btn btn-outline-secondary">+</button>
                    </div>
                </div>
                
                <!-- Stock Status -->
                <div class="stock-status mb-3">
                    <?php if ($product->stock_quantity > 0): ?>
                        <span class="text-success">
                            <i class="fas fa-check-circle"></i> In Stock (<?php echo $product->stock_quantity; ?> available)
                        </span>
                    <?php else: ?>
                        <span class="text-danger">
                            <i class="fas fa-times-circle"></i> Out of Stock
                        </span>
                    <?php endif; ?>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <?php if ($product->stock_quantity > 0): ?>
                        <button type="submit" class="btn btn-dark btn-lg me-3">
                            <i class="fas fa-shopping-cart"></i> Add to Cart
                        </button>
                    <?php endif; ?>
                    
                    <button type="button" class="btn btn-outline-dark btn-lg" onclick="addToWishlist(<?php echo $product->id; ?>)">
                        <i class="fas fa-heart"></i> Add to Wishlist
                    </button>
                </div>
            </form>
            <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> 
                Please <a href="auth/login.php?redirect=product.php?id=<?php echo $product->id; ?>">login</a> to add items to cart.
            </div>
            <?php endif; ?>
            
            <!-- Product Features -->
            <div class="product-features mt-4">
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-shipping-fast text-accent me-2"></i> Free shipping on orders above ₹1999</li>
                    <li class="mb-2"><i class="fas fa-undo-alt text-accent me-2"></i> 30-day return policy</li>
                    <li class="mb-2"><i class="fas fa-award text-accent me-2"></i> Premium quality materials</li>
                    <li class="mb-2"><i class="fas fa-headset text-accent me-2"></i> 24/7 customer support</li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Product Details Tabs -->
    <div class="row mt-5">
        <div class="col-12">
            <ul class="nav nav-tabs" id="productTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="description-tab" data-bs-toggle="tab" data-bs-target="#description" type="button">
                        Description
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="size-guide-tab" data-bs-toggle="tab" data-bs-target="#size-guide" type="button">
                        Size Guide
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="care-tab" data-bs-toggle="tab" data-bs-target="#care" type="button">
                        Care Instructions
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="productTabsContent">
                <div class="tab-pane fade show active" id="description" role="tabpanel">
                    <div class="p-4">
                        <p><?php echo nl2br($product->description); ?></p>
                        <h6>Features:</h6>
                        <ul>
                            <li>Premium quality cotton blend</li>
                            <li>Comfortable and durable</li>
                            <li>Machine washable</li>
                            <li>Pre-shrunk fabric</li>
                            <li>Reinforced stitching</li>
                        </ul>
                    </div>
                </div>
                
                <div class="tab-pane fade" id="size-guide" role="tabpanel">
                    <div class="p-4">
                        <h6>Size Chart:</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Size</th>
                                        <th>Chest (inches)</th>
                                        <th>Length (inches)</th>
                                        <th>Shoulder (inches)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td>S</td><td>36-38</td><td>26</td><td>17</td></tr>
                                    <tr><td>M</td><td>38-40</td><td>27</td><td>18</td></tr>
                                    <tr><td>L</td><td>40-42</td><td>28</td><td>19</td></tr>
                                    <tr><td>XL</td><td>42-44</td><td>29</td><td>20</td></tr>
                                    <tr><td>XXL</td><td>44-46</td><td>30</td><td>21</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="tab-pane fade" id="care" role="tabpanel">
                    <div class="p-4">
                        <h6>Care Instructions:</h6>
                        <ul>
                            <li>Machine wash cold with like colors</li>
                            <li>Use mild detergent</li>
                            <li>Do not bleach</li>
                            <li>Tumble dry low heat</li>
                            <li>Iron on low temperature if needed</li>
                            <li>Do not dry clean</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
    <div class="row mt-5">
        <div class="col-12">
            <h3 class="mb-4">Related Products</h3>
            <div class="row">
                <?php foreach ($related_products as $related): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card product-card">
                        <img src="<?php echo $related->image_url ?: 'assets/images/placeholder.jpg'; ?>" 
                             class="card-img-top" alt="<?php echo $related->name; ?>">
                        
                        <div class="product-overlay">
                            <a href="product.php?id=<?php echo $related->id; ?>" class="btn btn-light btn-sm">View Details</a>
                        </div>
                        
                        <div class="card-body">
                            <h6 class="product-title"><?php echo $related->name; ?></h6>
                            <div class="price-section">
                                <?php if ($related->discount_price): ?>
                                    <span class="product-price"><?php echo formatPrice($related->discount_price); ?></span>
                                    <span class="product-original-price ms-2"><?php echo formatPrice($related->price); ?></span>
                                <?php else: ?>
                                    <span class="product-price"><?php echo formatPrice($related->price); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
