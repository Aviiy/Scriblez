<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    redirect('auth/login.php?redirect=checkout.php');
}

// Get cart items
$db = new Database();
$db->query('SELECT c.*, p.name, p.price, p.discount_price, p.stock_quantity
           FROM cart c
           JOIN products p ON c.product_id = p.id
           WHERE c.user_id = :user_id AND p.status = "active"');
$db->bind(':user_id', $_SESSION['user_id']);
$cart_items = $db->resultset();

if (empty($cart_items)) {
    redirect('cart.php');
}

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item->discount_price ?: $item->price;
    $subtotal += $price * $item->quantity;
}

$shipping = $subtotal >= 1999 ? 0 : 99;
$total = $subtotal + $shipping;

// Get user details
$user = getCurrentUser();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $shipping_address = sanitizeInput($_POST['shipping_address']);
    $phone = sanitizeInput($_POST['phone']);
    $payment_method = $_POST['payment_method'];
    
    $errors = [];
    
    if (empty($shipping_address)) {
        $errors[] = 'Shipping address is required';
    }
    
    if (empty($phone)) {
        $errors[] = 'Phone number is required';
    }
    
    if (!in_array($payment_method, ['razorpay', 'paypal', 'cod'])) {
        $errors[] = 'Invalid payment method';
    }
    
    // Validate stock availability
    foreach ($cart_items as $item) {
        if ($item->quantity > $item->stock_quantity) {
            $errors[] = "Insufficient stock for {$item->name}";
        }
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Create order
            $order_number = generateOrderNumber();
            $db->query('INSERT INTO orders (user_id, order_number, total_amount, shipping_address, phone, payment_method) 
                       VALUES (:user_id, :order_number, :total_amount, :shipping_address, :phone, :payment_method)');
            $db->bind(':user_id', $_SESSION['user_id']);
            $db->bind(':order_number', $order_number);
            $db->bind(':total_amount', $total);
            $db->bind(':shipping_address', $shipping_address);
            $db->bind(':phone', $phone);
            $db->bind(':payment_method', $payment_method);
            $db->execute();
            
            $order_id = $db->lastInsertId();
            
            // Add order items and update stock
            foreach ($cart_items as $item) {
                $price = $item->discount_price ?: $item->price;
                
                // Insert order item
                $db->query('INSERT INTO order_items (order_id, product_id, quantity, price, size, color) 
                           VALUES (:order_id, :product_id, :quantity, :price, :size, :color)');
                $db->bind(':order_id', $order_id);
                $db->bind(':product_id', $item->product_id);
                $db->bind(':quantity', $item->quantity);
                $db->bind(':price', $price);
                $db->bind(':size', $item->size);
                $db->bind(':color', $item->color);
                $db->execute();
                
                // Update stock
                $db->query('UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :id');
                $db->bind(':quantity', $item->quantity);
                $db->bind(':id', $item->product_id);
                $db->execute();
            }
            
            // Clear cart
            $db->query('DELETE FROM cart WHERE user_id = :user_id');
            $db->bind(':user_id', $_SESSION['user_id']);
            $db->execute();
            
            $db->endTransaction();
            
            // Redirect based on payment method
            if ($payment_method == 'cod') {
                setFlashMessage('success', 'Order placed successfully! Order number: ' . $order_number);
                redirect('order_confirmation.php?order=' . $order_number);
            } else {
                // Redirect to payment gateway
                redirect('payment.php?order=' . $order_number);
            }
            
        } catch (Exception $e) {
            $db->cancelTransaction();
            $errors[] = 'Order processing failed. Please try again.';
        }
    }
    
    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

$pageTitle = 'Checkout - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-lg-8">
            <h2 class="mb-4">Checkout</h2>
            
            <?php 
            $flash = getFlashMessage();
            if ($flash): 
            ?>
                <div class="alert alert-<?php echo $flash['type'] == 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show">
                    <?php echo $flash['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <!-- Shipping Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Shipping Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" value="<?php echo $user->name; ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?php echo $user->email; ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" class="form-control" name="phone" 
                                   value="<?php echo $user->phone ?: ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Shipping Address *</label>
                            <textarea class="form-control" name="shipping_address" rows="3" 
                                      placeholder="Enter your complete address" required><?php echo $user->address ?: ''; ?></textarea>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Method -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Payment Method</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   value="cod" id="cod" checked>
                            <label class="form-check-label" for="cod">
                                <i class="fas fa-money-bill-wave me-2"></i>
                                Cash on Delivery
                            </label>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   value="razorpay" id="razorpay">
                            <label class="form-check-label" for="razorpay">
                                <i class="fas fa-credit-card me-2"></i>
                                Razorpay (Credit/Debit Card, UPI, Net Banking)
                            </label>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   value="paypal" id="paypal">
                            <label class="form-check-label" for="paypal">
                                <i class="fab fa-paypal me-2"></i>
                                PayPal
                            </label>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-dark btn-lg">
                    <i class="fas fa-lock me-2"></i>
                    Place Order
                </button>
            </form>
        </div>
        
        <div class="col-lg-4">
            <!-- Order Summary -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($cart_items as $item): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <h6 class="mb-0"><?php echo $item->name; ?></h6>
                            <small class="text-muted">
                                Qty: <?php echo $item->quantity; ?>
                                <?php if ($item->size): ?> | Size: <?php echo $item->size; ?><?php endif; ?>
                                <?php if ($item->color): ?> | Color: <?php echo $item->color; ?><?php endif; ?>
                            </small>
                        </div>
                        <div>
                            <?php 
                            $price = $item->discount_price ?: $item->price;
                            echo formatPrice($price * $item->quantity);
                            ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping:</span>
                        <span>
                            <?php if ($shipping > 0): ?>
                                <?php echo formatPrice($shipping); ?>
                            <?php else: ?>
                                <span class="text-success">FREE</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between">
                        <strong>Total:</strong>
                        <strong><?php echo formatPrice($total); ?></strong>
                    </div>
                </div>
            </div>
            
            <!-- Security Info -->
            <div class="card mt-3">
                <div class="card-body text-center">
                    <i class="fas fa-shield-alt fa-2x text-success mb-2"></i>
                    <h6>Secure Checkout</h6>
                    <small class="text-muted">Your payment information is encrypted and secure</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
