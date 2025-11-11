<?php
require_once 'config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$action = $_POST['action'] ?? '';
$db = new Database();

switch ($action) {
    case 'add':
        $product_id = (int)($_POST['product_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 1);
        $size = $_POST['size'] ?? null;
        $color = $_POST['color'] ?? null;
        
        if (!$product_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid product']);
            exit;
        }
        
        // Check if product exists and is in stock
        $db->query('SELECT * FROM products WHERE id = :id AND status = "active"');
        $db->bind(':id', $product_id);
        $product = $db->single();
        
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }
        
        if ($product->stock_quantity < $quantity) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            exit;
        }
        
        // Check if item already exists in cart
        $db->query('SELECT * FROM cart WHERE user_id = :user_id AND product_id = :product_id AND size = :size AND color = :color');
        $db->bind(':user_id', $_SESSION['user_id']);
        $db->bind(':product_id', $product_id);
        $db->bind(':size', $size);
        $db->bind(':color', $color);
        $existing = $db->single();
        
        if ($existing) {
            // Update quantity
            $new_quantity = $existing->quantity + $quantity;
            if ($new_quantity > $product->stock_quantity) {
                echo json_encode(['success' => false, 'message' => 'Cannot add more items. Stock limit reached.']);
                exit;
            }
            
            $db->query('UPDATE cart SET quantity = :quantity WHERE id = :id');
            $db->bind(':quantity', $new_quantity);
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
        
        if ($db->execute()) {
            echo json_encode(['success' => true, 'message' => 'Item added to cart']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add item to cart']);
        }
        break;
        
    case 'update':
        $cart_id = (int)($_POST['cart_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 1);
        
        if (!$cart_id || $quantity < 1) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }
        
        // Verify cart item belongs to user
        $db->query('SELECT c.*, p.stock_quantity FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = :id AND c.user_id = :user_id');
        $db->bind(':id', $cart_id);
        $db->bind(':user_id', $_SESSION['user_id']);
        $cart_item = $db->single();
        
        if (!$cart_item) {
            echo json_encode(['success' => false, 'message' => 'Cart item not found']);
            exit;
        }
        
        if ($quantity > $cart_item->stock_quantity) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            exit;
        }
        
        $db->query('UPDATE cart SET quantity = :quantity WHERE id = :id');
        $db->bind(':quantity', $quantity);
        $db->bind(':id', $cart_id);
        
        if ($db->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update cart']);
        }
        break;
        
    case 'remove':
        $cart_id = (int)($_POST['cart_id'] ?? 0);
        
        if (!$cart_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid cart item']);
            exit;
        }
        
        // Verify cart item belongs to user
        $db->query('SELECT * FROM cart WHERE id = :id AND user_id = :user_id');
        $db->bind(':id', $cart_id);
        $db->bind(':user_id', $_SESSION['user_id']);
        $cart_item = $db->single();
        
        if (!$cart_item) {
            echo json_encode(['success' => false, 'message' => 'Cart item not found']);
            exit;
        }
        
        $db->query('DELETE FROM cart WHERE id = :id');
        $db->bind(':id', $cart_id);
        
        if ($db->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove item']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
