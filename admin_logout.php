<?php
session_start();
require_once 'config/database.php';

// Record admin logout activity if admin was logged in
if (isset($_SESSION['admin_id'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO user_activity (user_id, user_type, activity_type, ip_address, user_agent) VALUES (?, 'admin', 'logout', ?, ?)");
        $stmt->execute([
            $_SESSION['admin_id'],
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (Exception $e) {
        // Log error but don't prevent logout
        error_log("Failed to record admin logout activity: " . $e->getMessage());
    }
}

// Destroy admin session
unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_email']);

// Redirect to admin login
header('Location: admin_login.php');
exit;
?>
