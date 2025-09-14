<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - JHMZ</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #fff;
            overflow: hidden;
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
            position: relative;
        }

        .nav-link:hover {
            transform: scale(1.1);
            color: #666;
        }

        .nav-link:active {
            transform: scale(0.95);
            transition: transform 0.1s ease;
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
            transition: all 0.3s ease;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .logo:active {
            transform: scale(0.95);
            transition: transform 0.1s ease;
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
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-icon:hover { transform: scale(1.2); opacity: 0.8; }

        .nav-icon:active { animation: none; transition: transform 0.1s ease; }
        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #000;
            color: #fff;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .nav-icon.profile-icon {
            color: #000;
        }

        .nav-icon.cart-icon {
            color: #000;
        }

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

        .search-container .nav-icon {
            display: inline-block;
            vertical-align: middle;
        }

        #voiceIcon { margin-left: 0; }
        #voiceIcon {
            display: none;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
            cursor: pointer;
            transition: color 0.2s ease;
        }
        #voiceIcon:hover { transform: translateY(-50%) !important; }
        #voiceIcon:active { transform: translateY(-50%) !important; animation: none !important; }
        #voiceIcon { animation: none !important; }

        .search-input.active {
            width: 200px;
            padding: 8px 40px 8px 12px;
            border: 1px solid #000;
            background: #fff;
            opacity: 1;
            pointer-events: auto;
        }

        .search-input:focus {
            outline: none;
            border-color: #333;
        }

        .main-content {
            margin-top: 100px;
            padding: 60px 20px;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
            text-align: center;
        }

        .contact-title {
            font-size: 3rem;
            font-weight: bold;
            color: #000;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .contact-subtitle {
            font-size: 1.2rem;
            color: #666;
            margin-bottom: 60px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.5;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            margin-bottom: 40px;
        }

        .contact-card {
            background: #f8f9fa;
            padding: 40px 30px;
            border-radius: 12px;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .contact-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-color: #000;
            text-decoration: none;
            color: inherit;
        }

        .contact-card-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #000;
            border-radius: 50%;
            color: #fff;
        }

        .contact-card-icon svg {
            width: 30px;
            height: 30px;
        }

        .contact-card-title {
            font-size: 18px;
            font-weight: 600;
            color: #000;
            margin-bottom: 10px;
        }

        .contact-card-description {
            font-size: 14px;
            color: #666;
            margin-bottom: 8px;
        }

        .contact-card-link {
            font-size: 14px;
            color: #000;
            font-weight: 500;
            text-decoration: none;
        }

        .contact-card-link:hover {
            text-decoration: underline;
        }

        .email-section {
            margin-top: 40px;
            padding: 30px;
            background: #f8f9fa;
            border-radius: 12px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .email-text {
            font-size: 16px;
            color: #000;
            font-weight: 500;
        }

        .email-link {
            color: #000;
            text-decoration: none;
            font-weight: 600;
        }

        .email-link:hover {
            text-decoration: underline;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .contact-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
        }
        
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
            
            .main-content {
                padding: 40px 15px;
            }
            
            .contact-title {
                font-size: 2rem;
            }
            
            .contact-subtitle {
                font-size: 1rem;
                margin-bottom: 40px;
            }
            
            .contact-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            
            .contact-card {
                padding: 25px 15px;
            }
        }
        
        @media (max-width: 480px) {
            .contact-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .contact-card {
                padding: 20px 15px;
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
                <a href="contact.php" class="nav-link active">CONTACT US</a>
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
                    <a href="my_orders.php" title="My Orders">
                        <svg class="nav-icon profile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </a>
                    <a href="logout.php" style="color: #000; text-decoration: none; font-size: 14px; font-weight: 600; padding: 8px 16px; border: 1px solid #000; border-radius: 4px; transition: all 0.3s ease;">
                        Logout
                    </a>
                <?php else: ?>
                    <a href="login.php">
                        <svg class="nav-icon profile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </a>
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
        <h1 class="contact-title">Reach Us for Any Concerns.</h1>
        <p class="contact-subtitle">Reach us on your preferred platform—fast replies during business hours.</p>
        
        <div class="contact-grid">
            <a href="https://www.facebook.com/profile.php?id=61555914264882" class="contact-card" target="_blank">
                <div class="contact-card-icon">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                </div>
                <h3 class="contact-card-title">CLIMB APPAREL Official Page</h3>
                <p class="contact-card-description">Message us on Facebook</p>
                <span class="contact-card-link">Visit Facebook Page</span>
            </a>
            
            <a href="https://www.instagram.com/its_jahmazeee11/" class="contact-card" target="_blank">
                <div class="contact-card-icon">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                    </svg>
                </div>
                <h3 class="contact-card-title">CLIMB APPAREL Official Page</h3>
                <p class="contact-card-description">DM us on Instagram</p>
                <span class="contact-card-link">Visit Instagram Page</span>
            </a>
            
            <a href="tel:+639927904755" class="contact-card">
                <div class="contact-card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                    </svg>
                </div>
                <h3 class="contact-card-title">Call Us Directly</h3>
                <p class="contact-card-description">+63 9927904755</p>
                <span class="contact-card-link">Call Now</span>
            </a>
            
            <a href="https://www.tiktok.com/@its_jahmazeee11" class="contact-card" target="_blank">
                <div class="contact-card-icon">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/>
                    </svg>
                </div>
                <h3 class="contact-card-title">CLIMB APPAREL Official Page</h3>
                <p class="contact-card-description">@its_jahmazeee11</p>
                <span class="contact-card-link">Follow on TikTok</span>
            </a>
        </div>
        
        <div class="email-section">
            <p class="email-text">Prefer email? Reach us at <a href="mailto:@climbapparel.gmailcom" class="email-link">@CLIMBAPPAREL.gmailcom</a></p>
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
                        // swap icons: show voice, hide search
                        const v = document.getElementById('voiceIcon');
                        if (v) v.style.display = 'inline-block';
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
                    const v = document.getElementById('voiceIcon');
                    const clickedInsideVoice = v && v.contains(e.target);
                    if (!searchIcon.contains(e.target) && !searchInput.contains(e.target) && !clickedInsideVoice) {
                        searchInput.classList.remove('active');
                        // swap back icons
                        if (v) v.style.display = 'none';
                        searchIcon.style.display = '';
                    }
                });

                // Close search input on Escape key
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        searchInput.classList.remove('active');
                        searchInput.blur();
                        // swap back icons
                        const v = document.getElementById('voiceIcon');
                        if (v) v.style.display = 'none';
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

                    let listening = false;

                    const setListeningUI = (on) => {
                        listening = on;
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
                        try { recognition.start(); setListeningUI(true); } catch (e) { /* already started */ }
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

                    recognition.addEventListener('error', () => {
                        setListeningUI(false);
                    });
                } else {
                    // If speech not supported, hide the icon
                    voiceIcon.style.display = 'none';
                }
            }
        }
    </script>
</body>
</html>
