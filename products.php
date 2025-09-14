<?php
session_start();
require_once 'config/database.php';

// Early AJAX handler: fetch reviews for a product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_product_reviews') {
    header('Content-Type: application/json');
    try {
        $productName = trim($_POST['product_name'] ?? '');
        $imageUrl = trim($_POST['image_url'] ?? '');
        if ($productName === '' && $imageUrl === '') {
            echo json_encode(['success' => false, 'message' => 'Invalid product']);
            exit;
        }
        $reviews = [];
        // Reviews from per-product ratings
        if ($productName !== '') {
            $stmt = $pdo->prepare("SELECT pr.rating, pr.comment, pr.created_at, o.email AS user_email
                                    FROM product_ratings pr
                                    JOIN orders o ON o.id = pr.order_id
                                    WHERE pr.product_name = ?
                                    ORDER BY pr.created_at DESC");
            $stmt->execute([$productName]);
            $reviews = array_merge($reviews, $stmt->fetchAll());
        }
        // Reviews from order-level ratings mapped via order_items (same product or same image)
        if ($productName !== '' || $imageUrl !== '') {
            if ($productName !== '' && $imageUrl !== '') {
                $stmt2 = $pdo->prepare("SELECT orate.rating, orate.comment, orate.created_at, o.email AS user_email
                                        FROM order_ratings orate
                                        JOIN order_items oi ON oi.order_id = orate.order_id
                                        JOIN orders o ON o.id = orate.order_id
                                        WHERE (oi.product_name = ? OR oi.image_url = ?)
                                        ORDER BY orate.created_at DESC");
                $stmt2->execute([$productName, $imageUrl]);
            } elseif ($productName !== '') {
                $stmt2 = $pdo->prepare("SELECT orate.rating, orate.comment, orate.created_at, o.email AS user_email
                                        FROM order_ratings orate
                                        JOIN order_items oi ON oi.order_id = orate.order_id
                                        JOIN orders o ON o.id = orate.order_id
                                        WHERE oi.product_name = ?
                                        ORDER BY orate.created_at DESC");
                $stmt2->execute([$productName]);
            } else { // image only
                $stmt2 = $pdo->prepare("SELECT orate.rating, orate.comment, orate.created_at, o.email AS user_email
                                        FROM order_ratings orate
                                        JOIN order_items oi ON oi.order_id = orate.order_id
                                        JOIN orders o ON o.id = orate.order_id
                                        WHERE oi.image_url = ?
                                        ORDER BY orate.created_at DESC");
                $stmt2->execute([$imageUrl]);
            }
            $reviews = array_merge($reviews, $stmt2->fetchAll());
        }
        echo json_encode(['success' => true, 'reviews' => $reviews]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Server error']);
    }
    exit;
}

// Get all products from database
$products = [];
$ratingsByName = [];
$ratingsByImage = [];
try {
    // Ensure stock column exists (default 0)
    try { $pdo->exec("ALTER TABLE products ADD COLUMN stock INT NOT NULL DEFAULT 0"); } catch (Exception $e) {}
    $stmt = $pdo->prepare("SELECT * FROM products ORDER BY created_at DESC");
    $stmt->execute();
    $products = $stmt->fetchAll();
    // Load ratings per product name from two sources:
    // 1) product_ratings (per-item ratings)
    // 2) order_ratings joined via order_items (order-level ratings propagated to items)
    try {
        $perItem = [];
        $orderLevelByName = [];
        $orderLevelByImage = [];

        // Per-product ratings table
        $rstmt = $pdo->prepare("SELECT product_name, AVG(rating) AS avg_rating, COUNT(*) AS num_ratings FROM product_ratings GROUP BY product_name");
        $rstmt->execute();
        foreach ($rstmt->fetchAll() as $row) {
            $key = strtolower(trim($row['product_name']));
            $perItem[$key] = [ (float)$row['avg_rating'], (int)$row['num_ratings'] ];
        }

        // Order-level ratings mapped to products via order_items
        $orst = $pdo->prepare("SELECT oi.product_name AS pname, oi.image_url AS pimg, AVG(orate.rating) AS avg_rating, COUNT(*) AS num_ratings
                               FROM order_ratings orate
                               JOIN order_items oi ON oi.order_id = orate.order_id
                               GROUP BY oi.product_name, oi.image_url");
        $orst->execute();
        foreach ($orst->fetchAll() as $row) {
            $kname = strtolower(trim($row['pname']));
            $kimg = trim((string)$row['pimg']);
            $orderLevelByName[$kname] = [ (float)$row['avg_rating'], (int)$row['num_ratings'] ];
            if ($kimg !== '') {
                $orderLevelByImage[$kimg] = [ (float)$row['avg_rating'], (int)$row['num_ratings'] ];
            }
        }

        // Combine weighted averages (by name)
        $allKeys = array_unique(array_merge(array_keys($perItem), array_keys($orderLevelByName)));
        foreach ($allKeys as $k) {
            $a1 = $perItem[$k][0] ?? 0.0; $c1 = $perItem[$k][1] ?? 0;
            $a2 = $orderLevelByName[$k][0] ?? 0.0; $c2 = $orderLevelByName[$k][1] ?? 0;
            $totalCount = $c1 + $c2;
            if ($totalCount > 0) {
                $weightedAvg = ($a1 * $c1 + $a2 * $c2) / $totalCount;
                $ratingsByName[$k] = [ 'avg' => $weightedAvg, 'count' => $totalCount ];
            }
        }

        // Store image-based ratings separately for fallback
        foreach ($orderLevelByImage as $img => $arr) {
            $ratingsByImage[$img] = [ 'avg' => $arr[0], 'count' => $arr[1] ];
        }
    } catch(PDOException $e) {
        // Ignore ratings errors silently
    }
} catch(PDOException $e) {
    // Handle error silently
}

// If no products exist, insert sample products
if (empty($products)) {
    $sampleProducts = [
        ['SOCIETY', 'Join in the new way - Street culture t-shirt', 699.00, 'T-Shirts', './images/1.jpg'],
        ['OBSESSION', 'Artistic design with skull, forest, mountains and sun', 699.00, 'T-Shirts', './images/2.jpg'],
        ['CIVIC', 'Need more money for civic - Money themed design', 699.00, 'T-Shirts', './images/3.jpg'],
        ['PEACE', 'Create peace be happy - Beach and palm tree design', 699.00, 'T-Shirts', './images/4.jpg'],
        ['GAME', 'Life is a game - Play it wisely with controller design', 699.00, 'T-Shirts', './images/5.jpg'],
        ['TAKES TIME', 'Things take time so just be patient - Clock design', 699.00, 'T-Shirts', './images/6.jpg'],
        ['CHILL', 'Take time to chill - Coffee cup design', 699.00, 'T-Shirts', './images/1.jpg'],
        ['FAMILY FIRST', 'Travel with your family - Bus design', 699.00, 'T-Shirts', './images/2.jpg']
    ];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category, image_url) VALUES (?, ?, ?, ?, ?)");
        foreach ($sampleProducts as $product) {
            $stmt->execute($product);
        }
        
        // Reload products
        $stmt = $pdo->prepare("SELECT * FROM products ORDER BY created_at DESC");
        $stmt->execute();
        $products = $stmt->fetchAll();
    } catch(PDOException $e) {
        // Handle error silently
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - JHMZ</title>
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
            position: relative;
        }

        .nav-link:hover {
            transform: scale(1.1);
            color: #666;
        }

        .nav-link:active {
            transform: scale(0.95);
            transition: transform 0.1s ease;
        }

        .nav-link.active {
            text-decoration: none;
        }

        .nav-link[href="index.php"] {
            text-decoration: none;
        }

        .logo {
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logo img {
            height: 75px;
            width: 80px;
            transition: all 0.3s ease;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .logo:active {
            transform: scale(0.95);
            transition: transform 0.1s ease;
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

        .nav-icon:hover { transform: scale(1.2); opacity: 0.8; }

        .nav-icon:active { animation: none; transition: transform 0.1s ease; }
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

        /* Ensure icons align nicely */
        .search-container .nav-icon {
            display: inline-block;
            vertical-align: middle;
        }
        /* Remove extra margins so spacing is uniform */
        #voiceIcon { margin-left: 0; }
        /* Voice icon hidden until search is expanded; positioned inside input */
        #voiceIcon {
            display: none;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
            cursor: pointer;
            transition: color 0.2s ease; /* avoid size animations */
        }
        /* Prevent mic from scaling or shaking on hover/active */
        #voiceIcon:hover { transform: translateY(-50%) !important; }
        #voiceIcon:active { transform: translateY(-50%) !important; animation: none !important; }
        #voiceIcon { animation: none !important; }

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

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .product-card-link {
            text-decoration: none;
            color: inherit;
        }

        .product-card {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .product-card:active {
            transform: translateY(-2px) scale(0.98);
            transition: all 0.1s ease;
        }

        .product-image {
            width: 100%;
            height: 300px;
            background: #f8f8f8;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 14px;
            position: relative;
            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
        }

        .product-info {
            padding: 20px;
        }

        .product-name {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #000;
            text-decoration: underline;
        }

        .product-price {
            font-size: 16px;
            color: #333;
            font-weight: 500;
        }

        .product-description {
            font-size: 14px;
            color: #666;
            margin-top: 8px;
            line-height: 1.4;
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
            
            .main-content {
                padding: 20px 15px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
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
                    <span class="cart-count" style="position: absolute; top: -8px; right: -8px; background-color: #000; color: #fff; border-radius: 50%; width: 18px; height: 18px; font-size: 12px; display: flex; align-items: center; justify-content: center; font-weight: bold; opacity: 0;">0</span>
                </a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="product-card-link">
                    <div class="product-card">
                        <div class="product-image" style="position:relative;">
                            <?php if ($product['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <div style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; background: #f0f0f0; color: #999;">
                                    Product Image
                                </div>
                            <?php endif; ?>
                            <?php if ((int)($product['stock'] ?? 0) <= 0): ?>
                                <div style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(255,255,255,0.65);">
                                    <span style="background:#111827; color:#fff; padding:6px 10px; border-radius:9999px; font-size:12px; text-transform:uppercase; letter-spacing:.08em;">Sold Out</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <?php 
                                $rk = strtolower(trim($product['name']));
                                $r = $ratingsByName[$rk] ?? null;
                                if (!$r && !empty($product['image_url'])) {
                                    $imgKey = trim((string)$product['image_url']);
                                    $r = $ratingsByImage[$imgKey] ?? null;
                                }
                                if ($r && $r['count'] > 0):
                                    $avg = round($r['avg'] * 2) / 2; // half-star rounding
                                    $full = floor($avg);
                                    $half = ($avg - $full) >= 0.5 ? 1 : 0;
                                    $empty = 5 - $full - $half;
                            ?>
                                <div class="product-rating" style="display:flex; align-items:center; gap:6px; margin:4px 0;">
                                    <div style="color:#FFD700;">
                                        <?php for ($i=0; $i<$full; $i++) echo '★'; ?>
                                        <?php if ($half) echo '☆'; ?>
                                        <?php for ($i=0; $i<$empty; $i++) echo '☆'; ?>
                                    </div>
                                    <div style="font-size:12px; color:#666;">(<?php echo $r['count']; ?>)</div>
                                    <button class="btn-show-reviews" data-name="<?php echo htmlspecialchars($product['name']); ?>" data-image="<?php echo htmlspecialchars($product['image_url']); ?>" style="margin-left:8px; padding:4px 8px; border:1px solid #e0e0e0; border-radius:6px; background:#fff; cursor:pointer; font-size:12px;">View ratings</button>
                                </div>
                            <?php else: ?>
                                <div class="product-rating" style="font-size:12px; color:#999; margin:4px 0;">
                                    No ratings yet
                                    <button class="btn-show-reviews" data-name="<?php echo htmlspecialchars($product['name']); ?>" data-image="<?php echo htmlspecialchars($product['image_url']); ?>" style="margin-left:8px; padding:4px 8px; border:1px solid #e0e0e0; border-radius:6px; background:#fff; cursor:pointer; font-size:12px;">View ratings</button>
                                </div>
                            <?php endif; ?>
                            <p class="product-price"><?php echo number_format($product['price'], 2); ?> PHP</p>
                            <?php if ($product['description']): ?>
                                <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </main>


    <div id="reviewsModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:1000;">
        <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); width:520px; max-width:92vw; max-height:80vh; overflow:auto; background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:16px;">
            <button id="reviewsClose" style="position:absolute; top:8px; right:10px; background:#f3f4f6; width:32px; height:32px; border-radius:50%; border:1px solid #e5e7eb; cursor:pointer;">×</button>
            <h3 style="margin-bottom:8px;">Ratings & Reviews</h3>
            <div id="reviewsContent" style="line-height:1.6;"></div>
        </div>
    </div>

    <script>
        // Load cart count on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
            initSearch();
            initReviews();
        });
        
        function updateCartCount() {
            fetch('get_cart_count.php')
                .then(response => response.json())
                .then(data => {
                    const cartCount = document.querySelector('.cart-count');
                    if (cartCount) {
                        cartCount.textContent = data.count;
                        cartCount.style.opacity = data.count > 0 ? '1' : '0';
                        console.log('Cart count updated:', data.count);
                    }
                })
                .catch(error => {
                    console.error('Error updating cart count:', error);
                    // Fallback: try to show cart count anyway
                    const cartCount = document.querySelector('.cart-count');
                    if (cartCount) {
                        cartCount.style.opacity = '1';
                        cartCount.textContent = '?';
                    }
                });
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
                        // swap icons: show voice, hide search
                        const v = document.getElementById('voiceIcon');
                        if (v) v.style.display = 'inline-block';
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
                    const v = document.getElementById('voiceIcon');
                    const clickedInsideVoice = v && v.contains(e.target);
                    if (!searchIcon.contains(e.target) && !searchInput.contains(e.target) && !clickedInsideVoice) {
                        searchInput.classList.remove('active');
                        // swap back icons
                        if (v) v.style.display = 'none';
                        searchIcon.style.display = '';
                    }
                });

                // Close search input on Escape key
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        searchInput.classList.remove('active');
                        searchInput.blur();
                        // swap back icons
                        const v = document.getElementById('voiceIcon');
                        if (v) v.style.display = 'none';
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

                    let listening = false;

                    const setListeningUI = (on) => {
                        listening = on;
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
                        try { recognition.start(); setListeningUI(true); } catch (e) { /* already started */ }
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

                    recognition.addEventListener('error', () => {
                        setListeningUI(false);
                    });
                } else {
                    // If speech not supported, hide the icon
                    voiceIcon.style.display = 'none';
                }
            }
        }

        function initReviews() {
            const modal = document.getElementById('reviewsModal');
            const content = document.getElementById('reviewsContent');
            const closeBtn = document.getElementById('reviewsClose');
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.btn-show-reviews');
                if (!btn) return;
                e.preventDefault();
                const name = btn.getAttribute('data-name') || '';
                const image = btn.getAttribute('data-image') || '';
                const fd = new FormData();
                fd.append('action', 'get_product_reviews');
                fd.append('product_name', name);
                fd.append('image_url', image);
                fetch('products.php', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(data => {
                        if (!data || !data.success) { content.innerHTML = '<div style="color:#991B1B;">Failed to load reviews.</div>'; modal.style.display='block'; return; }
                        const reviews = data.reviews || [];
                        if (!reviews.length) { content.innerHTML = '<div style="color:#6B7280;">No ratings yet for this product.</div>'; modal.style.display='block'; return; }
                        content.innerHTML = reviews.map(rv => {
                            const s = '★'.repeat(Math.max(0, Math.min(5, parseInt(rv.rating || 0, 10)))) + '☆'.repeat(5 - Math.max(0, Math.min(5, parseInt(rv.rating || 0, 10))));
                            const comment = (rv.comment || '').trim();
                            const when = rv.created_at ? new Date(rv.created_at).toLocaleString() : '';
                            const email = (rv.user_email || '').trim();
                            return `<div style="padding:8px 0; border-bottom:1px solid #e5e7eb;">`+
                                   `<div style=\"display:flex; align-items:center; justify-content:space-between;\">`+
                                   `<div style=\"color:#FFD700; font-weight:700;\">${s}</div>`+
                                   `<div style=\"color:#374151; font-size:12px;\">${email}</div>`+
                                   `</div>`+
                                   `<div style=\"color:#111827;\">${comment || '<span style=\"color:#6B7280;\">(No comment)</span>'}</div>`+
                                   `<div style=\"color:#6B7280; font-size:12px; margin-top:2px;\">${when}</div>`+
                                   `</div>`;
                        }).join('');
                        modal.style.display = 'block';
                    })
                    .catch(() => { content.innerHTML = '<div style="color:#991B1B;">Network error.</div>'; modal.style.display='block'; });
            });
            if (closeBtn) closeBtn.addEventListener('click', function(){ modal.style.display='none'; });
            window.addEventListener('click', function(e){ if (e.target === modal) modal.style.display='none'; });
        }

    </script>
</body>
</html>
