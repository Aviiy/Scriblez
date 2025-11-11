<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    redirect('auth/login.php?redirect=cart.php');
}

// Get cart items
$db = new Database();
$db->query('SELECT c.*, p.name, p.price, p.discount_price, pi.image_url, cat.name as category_name
           FROM cart c
           JOIN products p ON c.product_id = p.id
           LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
           LEFT JOIN categories cat ON p.category_id = cat.id
           WHERE c.user_id = :user_id
           ORDER BY c.created_at DESC');
$db->bind(':user_id', $_SESSION['user_id']);
$cart_items = $db->resultset();

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item->discount_price ?: $item->price;
    $subtotal += $price * $item->quantity;
}

$shipping = $subtotal >= 1999 ? 0 : 99;
$total = $subtotal + $shipping;

$pageTitle = 'Shopping Cart - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <h2 class="mb-4">Shopping Cart</h2>
    
    <?php if (empty($cart_items)): ?>
        <div class="text-center py-5">
            <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
            <h4>Your cart is empty</h4>
            <p class="text-muted mb-4">Add some products to get started</p>
            <a href="shop.php" class="btn btn-dark">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <div class="row align-items-center">
                                <div class="col-md-2">
                                    <img src="<?php echo $item->image_url ?: 'assets/images/placeholder.jpg'; ?>" 
                                         class="cart-item-image img-fluid" alt="<?php echo $item->name; ?>">
                                </div>
                                
                                <div class="col-md-4">
                                    <h6 class="mb-1"><?php echo $item->name; ?></h6>
                                    <p class="text-muted mb-1"><?php echo $item->category_name; ?></p>
                                    <?php if ($item->size): ?>
                                        <small class="text-muted">Size: <?php echo $item->size; ?></small>
                                    <?php endif; ?>
                                    <?php if ($item->color): ?>
                                        <small class="text-muted ms-2">Color: <?php echo $item->color; ?></small>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="price-section">
                                        <?php 
                                        $price = $item->discount_price ?: $item->price;
                                        echo formatPrice($price);
                                        ?>
                                        <?php if ($item->discount_price): ?>
                                            <br><small class="text-muted text-decoration-line-through">
                                                <?php echo formatPrice($item->price); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="quantity-controls">
                                        <button type="button" class="btn btn-sm btn-outline-secondary">-</button>
                                        <input type="number" class="form-control quantity-input" 
                                               value="<?php echo $item->quantity; ?>" 
                                               min="1" max="10"
                                               data-cart-id="<?php echo $item->id; ?>">
                                        <button type="button" class="btn btn-sm btn-outline-secondary">+</button>
                                    </div>
                                </div>
                                
                                <div class="col-md-2 text-end">
                                    <div class="item-total fw-bold">
                                        <?php echo formatPrice($price * $item->quantity); ?>
                                    </div>
                                    <button class="btn btn-sm btn-outline-danger mt-2" 
                                            onclick="removeFromCart(<?php echo $item->id; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="mt-3">
                    <a href="shop.php" class="btn btn-outline-dark">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span class="cart-subtotal"><?php echo formatPrice($subtotal); ?></span>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping:</span>
                            <span class="cart-shipping">
                                <?php if ($shipping > 0): ?>
                                    <?php echo formatPrice($shipping); ?>
                                <?php else: ?>
                                    <span class="text-success">FREE</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <?php if ($subtotal < 1999 && $subtotal > 0): ?>
                        <div class="alert alert-info">
                            <small>Add <?php echo formatPrice(1999 - $subtotal); ?> more for free shipping!</small>
                        </div>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong class="cart-total"><?php echo formatPrice($total); ?></strong>
                        </div>
                        
                        <a href="checkout.php" class="btn btn-dark w-100 btn-lg">
                            Proceed to Checkout
                        </a>
                    </div>
                </div>
                
                <!-- Promo Code -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6>Have a promo code?</h6>
                        <div class="input-group">
                            <input type="text" class="form-control" placeholder="Enter code">
                            <button class="btn btn-outline-dark" type="button">Apply</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
