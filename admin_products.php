<?php
session_start();
require_once 'config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Disable caching to ensure latest data is shown after updates
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

// Get admin info
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

$message = '';
$error = '';

// Ensure products.stock column exists
try { $pdo->exec("ALTER TABLE products ADD COLUMN stock INT NOT NULL DEFAULT 0"); } catch (Exception $e) {}

// Handle add product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? '';
    $stock = isset($_POST['stock']) ? max(0, (int)$_POST['stock']) : 0;
    $category = '';
    $image_url = '';
    // Handle image upload if provided
    if (!empty($_FILES['image_file']['name'])) {
        $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $originalName = $_FILES['image_file']['name'];
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $safeExt = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($ext));
        $filename = 'product_' . time() . '_' . mt_rand(1000,9999) . ($safeExt ? ('.' . $safeExt) : '');
        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        if (is_uploaded_file($_FILES['image_file']['tmp_name'])) {
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $targetPath)) {
                $image_url = 'uploads/products/' . $filename; // relative path for web
            } else {
                $error = "Failed to save uploaded image.";
            }
        } else {
            $error = "Invalid image upload.";
        }
    }
    
    if (!empty($name) && $price !== '') {
        try {
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $stock, $image_url]);
            $message = "Product added successfully!";
        } catch (Exception $e) {
            $error = "Error adding product: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

// Handle AJAX: update latest order status that includes a given product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_latest_order_status_for_product') {
    header('Content-Type: application/json');
    try {
        $product_id = intval($_POST['product_id'] ?? 0);
        $new_status = $_POST['payment_status'] ?? '';
        $allowed = ['pending', 'processing', 'completed', 'canceled'];
        if ($product_id <= 0 || !in_array($new_status, $allowed, true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        if ($new_status === 'completed') {
            // Update ALL pending orders that include this product to 'completed'
            $stmt = $pdo->prepare("\n                UPDATE orders o\n                JOIN order_items oi ON oi.order_id = o.id\n                SET o.payment_status = 'completed'\n                WHERE oi.product_id = ? AND o.payment_status = 'pending'\n            ");
            $stmt->execute([$product_id]);
            $affected = $stmt->rowCount();
            echo json_encode(['success' => true, 'updated_count' => $affected]);
            exit;
        } else {
            // Prefer the latest PENDING order for this product; fallback to latest any status
            $stmt = $pdo->prepare("\n                SELECT o.id\n                FROM orders o\n                JOIN order_items oi ON oi.order_id = o.id\n                WHERE oi.product_id = ? AND o.payment_status = 'pending'\n                ORDER BY o.created_at DESC\n                LIMIT 1\n            ");
            $stmt->execute([$product_id]);
            $order = $stmt->fetch();

            if (!$order) {
                $stmt = $pdo->prepare("\n                    SELECT o.id\n                    FROM orders o\n                    JOIN order_items oi ON oi.order_id = o.id\n                    WHERE oi.product_id = ?\n                    ORDER BY o.created_at DESC\n                    LIMIT 1\n                ");
                $stmt->execute([$product_id]);
                $order = $stmt->fetch();
            }

            if (!$order) {
                echo json_encode(['success' => false, 'message' => 'No orders found for this product']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order['id']]);

            echo json_encode(['success' => true, 'updated_order_id' => (int)$order['id']]);
            exit;
        }
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Server error']);
        exit;
    }
}

// Handle delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $product_id = $_POST['product_id'] ?? '';
    
    if (!empty($product_id)) {
        try {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $message = "Product deleted successfully!";
        } catch (Exception $e) {
            $error = "Error deleting product: " . $e->getMessage();
        }
    }
}

// Handle update product (from Edit modal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $name = $_POST['edit_name'] ?? '';
    $description = $_POST['edit_description'] ?? '';
    $price = $_POST['edit_price'] ?? '';
    $stock = isset($_POST['edit_stock']) ? max(0, (int)$_POST['edit_stock']) : 0;
    $current_image_url = $_POST['current_image_url'] ?? '';
    $new_image_url = $current_image_url;

    if ($product_id > 0 && !empty($name) && $price !== '') {
        try {
            if (!empty($_FILES['edit_image_file']['name'])) {
                $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
                if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
                $originalName = $_FILES['edit_image_file']['name'];
                $ext = pathinfo($originalName, PATHINFO_EXTENSION);
                $safeExt = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($ext));
                $filename = 'product_' . time() . '_' . mt_rand(1000,9999) . ($safeExt ? ('.' . $safeExt) : '');
                $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
                if (is_uploaded_file($_FILES['edit_image_file']['tmp_name'])) {
                    if (move_uploaded_file($_FILES['edit_image_file']['tmp_name'], $targetPath)) {
                        $new_image_url = 'uploads/products/' . $filename;
                    } else {
                        $error = 'Failed to save uploaded image.';
                    }
                } else {
                    $error = 'Invalid image upload.';
                }
            }

            $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ?, image_url = ? WHERE id = ?");
            $stmt->execute([$name, $description, $price, $stock, $new_image_url, $product_id]);
            $message = 'Product updated successfully!';
        } catch (Exception $e) {
            $error = 'Error updating product: ' . $e->getMessage();
        }
    } else {
        $error = 'Please provide valid product details.';
    }
}

try {
    // Get all products
    $stmt = $pdo->prepare("SELECT * FROM products ORDER BY created_at DESC");
    $stmt->execute();
    $products = $stmt->fetchAll();

    // Map of product_id to latest order status (if any)
    $latest_status_by_product = [];
    if (!empty($products)) {
        $productIds = array_map(function($p){ return (int)$p['id']; }, $products);
        // Fetch latest order per product via order_items join
        $in = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $pdo->prepare("
            SELECT oi.product_id, o.payment_status, o.created_at
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            WHERE oi.product_id IN ($in)
            ORDER BY o.created_at DESC
        ");
        $stmt->execute($productIds);
        $rows = $stmt->fetchAll();
        foreach ($rows as $row) {
            $pid = (int)$row['product_id'];
            if (!isset($latest_status_by_product[$pid])) {
                $latest_status_by_product[$pid] = $row['payment_status'];
            }
        }
    }

    $product_count = count($products);
    
} catch (Exception $e) {
    $products = [];
    $latest_status_by_product = [];
    $product_count = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management - MY CLOTHING!</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9fafb;
            color: #111827;
        }

        /* Top Bar */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 50;
            width: 100%;
            background: #0f172a;
            color: #e5e7eb;
            border-bottom: 1px solid #1f2937;
        }

        .topbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 24px;
            position: relative;
        }

        .topbar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            letter-spacing: .3px;
        }

        .topbar-brand img { height: 28px; width: 28px; border-radius: 6px; }

        .topbar-actions { display: flex; align-items: center; gap: 12px; }

        .header-quote { color: #cbd5e1; font-size: 14px; font-style: italic; }
        .topbar .header-quote { position: absolute; left: 50%; transform: translateX(-50%); white-space: nowrap; pointer-events: none; }

        /* Notification bell */
        .notif { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 9999px; background: #1f2937; border: 1px solid #374151; color: #e5e7eb; cursor:pointer; }
        .notif:hover { background: #111827; }
        .notif-count { position: absolute; top: -4px; right: -4px; background: #ef4444; color: #fff; border-radius: 9999px; padding: 0 6px; font-size: 11px; line-height: 18px; min-width: 18px; text-align: center; border: 1px solid #991B1B; }
        .notif-dropdown { position: absolute; top: 44px; right: 0; width: 240px; background: #0b1220; border: 1px solid #1f2937; border-radius: 8px; box-shadow: 0 8px 18px rgba(0,0,0,0.35); display: none; }
        .notif-header { padding: 8px 10px; color: #cbd5e1; border-bottom: 1px solid #1f2937; font-size: 12px; }
        .notif-list { max-height: none; overflow: visible; }
        .notif-item { padding: 8px 10px; color: #e5e7eb; border-bottom: 1px solid #111827; cursor: pointer; display: flex; gap: 6px; align-items: center; font-size: 12px; }
        .notif-item:hover { background: #111827; }
        .notif-empty { padding: 12px; color: #94a3b8; text-align: center; }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #111827;
            color: #e5e7eb;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            border-right: 1px solid #1f2937;
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
            padding: 0 20px;
        }

        .logo img {
            max-width: 120px;
            height: auto;
            border-radius: 8px;
            display: block;
            margin: 0 auto;
            filter: drop-shadow(0 2px 6px rgba(0,0,0,0.2));
        }

        .nav-menu {
            list-style: none;
        }

        .nav-menu li {
            margin-bottom: 5px;
        }

        .nav-menu a {
            display: block;
            padding: 12px 18px;
            color: #e5e7eb;
            text-decoration: none;
            transition: background-color 0.2s ease, color 0.2s ease;
            border-radius: 8px;
            margin: 6px 16px;
            text-align: center;
            font-weight: 500;
        }

        .nav-menu a:hover {
            background: #1f2937;
            color: #ffffff;
        }

        .nav-menu a.active {
            background: #374151;
            color: #ffffff;
        }

        /* Main Content */
        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 30px;
        }

        .header {
            background: #ffffff;
            padding: 20px 24px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text {
            font-size: 24px;
            font-weight: 300;
            color: #333;
        }

        .admin-info {
            color: #666;
            font-size: 14px;
        }

        /* Stats Card */
        .stats-section {
            margin-bottom: 30px;
        }

        .stat-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            text-align: center;
            max-width: 300px;
        }

        .stat-card.products { background: #ffffff; color: #111827; }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
        }

        /* Add Product Form */
        .add-product-section {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            margin-bottom: 24px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e5e7eb;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
            width: 100%;
            max-width: 100%;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.4);
        }

        /* Products Grid */
        .products-section {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .product-card {
            border: 2px solid #f0f0f0;
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s ease;
            background: white;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-color: #667eea;
        }

        .product-image {
            width: 100%;
            height: 200px;
            overflow: hidden;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-image .no-image {
            color: #999;
            font-size: 14px;
        }

        .product-info {
            padding: 20px;
        }

        .product-name {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .product-category {
            color: #667eea;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .product-description {
            color: #666;
            font-size: 14px;
            margin-bottom: 12px;
            line-height: 1.4;
        }

        .product-price {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin-bottom: 15px;
        }

        .product-actions {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            padding: 8px 16px;
            font-size: 12px;
        }

        /* Messages */
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Status badge (reuse styles similar to orders page) */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #cce5ff;
            color: #004085;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-canceled {
            background: #f8d7da;
            color: #721c24;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .form-grid { grid-template-columns: 1fr; }

            .products-grid {
                grid-template-columns: 1fr;
            }
        }

        
    </style>
</head>
<body>
    <div class="topbar">
        <div class="topbar-inner">
            <div class="topbar-brand">
                <img src="./images/jhmz.png" alt="Brand">
                <div>Products</div>
            </div>
            <div class="topbar-actions">
                <div class="music-icon" title="Background Music" onclick="toggleMusic()" style="display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:9999px; background:#1f2937; border:1px solid #374151; color:#e5e7eb; cursor:pointer; margin-right:12px;">
                    <span style="font-size:16px;">🎵</span>
                </div>
                <div class="notif" title="Notifications" onclick="toggleNotifDropdown(event)">
                    <span style="font-size:16px;">🔔</span>
                    <span id="notifCount" class="notif-count" style="display:none">0</span>
                    <div id="notifDropdown" class="notif-dropdown">
                        <div class="notif-header">Recent Pending Orders</div>
                        <div id="notifList" class="notif-list">
                            <div class="notif-empty">No new pending orders</div>
                        </div>
                    </div>
                </div>
                <span class="header-quote">"Don't stop when you're tired. Stop when you're done."</span>
                <a class="btn" href="admin_logout.php" style="padding:6px 12px; background:#334155; color:#fff; border-radius:8px; text-decoration:none; border:1px solid #475569;">Logout</a>
            </div>
        </div>
    </div>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <img src="./images/jhmz.png" alt="JHMZ Logo">
            </div>
            <ul class="nav-menu">
                <li><a href="admin_dashboard.php">Dashboard</a></li>
                <li><a href="admin_orders.php">Orders</a></li>
                <li><a href="admin_products.php" class="active">Products</a></li>
                <li><a href="admin_users.php">Users</a></li>
                <li><a href="admin_logout.php">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div>
                    <div class="welcome-text">Products Management</div>
                    <div class="admin-info">Manage your clothing products</div>
                </div>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="message success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-section">
                <div class="stat-card products">
                    <div class="stat-number"><?php echo $product_count; ?></div>
                    <div class="stat-label">Total Products</div>
                </div>
            </div>

            <!-- Add Product Form -->
            <div class="add-product-section">
                <h2 class="section-title">Add New Product</h2>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Product Name *</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="price">Price (₱) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="stock">Stock *</label>
                            <input type="number" id="stock" name="stock" min="0" value="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="image_file">Product Image</label>
                            <input type="file" id="image_file" name="image_file" accept="image/*">
                        </div>
                        <div class="form-group full-width">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" placeholder="Product description..."></textarea>
                        </div>
                    </div>
                    <button type="submit" name="add_product" class="btn btn-primary">Add Product</button>
                </form>
            </div>

            <!-- Products Grid -->
            <div class="products-section">
                <h2 class="section-title">All Products</h2>
                
                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <div>👕</div>
                        <p>No products found. Add your first product above!</p>
                    </div>
                <?php else: ?>
                    <div class="products-grid">
                        <?php foreach ($products as $product): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <?php if (!empty($product['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php else: ?>
                                        <div class="no-image">No Image</div>
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    
                                    <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                                    <div class="product-description"><?php echo htmlspecialchars($product['description']); ?></div>
                                    <div class="product-price">₱<?php echo number_format($product['price'], 2); ?></div>
                                    <div class="product-actions">
                                        <button onclick="deleteProduct(<?php echo (int)$product['id']; ?>)" class="btn btn-danger btn-small">Delete</button>
                                        <button class="btn btn-primary btn-small" onclick="openEditModal(<?php echo (int)$product['id']; ?>, '<?php echo htmlspecialchars(addslashes($product['name'])); ?>', '<?php echo htmlspecialchars(addslashes($product['description'])); ?>', '<?php echo (float)$product['price']; ?>', '<?php echo (int)($product['stock'] ?? 0); ?>', '<?php echo htmlspecialchars(addslashes($product['image_url'])); ?>')">Edit</button>
                                        <?php if ((int)($product['stock'] ?? 0) <= 0): ?>
                                            <span class="status-badge status-canceled" title="This product is out of stock">Out of stock</span>
                                        <?php else: ?>
                                            <span class="status-badge status-processing" title="Available stock">Stock: <?php echo (int)$product['stock']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:1000;">
        <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff; padding:20px; border-radius:12px; width:90%; max-width:520px; border:1px solid #e5e7eb; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <h3 style="margin:0;">Edit Product</h3>
                <button onclick="closeEditModal()" style="background:#f3f4f6; border:1px solid #e5e7eb; border-radius:8px; padding:6px 10px; cursor:pointer;">Close</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" id="edit_product_id" name="product_id">
                <input type="hidden" id="current_image_url" name="current_image_url">
                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="form-group">
                        <label for="edit_name">Product Name *</label>
                        <input type="text" id="edit_name" name="edit_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_price">Price (₱) *</label>
                        <input type="number" id="edit_price" name="edit_price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_stock">Stock *</label>
                        <input type="number" id="edit_stock" name="edit_stock" min="0" value="0" required>
                    </div>
                    <div class="form-group full-width">
                        <label for="edit_description">Description</label>
                        <textarea id="edit_description" name="edit_description" placeholder="Product description..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit_image_file">Replace Image (optional)</label>
                        <input type="file" id="edit_image_file" name="edit_image_file" accept="image/*">
                        <img id="edit_image_preview" src="" alt="Preview" style="display:none; margin-top:8px; width:100%; max-height:200px; object-fit:cover; border:1px solid #e5e7eb; border-radius:8px;" />
                    </div>
                </div>
                <div style="margin-top:12px; display:flex; gap:10px; justify-content:flex-end;">
                    <button type="button" onclick="closeEditModal()" class="btn" style="background:#e5e7eb;">Cancel</button>
                    <button type="submit" name="update_product" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        

        // Notification bell: polling and dropdown (reuse dashboard endpoints)
        (function refreshNotif() {
            fetch('admin_dashboard.php?ajax=new_orders_count')
                .then(r => r.json())
                .then(data => {
                    const el = document.getElementById('notifCount');
                    if (!el) return;
                    const count = (data && data.success) ? (parseInt(data.count) || 0) : 0;
                    if (count > 0) { el.textContent = count; el.style.display = 'inline-block'; }
                    else { el.style.display = 'none'; }
                })
                .catch(() => {})
                .finally(() => { setTimeout(refreshNotif, 15000); });
        })();

        function toggleNotifDropdown(e) {
            e.stopPropagation();
            const dd = document.getElementById('notifDropdown');
            const visible = dd.style.display === 'block';
            dd.style.display = visible ? 'none' : 'block';
            if (!visible) loadNotifList();
        }
        document.addEventListener('click', function() {
            const dd = document.getElementById('notifDropdown');
            if (dd) dd.style.display = 'none';
        });
        function loadNotifList() {
            fetch('admin_dashboard.php?ajax=new_orders_list')
                .then(r => r.json())
                .then(data => {
                    const list = document.getElementById('notifList');
                    if (!list) return;
                    const orders = (data && data.success) ? (data.orders || []) : [];
                    if (!orders.length) { list.innerHTML = '<div class="notif-empty">No new pending orders</div>'; return; }
                    list.innerHTML = orders.map(o => {
                        const name = [(o.firstname||''),(o.lastname||'')].join(' ').trim() || 'Unknown Customer';
                        const when = new Date(o.created_at).toLocaleString();
                        return `<div class=\"notif-item\" onclick=\"window.location.href='admin_orders.php'\">`+
                               `<div style=\"font-size:18px\">🧾</div>`+
                               `<div><div style=\"font-weight:600\">${name}</div>`+
                               `<div style=\"font-size:12px; color:#94a3b8\">Ref: ${o.reference_number || ''} • ${when}</div>`+
                               `</div></div>`;
                    }).join('');
                })
                .catch(() => {
                    const list = document.getElementById('notifList');
                    if (list) list.innerHTML = '<div class="notif-empty">Failed to load</div>';
                });
        }
        function openEditModal(id, name, description, price, stock, imageUrl) {
            const modal = document.getElementById('editModal');
            document.getElementById('edit_product_id').value = id;
            document.getElementById('edit_name').value = name.replace(/\n/g,'\n');
            document.getElementById('edit_description').value = description.replace(/\n/g,'\n');
            document.getElementById('edit_price').value = price;
            const stockEl = document.getElementById('edit_stock');
            if (stockEl) stockEl.value = stock;
            document.getElementById('current_image_url').value = imageUrl || '';
            const preview = document.getElementById('edit_image_preview');
            if (imageUrl) { preview.src = imageUrl; preview.style.display = 'block'; }
            else { preview.style.display = 'none'; }
            modal.style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteProduct(productId) {
            showDeleteConfirm(productId);
        }

        function showDeleteConfirm(productId) {
            // Create custom delete confirmation modal
            const modal = document.createElement('div');
            modal.id = 'deleteConfirmModal';
            modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.6);display:flex;align-items:center;justify-content:center;z-index:9999;backdrop-filter:blur(4px);';
            
            modal.innerHTML = `
                <div style="background:#fff;border-radius:16px;box-shadow:0 25px 50px rgba(0,0,0,0.25);width:90%;max-width:420px;overflow:hidden;animation:modalSlideIn 0.3s ease-out;">
                    <div style="background:linear-gradient(135deg, #ef4444 0%, #dc2626 100%);color:#fff;padding:20px 24px;text-align:center;">
                        <div style="font-size:48px;margin-bottom:12px;">⚠️</div>
                        <h3 style="margin:0;font-size:20px;font-weight:600;">Delete Product</h3>
                        <p style="margin:8px 0 0;font-size:14px;opacity:0.9;">This action cannot be undone</p>
                    </div>
                    <div style="padding:24px;">
                        <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:16px;margin-bottom:20px;">
                            <div style="display:flex;align-items:center;gap:12px;">
                                <div style="width:40px;height:40px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:20px;">👕</div>
                                <div>
                                    <div style="font-weight:600;color:#991b1b;margin-bottom:4px;">Warning</div>
                                    <div style="font-size:14px;color:#7f1d1d;">You are about to permanently delete this product. This action cannot be reversed and all associated data will be lost.</div>
                                </div>
                            </div>
                        </div>
                        <div style="display:flex;gap:12px;justify-content:flex-end;">
                            <button id="deleteCancelBtn" style="padding:12px 20px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;color:#374151;cursor:pointer;font-weight:500;transition:all 0.2s ease;">Cancel</button>
                            <button id="deleteConfirmBtn" style="padding:12px 20px;border:1px solid #dc2626;border-radius:8px;background:#ef4444;color:#fff;cursor:pointer;font-weight:500;transition:all 0.2s ease;">Delete Product</button>
                        </div>
                    </div>
                </div>
            `;
            
            // Add CSS animation
            const style = document.createElement('style');
            style.textContent = `
                @keyframes modalSlideIn {
                    from { opacity: 0; transform: scale(0.9) translateY(-20px); }
                    to { opacity: 1; transform: scale(1) translateY(0); }
                }
                #deleteCancelBtn:hover { background:#f9fafb; border-color:#d1d5db; }
                #deleteConfirmBtn:hover { background:#dc2626; transform:translateY(-1px); box-shadow:0 4px 12px rgba(239,68,68,0.3); }
            `;
            document.head.appendChild(style);
            
            document.body.appendChild(modal);
            
            // Event listeners
            document.getElementById('deleteCancelBtn').onclick = function() {
                document.body.removeChild(modal);
                document.head.removeChild(style);
            };
            
            document.getElementById('deleteConfirmBtn').onclick = function() {
                // Create form and submit
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                form.innerHTML = `
                    <input type="hidden" name="product_id" value="${productId}">
                    <input type="hidden" name="delete_product" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
                
                // Close modal
                document.body.removeChild(modal);
                document.head.removeChild(style);
            };
            
            // Close on overlay click
            modal.onclick = function(e) {
                if (e.target === modal) {
                    document.body.removeChild(modal);
                    document.head.removeChild(style);
                }
            };
        }

        function toggleMusic() {
            // Check if background music iframe exists
            let musicIframe = document.getElementById('backgroundMusic');
            if (!musicIframe) {
                // Create hidden iframe for background music
                musicIframe = document.createElement('iframe');
                musicIframe.id = 'backgroundMusic';
                musicIframe.src = 'https://www.youtube.com/embed/weU76DGHKU0?autoplay=1&mute=0&loop=1&playlist=weU76DGHKU0&controls=0&showinfo=0&rel=0&modestbranding=1&iv_load_policy=3&fs=0&disablekb=1&cc_load_policy=0';
                musicIframe.style.display = 'none';
                musicIframe.style.width = '0';
                musicIframe.style.height = '0';
                musicIframe.style.border = 'none';
                musicIframe.allow = 'autoplay; encrypted-media';
                document.body.appendChild(musicIframe);
                
                // Update music icon to show it's playing
                const musicIcon = document.querySelector('.music-icon span');
                if (musicIcon) musicIcon.textContent = '🎶';
                
                // Store music state in localStorage
                localStorage.setItem('adminMusicPlaying', 'true');
                
                alert('Background music started!');
            } else {
                // Toggle music on/off
                const isPlaying = musicIframe.src.includes('autoplay=1');
                if (isPlaying) {
                    musicIframe.src = musicIframe.src.replace('autoplay=1', 'autoplay=0');
                    const musicIcon = document.querySelector('.music-icon span');
                    if (musicIcon) musicIcon.textContent = '🎵';
                    localStorage.setItem('adminMusicPlaying', 'false');
                    alert('Background music paused!');
                } else {
                    musicIframe.src = musicIframe.src.replace('autoplay=0', 'autoplay=1');
                    const musicIcon = document.querySelector('.music-icon span');
                    if (musicIcon) musicIcon.textContent = '🎶';
                    localStorage.setItem('adminMusicPlaying', 'true');
                    alert('Background music resumed!');
                }
            }
        }

        // Auto-start music if it was playing before
        document.addEventListener('DOMContentLoaded', function() {
            const wasPlaying = localStorage.getItem('adminMusicPlaying') === 'true';
            if (wasPlaying) {
                // Start music automatically
                let musicIframe = document.getElementById('backgroundMusic');
                if (!musicIframe) {
                    musicIframe = document.createElement('iframe');
                    musicIframe.id = 'backgroundMusic';
                    musicIframe.src = 'https://www.youtube.com/embed/weU76DGHKU0?autoplay=1&mute=0&loop=1&playlist=weU76DGHKU0&controls=0&showinfo=0&rel=0&modestbranding=1&iv_load_policy=3&fs=0&disablekb=1&cc_load_policy=0';
                    musicIframe.style.display = 'none';
                    musicIframe.style.width = '0';
                    musicIframe.style.height = '0';
                    musicIframe.style.border = 'none';
                    musicIframe.allow = 'autoplay; encrypted-media';
                    document.body.appendChild(musicIframe);
                    
                    // Update music icon to show it's playing
                    const musicIcon = document.querySelector('.music-icon span');
                    if (musicIcon) musicIcon.textContent = '🎶';
                }
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Animate product cards on load
            const productCards = document.querySelectorAll('.product-card');
            productCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                    card.style.transition = 'all 0.5s ease';
                    
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, 100);
                }, index * 100);
            });

            // Auto-hide messages after 5 seconds
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                setTimeout(() => {
                    message.style.opacity = '0';
                    message.style.transform = 'translateY(-10px)';
                    setTimeout(() => {
                        message.remove();
                    }, 300);
                }, 5000);
            });

            // Handle per-product latest status update via AJAX
            document.addEventListener('change', function(e) {
                if (e.target && e.target.classList.contains('product-status-select')) {
                    const select = e.target;
                    const productId = select.getAttribute('data-product-id');
                    const newStatus = select.value;
                    if (!newStatus) return;

                    // Ask server to update latest order that includes this product
                    const formData = new FormData();
                    formData.append('action', 'update_latest_order_status_for_product');
                    formData.append('product_id', productId);
                    formData.append('payment_status', newStatus);
                    formData.append('ajax', '1');

                    fetch('admin_products.php', { method: 'POST', body: formData })
                        .then(r => r.json())
                        .then(data => {
                            if (data && data.success) {
                                if (data.updated_count !== undefined) {
                                    alert('Updated ' + data.updated_count + ' pending order(s) to Completed.');
                                } else {
                                    alert('Latest order status for this product updated.');
                                }
                                const badge = document.getElementById('pbadge-' + productId);
                                if (badge) {
                                    badge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                                    badge.className = 'status-badge status-' + newStatus;
                                }
                            } else {
                                alert(data && data.message ? data.message : 'Failed to update status.');
                            }
                        })
                        .catch(() => alert('Network error while updating status.'));
                }
            });
        });
    </script>
</body>
</html>
