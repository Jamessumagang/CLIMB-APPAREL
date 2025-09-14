<?php
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['id'], $input['name'], $input['price'], $input['size'], $input['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate input
$productId = (int)$input['id'];
$productName = trim($input['name']);
$productPrice = (float)$input['price'];
$size = trim($input['size']);
$quantity = (int)$input['quantity'];

if ($productId <= 0 || $quantity <= 0 || $productPrice < 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product data']);
    exit;
}

// Initialize cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Create unique cart item key (product_id + size)
$cartKey = $productId . '_' . $size;

// Check if item already exists in cart
if (isset($_SESSION['cart'][$cartKey])) {
    // Update quantity
    $_SESSION['cart'][$cartKey]['quantity'] += $quantity;
} else {
    // Add new item to cart
    $_SESSION['cart'][$cartKey] = [
        'id' => $productId,
        'name' => $productName,
        'price' => $productPrice,
        'size' => $size,
        'quantity' => $quantity
    ];
}

// Calculate total items in cart
$totalItems = 0;
foreach ($_SESSION['cart'] as $item) {
    $totalItems += $item['quantity'];
}

echo json_encode([
    'success' => true,
    'message' => 'Item added to cart',
    'totalItems' => $totalItems
]);
?>
