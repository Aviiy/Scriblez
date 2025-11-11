<?php
require_once '../config/config.php';

// Clear admin session
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['admin_email']);

setFlashMessage('success', 'You have been logged out successfully');
redirect('admin/login.php');
?>
