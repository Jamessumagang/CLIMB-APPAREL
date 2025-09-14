<?php
session_start();
require_once 'config/database.php';

// Get search query from URL parameter
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$products = [];

// If there's a search query, search for products
if (!empty($searchQuery)) {
    try {
        // Search in product name and description
        $stmt = $pdo->prepare("SELECT * FROM products WHERE name LIKE ? OR description LIKE ? ORDER BY created_at DESC");
        $searchTerm = '%' . $searchQuery . '%';
        $stmt->execute([$searchTerm, $searchTerm]);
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
    <title>Search Results - JHMZ</title>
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
            padding: 12px 0;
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
            transition: all 0.3s ease;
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

        .logo {
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logo img {
            height: 75px;
            width: 100px;
            transition: all 0.3s ease;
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
            transform: scale(0.9);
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

        .search-header {
            margin-bottom: 30px;
            text-align: center;
        }

        .search-title {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #000;
        }

        .search-query {
            font-size: 16px;
            color: #666;
            margin-bottom: 20px;
        }

        .search-results-count {
            font-size: 14px;
            color: #999;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 30px;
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

        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-results h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #000;
        }

        .no-results p {
            font-size: 14px;
            margin-bottom: 20px;
        }

        .back-to-products {
            display: inline-block;
            background-color: #000;
            color: #fff;
            padding: 12px 24px;
            text-decoration: none;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: all 0.3s ease;
            border-radius: 4px;
        }

        .back-to-products:hover {
            background-color: #333;
            transform: translateY(-2px);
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
                height: 50px;
                width: 80px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
            }
            
            .main-content {
                padding: 20px 15px;
            }

            .search-title {
                font-size: 20px;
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
                <div class="search-container">
                    <input type="text" class="search-input" placeholder="Search products..." id="searchInput" value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <svg class="nav-icon" id="searchIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span style="color: #000; font-size: 14px; font-weight: 600; margin-right: 10px;">
                        Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                    </span>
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
                    <span class="cart-count" style="position: absolute; top: -8px; right: -8px; background-color: #000; color: #fff; border-radius: 50%; width: 18px; height: 18px; font-size: 12px; display: flex; align-items: center; justify-content: center; font-weight: bold; opacity: 0;">0</span>
                </a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="search-header">
            <h1 class="search-title">Search Results</h1>
            <?php if (!empty($searchQuery)): ?>
                <p class="search-query">Searching for: "<strong><?php echo htmlspecialchars($searchQuery); ?></strong>"</p>
                <p class="search-results-count"><?php echo count($products); ?> result(s) found</p>
            <?php endif; ?>
        </div>

        <?php if (empty($searchQuery)): ?>
            <div class="no-results">
                <h3>No Search Query</h3>
                <p>Please enter a search term to find products.</p>
                <a href="products.php" class="back-to-products">View All Products</a>
            </div>
        <?php elseif (empty($products)): ?>
            <div class="no-results">
                <h3>No Results Found</h3>
                <p>Sorry, we couldn't find any products matching "<strong><?php echo htmlspecialchars($searchQuery); ?></strong>".</p>
                <p>Try searching with different keywords or browse all our products.</p>
                <a href="products.php" class="back-to-products">View All Products</a>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="product-card-link">
                        <div class="product-card">
                            <div class="product-image">
                                <?php if ($product['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <div style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; background: #f0f0f0; color: #999;">
                                        Product Image
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="product-price"><?php echo number_format($product['price'], 2); ?> PHP</p>
                                <?php if ($product['description']): ?>
                                    <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        // Load cart count on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
            initSearch();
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
            
            if (searchIcon && searchInput) {
                // Show search input if there's already a search query
                if (searchInput.value.trim()) {
                    searchInput.classList.add('active');
                }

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
    </script>

</body>
</html>
