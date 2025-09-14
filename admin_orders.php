<?php
session_start();
require_once 'config/database.php';

// Admin authentication check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Disable caching to ensure latest data is shown after updates
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

// Handle updates/deletes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] === 'update_status') {
            $order_id = intval($_POST['order_id'] ?? 0);
            $new_status = $_POST['payment_status'] ?? '';
            $allowed = ['pending', 'processing', 'shipping', 'completed', 'canceled'];
            if ($order_id > 0 && in_array($new_status, $allowed, true)) {
                $stmt = $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?");
                $stmt->execute([$new_status, $order_id]);
                if (isset($_POST['ajax'])) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit;
                }
            } else if (isset($_POST['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Invalid status or order id']);
                exit;
            }
        } elseif ($_POST['action'] === 'delete_order') {
            $order_id = intval($_POST['order_id'] ?? 0);
            if ($order_id > 0) {
                // Delete order items first, then the order
                $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
                $stmt->execute([$order_id]);
                $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
                $stmt->execute([$order_id]);
                if (isset($_POST['ajax'])) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit;
                }
            }
        } elseif ($_POST['action'] === 'update_expected_delivery') {
            $order_id = intval($_POST['order_id'] ?? 0);
            $expected = trim($_POST['expected_delivery'] ?? '');
            // Normalize to DATETIME with 00:00:00 if only date provided
            if ($expected === '') { $value = null; }
            else if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $expected)) { $value = $expected . ' 00:00:00'; }
            else { $value = str_replace('T', ' ', $expected); }
            try { $pdo->exec("ALTER TABLE orders ADD COLUMN expected_delivery DATETIME NULL"); } catch (Exception $e) {}
            if ($order_id > 0) {
                $stmt = $pdo->prepare("UPDATE orders SET expected_delivery = ? WHERE id = ?");
                $stmt->execute([$value, $order_id]);
                if (isset($_POST['ajax'])) { header('Content-Type: application/json'); echo json_encode(['success' => true]); exit; }
            } else if (isset($_POST['ajax'])) { header('Content-Type: application/json'); echo json_encode(['success' => false]); exit; }
        } elseif ($_POST['action'] === 'get_order_items') {
            $order_id = intval($_POST['order_id'] ?? 0);
            header('Content-Type: application/json');
            if ($order_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid order id']);
                exit;
            }
            $stmt = $pdo->prepare("SELECT product_name, quantity, size, product_price, image_url FROM order_items WHERE order_id = ?");
            $stmt->execute([$order_id]);
            $items = $stmt->fetchAll();
            echo json_encode(['success' => true, 'items' => $items]);
            exit;
        }
    } catch (Exception $e) {
        // Silently fail to avoid breaking the page; could log in a real app
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Server error']);
            exit;
        }
    }
}

// Get all orders
try {
    // Ensure expected_delivery column exists (ignore error if exists)
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN expected_delivery DATETIME NULL"); } catch (Exception $e) {}
    $stmt = $pdo->query(
        "
        SELECT o.*, u.firstname as user_firstname, u.lastname as user_lastname
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC
        "
    );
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
    <title>Admin Orders - MY CLOTHING!</title>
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
            width: 115%;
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
        .notif-dropdown { position: absolute; top: 44px; right: 0; width: 320px; background: #0b1220; border: 1px solid #1f2937; border-radius: 10px; box-shadow: 0 10px 24px rgba(0,0,0,0.35); display: none; }
        .notif-header { padding: 10px 12px; color: #cbd5e1; border-bottom: 1px solid #1f2937; font-size: 13px; }
        .notif-list { max-height: 300px; overflow-y: auto; }
        .notif-item { padding: 10px 12px; color: #e5e7eb; border-bottom: 1px solid #111827; cursor: pointer; display: flex; gap: 8px; align-items: center; }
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
            filter: drop-shadow(0 2px 6px rgba(0, 0, 0, 0.2));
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
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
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

        .container {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }

        .section-header {
            background: #111827;
            color: #ffffff;
            padding: 16px 20px;
            font-size: 16px;
            font-weight: 600;
            border-bottom: 1px solid #1f2937;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }

        .orders-table th,
        .orders-table td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .orders-table th {
            background: #f3f4f6;
            font-weight: 600;
            color: #111827;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .orders-table tr {
            transition: background-color 0.2s ease;
        }

        .orders-table tr:nth-child(even) { background: #fafafa; }
        .orders-table tr:hover { background: #f3f4f6; }

        .payment-screenshot {
            width: 56px;
            height: 56px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        .payment-screenshot:hover {
            transform: scale(1.03);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
        }

        .status-badge {
            padding: 6px 10px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border: 1px solid transparent;
        }

        .status-pending { background: #FFF1F2; color: #9F1239; border-color: #FBCFE8; }

        .status-processing { background: #E0F2FE; color: #075985; border-color: #BAE6FD; }

        .status-shipping { background: #F3E8FF; color: #6D28D9; border-color: #E9D5FF; }

        .status-completed { background: #DCFCE7; color: #166534; border-color: #BBF7D0; }

        .status-canceled { background: #FFE4E6; color: #B91C1C; border-color: #FCC2C3; }

        .reference-number { font-family: 'Courier New', monospace; background: #f8f9fa; padding: 6px 10px; border-radius: 6px; font-size: 12px; border: 1px solid #e0e0e0; display:inline-block; max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; vertical-align: middle; }
        .ref-actions { display:inline-flex; gap:6px; margin-left:6px; vertical-align: middle; }
        .btn-copy { border:1px solid #e5e7eb; background:#fff; border-radius:6px; padding:4px 6px; font-size:11px; cursor:pointer; }
        .view-items-btn { padding: 8px 12px; border: 1px solid #e5e7eb; border-radius: 8px; background: #ffffff; color: #111827; cursor: pointer; transition: transform 0.15s ease, box-shadow 0.15s ease, background-color 0.2s ease; }
        .view-items-btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,0.08); background: #f9fafb; }
        .items-row { display: flex; gap: 8px; align-items: center; padding: 8px 0; border-bottom: 1px solid #e5e7eb; }
        .items-row:last-child { border-bottom: none; }
        .items-thumb { width: 36px; height: 36px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb; background:#f3f4f6; cursor: pointer; }
        .items-main { flex: 1; }
        .items-name { font-weight: 600; color: #111827; font-size: 14px; }
        .items-meta { font-size: 12px; color: #6B7280; margin-top: 1px; }
        .items-price { font-weight: 700; color: #111827; font-size: 13px; white-space: nowrap; }

        /* Toast notifications */
        .toast-container { position: fixed; top: 16px; right: 16px; z-index: 2000; display: flex; flex-direction: column; gap: 10px; }
        .toast { min-width: 260px; max-width: 360px; border-radius: 10px; padding: 12px 14px; box-shadow: 0 10px 20px rgba(0,0,0,0.12); border: 1px solid transparent; color: #111827; background: #ffffff; display: flex; align-items: center; gap: 10px; opacity: 0; transform: translateY(-8px); animation: toast-in 0.25s ease forwards; }
        .toast-success { background: #ECFDF5; border-color: #A7F3D0; color: #065F46; }
        .toast-error { background: #FEF2F2; border-color: #FCA5A5; color: #991B1B; }
        .toast-info { background: #EFF6FF; border-color: #BFDBFE; color: #1E40AF; }
        .toast-close { margin-left: auto; cursor: pointer; border: none; background: transparent; color: inherit; font-size: 16px; }
        @keyframes toast-in { to { opacity: 1; transform: translateY(0); } }

        .no-orders {
            text-align: center;
            padding: 64px 20px;
            color: #6B7280;
        }

        .no-orders i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Customer modal design */
        .customer-card { background:#ffffff; border:1px solid #e5e7eb; border-radius:12px; padding:16px; box-shadow:0 6px 18px rgba(0,0,0,0.06); }
        .customer-header { display:flex; align-items:center; gap:12px; margin-bottom:12px; }
        .customer-avatar { width:44px; height:44px; border-radius:9999px; background:#e5e7eb; display:flex; align-items:center; justify-content:center; color:#374151; font-weight:700; }
        .customer-name { font-weight:700; color:#111827; }
        .customer-grid { display:grid; grid-template-columns: 120px 1fr; gap:8px 14px; }
        .customer-label { color:#6B7280; font-size:12px; text-transform:uppercase; letter-spacing:.06em; }
        .customer-value { color:#111827; font-weight:500; }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(17, 24, 39, 0.6);
            backdrop-filter: blur(2px);
        }

        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            max-width: 80%;
            max-height: 80%;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.18);
        }

        .modal img {
            height: auto;
            border-radius: 0;
        }

        .close {
            position: absolute;
            top: 10px;
            right: 12px;
            color: #111827;
            font-size: 24px;
            cursor: pointer;
            background: #f3f4f6;
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.2s ease, transform 0.2s ease;
            border: 1px solid #e5e7eb;
        }

        .close:hover {
            background: #e5e7eb;
            transform: scale(1.05);
        }

        /* Responsive Design */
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

            .orders-table {
                font-size: 12px;
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }

            .orders-table th,
            .orders-table td {
                padding: 8px;
            }

            .modal-content {
                max-width: 95%;
                max-height: 90%;
            }

            /* Receipt/items modal tweaks */
            .receipt-sections { grid-template-columns: 1fr; gap: 10px; }
            .receipt-wrapper { padding: 14px; }
            .receipt-item-name { font-size: 13px; }
            .receipt-item-meta { font-size: 12px; }
            .btn-print, .view-items-btn { padding: 6px 10px; }
        }

        @media (max-width: 480px) {
            .orders-table th,
            .orders-table td {
                padding: 6px;
                font-size: 11px;
            }

            .payment-screenshot {
                width: 40px;
                height: 40px;
            }

            /* More compact modals on very small devices */
            .receipt-wrapper { padding: 12px; }
            .receipt-grid { grid-template-columns: 100px 1fr; }
            #itemsContent { max-height: 55vh; }
        }

        
        /* Receipt modal */
        .receipt-wrapper { padding:20px; max-width:820px; }
        .receipt-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; }
        .receipt-title { font-size:18px; font-weight:700; }
        .receipt-meta { color:#6B7280; font-size:12px; }
        .receipt-sections { display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px; }
        .receipt-section { border:1px solid #e5e7eb; border-radius:12px; padding:12px; background:#fff; }
        .receipt-section h4 { font-size:13px; margin-bottom:8px; color:#111827; }
        .receipt-grid { display:grid; grid-template-columns: 120px 1fr; gap:6px 12px; font-size:13px; }
        .receipt-label { color:#6B7280; text-transform:uppercase; letter-spacing:.06em; font-size:11px; }
        .receipt-value { color:#111827; }
        .receipt-items { border:1px solid #e5e7eb; border-radius:12px; padding:12px; max-height:40vh; overflow:auto; background:#fff; }
        .receipt-item { display:flex; gap:8px; align-items:center; padding:8px 0; border-bottom:1px solid #f1f5f9; }
        .receipt-item:last-child { border-bottom:none; }
        .receipt-thumb { width:36px; height:36px; border-radius:6px; border:1px solid #e5e7eb; object-fit:cover; background:#f3f4f6; }
        .receipt-item-main { flex:1; }
        .receipt-item-name { font-weight:600; font-size:14px; }
        .receipt-item-meta { color:#6B7280; font-size:12px; }
        .receipt-item-price { white-space:nowrap; font-weight:700; }
        .receipt-totals { display:flex; justify-content:flex-end; gap:24px; margin-top:12px; font-weight:700; }
        .btn-print { padding:8px 12px; border:1px solid #e5e7eb; border-radius:8px; background:#fff; cursor:pointer; }
        
    </style>
</head>
<body>
    <div class="topbar">
        <div class="topbar-inner">
            <div class="topbar-brand">
                <img src="./images/jhmz.png" alt="Brand">
                <div>Orders</div>
            </div>
            <div class="topbar-actions">
                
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
                <span class="header-quote">“Don’t stop when you’re tired. Stop when you’re done.”</span>
                <a class="btn-logout" href="admin_logout.php" style="padding:6px 12px; background:#334155; color:#fff; border-radius:8px; text-decoration:none; border:1px solid #475569;">Logout</a>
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
                <li><a href="admin_orders.php" class="active">Orders</a></li>
                <li><a href="admin_products.php">Products</a></li>
                <li><a href="admin_users.php">Users</a></li>
                <li><a href="admin_logout.php">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div>
                    <div class="welcome-text">Orders Management</div>
                    <div class="admin-info">Manage customer orders and payments</div>
                </div>
            </div>

            <!-- Orders Container -->
            <div class="container">
                <div class="section-header">
                    <span>All Orders</span>
                    <div style="display:flex; gap:8px; align-items:center;">
                        <label for="statusFilter" style="font-size:12px; color:#cbd5e1;">Status</label>
                        <select id="statusFilter" style="padding:6px 8px; border-radius:6px; border:1px solid #334155; background:#0b1220; color:#e5e7eb;">
                            <option value="">All</option>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="shipping">Shipping</option>
                            <option value="completed">Completed</option>
                            <option value="canceled">Canceled</option>
                        </select>
                        <button id="applyFilter" class="view-items-btn" style="background:#0b1220; color:#e5e7eb; border-color:#334155;">Search</button>
                    </div>
                </div>

                <?php if (empty($orders)): ?>
                    <div class="no-orders">
                        <div>📦</div>
                        <h3>No orders found</h3>
                        <p>Orders will appear here when customers place them.</p>
                    </div>
                <?php else: ?>
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Reference</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Payment Method</th>
                                    <th>Payment Proof</th>
                                    <th>Items</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                    <th>Date</th>
                                    <th>Expected Delivery</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $displayIndex = 1; foreach ($orders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $displayIndex; ?></td>
                                            <td>
                                                <span class="reference-number" id="ref-<?php echo (int)$order['id']; ?>"
                                                      title="View customer details"
                                                      style="cursor:pointer; display:inline-block;"
                                                      onclick="openCustomerModalFromLink(this)"
                                                      data-firstname="<?php echo htmlspecialchars($order['firstname']); ?>"
                                                      data-lastname="<?php echo htmlspecialchars($order['lastname']); ?>"
                                                      data-email="<?php echo htmlspecialchars($order['email']); ?>"
                                                      data-phone="<?php echo htmlspecialchars($order['phone']); ?>"
                                                      data-address="<?php echo htmlspecialchars($order['address']); ?>"
                                                      data-apartment="<?php echo htmlspecialchars($order['apartment']); ?>"
                                                      data-postal_code="<?php echo htmlspecialchars($order['postal_code']); ?>"
                                                      data-municipality="<?php echo htmlspecialchars($order['municipality']); ?>"
                                                      data-barangay="<?php echo htmlspecialchars($order['barangay']); ?>"
                                                      data-city="<?php echo htmlspecialchars($order['city']); ?>"
                                                ><?php echo htmlspecialchars($order['reference_number']); ?></span>
                                                <span class="ref-actions">
                                                    <button class="btn-copy" onclick="copyRef(<?php echo (int)$order['id']; ?>)">Copy</button>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="#" 
                                                   class="customer-link"
                                                   data-reference_number="<?php echo htmlspecialchars($order['reference_number']); ?>"
                                                   data-firstname="<?php echo htmlspecialchars($order['firstname']); ?>"
                                                   data-lastname="<?php echo htmlspecialchars($order['lastname']); ?>"
                                                   data-email="<?php echo htmlspecialchars($order['email']); ?>"
                                                   data-phone="<?php echo htmlspecialchars($order['phone']); ?>"
                                                   data-address="<?php echo htmlspecialchars($order['address']); ?>"
                                                   data-apartment="<?php echo htmlspecialchars($order['apartment']); ?>"
                                                   data-postal_code="<?php echo htmlspecialchars($order['postal_code']); ?>"
                                                   data-municipality="<?php echo htmlspecialchars($order['municipality']); ?>"
                                                   data-barangay="<?php echo htmlspecialchars($order['barangay']); ?>"
                                                   data-city="<?php echo htmlspecialchars($order['city']); ?>"
                                                   onclick="openCustomerModalFromLink(this); return false;"
                                                >
                                                    <?php echo htmlspecialchars($order['firstname'] . ' ' . $order['lastname']); ?><br>
                                                    <small><?php echo htmlspecialchars($order['email']); ?></small>
                                                </a>
                                            </td>
                                            <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td>
                                                <?php 
                                                $method = strtoupper($order['payment_method']);
                                                echo $method === 'COD' ? 'Cash on Delivery' : $method;
                                                ?>
                                            </td>
                                            <td>
                                                <?php if ($order['payment_screenshot']): ?>
                                                    <img src="<?php echo htmlspecialchars($order['payment_screenshot']); ?>" 
                                                         alt="Payment Proof" 
                                                         class="payment-screenshot"
                                                         onclick="openModal('<?php echo htmlspecialchars($order['payment_screenshot']); ?>')">
                                                <?php else: ?>
                                                    <span style="color: #999;">No image</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button 
                                                    onclick="viewItems(<?php echo (int)$order['id']; ?>, this)" 
                                                    class="view-items-btn"
                                                    data-reference_number="<?php echo htmlspecialchars($order['reference_number']); ?>"
                                                    data-firstname="<?php echo htmlspecialchars($order['firstname']); ?>"
                                                    data-lastname="<?php echo htmlspecialchars($order['lastname']); ?>"
                                                    data-created_at="<?php echo htmlspecialchars($order['created_at']); ?>"
                                                    data-total_amount="<?php echo htmlspecialchars($order['total_amount']); ?>"
                                                >View Items</button>
                                            </td>
                                            <td>
                                                <div style="display: inline-flex; gap: 8px; align-items: center;">
                                                    <span id="badge-<?php echo (int)$order['id']; ?>" class="status-badge status-<?php echo $order['payment_status']; ?>"><?php echo ucfirst($order['payment_status']); ?></span>
                                                    <select data-order-id="<?php echo (int)$order['id']; ?>" class="status-select" style="padding:6px 8px; border-radius:6px; border:1px solid #e0e0e0;">
                                                        <?php 
                                                            $statuses = ['pending','processing','shipping','completed','canceled'];
                                                            foreach ($statuses as $status):
                                                        ?>
                                                            <option value="<?php echo $status; ?>" <?php echo $order['payment_status'] === $status ? 'selected' : ''; ?>>
                                                                <?php echo ucfirst($status); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="display:flex; gap:8px; align-items:center;">
                                                    <button 
                                                        onclick="viewReceipt(<?php echo (int)$order['id']; ?>, this)"
                                                        class="view-items-btn"
                                                        data-reference_number="<?php echo htmlspecialchars($order['reference_number']); ?>"
                                                        data-created_at="<?php echo htmlspecialchars($order['created_at']); ?>"
                                                        data-payment_method="<?php echo htmlspecialchars($order['payment_method']); ?>"
                                                        data-payment_status="<?php echo htmlspecialchars($order['payment_status']); ?>"
                                                        data-expected_delivery="<?php echo htmlspecialchars($order['expected_delivery'] ?? ''); ?>"
                                                        data-total_amount="<?php echo htmlspecialchars($order['total_amount']); ?>"
                                                        data-firstname="<?php echo htmlspecialchars($order['firstname']); ?>"
                                                        data-lastname="<?php echo htmlspecialchars($order['lastname']); ?>"
                                                        data-email="<?php echo htmlspecialchars($order['email']); ?>"
                                                        data-phone="<?php echo htmlspecialchars($order['phone']); ?>"
                                                        data-address="<?php echo htmlspecialchars($order['address']); ?>"
                                                        data-apartment="<?php echo htmlspecialchars($order['apartment']); ?>"
                                                        data-postal_code="<?php echo htmlspecialchars($order['postal_code']); ?>"
                                                        data-municipality="<?php echo htmlspecialchars($order['municipality']); ?>"
                                                        data-barangay="<?php echo htmlspecialchars($order['barangay']); ?>"
                                                        data-city="<?php echo htmlspecialchars($order['city']); ?>"
                                                    >View Receipt</button>
                                                <button onclick="deleteOrder(<?php echo (int)$order['id']; ?>)" style="padding:6px 12px; border:none; border-radius:6px; background:#f5576c; color:#fff; cursor:pointer;">Delete</button>
                                                </div>
                                            </td>
                                            <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <?php $ed = $order['expected_delivery'] ?? null; ?>
                                                <input type="date" value="<?php echo $ed ? date('Y-m-d', strtotime($ed)) : ''; ?>" 
                                                       onchange="saveExpectedDelivery(<?php echo (int)$order['id']; ?>, this.value)"
                                                       style="padding:6px 8px; border:1px solid #e0e0e0; border-radius:6px;" />
                                            </td>
                                        </tr>
                                        <?php $displayIndex++; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <!-- Modal for image preview -->
    <div id="imageModal" class="modal">
        <span class="close" onclick="closeModal()">&times;</span>
        <div class="modal-content">
            <img id="modalImage" src="" alt="Payment Proof">
        </div>
    </div>

    <!-- Modal for customer details -->
    <div id="customerModal" class="modal">
        <span class="close" onclick="closeCustomerModal()">&times;</span>
        <div class="modal-content" style="max-width:640px; padding:20px;">
            <div class="customer-card">
                <div class="customer-header">
                    <div class="customer-avatar" id="customerAvatar">👤</div>
                    <div>
                        <div class="customer-name" id="customerFullName">Customer</div>
                        <div style="color:#6B7280; font-size:12px;" id="customerEmail">email@example.com</div>
                        <div style="color:#9CA3AF; font-size:11px;" id="customerReference">Ref: -</div>
                    </div>
                </div>
                <div class="customer-grid" id="customerGrid">
                    <!-- Filled dynamically -->
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for order items -->
    <div id="itemsModal" class="modal">
        <span class="close" onclick="closeItemsModal()">&times;</span>
        <div class="modal-content" style="max-width:620px; padding:16px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:8px;">
                <div>
                    <h3 style="margin:0; font-size:16px;">Order Items</h3>
                </div>
                <div id="itemsSummary" style="font-weight:700; font-size:13px; white-space:nowrap;">Total: ₱0.00</div>
            </div>
            <div id="itemsContent" style="max-height:50vh; overflow:auto; line-height:1.6;"></div>
        </div>
    </div>

    <!-- Modal for receipt/details -->
    <div id="receiptModal" class="modal">
        <span class="close" onclick="closeReceiptModal()">&times;</span>
        <div class="modal-content receipt-wrapper">
            <div class="receipt-header">
                <div>
                    <div class="receipt-title">Order Receipt</div>
                    <div id="receiptRef" class="receipt-meta">Ref: -</div>
                </div>
                <div>
                    <button class="btn-print" onclick="printReceipt()">Print</button>
                </div>
            </div>
            <div class="receipt-sections">
                <div class="receipt-section">
                    <h4>Customer</h4>
                    <div class="receipt-grid" id="receiptCustomer"></div>
                </div>
                <div class="receipt-section">
                    <h4>Order Info</h4>
                    <div class="receipt-grid" id="receiptOrderInfo"></div>
                </div>
            </div>
            <div class="receipt-section">
                <h4>Items</h4>
                <div id="receiptItems" class="receipt-items"></div>
                <div class="receipt-totals">
                    <div>Total:</div>
                    <div id="receiptTotal">₱0.00</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toasts -->
    <div id="toastContainer" class="toast-container"></div>

    <script>
        

        function openModal(imageSrc) {
            document.getElementById('modalImage').src = imageSrc;
            document.getElementById('imageModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('imageModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('imageModal');
            if (event.target === modal) {
                closeModal();
            }
            const cmodal = document.getElementById('customerModal');
            if (event.target === cmodal) {
                closeCustomerModal();
            }
            const imodal = document.getElementById('itemsModal');
            if (event.target === imodal) {
                closeItemsModal();
            }
            const rmodal = document.getElementById('receiptModal');
            if (event.target === rmodal) {
                closeReceiptModal();
            }
        }

        function openCustomerModalFromLink(link) {
            const data = link.dataset;
            const first = (data.firstname || '').trim();
            const last = (data.lastname || '').trim();
            const full = (first + ' ' + last).trim() || 'Customer';
            document.getElementById('customerFullName').textContent = full;
            document.getElementById('customerEmail').textContent = (data.email || '');
            document.getElementById('customerReference').textContent = 'Ref: ' + (data.reference_number || '');
            // Avatar: initials
            const initials = (first.charAt(0) + (last.charAt(0) || '')).toUpperCase() || '👤';
            document.getElementById('customerAvatar').textContent = initials;

            const grid = [
                ['Phone', data.phone || ''],
                ['Address', [data.address, data.apartment].filter(Boolean).join(', ') || ''],
                ['City', data.city || ''],
                ['Municipality', data.municipality || ''],
                ['Barangay', data.barangay || ''],
                ['Postal Code', data.postal_code || '']
            ];
            document.getElementById('customerGrid').innerHTML = grid.map(([label, val]) =>
                `<div class="customer-label">${label}</div><div class="customer-value">${val}</div>`
            ).join('');

            document.getElementById('customerModal').style.display = 'block';
        }

        function closeCustomerModal() {
            document.getElementById('customerModal').style.display = 'none';
        }

        function viewItems(orderId, btn) {
            const formData = new FormData();
            formData.append('action', 'get_order_items');
            formData.append('order_id', orderId);
            fetch('admin_orders.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (!data || !data.success) { showToast('Failed to load items', 'error'); return; }
                    const items = data.items || [];
                    let total = 0;
                    const html = items.length ? items.map(it => {
                        const qty = Number(it.quantity)||0;
                        const price = Number(it.product_price)||0;
                        const line = qty*price; total += line;
                        return `
                        <div class="items-row">
                            ${it.image_url ? `<img class="items-thumb" src="${it.image_url}" onclick="openModal('${it.image_url}')"/>` : ''}
                            <div class="items-main">
                                <div class="items-name">${it.product_name}</div>
                                <div class="items-meta">Qty: ${qty}${it.size ? ` • Size: ${it.size}` : ''}</div>
                                <div class="items-meta">Price: ₱${price.toFixed(2)}</div>
                            </div>
                            <div class="items-price">₱${line.toFixed(2)}</div>
                        </div>`
                    }).join('') : '<div style="color:#6B7280;">No items found</div>';
                    document.getElementById('itemsContent').innerHTML = html;
                    document.getElementById('itemsSummary').textContent = `Total: ₱${total.toFixed(2)}`;
                    document.getElementById('itemsModal').style.display = 'block';
                })
                .catch(() => showToast('Network error while loading items.', 'error'));
        }

        function closeItemsModal() {
            document.getElementById('itemsModal').style.display = 'none';
        }

        function viewReceipt(orderId, btn) {
            const d = btn.dataset;
            // Set header and meta
            document.getElementById('receiptRef').textContent = `Ref: ${d.reference_number || ''}`;
            const createdAt = d.created_at ? new Date(d.created_at) : null;
            const expected = d.expected_delivery ? new Date(d.expected_delivery.replace(' ', 'T')) : null;

            // Customer block
            const customerGrid = [
                ['Name', `${(d.firstname||'').trim()} ${(d.lastname||'').trim()}`.trim()],
                ['Email', d.email || ''],
                ['Phone', d.phone || ''],
                ['Address', [d.address, d.apartment].filter(Boolean).join(', ')],
                ['City', d.city || ''],
                ['Municipality', d.municipality || ''],
                ['Barangay', d.barangay || ''],
                ['Postal Code', d.postal_code || ''],
            ];
            document.getElementById('receiptCustomer').innerHTML = customerGrid.map(([l,v])=>`<div class=\"receipt-label\">${l}</div><div class=\"receipt-value\">${v||''}</div>`).join('');

            // Order info block
            const method = (d.payment_method||'').toUpperCase();
            const displayMethod = method === 'COD' ? 'Cash on Delivery' : method;
            const orderInfo = [
                ['Date', createdAt ? createdAt.toLocaleString() : (d.created_at||'')],
                ['Status', (d.payment_status||'')],
                ['Payment Method', displayMethod],
                ['Expected Delivery', expected ? expected.toLocaleDateString() : '—'],
                ['Total Amount', `₱${Number(d.total_amount||0).toFixed(2)}`],
            ];
            document.getElementById('receiptOrderInfo').innerHTML = orderInfo.map(([l,v])=>`<div class=\"receipt-label\">${l}</div><div class=\"receipt-value\">${v}</div>`).join('');

            // Load items
            const formData = new FormData();
            formData.append('action','get_order_items');
            formData.append('order_id', String(orderId));
            fetch('admin_orders.php', { method:'POST', body: formData })
                .then(r=>r.json())
                .then(data => {
                    const items = (data && data.success) ? (data.items||[]) : [];
                    let total = 0;
                    const html = items.length ? items.map(it => {
                        const qty = Number(it.quantity)||0;
                        const price = Number(it.product_price)||0;
                        const line = qty*price; total += line;
                        return `
                            <div class=\"receipt-item\">${it.image_url ? `<img class=\"receipt-thumb\" src=\"${it.image_url}\" onclick=\"openModal('${it.image_url}')\">` : ''}
                                <div class=\"receipt-item-main\">
                                    <div class=\"receipt-item-name\">${it.product_name}</div>
                                    <div class=\"receipt-item-meta\">Qty: ${qty}${it.size ? ` • Size: ${it.size}` : ''} • Price: ₱${price.toFixed(2)}</div>
                                </div>
                                <div class=\"receipt-item-price\">₱${line.toFixed(2)}</div>
                            </div>`;
                    }).join('') : '<div style="color:#6B7280;">No items found</div>';
                    document.getElementById('receiptItems').innerHTML = html;
                    document.getElementById('receiptTotal').textContent = `₱${total.toFixed(2)}`;
                })
                .catch(()=>{
                    document.getElementById('receiptItems').innerHTML = '<div style="color:#B91C1C;">Failed to load items</div>';
                })
                .finally(()=>{
                    document.getElementById('receiptModal').style.display = 'block';
                });
        }

        function closeReceiptModal() {
            document.getElementById('receiptModal').style.display = 'none';
        }

        function printReceipt() {
            const modal = document.getElementById('receiptModal');
            if (!modal) return;
            const printContents = modal.querySelector('.modal-content').innerHTML;
            const w = window.open('', '', 'height=1000,width=800');
            if (!w) return;
            w.document.write('<html><head><title>Receipt</title>');
            w.document.write(`
                <style>
                    @page { size: A4 portrait; margin: 10mm; }
                    @media print {
                        html, body { width: 210mm; height: 297mm; }
                    }
                    :root { --ink:#111827; --muted:#6b7280; --line:#e5e7eb; --soft:#f8fafb; }
                    body { font-family: Segoe UI, Tahoma, Arial, sans-serif; font-size: 11.5px; color: var(--ink); background: #fff; }
                    /* Mirror the modal design closely */
                    .receipt-wrapper { max-width: 100%; margin: 0; padding: 20px; }
                    .receipt-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom: 12px; }
                    .receipt-title { font-size: 16px; font-weight: 700; }
                    .receipt-meta { color: var(--muted); font-size: 11px; }
                    .receipt-sections { display:grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 12px; }
                    .receipt-section { border:1px solid var(--line); border-radius:12px; padding:12px; break-inside: avoid; background:#fff; }
                    .receipt-section h4 { font-size: 13px; margin: 0 0 8px 0; color:#111827; text-transform:none; letter-spacing:0; }
                    .receipt-grid { display:grid; grid-template-columns: 120px 1fr; gap:6px 12px; font-size:13px; }
                    .receipt-label { color: var(--muted); text-transform:uppercase; letter-spacing:.06em; font-size:11px; }
                    .receipt-value { color:#111827; }
                    .receipt-items { border:1px solid var(--line); border-radius:12px; padding:0; }
                    .receipt-item { display:flex; gap:8px; align-items:center; padding:8px 12px; border-bottom:1px solid var(--line); break-inside: avoid; }
                    .receipt-item:last-child { border-bottom:none; }
                    .receipt-thumb { display:none !important; }
                    .receipt-item-name { font-weight:600; font-size:12.5px; }
                    .receipt-item-meta { color: var(--muted); font-size:11px; }
                    .receipt-item-price { white-space:nowrap; font-weight:700; font-variant-numeric: tabular-nums; }
                    .receipt-totals { display:flex; justify-content:flex-end; gap:24px; margin-top:10px; font-weight:700; font-size:12.5px; }
                    .print-footer { margin-top: 8px; text-align: right; color: var(--muted); font-size:10px; }
                    /* Buttons hidden in print */
                    .btn-print, .close { display: none !important; }
                </style>
            `);
            w.document.write('</head><body>');
            w.document.write('<div class="receipt-wrapper">');
            w.document.write(printContents);
            w.document.write('<div class="print-footer">Generated on ' + new Date().toLocaleString() + '</div>');
            w.document.write('</div>');
            w.document.write('</body></html>');
            w.document.close();
            w.focus();
            // Auto print; ensure it happens after styles apply
            w.onload = function() {
                w.print();
                setTimeout(() => { try { w.close(); } catch(e) {} }, 250);
            };
        }
        // Notification bell: polling and dropdown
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
        // Auto-save on status change with alert
        document.addEventListener('change', function(e) {
            if (e.target && e.target.classList.contains('status-select')) {
                const select = e.target;
                const orderId = select.getAttribute('data-order-id');
                const status = select.value;
                const formData = new FormData();
                formData.append('action', 'update_status');
                formData.append('order_id', orderId);
                formData.append('payment_status', status);
                formData.append('ajax', '1');
                fetch('admin_orders.php', { method: 'POST', body: formData })
                    .then(r => r.json())
                    .then(data => {
                        if (data && data.success) {
                            showToast('Status updated successfully.', 'success');
                            // Update badge text and class immediately
                            const badge = document.getElementById('badge-' + orderId);
                            if (badge) {
                                badge.textContent = status;
                                badge.className = 'status-badge status-' + status.toLowerCase();
                            }
                        } else {
                            showToast(data && data.message ? data.message : 'Failed to update status.', 'error');
                        }
                    })
                    .catch(() => showToast('Network error while updating status.', 'error'));
            }
        });

        function deleteOrder(orderId) {
            if (!confirm('Delete this order? This cannot be undone.')) return;
            const formData = new FormData();
            formData.append('action', 'delete_order');
            formData.append('order_id', orderId);
            formData.append('ajax', '1');
            fetch('admin_orders.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data && data.success) {
                        showToast('Order deleted successfully.', 'success');
                        location.reload();
                    } else {
                        showToast('Failed to delete order.', 'error');
                    }
                })
                .catch(() => showToast('Network error while deleting order.', 'error'));
        }

        function copyRef(orderId) {
            const el = document.getElementById('ref-' + orderId);
            if (!el) return;
            const text = el.textContent || '';
            navigator.clipboard.writeText(text).then(() => {
                showToast('Reference copied to clipboard', 'success');
            }).catch(() => {
                showToast('Failed to copy reference', 'error');
            });
        }

        function saveExpectedDelivery(orderId, value) {
            const fd = new FormData();
            fd.append('action', 'update_expected_delivery');
            fd.append('order_id', String(orderId));
            fd.append('expected_delivery', value);
            fd.append('ajax', '1');
            fetch('admin_orders.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => { if (data && data.success) { showToast('Expected delivery updated.', 'success'); } else { showToast('Failed to update expected delivery.', 'error'); } })
                .catch(() => showToast('Network error while saving expected delivery.', 'error'));
        }

        function showToast(message, type) {
            const container = document.getElementById('toastContainer');
            const el = document.createElement('div');
            el.className = 'toast ' + (type === 'error' ? 'toast-error' : type === 'success' ? 'toast-success' : 'toast-info');
            el.innerHTML = `<span>${message}</span><button class="toast-close" onclick="this.parentElement.remove()">×</button>`;
            container.appendChild(el);
            setTimeout(() => { if (el && el.parentElement) el.parentElement.removeChild(el); }, 4000);
        }

        // Filtering by status
        function applyStatusFilter() {
            const select = document.getElementById('statusFilter');
            if (!select) return;
            const value = (select.value || '').toLowerCase();
            const tbody = document.querySelector('.orders-table tbody');
            if (!tbody) return;
            const rows = Array.from(tbody.querySelectorAll('tr'));
            rows.forEach(row => {
                const badge = row.querySelector('.status-badge');
                const status = badge ? (badge.textContent || '').trim().toLowerCase() : '';
                row.style.display = (!value || status === value) ? '' : 'none';
            });
        }
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('applyFilter');
            const sel = document.getElementById('statusFilter');
            if (btn) btn.addEventListener('click', applyStatusFilter);
            if (sel) sel.addEventListener('change', applyStatusFilter);
        });
    </script>
</body>
</html>