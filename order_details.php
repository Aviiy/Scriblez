<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    redirect('orders.php');
}

// Get order details
$db = new Database();
$db->query('SELECT * FROM orders WHERE id = :id AND user_id = :user_id');
$db->bind(':id', $order_id);
$db->bind(':user_id', $_SESSION['user_id']);
$order = $db->single();

if (!$order) {
    redirect('orders.php');
}

// Get order items
$db->query('SELECT oi.*, p.name, pi.image_url
           FROM order_items oi
           JOIN products p ON oi.product_id = p.id
           LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
           WHERE oi.order_id = :order_id');
$db->bind(':order_id', $order_id);
$order_items = $db->resultset();

$pageTitle = 'Order Details - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="orders.php">My Orders</a></li>
            <li class="breadcrumb-item active">Order #<?php echo $order->order_number; ?></li>
        </ol>
    </nav>
    
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">Order #<?php echo $order->order_number; ?></h5>
                            <small class="text-muted">
                                Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order->created_at)); ?>
                            </small>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-<?php 
                                echo match($order->order_status) {
                                    'processing' => 'warning',
                                    'shipped' => 'info',
                                    'delivered' => 'success',
                                    'cancelled' => 'danger',
                                    default => 'secondary'
                                };
                            ?> fs-6">
                                <?php echo ucfirst($order->order_status); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Order Status Timeline -->
                    <div class="mb-4">
                        <h6>Order Status</h6>
                        <div class="progress mb-2" style="height: 8px;">
                            <?php
                            $progress = match($order->order_status) {
                                'processing' => 25,
                                'shipped' => 75,
                                'delivered' => 100,
                                'cancelled' => 0,
                                default => 0
                            };
                            ?>
                            <div class="progress-bar bg-<?php echo $order->order_status == 'cancelled' ? 'danger' : 'success'; ?>" 
                                 style="width: <?php echo $progress; ?>%"></div>
                        </div>
                        
                        <div class="row text-center">
                            <div class="col-3">
                                <i class="fas fa-check-circle text-success"></i>
                                <br><small>Order Placed</small>
                            </div>
                            <div class="col-3">
                                <i class="fas fa-<?php echo $progress >= 25 ? 'check-circle text-success' : 'circle text-muted'; ?>"></i>
                                <br><small>Processing</small>
                            </div>
                            <div class="col-3">
                                <i class="fas fa-<?php echo $progress >= 75 ? 'check-circle text-success' : 'circle text-muted'; ?>"></i>
                                <br><small>Shipped</small>
                            </div>
                            <div class="col-3">
                                <i class="fas fa-<?php echo $progress >= 100 ? 'check-circle text-success' : 'circle text-muted'; ?>"></i>
                                <br><small>Delivered</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Items -->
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
                                                 class="me-3" style="width: 60px; height: 60px; object-fit: cover;" 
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
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Order Summary -->
            <div class="card mb-3">
                <div class="card-header">
                    <h6 class="mb-0">Order Summary</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Amount:</span>
                        <strong><?php echo formatPrice($order->total_amount); ?></strong>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Payment Method:</span>
                        <span><?php echo ucfirst(str_replace('_', ' ', $order->payment_method)); ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <span>Payment Status:</span>
                        <span class="badge bg-<?php 
                            echo match($order->payment_status) {
                                'paid' => 'success',
                                'pending' => 'warning',
                                'failed' => 'danger',
                                default => 'secondary'
                            };
                        ?>">
                            <?php echo ucfirst($order->payment_status); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Shipping Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <h6 class="mb-0">Shipping Information</h6>
                </div>
                <div class="card-body">
                    <p class="mb-2"><strong>Address:</strong></p>
                    <p class="mb-2"><?php echo nl2br($order->shipping_address); ?></p>
                    <p class="mb-0"><strong>Phone:</strong> <?php echo $order->phone; ?></p>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card">
                <div class="card-body">
                    <a href="orders.php" class="btn btn-outline-dark w-100 mb-2">
                        <i class="fas fa-arrow-left"></i> Back to Orders
                    </a>
                    
                    <?php if ($order->order_status == 'processing'): ?>
                    <button class="btn btn-outline-danger w-100" onclick="cancelOrder(<?php echo $order->id; ?>)">
                        <i class="fas fa-times"></i> Cancel Order
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function cancelOrder(orderId) {
    if (confirm('Are you sure you want to cancel this order?')) {
        // Implement order cancellation
        alert('Order cancellation functionality will be implemented');
    }
}
</script>

<?php include 'includes/footer.php'; ?>
