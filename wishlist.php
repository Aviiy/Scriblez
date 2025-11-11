<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    redirect('auth/login.php?redirect=wishlist.php');
}

// Get wishlist items
$db = new Database();
$db->query('SELECT w.*, p.name, p.price, p.discount_price, pi.image_url, c.name as category_name
           FROM wishlist w
           JOIN products p ON w.product_id = p.id
           LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
           LEFT JOIN categories c ON p.category_id = c.id
           WHERE w.user_id = :user_id AND p.status = "active"
           ORDER BY w.created_at DESC');
$db->bind(':user_id', $_SESSION['user_id']);
$wishlist_items = $db->resultset();

$pageTitle = 'My Wishlist - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-lg-3">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-user-circle fa-4x text-muted mb-3"></i>
                    <h5><?php echo $_SESSION['user_name']; ?></h5>
                    <p class="text-muted"><?php echo $_SESSION['user_email']; ?></p>
                </div>
            </div>
            
            <div class="list-group mt-3">
                <a href="profile.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-user me-2"></i> Profile
                </a>
                <a href="orders.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-shopping-bag me-2"></i> My Orders
                </a>
                <a href="wishlist.php" class="list-group-item list-group-item-action active">
                    <i class="fas fa-heart me-2"></i> Wishlist
                </a>
                <a href="auth/logout.php" class="list-group-item list-group-item-action text-danger">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </div>
        </div>
        
        <div class="col-lg-9">
            <h2 class="mb-4">My Wishlist</h2>
            
            <?php if (empty($wishlist_items)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                    <h4>Your wishlist is empty</h4>
                    <p class="text-muted mb-4">Save your favorite items for later</p>
                    <a href="shop.php" class="btn btn-dark">Browse Products</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($wishlist_items as $item): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card product-card">
                            <img src="<?php echo $item->image_url ?: 'assets/images/placeholder.jpg'; ?>" 
                                 class="card-img-top" alt="<?php echo $item->name; ?>">
                            
                            <div class="product-overlay">
                                <a href="product.php?id=<?php echo $item->product_id; ?>" class="btn btn-light btn-sm">View Details</a>
                                <button class="btn btn-outline-light btn-sm" onclick="removeFromWishlist(<?php echo $item->id; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            
                            <div class="card-body">
                                <h5 class="product-title"><?php echo $item->name; ?></h5>
                                <p class="text-muted mb-2"><?php echo $item->category_name; ?></p>
                                <div class="price-section mb-3">
                                    <?php if ($item->discount_price): ?>
                                        <span class="product-price"><?php echo formatPrice($item->discount_price); ?></span>
                                        <span class="product-original-price ms-2"><?php echo formatPrice($item->price); ?></span>
                                    <?php else: ?>
                                        <span class="product-price"><?php echo formatPrice($item->price); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <a href="product.php?id=<?php echo $item->product_id; ?>" class="btn btn-dark btn-sm">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </a>
                                    <button class="btn btn-outline-danger btn-sm" onclick="removeFromWishlist(<?php echo $item->id; ?>)">
                                        <i class="fas fa-heart-broken"></i> Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function removeFromWishlist(wishlistId) {
    if (confirm('Remove this item from your wishlist?')) {
        fetch('wishlist_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=remove&wishlist_id=${wishlistId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error removing item from wishlist');
            }
        });
    }
}
</script>

<?php include 'includes/footer.php'; ?>
