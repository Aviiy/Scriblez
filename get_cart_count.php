<?php
require_once 'config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['count' => 0]);
    exit;
}

$count = getCartCount();
echo json_encode(['count' => $count]);
?>
