<?php
require_once '../config/config.php';

if (!isAdmin()) {
    redirect('admin/login.php');
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    setFlashMessage('error', 'Invalid order ID');
    redirect('admin/orders.php');
}

$db = new Database();

// Get order details with user information
$db->query('SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone, u.address as user_address
           FROM orders o 
           JOIN users u ON o.user_id = u.id 
           WHERE o.id = :order_id');
$db->bind(':order_id', $order_id);
$order = $db->single();

if (!$order) {
    setFlashMessage('error', 'Order not found');
    redirect('admin/orders.php');
}

// Get order items with product details
$db->query('SELECT oi.*, p.name as product_name, p.price as product_price,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as product_image,
           c.name as category_name
           FROM order_items oi 
           JOIN products p ON oi.product_id = p.id 
           LEFT JOIN categories c ON p.category_id = c.id
           WHERE oi.order_id = :order_id');
$db->bind(':order_id', $order_id);
$order_items = $db->resultset();

// Calculate order breakdown
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item->quantity * $item->price;
}

// Calculate shipping (free shipping over 1999, otherwise 99)
$shipping = ($subtotal >= 1999) ? 0 : 99;
$tax = 0; // No tax for now

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['order_status'];
    $valid_statuses = ['processing', 'shipped', 'delivered', 'cancelled'];
    
    if (in_array($new_status, $valid_statuses)) {
        $db->query('UPDATE orders SET order_status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $db->bind(':status', $new_status);
        $db->bind(':id', $order_id);
        
        if ($db->execute()) {
            setFlashMessage('success', 'Order status updated successfully');
            $order->order_status = $new_status; // Update local object
        } else {
            setFlashMessage('error', 'Failed to update order status');
        }
    }
}

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_payment'])) {
    $new_payment_status = $_POST['payment_status'];
    $valid_payment_statuses = ['pending', 'paid', 'failed'];
    
    if (in_array($new_payment_status, $valid_payment_statuses)) {
        $db->query('UPDATE orders SET payment_status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $db->bind(':status', $new_payment_status);
        $db->bind(':id', $order_id);
        
        if ($db->execute()) {
            setFlashMessage('success', 'Payment status updated successfully');
            $order->payment_status = $new_payment_status; // Update local object
        } else {
            setFlashMessage('error', 'Failed to update payment status');
        }
    }
}

$pageTitle = 'Order Details - Admin Panel';
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Order Details</h1>
        <div>
            <a href="orders.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Orders
            </a>
        </div>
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
        <div class="col-lg-8">
            <!-- Order Information -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Order #<?php echo $order->order_number; ?></h6>
                    <div>
                        <span class="badge badge-<?php 
                            echo match($order->order_status) {
                                'processing' => 'warning',
                                'shipped' => 'info',
                                'delivered' => 'success',
                                'cancelled' => 'danger',
                                default => 'secondary'
                            };
                        ?> me-2">
                            <?php echo ucfirst($order->order_status); ?>
                        </span>
                        
                        <span class="badge badge-<?php 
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
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Order Information</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td><strong>Order Number:</strong></td>
                                    <td><?php echo $order->order_number; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Order Date:</strong></td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($order->created_at)); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Last Updated:</strong></td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($order->updated_at)); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Payment Method:</strong></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $order->payment_method)); ?></td>
                                </tr>
                                <?php if ($order->payment_id): ?>
                                <tr>
                                    <td><strong>Payment ID:</strong></td>
                                    <td><code><?php echo $order->payment_id; ?></code></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                        
                        <div class="col-md-6">
                            <h6>Customer Information</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td><strong>Name:</strong></td>
                                    <td><?php echo $order->user_name; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Email:</strong></td>
                                    <td><a href="mailto:<?php echo $order->user_email; ?>"><?php echo $order->user_email; ?></a></td>
                                </tr>
                                <tr>
                                    <td><strong>Phone:</strong></td>
                                    <td><a href="tel:<?php echo $order->phone; ?>"><?php echo $order->phone; ?></a></td>
                                </tr>
                                <tr>
                                    <td><strong>Customer ID:</strong></td>
                                    <td>
                                        <a href="users.php?search=<?php echo urlencode($order->user_email); ?>" class="text-primary">
                                            #<?php echo $order->user_id; ?>
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Order Items (<?php echo count($order_items); ?> items)</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Size</th>
                                    <th>Color</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="../<?php echo $item->product_image ?: 'assets/images/placeholder.jpg'; ?>" 
                                                 class="img-thumbnail me-3" style="width: 50px; height: 50px; object-fit: cover;" 
                                                 alt="<?php echo $item->product_name; ?>">
                                            <div>
                                                <strong><?php echo $item->product_name; ?></strong>
                                                <br><small class="text-muted">ID: <?php echo $item->product_id; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $item->category_name ?: 'N/A'; ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $item->size; ?></span></td>
                                    <td><span class="badge bg-info"><?php echo $item->color; ?></span></td>
                                    <td><?php echo formatPrice($item->price); ?></td>
                                    <td><?php echo $item->quantity; ?></td>
                                    <td><strong><?php echo formatPrice($item->price * $item->quantity); ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6" class="text-end"><strong>Subtotal:</strong></td>
                                    <td><strong><?php echo formatPrice($subtotal); ?></strong></td>
                                </tr>
                                <tr>
                                    <td colspan="6" class="text-end"><strong>Shipping:</strong></td>
                                    <td><strong><?php echo formatPrice($shipping); ?></strong></td>
                                </tr>
                                <?php if ($tax > 0): ?>
                                <tr>
                                    <td colspan="6" class="text-end"><strong>Tax:</strong></td>
                                    <td><strong><?php echo formatPrice($tax); ?></strong></td>
                                </tr>
                                <?php endif; ?>
                                <tr class="table-active">
                                    <td colspan="6" class="text-end"><strong>Total:</strong></td>
                                    <td><strong class="text-success"><?php echo formatPrice($order->total_amount); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Shipping Address -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Shipping Address</h6>
                </div>
                <div class="card-body">
                    <address>
                        <strong><?php echo $order->user_name; ?></strong><br>
                        <?php echo nl2br(htmlspecialchars($order->shipping_address)); ?><br>
                        <abbr title="Phone">P:</abbr> <?php echo $order->phone; ?>
                    </address>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Order Status Management -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Update Order Status</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Order Status</label>
                            <select class="form-select" name="order_status">
                                <option value="processing" <?php echo $order->order_status == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $order->order_status == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order->order_status == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $order->order_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <button type="submit" name="update_status" class="btn btn-primary w-100">
                            <i class="fas fa-save"></i> Update Status
                        </button>
                    </form>
                </div>
            </div>

            <!-- Payment Status Management -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Update Payment Status</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Payment Status</label>
                            <select class="form-select" name="payment_status">
                                <option value="pending" <?php echo $order->payment_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo $order->payment_status == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="failed" <?php echo $order->payment_status == 'failed' ? 'selected' : ''; ?>>Failed</option>
                            </select>
                        </div>
                        <button type="submit" name="update_payment" class="btn btn-success w-100">
                            <i class="fas fa-credit-card"></i> Update Payment
                        </button>
                    </form>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Order Summary</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Items:</span>
                        <span><?php echo count($order_items); ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping:</span>
                        <span><?php echo formatPrice($shipping); ?></span>
                    </div>
                    
                    <?php if ($tax > 0): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Tax:</span>
                        <span><?php echo formatPrice($tax); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between">
                        <strong>Total:</strong>
                        <strong class="text-success"><?php echo formatPrice($order->total_amount); ?></strong>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="mailto:<?php echo $order->user_email; ?>?subject=Regarding Order <?php echo $order->order_number; ?>" 
                           class="btn btn-outline-primary">
                            <i class="fas fa-envelope"></i> Email Customer
                        </a>
                        
                        <a href="tel:<?php echo $order->phone; ?>" class="btn btn-outline-success">
                            <i class="fas fa-phone"></i> Call Customer
                        </a>
                        
                        <a href="users.php?search=<?php echo urlencode($order->user_email); ?>" 
                           class="btn btn-outline-info">
                            <i class="fas fa-user"></i> View Customer
                        </a>
                        
                        <button class="btn btn-outline-warning" onclick="window.print()">
                            <i class="fas fa-print"></i> Print Order
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .card-header, .sidebar, .topbar {
        display: none !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    
    .container-fluid {
        padding: 0 !important;
    }
}
</style>

<?php include 'includes/admin_footer.php'; ?>
