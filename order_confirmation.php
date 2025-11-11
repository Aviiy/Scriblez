<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$order_number = $_GET['order'] ?? '';

if (!$order_number) {
    redirect('index.php');
}

// Get order details
$db = new Database();
$db->query('SELECT * FROM orders WHERE order_number = :order_number AND user_id = :user_id');
$db->bind(':order_number', $order_number);
$db->bind(':user_id', $_SESSION['user_id']);
$order = $db->single();

if (!$order) {
    redirect('index.php');
}

// Get order items
$db->query('SELECT oi.*, p.name, p.price, p.discount_price, pi.image_url
           FROM order_items oi
           JOIN products p ON oi.product_id = p.id
           LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
           WHERE oi.order_id = :order_id');
$db->bind(':order_id', $order->id);
$order_items = $db->resultset();

$pageTitle = 'Order Confirmation - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="text-center mb-5">
                <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                <h2>Order Confirmed!</h2>
                <p class="lead">Thank you for your order. We'll send you a confirmation email shortly.</p>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">Order #<?php echo $order->order_number; ?></h5>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-<?php echo $order->order_status == 'processing' ? 'warning' : 'success'; ?> fs-6">
                                <?php echo ucfirst($order->order_status); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6>Order Date</h6>
                            <p><?php echo date('F j, Y', strtotime($order->created_at)); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Payment Method</h6>
                            <p><?php echo ucfirst(str_replace('_', ' ', $order->payment_method)); ?></p>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <h6>Shipping Address</h6>
                        <p><?php echo nl2br($order->shipping_address); ?></p>
                        <p><strong>Phone:</strong> <?php echo $order->phone; ?></p>
                    </div>
                    
                    <h6>Order Items</h6>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo $item->image_url ?: 'assets/images/placeholder.jpg'; ?>" 
                                                 class="me-3" style="width: 50px; height: 50px; object-fit: cover;" 
                                                 alt="<?php echo $item->name; ?>">
                                            <div>
                                                <h6 class="mb-0"><?php echo $item->name; ?></h6>
                                                <?php if ($item->size || $item->color): ?>
                                                <small class="text-muted">
                                                    <?php if ($item->size): ?>Size: <?php echo $item->size; ?><?php endif; ?>
                                                    <?php if ($item->color): ?> | Color: <?php echo $item->color; ?><?php endif; ?>
                                                </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo formatPrice($item->price); ?></td>
                                    <td><?php echo $item->quantity; ?></td>
                                    <td><?php echo formatPrice($item->price * $item->quantity); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3">Total Amount</th>
                                    <th><?php echo formatPrice($order->total_amount); ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="orders.php" class="btn btn-outline-dark me-3">View All Orders</a>
                <a href="shop.php" class="btn btn-dark">Continue Shopping</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
