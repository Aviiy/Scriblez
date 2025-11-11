<?php
require_once 'config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

// Get order number from URL
$order_number = isset($_GET['order']) ? sanitizeInput($_GET['order']) : '';

if (empty($order_number)) {
    setFlashMessage('error', 'Invalid order number');
    redirect('orders.php');
}

$db = new Database();

// Get order details
$db->query('SELECT o.*, u.name as user_name, u.email as user_email 
           FROM orders o 
           JOIN users u ON o.user_id = u.id 
           WHERE o.order_number = :order_number AND o.user_id = :user_id');
$db->bind(':order_number', $order_number);
$db->bind(':user_id', $_SESSION['user_id']);
$order = $db->single();

if ($order) {
    // Calculate order breakdown
    $subtotal = 0;
    
    // Get order items to calculate subtotal
    $db->query('SELECT SUM(quantity * price) as subtotal FROM order_items WHERE order_id = :order_id');
    $db->bind(':order_id', $order->id);
    $subtotal_result = $db->single();
    $subtotal = $subtotal_result->subtotal ?? 0;
    
    // Calculate shipping (free shipping over 1999, otherwise 99)
    $shipping = ($subtotal >= 1999) ? 0 : 99;
    
    // Calculate tax (0% for now)
    $tax = 0;
    
    // Add calculated fields to order object
    $order->subtotal_amount = $subtotal;
    $order->shipping_amount = $shipping;
    $order->tax_amount = $tax;
    
    // Add shipping info from user data or order data
    $order->shipping_name = $order->user_name;
    $order->shipping_phone = $order->phone;
}

if (!$order) {
    setFlashMessage('error', 'Order not found or access denied');
    redirect('orders.php');
}

// Check if order is already paid
if ($order->payment_status == 'paid') {
    setFlashMessage('success', 'This order has already been paid');
    redirect('order_details.php?id=' . $order->id);
}

// Check if order is cancelled
if ($order->order_status == 'cancelled') {
    setFlashMessage('error', 'This order has been cancelled');
    redirect('order_details.php?id=' . $order->id);
}

// Get order items
$db->query('SELECT oi.*, p.name as product_name, p.price as product_price,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as product_image
           FROM order_items oi 
           JOIN products p ON oi.product_id = p.id 
           WHERE oi.order_id = :order_id');
$db->bind(':order_id', $order->id);
$order_items = $db->resultset();

// Handle payment processing
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    
    if (empty($payment_method)) {
        setFlashMessage('error', 'Please select a payment method');
    } else {
        try {
            $db->beginTransaction();
            
            // Process payment based on method
            $payment_status = 'pending';
            $transaction_id = '';
            
            switch ($payment_method) {
                case 'razorpay':
                    // In a real implementation, you would integrate with Razorpay API
                    $payment_status = 'paid'; // Simulating successful payment
                    $transaction_id = 'rzp_' . time() . rand(1000, 9999);
                    break;
                    
                case 'paypal':
                    // In a real implementation, you would integrate with PayPal API
                    $payment_status = 'paid'; // Simulating successful payment
                    $transaction_id = 'pp_' . time() . rand(1000, 9999);
                    break;
                    
                case 'cod':
                    $payment_status = 'pending';
                    $transaction_id = 'cod_' . time();
                    break;
                    
                default:
                    throw new Exception('Invalid payment method');
            }
            
            // Update order payment status
            $db->query('UPDATE orders SET 
                       payment_method = :payment_method,
                       payment_status = :payment_status,
                       payment_id = :payment_id,
                       updated_at = CURRENT_TIMESTAMP
                       WHERE id = :order_id');
            $db->bind(':payment_method', $payment_method);
            $db->bind(':payment_status', $payment_status);
            $db->bind(':payment_id', $transaction_id);
            $db->bind(':order_id', $order->id);
            $db->execute();
            
            // If payment is successful, update order status
            if ($payment_status == 'paid') {
                $db->query('UPDATE orders SET order_status = "processing" WHERE id = :order_id');
                $db->bind(':order_id', $order->id);
                $db->execute();
            }
            
            $db->endTransaction();
            
            if ($payment_status == 'paid') {
                setFlashMessage('success', 'Payment successful! Your order is being processed.');
                redirect('order_confirmation.php?order=' . $order_number);
            } else {
                setFlashMessage('success', 'Order confirmed! Payment will be collected on delivery.');
                redirect('order_details.php?id=' . $order->id);
            }
            
        } catch (Exception $e) {
            $db->cancelTransaction();
            setFlashMessage('error', 'Payment processing failed. Please try again.');
        }
    }
}

$pageTitle = 'Payment - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="text-center mb-4">
                <h2>Complete Your Payment</h2>
                <p class="text-muted">Order #<?php echo $order->order_number; ?></p>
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

            <div class="row">
                <div class="col-md-7">
                    <!-- Payment Methods -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Select Payment Method</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="paymentForm">
                                <div class="payment-methods">
                                    <!-- Razorpay -->
                                    <div class="payment-option mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" 
                                                   value="razorpay" id="razorpay">
                                            <label class="form-check-label w-100" for="razorpay">
                                                <div class="d-flex align-items-center">
                                                    <div class="payment-icon me-3">
                                                        <i class="fas fa-credit-card fa-2x text-primary"></i>
                                                    </div>
                                                    <div>
                                                        <strong>Razorpay</strong>
                                                        <br><small class="text-muted">Credit/Debit Card, UPI, Net Banking</small>
                                                    </div>
                                                    <div class="ms-auto">
                                                        <span class="badge bg-success">Recommended</span>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- PayPal -->
                                    <div class="payment-option mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" 
                                                   value="paypal" id="paypal">
                                            <label class="form-check-label w-100" for="paypal">
                                                <div class="d-flex align-items-center">
                                                    <div class="payment-icon me-3">
                                                        <i class="fab fa-paypal fa-2x text-primary"></i>
                                                    </div>
                                                    <div>
                                                        <strong>PayPal</strong>
                                                        <br><small class="text-muted">Pay with your PayPal account</small>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Cash on Delivery -->
                                    <div class="payment-option mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" 
                                                   value="cod" id="cod">
                                            <label class="form-check-label w-100" for="cod">
                                                <div class="d-flex align-items-center">
                                                    <div class="payment-icon me-3">
                                                        <i class="fas fa-money-bill-wave fa-2x text-success"></i>
                                                    </div>
                                                    <div>
                                                        <strong>Cash on Delivery</strong>
                                                        <br><small class="text-muted">Pay when you receive your order</small>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-dark btn-lg w-100" id="payButton">
                                        <i class="fas fa-lock me-2"></i>
                                        <span id="payButtonText">Select Payment Method</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Security Info -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">
                                <i class="fas fa-shield-alt text-success me-2"></i>
                                Secure Payment
                            </h6>
                            <p class="card-text small text-muted">
                                Your payment information is encrypted and secure. We use industry-standard 
                                SSL encryption to protect your data.
                            </p>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-lock text-success me-2"></i>
                                <small class="text-muted">256-bit SSL Encryption</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <!-- Order Summary -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Order Summary</h5>
                        </div>
                        <div class="card-body">
                            <!-- Order Items -->
                            <div class="order-items mb-3">
                                <?php foreach ($order_items as $item): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <img src="<?php echo $item->product_image ?: 'assets/images/placeholder.jpg'; ?>" 
                                         class="img-thumbnail me-3" style="width: 60px; height: 60px; object-fit: cover;" 
                                         alt="<?php echo $item->product_name; ?>">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0"><?php echo $item->product_name; ?></h6>
                                        <small class="text-muted">
                                            Size: <?php echo $item->size; ?> | Color: <?php echo $item->color; ?>
                                        </small>
                                        <div class="d-flex justify-content-between">
                                            <span>Qty: <?php echo $item->quantity; ?></span>
                                            <span><?php echo formatPrice($item->price * $item->quantity); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <hr>

                            <!-- Order Totals -->
                            <div class="order-totals">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal:</span>
                                    <span><?php echo formatPrice($order->subtotal_amount); ?></span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Shipping:</span>
                                    <span><?php echo formatPrice($order->shipping_amount); ?></span>
                                </div>
                                
                                <?php if ($order->tax_amount > 0): ?>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Tax:</span>
                                    <span><?php echo formatPrice($order->tax_amount); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between">
                                    <strong>Total:</strong>
                                    <strong class="text-accent"><?php echo formatPrice($order->total_amount); ?></strong>
                                </div>
                            </div>

                            <hr>

                            <!-- Shipping Address -->
                            <div class="shipping-info">
                                <h6>Shipping Address</h6>
                                <address class="small">
                                    <strong><?php echo $order->shipping_name; ?></strong><br>
                                    <?php echo nl2br($order->shipping_address); ?><br>
                                    <?php if ($order->shipping_phone): ?>
                                    Phone: <?php echo $order->shipping_phone; ?>
                                    <?php endif; ?>
                                </address>
                            </div>
                        </div>
                    </div>

                    <!-- Order Info -->
                    <div class="card mt-3">
                        <div class="card-body">
                            <h6>Order Information</h6>
                            <p class="small mb-1"><strong>Order Number:</strong> <?php echo $order->order_number; ?></p>
                            <p class="small mb-1"><strong>Order Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order->created_at)); ?></p>
                            <p class="small mb-0"><strong>Status:</strong> 
                                <span class="badge bg-warning"><?php echo ucfirst($order->order_status); ?></span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.payment-option {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    transition: all 0.3s ease;
}

.payment-option:hover {
    border-color: #007bff;
    background-color: #f8f9fa;
}

.payment-option .form-check-input:checked ~ .form-check-label {
    color: #007bff;
}

.payment-option .form-check-input:checked ~ .form-check-label .payment-option {
    border-color: #007bff;
    background-color: #e7f3ff;
}

.order-items {
    max-height: 300px;
    overflow-y: auto;
}

.payment-icon {
    width: 60px;
    text-align: center;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    const payButton = document.getElementById('payButton');
    const payButtonText = document.getElementById('payButtonText');
    
    paymentMethods.forEach(method => {
        method.addEventListener('change', function() {
            if (this.checked) {
                payButton.disabled = false;
                
                switch (this.value) {
                    case 'razorpay':
                        payButtonText.textContent = 'Pay ₹<?php echo number_format($order->total_amount, 2); ?> with Razorpay';
                        break;
                    case 'paypal':
                        payButtonText.textContent = 'Pay ₹<?php echo number_format($order->total_amount, 2); ?> with PayPal';
                        break;
                    case 'cod':
                        payButtonText.textContent = 'Confirm Order (Cash on Delivery)';
                        break;
                }
            }
        });
    });
    
    // Form submission
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        const selectedMethod = document.querySelector('input[name="payment_method"]:checked');
        
        if (!selectedMethod) {
            e.preventDefault();
            alert('Please select a payment method');
            return false;
        }
        
        // Show loading state
        payButton.disabled = true;
        payButtonText.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
        
        // For demo purposes, we'll submit the form
        // In a real implementation, you would handle payment gateway integration here
        return true;
    });
});
</script>

<?php include 'includes/footer.php'; ?>
