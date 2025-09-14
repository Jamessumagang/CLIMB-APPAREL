<?php
session_start();
require_once 'config/database.php';

// Record logout activity if user was logged in
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO user_activity (user_id, user_type, activity_type, ip_address, user_agent) VALUES (?, 'user', 'logout', ?, ?)");
        $stmt->execute([
            $_SESSION['user_id'],
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (Exception $e) {
        // Log error but don't prevent logout
        error_log("Failed to record user logout activity: " . $e->getMessage());
    }
}

session_destroy();
header('Location: index.php');
exit;
?>
