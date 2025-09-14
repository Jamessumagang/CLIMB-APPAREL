<?php
session_start();

echo "<h2>Cart Debug Information</h2>";

echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Cart Contents:</h3>";
if (isset($_SESSION['cart'])) {
    echo "<pre>";
    print_r($_SESSION['cart']);
    echo "</pre>";
    
    $totalItems = 0;
    foreach ($_SESSION['cart'] as $item) {
        $totalItems += $item['quantity'];
    }
    echo "<p><strong>Total Items in Cart: " . $totalItems . "</strong></p>";
} else {
    echo "<p>No cart found in session.</p>";
}

echo "<h3>Test Add to Cart:</h3>";
echo '<form method="post">
    <input type="hidden" name="test_add" value="1">
    <button type="submit">Add Test Item to Cart</button>
</form>';

if (isset($_POST['test_add'])) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    $_SESSION['cart']['test_1_M'] = [
        'id' => 1,
        'name' => 'Test Product',
        'price' => 699.00,
        'size' => 'M',
        'quantity' => 1
    ];
    
    echo "<p style='color: green;'>Test item added to cart!</p>";
    echo "<script>setTimeout(function(){ location.reload(); }, 1000);</script>";
}

echo "<h3>Clear Cart:</h3>";
echo '<form method="post">
    <input type="hidden" name="clear_cart" value="1">
    <button type="submit">Clear Cart</button>
</form>';

if (isset($_POST['clear_cart'])) {
    unset($_SESSION['cart']);
    echo "<p style='color: red;'>Cart cleared!</p>";
    echo "<script>setTimeout(function(){ location.reload(); }, 1000);</script>";
}
?>
