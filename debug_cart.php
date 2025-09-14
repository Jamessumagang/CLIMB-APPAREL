<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart Debug - JHMZ</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .debug-section { margin: 20px 0; padding: 15px; border: 1px solid #ccc; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        button { padding: 10px 15px; margin: 5px; cursor: pointer; }
        pre { background: #f5f5f5; padding: 10px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Cart Debug Page</h1>
    
    <div class="debug-section">
        <h2>Test Cart Functionality</h2>
        <button onclick="testAddToCart()">Test Add to Cart</button>
        <button onclick="testGetCartCount()">Test Get Cart Count</button>
        <button onclick="clearCart()">Clear Cart</button>
        <button onclick="viewCart()">View Cart Page</button>
    </div>
    
    <div class="debug-section">
        <h2>Console Output</h2>
        <div id="console-output"></div>
    </div>
    
    <div class="debug-section">
        <h2>Session Data</h2>
        <div id="session-data"></div>
    </div>

    <script>
        function log(message, type = 'info') {
            const output = document.getElementById('console-output');
            const div = document.createElement('div');
            div.className = type;
            div.innerHTML = `[${new Date().toLocaleTimeString()}] ${message}`;
            output.appendChild(div);
            console.log(message);
        }
        
        function testAddToCart() {
            log('Testing add to cart...', 'info');
            
            const cartItem = {
                id: 1,
                name: 'Test Product',
                price: 699.00,
                size: 'M',
                quantity: 1
            };
            
            fetch('add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(cartItem)
            })
            .then(response => {
                log(`Response status: ${response.status}`, 'info');
                return response.json();
            })
            .then(data => {
                log(`Add to cart result: ${JSON.stringify(data)}`, data.success ? 'success' : 'error');
            })
            .catch(error => {
                log(`Error: ${error.message}`, 'error');
            });
        }
        
        function testGetCartCount() {
            log('Testing get cart count...', 'info');
            
            fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                log(`Cart count: ${JSON.stringify(data)}`, 'success');
            })
            .catch(error => {
                log(`Error: ${error.message}`, 'error');
            });
        }
        
        function clearCart() {
            log('Clearing cart...', 'info');
            
            fetch('update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ action: 'clear' })
            })
            .then(response => response.json())
            .then(data => {
                log(`Clear cart result: ${JSON.stringify(data)}`, data.success ? 'success' : 'error');
            })
            .catch(error => {
                log(`Error: ${error.message}`, 'error');
            });
        }
        
        function viewCart() {
            window.open('cart.php', '_blank');
        }
        
        // Load session data
        function loadSessionData() {
            fetch('test_cart.php')
            .then(response => response.text())
            .then(html => {
                document.getElementById('session-data').innerHTML = html;
            })
            .catch(error => {
                log(`Error loading session data: ${error.message}`, 'error');
            });
        }
        
        // Load session data on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadSessionData();
            log('Debug page loaded', 'success');
        });
    </script>
</body>
</html>
