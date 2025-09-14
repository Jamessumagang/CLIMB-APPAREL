<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

// Get form data
$email = $_POST['email'] ?? '';
$firstname = $_POST['firstname'] ?? '';
$lastname = $_POST['lastname'] ?? '';
$address = $_POST['address'] ?? '';
$apartment = $_POST['apartment'] ?? '';
$postal_code = $_POST['postal_code'] ?? '';
$municipality = $_POST['municipality'] ?? '';
$barangay = $_POST['barangay'] ?? '';
$city = $_POST['city'] ?? '';
$phone = $_POST['phone'] ?? '';
$payment_method = $_POST['payment_method'] ?? 'cod';

// Get cart items and total amount
$cart_items = json_decode($_POST['cart_items'] ?? '[]', true);
$total_amount = floatval($_POST['total_amount'] ?? 0);

// Generate unique reference number
$reference_number = 'JHMZ-' . date('Ymd') . '-' . rand(1000, 9999);

// Handle file upload for payment screenshot
$payment_screenshot = null;
if (isset($_FILES['payment_screenshot']) && $_FILES['payment_screenshot']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/payments/';
    if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }
    $file_extension = pathinfo($_FILES['payment_screenshot']['name'], PATHINFO_EXTENSION);
    $filename = 'payment_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
    $upload_path = $upload_dir . $filename;
    if (move_uploaded_file($_FILES['payment_screenshot']['tmp_name'], $upload_path)) {
        $payment_screenshot = $upload_path;
    }
}

// Ensure stock column exists BEFORE starting a transaction (avoid implicit commits)
try { $pdo->exec("ALTER TABLE products ADD COLUMN stock INT NOT NULL DEFAULT 0"); } catch (Exception $e) {}

try {
    // Start transaction
    $pdo->beginTransaction();

    // Insert order into database
    $stmt = $pdo->prepare("\r
        INSERT INTO orders (\r
            user_id, email, firstname, lastname, address, apartment, \r
            postal_code, municipality, barangay, city, phone, \r
            payment_method, payment_screenshot, reference_number, \r
            total_amount, payment_status, created_at\r
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())\r
    ");
    $stmt->execute([
        $_SESSION['user_id'], $email, $firstname, $lastname, $address, $apartment,
        $postal_code, $municipality, $barangay, $city, $phone,
        $payment_method, $payment_screenshot, $reference_number,
        $total_amount, 'Pending'
    ]);

    $order_id = $pdo->lastInsertId();

    // Insert order items and decrement stock atomically
    $insItem = $pdo->prepare("\r
        INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, size, image_url)\r
        VALUES (?, ?, ?, ?, ?, ?, ?)\r
    ");
    $lock = $pdo->prepare("SELECT stock, name, price, image_url FROM products WHERE id = ? FOR UPDATE");
    $dec = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

    foreach ($cart_items as $item) {
        $pid = (int)($item['id'] ?? 0);
        $qty = max(1, (int)($item['quantity'] ?? 1));
        $size = $item['size'] ?? null;
        if ($pid <= 0) { throw new Exception('Invalid product'); }
        // Lock the product row and verify stock
        $lock->execute([$pid]);
        $prow = $lock->fetch();
        if (!$prow) { throw new Exception('Product not found'); }
        $available = (int)($prow['stock'] ?? 0);
        $pname = $item['name'] ?? ($prow['name'] ?? 'Product');
        $pprice = $item['price'] ?? ($prow['price'] ?? 0);
        $pimg = $item['image_url'] ?? ($prow['image_url'] ?? null);
        if ($available < $qty) { throw new Exception('Insufficient stock for ' . $pname); }
        // Insert order item using locked product data as fallback
        $insItem->execute([$order_id, $pid, $pname, $pprice, $qty, $size, $pimg]);
        // Decrement stock
        $dec->execute([$qty, $pid, $qty]);
        if ($dec->rowCount() === 0) { throw new Exception('Failed to update stock for ' . $pname); }
    }

    // Clear cart after successful order
    unset($_SESSION['cart']);

    // Commit transaction
    if ($pdo->inTransaction()) { $pdo->commit(); }

    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully!',
        'order_id' => $order_id,
        'reference_number' => $reference_number
    ]);

} catch (Exception $e) {
    // Rollback transaction on error (only if active)
    try { if ($pdo->inTransaction()) { $pdo->rollBack(); } } catch (Exception $ignored) {}
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>