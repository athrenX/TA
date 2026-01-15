-- Vulnerable E-commerce Database Setup
-- Database untuk website e-commerce rentan (mirip Hakazon)
-- Untuk kebutuhan Tugas Akhir (TA)

CREATE DATABASE IF NOT EXISTS vulnerable_shop;
USE vulnerable_shop;

-- Tabel categories (kategori produk)
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel products (produk)
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    category_id INT,
    image VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Tabel users (pengguna)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    postal_code VARCHAR(10),
    role ENUM('user', 'admin') DEFAULT 'user',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel cart (keranjang belanja)
CREATE TABLE cart (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    product_id INT,
    quantity INT DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Tabel orders (pesanan)
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    order_number VARCHAR(20) UNIQUE,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    payment_method VARCHAR(50),
    shipping_address TEXT,
    billing_address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabel order_items (detail item pesanan)
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT,
    product_id INT,
    product_name VARCHAR(255),
    product_price DECIMAL(10,2),
    quantity INT,
    subtotal DECIMAL(10,2),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Tabel admin_logs (log aktivitas admin)
CREATE TABLE admin_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT,
    action VARCHAR(255),
    target_table VARCHAR(50),
    target_id INT,
    old_values TEXT,
    new_values TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id)
);

-- Tabel sessions (untuk mengelola sesi)
CREATE TABLE sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT,
    data TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert data sample categories
INSERT INTO categories (name, description) VALUES
('Electronics', 'Electronic devices and gadgets'),
('Clothing', 'Fashion and clothing items'),
('Books', 'Books and educational materials'),
('Home & Garden', 'Home improvement and garden supplies'),
('Sports', 'Sports equipment and accessories'),
('Toys', 'Toys and games for all ages');

-- Insert data sample products
INSERT INTO products (name, description, price, stock, category_id, image) VALUES
('Smartphone XYZ', 'Latest smartphone with advanced features', 599.99, 50, 1, 'smartphone.jpg'),
('Laptop ABC', 'High-performance laptop for work and gaming', 899.99, 30, 1, 'laptop.jpg'),
('Wireless Headphones', 'Premium quality wireless headphones', 149.99, 100, 1, 'headphones.jpg'),
('T-Shirt Cotton', 'Comfortable cotton t-shirt', 19.99, 200, 2, 'tshirt.jpg'),
('Jeans Premium', 'Premium quality denim jeans', 79.99, 75, 2, 'jeans.jpg'),
('Programming Book', 'Learn programming with this comprehensive guide', 49.99, 150, 3, 'book.jpg'),
('Coffee Maker', 'Automatic coffee maker for your kitchen', 129.99, 25, 4, 'coffee_maker.jpg'),
('Garden Tools Set', 'Complete set of garden tools', 89.99, 40, 4, 'garden_tools.jpg'),
('Tennis Racket', 'Professional tennis racket', 159.99, 20, 5, 'tennis_racket.jpg'),
('Board Game Fun', 'Entertaining board game for family', 29.99, 80, 6, 'board_game.jpg');

-- Insert admin user (password: admin123)
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@vulnerableshop.com', 'admin123', 'System Administrator', 'admin');

-- Insert sample regular users (password: user123)
INSERT INTO users (username, email, password, full_name, phone, address, city) VALUES
('john_doe', 'john@email.com', 'user123', 'John Doe', '+1234567890', '123 Main St', 'New York'),
('jane_smith', 'jane@email.com', 'user123', 'Jane Smith', '+0987654321', '456 Oak Ave', 'Los Angeles'),
('bob_wilson', 'bob@email.com', 'user123', 'Bob Wilson', '+1122334455', '789 Pine Rd', 'Chicago');

-- Create indexes for better performance (optional)
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_status ON products(status);
CREATE INDEX idx_cart_user ON cart(user_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_order_items_order ON order_items(order_id);

-- Grant permissions (adjust as needed for your environment)
-- GRANT ALL PRIVILEGES ON vulnerable_shop.* TO 'shop_user'@'localhost' IDENTIFIED BY 'shop_password';
-- FLUSH PRIVILEGES;

-- Display success message
SELECT 'Database setup completed successfully!' as message;
SELECT COUNT(*) as total_categories FROM categories;
SELECT COUNT(*) as total_products FROM products;
SELECT COUNT(*) as total_users FROM users;
