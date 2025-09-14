<?php
session_start();
require_once 'config/database.php';

$product = null;
$related_products = [];
$error_message = '';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id > 0) {
    try {
        // Get product details
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if ($product) {
            // Get all products (excluding current product) for related products carousel
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id != ? ORDER BY created_at DESC");
            $stmt->execute([$product_id]);
            $related_products = $stmt->fetchAll();
        }
    } catch(PDOException $e) {
        $error_message = "Error loading product details.";
    }
}

if (!$product) {
    $error_message = "Product not found.";
}
// Compute ratings for this product (from product_ratings and order_ratings via order_items)
$rating_info = null; // ['avg' => float, 'count' => int]
try {
    if ($product) {
        $name = trim((string)$product['name']);
        $img = trim((string)($product['image_url'] ?? ''));
        $avg1 = 0.0; $c1 = 0; $avg2 = 0.0; $c2 = 0;
        if ($name !== '') {
            $st = $pdo->prepare("SELECT AVG(rating) AS a, COUNT(*) AS c FROM product_ratings WHERE product_name = ?");
            $st->execute([$name]);
            $r = $st->fetch();
            $avg1 = (float)($r['a'] ?? 0);
            $c1 = (int)($r['c'] ?? 0);
        }
        // order-level
        if ($name !== '' || $img !== '') {
            if ($name !== '' && $img !== '') {
                $st2 = $pdo->prepare("SELECT AVG(orate.rating) AS a, COUNT(*) AS c
                                      FROM order_ratings orate
                                      JOIN order_items oi ON oi.order_id = orate.order_id
                                      WHERE (oi.product_name = ? OR oi.image_url = ?)");
                $st2->execute([$name, $img]);
            } elseif ($name !== '') {
                $st2 = $pdo->prepare("SELECT AVG(orate.rating) AS a, COUNT(*) AS c
                                      FROM order_ratings orate
                                      JOIN order_items oi ON oi.order_id = orate.order_id
                                      WHERE oi.product_name = ?");
                $st2->execute([$name]);
            } else {
                $st2 = $pdo->prepare("SELECT AVG(orate.rating) AS a, COUNT(*) AS c
                                      FROM order_ratings orate
                                      JOIN order_items oi ON oi.order_id = orate.order_id
                                      WHERE oi.image_url = ?");
                $st2->execute([$img]);
            }
            $r2 = $st2->fetch();
            $avg2 = (float)($r2['a'] ?? 0);
            $c2 = (int)($r2['c'] ?? 0);
        }
        $total = $c1 + $c2;
        if ($total > 0) {
            $weighted = ($avg1 * $c1 + $avg2 * $c2) / $total;
            $rating_info = ['avg' => $weighted, 'count' => $total];
        }
    }
} catch (Exception $e) { /* ignore */ }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product ? htmlspecialchars($product['name']) . ' - JHMZ' : 'Product Not Found - JHMZ'; ?></title>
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
        }

        .nav-icon:hover {
            transform: scale(1.2);
            opacity: 0.8;
        }

        .nav-icon:active {
            animation: shake 0.3s ease-in-out;
            transition: transform 0.1s ease;
        }

        .nav-icon.profile-icon {
            color: #000;
        }

        .search-container {
            position: relative;
            display: inline-block;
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
            padding: 8px 12px;
            border: 1px solid #000;
            background: #fff;
            opacity: 1;
            pointer-events: auto;
        }

        .search-input:focus {
            outline: none;
            border-color: #333;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-2px); }
            20%, 40%, 60%, 80% { transform: translateX(2px); }
        }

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

        .product-detail-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-bottom: 80px;
        }

        .product-image-section {
            position: relative;
        }

        .product-main-image {
            width: 100%;
            height: 500px;
            background: #f8f8f8;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .product-main-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-main-image .placeholder {
            color: #999;
            font-size: 16px;
        }

        .product-info-section {
            padding: 20px 0;
        }

        .product-category {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .product-name {
            font-size: 2.5rem;
            font-weight: bold;
            color: #000;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .product-price {
            font-size: 1.8rem;
            font-weight: 600;
            color: #000;
            margin-bottom: 30px;
        }

        .product-description {
            font-size: 16px;
            color: #666;
            line-height: 1.6;
            margin-bottom: 40px;
        }

        .product-options {
            margin-bottom: 40px;
        }

        .option-group {
            margin-bottom: 25px;
        }

        .option-label {
            display: block;
            font-weight: 600;
            margin-bottom: 10px;
            color: #000;
        }

        .size-options {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .size-option {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            min-width: 50px;
            text-align: center;
        }

        .size-option:hover {
            border-color: #000;
        }

        .size-option.selected {
            border-color: #000;
            background-color: #000;
            color: #fff;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .quantity-controls {
            display: flex;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
        }

        .quantity-btn {
            width: 40px;
            height: 40px;
            border: none;
            background: #f8f8f8;
            cursor: pointer;
            font-size: 18px;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .quantity-btn:hover {
            background: #e0e0e0;
        }

        .quantity-input {
            width: 60px;
            height: 40px;
            border: none;
            text-align: center;
            font-size: 16px;
            font-weight: 500;
        }

        .add-to-cart-btn {
            width: 100%;
            background-color: #000;
            color: #fff;
            padding: 15px 30px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .add-to-cart-btn:hover {
            background-color: #333;
            transform: translateY(-2px);
        }

        .add-to-cart-btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .related-products-section {
            margin-top: 80px;
        }

        .section-title {
            font-size: 2rem;
            font-weight: bold;
            color: #000;
            margin-bottom: 40px;
            text-align: center;
        }

        .carousel-container {
            position: relative;
            overflow: hidden;
            border-radius: 8px;
        }

        .carousel-wrapper {
            display: flex;
            transition: transform 0.5s ease-in-out;
            width: 100%;
        }

        .carousel-slide {
            min-width: 100%;
            display: flex;
            gap: 30px;
            padding: 0 20px;
        }

        .related-product-card {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            flex: 1;
            max-width: 250px;
        }

        .related-product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .related-product-image {
            width: 100%;
            height: 250px;
            background: #f8f8f8;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 14px;
            overflow: hidden;
        }

        .related-product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .related-product-card:hover .related-product-image img {
            transform: scale(1.05);
        }

        .related-product-info {
            padding: 20px;
        }

        .related-product-name {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #000;
        }

        .related-product-price {
            font-size: 14px;
            color: #333;
            font-weight: 500;
        }

        .carousel-indicators {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .carousel-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #e0e0e0;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .carousel-indicator.active {
            background: #000;
        }

        .carousel-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0, 0, 0, 0.5);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: background-color 0.3s ease;
            z-index: 10;
        }

        .carousel-nav:hover {
            background: rgba(0, 0, 0, 0.7);
        }

        .carousel-nav.prev {
            left: 10px;
        }

        .carousel-nav.next {
            right: 10px;
        }

        .error-message {
            text-align: center;
            padding: 60px 20px;
            color: #666;
            font-size: 18px;
        }

        .back-to-products {
            display: inline-block;
            margin-top: 20px;
            color: #000;
            text-decoration: none;
            font-weight: 600;
            border-bottom: 2px solid #000;
            padding-bottom: 2px;
        }

        .back-to-products:hover {
            color: #666;
            border-bottom-color: #666;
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
            
            .product-detail-container {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            
            .product-name {
                font-size: 2rem;
            }
            
            .product-price {
                font-size: 1.5rem;
            }
            
            .main-content {
                padding: 20px 15px;
            }
            
            .carousel-slide {
                gap: 20px;
                padding: 0 10px;
            }
            
            .related-product-card {
                max-width: 200px;
            }
            
            .carousel-nav {
                width: 30px;
                height: 30px;
                font-size: 14px;
            }
            
            .carousel-nav.prev {
                left: 5px;
            }
            
            .carousel-nav.next {
                right: 5px;
            }
            
            .related-product-image {
                height: 200px;
            }
            
            .carousel-indicators {
                margin-top: 15px;
            }
            
        .carousel-indicator {
            width: 10px;
            height: 10px;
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
                <a href="products.php" class="nav-link active">PRODUCTS</a>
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
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="logout.php">
                        <svg class="nav-icon profile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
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
                    <span class="cart-count" style="position: absolute; top: -8px; right: -8px; background-color: #000; color: #fff; border-radius: 50%; width: 18px; height: 18px; font-size: 12px; display: flex; align-items: center; justify-content: center; font-weight: bold; opacity: 0;">0</span>
                </a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <?php if ($error_message): ?>
            <div class="error-message">
                <p><?php echo htmlspecialchars($error_message); ?></p>
                <a href="products.php" class="back-to-products">← Back to Products</a>
            </div>
        <?php else: ?>
            <div class="breadcrumb">
                <a href="index.php">Home</a> / 
                <a href="products.php">Products</a> / 
                <span><?php echo htmlspecialchars($product['name']); ?></span>
            </div>

            <div class="product-detail-container">
                <div class="product-image-section">
                    <div class="product-main-image">
                        <?php if ($product['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div class="placeholder">Product Image</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="product-info-section">
                    <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
                    <h1 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h1>
                    <div class="product-price"><?php echo number_format($product['price'], 2); ?> PHP</div>
                    <?php $stock = (int)($product['stock'] ?? 0); ?>
                    <div style="margin:6px 0; font-size:14px;">
                        <?php if ($stock > 0): ?>
                            <span style="color:#065F46; font-weight:600;">In stock:</span>
                            <span style="color:#111827; font-weight:600;"><?php echo $stock; ?></span>
                        <?php else: ?>
                            <span style="background:#FEF2F2; color:#991B1B; border:1px solid #FCA5A5; padding:4px 8px; border-radius:9999px; font-weight:700;">Out of stock</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($rating_info && $rating_info['count'] > 0): ?>
                        <?php 
                            $avg = round($rating_info['avg'] * 2) / 2; 
                            $full = floor($avg);
                            $half = ($avg - $full) >= 0.5 ? 1 : 0;
                            $empty = 5 - $full - $half;
                        ?>
                        <div style="display:flex; align-items:center; gap:6px; margin:6px 0;">
                            <div style="color:#FFD700; font-size:18px;">
                                <?php for ($i=0; $i<$full; $i++) echo '★'; ?>
                                <?php if ($half) echo '☆'; ?>
                                <?php for ($i=0; $i<$empty; $i++) echo '☆'; ?>
                            </div>
                            <div style="font-size:12px; color:#666;">(<?php echo (int)$rating_info['count']; ?>)</div>
                        </div>
                    <?php else: ?>
                        <div style="font-size:12px; color:#999; margin:6px 0;">No ratings yet</div>
                    <?php endif; ?>
                    
                    <?php if ($product['description']): ?>
                        <div class="product-description">
                            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                        </div>
                    <?php endif; ?>

                    <div class="product-options">
                        <div class="option-group">
                            <label class="option-label">Size</label>
                            <div class="size-options">
                                <div class="size-option" data-size="S">S</div>
                                <div class="size-option selected" data-size="M">M</div>
                                <div class="size-option" data-size="L">L</div>
                                <div class="size-option" data-size="XL">XL</div>
                            </div>
                        </div>

                        <div class="option-group">
                            <label class="option-label">Quantity</label>
                            <div class="quantity-selector">
                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn" onclick="decreaseQuantity()">-</button>
                                    <input type="number" class="quantity-input" id="quantity" value="1" min="1" max="<?php echo max(1, (int)($product['stock'] ?? 0)); ?>">
                                    <button type="button" class="quantity-btn" onclick="increaseQuantity()">+</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button class="add-to-cart-btn" onclick="addToCart()" <?php echo $stock <= 0 ? 'disabled' : ''; ?>>
                        <?php echo $stock <= 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                    </button>
                </div>
            </div>

            <?php if (!empty($related_products)): ?>
                <div class="related-products-section">
                    <h2 class="section-title">More Products</h2>
                    <div class="carousel-container">
                        <button class="carousel-nav prev" onclick="changeSlide(-1)">‹</button>
                        <button class="carousel-nav next" onclick="changeSlide(1)">›</button>
                        
                        <div class="carousel-wrapper" id="carouselWrapper">
                            <?php 
                            $productsPerSlide = 4; // Show 4 products per slide
                            $totalSlides = ceil(count($related_products) / $productsPerSlide);
                            
                            for ($slide = 0; $slide < $totalSlides; $slide++): 
                                $startIndex = $slide * $productsPerSlide;
                                $endIndex = min($startIndex + $productsPerSlide, count($related_products));
                            ?>
                                <div class="carousel-slide">
                                    <?php for ($i = $startIndex; $i < $endIndex; $i++): 
                                        $related_product = $related_products[$i];
                                    ?>
                                        <a href="product_detail.php?id=<?php echo $related_product['id']; ?>" class="related-product-card">
                                            <div class="related-product-image">
                                                <?php if ($related_product['image_url']): ?>
                                                    <img src="<?php echo htmlspecialchars($related_product['image_url']); ?>" alt="<?php echo htmlspecialchars($related_product['name']); ?>">
                                                <?php else: ?>
                                                    <div>Product Image</div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="related-product-info">
                                                <h3 class="related-product-name"><?php echo htmlspecialchars($related_product['name']); ?></h3>
                                                <p class="related-product-price"><?php echo number_format($related_product['price'], 2); ?> PHP</p>
                                            </div>
                                        </a>
                                    <?php endfor; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                        
                        <div class="carousel-indicators">
                            <?php for ($i = 0; $i < $totalSlides; $i++): ?>
                                <span class="carousel-indicator <?php echo $i === 0 ? 'active' : ''; ?>" onclick="goToSlide(<?php echo $i; ?>)"></span>
                            <?php endfor; ?>
                        </div>
                        
                        <div style="text-align: center; margin-top: 20px;">
                            <a href="products.php" style="display: inline-block; background-color: #000; color: #fff; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; transition: all 0.3s ease;" onmouseover="this.style.backgroundColor='#333'; this.style.transform='translateY(-2px)'" onmouseout="this.style.backgroundColor='#000'; this.style.transform='translateY(0)'">
                                View All Products
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <!-- Custom Alert HTML -->
    <div id="customAlert" class="custom-alert" style="display: none;">
        <div class="custom-alert-icon" id="alertIcon">✓</div>
        <div class="custom-alert-title" id="alertTitle">Success</div>
        <div class="custom-alert-message" id="alertMessage">Item added to cart successfully!</div>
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

        // Size selection functionality
        document.querySelectorAll('.size-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.size-option').forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
            });
        });

        // Quantity controls
        function increaseQuantity() {
            const quantityInput = document.getElementById('quantity');
            const currentValue = parseInt(quantityInput.value);
            const maxVal = parseInt(quantityInput.max || '10');
            if (currentValue < maxVal) {
                quantityInput.value = currentValue + 1;
            }
        }

        function decreaseQuantity() {
            const quantityInput = document.getElementById('quantity');
            const currentValue = parseInt(quantityInput.value);
            if (currentValue > 1) {
                quantityInput.value = currentValue - 1;
            }
        }

        // Add to cart functionality
        function addToCart() {
            const selectedSize = document.querySelector('.size-option.selected').dataset.size;
            const quantity = document.getElementById('quantity').value;
            const productId = <?php echo $product ? $product['id'] : 'null'; ?>;
            const productName = '<?php echo $product ? addslashes($product['name']) : ''; ?>';
            const productPrice = <?php echo $product ? $product['price'] : 0; ?>;
            
            if (productId) {
                // Create cart item object
                const cartItem = {
                    id: productId,
                    name: productName,
                    price: productPrice,
                    size: selectedSize,
                    quantity: parseInt(quantity)
                };
                
                // Add to cart via AJAX
                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(cartItem)
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Add to cart response:', data);
                    if (data.success) {
                        // Show custom success alert
                        showCustomAlert(
                            'Added to Cart!', 
                            `Successfully added ${quantity} x ${selectedSize} to your cart.`, 
                            'success'
                        );
                        
                        // Update cart count in header
                        updateCartCount();
                        
                        // Reset quantity to 1
                        document.getElementById('quantity').value = 1;
                    } else {
                        // Show custom error alert
                        showCustomAlert(
                            'Error', 
                            'Error adding item to cart: ' + (data.message || 'Unknown error'), 
                            'error'
                        );
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    // Show custom error alert
                    showCustomAlert(
                        'Error', 
                        'Error adding item to cart. Please try again.', 
                        'error'
                    );
                });
            }
        }
        
        // Update cart count in header
        function updateCartCount() {
            fetch('get_cart_count.php')
                .then(response => response.json())
                .then(data => {
                    const cartIcon = document.querySelector('.cart-count');
                    if (cartIcon) {
                        cartIcon.textContent = data.count;
                        cartIcon.style.opacity = data.count > 0 ? '1' : '0';
                        console.log('Cart count updated:', data.count);
                    }
                })
                .catch(error => {
                    console.error('Error updating cart count:', error);
                    // Fallback: try to show cart count anyway
                    const cartIcon = document.querySelector('.cart-count');
                    if (cartIcon) {
                        cartIcon.style.opacity = '1';
                        cartIcon.textContent = '?';
                    }
                });
        }

        // Quantity input validation
        document.getElementById('quantity').addEventListener('input', function() {
            const value = parseInt(this.value);
            const maxVal = parseInt(this.max || '10');
            if (value < 1) this.value = 1;
            if (value > maxVal) this.value = maxVal;
        });
        
        // Load cart count on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
            initCarousel();
            initSearch();
        });

        function initSearch() {
            const searchIcon = document.getElementById('searchIcon');
            const searchInput = document.getElementById('searchInput');
            
            if (searchIcon && searchInput) {
                // Toggle search input when clicking search icon
                searchIcon.addEventListener('click', function() {
                    searchInput.classList.toggle('active');
                    if (searchInput.classList.contains('active')) {
                        searchInput.focus();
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
                    if (!searchIcon.contains(e.target) && !searchInput.contains(e.target)) {
                        searchInput.classList.remove('active');
                    }
                });

                // Close search input on Escape key
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        searchInput.classList.remove('active');
                        searchInput.blur();
                    }
                });
            }
        }
        
        // Carousel functionality
        let currentSlide = 0;
        let totalSlides = 0;
        let autoSlideInterval;
        
        function initCarousel() {
            const carouselWrapper = document.getElementById('carouselWrapper');
            if (!carouselWrapper) return;
            
            totalSlides = carouselWrapper.children.length;
            
            // Start auto-slide if there are multiple slides
            if (totalSlides > 1) {
                startAutoSlide();
                
                // Pause auto-slide on hover
                const carouselContainer = document.querySelector('.carousel-container');
                if (carouselContainer) {
                    carouselContainer.addEventListener('mouseenter', stopAutoSlide);
                    carouselContainer.addEventListener('mouseleave', startAutoSlide);
                }
            }
        }
        
        function startAutoSlide() {
            stopAutoSlide(); // Clear any existing interval
            autoSlideInterval = setInterval(() => {
                changeSlide(1);
            }, 4000); // Change slide every 4 seconds
        }
        
        function stopAutoSlide() {
            if (autoSlideInterval) {
                clearInterval(autoSlideInterval);
                autoSlideInterval = null;
            }
        }
        
        function changeSlide(direction) {
            if (totalSlides <= 1) return;
            
            currentSlide += direction;
            
            if (currentSlide >= totalSlides) {
                currentSlide = 0;
            } else if (currentSlide < 0) {
                currentSlide = totalSlides - 1;
            }
            
            updateCarousel();
        }
        
        function goToSlide(slideIndex) {
            if (slideIndex >= 0 && slideIndex < totalSlides) {
                currentSlide = slideIndex;
                updateCarousel();
            }
        }
        
        function updateCarousel() {
            const carouselWrapper = document.getElementById('carouselWrapper');
            if (!carouselWrapper) return;
            
            // Move the carousel
            carouselWrapper.style.transform = `translateX(-${currentSlide * 100}%)`;
            
            // Update indicators
            const indicators = document.querySelectorAll('.carousel-indicator');
            indicators.forEach((indicator, index) => {
                indicator.classList.toggle('active', index === currentSlide);
            });
        }
    </script>
</body>
</html>
