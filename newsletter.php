<?php
require_once 'config/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitizeInput($_POST['email']);
    
    if (empty($email) || !validateEmail($email)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
        exit;
    }
    
    $db = new Database();
    
    // Check if email already exists
    $db->query('SELECT id FROM newsletter_subscribers WHERE email = :email');
    $db->bind(':email', $email);
    if ($db->single()) {
        echo json_encode(['success' => false, 'message' => 'Email already subscribed']);
        exit;
    }
    
    // Add to newsletter
    $db->query('INSERT INTO newsletter_subscribers (email) VALUES (:email)');
    $db->bind(':email', $email);
    
    if ($db->execute()) {
        echo json_encode(['success' => true, 'message' => 'Successfully subscribed to newsletter!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Subscription failed. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
