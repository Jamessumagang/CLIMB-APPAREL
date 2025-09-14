<?php
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['action'])) {
    echo json_encode(['success' => false, 'message' => 'Missing action']);
    exit;
}

$action = $input['action'];

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'update':
        if (!isset($input['key'], $input['quantity'])) {
            echo json_encode(['success' => false, 'message' => 'Missing key or quantity']);
            exit;
        }
        
        $key = $input['key'];
        $quantity = (int)$input['quantity'];
        
        if ($quantity < 1) {
            $quantity = 1;
        }
        if ($quantity > 10) {
            $quantity = 10;
        }
        
        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['quantity'] = $quantity;
            echo json_encode(['success' => true, 'message' => 'Quantity updated']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Item not found in cart']);
        }
        break;
        
    case 'remove':
        if (!isset($input['key'])) {
            echo json_encode(['success' => false, 'message' => 'Missing key']);
            exit;
        }
        
        $key = $input['key'];
        
        if (isset($_SESSION['cart'][$key])) {
            unset($_SESSION['cart'][$key]);
            echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Item not found in cart']);
        }
        break;
        
    case 'clear':
        $_SESSION['cart'] = [];
        echo json_encode(['success' => true, 'message' => 'Cart cleared']);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
