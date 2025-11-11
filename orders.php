<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    redirect('auth/login.php?redirect=orders.php');
}

// Get user orders
$db = new Database();
$db->query('SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC');
$db->bind(':user_id', $_SESSION['user_id']);
$orders = $db->resultset();

$pageTitle = 'My Orders - ' . SITE_NAME;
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
                <a href="orders.php" class="list-group-item list-group-item-action active">
                    <i class="fas fa-shopping-bag me-2"></i> My Orders
                </a>
                <a href="wishlist.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-heart me-2"></i> Wishlist
                </a>
                <a href="auth/logout.php" class="list-group-item list-group-item-action text-danger">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </div>
        </div>
        
        <div class="col-lg-9">
            <h2 class="mb-4">My Orders</h2>
            
            <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                    <h4>No orders yet</h4>
                    <p class="text-muted mb-4">You haven't placed any orders yet</p>
                    <a href="shop.php" class="btn btn-dark">Start Shopping</a>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                <div class="card mb-3">
                    <div class="card-header">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="mb-0">Order #<?php echo $order->order_number; ?></h6>
                                <small class="text-muted">
                                    Placed on <?php echo date('F j, Y', strtotime($order->created_at)); ?>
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
                        <?php
                        // Get order items
                        $db->query('SELECT oi.*, p.name, pi.image_url
                                   FROM order_items oi
                                   JOIN products p ON oi.product_id = p.id
                                   LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                                   WHERE oi.order_id = :order_id
                                   LIMIT 3');
                        $db->bind(':order_id', $order->id);
                        $order_items = $db->resultset();
                        
                        // Get total items count
                        $db->query('SELECT COUNT(*) as total FROM order_items WHERE order_id = :order_id');
                        $db->bind(':order_id', $order->id);
                        $total_items = $db->single()->total;
                        ?>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="d-flex">
                                    <?php foreach ($order_items as $item): ?>
                                    <div class="me-3">
                                        <img src="<?php echo $item->image_url ?: 'assets/images/placeholder.jpg'; ?>" 
                                             class="rounded" style="width: 60px; height: 60px; object-fit: cover;" 
                                             alt="<?php echo $item->name; ?>">
                                    </div>
                                    <?php endforeach; ?>
                                    
                                    <?php if ($total_items > 3): ?>
                                    <div class="d-flex align-items-center">
                                        <span class="text-muted">+<?php echo $total_items - 3; ?> more</span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mt-2">
                                    <small class="text-muted">
                                        <?php echo $total_items; ?> item<?php echo $total_items > 1 ? 's' : ''; ?>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="col-md-4 text-md-end">
                                <div class="mb-2">
                                    <strong><?php echo formatPrice($order->total_amount); ?></strong>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted">
                                        <?php echo ucfirst(str_replace('_', ' ', $order->payment_method)); ?>
                                        <?php if ($order->payment_status == 'paid'): ?>
                                            <i class="fas fa-check-circle text-success ms-1"></i>
                                        <?php elseif ($order->payment_status == 'pending'): ?>
                                            <i class="fas fa-clock text-warning ms-1"></i>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                
                                <a href="order_details.php?id=<?php echo $order->id; ?>" class="btn btn-outline-dark btn-sm">
                                    View Details
                                </a>
                            </div>
                        </div>
                        
                        <!-- Order Status Progress -->
                        <div class="mt-3">
                            <div class="progress" style="height: 6px;">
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
                            
                            <div class="d-flex justify-content-between mt-2">
                                <small class="text-muted">Order Placed</small>
                                <small class="text-muted">Processing</small>
                                <small class="text-muted">Shipped</small>
                                <small class="text-muted">Delivered</small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
