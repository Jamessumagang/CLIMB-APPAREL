<?php
session_start();
require_once 'config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Get admin info
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_email = $_SESSION['admin_email'] ?? '';

// Optional date filter for Orders Analytics (legacy; not used after search input)
$filter_date = isset($_GET['date']) && $_GET['date'] !== '' ? $_GET['date'] : null;

// AJAX endpoint: return orders analytics datasets for a given date (no full reload)
if (isset($_GET['ajax']) && $_GET['ajax'] === 'orders_analytics') {
    header('Content-Type: application/json');
    try {
        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        $mode = 'week';
        $dateParam = null; // YYYY-MM-DD
        $monthParam = null; // YYYY-MM
        $yearParam = null; // YYYY
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $q)) { $mode = 'week'; $dateParam = $q; }
        elseif (preg_match('/^\d{4}-\d{2}$/', $q)) { $mode = 'month'; $monthParam = $q; }
        elseif (preg_match('/^\d{4}$/', $q)) { $mode = 'year'; $yearParam = $q; }

        // Weekdays (Mon-Sun) for the selected week
        if ($dateParam) {
            $stmt = $pdo->prepare("\n                SELECT DAYOFWEEK(created_at) as dow, COUNT(*) as count\n                FROM orders\n                WHERE YEARWEEK(created_at, 1) = YEARWEEK(?, 1)\n                GROUP BY DAYOFWEEK(created_at)\n            ");
            $stmt->execute([$dateParam]);
        } else {
            $stmt = $pdo->prepare("\n                SELECT DAYOFWEEK(created_at) as dow, COUNT(*) as count\n                FROM orders\n                WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)\n                GROUP BY DAYOFWEEK(created_at)\n            ");
            $stmt->execute();
        }
        $week = $stmt->fetchAll();

        // Monthly (12 months window) anchored to selected month if provided
        if ($monthParam) {
            $stmt = $pdo->prepare("\n                SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count\n                FROM orders\n                WHERE created_at >= DATE_SUB(DATE_FORMAT(?, '%Y-%m-01'), INTERVAL 11 MONTH)\n                  AND created_at <  DATE_ADD(DATE_FORMAT(?, '%Y-%m-01'), INTERVAL 1 MONTH)\n                GROUP BY DATE_FORMAT(created_at, '%Y-%m')\n                ORDER BY month ASC\n            ");
            $stmt->execute([$monthParam, $monthParam]);
        } else {
            $stmt = $pdo->prepare("\n                SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count\n                FROM orders\n                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)\n                GROUP BY DATE_FORMAT(created_at, '%Y-%m')\n                ORDER BY month ASC\n            ");
            $stmt->execute();
        }
        $monthly = $stmt->fetchAll();

        // Yearly (5-year window) anchored to selected year if provided
        if ($yearParam) {
            $stmt = $pdo->prepare("\n                SELECT YEAR(created_at) as year, COUNT(*) as count\n                FROM orders\n                WHERE YEAR(created_at) BETWEEN YEAR(DATE_SUB(?, INTERVAL 4 YEAR)) AND YEAR(?)\n                GROUP BY YEAR(created_at)\n                ORDER BY year ASC\n            ");
            $stmt->execute([$yearParam.'-01-01', $yearParam.'-12-31']);
        } else {
            $stmt = $pdo->prepare("\n                SELECT YEAR(created_at) as year, COUNT(*) as count\n                FROM orders\n                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR)\n                GROUP BY YEAR(created_at)\n                ORDER BY year ASC\n            ");
            $stmt->execute();
        }
        $yearly = $stmt->fetchAll();

        // Status distribution scoped to query window
        if ($dateParam) {
            $stmt = $pdo->prepare("SELECT payment_status, COUNT(*) as count FROM orders WHERE YEARWEEK(created_at,1)=YEARWEEK(?,1) GROUP BY payment_status");
            $stmt->execute([$dateParam]);
        } elseif ($monthParam) {
            $stmt = $pdo->prepare("SELECT payment_status, COUNT(*) as count FROM orders WHERE DATE_FORMAT(created_at,'%Y-%m') = ? GROUP BY payment_status");
            $stmt->execute([$monthParam]);
        } elseif ($yearParam) {
            $stmt = $pdo->prepare("SELECT payment_status, COUNT(*) as count FROM orders WHERE YEAR(created_at)=? GROUP BY payment_status");
            $stmt->execute([intval($yearParam)]);
        } else {
            $stmt = $pdo->prepare("SELECT payment_status, COUNT(*) as count FROM orders GROUP BY payment_status");
            $stmt->execute();
        }
        $byStatus = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'mode' => $mode,
            'week' => $week,
            'monthly' => $monthly,
            'yearly' => $yearly,
            'byStatus' => $byStatus
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false]);
    }
    exit;
}

// AJAX endpoint: Top products stacked line timeseries (weekly)
if (isset($_GET['ajax']) && $_GET['ajax'] === 'top_products_timeseries') {
    header('Content-Type: application/json');
    try {
        $mode = isset($_GET['mode']) && in_array($_GET['mode'], ['week','month','year'], true) ? $_GET['mode'] : 'week';
        $today = date('Y-m-d');

        if ($mode === 'week') {
            // Last 7 days including today
            $start = date('Y-m-d', strtotime('-6 days', strtotime($today)));
            $end = $today;
        } elseif ($mode === 'month') {
            // Last 12 months including current
            $start = date('Y-m-01', strtotime('-11 months', strtotime($today)));
            $end = date('Y-m-t', strtotime($today));
        } else {
            // Last 5 years including current
            $start = date('Y-01-01', strtotime('-4 years', strtotime($today)));
            $end = date('Y-12-31', strtotime($today));
        }

        // Find top 5 products by revenue within the window
        $stmt = $pdo->prepare("\n            SELECT oi.product_id, oi.product_name, SUM(oi.quantity * oi.product_price) AS revenue\n            FROM order_items oi\n            JOIN orders o ON o.id = oi.order_id\n            WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.payment_status = 'completed'\n            GROUP BY oi.product_id, oi.product_name\n            ORDER BY revenue DESC\n            LIMIT 5\n        ");
        $stmt->execute([$start, $end]);
        $top = $stmt->fetchAll();

        // Build labels
        $labels = [];
        if ($mode === 'week') {
            for ($d = strtotime($start); $d <= strtotime($end); $d = strtotime('+1 day', $d)) {
                $labels[] = date('Y-m-d', $d);
            }
        } elseif ($mode === 'month') {
            $cursor = strtotime($start);
            $endTs = strtotime($end);
            while ($cursor <= $endTs) {
                $labels[] = date('Y-m', $cursor);
                $cursor = strtotime('+1 month', $cursor);
            }
        } else {
            $startYear = (int)date('Y', strtotime($start));
            $endYear = (int)date('Y', strtotime($end));
            for ($y = $startYear; $y <= $endYear; $y++) { $labels[] = (string)$y; }
        }

        if (!$top || count($top) === 0) {
            echo json_encode(['success' => true, 'labels' => $labels, 'datasets' => []]);
            exit;
        }

        $productIds = array_map(function($row) { return (int)$row['product_id']; }, $top);
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));

        // Timeseries revenue per product per period
        if ($mode === 'week') {
            $sql = "\n                SELECT oi.product_id, oi.product_name, DATE(o.created_at) AS bucket,\n                       SUM(oi.quantity * oi.product_price) AS revenue\n                FROM order_items oi\n                JOIN orders o ON o.id = oi.order_id\n                WHERE DATE(o.created_at) BETWEEN ? AND ?\n                  AND o.payment_status = 'completed'\n                  AND oi.product_id IN ($placeholders)\n                GROUP BY oi.product_id, oi.product_name, DATE(o.created_at)\n            ";
        } elseif ($mode === 'month') {
            $sql = "\n                SELECT oi.product_id, oi.product_name, DATE_FORMAT(o.created_at, '%Y-%m') AS bucket,\n                       SUM(oi.quantity * oi.product_price) AS revenue\n                FROM order_items oi\n                JOIN orders o ON o.id = oi.order_id\n                WHERE DATE(o.created_at) BETWEEN ? AND ?\n                  AND o.payment_status = 'completed'\n                  AND oi.product_id IN ($placeholders)\n                GROUP BY oi.product_id, oi.product_name, DATE_FORMAT(o.created_at, '%Y-%m')\n            ";
        } else {
            $sql = "\n                SELECT oi.product_id, oi.product_name, YEAR(o.created_at) AS bucket,\n                       SUM(oi.quantity * oi.product_price) AS revenue\n                FROM order_items oi\n                JOIN orders o ON o.id = oi.order_id\n                WHERE DATE(o.created_at) BETWEEN ? AND ?\n                  AND o.payment_status = 'completed'\n                  AND oi.product_id IN ($placeholders)\n                GROUP BY oi.product_id, oi.product_name, YEAR(o.created_at)\n            ";
        }
        $params = array_merge([$start, $end], $productIds);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Organize into product -> day -> revenue map
        $map = [];
        foreach ($top as $row) {
            $pid = (int)$row['product_id'];
            $map[$pid] = ['name' => $row['product_name'], 'buckets' => array_fill_keys($labels, 0)];
        }
        foreach ($rows as $r) {
            $pid = (int)$r['product_id'];
            $bucket = (string)$r['bucket'];
            $rev = (float)$r['revenue'];
            if (isset($map[$pid]) && isset($map[$pid]['buckets'][$bucket])) {
                $map[$pid]['buckets'][$bucket] += $rev;
            }
        }

        // Build datasets
        $datasets = [];
        $palette = ['#ef4444','#3b82f6','#10b981','#f59e0b','#8b5cf6'];
        $i = 0;
        foreach ($map as $pid => $info) {
            $color = $palette[$i % count($palette)];
            $datasets[] = [
                'label' => $info['name'],
                'data' => array_values($info['buckets']),
                'borderColor' => $color,
                'backgroundColor' => $color,
                'tension' => 0.3,
                'fill' => true,
                'stack' => 'revenue'
            ];
            $i++;
        }

        echo json_encode(['success' => true, 'mode' => $mode, 'labels' => $labels, 'datasets' => $datasets]);
    } catch (Exception $e) {
        echo json_encode(['success' => false]);
    }
    exit;
}

// AJAX endpoint: New orders count (pending orders)
if (isset($_GET['ajax']) && $_GET['ajax'] === 'new_orders_count') {
    header('Content-Type: application/json');
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM orders WHERE payment_status = 'pending'");
        $stmt->execute();
        $row = $stmt->fetch();
        echo json_encode(['success' => true, 'count' => intval($row['cnt'] ?? 0)]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'count' => 0]);
    }
    exit;
}

// AJAX endpoint: Recent pending orders list
if (isset($_GET['ajax']) && $_GET['ajax'] === 'new_orders_list') {
    header('Content-Type: application/json');
    try {
        $stmt = $pdo->prepare("\n            SELECT o.id, o.reference_number, o.created_at, u.firstname, u.lastname\n            FROM orders o\n            LEFT JOIN users u ON u.id = o.user_id\n            WHERE o.payment_status = 'pending'\n            ORDER BY o.created_at DESC\n            LIMIT 5\n        ");
        $stmt->execute();
        $rows = $stmt->fetchAll();
        echo json_encode(['success' => true, 'orders' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'orders' => []]);
    }
    exit;
}

// AJAX endpoint: User sign-ups vs log-ins pyramid data
if (isset($_GET['ajax']) && $_GET['ajax'] === 'user_auth_pyramid') {
    header('Content-Type: application/json');
    try {
        $today = date('Y-m-d');

        // Count sign-ups today (assumes users.created_at exists)
        $signupToday = 0;
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM users WHERE DATE(created_at) = ?");
            $stmt->execute([$today]);
            $row = $stmt->fetch();
            $signupToday = intval($row['cnt'] ?? 0);
        } catch (Exception $e) { $signupToday = 0; }

        // Determine how to count logins today
        $loginToday = 0;
        try {
            // Prefer a dedicated user_logins table if present
            $hasLoginsTable = false;
            $stmt = $pdo->query("SHOW TABLES LIKE 'user_logins'");
            if ($stmt && $stmt->fetch()) { $hasLoginsTable = true; }

            if ($hasLoginsTable) {
                $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM user_logins WHERE DATE(created_at) = ?");
                $stmt->execute([$today]);
                $row = $stmt->fetch();
                $loginToday = intval($row['cnt'] ?? 0);
            } else {
                // Fallback: users.last_login or users.last_login_at
                $col = null;
                $probe = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login'");
                if ($probe && $probe->fetch()) { $col = 'last_login'; }
                if (!$col) {
                    $probe = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login_at'");
                    if ($probe && $probe->fetch()) { $col = 'last_login_at'; }
                }
                if ($col) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM users WHERE DATE($col) = ?");
                    $stmt->execute([$today]);
                    $row = $stmt->fetch();
                    $loginToday = intval($row['cnt'] ?? 0);
                } else {
                    $loginToday = 0;
                }
            }
        } catch (Exception $e) { $loginToday = 0; }

        echo json_encode([
            'success' => true,
            'labels' => ['Sign-ups', 'Log-ins'],
            'values' => [$signupToday, $loginToday]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false]);
    }
    exit;
}



// Get today's sales data
try {
    $today = date('Y-m-d');
    
    // Get today's orders count
    $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM orders WHERE DATE(created_at) = ?");
    $stmt->execute([$today]);
    $today_orders = $stmt->fetch()['order_count'];
    
    // Get today's revenue
    $stmt = $pdo->prepare("SELECT SUM(total_amount) as revenue FROM orders WHERE DATE(created_at) = ? AND payment_status = 'Completed'");
    $stmt->execute([$today]);
    $today_revenue = $stmt->fetch()['revenue'] ?? 0;
    
    // Get total orders count
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_orders FROM orders");
    $stmt->execute();
    $total_orders = $stmt->fetch()['total_orders'];
    
    // Get total revenue
    $stmt = $pdo->prepare("SELECT SUM(total_amount) as total_revenue FROM orders WHERE payment_status = 'completed'");
    $stmt->execute();
    $total_revenue = $stmt->fetch()['total_revenue'] ?? 0;
    
    // Get current month revenue
    $stmt = $pdo->prepare("\n        SELECT SUM(total_amount) as month_revenue\n        FROM orders\n        WHERE payment_status = 'completed'\n          AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')\n    ");
    $stmt->execute();
    $month_revenue = $stmt->fetch()['month_revenue'] ?? 0;

    // Get current year revenue
    $stmt = $pdo->prepare("\n        SELECT SUM(total_amount) as year_revenue\n        FROM orders\n        WHERE payment_status = 'completed'\n          AND YEAR(created_at) = YEAR(CURDATE())\n    ");
    $stmt->execute();
    $year_revenue = $stmt->fetch()['year_revenue'] ?? 0;
    
    // Get top selling products (by total quantity sold on completed orders)
    $stmt = $pdo->prepare("
        SELECT 
            oi.product_id,
            oi.product_name,
            oi.image_url,
            SUM(oi.quantity) AS total_sold,
            SUM(oi.quantity * oi.product_price) AS total_revenue
        FROM order_items oi
        INNER JOIN orders o ON oi.order_id = o.id
        WHERE o.payment_status = 'completed'
        GROUP BY oi.product_id, oi.product_name, oi.image_url
        ORDER BY total_sold DESC, total_revenue DESC
        LIMIT 5
    ");
    $stmt->execute();
    $top_products = $stmt->fetchAll();
    
    // Get sales data for graphs
    // Weekly sales (last 7 days)
    $stmt = $pdo->prepare("
        SELECT DATE(created_at) as date, SUM(total_amount) as daily_revenue 
        FROM orders 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
        AND payment_status = 'Completed'
        GROUP BY DATE(created_at) 
        ORDER BY date ASC
    ");
    $stmt->execute();
    $weekly_sales = $stmt->fetchAll();
    
    // Monthly sales (last 12 months)
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(total_amount) as monthly_revenue 
        FROM orders 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) 
        AND payment_status = 'Completed'
        GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
        ORDER BY month ASC
    ");
    $stmt->execute();
    $monthly_sales = $stmt->fetchAll();
    
    // Yearly sales (last 5 years)
    $stmt = $pdo->prepare("
        SELECT YEAR(created_at) as year, SUM(total_amount) as yearly_revenue 
        FROM orders 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR) 
        AND payment_status = 'Completed'
        GROUP BY YEAR(created_at) 
        ORDER BY year ASC
    ");
    $stmt->execute();
    $yearly_sales = $stmt->fetchAll();

    // Stacked revenue datasets by status (Completed vs Others)
    // Weekly (last 7 days)
    $stmt = $pdo->prepare("
        SELECT DATE(created_at) as date,
               SUM(CASE WHEN payment_status = 'Completed' THEN total_amount ELSE 0 END) as completed_revenue,
               SUM(CASE WHEN payment_status <> 'Completed' THEN total_amount ELSE 0 END) as other_revenue
        FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stmt->execute();
    $weekly_stacked = $stmt->fetchAll();

    // Monthly (last 12 months)
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month,
               SUM(CASE WHEN payment_status = 'Completed' THEN total_amount ELSE 0 END) as completed_revenue,
               SUM(CASE WHEN payment_status <> 'Completed' THEN total_amount ELSE 0 END) as other_revenue
        FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $stmt->execute();
    $monthly_stacked = $stmt->fetchAll();

    // Yearly (last 5 years)
    $stmt = $pdo->prepare("
        SELECT YEAR(created_at) as year,
               SUM(CASE WHEN payment_status = 'Completed' THEN total_amount ELSE 0 END) as completed_revenue,
               SUM(CASE WHEN payment_status <> 'Completed' THEN total_amount ELSE 0 END) as other_revenue
        FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR)
        GROUP BY YEAR(created_at)
        ORDER BY year ASC
    ");
    $stmt->execute();
    $yearly_stacked = $stmt->fetchAll();
    // Orders for week by weekday (Mon-Sun); filter by selected date if provided
    if ($filter_date) {
        $stmt = $pdo->prepare("
            SELECT DAYOFWEEK(created_at) as dow, COUNT(*) as count
            FROM orders
            WHERE YEARWEEK(created_at, 1) = YEARWEEK(?, 1)
            GROUP BY DAYOFWEEK(created_at)
        ");
        $stmt->execute([$filter_date]);
    } else {
        $stmt = $pdo->prepare("
            SELECT DAYOFWEEK(created_at) as dow, COUNT(*) as count
            FROM orders
            WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)
            GROUP BY DAYOFWEEK(created_at)
        ");
        $stmt->execute();
    }
    $orders_weekdays = $stmt->fetchAll();

    // Orders per month (last 12 months)
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
        FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $stmt->execute();
    $orders_monthly = $stmt->fetchAll();

    // Orders per year (last 5 years)
    $stmt = $pdo->prepare("
        SELECT YEAR(created_at) as year, COUNT(*) as count
        FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR)
        GROUP BY YEAR(created_at)
        ORDER BY year ASC
    ");
    $stmt->execute();
    $orders_yearly = $stmt->fetchAll();

    // Orders by payment status (for doughnut chart); optional date filter
    if ($filter_date) {
        $stmt = $pdo->prepare("SELECT payment_status, COUNT(*) as count FROM orders WHERE DATE(created_at) = ? GROUP BY payment_status");
        $stmt->execute([$filter_date]);
    } else {
        $stmt = $pdo->prepare("SELECT payment_status, COUNT(*) as count FROM orders GROUP BY payment_status");
        $stmt->execute();
    }
    $orders_by_status = $stmt->fetchAll();

    //
    
} catch (Exception $e) {
    $today_orders = 0;
    $today_revenue = 0;
    $total_orders = 0;
    $total_revenue = 0;
    $month_revenue = 0;
    $year_revenue = 0;
    $top_products = [];
    $weekly_sales = [];
    $monthly_sales = [];
    $yearly_sales = [];
    $weekly_stacked = [];
    $monthly_stacked = [];
    $yearly_stacked = [];
    $orders_weekdays = [];
    $orders_monthly = [];
    $orders_yearly = [];
    $orders_by_status = [];
    //
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MY CLOTHING!</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .dashboard-container {
            display: flex;
            min-height: 100vh;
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
        .notif { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 9999px; background: #1f2937; border: 1px solid #374151; color: #e5e7eb; cursor:pointer; }
        .notif:hover { background: #111827; }
        .notif-count { position: absolute; top: -4px; right: -4px; background: #ef4444; color: #fff; border-radius: 9999px; padding: 0 6px; font-size: 11px; line-height: 18px; min-width: 18px; text-align: center; border: 1px solid #991B1B; }
        .notif-dropdown { position: absolute; top: 44px; right: 0; width: 320px; background: #0b1220; border: 1px solid #1f2937; border-radius: 10px; box-shadow: 0 10px 24px rgba(0,0,0,0.35); display: none; }
        .notif-header { padding: 10px 12px; color: #cbd5e1; border-bottom: 1px solid #1f2937; font-size: 13px; }
        .notif-list { max-height: 300px; overflow-y: auto; }
        .notif-item { padding: 10px 12px; color: #e5e7eb; border-bottom: 1px solid #111827; cursor: pointer; display: flex; gap: 8px; align-items: center; }
        .notif-item:hover { background: #111827; }
        .notif-empty { padding: 12px; color: #94a3b8; text-align: center; }

        /* Toast */
        .toast-container { position: fixed; top: 16px; right: 16px; z-index: 2000; display: flex; flex-direction: column; gap: 10px; }
        .toast { min-width: 260px; max-width: 360px; border-radius: 10px; padding: 12px 14px; box-shadow: 0 10px 20px rgba(0,0,0,0.12); border: 1px solid transparent; display: flex; align-items: center; gap: 10px; opacity: 0; transform: translateY(-8px); animation: toast-in 0.25s ease forwards; }
        .toast-info { background: #EFF6FF; border-color: #BFDBFE; color: #1E40AF; }
        .toast-close { margin-left: auto; cursor: pointer; border: none; background: transparent; color: inherit; font-size: 16px; }
        @keyframes toast-in { to { opacity: 1; transform: translateY(0); } }

        .avatar {
            width: 32px; height: 32px; border-radius: 9999px;
            background: #334155; display: inline-block;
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

        .header-left {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .header-quote {
            color: #6B7280;
            font-size: 14px;
            font-style: italic;
        }
        .topbar .header-quote { position: absolute; left: 50%; transform: translateX(-50%); white-space: nowrap; pointer-events: none; }

        .header-right a.btn-logout {
            display: inline-block;
            padding: 8px 14px;
            background: #B91C1C;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            border: 1px solid #991B1B;
            transition: background-color 0.2s ease, transform 0.1s ease;
            font-weight: 600;
            font-size: 14px;
        }

        .header-right a.btn-logout:hover {
            background: #991B1B;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            padding: 18px 20px;
            border-radius: 12px;
            color: #ffffff;
            text-align: left;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .stat-card.orders { background: #be123c; }
        .stat-card.revenue { background: #0284c7; }
        .stat-card.pending { background: #f59e0b; }
        .stat-card.total { background: #059669; }
        .stat-card.year { background: #7c3aed; }

        .stat-number { font-size: 28px; font-weight: 800; margin-bottom: 4px; }

        .stat-label { font-size: 12px; text-transform: uppercase; opacity: .9; letter-spacing: .08em; }

        /* Content Sections */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }

        /* Sales Graph Section */
        .sales-graph-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .graph-tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }

        .graph-tab {
            padding: 12px 24px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            color: #666;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
        }

        .graph-tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        .graph-tab:hover {
            color: #667eea;
        }

        .graph-container {
            position: relative;
            height: 400px;
            margin-top: 20px;
        }

        .graph-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 400px;
            color: #666;
            font-size: 16px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .section {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e5e7eb;
        }

        .recent-orders {
            max-height: 400px;
            overflow-y: auto;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-info h4 {
            color: #333;
            margin-bottom: 5px;
        }

        .order-info p {
            color: #666;
            font-size: 14px;
        }

        .order-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-processing {
            background: #cce5ff;
            color: #004085;
        }

        .quick-actions {
            text-align: center;
        }

        .action-btn {
            display: block;
            width: 100%;
            padding: 15px;
            margin-bottom: 15px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
        }

        .action-btn.secondary {
            background: #f093fb;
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

            .content-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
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
                <div>Dashboard</div>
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
                <span class="header-quote" style="color:#cbd5e1">"Don't stop when you're tired. Stop when you're done."</span>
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
                <li><a href="admin_dashboard.php" class="active">Dashboard</a></li>
                <li><a href="admin_orders.php">Orders</a></li>
                <li><a href="admin_products.php">Products</a></li>
                <li><a href="admin_users.php">Users</a></li>
                <li><a href="admin_logout.php">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card revenue">
                    <div class="stat-number">₱<?php echo number_format($today_revenue, 2); ?></div>
                    <div class="stat-label">Today's Revenue</div>
                </div>
                <div class="stat-card pending">
                    <div class="stat-number">₱<?php echo number_format($month_revenue, 2); ?></div>
                    <div class="stat-label">This Month</div>
                </div>
                <div class="stat-card year">
                    <div class="stat-number">₱<?php echo number_format($year_revenue, 2); ?></div>
                    <div class="stat-label">Year Revenue</div>
                </div>
                <div class="stat-card total">
                    <div class="stat-number">₱<?php echo number_format($total_revenue, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Top Sales Stacked Line Graph -->
                <div class="section recent-orders">
                    <h2 class="section-title">Top Sales (Stacked Line)</h2>
                    <div class="graph-tabs">
                        <button class="graph-tab active" id="topTab-week">Weekly</button>
                        <button class="graph-tab" id="topTab-month">Monthly</button>
                        <button class="graph-tab" id="topTab-year">Yearly</button>
                    </div>
                    <div class="graph-container" style="height:300px">
                        <canvas id="topProductsLine"></canvas>
                    </div>
                </div>

                <!-- Sales Graph -->
                <div class="sales-graph-section">
                    <h2 class="section-title">Sales Overview</h2>
                    <div class="graph-tabs">
                        <button class="graph-tab active" onclick="showGraph('weekly')">Weekly</button>
                        <button class="graph-tab" onclick="showGraph('monthly')">Monthly</button>
                        <button class="graph-tab" onclick="showGraph('yearly')">Yearly</button>
                    </div>
                    <div class="graph-container">
                        <canvas id="salesChart"></canvas>
                    </div>
                    
                </div>

                <!-- Orders Analytics -->
                <div class="sales-graph-section">
                    <h2 class="section-title">Orders Analytics</h2>
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px;">
                        <div>
                            <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                                <h3 style="font-size:14px; color:#6B7280;">Orders</h3>
                                <div style="margin-left:auto; display:flex; gap:6px;">
                                    <button class="graph-tab active" id="ordersTab-week">Week</button>
                                    <button class="graph-tab" id="ordersTab-month">Month</button>
                                    <button class="graph-tab" id="ordersTab-year">Year</button>
                                </div>
                            </div>
                            <div style="height:300px"><canvas id="ordersBar"></canvas></div>
                        </div>
                        <div>
                            <h3 style="font-size:14px; color:#6B7280; margin-bottom:8px;">Orders by Status</h3>
                            <div style="height:300px"><canvas id="ordersDonut"></canvas></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="toast-container"></div>
    <script>
        

        // Sales data from PHP
        const salesData = {
            weekly: <?php echo json_encode($weekly_sales); ?>,
            monthly: <?php echo json_encode($monthly_sales); ?>,
            yearly: <?php echo json_encode($yearly_sales); ?>
        };

        // Stacked sales datasets (completed vs others)
        const stackedData = {
            weekly: <?php echo json_encode($weekly_stacked); ?>,
            monthly: <?php echo json_encode($monthly_stacked); ?>,
            yearly: <?php echo json_encode($yearly_stacked); ?>
        };

        // Orders analytics data
        const ordersWeekdays = <?php echo json_encode($orders_weekdays); ?>;
        const ordersMonthly = <?php echo json_encode($orders_monthly); ?>;
        const ordersYearly = <?php echo json_encode($orders_yearly); ?>;
        const ordersByStatus = <?php echo json_encode($orders_by_status); ?>;

        let salesChart = null;

        document.addEventListener('DOMContentLoaded', function() {

            // Initialize the chart
            initChart('weekly');

            // Initialize orders charts
            initOrdersCharts();
            wireOrdersTabs();

            // Load Top Products stacked line
            initTopProductsLine('week');
            wireTopTabs();

            // Start notification polling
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


            // Removed date filter bindings
        });

        function showGraph(period) {
            // Update active tab
            document.querySelectorAll('.graph-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');

            // Update chart
            initChart(period);
        }

        //

        let ordersBarChart = null;
        function initOrdersCharts() {
            const barCtx = document.getElementById('ordersBar').getContext('2d');
            const { labels, values } = getWeekDataset();
            ordersBarChart = new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: labels.length ? labels : ['No Data'],
                    datasets: [{
                        label: 'Orders',
                        data: values.length ? values : [0],
                        backgroundColor: '#6366f1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });

            // Doughnut Chart: Orders by status
            const donutCtx = document.getElementById('ordersDonut').getContext('2d');
            const statusLabels = (ordersByStatus || []).map(s => (s.payment_status || 'unknown').toString());
            const statusValues = (ordersByStatus || []).map(s => parseInt(s.count) || 0);
            const colors = ['#f59e0b','#10b981','#3b82f6','#ef4444','#8b5cf6','#f97316'];
            new Chart(donutCtx, {
                type: 'doughnut',
                data: {
                    labels: statusLabels.length ? statusLabels : ['No Data'],
                    datasets: [{
                        data: statusValues.length ? statusValues : [1],
                        backgroundColor: colors.slice(0, statusValues.length || 1)
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });

        }

        function wireOrdersTabs() {
            const weekBtn = document.getElementById('ordersTab-week');
            const monthBtn = document.getElementById('ordersTab-month');
            const yearBtn = document.getElementById('ordersTab-year');
            const all = [weekBtn, monthBtn, yearBtn];
            const setActive = (btn) => { all.forEach(b => b.classList.remove('active')); btn.classList.add('active'); };
            weekBtn.onclick = () => { setActive(weekBtn); updateOrdersBar(getWeekDataset()); };
            monthBtn.onclick = () => { setActive(monthBtn); updateOrdersBar(getMonthDataset()); };
            yearBtn.onclick = () => { setActive(yearBtn); updateOrdersBar(getYearDataset()); };
        }

        function updateOrdersBar(ds) {
            if (!ordersBarChart) return;
            ordersBarChart.data.labels = ds.labels.length ? ds.labels : ['No Data'];
            ordersBarChart.data.datasets[0].data = ds.values.length ? ds.values : [0];
            ordersBarChart.update();
        }

        function getWeekDataset() {
            // Map DAYOFWEEK (1=Sun..7=Sat) to Mon-Sun order
            const map = new Array(8).fill(0);
            (ordersWeekdays || []).forEach(row => { map[parseInt(row.dow)] = parseInt(row.count) || 0; });
            const order = [2,3,4,5,6,7,1];
            const labels = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
            const values = order.map(idx => map[idx] || 0);
            return { labels, values };
        }

        function getMonthDataset() {
            const labels = (ordersMonthly || []).map(m => {
                const d = new Date(m.month + '-01');
                return d.toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
            });
            const values = (ordersMonthly || []).map(m => parseInt(m.count) || 0);
            return { labels, values };
        }

        function getYearDataset() {
            const labels = (ordersYearly || []).map(y => y.year.toString());
            const values = (ordersYearly || []).map(y => parseInt(y.count) || 0);
            return { labels, values };
        }

        function initChart(period) {
            const ctx = document.getElementById('salesChart').getContext('2d');
            
            if (salesChart) {
                salesChart.destroy();
            }

            // Build stacked datasets
            const sdata = stackedData[period] || [];
            let labels = [];
            let completed = [];
            let others = [];
            sdata.forEach(item => {
                if (period === 'weekly') {
                    labels.push(new Date(item.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
                    completed.push(parseFloat(item.completed_revenue) || 0);
                    others.push(parseFloat(item.other_revenue) || 0);
                } else if (period === 'monthly') {
                    labels.push(new Date(item.month + '-01').toLocaleDateString('en-US', { year: 'numeric', month: 'short' }));
                    completed.push(parseFloat(item.completed_revenue) || 0);
                    others.push(parseFloat(item.other_revenue) || 0);
                } else if (period === 'yearly') {
                    labels.push(item.year);
                    completed.push(parseFloat(item.completed_revenue) || 0);
                    others.push(parseFloat(item.other_revenue) || 0);
                }
            });
            if (labels.length === 0) { labels = ['No Data']; completed = [0]; others = [0]; }

            salesChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        { label: 'Completed', data: completed, backgroundColor: 'rgba(34,197,94,0.7)', stack: 'revenue' },
                        { label: 'Other Status', data: others, backgroundColor: 'rgba(99,102,241,0.7)', stack: 'revenue' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top' } },
                    scales: {
                        x: { stacked: true, grid: { color: 'rgba(0,0,0,0.1)' } },
                        y: { stacked: true, beginAtZero: true, grid: { color: 'rgba(0,0,0,0.1)' },
                             ticks: { callback: (v) => '₱' + Number(v).toLocaleString() } }
                    }
                }
            });
        }

        let topLineChart = null;
        function initTopProductsLine(mode) {
            fetch('admin_dashboard.php?ajax=top_products_timeseries&mode=' + encodeURIComponent(mode || 'month'))
                .then(r => r.json())
                .then(payload => {
                    const ctx = document.getElementById('topProductsLine').getContext('2d');
                    if (!payload || !payload.success) {
                        ctx.canvas.parentNode.innerHTML = '<div class="graph-placeholder">No data</div>';
                        return;
                    }
                    const labels = (payload.labels || []).map(d => {
                        if ((mode || 'month') === 'week') {
                            const dt = new Date(d);
                            return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                        } else if ((mode || 'month') === 'month') {
                            const dt = new Date(d + '-01');
                            return dt.toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
                        } else {
                            return d.toString();
                        }
                    });
                    const datasets = (payload.datasets || []).map(ds => ({
                        label: ds.label,
                        data: ds.data,
                        borderColor: ds.borderColor,
                        backgroundColor: ds.backgroundColor + '33',
                        tension: 0.3,
                        fill: true,
                        pointRadius: 2,
                        pointHoverRadius: 4,
                    }));
                    if (datasets.length === 0) {
                        ctx.canvas.parentNode.innerHTML = '<div class="graph-placeholder">No sales data yet</div>';
                        return;
                    }
                    if (topLineChart) { topLineChart.destroy(); }
                    topLineChart = new Chart(ctx, {
                        type: 'line',
                        data: { labels, datasets },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            stacked: true,
                            plugins: { legend: { position: 'bottom' } },
                            scales: {
                                y: { beginAtZero: true, ticks: { callback: v => '₱' + Number(v).toLocaleString() } }
                            }
                        }
                    });
                })
                .catch(() => {
                    const ctx = document.getElementById('topProductsLine').getContext('2d');
                    ctx.canvas.parentNode.innerHTML = '<div class="graph-placeholder">Failed to load</div>';
                });
        }

        function wireTopTabs() {
            const weekBtn = document.getElementById('topTab-week');
            const monthBtn = document.getElementById('topTab-month');
            const yearBtn = document.getElementById('topTab-year');
            const setActive = (btn) => {
                [weekBtn, monthBtn, yearBtn].forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            };
            weekBtn.onclick = () => { setActive(weekBtn); initTopProductsLine('week'); };
            monthBtn.onclick = () => { setActive(monthBtn); initTopProductsLine('month'); };
            yearBtn.onclick = () => { setActive(yearBtn); initTopProductsLine('year'); };
        }

        function showToast(message) {
            const container = document.getElementById('toastContainer');
            const el = document.createElement('div');
            el.className = 'toast toast-info';
            el.innerHTML = `<span>${message}</span><button class="toast-close" onclick="this.parentElement.remove()">×</button>`;
            container.appendChild(el);
            setTimeout(() => { if (el && el.parentElement) el.parentElement.removeChild(el); }, 4000);
        }

        function toggleNotifDropdown(e) {
            e.stopPropagation();
            const dd = document.getElementById('notifDropdown');
            const visible = dd.style.display === 'block';
            dd.style.display = visible ? 'none' : 'block';
            if (!visible) {
                loadNotifList();
            }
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
                    if (!orders.length) {
                        list.innerHTML = '<div class="notif-empty">No new pending orders</div>';
                        return;
                    }
                    list.innerHTML = orders.map(o => {
                        const name = [o.firstname||'', o.lastname||''].join(' ').trim() || 'Unknown Customer';
                        const when = new Date(o.created_at).toLocaleString();
                        return `<div class="notif-item" onclick=\"window.location.href='admin_orders.php'\">`+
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
                
                showToast('Background music started!');
            } else {
                // Toggle music on/off
                const isPlaying = musicIframe.src.includes('autoplay=1');
                if (isPlaying) {
                    musicIframe.src = musicIframe.src.replace('autoplay=1', 'autoplay=0');
                    const musicIcon = document.querySelector('.music-icon span');
                    if (musicIcon) musicIcon.textContent = '🎵';
                    localStorage.setItem('adminMusicPlaying', 'false');
                    showToast('Background music paused!');
                } else {
                    musicIframe.src = musicIframe.src.replace('autoplay=0', 'autoplay=1');
                    const musicIcon = document.querySelector('.music-icon span');
                    if (musicIcon) musicIcon.textContent = '🎶';
                    localStorage.setItem('adminMusicPlaying', 'true');
                    showToast('Background music resumed!');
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
    </script>
</body>
</html>
