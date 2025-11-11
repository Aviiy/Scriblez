<?php
require_once '../config/config.php';

if (!isAdmin()) {
    redirect('admin/login.php');
}

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'toggle_status') {
        $user_id = (int)$_POST['user_id'];
        $current_status = $_POST['current_status'];
        $new_status = $current_status == 'active' ? 'inactive' : 'active';
        
        $db = new Database();
        $db->query('UPDATE users SET status = :status WHERE id = :id');
        $db->bind(':status', $new_status);
        $db->bind(':id', $user_id);
        
        if ($db->execute()) {
            setFlashMessage('success', 'User status updated successfully');
        } else {
            setFlashMessage('error', 'Failed to update user status');
        }
    }
}

// Get users with pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$where_conditions = ['1=1'];
$params = [];

if ($search) {
    $where_conditions[] = "(u.name LIKE :search OR u.email LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if ($status_filter) {
    $where_conditions[] = "u.status = :status";
    $params[':status'] = $status_filter;
}

$where_clause = implode(' AND ', $where_conditions);

$db = new Database();

// Get total count
$count_query = "SELECT COUNT(*) as total FROM users u WHERE $where_clause";
$db->query($count_query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$total_users = $db->single()->total;
$total_pages = ceil($total_users / $per_page);

// Get users with order statistics
$users_query = "SELECT u.*, 
                (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as total_orders,
                (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE user_id = u.id AND payment_status = 'paid') as total_spent,
                (SELECT created_at FROM orders WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as last_order_date
                FROM users u 
                WHERE $where_clause 
                ORDER BY u.created_at DESC 
                LIMIT :limit OFFSET :offset";

$db->query($users_query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$db->bind(':limit', $per_page);
$db->bind(':offset', $offset);
$users = $db->resultset();

// Get user statistics
$db->query('SELECT 
           COUNT(*) as total_users,
           COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_users_30d,
           COUNT(CASE WHEN id IN (SELECT DISTINCT user_id FROM orders) THEN 1 END) as customers_with_orders
           FROM users');
$stats = $db->single();

$pageTitle = 'Users - Admin Panel';
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Users Management</h1>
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

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Users
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats->total_users; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                New Users (30 Days)
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats->new_users_30d; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-plus fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Active Customers
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats->customers_with_orders; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-shopping-bag fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search" 
                           placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
                <div class="col-md-3 text-end">
                    <span class="text-muted">Showing <?php echo count($users); ?> of <?php echo $total_users; ?> users</span>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <?php if (empty($users)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5>No users found</h5>
                    <p class="text-muted">Users will appear here when they register</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User Details</th>
                                <th>Contact Info</th>
                                <th>Order Stats</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user->id; ?></td>
                                <td>
                                    <strong><?php echo $user->name; ?></strong>
                                    <br><small class="text-muted"><?php echo $user->email; ?></small>
                                </td>
                                <td>
                                    <?php if ($user->phone): ?>
                                        <i class="fas fa-phone fa-sm text-muted"></i> <?php echo $user->phone; ?><br>
                                    <?php endif; ?>
                                    <?php if ($user->address): ?>
                                        <i class="fas fa-map-marker-alt fa-sm text-muted"></i> 
                                        <small><?php echo substr($user->address, 0, 30) . (strlen($user->address) > 30 ? '...' : ''); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo $user->total_orders; ?> orders</span>
                                    <br><small class="text-success"><?php echo formatPrice($user->total_spent); ?> spent</small>
                                    <?php if ($user->last_order_date): ?>
                                        <br><small class="text-muted">Last: <?php echo date('M j, Y', strtotime($user->last_order_date)); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo ($user->status ?? 'active') == 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($user->status ?? 'active'); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($user->created_at)); ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="viewUserDetails(<?php echo $user->id; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?php echo $user->id; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo $user->status ?? 'active'; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" 
                                                    title="Toggle Status">
                                                <i class="fas fa-toggle-<?php echo ($user->status ?? 'active') == 'active' ? 'on' : 'off'; ?>"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Users pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    Next
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- User Details Modal -->
<div class="modal fade" id="userDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userDetailsContent">
                <div class="text-center">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p>Loading user details...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function viewUserDetails(userId) {
    var modal = new bootstrap.Modal(document.getElementById('userDetailsModal'));
    modal.show();
    
    // Load user details via AJAX
    fetch('user_details.php?id=' + userId)
        .then(response => response.text())
        .then(html => {
            document.getElementById('userDetailsContent').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('userDetailsContent').innerHTML = 
                '<div class="alert alert-danger">Failed to load user details</div>';
        });
}
</script>

<?php include 'includes/admin_footer.php'; ?>
