<?php
session_start();
require_once 'config/database.php';

$message = '';
$message_type = '';

// Get redirect parameter
$redirect = $_GET['redirect'] ?? 'index.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ' . $redirect . '.php');
    exit();
}

if ($_POST) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($email && $password) {
        try {
            // Check if user exists
            $stmt = $pdo->prepare("SELECT id, firstname, lastname, email, password FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            $isValid = false;
            if ($user) {
                $stored = $user['password'];
                if (strlen($stored) >= 60 && password_get_info($stored)['algo'] !== 0) {
                    $isValid = password_verify($password, $stored);
                } else {
                    $isValid = hash_equals((string)$stored, (string)$password);
                }
            }

            if ($user && $isValid) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['firstname'] . ' ' . $user['lastname'];
                
                // Record login activity
                try {
                    $stmt = $pdo->prepare("INSERT INTO user_activity (user_id, user_type, activity_type, ip_address, user_agent) VALUES (?, 'user', 'login', ?, ?)");
                    $stmt->execute([
                        $user['id'],
                        $_SERVER['REMOTE_ADDR'] ?? '',
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                } catch (Exception $e) {
                    // Log error but don't prevent login
                    error_log("Failed to record user login activity: " . $e->getMessage());
                }
                
                // Redirect to intended page or home page
                $redirect = $_GET['redirect'] ?? 'index';
                header('Location: ' . $redirect . '.php');
                exit();
            } else {
                $message = "Invalid email or password.";
                $message_type = "error";
            }
        } catch(PDOException $e) {
            $message = "Login failed. Please try again.";
            $message_type = "error";
        }
    } else {
        $message = "Please fill in all fields.";
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - JHMZ</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #fff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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
        }

        .nav-link:hover {
            transform: scale(1.1);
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
            width: 80px;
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
            transition: transform 0.2s ease;
        }

        .nav-icon:hover { transform: scale(1.2); }

        .nav-icon.cart-icon {
            color: #000;
        }

        .nav-icon:active { animation: none; }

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

        /* Mic inside input */
        #voiceIcon {
            display: none;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
            cursor: pointer;
            transition: color 0.2s ease;
            animation: none !important;
        }
        #voiceIcon:hover { transform: translateY(-50%) !important; }
        #voiceIcon:active { transform: translateY(-50%) !important; animation: none !important; }

        .main-content {
            margin-top: 100px;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .login-container {
            background: #fff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }

        .login-title {
            font-size: 2rem;
            font-weight: bold;
            color: #000;
            text-align: center;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-input {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: #000;
        }

        .login-button {
            width: 100%;
            background-color: #000;
            color: #fff;
            padding: 15px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .login-button:hover {
            background-color: #333;
            transform: translateY(-2px);
        }

        .create-account-link {
            text-align: center;
        }

        .create-account-link a {
            color: #000;
            text-decoration: underline;
            font-size: 14px;
        }

        .create-account-link a:hover {
            text-decoration: none;
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
            font-weight: 600;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
            
            .login-container {
                padding: 30px 20px;
            }
            
            .login-title {
                font-size: 1.5rem;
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
                    <a href="logout.php" style="color: #000; text-decoration: none; font-size: 14px; font-weight: 600; padding: 8px 16px; border: 1px solid #000; border-radius: 4px; transition: all 0.3s ease;">
                        Logout
                    </a>
                <?php else: ?>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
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
        <div class="login-container">
            <h1 class="login-title">Login</h1>
            
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <input type="email" name="email" class="form-input" placeholder="Email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <input type="password" name="password" class="form-input" placeholder="Password" required>
                </div>
                
                <button type="submit" class="login-button">Login</button>
            </form>
            
            <div class="create-account-link">
                <a href="create_account.php">Don't have an account? Create one</a>
            </div>
        </div>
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
            const voiceIcon = document.getElementById('voiceIcon');

            if (searchIcon && searchInput) {
                // Toggle search input when clicking search icon
                searchIcon.addEventListener('click', function() {
                    searchInput.classList.toggle('active');
                    if (searchInput.classList.contains('active')) {
                        searchInput.focus();
                        if (voiceIcon) voiceIcon.style.display = 'inline-block';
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
                    const clickedInsideVoice = voiceIcon && voiceIcon.contains(e.target);
                    if (!searchIcon.contains(e.target) && !searchInput.contains(e.target) && !clickedInsideVoice) {
                        searchInput.classList.remove('active');
                        if (voiceIcon) voiceIcon.style.display = 'none';
                        searchIcon.style.display = '';
                    }
                });

                // Close search input on Escape key
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        searchInput.classList.remove('active');
                        searchInput.blur();
                        if (voiceIcon) voiceIcon.style.display = 'none';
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

                    const setListeningUI = (on) => {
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
                        try { recognition.start(); setListeningUI(true); } catch (e) {}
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

                    recognition.addEventListener('error', () => { setListeningUI(false); });
                } else {
                    voiceIcon.style.display = 'none';
                }
            }
        }
    </script>
</body>
</html>