<?php
session_start();
require_once 'config/database.php';

$cartItems = [];
$totalAmount = 0;
$user_firstname = '';
$user_lastname = '';
$user_email = '';

// Get user information if logged in
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT firstname, lastname, email FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            $user_firstname = $user['firstname'];
            $user_lastname = $user['lastname'];
            $user_email = $user['email'];
        }
    } catch(PDOException $e) {
        // If error, keep empty values
    }
}

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $allCartItems = $_SESSION['cart'];
    
    // Check if there are selected items from cart selection
    $selectedKeys = [];
    if (isset($_GET['selected'])) {
        $selectedKeys = explode(',', $_GET['selected']);
    }
    
    // Filter cart items based on selection
    if (!empty($selectedKeys)) {
        $cartItems = array_intersect_key($allCartItems, array_flip($selectedKeys));
    } else {
        $cartItems = $allCartItems;
    }
    
    // Get product images from database for cart items
    foreach ($cartItems as $key => $item) {
        try {
            $stmt = $pdo->prepare("SELECT image_url FROM products WHERE id = ?");
            $stmt->execute([$item['id']]);
            $product = $stmt->fetch();
            
            if ($product) {
                $cartItems[$key]['image_url'] = $product['image_url'];
            }
        } catch(PDOException $e) {
            // If error, keep cart item without image
        }
        
        // Calculate total amount
        $totalAmount += $item['price'] * $item['quantity'];
    }
}

// Redirect to cart if empty
if (empty($cartItems)) {
    header('Location: cart.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - JHMZ</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #fff;
            color: #000;
        }

        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background-color: #fff;
            border-bottom: 1px solid #e0e0e0;
            z-index: 1000;
            padding: 15px 0;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            min-height: 70px;
        }

        .nav-left {
            display: flex;
            gap: 30px;
        }

        .nav-link {
            text-decoration: none;
            color: #000;
            font-weight: bold;
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: transform 0.2s ease;
        }

        .nav-link:hover {
            transform: scale(1.1);
        }

        .logo {
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logo img {
            height: 75px;
            width: 80px;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .nav-right {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-icon {
            width: 24px;
            height: 24px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-icon:hover {
            transform: scale(1.2);
            opacity: 0.8;
        }

        .nav-icon.profile-icon {
            color: #000;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #000;
            color: #fff;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .main-content {
            margin-top: 100px;
            padding: 40px 20px;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        .checkout-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
            max-width: 1000px;
            margin: 0 auto;
        }

        .checkout-form {
            background: #fff;
        }

        .form-section {
            margin-bottom: 40px;
        }

        .form-section h2 {
            font-size: 18px;
            font-weight: bold;
            color: #000;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .login-link {
            color: #000;
            text-decoration: underline;
            font-size: 14px;
            font-weight: normal;
        }

        .login-link:hover {
            color: #666;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-row.full {
            grid-template-columns: 1fr;
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: #000;
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="email"],
        input[type="tel"],
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            font-size: 14px;
            background: #fff;
            transition: border-color 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="tel"]:focus,
        select:focus {
            outline: none;
            border-color: #000;
        }

        .payment-options {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 15px;
        }

        .payment-option {
            display: flex;
            align-items: center;
            gap: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .payment-option:hover {
            border-color: #000;
            background-color: #f8f8f8;
        }

        .payment-option input[type="radio"]:checked + label .payment-method {
            background-color: #f0f0f0;
        }

        input[type="radio"] {
            width: 18px;
            height: 18px;
            accent-color: #000;
            margin: 0;
        }

        .payment-option label {
            margin-bottom: 0;
            font-size: 14px;
            cursor: pointer;
            width: 100%;
        }

        .payment-method {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 5px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .payment-icon {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
            color: #fff;
            background: #666;
            flex-shrink: 0;
        }

        .gcash-icon {
            background: linear-gradient(135deg, #007bff, #0056b3);
        }

        .paymaya-icon {
            background: linear-gradient(135deg, #ff6b35, #e55a2b);
        }

        .payment-details {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .payment-name {
            font-weight: 600;
            font-size: 16px;
            color: #000;
        }

        .payment-desc {
            font-size: 13px;
            color: #666;
        }

        .payment-details-section {
            margin-top: 20px;
            padding: 20px;
            background: #f8f8f8;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }

        .payment-info h3 {
            font-size: 16px;
            font-weight: 600;
            color: #000;
            margin-bottom: 10px;
        }

        .payment-info p {
            font-size: 14px;
            color: #666;
            line-height: 1.5;
        }

        .screenshot-upload-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        .screenshot-upload-section h4 {
            font-size: 16px;
            font-weight: 600;
            color: #000;
            margin-bottom: 10px;
        }

        .upload-instruction {
            font-size: 13px;
            color: #666;
            margin-bottom: 15px;
            font-style: italic;
        }

        .file-upload-container {
            margin-bottom: 15px;
        }

        .file-upload-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            background: #f8f8f8;
            border: 2px dashed #ccc;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            color: #666;
            width: 100%;
            justify-content: center;
        }

        .file-upload-btn:hover {
            border-color: #000;
            background: #f0f0f0;
            color: #000;
        }

        .file-upload-btn svg {
            flex-shrink: 0;
        }

        .image-preview {
            position: relative;
            margin-top: 15px;
            text-align: center;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .remove-image-btn {
            position: absolute;
            top: -10px;
            right: -10px;
            background: #ff4444;
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .remove-image-btn:hover {
            background: #cc0000;
            transform: scale(1.1);
        }

        .qr-code-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        .qr-code-section h4 {
            font-size: 16px;
            font-weight: 600;
            color: #000;
            margin-bottom: 15px;
            text-align: center;
        }

        .qr-code-container {
            text-align: center;
            background: #f8f8f8;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }

        .qr-code-wrapper {
            display: inline-block;
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        .qr-code-image {
            width: 200px;
            height: 200px;
            border-radius: 4px;
        }

        .qr-instruction {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
            font-weight: 500;
        }

        .payment-details-qr {
            background: #fff;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #e0e0e0;
            text-align: left;
            max-width: 300px;
            margin: 0 auto;
        }

        .payment-details-qr p {
            margin: 5px 0;
            font-size: 14px;
            color: #333;
        }

        .payment-details-qr strong {
            color: #000;
        }

        .qr-placeholder {
            width: 200px;
            height: 200px;
            background: #f0f0f0;
            border: 2px dashed #ccc;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
        }

        .qr-placeholder-content {
            text-align: center;
        }

        .qr-placeholder-text {
            font-size: 14px;
            font-weight: 600;
            color: #666;
            margin: 10px 0 5px 0;
        }

        .qr-placeholder-subtext {
            font-size: 12px;
            color: #999;
            margin: 0;
        }

        .qr-code-image {
            width: 200px;
            height: 200px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            object-fit: contain;
        }

        .pay-now-btn {
            width: 100%;
            background-color: #000;
            color: #fff;
            padding: 15px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 20px;
        }

        .pay-now-btn:hover:not(:disabled) {
            background-color: #333;
            transform: translateY(-2px);
        }

        .pay-now-btn:disabled {
            background-color: #ccc;
            color: #666;
            cursor: not-allowed;
            transform: none;
            opacity: 0.5;
        }

        .pay-now-btn:disabled:hover {
            background-color: #ccc;
            transform: none;
        }

        .order-summary {
            background: #f8f8f8;
            padding: 30px;
            border-radius: 8px;
            height: fit-content;
        }

        .order-item {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }

        .order-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .order-item-image {
            width: 80px;
            height: 80px;
            background: #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
            flex-shrink: 0;
        }

        .order-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        

        .order-item-details h3 {
            font-size: 16px;
            font-weight: 600;
            color: #000;
            margin-bottom: 5px;
        }

        .order-item-details p {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }

        .order-item-price {
            font-size: 16px;
            font-weight: 600;
            color: #000;
        }

        .summary-totals {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .summary-total {
            font-weight: bold;
            font-size: 16px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #e0e0e0;
        }

        .shipping-note {
            color: #666;
            font-style: italic;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-left {
                gap: 20px;
            }
            
            .logo img {
                height: 60px;
                width: 65px;
            }
            
            .checkout-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .payment-options {
                gap: 10px;
            }
            
            .payment-option {
                padding: 12px;
            }
            
            .payment-icon {
                width: 40px;
                height: 40px;
                font-size: 14px;
            }
            
            .payment-name {
                font-size: 14px;
            }
            
            .payment-desc {
                font-size: 12px;
            }
            
            .qr-code-image {
                width: 150px;
                height: 150px;
            }
            
            .qr-code-container {
                padding: 15px;
            }
            
            .payment-details-qr {
                max-width: 250px;
            }
            
            .main-content {
                padding: 20px 15px;
            }
        }

        /* Custom Alert Styles */
        .custom-alert {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #fff;
            border: 2px solid #000;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            z-index: 10000;
            min-width: 300px;
            max-width: 400px;
            text-align: center;
            animation: alertSlideIn 0.3s ease-out;
        }

        .custom-alert-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            animation: fadeIn 0.3s ease-out;
        }

        .custom-alert-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 20px;
            background: #000;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 24px;
            font-weight: bold;
        }

        .custom-alert-title {
            font-size: 20px;
            font-weight: bold;
            color: #000;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .custom-alert-message {
            font-size: 16px;
            color: #666;
            margin-bottom: 25px;
            line-height: 1.4;
        }

        .custom-alert-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .custom-alert-btn {
            padding: 12px 24px;
            border: 2px solid #000;
            background: #fff;
            color: #000;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 4px;
            min-width: 100px;
        }

        .custom-alert-btn:hover {
            background: #000;
            color: #fff;
            transform: translateY(-2px);
        }

        .custom-alert-btn.primary {
            background: #000;
            color: #fff;
        }

        .custom-alert-btn.primary:hover {
            background: #333;
        }

        .custom-alert-btn.danger {
            background: #ff4444;
            color: #fff;
            border-color: #ff4444;
        }

        .custom-alert-btn.danger:hover {
            background: #cc0000;
            border-color: #cc0000;
        }

        @keyframes alertSlideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -60%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes alertSlideOut {
            from {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
            to {
                opacity: 0;
                transform: translate(-50%, -40%);
            }
        }

        @keyframes fadeOut {
            from {
                opacity: 1;
            }
            to {
                opacity: 0;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <nav class="nav-left">
                <a href="index.php" class="nav-link">HOME</a>
                <a href="products.php" class="nav-link">PRODUCTS</a>
            </nav>
            
            <a href="index.php" class="logo">
                <img src="./images/jhmz.png" alt="JHMZ" />
            </a>
            
            <div class="nav-right">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span style="color: #000; font-size: 14px; font-weight: 600; margin-right: 10px;">
                        Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                    </span>
                    <a href="my_orders.php" title="My Orders">
                        <svg class="nav-icon profile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </a>
                    <a href="logout.php" style="color: #000; text-decoration: none; font-size: 14px; font-weight: 600; padding: 8px 16px; border: 1px solid #000; border-radius: 4px; transition: all 0.3s ease;">
                        Logout
                    </a>
                <?php else: ?>
                    <a href="login.php">
                        <svg class="nav-icon profile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </a>
                <?php endif; ?>
                
                <a href="cart.php" class="nav-icon" style="position: relative;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <?php if (!empty($cartItems)): ?>
                        <span class="cart-count"><?php echo array_sum(array_column($cartItems, 'quantity')); ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="checkout-container">
            <div class="checkout-form">
                <form id="checkoutForm" method="POST" action="process_checkout.php">
                    <!-- Contact Information -->
                    <div class="form-section">
                        <h2>
                            Contact
                            <a href="login.php" class="login-link">Login</a>
                        </h2>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($user_email); ?>" <?php echo isset($_SESSION['user_id']) ? 'readonly style="background-color: #f5f5f5; cursor: not-allowed;"' : ''; ?>>
                        </div>
                    </div>

                    <!-- Delivery Information -->
                    <div class="form-section">
                        <h2>Delivery</h2>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="firstname">Firstname</label>
                                <input type="text" id="firstname" name="firstname" required value="<?php echo htmlspecialchars($user_firstname); ?>" <?php echo isset($_SESSION['user_id']) ? 'readonly style="background-color: #f5f5f5; cursor: not-allowed;"' : ''; ?>>
                            </div>
                            <div class="form-group">
                                <label for="lastname">Lastname</label>
                                <input type="text" id="lastname" name="lastname" required value="<?php echo htmlspecialchars($user_lastname); ?>" <?php echo isset($_SESSION['user_id']) ? 'readonly style="background-color: #f5f5f5; cursor: not-allowed;"' : ''; ?>>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="address">Street, apartment, suite, etc</label>
                            <input type="text" id="address" name="address" required>
                        </div>
                        <div class="form-group">
                            <label for="apartment">Apartment, suite, etc (Optional)</label>
                            <input type="text" id="apartment" name="apartment">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="postal_code">Postal code</label>
                                <input type="text" id="postal_code" name="postal_code" required inputmode="numeric" pattern="[0-9]{4,}" minlength="4" placeholder="At least 4 digits" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                            </div>
                            <div class="form-group">
                                <label for="municipality">Municipality</label>
                                <input type="text" id="municipality" name="municipality" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="barangay">Barangay</label>
                            <input type="text" id="barangay" name="barangay" required>
                        </div>
                        <div class="form-group">
                            <label for="city">City</label>
                            <input type="text" id="city" name="city" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="tel" id="phone" name="phone" required inputmode="numeric" pattern="[0-9]{11}" minlength="11" maxlength="11" placeholder="11-digit number" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                        </div>
                    </div>

                    <!-- Payment Information -->
                    <div class="form-section">
                        <h2>Payment</h2>
                        <div class="payment-options">
                            <div class="payment-option">
                                <input type="radio" id="cod" name="payment_method" value="cod" checked>
                                <label for="cod">
                                    <div class="payment-method">
                                        <div class="payment-icon">💰</div>
                                        <div class="payment-details">
                                            <span class="payment-name">Cash on Delivery</span>
                                            <span class="payment-desc">Pay when you receive your order</span>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="payment-option">
                                <input type="radio" id="gcash" name="payment_method" value="gcash">
                                <label for="gcash">
                                    <div class="payment-method">
                                        <div class="payment-icon gcash-icon">GC</div>
                                        <div class="payment-details">
                                            <span class="payment-name">GCash</span>
                                            <span class="payment-desc">Pay via GCash mobile wallet</span>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="payment-option">
                                <input type="radio" id="paymaya" name="payment_method" value="paymaya">
                                <label for="paymaya">
                                    <div class="payment-method">
                                        <div class="payment-icon paymaya-icon">PM</div>
                                        <div class="payment-details">
                                            <span class="payment-name">PayMaya</span>
                                            <span class="payment-desc">Pay via PayMaya mobile wallet</span>
                                        </div>
                                    </div>
                                </label>
                            </div> 
                        </div>
                        
                        <!-- Payment Details Section -->
                        <div id="paymentDetails" class="payment-details-section" style="display: none;">
                            <div class="payment-info">
                                <h3 id="paymentTitle">Payment Instructions</h3>
                                <div id="paymentInstructions">
                                    <p id="paymentText">Please follow the instructions below to complete your payment.</p>
                                </div>
                                
                                <!-- QR Code Section -->
                                <div id="qrCodeSection" class="qr-code-section" style="display: none;">
                                    <h4>Scan QR Code to Pay</h4>
                                    <div class="qr-code-container">
                                        <div class="qr-code-wrapper">
                                            <img src="./images/qrcode.jpeg" alt="GCash QR Code" class="qr-code-image">
                                        </div>
                                        <p class="qr-instruction">Scan this QR code with your GCash app to pay instantly</p>
                                        <div class="payment-details-qr">
                                            <p><strong>GCash Number:</strong> 09927904755</p>
                                            <p><strong>Amount:</strong> <span id="qrAmount"><?php echo number_format($totalAmount, 2); ?> PHP</span></p>
                                            <p><strong>Reference:</strong> <span id="qrReference">Order #<?php echo time(); ?></span></p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Screenshot Upload Section -->
                                <div id="screenshotSection" class="screenshot-upload-section" style="display: none;">
                                    <h4>Payment Proof</h4>
                                    <p class="upload-instruction">Please upload a screenshot of your payment confirmation as proof of payment.</p>
                                    
                                    <div class="file-upload-container">
                                        <input type="file" id="paymentScreenshot" name="payment_screenshot" accept="image/*" style="display: none;">
                                        <label for="paymentScreenshot" class="file-upload-btn">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14,2 14,8 20,8"></polyline>
                                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                                <polyline points="10,9 9,9 8,9"></polyline>
                                            </svg>
                                            <span id="uploadText">Choose Screenshot</span>
                                        </label>
                                    </div>
                                    
                                    <div id="imagePreview" class="image-preview" style="display: none;">
                                        <img id="previewImg" src="" alt="Payment Screenshot Preview">
                                        <button type="button" id="removeImage" class="remove-image-btn">Remove</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="pay-now-btn" onclick="return checkLogin()">Pay now</button>
                    </div>
                </form>
            </div>

            <div class="order-summary">
                <?php foreach ($cartItems as $item): ?>
                    <div class="order-item">
                        <div class="order-item-image">
                            <?php if (isset($item['image_url']) && $item['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                            <?php else: ?>
                                <div style="width: 100%; height: 100%; background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999; font-size: 12px;">No Image</div>
                            <?php endif; ?>
                            
                        </div>
                        <div class="order-item-details">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p>Size: <?php echo htmlspecialchars($item['size']); ?></p>
                            <p>Quantity: <?php echo (int)$item['quantity']; ?></p>
                            <div class="order-item-price"><?php echo number_format($item['price'], 2); ?> PHP</div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="summary-totals">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span><?php echo number_format($totalAmount, 2); ?> PHP</span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span class="shipping-note">Enter shipping address</span>
                    </div>
                    <div class="summary-row summary-total">
                        <span>TOTAL</span>
                        <span><?php echo number_format($totalAmount, 2); ?> PHP</span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Custom Alert HTML -->
    <div id="customAlert" class="custom-alert" style="display: none;">
        <div class="custom-alert-icon" id="alertIcon">✓</div>
        <div class="custom-alert-title" id="alertTitle">Success</div>
        <div class="custom-alert-message" id="alertMessage">Operation completed successfully!</div>
        <div class="custom-alert-buttons">
            <button class="custom-alert-btn primary" id="alertOkBtn">OK</button>
        </div>
    </div>
    <div id="customAlertOverlay" class="custom-alert-overlay" style="display: none;"></div>

    <!-- QR Code Library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    
    <script>
        // QR Code Generation
        function generateQRCode() {
            const totalAmount = <?php echo $totalAmount; ?>;
            const gcashNumber = '09927904755';
            const orderReference = 'Order #<?php echo time(); ?>';
            
            // Create payment data for GCash
            const paymentData = {
                type: 'gcash',
                number: gcashNumber,
                amount: totalAmount,
                reference: orderReference,
                description: 'JHMZ Clothing Order'
            };
            
            // Convert to GCash payment URL format
            const gcashUrl = `gcash://pay?number=${gcashNumber}&amount=${totalAmount}&reference=${encodeURIComponent(orderReference)}`;
            
            // Generate QR Code
            const qrCodeDisplay = document.getElementById('qrCodeDisplay');
            qrCodeDisplay.innerHTML = ''; // Clear previous QR code
            
            QRCode.toCanvas(qrCodeDisplay, gcashUrl, {
                width: 200,
                height: 200,
                color: {
                    dark: '#000000',
                    light: '#FFFFFF'
                },
                margin: 2,
                errorCorrectionLevel: 'M'
            }, function (error) {
                if (error) {
                    console.error('QR Code generation error:', error);
                    // Fallback to static QR code
                    qrCodeDisplay.innerHTML = `
                        <div class="qr-fallback">
                            <img src="./images/qrcode.jpeg" alt="GCash QR Code" class="qr-code-image">
                            <p class="qr-fallback-text">Scan QR code and enter amount: ₱${totalAmount.toFixed(2)}</p>
                        </div>
                    `;
                }
            });
        }

        // Custom Alert Functions
        function showCustomAlert(title, message, type = 'success', callback = null) {
            const alert = document.getElementById('customAlert');
            const overlay = document.getElementById('customAlertOverlay');
            const icon = document.getElementById('alertIcon');
            const titleEl = document.getElementById('alertTitle');
            const messageEl = document.getElementById('alertMessage');
            const okBtn = document.getElementById('alertOkBtn');

            // Set content
            titleEl.textContent = title;
            messageEl.textContent = message;

            // Set icon and style based on type
            if (type === 'success') {
                icon.textContent = '✓';
                icon.style.background = '#000';
                icon.style.color = '#fff';
            } else if (type === 'error') {
                icon.textContent = '✕';
                icon.style.background = '#ff4444';
                icon.style.color = '#fff';
            } else if (type === 'warning') {
                icon.textContent = '⚠';
                icon.style.background = '#ffaa00';
                icon.style.color = '#fff';
            } else if (type === 'info') {
                icon.textContent = 'ℹ';
                icon.style.background = '#0066cc';
                icon.style.color = '#fff';
            }

            // Show alert
            overlay.style.display = 'block';
            alert.style.display = 'block';

            // Add event listener for OK button
            okBtn.onclick = function() {
                hideCustomAlert();
                if (callback) callback();
            };

            // Add event listener for overlay click
            overlay.onclick = function() {
                hideCustomAlert();
                if (callback) callback();
            };

            // Add event listener for Escape key
            document.addEventListener('keydown', function escapeHandler(e) {
                if (e.key === 'Escape') {
                    hideCustomAlert();
                    if (callback) callback();
                    document.removeEventListener('keydown', escapeHandler);
                }
            });
        }

        function hideCustomAlert() {
            const alert = document.getElementById('customAlert');
            const overlay = document.getElementById('customAlertOverlay');

            // Add exit animation
            alert.style.animation = 'alertSlideOut 0.3s ease-in forwards';
            overlay.style.animation = 'fadeOut 0.3s ease-in forwards';

            // Hide after animation
            setTimeout(() => {
                alert.style.display = 'none';
                overlay.style.display = 'none';
                alert.style.animation = 'alertSlideIn 0.3s ease-out';
                overlay.style.animation = 'fadeIn 0.3s ease-out';
            }, 300);
        }

        // Payment method selection handler
        function initPaymentMethods() {
            const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
            const paymentDetails = document.getElementById('paymentDetails');
            const paymentTitle = document.getElementById('paymentTitle');
            const paymentText = document.getElementById('paymentText');

            paymentRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    if (this.checked) {
                        showPaymentInstructions(this.value);
                    }
                });
            });

            // Initialize file upload functionality
            initFileUpload();
        }

        function initFileUpload() {
            const fileInput = document.getElementById('paymentScreenshot');
            const uploadText = document.getElementById('uploadText');
            const imagePreview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            const removeBtn = document.getElementById('removeImage');

            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    // Validate file type
                    if (!file.type.startsWith('image/')) {
                        showCustomAlert('Invalid File', 'Please select an image file (JPG, PNG, GIF, etc.)', 'error');
                        return;
                    }

                    // Validate file size (max 5MB)
                    if (file.size > 5 * 1024 * 1024) {
                        showCustomAlert('File Too Large', 'Please select an image smaller than 5MB', 'error');
                        return;
                    }

                    // Show preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        imagePreview.style.display = 'block';
                        uploadText.textContent = 'Change Screenshot';
                        
                        // Update Pay Now button
                        updatePayNowButton();
                    };
                    reader.readAsDataURL(file);
                }
            });

            removeBtn.addEventListener('click', function() {
                fileInput.value = '';
                imagePreview.style.display = 'none';
                uploadText.textContent = 'Choose Screenshot';
                
                // Update Pay Now button
                updatePayNowButton();
            });
        }

        function updatePayNowButton() {
            const selectedPayment = document.querySelector('input[name="payment_method"]:checked').value;
            const screenshotInput = document.getElementById('paymentScreenshot');
            const payNowBtn = document.querySelector('.pay-now-btn');
            
            if (selectedPayment === 'gcash' || selectedPayment === 'paymaya') {
                if (!screenshotInput.files[0]) {
                    payNowBtn.disabled = true;
                    payNowBtn.style.opacity = '0.5';
                    payNowBtn.style.cursor = 'not-allowed';
                    payNowBtn.textContent = 'Upload screenshot to continue';
                } else {
                    payNowBtn.disabled = false;
                    payNowBtn.style.opacity = '1';
                    payNowBtn.style.cursor = 'pointer';
                    payNowBtn.textContent = 'Pay now';
                }
            }
        }

        function showPaymentInstructions(method) {
            const paymentDetails = document.getElementById('paymentDetails');
            const paymentTitle = document.getElementById('paymentTitle');
            const paymentText = document.getElementById('paymentText');
            const screenshotSection = document.getElementById('screenshotSection');
            const qrCodeSection = document.getElementById('qrCodeSection');
            const payNowBtn = document.querySelector('.pay-now-btn');

            let title = '';
            let instructions = '';

            switch(method) {
                case 'cod':
                    title = 'Cash on Delivery';
                    instructions = 'You will pay in cash when your order is delivered. No advance payment required.';
                    screenshotSection.style.display = 'none';
                    qrCodeSection.style.display = 'none';
                    payNowBtn.disabled = false;
                    payNowBtn.style.opacity = '1';
                    payNowBtn.style.cursor = 'pointer';
                    payNowBtn.textContent = 'Pay now';
                    break;
                case 'gcash':
                    title = 'GCash Payment';
                    instructions = 'You can pay by scanning the QR code below or by sending payment to GCash number: 09927904755. Include your order number in the reference.';
                    screenshotSection.style.display = 'block';
                    qrCodeSection.style.display = 'block';
                    // Check if screenshot is uploaded
                    const screenshotInput = document.getElementById('paymentScreenshot');
                    if (!screenshotInput.files[0]) {
                        payNowBtn.disabled = true;
                        payNowBtn.style.opacity = '0.5';
                        payNowBtn.style.cursor = 'not-allowed';
                        payNowBtn.textContent = 'Upload screenshot to continue';
                    } else {
                        payNowBtn.disabled = false;
                        payNowBtn.style.opacity = '1';
                        payNowBtn.style.cursor = 'pointer';
                        payNowBtn.textContent = 'Pay now';
                    }
                    break;
                case 'paymaya':
                    title = 'PayMaya Payment';
                    instructions = 'Please send payment to PayMaya number: 09927904755. Include your order number in the reference. You will receive a confirmation SMS after payment.';
                    screenshotSection.style.display = 'block';
                    qrCodeSection.style.display = 'none';
                    // Check if screenshot is uploaded
                    const paymayaScreenshotInput = document.getElementById('paymentScreenshot');
                    if (!paymayaScreenshotInput.files[0]) {
                        payNowBtn.disabled = true;
                        payNowBtn.style.opacity = '0.5';
                        payNowBtn.style.cursor = 'not-allowed';
                        payNowBtn.textContent = 'Upload screenshot to continue';
                    } else {
                        payNowBtn.disabled = false;
                        payNowBtn.style.opacity = '1';
                        payNowBtn.style.cursor = 'pointer';
                        payNowBtn.textContent = 'Pay now';
                    }
                    break;
            }

            paymentTitle.textContent = title;
            paymentText.textContent = instructions;
            paymentDetails.style.display = 'block';
        }

        function checkLogin() {
            <?php if (!isset($_SESSION['user_id'])): ?>
                showCustomAlert('Login Required', 'Please login first to complete your order.', 'warning', function() {
                    window.location.href = 'login.php';
                });
                return false; // Prevent form submission
            <?php else: ?>
                // Check if GCash is selected and screenshot is required
                const selectedPayment = document.querySelector('input[name="payment_method"]:checked').value;
                const screenshotInput = document.getElementById('paymentScreenshot');
                
                if (selectedPayment === 'gcash' && !screenshotInput.files[0]) {
                    showCustomAlert('Screenshot Required', 'Please upload a screenshot of your GCash payment confirmation as proof of payment before proceeding.', 'warning');
                    return false; // Prevent form submission
                }
                
                return true; // Allow form submission
            <?php endif; ?>
        }
        
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Check if screenshot is required for GCash/PayMaya
            const selectedPayment = document.querySelector('input[name="payment_method"]:checked').value;
            const screenshotInput = document.getElementById('paymentScreenshot');
            
            if ((selectedPayment === 'gcash' || selectedPayment === 'paymaya') && !screenshotInput.files[0]) {
                showCustomAlert('Screenshot Required', 'Please upload a screenshot of your payment confirmation as proof of payment.', 'warning');
                return;
            }
            
            // Get form data
            const formData = new FormData(this);
            
            // Add cart items to form data
            const cartItems = <?php echo json_encode($cartItems); ?>;
            formData.append('cart_items', JSON.stringify(cartItems));
            formData.append('total_amount', <?php echo $totalAmount; ?>);
            
            // Submit form (robust parsing and button state handling)
            const payBtn = document.querySelector('.pay-now-btn');
            if (payBtn) { payBtn.disabled = true; payBtn.textContent = 'Processing...'; }
            fetch('process_checkout.php', { method: 'POST', body: formData })
                .then(async (response) => {
                    const text = await response.text();
                    let data = null;
                    try { data = JSON.parse(text); }
                    catch (e) {
                        throw new Error(text && text.trim().length ? text : 'Invalid server response');
                    }
                    if (data && data.success) {
                        showCustomAlert('Order Placed!', 'Your order has been placed successfully! Thank you for your purchase.', 'success', function() {
                            window.location.href = 'index.php';
                        });
                    } else {
                        const msg = (data && data.message) ? String(data.message) : 'Please try again.';
                        showCustomAlert('Order Failed', 'Error placing order: ' + msg, 'error');
                    }
                })
                .catch((error) => {
                    console.error('Checkout error:', error);
                    const msg = (error && error.message) ? error.message : 'Please try again.';
                    showCustomAlert('Error', 'Error placing order: ' + msg, 'error');
                })
                .finally(() => {
                    if (payBtn) { payBtn.disabled = false; payBtn.textContent = 'Pay now'; }
                });
        });

        // Initialize payment methods when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initPaymentMethods();
            
        });
    </script>
</body>
</html>
