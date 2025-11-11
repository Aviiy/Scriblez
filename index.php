<?php
require_once 'config/config.php';

// Get featured products
$db = new Database();
$db->query('SELECT p.*, pi.image_url, c.name as category_name 
           FROM products p 
           LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
           LEFT JOIN categories c ON p.category_id = c.id
           WHERE p.featured = 1 AND p.status = "active" 
           ORDER BY p.created_at DESC 
           LIMIT 6');
$featured_products = $db->resultset();

// Get categories
$db->query('SELECT * FROM categories WHERE status = "active" ORDER BY name');
$categories = $db->resultset();

$pageTitle = SITE_NAME . ' - ' . SITE_TAGLINE;
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-content">
                    <h1 class="hero-title">SCRIBLEZ</h1>
                    <p class="hero-subtitle">Wear Your Story</p>
                    <p class="lead mb-4">Premium streetwear clothing for the modern generation. Express yourself through our unique designs and high-quality materials.</p>
                    <div class="hero-buttons">
                        <a href="shop.php" class="btn btn-light btn-lg me-3">Shop Now</a>
                        <a href="#featured" class="btn btn-outline-light btn-lg">View Collection</a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image text-center">
                    <img src="assets/images/hero-model.jpg" alt="Scriblez Hero" class="img-fluid" style="max-height: 500px;">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="section-padding">
    <div class="container">
        <h2 class="section-title">Shop by Category</h2>
        <div class="row">
            <?php foreach ($categories as $category): ?>
            <div class="col-md-4 mb-4">
                <div class="card category-card">
                    <img src="assets/images/categories/<?php echo strtolower(str_replace(' ', '-', $category->name)); ?>.jpg" 
                         class="card-img-top" alt="<?php echo $category->name; ?>" style="height: 300px; object-fit: cover;">
                    <div class="card-body text-center">
                        <h5 class="card-title"><?php echo $category->name; ?></h5>
                        <p class="card-text text-muted"><?php echo $category->description; ?></p>
                        <a href="shop.php?category=<?php echo $category->id; ?>" class="btn btn-dark">Shop <?php echo $category->name; ?></a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section id="featured" class="section-padding bg-light">
    <div class="container">
        <h2 class="section-title">Featured Products</h2>
        <p class="section-subtitle">Discover our most popular items</p>
        
        <div class="row">
            <?php foreach ($featured_products as $product): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card product-card">
                    <img src="<?php echo $product->image_url ?: 'assets/images/placeholder.jpg'; ?>" 
                         class="card-img-top" alt="<?php echo $product->name; ?>">
                    
                    <div class="product-overlay">
                        <a href="product.php?id=<?php echo $product->id; ?>" class="btn btn-light btn-sm">View Details</a>
                        <?php if (isLoggedIn()): ?>
                        <button class="btn btn-outline-light btn-sm" onclick="addToWishlist(<?php echo $product->id; ?>)">
                            <i class="fas fa-heart"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card-body">
                        <h5 class="product-title"><?php echo $product->name; ?></h5>
                        <p class="text-muted mb-2"><?php echo $product->category_name; ?></p>
                        <div class="price-section">
                            <?php if ($product->discount_price): ?>
                                <span class="product-price"><?php echo formatPrice($product->discount_price); ?></span>
                                <span class="product-original-price ms-2"><?php echo formatPrice($product->price); ?></span>
                            <?php else: ?>
                                <span class="product-price"><?php echo formatPrice($product->price); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="shop.php" class="btn btn-dark btn-lg">View All Products</a>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="section-padding">
    <div class="container">
        <div class="row">
            <div class="col-md-3 text-center mb-4">
                <div class="feature-item">
                    <i class="fas fa-shipping-fast fa-3x text-accent mb-3"></i>
                    <h5>Free Shipping</h5>
                    <p class="text-muted">Free shipping on orders above ₹1999</p>
                </div>
            </div>
            <div class="col-md-3 text-center mb-4">
                <div class="feature-item">
                    <i class="fas fa-undo-alt fa-3x text-accent mb-3"></i>
                    <h5>Easy Returns</h5>
                    <p class="text-muted">30-day return policy for all products</p>
                </div>
            </div>
            <div class="col-md-3 text-center mb-4">
                <div class="feature-item">
                    <i class="fas fa-award fa-3x text-accent mb-3"></i>
                    <h5>Premium Quality</h5>
                    <p class="text-muted">High-quality materials and craftsmanship</p>
                </div>
            </div>
            <div class="col-md-3 text-center mb-4">
                <div class="feature-item">
                    <i class="fas fa-headset fa-3x text-accent mb-3"></i>
                    <h5>24/7 Support</h5>
                    <p class="text-muted">Customer support available round the clock</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="section-padding bg-dark text-light">
    <div class="container">
        <h2 class="section-title text-light">What Our Customers Say</h2>
        
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="testimonial text-center">
                    <div class="stars mb-3">
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                    </div>
                    <p class="mb-3">"Amazing quality and perfect fit! The hoodie is so comfortable and the design is exactly what I was looking for."</p>
                    <h6>- Arjun Sharma</h6>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="testimonial text-center">
                    <div class="stars mb-3">
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                    </div>
                    <p class="mb-3">"Fast delivery and excellent customer service. The oversized fit is perfect and the material feels premium."</p>
                    <h6>- Priya Patel</h6>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="testimonial text-center">
                    <div class="stars mb-3">
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                        <i class="fas fa-star text-accent"></i>
                    </div>
                    <p class="mb-3">"Love the streetwear collection! The designs are unique and the quality is top-notch. Highly recommended!"</p>
                    <h6>- Rahul Singh</h6>
                </div>
            </div>
        </div>
    </div>
</section>

<?php 
$flash = getFlashMessage();
if ($flash): 
?>
<div class="alert alert-<?php echo $flash['type'] == 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show position-fixed" 
     style="top: 100px; right: 20px; z-index: 9999; min-width: 300px;">
    <?php echo $flash['message']; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
