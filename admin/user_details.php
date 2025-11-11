<?php
require_once '../config/config.php';

if (!isAdmin()) {
    echo '<div class="alert alert-danger">Access denied</div>';
    exit;
}

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$user_id) {
    echo '<div class="alert alert-danger">Invalid user ID</div>';
    exit;
}

$db = new Database();

// Get user details
$db->query('SELECT * FROM users WHERE id = :id');
$db->bind(':id', $user_id);
$user = $db->single();

if (!$user) {
    echo '<div class="alert alert-danger">User not found</div>';
    exit;
}

// Get user orders
$db->query('SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 10');
$db->bind(':user_id', $user_id);
$orders = $db->resultset();

// Get user statistics
$db->query('SELECT 
           COUNT(*) as total_orders,
           COALESCE(SUM(total_amount), 0) as total_spent,
           COALESCE(AVG(total_amount), 0) as avg_order_value,
           MAX(created_at) as last_order_date
           FROM orders WHERE user_id = :user_id');
$db->bind(':user_id', $user_id);
$stats = $db->single();
?>

<div class="row">
    <div class="col-md-6">
        <h6>Personal Information</h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Name:</strong></td>
                <td><?php echo $user->name; ?></td>
            </tr>
            <tr>
                <td><strong>Email:</strong></td>
                <td><?php echo $user->email; ?></td>
            </tr>
            <tr>
                <td><strong>Phone:</strong></td>
                <td><?php echo $user->phone ?: '<em class="text-muted">Not provided</em>'; ?></td>
            </tr>
            <tr>
                <td><strong>Address:</strong></td>
                <td><?php echo $user->address ? nl2br($user->address) : '<em class="text-muted">Not provided</em>'; ?></td>
            </tr>
            <tr>
                <td><strong>Joined:</strong></td>
                <td><?php echo date('F j, Y \a\t g:i A', strtotime($user->created_at)); ?></td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
                <td>
                    <span class="badge badge-<?php echo ($user->status ?? 'active') == 'active' ? 'success' : 'secondary'; ?>">
                        <?php echo ucfirst($user->status ?? 'active'); ?>
                    </span>
                </td>
            </tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6>Order Statistics</h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Total Orders:</strong></td>
                <td><?php echo $stats->total_orders; ?></td>
            </tr>
            <tr>
                <td><strong>Total Spent:</strong></td>
                <td><?php echo formatPrice($stats->total_spent); ?></td>
            </tr>
            <tr>
                <td><strong>Average Order:</strong></td>
                <td><?php echo formatPrice($stats->avg_order_value); ?></td>
            </tr>
            <tr>
                <td><strong>Last Order:</strong></td>
                <td>
                    <?php if ($stats->last_order_date): ?>
                        <?php echo date('M j, Y', strtotime($stats->last_order_date)); ?>
                    <?php else: ?>
                        <em class="text-muted">No orders yet</em>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<?php if (!empty($orders)): ?>
<div class="mt-4">
    <h6>Recent Orders</h6>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Payment</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?php echo $order->order_number; ?></td>
                    <td><?php echo date('M j, Y', strtotime($order->created_at)); ?></td>
                    <td><?php echo formatPrice($order->total_amount); ?></td>
                    <td>
                        <span class="badge badge-<?php 
                            echo match($order->order_status) {
                                'processing' => 'warning',
                                'shipped' => 'info',
                                'delivered' => 'success',
                                'cancelled' => 'danger',
                                default => 'secondary'
                            };
                        ?>">
                            <?php echo ucfirst($order->order_status); ?>
                        </span>
                    </td>
                    <td>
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
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
