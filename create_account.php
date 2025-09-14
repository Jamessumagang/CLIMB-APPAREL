<?php
session_start();
require_once 'config/database.php';

$message = '';
$message_type = '';

if ($_POST) {
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($firstname && $lastname && $email && $password) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $message = 'Email already exists. Please use a different email.';
                $message_type = 'error';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (firstname, lastname, email, password) VALUES (?, ?, ?, ?)");
                $stmt->execute([$firstname, $lastname, $email, $hashed_password]);

                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['user_email'] = $email;
                $_SESSION['user_name'] = $firstname . ' ' . $lastname;

                header('Location: index.php');
                exit;
            }
        } catch (Exception $e) {
            $message = 'Error creating account. Please try again.';
            $message_type = 'error';
        }
    } else {
        $message = 'Please fill in all fields.';
        $message_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - JHMZ</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f9fafb; color: #111827; min-height: 100vh; display: flex; flex-direction: column; }

        /* Header (same style as login.php) */
        .header { position: fixed; top: 0; left: 0; right: 0; background: #fff; border-bottom: 1px solid #e5e7eb; z-index: 1000; padding: 15px 0; }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 20px; min-height: 70px; display: flex; align-items: center; justify-content: space-between; }
        .nav-left { display: flex; gap: 30px; }
        .nav-link { text-decoration: none; color: #000; font-weight: bold; font-size: 14px; letter-spacing: 1px; text-transform: uppercase; transition: transform .2s ease; }
        .nav-link:hover { transform: scale(1.1); }
        .logo { text-decoration: none; transition: all .3s ease; }
        .logo img { height: 75px; width: 80px; }
        .logo:hover { transform: scale(1.05); }
        .nav-right { display: flex; gap: 20px; align-items: center; }
        .nav-icon { width: 24px; height: 24px; cursor: pointer; transition: transform .2s ease; }
        .nav-icon:hover { transform: scale(1.2); }

        .nav-icon.cart-icon {
            color: #000;
        }
        .search-container { position: relative; display: inline-block; }
        .search-input { position: absolute; top: 50%; right: 0; transform: translateY(-50%); width: 0; padding: 0; border: none; background: transparent; color: #000; font-size: 14px; transition: all .3s ease; opacity: 0; pointer-events: none; }
        .search-input.active { width: 200px; padding: 8px 12px; border: 1px solid #000; background: #fff; opacity: 1; pointer-events: auto; }

        /* Page layout */
        .page-content { margin-top: 100px; flex: 1; display: flex; align-items: center; justify-content: center; padding: 32px 20px; }
        .card { background: #fff; width: 100%; max-width: 420px; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,.04); padding: 28px; }
        .title { font-size: 24px; font-weight: 700; margin-bottom: 18px; text-align: center; }
        .form-group { margin-bottom: 14px; }
        .input { width: 100%; padding: 12px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; transition: border-color .2s; }
        .input:focus { outline: none; border-color: #111827; }
        .btn { width: 100%; padding: 12px 16px; border: none; border-radius: 8px; background: #111827; color: #fff; font-weight: 700; cursor: pointer; transition: transform .15s ease; margin-top: 6px; }
        .btn:hover { transform: translateY(-1px); }
        .helper { text-align: center; margin-top: 12px; font-size: 14px; }
        .helper a { color: #111827; text-decoration: underline; }
        .message { margin-bottom: 12px; padding: 12px; border-radius: 8px; font-weight: 600; text-align: center; }
        .message.error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .message.success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    </style>
    </head>
<body>
    <!-- Header copied from login.php for consistent UX -->
    <header class="header">
        <div class="header-content">
            <nav class="nav-left">
                <a href="index.php" class="nav-link">HOME</a>
                <a href="products.php" class="nav-link">PRODUCTS</a>
                <a href="contact.php" class="nav-link">CONTACT US</a>
            </nav>
            <a href="index.php" class="logo"><img src="./images/jhmz.png" alt="JHMZ"></a>
            <div class="nav-right">
                <div class="search-container">
                    <input type="text" class="search-input" placeholder="Search products..." id="searchInput">
                    <svg class="nav-icon" id="searchIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                </div>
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

    <main class="page-content">
    <div class="card">
        <div class="title">Create account</div>
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="form-group">
                <input type="text" name="firstname" class="input" placeholder="Firstname" required value="<?php echo htmlspecialchars($_POST['firstname'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <input type="text" name="lastname" class="input" placeholder="Lastname" required value="<?php echo htmlspecialchars($_POST['lastname'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <input type="email" name="email" class="input" placeholder="Email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <input type="password" name="password" class="input" placeholder="Password" required>
            </div>
            <button type="submit" class="btn">Create</button>
        </form>
        <div class="helper">
            <a href="login.php">Already have an account? Login</a>
        </div>
    </div>
    </main>
</body>
<script>
    // Minimal header behavior to match login.php
    document.addEventListener('DOMContentLoaded', function() {
        updateCartCount();
        initSearch();
    });
    function updateCartCount() {
        fetch('get_cart_count.php')
            .then(r => r.json())
            .then(data => {
                const el = document.querySelector('.cart-count');
                if (!el) return;
                el.textContent = data.count;
                el.style.opacity = data.count > 0 ? '1' : '0';
            })
            .catch(() => {});
    }
    function initSearch() {
        const icon = document.getElementById('searchIcon');
        const input = document.getElementById('searchInput');
        if (!icon || !input) return;
        icon.addEventListener('click', function() {
            input.classList.toggle('active');
            if (input.classList.contains('active')) input.focus();
        });
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const q = input.value.trim();
                if (q) window.location.href = 'search.php?q=' + encodeURIComponent(q);
            }
        });
        document.addEventListener('click', function(e) {
            if (!icon.contains(e.target) && !input.contains(e.target)) input.classList.remove('active');
        });
        input.addEventListener('keydown', function(e) { if (e.key === 'Escape') input.classList.remove('active'); });
    }
</script>
</body>
</html>

