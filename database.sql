CREATE DATABASE IF NOT EXISTS kasirkita;
USE kasirkita;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'kasir') DEFAULT 'kasir',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT DEFAULT NULL,
    user_id INT,
    total DECIMAL(10,2) NOT NULL,
    cash DECIMAL(10,2) NOT NULL,
    change_amount DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    store_name VARCHAR(100) NOT NULL,
    store_address TEXT,
    store_phone VARCHAR(20),
    receipt_footer TEXT
);

INSERT INTO users (username, password, name, role) VALUES ('admin', md5('qwerty'), 'Administrator', 'admin');
INSERT INTO settings (store_name, store_address, store_phone, receipt_footer) VALUES ('KasirKita Cafe', 'Jl. Sudirman No. 123, Jakarta', '081234567890', 'Terima kasih atas kunjungan Anda!');
INSERT INTO categories (name) VALUES ('Kopi'), ('Non-Kopi'), ('Makanan Ringan'), ('Makanan Berat');
INSERT INTO products (category_id, name, price, image) VALUES 
(1, 'Espresso', 15000, NULL),
(1, 'Americano', 18000, NULL),
(1, 'Cappuccino', 22000, NULL),
(1, 'Caffe Latte', 24000, NULL),
(2, 'Matcha Latte', 25000, NULL),
(2, 'Chocolate Ice', 20000, NULL),
(3, 'Kentang Goreng', 15000, NULL),
(3, 'Roti Bakar Coklat', 18000, NULL);
INSERT INTO customers (name, phone) VALUES ('Umum', '-');
