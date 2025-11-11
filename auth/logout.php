<?php
require_once '../config/config.php';

// Destroy session and redirect
session_destroy();
setFlashMessage('success', 'You have been logged out successfully');
redirect('index.php');
?>
