<?php
session_start();

header('Content-Type: application/json');

$count = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    // Count unique products (items) instead of total quantity
    $count = count($_SESSION['cart']);
}

echo json_encode(['count' => $count]);
?>
