<?php
session_start();
require_once 'config/database.php';

// Require user login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Handle AJAX early to return clean JSON before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    try {
        if ($_POST['action'] === 'get_order_items') {
            $order_id = intval($_POST['order_id'] ?? 0);
            if ($order_id <= 0) { echo json_encode(['success' => false]); exit; }
            // Ensure the order belongs to the logged-in user
            $check = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
            $check->execute([$order_id, $_SESSION['user_id']]);
            if (!$check->fetch()) { echo json_encode(['success' => false]); exit; }
            // Include whether each product has already been rated by this user for this order
            $stmt = $pdo->prepare("SELECT 
                                        oi.product_name, oi.quantity, oi.size, oi.product_price, oi.image_url,
                                        CASE WHEN pr.id IS NULL THEN 0 ELSE 1 END AS rated
                                    FROM order_items oi
                                    LEFT JOIN product_ratings pr
                                      ON pr.order_id = oi.order_id
                                     AND pr.user_id = ?
                                     AND pr.product_name = oi.product_name
                                     AND COALESCE(pr.size, '') = COALESCE(oi.size, '')
                                    WHERE oi.order_id = ?");
            $stmt->execute([$_SESSION['user_id'], $order_id]);
            $items = $stmt->fetchAll();
            echo json_encode(['success' => true, 'items' => $items]);
            exit;
        } elseif ($_POST['action'] === 'submit_product_rating') {
            $order_id = intval($_POST['order_id'] ?? 0);
            $product_name = trim($_POST['product_name'] ?? '');
            $size = trim($_POST['size'] ?? '');
            $rating = intval($_POST['rating'] ?? 0);
            $comment = trim($_POST['comment'] ?? '');
            if ($order_id <= 0 || $rating < 1 || $rating > 5 || $product_name === '') { echo json_encode(['success' => false, 'message' => 'Invalid data']); exit; }
            
            // Validate ownership and completed status
            $check = $pdo->prepare("SELECT payment_status FROM orders WHERE id = ? AND user_id = ?");
            $check->execute([$order_id, $_SESSION['user_id']]);
            $row = $check->fetch();
            if (!$row) { echo json_encode(['success' => false, 'message' => 'Order not found']); exit; }
            if (strtolower($row['payment_status']) !== 'completed') { echo json_encode(['success' => false, 'message' => 'You can only rate completed orders']); exit; }

            // Ensure product ratings table exists
            $pdo->exec("CREATE TABLE IF NOT EXISTS product_ratings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_id INT NOT NULL,
                user_id INT NOT NULL,
                product_name VARCHAR(255) NOT NULL,
                size VARCHAR(64) NULL,
                rating TINYINT NOT NULL,
                comment TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_order_user_product_size (order_id, user_id, product_name, size)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            

            // Upsert rating
            $stmt = $pdo->prepare("INSERT INTO product_ratings (order_id, user_id, product_name, size, rating, comment) VALUES (?, ?, ?, ?, ?, ?)
                                   ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = CURRENT_TIMESTAMP");
            $stmt->execute([$order_id, $_SESSION['user_id'], $product_name, $size, $rating, $comment]);
            echo json_encode(['success' => true]);
            exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Server error']);
        exit;
    }
}

// Fetch user's orders (hide orders that the user already rated)
$orders = [];
try {
    // Ensure expected_delivery column exists (ignore if already exists)
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN expected_delivery DATETIME NULL"); } catch (Exception $e) {}
    $stmt = $pdo->prepare(
        "SELECT id, reference_number, total_amount, payment_method, payment_status, created_at, expected_delivery,
                (
                    SELECT COUNT(*) FROM order_items oi
                    WHERE oi.order_id = o.id
                      AND NOT EXISTS (
                        SELECT 1 FROM product_ratings pr
                        WHERE pr.order_id = o.id
                          AND pr.user_id = ?
                          AND pr.product_name = oi.product_name
                          AND COALESCE(pr.size, '') = COALESCE(oi.size, '')
                      )
                ) AS unrated_count
         FROM orders o
         WHERE o.user_id = ?
           AND EXISTS (
               SELECT 1
               FROM order_items oi
               WHERE oi.order_id = o.id
                 AND NOT EXISTS (
                     SELECT 1 FROM product_ratings pr
                     WHERE pr.order_id = o.id
                       AND pr.user_id = ?
                       AND pr.product_name = oi.product_name
                       AND COALESCE(pr.size, '') = COALESCE(oi.size, '')
                 )
           )
         ORDER BY o.created_at DESC"
    );
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
} catch (Exception $e) {
    $orders = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - JHMZ</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #fff; color: #000; }
        .header { position: fixed; top: 0; left: 0; right: 0; background:#fff; border-bottom:1px solid #e0e0e0; z-index:1000; padding:15px 0; }
        .header-content { display:flex; justify-content: space-between; align-items:center; max-width:1200px; margin:0 auto; padding:0 20px; min-height:70px; }
        .nav-left { display:flex; gap:30px; }
        .nav-link { text-decoration:none; color:#000; font-weight:bold; font-size:14px; letter-spacing:1px; text-transform:uppercase; transition: transform 0.2s ease; }
        .nav-link:hover { transform: scale(1.1); }
        .nav-link.active { text-decoration:none; }
        .logo { text-decoration:none; transition: all 0.3s ease; }
        .logo img { height:75px; width:80px; }
        .logo:hover { transform: scale(1.05); }
        .nav-right { display:flex; gap:20px; align-items:center; }
        .nav-icon { width:24px; height:24px; cursor:pointer; transition: all 0.3s ease; position: relative; }
        .nav-icon:hover { transform: scale(1.2); opacity:0.8; }
        .nav-icon:active { animation: shake 0.3s ease-in-out; transition: transform 0.1s ease; }
        .nav-icon.profile-icon { color:#000; }
        .search-container { position: relative; display:inline-block; }
        .search-input { position:absolute; top:50%; right:0; transform: translateY(-50%); width:0; padding:0; border:none; background:transparent; color:#000; font-size:14px; transition: all 0.3s ease; opacity:0; pointer-events:none; }
        .search-input.active { width:200px; padding:8px 12px; border:1px solid #000; background:#fff; opacity:1; pointer-events:auto; }
        .search-input:focus { outline:none; border-color:#333; }
        .cart-count { position:absolute; top:-8px; right:-8px; background:#000; color:#fff; border-radius:50%; width:18px; height:18px; font-size:12px; display:flex; align-items:center; justify-content:center; font-weight:bold; }
        @keyframes shake { 0%,100%{transform:translateX(0)} 10%,30%,50%,70%,90%{transform:translateX(-2px)} 20%,40%,60%,80%{transform:translateX(2px)} }
        .main { max-width: 1100px; margin: 100px auto 24px; padding: 0 16px; }
        .card { background:#fff; border:1px solid #e5e7eb; border-radius:14px; overflow:hidden; box-shadow:0 8px 24px rgba(0,0,0,0.06); }
        .section-header { padding: 16px; background:#111827; color:#fff; font-weight:600; }
        .section-header-inner { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .section-actions { display:flex; align-items:center; gap:10px; }
        .btn.solid { background:#000; color:#fff; border-color:#000; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 16px; border-bottom: 1px solid #e5e7eb; text-align:left; }
        th { background:#f8fafc; color:#111827; text-transform:uppercase; font-size:12px; letter-spacing:.04em; font-weight:700; }
        tr:nth-child(even) { background:#fafafa; }
        tbody tr:hover { background:#f9fafb; }
        .status { padding: 6px 10px; border-radius: 9999px; font-size: 12px; border:1px solid #e5e7eb; display:inline-block; font-weight:600; }
        .s-pending { background:#FFF1F2; color:#9f1239; border-color:#ffe4e6; }
        .s-processing { background:#E0F2FE; color:#075985; border-color:#bae6fd; }
        .s-shipping { background:#F3E8FF; color:#6b21a8; border-color:#e9d5ff; }
        .s-completed { background:#DCFCE7; color:#065f46; border-color:#bbf7d0; }
        .s-canceled { background:#FFE4E6; color:#7f1d1d; border-color:#fecdd3; }
        .btn { display:inline-flex; align-items:center; gap:6px; padding:8px 10px; border:1px solid #e5e7eb; border-radius:8px; background:#fff; color:#000; cursor:pointer; }
        .badge { display:inline-block; padding:4px 8px; font-size:11px; border-radius:9999px; margin-left:8px; font-weight:700; text-decoration:none; }
        .badge:link, .badge:visited, .badge:hover, .badge:active { text-decoration: none; }
        .badge-alert { background:#FEF2F2; color:#991B1B; border:1px solid #FCA5A5; box-shadow:0 0 0 0 rgba(239,68,68,0.6); animation: pulseAlert 1.6s ease-in-out infinite; }
        @keyframes pulseAlert { 0% { box-shadow:0 0 0 0 rgba(239,68,68,0.6);} 70% { box-shadow:0 0 0 8px rgba(239,68,68,0);} 100% { box-shadow:0 0 0 0 rgba(239,68,68,0);} }
        .empty { text-align:center; color:#666; padding: 64px 16px; }
        .empty h3 { font-size:20px; color:#111827; margin-bottom:6px; }
        .empty p { font-size:14px; }
        .modal { display:none; position: fixed; inset:0; background: rgba(0,0,0,.5); z-index: 1000; }
        .modal-content { position:absolute; top:50%; left:50%; transform: translate(-50%, -50%); background:#fff; border-radius:14px; border:1px solid #e5e7eb; box-shadow:0 10px 30px rgba(0,0,0,0.15); padding:16px; width: 520px; max-width: 92vw; max-height: 80vh; overflow:auto; }
        .close { position:absolute; top:8px; right:10px; background:#f3f4f6; width:32px; height:32px; border-radius:50%; border:1px solid #e5e7eb; cursor:pointer; display:flex; align-items:center; justify-content:center; }
        .items-row { display:flex; gap:8px; align-items:center; padding:8px 0; border-bottom:1px solid #e5e7eb; }
        .items-row:last-child { border-bottom:none; }
        .thumb { width:36px; height:36px; object-fit:cover; border-radius:6px; border:1px solid #e5e7eb; }
        .items-main { flex:1; }
        .meta { color:#666; font-size:12px; }
        /* Orders rating form styles */
        #ratingSection { border-top:1px solid #e5e7eb; padding-top:12px; }
        #stars span { font-size:22px; color:#FFD700; cursor:pointer; user-select:none; transition: transform .1s ease; }
        #stars span:hover { transform: scale(1.1); }
        #ratingComment { width:100%; margin-top:8px; padding:10px 12px; border:1px solid #e5e7eb; border-radius:8px; font-size:14px; background:#fff; }
        #ratingComment:focus { outline:none; border-color:#c7c7c7; }
        .items-main .btn-rate { padding:8px 12px; border-radius:9999px; }
        .rate-inline { margin-top:8px; padding:10px; background:#f9fafb; border:1px solid #e5e7eb; border-radius:10px; }
        .rate-inline .stars-inline { display:inline-flex; gap:6px; }
        .rate-inline .stars-inline span { font-size:18px; color:#FFD700; cursor:pointer; user-select:none; transition: transform .1s ease; }
        .rate-inline .stars-inline span:hover { transform: scale(1.1); }
        .rate-inline .comment-inline { width:100%; margin-top:6px; padding:10px 12px; border:1px solid #e5e7eb; border-radius:8px; font-size:14px; background:#fff; }
        .rate-inline .comment-inline:focus { outline:none; border-color:#c7c7c7; }
        .rate-inline .btn-submit-product-rating { margin-top:8px; border-radius:9999px; }
        #submitRatingBtn { background:#000; color:#fff; border-color:#000; border-radius:9999px; }
        #submitRatingBtn:hover { background:#333; color:#fff; }
        .btn:hover { background:#f9fafb; }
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
                    <input type="text" class="search-input" placeholder="Search products..." id="searchInput">
                    <svg class="nav-icon" id="searchIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                </div>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span style="color:#000;font-size:14px;font-weight:600;margin-right:10px;">Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                    <a href="my_orders.php" title="My Orders">
                        <svg class="nav-icon profile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </a>
                    <a href="logout.php" style="color:#000;text-decoration:none;font-size:14px;font-weight:600;padding:8px 16px;border:1px solid #000;border-radius:4px;transition:all 0.3s ease;">Logout</a>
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
                    <?php if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])): ?>
                        <span class="cart-count"><?php echo count($_SESSION['cart']); ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>
    <main class="main">
        <div class="card">
            <div class="section-header">
                <div class="section-header-inner">
                    <span>Your Orders</span>
                </div>
            </div>
            <?php if (empty($orders)): ?>
                <div class="empty">You have no orders yet.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Expected Delivery</th>
                            <th>Items</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><span style="font-family:monospace;"><?php echo htmlspecialchars($order['reference_number']); ?></span></td>
                                <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td><?php echo strtoupper($order['payment_method']) === 'COD' ? 'Cash on Delivery' : htmlspecialchars(strtoupper($order['payment_method'])); ?></td>
                                <td>
                                    <?php $ps = strtolower($order['payment_status']); ?>
                                    <span class="status <?php echo 's-' . $ps; ?>"><?php echo ucfirst($ps); ?></span>
                                </td>
                                <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <?php if (!empty($order['expected_delivery'])): ?>
                                        <?php echo date('M d, Y', strtotime($order['expected_delivery'])); ?>
                                    <?php else: ?>
                                        <span class="meta">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                        <button class="btn" onclick="viewItems(<?php echo (int)$order['id']; ?>, '<?php echo $ps; ?>')">View Items</button>
                                        <?php if ($ps === 'completed'): ?>
                                            <?php $pending = (int)($order['unrated_count'] ?? 0); ?>
                                            <?php if ($pending > 0): ?>
                                                <a href="#" class="badge badge-alert" onclick="viewItems(<?php echo (int)$order['id']; ?>, '<?php echo $ps; ?>'); return false;" title="Rate your products">
                                                    Ratings
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <div id="itemsModal" class="modal">
        <div class="modal-content">
            <button class="close" onclick="closeItems()">×</button>
            <h3 style="margin-bottom:8px;">Order Items</h3>
            <div id="itemsContent"></div>
        </div>
    </div>

    <script>
        function initSearch() {
            const searchIcon = document.getElementById('searchIcon');
            const searchInput = document.getElementById('searchInput');
            if (searchIcon && searchInput) {
                searchIcon.addEventListener('click', function() {
                    searchInput.classList.toggle('active');
                    if (searchInput.classList.contains('active')) { searchInput.focus(); }
                });
                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        const query = searchInput.value.trim();
                        if (query) { window.location.href = 'search.php?q=' + encodeURIComponent(query); }
                    }
                });
                document.addEventListener('click', function(e) {
                    if (!searchIcon.contains(e.target) && !searchInput.contains(e.target)) {
                        searchInput.classList.remove('active');
                    }
                });
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') { searchInput.classList.remove('active'); searchInput.blur(); }
                });
            }
        }
        let currentOrderId = null;
        let currentOrderStatus = null;

        function viewItems(orderId, status) {
            currentOrderId = orderId;
            currentOrderStatus = status;
            const formData = new FormData();
            formData.append('action', 'get_order_items');
            formData.append('order_id', orderId);
            fetch('my_orders.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (!data || !data.success) { alert('Failed to load items'); return; }
                    const items = data.items || [];
                    const html = items.length ? items.map(it => `
                        <div class="items-row" data-product-name="${encodeURIComponent(it.product_name)}" data-size="${encodeURIComponent(it.size || '')}" data-rated="${Number(it.rated) === 1 ? '1' : '0'}">
                            ${it.image_url ? `<img class=\"thumb\" src=\"${it.image_url}\"/>` : ''}
                            <div class="items-main">
                                <div><strong>${it.product_name}</strong></div>
                                <div class="meta">Qty: ${it.quantity}${it.size ? ` • Size: ${it.size}` : ''}</div>
                                <div class="meta">Price: ₱${Number(it.product_price).toFixed(2)}</div>
                                ${status === 'completed' ? (
                                    Number(it.rated) === 1
                                      ? `<div class=\"meta\" style=\"margin-top:6px; color:#065F46;\">Rated ✓</div>`
                                      : `
                                        <div class=\"meta\" style=\"margin-top:6px;\">
                                            <button class=\"btn btn-rate\">Rate</button>
                                        </div>
                                        <div class=\"rate-inline\" style=\"display:none; margin-top:6px;\">
                                            <div class=\"stars-inline\" style=\"display:inline-flex; gap:6px; font-size:18px; cursor:pointer; user-select:none;\">
                                                <span data-star=\"1\">☆</span>
                                                <span data-star=\"2\">☆</span>
                                                <span data-star=\"3\">☆</span>
                                                <span data-star=\"4\">☆</span>
                                                <span data-star=\"5\">☆</span>
                                            </div>
                                            <textarea rows=\"2\" class=\"comment-inline\" placeholder=\"Optional comment\" style=\"width:100%; margin-top:6px; padding:6px; border:1px solid #e5e7eb; border-radius:6px;\"></textarea>
                                            <button class=\"btn btn-submit-product-rating\" style=\"margin-top:6px;\">Submit</button>
                                            <div class=\"msg-inline\" style=\"margin-top:4px; font-size:12px; color:#666;\"></div>
                                        </div>
                                      `
                                  ) : ''}
                            </div>
                            <div><strong>₱${(Number(it.product_price) * Number(it.quantity)).toFixed(2)}</strong></div>
                        </div>
                    `).join('') : '<div class="meta">No items found</div>';
                    document.getElementById('itemsContent').innerHTML = html;
                    document.getElementById('itemsModal').style.display = 'block';
                })
                .catch(() => alert('Network error'));
        }
        function closeItems() { document.getElementById('itemsModal').style.display = 'none'; }

        // Close on outside click
        window.addEventListener('click', function(e) {
            const m = document.getElementById('itemsModal');
            if (e.target === m) closeItems();
        });


        // Per-product rating interactions
        const itemsContent = document.getElementById('itemsContent');
        if (itemsContent) {
            itemsContent.addEventListener('click', function(e) {
                const rateBtn = e.target.closest('.btn-rate');
                if (rateBtn) {
                    const main = rateBtn.closest('.items-main');
                    const inline = main ? main.querySelector('.rate-inline') : null;
                    if (inline) inline.style.display = inline.style.display === 'none' ? 'block' : 'none';
                    return;
                }
                const submitInline = e.target.closest('.btn-submit-product-rating');
                if (submitInline) {
                    if (currentOrderStatus !== 'completed') return;
                    const row = submitInline.closest('.items-row');
                    const main = submitInline.closest('.items-main');
                    const starsWrap = main.querySelector('.stars-inline');
                    const commentEl = main.querySelector('.comment-inline');
                    const msgEl = main.querySelector('.msg-inline');
                    let selected = 0;
                    starsWrap.querySelectorAll('[data-star]').forEach(el => { if (el.textContent === '★') selected++; });
                    if (!selected) { msgEl.style.color = '#991B1B'; msgEl.textContent = 'Please select a star rating.'; return; }
                    const fd = new FormData();
                    fd.append('action', 'submit_product_rating');
                    fd.append('order_id', String(currentOrderId));
                    fd.append('product_name', decodeURIComponent(row.getAttribute('data-product-name') || ''));
                    fd.append('size', decodeURIComponent(row.getAttribute('data-size') || ''));
                    fd.append('rating', String(selected));
                    fd.append('comment', (commentEl.value || '').trim());
                    fetch('my_orders.php', { method: 'POST', body: fd })
                        .then(r => r.json())
                        .then(data => {
                            if (data && data.success) {
                                // Check if all products in this order are now rated
                                const allProductsRated = Array.from(document.querySelectorAll('.items-row')).every(item => {
                                    return item.getAttribute('data-rated') === '1' || 
                                           item.querySelector('.rate-inline') === null;
                                });
                                
                                if (allProductsRated) {
                                    // All products rated, refresh the page to remove the order
                                    msgEl.style.color = '#065F46';
                                    msgEl.textContent = 'All products rated! Refreshing...';
                                    setTimeout(() => {
                                        window.location.href = 'my_orders.php';
                                    }, 1000);
                                } else {
                                    // Mark only this product row as rated
                                    const rateBtnContainer = main.querySelector('.btn.btn-rate')?.closest('.meta');
                                    const inline = main.querySelector('.rate-inline');
                                    if (inline) inline.style.display = 'none';
                                    if (rateBtnContainer) {
                                        rateBtnContainer.innerHTML = '<span class="meta" style="color:#065F46;">Rated ✓</span>';
                                    }
                                    row.setAttribute('data-rated', '1');
                                    msgEl.style.color = '#065F46';
                                    msgEl.textContent = 'Thanks! Rating submitted.';
                                }
                            } else {
                                msgEl.style.color = '#991B1B';
                                msgEl.textContent = (data && data.message) ? data.message : 'Failed to submit rating.';
                            }
                        })
                        .catch(() => { msgEl.style.color = '#991B1B'; msgEl.textContent = 'Network error while submitting rating.'; });
                }
            });
            itemsContent.addEventListener('mouseover', function(e) {
                const s = e.target.getAttribute && e.target.getAttribute('data-star');
                if (!s) return;
                const wrap = e.target.closest('.stars-inline');
                if (!wrap) return;
                const count = parseInt(s, 10);
                wrap.querySelectorAll('[data-star]').forEach(el => {
                    const n = parseInt(el.getAttribute('data-star'), 10);
                    el.textContent = n <= count ? '★' : '☆';
                    el.style.color = n <= count ? '#FFD700' : '#999';
                });
            });
            itemsContent.addEventListener('click', function(e) {
                const s = e.target.getAttribute && e.target.getAttribute('data-star');
                if (!s) return;
                const wrap = e.target.closest('.stars-inline');
                if (!wrap) return;
                const count = parseInt(s, 10);
                wrap.dataset.fixed = String(count);
            });
        }

        document.addEventListener('DOMContentLoaded', function(){ initSearch(); });
    </script>
<?php ?>
</body>
</html>


