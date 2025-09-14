<?php
session_start();
require_once 'config/database.php';

$cartItems = [];
$totalAmount = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartItems = $_SESSION['cart'];
    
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - JHMZ</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #fff;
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

        .nav-link.active {
            text-decoration: none;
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

        .nav-icon:hover { transform: none; opacity: 0.8; }

        .nav-icon:active { animation: none; transition: transform 0.1s ease; }

        .nav-icon.profile-icon {
            color: #000;
        }

        .nav-icon.cart-icon {
            color: #000;
        }

        .search-container {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 20px;
        }

        .search-input {
            position: absolute;
            top: 50%;
            right: 0;
            transform: translateY(-50%);
            width: 0;
            padding: 0;
            border: none;
            background: transparent;
            color: #000;
            font-size: 14px;
            transition: all 0.3s ease;
            opacity: 0;
            pointer-events: none;
        }

        .search-input.active {
            width: 200px;
            padding: 8px 40px 8px 12px; /* room for mic icon inside */
            border: 1px solid #000;
            background: #fff;
            opacity: 1;
            pointer-events: auto;
        }

        .search-input:focus {
            outline: none;
            border-color: #333;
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

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-2px); }
            20%, 40%, 60%, 80% { transform: translateX(2px); }
        }

        /* Mic inside input */
        #voiceIcon {
            display: none;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
            cursor: pointer;
            transition: color 0.2s ease;
            animation: none !important;
        }
        #voiceIcon:hover { transform: translateY(-50%) !important; }
        #voiceIcon:active { transform: translateY(-50%) !important; animation: none !important; }

        .main-content {
            margin-top: 100px;
            padding: 40px 20px;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        .breadcrumb {
            margin-bottom: 30px;
            font-size: 14px;
            color: #666;
        }

        .breadcrumb a {
            color: #000;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .cart-title {
            font-size: 2.5rem;
            font-weight: bold;
            color: #000;
            margin-bottom: 40px;
            text-align: center;
        }

        .cart-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
        }

        .cart-items {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 30px 100px 1fr auto auto auto;
            gap: 20px;
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            align-items: center;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-checkbox {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .item-checkbox input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: #000;
        }

        .item-checkbox label {
            display: none;
        }

        .cart-item-image {
            width: 100px;
            height: 100px;
            background: #f8f8f8;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 12px;
            overflow: hidden;
            position: relative;
        }

        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 4px;
            transition: transform 0.3s ease;
        }

        .cart-item-image:hover img {
            transform: scale(1.05);
        }

        .cart-item-image .placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #f0f0f0 0%, #e0e0e0 100%);
            color: #999;
            font-size: 12px;
            text-align: center;
        }

        .cart-item-info h3 {
            font-size: 18px;
            font-weight: 600;
            color: #000;
            margin-bottom: 5px;
        }

        .cart-item-info p {
            font-size: 14px;
            color: #666;
        }

        .cart-item-price {
            font-size: 16px;
            font-weight: 600;
            color: #000;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-btn {
            width: 30px;
            height: 30px;
            border: 1px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .quantity-btn:hover {
            background: #f0f0f0;
        }

        .quantity-input {
            width: 50px;
            height: 30px;
            border: 1px solid #e0e0e0;
            text-align: center;
            font-size: 14px;
        }

        .remove-btn {
            background: #ff4444;
            color: #fff;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: background-color 0.3s ease;
        }

        .remove-btn:hover {
            background: #cc0000;
        }

        .cart-summary {
            background: #f8f8f8;
            padding: 30px;
            border-radius: 8px;
            height: fit-content;
        }

        .summary-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: #000;
            margin-bottom: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .summary-total {
            font-weight: bold;
            font-size: 18px;
            border-top: 1px solid #e0e0e0;
            padding-top: 15px;
            margin-top: 15px;
        }

        .summary-row span:last-child {
            transition: all 0.3s ease;
        }

        .summary-row.updating span:last-child {
            background-color: #f0f0f0;
            padding: 2px 6px;
            border-radius: 3px;
        }

        .checkout-btn {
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

        .checkout-btn:hover {
            background-color: #333;
            transform: translateY(-2px);
        }

        .continue-shopping {
            display: inline-block;
            margin-top: 20px;
            color: #000;
            text-decoration: none;
            font-weight: 600;
            border-bottom: 2px solid #000;
            padding-bottom: 2px;
        }

        .continue-shopping:hover {
            color: #666;
            border-bottom-color: #666;
        }

        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-cart h2 {
            font-size: 2rem;
            margin-bottom: 20px;
            color: #000;
        }

        .empty-cart p {
            font-size: 16px;
            margin-bottom: 30px;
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
            
            .cart-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .cart-item {
                grid-template-columns: 30px 80px 1fr;
                gap: 15px;
            }
            
            .cart-item-image {
                width: 80px;
                height: 80px;
            }
            
            .cart-item-price,
            .quantity-controls,
            .remove-btn {
                grid-column: 1 / -1;
                margin-top: 10px;
            }
            
            .quantity-controls {
                justify-content: center;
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
                <a href="contact.php" class="nav-link">CONTACT US</a>
            </nav>
            
            <a href="index.php" class="logo">
                <img src="./images/jhmz.png" alt="JHMZ" />
            </a>
            
            <div class="nav-right">
                <div class="search-container">
                    <input type="text" class="search-input" placeholder="Search products..." id="searchInput">
                    <svg class="nav-icon" id="searchIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                    <svg class="nav-icon" id="voiceIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" title="Voice search" aria-label="Voice search">
                        <path d="M12 14a3 3 0 0 0 3-3V7a3 3 0 0 0-6 0v4a3 3 0 0 0 3 3z"></path>
                        <path d="M19 11a7 7 0 0 1-14 0"></path>
                        <path d="M12 19v4"></path>
                    </svg>
                </div>
                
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
                
                <a href="cart.php" class="nav-icon cart-icon" style="position: relative;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <?php if (!empty($cartItems)): ?>
                        <span class="cart-count"><?php echo count($cartItems); ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="breadcrumb">
            <a href="index.php">Home</a> / 
            <a href="products.php">Products</a> / 
            <span>Shopping Cart</span>
        </div>

        <h1 class="cart-title">Shopping Cart</h1>

        <?php if (empty($cartItems)): ?>
            <div class="empty-cart">
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any items to your cart yet.</p>
                <a href="products.php" class="continue-shopping">Continue Shopping</a>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <div class="cart-items">
                    <?php foreach ($cartItems as $key => $item): ?>
                        <div class="cart-item" data-key="<?php echo htmlspecialchars($key); ?>">
                            <div class="item-checkbox">
                                <input type="checkbox" id="item_<?php echo $key; ?>" class="item-select" data-key="<?php echo htmlspecialchars($key); ?>" onchange="updateSelectedItems()">
                                <label for="item_<?php echo $key; ?>"></label>
                            </div>
                            
                            <a href="product_detail.php?id=<?php echo $item['id']; ?>" class="cart-item-image" style="text-decoration: none;">
                                <?php if (isset($item['image_url']) && $item['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php else: ?>
                                    <div class="placeholder">Product Image</div>
                                <?php endif; ?>
                            </a>
                            
                            <div class="cart-item-info">
                                <h3><a href="product_detail.php?id=<?php echo $item['id']; ?>" style="color: #000; text-decoration: none;"><?php echo htmlspecialchars($item['name']); ?></a></h3>
                                <p>Size: <?php echo htmlspecialchars($item['size']); ?></p>
                            </div>
                            
                            <div class="cart-item-price">
                                <?php echo number_format($item['price'], 2); ?> PHP
                            </div>
                            
                            <div class="quantity-controls">
                                <button class="quantity-btn" onclick="updateQuantity('<?php echo htmlspecialchars($key); ?>', -1)">-</button>
                                <input type="number" class="quantity-input" value="<?php echo $item['quantity']; ?>" min="1" max="10" onchange="updateQuantity('<?php echo htmlspecialchars($key); ?>', 0, this.value)">
                                <button class="quantity-btn" onclick="updateQuantity('<?php echo htmlspecialchars($key); ?>', 1)">+</button>
                            </div>
                            
                            <button class="remove-btn" onclick="removeItem('<?php echo htmlspecialchars($key); ?>')">Remove</button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <h2 class="summary-title">Order Summary</h2>
                    
                    <div class="summary-row" id="selected-items-count">
                        <span>Selected Items:</span>
                        <span id="selected-count">0 items</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>0.00 PHP</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>Free</span>
                    </div>
                    
                    <div class="summary-row summary-total">
                        <span>Total:</span>
                        <span>0.00 PHP</span>
                    </div>
                    
                    <button class="checkout-btn" onclick="checkoutSelected()">
                        Proceed to Checkout Selected Items
                    </button>
                    
                    <a href="products.php" class="continue-shopping">Continue Shopping</a>
                </div>
            </div>
        <?php endif; ?>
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

    <script>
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

        // Confirmation Alert with Yes/No buttons
        function showConfirmAlert(title, message, type = 'warning', onConfirm = null, onCancel = null) {
            const alert = document.getElementById('customAlert');
            const overlay = document.getElementById('customAlertOverlay');
            const icon = document.getElementById('alertIcon');
            const titleEl = document.getElementById('alertTitle');
            const messageEl = document.getElementById('alertMessage');
            const buttonsContainer = document.querySelector('.custom-alert-buttons');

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

            // Create Yes/No buttons
            buttonsContainer.innerHTML = `
                <button class="custom-alert-btn" id="alertCancelBtn">Cancel</button>
                <button class="custom-alert-btn danger" id="alertConfirmBtn">Yes</button>
            `;

            // Show alert
            overlay.style.display = 'block';
            alert.style.display = 'block';

            // Add event listeners
            document.getElementById('alertConfirmBtn').onclick = function() {
                hideCustomAlert();
                if (onConfirm) onConfirm();
            };

            document.getElementById('alertCancelBtn').onclick = function() {
                hideCustomAlert();
                if (onCancel) onCancel();
            };

            // Add event listener for overlay click
            overlay.onclick = function() {
                hideCustomAlert();
                if (onCancel) onCancel();
            };

            // Add event listener for Escape key
            document.addEventListener('keydown', function escapeHandler(e) {
                if (e.key === 'Escape') {
                    hideCustomAlert();
                    if (onCancel) onCancel();
                    document.removeEventListener('keydown', escapeHandler);
                }
            });
        }

        function updateQuantity(key, change, newValue = null) {
            let quantity;
            if (newValue !== null) {
                quantity = parseInt(newValue);
            } else {
                const currentQuantity = parseInt(document.querySelector(`[data-key="${key}"] .quantity-input`).value);
                quantity = currentQuantity + change;
            }
            
            if (quantity < 1) quantity = 1;
            if (quantity > 10) quantity = 10;
            
            // Update cart via AJAX
            fetch('update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'update',
                    key: key,
                    quantity: quantity
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update the quantity input value
                    document.querySelector(`[data-key="${key}"] .quantity-input`).value = quantity;
                    // Recalculate totals based on selected items
                    updateSelectedItems();
                } else {
                    showCustomAlert('Error', 'Error updating cart. Please try again.', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomAlert('Error', 'Error updating cart. Please try again.', 'error');
            });
        }
        
        function removeItem(key) {
            showConfirmAlert(
                'Remove Item',
                'Are you sure you want to remove this item from your cart?',
                'warning',
                function() {
                    // User confirmed - proceed with removal
                    fetch('update_cart.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'remove',
                            key: key
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Remove the item from the DOM
                            document.querySelector(`[data-key="${key}"]`).remove();
                            // Recalculate totals based on remaining selected items
                            updateSelectedItems();
                            // Show success message
                            showCustomAlert('Success', 'Item removed from cart successfully!', 'success');
                        } else {
                            showCustomAlert('Error', 'Error removing item. Please try again.', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showCustomAlert('Error', 'Error removing item. Please try again.', 'error');
                    });
                },
                function() {
                    // User cancelled - do nothing
                    console.log('Item removal cancelled');
                }
            );
        }
        
        function updateSelectedItems() {
            console.log('updateSelectedItems called'); // Debug log
            const checkboxes = document.querySelectorAll('.item-select');
            const selectedItems = [];
            let newTotal = 0;
            
            console.log('Found checkboxes:', checkboxes.length); // Debug log
            
            checkboxes.forEach(checkbox => {
                if (checkbox.checked) {
                    selectedItems.push(checkbox.dataset.key);
                    // Get the cart item data
                    const cartItem = document.querySelector(`[data-key="${checkbox.dataset.key}"]`);
                    if (cartItem) {
                        const quantityInput = cartItem.querySelector('.quantity-input');
                        const priceElement = cartItem.querySelector('.cart-item-price');
                        
                        if (quantityInput && priceElement) {
                            const quantity = parseInt(quantityInput.value) || 1;
                            const priceText = priceElement.textContent;
                            const price = parseFloat(priceText.replace(/[^\d.]/g, '')) || 0;
                            newTotal += price * quantity;
                            console.log(`Item ${checkbox.dataset.key}: ${quantity} x ${price} = ${price * quantity}`); // Debug log
                        }
                    }
                }
            });
            
            console.log('New total:', newTotal); // Debug log
            
            // Update the total display
            updateTotalDisplay(newTotal);
            
            // Update the cart count in header
            updateCartCount();
            
            // Store selected items in sessionStorage for checkout
            sessionStorage.setItem('selectedCartItems', JSON.stringify(selectedItems));
        }
        
        function updateTotalDisplay(newTotal) {
            console.log('updateTotalDisplay called with:', newTotal); // Debug log
            
            // Find the subtotal row (the one that contains "Subtotal:")
            const summaryRows = document.querySelectorAll('.summary-row');
            let subtotalRow = null;
            let totalRow = null;
            
            summaryRows.forEach(row => {
                const text = row.textContent;
                if (text.includes('Subtotal:')) {
                    subtotalRow = row;
                } else if (text.includes('Total:')) {
                    totalRow = row;
                }
            });
            
            console.log('subtotalRow:', subtotalRow); // Debug log
            console.log('totalRow:', totalRow); // Debug log
            
            if (subtotalRow && totalRow) {
                const subtotalElement = subtotalRow.querySelector('span:last-child');
                const totalElement = totalRow.querySelector('span:last-child');
                
                console.log('subtotalElement:', subtotalElement); // Debug log
                console.log('totalElement:', totalElement); // Debug log
                
                if (subtotalElement && totalElement) {
                    // Add updating animation
                    subtotalRow.classList.add('updating');
                    totalRow.classList.add('updating');
                    
                    // Update the values
                    subtotalElement.textContent = newTotal.toFixed(2) + ' PHP';
                    totalElement.textContent = newTotal.toFixed(2) + ' PHP';
                    
                    console.log('Updated totals to:', newTotal.toFixed(2) + ' PHP'); // Debug log
                    
                    // Remove updating animation after a short delay
                    setTimeout(() => {
                        subtotalRow.classList.remove('updating');
                        totalRow.classList.remove('updating');
                    }, 300);
                } else {
                    console.log('Could not find subtotal or total elements'); // Debug log
                }
            } else {
                console.log('Could not find subtotal or total rows'); // Debug log
            }
        }
        
        function updateCartCount() {
            const checkboxes = document.querySelectorAll('.item-select');
            let selectedItems = 0;
            
            checkboxes.forEach(checkbox => {
                if (checkbox.checked) {
                    selectedItems++;
                }
            });
            
            // Update cart count in header - show count of unique products
            const cartCountElement = document.querySelector('.cart-count');
            if (cartCountElement) {
                if (selectedItems > 0) {
                    cartCountElement.textContent = selectedItems;
                    cartCountElement.style.opacity = '1';
                } else {
                    cartCountElement.style.opacity = '0';
                }
            }
            
            // Update selected items count in order summary
            const selectedCountElement = document.getElementById('selected-count');
            if (selectedCountElement) {
                selectedCountElement.textContent = selectedItems + ' item' + (selectedItems !== 1 ? 's' : '');
            }
        }
        
        function checkoutSelected() {
            const checkboxes = document.querySelectorAll('.item-select');
            const selectedItems = [];
            
            checkboxes.forEach(checkbox => {
                if (checkbox.checked) {
                    selectedItems.push(checkbox.dataset.key);
                }
            });
            
            if (selectedItems.length === 0) {
                showCustomAlert('No Items Selected', 'Please select at least one item to checkout.', 'warning');
                return;
            }
            
            // Redirect to checkout with selected items
            const selectedParams = selectedItems.join(',');
            window.location.href = 'checkout.php?selected=' + encodeURIComponent(selectedParams);
        }
        
        function checkout() {
            window.location.href = 'checkout.php';
        }
        
        function initSearch() {
            const searchIcon = document.getElementById('searchIcon');
            const searchInput = document.getElementById('searchInput');
            const voiceIcon = document.getElementById('voiceIcon');

            if (searchIcon && searchInput) {
                // Toggle search input when clicking search icon
                searchIcon.addEventListener('click', function() {
                    searchInput.classList.toggle('active');
                    if (searchInput.classList.contains('active')) {
                        searchInput.focus();
                        if (voiceIcon) voiceIcon.style.display = 'inline-block';
                        searchIcon.style.display = 'none';
                    }
                });

                // Handle search on Enter key
                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        const query = searchInput.value.trim();
                        if (query) {
                            window.location.href = 'search.php?q=' + encodeURIComponent(query);
                        }
                    }
                });

                // Close search input when clicking outside
                document.addEventListener('click', function(e) {
                    const clickedInsideVoice = voiceIcon && voiceIcon.contains(e.target);
                    if (!searchIcon.contains(e.target) && !searchInput.contains(e.target) && !clickedInsideVoice) {
                        searchInput.classList.remove('active');
                        if (voiceIcon) voiceIcon.style.display = 'none';
                        searchIcon.style.display = '';
                    }
                });

                // Close search input on Escape key
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        searchInput.classList.remove('active');
                        searchInput.blur();
                        if (voiceIcon) voiceIcon.style.display = 'none';
                        searchIcon.style.display = '';
                    }
                });
            }

            // Voice search (Web Speech API)
            if (voiceIcon && searchInput) {
                const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                if (SpeechRecognition) {
                    const recognition = new SpeechRecognition();
                    recognition.lang = 'en-US';
                    recognition.interimResults = false;
                    recognition.maxAlternatives = 1;

                    const setListeningUI = (on) => {
                        try {
                            voiceIcon.style.transform = 'translateY(-50%)';
                            voiceIcon.style.color = on ? '#e11d48' : '';
                        } catch (e) {}
                    };

                    voiceIcon.addEventListener('click', function() {
                        if (!searchInput.classList.contains('active')) {
                            searchInput.classList.add('active');
                        }
                        searchInput.focus();
                        try { recognition.start(); setListeningUI(true); } catch (e) {}
                    });

                    recognition.addEventListener('result', (event) => {
                        const transcript = Array.from(event.results)
                            .map(r => r[0].transcript)
                            .join(' ');
                        if (transcript) {
                            searchInput.value = transcript.trim();
                        }
                    });

                    recognition.addEventListener('end', () => {
                        setListeningUI(false);
                        const query = (searchInput.value || '').trim();
                        const lc = query.toLowerCase();
                        const productCommands = ['products', 'product', 'show products', 'open products', 'go to products'];
                        if (productCommands.includes(lc)) {
                            window.location.href = 'products.php';
                            return;
                        }
                        if (query) {
                            window.location.href = 'search.php?q=' + encodeURIComponent(query);
                        }
                    });

                    recognition.addEventListener('error', () => { setListeningUI(false); });
                } else {
                    voiceIcon.style.display = 'none';
                }
            }
        }

        // Initialize totals when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, initializing...'); // Debug log
            updateSelectedItems();
            initSearch();
            
            // Add click event listeners to checkboxes for debugging
            const checkboxes = document.querySelectorAll('.item-select');
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    console.log('Checkbox changed:', this.checked, this.dataset.key); // Debug log
                });
            });
        });
    </script>
</body>
</html>
