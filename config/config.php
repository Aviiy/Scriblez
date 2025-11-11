<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Site configuration
define('SITE_NAME', 'Scriblez');
define('SITE_TAGLINE', 'Wear Your Story');
define('SITE_URL', 'http://localhost/Scriblez');
define('SITE_EMAIL', 'info@scriblez.com');

// Directory paths
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('ASSETS_PATH', SITE_URL . '/assets');
define('UPLOAD_PATH', ROOT_PATH . '/assets/images/uploads');
define('PRODUCT_IMAGE_PATH', ROOT_PATH . '/assets/images/products');

// Include database
require_once 'database.php';

// Helper functions
function redirect($page) {
    header('Location: ' . SITE_URL . '/' . $page);
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['admin_id']);
}

function getCurrentUser() {
    if (isLoggedIn()) {
        $db = new Database();
        $db->query('SELECT * FROM users WHERE id = :id');
        $db->bind(':id', $_SESSION['user_id']);
        return $db->single();
    }
    return null;
}

function formatPrice($price) {
    return '₹' . number_format($price, 0);
}

function generateOrderNumber() {
    return 'SCR' . date('Y') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Flash message system
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

// Cart functions
function getCartCount() {
    if (!isLoggedIn()) return 0;
    
    $db = new Database();
    $db->query('SELECT SUM(quantity) as total FROM cart WHERE user_id = :user_id');
    $db->bind(':user_id', $_SESSION['user_id']);
    $result = $db->single();
    return $result ? $result->total : 0;
}

function addToCart($product_id, $quantity = 1, $size = null, $color = null) {
    if (!isLoggedIn()) return false;
    
    $db = new Database();
    
    // Check if item already exists in cart
    $db->query('SELECT * FROM cart WHERE user_id = :user_id AND product_id = :product_id AND size = :size AND color = :color');
    $db->bind(':user_id', $_SESSION['user_id']);
    $db->bind(':product_id', $product_id);
    $db->bind(':size', $size);
    $db->bind(':color', $color);
    $existing = $db->single();
    
    if ($existing) {
        // Update quantity
        $db->query('UPDATE cart SET quantity = quantity + :quantity WHERE id = :id');
        $db->bind(':quantity', $quantity);
        $db->bind(':id', $existing->id);
    } else {
        // Insert new item
        $db->query('INSERT INTO cart (user_id, product_id, quantity, size, color) VALUES (:user_id, :product_id, :quantity, :size, :color)');
        $db->bind(':user_id', $_SESSION['user_id']);
        $db->bind(':product_id', $product_id);
        $db->bind(':quantity', $quantity);
        $db->bind(':size', $size);
        $db->bind(':color', $color);
    }
    
    return $db->execute();
}

// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
