-- Create Database
CREATE DATABASE IF NOT EXISTS vision_lt;
USE vision_lt;

-- Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    parent_id INT DEFAULT NULL,
    status TINYINT(1) DEFAULT 1,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Products Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    sku VARCHAR(100) UNIQUE,
    name VARCHAR(255) NOT NULL,
    type VARCHAR(50) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) DEFAULT 0.00,
    quantity INT DEFAULT 0,
    status TINYINT(1) DEFAULT 1,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Product Images Table
CREATE TABLE IF NOT EXISTS product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    image_url VARCHAR(255) NOT NULL,
    is_cover TINYINT(1) DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Stamp Models Table (Specific product variants)
CREATE TABLE IF NOT EXISTS stamp_models (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    dimensions VARCHAR(100),
    max_lines INT,
    price DECIMAL(10, 2) DEFAULT 0.00,
    image_url VARCHAR(255)
);

-- T-Shirt Models Table (Specific product variants)
CREATE TABLE IF NOT EXISTS tshirt_models (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) DEFAULT 0.00,
    image_front_url VARCHAR(255),
    image_back_url VARCHAR(255)
);

-- Customers Table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255),
    phone VARCHAR(50),
    status TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Addresses Table
CREATE TABLE IF NOT EXISTS addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    type ENUM('shipping', 'billing') DEFAULT 'shipping',
    address_line1 VARCHAR(255),
    address_line2 VARCHAR(255),
    city VARCHAR(100),
    state VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- Orders Table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NULL,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'paid', 'shipped', 'completed', 'cancelled') DEFAULT 'pending',
    payment_status ENUM('unpaid', 'paid', 'refunded') DEFAULT 'unpaid',
    payment_method VARCHAR(50),
    courier_name VARCHAR(100),
    shipping_cost DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);

-- Order Items Table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    product_name VARCHAR(255),
    sku VARCHAR(100),
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    customization_data TEXT, -- JSON or serialized data for personalized items
    design_file VARCHAR(255),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- Couriers Table
CREATE TABLE IF NOT EXISTS couriers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    api_key VARCHAR(255),
    status TINYINT(1) DEFAULT 1
);

-- Employees Table
CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'employee') DEFAULT 'employee',
    status TINYINT(1) DEFAULT 1
);

-- Insert Initial Categories
INSERT INTO categories (name, description) VALUES 
('Stempel', 'modico Stempelsysteme'),
('Textilien', 'T-Shirts, Hoodies und mehr'),
('Druckprodukte', 'Klebefolien, Werbeartikel');

-- Insert Initial Products
INSERT INTO products (category_id, sku, name, type, description, image_url, price, quantity) VALUES 
(1, 'STP-001', 'Stempel', 'stempel', 'modico Stempelsystem - moderne Bürostempel, Taschenstempel & Zubehör.', 'assets/images/stempel.jpg', 19.90, 100),
(2, 'TSH-001', 'Textildruck', 'tshirt', 'Hochwertige T-Shirts von Malfini - personalisierbar mit Text und Logo.', 'assets/images/tshirt.jpg', 12.50, 200),
(3, 'KLB-001', 'Klebefolien', 'bags', 'Schriftzüge, Logos & Aufkleber für diverse Oberflächen.', 'assets/images/bags.jpg', 5.00, 500),
(3, 'WER-001', 'Werbeartikel', 'werbeartikels', 'Kugelschreiber, Feuerzeuge & weitere Werbeartikel.', 'assets/images/promo.jpg', 1.50, 1000);

-- Insert T-Shirt Models
INSERT INTO tshirt_models (name, description, price, image_front_url, image_back_url) VALUES 
('Basic 129', 'Classic T-shirt, 100 % cotton, Single Jersey.', 9.90, 'assets/images/basic_front.jpg', 'assets/images/basic_back.jpg'),
('VIPER 143', 'Men’s T-shirt, 100 % cotton, Single Jersey.', 12.50, 'assets/images/viper_front.jpg', 'assets/images/viper_back.jpg'),
('HEAVY NEW 137', 'Unisex T-shirt, 100 % cotton, Single Jersey.', 14.90, 'assets/images/heavy_front.jpg', 'assets/images/heavy_back.jpg');

-- Insert Stamp Models
INSERT INTO stamp_models (name, dimensions, max_lines, price) VALUES 
('modico 2', '37 x 11 mm', 3, 19.90),
('modico 3', '49 x 15 mm', 4, 24.50),
('modico 4', '57 x 20 mm', 5, 29.90),
('modico 5', '63 x 24 mm', 6, 34.00),
('modico 6', '63 x 33 mm', 7, 39.00),
('modico R45', 'Ø 42 mm', 6, 45.00);

-- Insert Initial Admin
INSERT INTO employees (name, email, password, role) VALUES 
('Admin', 'admin@printstudio.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'); -- password: password
