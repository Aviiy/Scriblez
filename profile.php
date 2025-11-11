<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    redirect('auth/login.php?redirect=profile.php');
}

$user = getCurrentUser();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name']);
    $address = sanitizeInput($_POST['address']);
    $phone = sanitizeInput($_POST['phone']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    // Password change validation
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = 'Current password is required to change password';
        } elseif (!verifyPassword($current_password, $user->password)) {
            $errors[] = 'Current password is incorrect';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'New password must be at least 6 characters';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match';
        }
    }
    
    if (empty($errors)) {
        $db = new Database();
        
        if (!empty($new_password)) {
            // Update with new password
            $db->query('UPDATE users SET name = :name, address = :address, phone = :phone, password = :password WHERE id = :id');
            $db->bind(':password', hashPassword($new_password));
        } else {
            // Update without password change
            $db->query('UPDATE users SET name = :name, address = :address, phone = :phone WHERE id = :id');
        }
        
        $db->bind(':name', $name);
        $db->bind(':address', $address);
        $db->bind(':phone', $phone);
        $db->bind(':id', $_SESSION['user_id']);
        
        if ($db->execute()) {
            $_SESSION['user_name'] = $name;
            setFlashMessage('success', 'Profile updated successfully!');
            redirect('profile.php');
        } else {
            $errors[] = 'Failed to update profile';
        }
    }
    
    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

$pageTitle = 'My Profile - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-lg-3">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-user-circle fa-4x text-muted mb-3"></i>
                    <h5><?php echo $user->name; ?></h5>
                    <p class="text-muted"><?php echo $user->email; ?></p>
                </div>
            </div>
            
            <div class="list-group mt-3">
                <a href="profile.php" class="list-group-item list-group-item-action active">
                    <i class="fas fa-user me-2"></i> Profile
                </a>
                <a href="orders.php" class="list-group-item list-group-item-action">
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
            <h2 class="mb-4">My Profile</h2>
            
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
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Personal Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" class="form-control" name="name" 
                                       value="<?php echo $user->name; ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?php echo $user->email; ?>" readonly>
                                <small class="text-muted">Email cannot be changed</small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" name="phone" 
                                   value="<?php echo $user->phone ?: ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="3" 
                                      placeholder="Enter your address"><?php echo $user->address ?: ''; ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Change Password</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" class="form-control" name="current_password">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" name="new_password" minlength="6">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" name="confirm_password" minlength="6">
                            </div>
                        </div>
                        
                        <small class="text-muted">Leave blank if you don't want to change your password</small>
                    </div>
                </div>
                
                <div class="mt-4">
                    <button type="submit" class="btn btn-dark">Update Profile</button>
                    <a href="index.php" class="btn btn-outline-dark ms-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
