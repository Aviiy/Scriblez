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
        
        if (!$product_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid product']);
            exit;
        }
        
        // Check if product exists
        $db->query('SELECT id FROM products WHERE id = :id AND status = "active"');
        $db->bind(':id', $product_id);
        if (!$db->single()) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }
        
        // Check if already in wishlist
        $db->query('SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id');
        $db->bind(':user_id', $_SESSION['user_id']);
        $db->bind(':product_id', $product_id);
        if ($db->single()) {
            echo json_encode(['success' => false, 'message' => 'Product already in wishlist']);
            exit;
        }
        
        // Add to wishlist
        $db->query('INSERT INTO wishlist (user_id, product_id) VALUES (:user_id, :product_id)');
        $db->bind(':user_id', $_SESSION['user_id']);
        $db->bind(':product_id', $product_id);
        
        if ($db->execute()) {
            echo json_encode(['success' => true, 'message' => 'Added to wishlist']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add to wishlist']);
        }
        break;
        
    case 'remove':
        $wishlist_id = (int)($_POST['wishlist_id'] ?? 0);
        
        if (!$wishlist_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid wishlist item']);
            exit;
        }
        
        // Verify wishlist item belongs to user
        $db->query('SELECT id FROM wishlist WHERE id = :id AND user_id = :user_id');
        $db->bind(':id', $wishlist_id);
        $db->bind(':user_id', $_SESSION['user_id']);
        if (!$db->single()) {
            echo json_encode(['success' => false, 'message' => 'Wishlist item not found']);
            exit;
        }
        
        // Remove from wishlist
        $db->query('DELETE FROM wishlist WHERE id = :id');
        $db->bind(':id', $wishlist_id);
        
        if ($db->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove from wishlist']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
