-- Grocery Online Shopping Database Schema
CREATE DATABASE IF NOT EXISTS grocery_shop;
USE grocery_shop;

-- Users table (customers and admins)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    image_url VARCHAR(500) DEFAULT 'assets/placeholder.jpg',
    category VARCHAR(100) DEFAULT 'General',
    stock INT DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders table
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
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Note:
-- Use setup.php to create the default admin:
-- admin@grocery.com / admin123

-- Insert sample products
INSERT INTO products (name, description, price, category, image_url) VALUES
('Organic Tomatoes', 'Fresh farm tomatoes, 1kg pack', 89.00, 'Vegetables', 'https://images.pexels.com/photos/143133/pexels-photo-143133.jpeg'),
('Premium Basmati Rice', 'Aged basmati rice, 5kg bag', 450.00, 'Grains', 'https://images.pexels.com/photos/4110251/pexels-photo-4110251.jpeg'),
('Fresh Milk', 'Full cream milk, 1L', 55.00, 'Dairy', 'https://images.pexels.com/photos/4110236/pexels-photo-4110236.jpeg'),
('Extra Virgin Olive Oil', 'Cold pressed, 500ml', 320.00, 'Oils', 'https://images.pexels.com/photos/1437861/pexels-photo-1437861.jpeg'),
('Honey Jar', 'Pure natural honey, 500g', 280.00, 'Condiments', 'https://images.pexels.com/photos/208006/pexels-photo-208006.jpeg'),
('Whole Wheat Bread', 'Fresh baked, 400g loaf', 45.00, 'Bakery', 'https://images.pexels.com/photos/2434/bread-food-healthy-breakfast.jpg'),
('Free Range Eggs', 'Farm fresh, 12 pieces', 95.00, 'Dairy', 'https://images.pexels.com/photos/162712/egg-eggs-cooking-ingredients-162712.jpeg'),
('Almonds', 'Premium California almonds, 200g', 180.00, 'Nuts', 'https://images.pexels.com/photos/161574/almond-nuts-almonds-brown-161574.jpeg'),
('Greek Yogurt', 'High protein, 400g', 120.00, 'Dairy', 'https://images.pexels.com/photos/1352278/pexels-photo-1352278.jpeg'),
('Quinoa', 'Organic white quinoa, 500g', 350.00, 'Grains', 'https://images.pexels.com/photos/1213710/pexels-photo-1213710.jpeg'),
('Bananas', 'Sweet ripe bananas, 1 dozen', 60.00, 'Fruits', 'https://images.pexels.com/photos/208450/pexels-photo-208450.jpeg'),
('Apples', 'Kashmiri red apples, 1kg', 140.00, 'Fruits', 'https://images.pexels.com/photos/102104/pexels-photo-102104.jpeg'),
('Potatoes', 'Clean sorted potatoes, 2kg', 70.00, 'Vegetables', 'https://images.pexels.com/photos/162763/potatoes-vegetables-raw-veggie-162763.jpeg'),
('Onions', 'Pink onions, 1kg', 55.00, 'Vegetables', 'https://images.pexels.com/photos/65174/pexels-photo-65174.jpeg'),
('Paneer', 'Soft malai paneer, 200g', 90.00, 'Dairy', 'https://images.pexels.com/photos/1437267/pexels-photo-1437267.jpeg'),
('Cold Drink Pack', 'Assorted soft drinks, 6 cans', 220.00, 'Beverages', 'https://images.pexels.com/photos/3021392/pexels-photo-3021392.jpeg'),
('Masala Mix', 'Indian spice combo pack', 199.00, 'Condiments', 'https://images.pexels.com/photos/678414/pexels-photo-678414.jpeg'),
('Cookies Family Pack', 'Chocolate chip cookies, 500g', 160.00, 'Snacks', 'https://images.pexels.com/photos/230325/pexels-photo-230325.jpeg'),
('Ice Cream Tub', 'Vanilla ice cream, 1L', 210.00, 'Frozen', 'https://images.pexels.com/photos/1352292/pexels-photo-1352292.jpeg'),
('Atta (Wheat Flour)', 'Whole wheat atta, 10kg', 480.00, 'Grains', 'https://images.pexels.com/photos/4198025/pexels-photo-4198025.jpeg');
