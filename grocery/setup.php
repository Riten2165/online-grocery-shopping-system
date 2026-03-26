<?php
// Run this file ONCE to set up database and admin user
// Admin: admin@grocery.com / admin123

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS grocery_shop");
    $pdo->exec("USE grocery_shop");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            name VARCHAR(100) NOT NULL,
            role ENUM('user', 'admin') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            price DECIMAL(10, 2) NOT NULL,
            image_url VARCHAR(500) DEFAULT 'assets/placeholder.svg',
            category VARCHAR(100) DEFAULT 'General',
            stock INT DEFAULT 100,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            subtotal DECIMAL(10, 2) NOT NULL,
            gst_rate DECIMAL(5, 2) DEFAULT 18.00,
            gst_amount DECIMAL(10, 2) NOT NULL,
            total DECIMAL(10, 2) NOT NULL,
            payment_method VARCHAR(50) DEFAULT 'COD',
            phone VARCHAR(20) DEFAULT NULL,
            address_line1 VARCHAR(255) DEFAULT NULL,
            address_line2 VARCHAR(255) DEFAULT NULL,
            city VARCHAR(100) DEFAULT NULL,
            state VARCHAR(100) DEFAULT NULL,
            pincode VARCHAR(20) DEFAULT NULL,
            discount_code VARCHAR(50) DEFAULT NULL,
            discount_amount DECIMAL(10, 2) DEFAULT 0,
            delivery_name VARCHAR(100) DEFAULT NULL,
            delivery_eta_minutes INT DEFAULT 30,
            delivery_status VARCHAR(50) DEFAULT 'preparing',
            status VARCHAR(50) DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            price DECIMAL(10, 2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        )
    ");

    // Backward-compatible migration if orders table existed earlier without new columns
    $alterStatements = [
        "ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) DEFAULT 'COD'",
        "ALTER TABLE orders ADD COLUMN phone VARCHAR(20) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN address_line1 VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN address_line2 VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN city VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN state VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN pincode VARCHAR(20) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN discount_code VARCHAR(50) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN discount_amount DECIMAL(10, 2) DEFAULT 0",
        "ALTER TABLE orders ADD COLUMN delivery_name VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN delivery_eta_minutes INT DEFAULT 30",
        "ALTER TABLE orders ADD COLUMN delivery_status VARCHAR(50) DEFAULT 'preparing'",
    ];
    foreach ($alterStatements as $sql) {
        try { $pdo->exec($sql); } catch (Exception $e) { /* ignore duplicates */ }
    }
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'");
    if ($stmt->fetchColumn() == 0) {
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (email, password, name, role) VALUES (?, ?, 'Admin', 'admin')")
            ->execute(['admin@grocery.com', $hash]);
    }
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("
            INSERT INTO products (name, description, price, category, image_url) VALUES
            ('Organic Tomatoes', 'Fresh farm tomatoes, 1kg pack', 89.00, 'Vegetables', 'assets/placeholder.svg'),
            ('Premium Basmati Rice', 'Aged basmati rice, 5kg bag', 450.00, 'Grains', 'assets/placeholder.svg'),
            ('Fresh Milk', 'Full cream milk, 1L', 55.00, 'Dairy', 'assets/placeholder.svg'),
            ('Extra Virgin Olive Oil', 'Cold pressed, 500ml', 320.00, 'Oils', 'assets/placeholder.svg'),
            ('Honey Jar', 'Pure natural honey, 500g', 280.00, 'Condiments', 'assets/placeholder.svg'),
            ('Whole Wheat Bread', 'Fresh baked, 400g loaf', 45.00, 'Bakery', 'assets/placeholder.svg'),
            ('Free Range Eggs', 'Farm fresh, 12 pieces', 95.00, 'Dairy', 'assets/placeholder.svg'),
            ('Almonds', 'Premium California almonds, 200g', 180.00, 'Nuts', 'assets/placeholder.svg'),
            ('Greek Yogurt', 'High protein, 400g', 120.00, 'Dairy', 'assets/placeholder.svg'),
            ('Quinoa', 'Organic white quinoa, 500g', 350.00, 'Grains', 'assets/placeholder.svg'),
            ('Bananas', 'Sweet ripe bananas, 1 dozen', 60.00, 'Fruits', 'assets/placeholder.svg'),
            ('Apples', 'Kashmiri red apples, 1kg', 140.00, 'Fruits', 'assets/placeholder.svg'),
            ('Potatoes', 'Clean sorted potatoes, 2kg', 70.00, 'Vegetables', 'assets/placeholder.svg'),
            ('Onions', 'Pink onions, 1kg', 55.00, 'Vegetables', 'assets/placeholder.svg'),
            ('Paneer', 'Soft malai paneer, 200g', 90.00, 'Dairy', 'assets/placeholder.svg'),
            ('Cold Drink Pack', 'Assorted soft drinks, 6 cans', 220.00, 'Beverages', 'assets/placeholder.svg'),
            ('Masala Mix', 'Indian spice combo pack', 199.00, 'Condiments', 'assets/placeholder.svg'),
            ('Cookies Family Pack', 'Chocolate chip cookies, 500g', 160.00, 'Snacks', 'assets/placeholder.svg'),
            ('Ice Cream Tub', 'Vanilla ice cream, 1L', 210.00, 'Frozen', 'assets/placeholder.svg'),
            ('Atta (Wheat Flour)', 'Whole wheat atta, 10kg', 480.00, 'Grains', 'assets/placeholder.svg')
        ");
    }
    
    echo "<h1>Setup Complete!</h1>";
    echo "<p>Admin login: admin@grocery.com / admin123</p>";
    echo "<p><a href='index.php'>Go to Shop</a> | <a href='products.php'>Browse Products</a> | <a href='admin.php'>Admin Panel</a></p>";
    
} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
