<?php
require_once '../config/config.php';

if (!isAdmin()) {
    redirect('admin/login.php');
}

// Get current admin details
$db = new Database();
$db->query('SELECT * FROM admins WHERE id = :id');
$db->bind(':id', $_SESSION['admin_id']);
$admin = $db->single();

if (!$admin) {
    setFlashMessage('error', 'Admin account not found');
    redirect('admin/login.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'update_profile') {
        $username = sanitizeInput($_POST['username']);
        $email = sanitizeInput($_POST['email']);
        
        $errors = [];
        
        if (empty($username)) {
            $errors[] = 'Username is required';
        }
        
        if (empty($email) || !validateEmail($email)) {
            $errors[] = 'Valid email is required';
        }
        
        // Check if username already exists (excluding current admin)
        $db->query('SELECT id FROM admins WHERE username = :username AND id != :id');
        $db->bind(':username', $username);
        $db->bind(':id', $_SESSION['admin_id']);
        if ($db->single()) {
            $errors[] = 'Username already exists';
        }
        
        // Check if email already exists (excluding current admin)
        $db->query('SELECT id FROM admins WHERE email = :email AND id != :id');
        $db->bind(':email', $email);
        $db->bind(':id', $_SESSION['admin_id']);
        if ($db->single()) {
            $errors[] = 'Email already exists';
        }
        
        if (empty($errors)) {
            $db->query('UPDATE admins SET username = :username, email = :email WHERE id = :id');
            $db->bind(':username', $username);
            $db->bind(':email', $email);
            $db->bind(':id', $_SESSION['admin_id']);
            
            if ($db->execute()) {
                $_SESSION['admin_username'] = $username;
                $_SESSION['admin_email'] = $email;
                setFlashMessage('success', 'Profile updated successfully!');
                redirect('admin/profile.php');
            } else {
                $errors[] = 'Failed to update profile';
            }
        }
        
        if (!empty($errors)) {
            setFlashMessage('error', implode('<br>', $errors));
        }
    }
    
    elseif ($action == 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        $errors = [];
        
        if (empty($current_password)) {
            $errors[] = 'Current password is required';
        } elseif (!verifyPassword($current_password, $admin->password)) {
            $errors[] = 'Current password is incorrect';
        }
        
        if (empty($new_password)) {
            $errors[] = 'New password is required';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'New password must be at least 6 characters';
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match';
        }
        
        if (empty($errors)) {
            $db->query('UPDATE admins SET password = :password WHERE id = :id');
            $db->bind(':password', hashPassword($new_password));
            $db->bind(':id', $_SESSION['admin_id']);
            
            if ($db->execute()) {
                setFlashMessage('success', 'Password changed successfully!');
                redirect('admin/profile.php');
            } else {
                $errors[] = 'Failed to change password';
            }
        }
        
        if (!empty($errors)) {
            setFlashMessage('error', implode('<br>', $errors));
        }
    }
}

// Get admin statistics
$db->query('SELECT 
           (SELECT COUNT(*) FROM products WHERE status = "active") as total_products,
           (SELECT COUNT(*) FROM orders) as total_orders,
           (SELECT COUNT(*) FROM users) as total_users,
           (SELECT COUNT(*) FROM categories WHERE status = "active") as total_categories');
$stats = $db->single();

// Get recent admin activity (orders created/updated today)
$db->query('SELECT COUNT(*) as today_orders FROM orders WHERE DATE(created_at) = CURDATE()');
$today_activity = $db->single();

$pageTitle = 'Admin Profile - Admin Panel';
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Admin Profile</h1>
        <a href="dashboard.php" class="btn btn-primary">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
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
        <div class="col-lg-4">
            <!-- Profile Card -->
            <div class="card shadow mb-4">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-shield fa-4x text-primary"></i>
                    </div>
                    <h5 class="card-title"><?php echo htmlspecialchars($admin->username); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($admin->email); ?></p>
                    <p class="text-muted">
                        <small>Administrator</small>
                    </p>
                    <p class="text-muted">
                        <small>Member since <?php echo date('F Y', strtotime($admin->created_at)); ?></small>
                    </p>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><i class="fas fa-box text-primary me-2"></i>Products</span>
                        <strong><?php echo $stats->total_products; ?></strong>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><i class="fas fa-shopping-cart text-success me-2"></i>Orders</span>
                        <strong><?php echo $stats->total_orders; ?></strong>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><i class="fas fa-users text-info me-2"></i>Users</span>
                        <strong><?php echo $stats->total_users; ?></strong>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><i class="fas fa-tags text-warning me-2"></i>Categories</span>
                        <strong><?php echo $stats->total_categories; ?></strong>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-calendar-day text-accent me-2"></i>Today's Orders</span>
                        <strong class="text-accent"><?php echo $today_activity->today_orders; ?></strong>
                    </div>
                </div>
            </div>

            <!-- Account Info -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Account Information</h6>
                </div>
                <div class="card-body">
                    <p><strong>Admin ID:</strong> <?php echo $admin->id; ?></p>
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($admin->username); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($admin->email); ?></p>
                    <p><strong>Account Created:</strong> <?php echo date('M j, Y g:i A', strtotime($admin->created_at)); ?></p>
                    <p><strong>Last Login:</strong> <span class="text-success">Active Now</span></p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <!-- Update Profile -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Update Profile Information</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username *</label>
                                <input type="text" class="form-control" name="username" 
                                       value="<?php echo htmlspecialchars($admin->username); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address *</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo htmlspecialchars($admin->email); ?>" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Change Password</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-3">
                            <label class="form-label">Current Password *</label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">New Password *</label>
                                <input type="password" class="form-control" name="new_password" 
                                       minlength="6" required>
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirm New Password *</label>
                                <input type="password" class="form-control" name="confirm_password" 
                                       minlength="6" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </form>
                </div>
            </div>

            <!-- Security Settings -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Security & Privacy</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Account Security</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Strong password protection
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Secure admin session
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Protected admin panel access
                                </li>
                            </ul>
                        </div>
                        
                        <div class="col-md-6">
                            <h6>Privacy Settings</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-shield-alt text-info me-2"></i>
                                    Admin data encryption
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-lock text-info me-2"></i>
                                    Secure database connections
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-user-shield text-info me-2"></i>
                                    Role-based access control
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <a href="products.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-box"></i><br>
                                <small>Manage Products</small>
                            </a>
                        </div>
                        
                        <div class="col-md-3 mb-2">
                            <a href="orders.php" class="btn btn-outline-success w-100">
                                <i class="fas fa-shopping-cart"></i><br>
                                <small>View Orders</small>
                            </a>
                        </div>
                        
                        <div class="col-md-3 mb-2">
                            <a href="users.php" class="btn btn-outline-info w-100">
                                <i class="fas fa-users"></i><br>
                                <small>Manage Users</small>
                            </a>
                        </div>
                        
                        <div class="col-md-3 mb-2">
                            <a href="reports.php" class="btn btn-outline-warning w-100">
                                <i class="fas fa-chart-bar"></i><br>
                                <small>View Reports</small>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Password confirmation validation
document.addEventListener('DOMContentLoaded', function() {
    const passwordForm = document.querySelector('form[action*="change_password"]');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            const newPassword = document.querySelector('input[name="new_password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match!');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        });
    }
});

// Real-time password matching
document.querySelector('input[name="confirm_password"]')?.addEventListener('input', function() {
    const newPassword = document.querySelector('input[name="new_password"]').value;
    const confirmPassword = this.value;
    
    if (confirmPassword && newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});
</script>

<?php include 'includes/admin_footer.php'; ?>
