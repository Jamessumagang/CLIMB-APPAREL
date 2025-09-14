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

// Messages
$success_message = '';
$error_message = '';
$toast_error = '';

// Handle create user form submission

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $role = $_POST['role'] ?? 'user';
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($firstname && $lastname && $email && $password && in_array($role, ['admin','user'], true)) {
        try {
            // Ensure admin table exists if creating admin
            if ($role === 'admin') {
                $pdo->exec("CREATE TABLE IF NOT EXISTS admin (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    firstname VARCHAR(100) NOT NULL,
                    lastname VARCHAR(100) NOT NULL,
                    email VARCHAR(255) NOT NULL UNIQUE,
                    password VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_email (email)
                )");
            }

            // Check email uniqueness across both tables
            $exists = false;
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) { $exists = true; }
            $stmt = $pdo->prepare("SELECT id FROM admin WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) { $exists = true; }

            if ($exists) {
                $error_message = 'Email already exists.';
            } else {
                $plainPassword = $password; // store as plain text per request
                if ($role === 'admin') {
                    $stmt = $pdo->prepare("INSERT INTO admin (firstname, lastname, email, password) VALUES (?,?,?,?)");
                    $stmt->execute([$firstname, $lastname, $email, $plainPassword]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO users (firstname, lastname, email, password) VALUES (?,?,?,?)");
                    $stmt->execute([$firstname, $lastname, $email, $plainPassword]);
                }
                // PRG: redirect to avoid resubmission
                $_SESSION['users_success_message'] = ($role === 'admin' ? 'Admin' : 'Client') . ' user created successfully.';
                header('Location: admin_users.php');
                exit;
            }
        } catch (Exception $e) {
            $error_message = 'Failed to create user.';
        }
    } else {
        $error_message = 'Please fill in all fields.';
    }
}

// Handle reset password and delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_action'])) {
    $action = $_POST['user_action'];
    $role = $_POST['role'] ?? '';
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    try {
        if ($userId > 0 && in_array($role, ['admin','user'], true)) {
            if ($action === 'reset_password') {
                $newPassword = $_POST['new_password'] ?? '';
                if ($newPassword === '') {
                    $error_message = 'New password is required.';
                } else {
                    // Fetch current password and compare; if same, show toast and skip update
                    if ($role === 'admin') {
                        $stmt = $pdo->prepare("SELECT password FROM admin WHERE id = ?");
                    } else {
                        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                    }
                    $stmt->execute([$userId]);
                    $row = $stmt->fetch();
                    $currentPassword = $row['password'] ?? '';

                    if ((string)$currentPassword === (string)$newPassword) {
                        $_SESSION['users_toast_error'] = 'New password is the same as the old password. No changes applied.';
                        header('Location: admin_users.php');
                        exit;
                    }

                    if ($role === 'admin') {
                        $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE id = ?");
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    }
                    $stmt->execute([$newPassword, $userId]);
                    $_SESSION['users_success_message'] = 'Password updated successfully.';
                    header('Location: admin_users.php');
                    exit;
                }
            } elseif ($action === 'delete_user') {
                if ($role === 'admin') {
                    $stmt = $pdo->prepare("DELETE FROM admin WHERE id = ?");
                } else {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                }
                $stmt->execute([$userId]);
                $_SESSION['users_success_message'] = 'User deleted successfully.';
                header('Location: admin_users.php');
                exit;
            }
        } else {
            $error_message = 'Invalid request.';
        }
    } catch (Exception $e) {
        $error_message = 'Action failed.';
    }
}

// Load flash message if any
if (isset($_SESSION['users_success_message'])) {
    $success_message = $_SESSION['users_success_message'];
    unset($_SESSION['users_success_message']);
}
if (isset($_SESSION['users_toast_error'])) {
    $toast_error = $_SESSION['users_toast_error'];
    unset($_SESSION['users_toast_error']);
}

try {
    // Create user_activity table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_activity (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_type ENUM('admin', 'user') NOT NULL,
        activity_type ENUM('login', 'logout') NOT NULL,
        activity_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ip_address VARCHAR(45),
        user_agent TEXT,
        INDEX idx_user_type (user_type),
        INDEX idx_activity_time (activity_time),
        INDEX idx_user_id (user_id)
    )");

    // Get all admin users with their last activity
    $stmt = $pdo->prepare("
        SELECT a.id, a.firstname, a.lastname, a.email, a.created_at,
               ua.activity_type, ua.activity_time
        FROM admin a
        LEFT JOIN (
            SELECT user_id, activity_type, activity_time,
                   ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY activity_time DESC) as rn
            FROM user_activity 
            WHERE user_type = 'admin'
        ) ua ON a.id = ua.user_id AND ua.rn = 1
        ORDER BY a.created_at DESC
    ");
    $stmt->execute();
    $admin_users = $stmt->fetchAll();
    
    // Get all client users with their last activity
    $stmt = $pdo->prepare("
        SELECT u.id, u.firstname, u.lastname, u.email, u.created_at,
               ua.activity_type, ua.activity_time
        FROM users u
        LEFT JOIN (
            SELECT user_id, activity_type, activity_time,
                   ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY activity_time DESC) as rn
            FROM user_activity 
            WHERE user_type = 'user'
        ) ua ON u.id = ua.user_id AND ua.rn = 1
        ORDER BY u.created_at DESC
    ");
    $stmt->execute();
    $client_users = $stmt->fetchAll();
    
    // Get total counts
    $admin_count = count($admin_users);
    $user_count = count($client_users);
    
} catch (Exception $e) {
    $admin_users = [];
    $client_users = [];
    $admin_count = 0;
    $user_count = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - MY CLOTHING!</title>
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            text-align: center;
        }

        .stat-card.admin,
        .stat-card.users {
            background: #ffffff;
            color: #111827;
        }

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

        /* User Sections */
        .user-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .user-section {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            overflow: hidden;
        }

        .section-header {
            background: #111827;
            color: #ffffff;
            padding: 16px 20px;
            font-size: 16px;
            font-weight: 600;
            border-bottom: 1px solid #1f2937;
        }

        .section-header.users { background: #111827; }

        .user-list {
            max-height: 500px;
            overflow-y: auto;
        }

        .user-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            border-bottom: 1px solid #e5e7eb;
        }

        .user-item:last-child {
            border-bottom: none;
        }

        .user-info h4 {
            color: #111827;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .user-info p {
            color: #6B7280;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .user-date { color: #9CA3AF; font-size: 12px; }

        .user-badge {
            padding: 6px 10px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            border: 1px solid transparent;
            letter-spacing: 0.04em;
        }

        .badge-admin { background: #DBEAFE; color: #1E40AF; border-color: #BFDBFE; }

        .badge-user { background: #EDE9FE; color: #5B21B6; border-color: #DDD6FE; }

        .badge-online { background: #D1FAE5; color: #065F46; border-color: #A7F3D0; }

        .badge-offline { background: #FEE2E2; color: #991B1B; border-color: #FECACA; }

        .badge-login { background: #DBEAFE; color: #1E40AF; border-color: #BFDBFE; }

        .badge-logout { background: #FEF3C7; color: #92400E; border-color: #FDE68A; }

        /* Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border: 1px solid transparent;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            min-height: 36px;
            white-space: nowrap;
        }

        .btn:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-primary {
            background: #2563eb;
            color: #ffffff;
            border-color: #1d4ed8;
        }

        .btn-primary:hover:not(:disabled) {
            background: #1d4ed8;
            border-color: #1e40af;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        .btn-primary:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(37, 99, 235, 0.3);
        }

        .btn-danger {
            background: #ef4444;
            color: #ffffff;
            border-color: #dc2626;
        }

        .btn-danger:hover:not(:disabled) {
            background: #dc2626;
            border-color: #b91c1c;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .btn-danger:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(239, 68, 68, 0.3);
        }

        .btn-success {
            background: #10b981;
            color: #ffffff;
            border-color: #059669;
        }

        .btn-success:hover:not(:disabled) {
            background: #059669;
            border-color: #047857;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-success:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(16, 185, 129, 0.3);
        }

        .btn-secondary {
            background: #6b7280;
            color: #ffffff;
            border-color: #4b5563;
        }

        .btn-secondary:hover:not(:disabled) {
            background: #4b5563;
            border-color: #374151;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(107, 114, 128, 0.3);
        }

        .btn-secondary:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(107, 114, 128, 0.3);
        }

        .btn-dark {
            background: #111827;
            color: #ffffff;
            border-color: #1f2937;
        }

        .btn-dark:hover:not(:disabled) {
            background: #1f2937;
            border-color: #374151;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(17, 24, 39, 0.3);
        }

        .btn-dark:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(17, 24, 39, 0.3);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
            min-height: 32px;
        }

        .btn-lg {
            padding: 12px 24px;
            font-size: 16px;
            min-height: 44px;
        }

        .btn-group {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .empty-state {
            text-align: center;
            padding: 48px 24px;
            color: #6B7280;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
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

            .user-sections {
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
                <div>Users</div>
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
                <a class="btn btn-secondary btn-sm" href="admin_logout.php">Logout</a>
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
                <li><a href="admin_products.php">Products</a></li>
                <li><a href="admin_users.php" class="active">Users</a></li>
                <li><a href="admin_logout.php">Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div>
                    <div class="welcome-text">Users Management</div>
                    <div class="admin-info">Manage admin users and client users</div>
                </div>
            </div>

            <?php if (!empty($success_message)): ?>
                <div style="background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;padding:12px 16px;border-radius:8px;margin-bottom:16px;">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:12px 16px;border-radius:8px;margin-bottom:16px;">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($toast_error)): ?>
                <script>
                    (function(){
                        var toast = document.createElement('div');
                        toast.style.cssText = 'position:fixed;top:20px;right:20px;padding:12px 16px;border-radius:8px;box-shadow:0 10px 24px rgba(0,0,0,.15);z-index:1000;background:#fee2e2;color:#991b1b;border:1px solid #fecaca;transition:opacity .3s;';
                        toast.textContent = <?php echo json_encode($toast_error); ?>;
                        document.body.appendChild(toast);
                        setTimeout(function(){ toast.style.opacity='0'; setTimeout(function(){ toast.remove(); }, 300); }, 2500);
                    })();
                </script>
            <?php endif; ?>

            <!-- Create User Form -->
            <div class="user-section" style="margin-bottom:24px;">
                <div class="section-header">Create User</div>
                <div style="padding:16px 20px;">
                    <form method="POST" action="">
                        <input type="hidden" name="create_user" value="1">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;">
                            <div>
                                <label for="role" style="display:block;font-size:12px;color:#6B7280;margin-bottom:6px;">Role</label>
                                <select id="role" name="role" required style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;">
                                    <option value="user">Client</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div>
                                <label for="firstname" style="display:block;font-size:12px;color:#6B7280;margin-bottom:6px;">First Name</label>
                                <input id="firstname" name="firstname" type="text" required style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;" />
                            </div>
                            <div>
                                <label for="lastname" style="display:block;font-size:12px;color:#6B7280;margin-bottom:6px;">Last Name</label>
                                <input id="lastname" name="lastname" type="text" required style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;" />
                            </div>
                            <div>
                                <label for="email" style="display:block;font-size:12px;color:#6B7280;margin-bottom:6px;">Email</label>
                                <input id="email" name="email" type="email" required style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;" />
                            </div>
                            <div>
                                <label for="password" style="display:block;font-size:12px;color:#6B7280;margin-bottom:6px;">Password</label>
                                <input id="password" name="password" type="password" required style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;" />
                            </div>
                        </div>
                        <div style="margin-top:12px;text-align:right;">
                            <button type="submit" class="btn btn-dark">Create User</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card admin">
                    <div class="stat-number"><?php echo $admin_count; ?></div>
                    <div class="stat-label">Admin Users</div>
                </div>
                <div class="stat-card users">
                    <div class="stat-number"><?php echo $user_count; ?></div>
                    <div class="stat-label">Client Users</div>
                </div>
            </div>

            <!-- User Sections -->
            <div class="user-sections">
                <!-- Admin Users -->
                <div class="user-section">
                    <div class="section-header">Admin Users</div>
                    <div class="user-list">
                        <?php if (empty($admin_users)): ?>
                            <div class="empty-state">
                                <div>👑</div>
                                <p>No admin users found</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($admin_users as $admin): ?>
                                <div class="user-item">
                                    <div class="user-info">
                                        <h4><?php echo htmlspecialchars($admin['firstname'] . ' ' . $admin['lastname']); ?></h4>
                                        <p><?php echo htmlspecialchars($admin['email']); ?></p>
                                        <div class="user-date">Joined: <?php echo date('M j, Y', strtotime($admin['created_at'])); ?></div>
                                        <?php if ($admin['activity_type'] && $admin['activity_time']): ?>
                                            <div class="user-date" style="margin-top: 3px;">
                                                Last <?php echo $admin['activity_type']; ?>: <?php echo date('M j, Y g:i A', strtotime($admin['activity_time'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="btn-group">
                                        <div class="user-badge badge-admin">Admin</div>
                                        <?php if ($admin['activity_type']): ?>
                                            <?php if ($admin['activity_type'] === 'login'): ?>
                                                <div class="user-badge badge-online">Online</div>
                                                <div class="user-badge badge-login">Last Login</div>
                                            <?php else: ?>
                                                <div class="user-badge badge-offline">Offline</div>
                                                <div class="user-badge badge-logout">Last Logout</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="user-badge badge-offline">Never Logged In</div>
                                        <?php endif; ?>
                                        <button onclick="openResetModal('admin', <?php echo (int)$admin['id']; ?>)" class="btn btn-primary btn-sm">Reset Password</button>
                                        <button onclick="deleteUser('admin', <?php echo (int)$admin['id']; ?>)" class="btn btn-danger btn-sm">Delete</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Client Users -->
                <div class="user-section">
                    <div class="section-header users">Client Users</div>
                    <div class="user-list">
                        <?php if (empty($client_users)): ?>
                            <div class="empty-state">
                                <div>👤</div>
                                <p>No client users found</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($client_users as $user): ?>
                                <div class="user-item">
                                    <div class="user-info">
                                        <h4><?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></h4>
                                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                                        <div class="user-date">Joined: <?php echo date('M j, Y', strtotime($user['created_at'])); ?></div>
                                        <?php if ($user['activity_type'] && $user['activity_time']): ?>
                                            <div class="user-date" style="margin-top: 3px;">
                                                Last <?php echo $user['activity_type']; ?>: <?php echo date('M j, Y g:i A', strtotime($user['activity_time'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="btn-group">
                                        <div class="user-badge badge-user">User</div>
                                        <?php if ($user['activity_type']): ?>
                                            <?php if ($user['activity_type'] === 'login'): ?>
                                                <div class="user-badge badge-online">Online</div>
                                                <div class="user-badge badge-login">Last Login</div>
                                            <?php else: ?>
                                                <div class="user-badge badge-offline">Offline</div>
                                                <div class="user-badge badge-logout">Last Logout</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="user-badge badge-offline">Never Logged In</div>
                                        <?php endif; ?>
                                        <button onclick="openResetModal('user', <?php echo (int)$user['id']; ?>)" class="btn btn-primary btn-sm">Reset Password</button>
                                        <button onclick="deleteUser('user', <?php echo (int)$user['id']; ?>)" class="btn btn-danger btn-sm">Delete</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        

        // Modal for reset password
        (function initModal(){
            if (document.getElementById('resetModal')) return;
            var overlay = document.createElement('div');
            overlay.id = 'resetModal';
            overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.5);display:none;align-items:center;justify-content:center;z-index:999';
            overlay.innerHTML = '\
              <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 20px 40px rgba(0,0,0,.2);width:100%;max-width:420px;">\
                <div style="background:#111827;color:#fff;padding:14px 16px;border-top-left-radius:12px;border-top-right-radius:12px;font-weight:600;">Reset Password</div>\
                <div style="padding:16px 18px">\
                  <div style="margin-bottom:10px;color:#374151;font-size:14px;">Enter a new password for this user.</div>\
                  <label style="display:block;font-size:12px;color:#6B7280;margin-bottom:6px;">New Password</label>\
                  <input id="resetPwdInput" type="password" style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;" />\
                  <div id="resetPwdError" style="display:none;margin-top:8px;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:8px 10px;border-radius:8px;font-size:12px;"></div>\
                </div>\
                <div style="display:flex;gap:8px;justify-content:flex-end;padding:12px 16px;border-top:1px solid #e5e7eb;">\
                  <button id="resetCancelBtn" class="btn btn-secondary">Cancel</button>\
                  <button id="resetConfirmBtn" class="btn btn-primary">Update Password</button>\
                </div>\
              </div>';
            document.body.appendChild(overlay);
        })();

        var resetCtx = { role:null, id:null };

        function openResetModal(role, id){
            resetCtx.role = role; resetCtx.id = id;
            var ov = document.getElementById('resetModal');
            var input = document.getElementById('resetPwdInput');
            var err = document.getElementById('resetPwdError');
            if (!ov || !input) return;
            input.value='';
            if (err){ err.style.display='none'; err.textContent=''; }
            ov.style.display='flex';
            setTimeout(function(){ input.focus(); }, 50);
            var cancel = document.getElementById('resetCancelBtn');
            var confirmBtn = document.getElementById('resetConfirmBtn');
            if (cancel){ cancel.onclick = function(){ closeResetModal(); }; }
            if (confirmBtn){ confirmBtn.onclick = submitResetModal; }
        }

        function closeResetModal(){
            var ov = document.getElementById('resetModal');
            if (ov) ov.style.display='none';
        }

        function showInlineError(msg){
            var err = document.getElementById('resetPwdError');
            if (err){ err.textContent = msg; err.style.display = 'block'; }
        }

        function showToast(msg, variant){
            var toast = document.createElement('div');
            toast.style.cssText='position:fixed;top:20px;right:20px;padding:12px 16px;border-radius:8px;box-shadow:0 10px 24px rgba(0,0,0,.15);z-index:1000;transition:opacity .3s;';
            if (variant === 'error') {
                toast.style.background = '#fee2e2'; toast.style.color = '#991b1b'; toast.style.border = '1px solid #fecaca';
            } else {
                toast.style.background = '#ecfdf5'; toast.style.color = '#065f46'; toast.style.border = '1px solid #a7f3d0';
            }
            toast.textContent = msg;
            document.body.appendChild(toast);
            setTimeout(function(){ toast.style.opacity='0'; setTimeout(function(){ toast.remove(); }, 300); }, 2500);
        }

        function submitResetModal(){
            var input = document.getElementById('resetPwdInput');
            var newPwd = (input && input.value) ? input.value.trim() : '';
            if (!newPwd){ showInlineError('Password cannot be empty.'); return; }
            // Submit with existing hidden form
            const form = ensureActionForm();
            form.user_action.value = 'reset_password';
            form.role.value = resetCtx.role;
            form.user_id.value = String(resetCtx.id);
            form.new_password.value = newPwd;
            form.submit();
        }

        // Generic action form
        function ensureActionForm() {
            let form = document.getElementById('userActionForm');
            if (!form) {
                form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                form.id = 'userActionForm';
                form.style.display = 'none';
                form.innerHTML = '<input name="user_action"><input name="role"><input name="user_id"><input name="new_password">';
                document.body.appendChild(form);
            }
            return form;
        }

        // No native prompt path anymore; only modal is used

        function deleteUser(role, id) {
            showDeleteConfirm(role, id);
        }

        function showDeleteConfirm(role, id) {
            // Create custom delete confirmation modal
            const modal = document.createElement('div');
            modal.id = 'deleteConfirmModal';
            modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.6);display:flex;align-items:center;justify-content:center;z-index:9999;backdrop-filter:blur(4px);';
            
            modal.innerHTML = `
                <div style="background:#fff;border-radius:16px;box-shadow:0 25px 50px rgba(0,0,0,0.25);width:90%;max-width:420px;overflow:hidden;animation:modalSlideIn 0.3s ease-out;">
                    <div style="background:linear-gradient(135deg, #ef4444 0%, #dc2626 100%);color:#fff;padding:20px 24px;text-align:center;">
                        <div style="font-size:48px;margin-bottom:12px;">⚠️</div>
                        <h3 style="margin:0;font-size:20px;font-weight:600;">Delete User</h3>
                        <p style="margin:8px 0 0;font-size:14px;opacity:0.9;">This action cannot be undone</p>
                    </div>
                    <div style="padding:24px;">
                        <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:16px;margin-bottom:20px;">
                            <div style="display:flex;align-items:center;gap:12px;">
                                <div style="width:40px;height:40px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:20px;">🗑️</div>
                                <div>
                                    <div style="font-weight:600;color:#991b1b;margin-bottom:4px;">Warning</div>
                                    <div style="font-size:14px;color:#7f1d1d;">You are about to permanently delete this user. This action cannot be reversed and all associated data will be lost.</div>
                                </div>
                            </div>
                        </div>
                        <div style="display:flex;gap:12px;justify-content:flex-end;">
                            <button id="deleteCancelBtn" class="btn btn-secondary">Cancel</button>
                            <button id="deleteConfirmBtn" class="btn btn-danger">Delete User</button>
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
            `;
            document.head.appendChild(style);
            
            document.body.appendChild(modal);
            
            // Event listeners
            document.getElementById('deleteCancelBtn').onclick = function() {
                document.body.removeChild(modal);
                document.head.removeChild(style);
            };
            
            document.getElementById('deleteConfirmBtn').onclick = function() {
                const form = ensureActionForm();
                form.user_action.value = 'delete_user';
                form.role.value = role;
                form.user_id.value = String(id);
                form.new_password.value = '';
                form.submit();
            };
            
            // Close on overlay click
            modal.onclick = function(e) {
                if (e.target === modal) {
                    document.body.removeChild(modal);
                    document.head.removeChild(style);
                }
            };
        }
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
            // Page loaded
        });
    </script>
</body>
</html>
