<?php
session_start();
require_once 'config/database.php';

// Check if already logged in as admin
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: admin_orders.php');
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        try {
            // Check if admin exists in admin table
            $stmt = $pdo->prepare("SELECT id, firstname, lastname, email, password FROM admin WHERE email = ?");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            
            $isValid = false;
            if ($admin) {
                // Support both hashed and plain text stored passwords
                $stored = $admin['password'];
                if (strlen($stored) >= 60 && password_get_info($stored)['algo'] !== 0) {
                    $isValid = password_verify($password, $stored);
                } else {
                    $isValid = hash_equals((string)$stored, (string)$password);
                }
            }

            if ($admin && $isValid) {
                // Set admin session
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['firstname'] . ' ' . $admin['lastname'];
                $_SESSION['admin_email'] = $admin['email'];
                
                // Record admin login activity
                try {
                    $stmt = $pdo->prepare("INSERT INTO user_activity (user_id, user_type, activity_type, ip_address, user_agent) VALUES (?, 'admin', 'login', ?, ?)");
                    $stmt->execute([
                        $admin['id'],
                        $_SERVER['REMOTE_ADDR'] ?? '',
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                } catch (Exception $e) {
                    // Log error but don't prevent login
                    error_log("Failed to record admin login activity: " . $e->getMessage());
                }
                
                header('Location: admin_dashboard.php');
                exit;
            } else {
                $error_message = 'Invalid email or password. Admin access required.';
            }
        } catch (Exception $e) {
            $error_message = 'Login error. Please try again.';
        }
    } else {
        $error_message = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - JHMZ Clothing</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #fff;
            color: #000;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* Black vertical borders */
        body::before,
        body::after {
            content: '';
            position: fixed;
            top: 0;
            width: 20px;
            height: 100vh;
            background-color: #000;
            z-index: 1;
        }

        body::before {
            left: 0;
        }

        body::after {
            right: 0;
        }

        .login-container {
            background: #fff;
            padding: 60px 40px;
            border-radius: 0;
            box-shadow: none;
            width: 100%;
            max-width: 400px;
            text-align: center;
            position: relative;
            z-index: 2;
        }

        .logo {
            margin-bottom: 40px;
        }

        .logo img {
            height: 80px;
            width: auto;
        }

        .logo-text {
            font-family: 'Times New Roman', serif;
            font-size: 32px;
            font-weight: bold;
            color: #000;
            text-transform: uppercase;
            letter-spacing: 2px;
            border: 2px solid #000;
            padding: 15px 25px;
            display: inline-block;
            margin-bottom: 20px;
        }

        .login-title {
            font-size: 28px;
            font-weight: bold;
            color: #000;
            margin-bottom: 40px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-group {
            margin-bottom: 25px;
            text-align: left;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #000;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #000;
            border-radius: 0;
            font-size: 16px;
            background: #fff;
            color: #000;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #333;
            background: #f8f8f8;
        }

        .form-group input::placeholder {
            color: #999;
            font-style: italic;
        }

        .login-btn {
            width: 100%;
            background-color: #000;
            color: #fff;
            padding: 15px 20px;
            border: 2px solid #000;
            border-radius: 0;
            font-size: 16px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .login-btn:hover {
            background-color: #fff;
            color: #000;
            transform: translateY(-2px);
        }

        .create-account-link {
            color: #000;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .create-account-link:hover {
            color: #666;
            text-decoration: underline;
        }

        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 15px;
            border: 1px solid #ffcdd2;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }

        .admin-note {
            background-color: #f3f4f6;
            color: #374151;
            padding: 15px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 13px;
            text-align: center;
        }

        .back-to-site {
            position: absolute;
            top: 20px;
            left: 50px;
            color: #000;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            z-index: 3;
        }

        .back-to-site:hover {
            color: #666;
            text-decoration: underline;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-container {
                padding: 40px 20px;
                margin: 20px;
            }

            .logo-text {
                font-size: 24px;
                padding: 12px 20px;
            }

            .login-title {
                font-size: 24px;
            }

            .back-to-site {
                left: 20px;
                top: 15px;
            }
        }
    </style>
</head>
<body>
    
    <div class="login-container">
        <div class="logo">
            <img src="./images/jhmz.png" alt="JHMZ Logo" style="height: 80px; width: auto;">
        </div>
        
        <h1 class="login-title">Admin Login</h1>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <script>
                (function(){
                    var toast = document.createElement('div');
                    toast.style.cssText = 'position:fixed;top:20px;right:20px;padding:12px 16px;border-radius:8px;box-shadow:0 10px 24px rgba(0,0,0,.15);z-index:1000;background:#fee2e2;color:#991b1b;border:1px solid #fecaca;transition:opacity .3s;';
                    toast.textContent = <?php echo json_encode($error_message); ?>;
                    document.body.appendChild(toast);
                    setTimeout(function(){ toast.style.opacity='0'; setTimeout(function(){ toast.remove(); }, 300); }, 2500);
                })();
            </script>
        <?php endif; ?>
        
        <div class="admin-note">
            <strong>Admin Access Required</strong><br>
            Only administrators can access this area.
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Enter your admin email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="login-btn">Login</button>
        </form>
        
        
    </div>
</body>
</html>
