-- ============================================================
-- KasirKita Complete Database Schema for TiDB Cloud (Starter)
-- ============================================================

CREATE DATABASE IF NOT EXISTS kasirkita;
USE kasirkita;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'kasir', 'kitchen') DEFAULT 'kasir',
    phone VARCHAR(25) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 100,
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

CREATE TABLE IF NOT EXISTS tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    status ENUM('kosong', 'terisi') DEFAULT 'kosong'
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT DEFAULT NULL,
    table_id INT DEFAULT NULL,
    user_id INT DEFAULT NULL,
    total DECIMAL(10,2) NOT NULL,
    cash DECIMAL(10,2) NOT NULL,
    change_amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(30) DEFAULT 'cash',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT DEFAULT NULL,
    product_id INT DEFAULT NULL,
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
    receipt_footer TEXT,
    printer_width VARCHAR(10) DEFAULT '58mm',
    print_method VARCHAR(20) DEFAULT 'browser',
    store_logo VARCHAR(255) DEFAULT NULL,
    ringtone_enabled TINYINT(1) DEFAULT 0,
    ringtone_source VARCHAR(255) DEFAULT 'https://actions.google.com/sounds/v1/alarms/dinner_bell_triangle.ogg'
);

CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expense_date DATE NOT NULL,
    title VARCHAR(255) NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    store_name VARCHAR(100) DEFAULT NULL,
    store_address TEXT DEFAULT NULL,
    store_phone VARCHAR(20) DEFAULT NULL,
    user_id INT DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message TEXT NOT NULL,
    type VARCHAR(20) DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS fcm_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    token VARCHAR(500) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS roasting_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    roast_date DATE NOT NULL,
    bean_name VARCHAR(150) NOT NULL,
    batch_no VARCHAR(50) DEFAULT NULL,
    green_weight DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    roasted_weight DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    weight_loss_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    roast_level VARCHAR(50) DEFAULT 'Medium',
    roaster_machine VARCHAR(100) DEFAULT 'Pratter Roaster',
    operator_name VARCHAR(100) DEFAULT 'Roaster Barista',
    duration_minutes INT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS roaster_status (
    id INT AUTO_INCREMENT PRIMARY KEY,
    machine_name VARCHAR(100) NOT NULL UNIQUE,
    status VARCHAR(20) DEFAULT 'disconnected',
    last_sync_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_ip VARCHAR(50) DEFAULT NULL,
    last_batch_no VARCHAR(50) DEFAULT NULL,
    last_bean VARCHAR(150) DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS php_sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    data MEDIUMTEXT NOT NULL,
    last_accessed INT UNSIGNED NOT NULL
);

-- ============================================================
-- Data Awal (Seed Default)
-- ============================================================

INSERT IGNORE INTO users (id, username, password, name, role) VALUES
(1, 'admin', md5('qwerty'), 'Administrator', 'admin');

INSERT IGNORE INTO settings (id, store_name, store_address, store_phone, receipt_footer, printer_width, print_method) VALUES
(1, 'KasirKita Cafe', 'Jl. Sudirman No. 123, Jakarta', '081234567890', 'Terima kasih atas kunjungan Anda!', '58mm', 'browser');

INSERT IGNORE INTO categories (id, name) VALUES
(1, 'Kopi'),
(2, 'Non-Kopi'),
(3, 'Makanan Ringan'),
(4, 'Makanan Berat');

INSERT IGNORE INTO products (id, category_id, name, price, stock, image) VALUES
(1, 1, 'Espresso', 15000.00, 100, NULL),
(2, 1, 'Americano', 18000.00, 100, NULL),
(3, 1, 'Cappuccino', 22000.00, 100, NULL),
(4, 1, 'Caffe Latte', 24000.00, 100, NULL),
(5, 2, 'Matcha Latte', 25000.00, 100, NULL),
(6, 2, 'Chocolate Ice', 20000.00, 100, NULL),
(7, 3, 'Kentang Goreng', 15000.00, 100, NULL),
(8, 3, 'Roti Bakar Coklat', 18000.00, 100, NULL);

INSERT IGNORE INTO customers (id, name, phone) VALUES
(1, 'Umum', '-');

INSERT IGNORE INTO tables (id, name, status) VALUES
(1, 'Meja 1', 'kosong'),
(2, 'Meja 2', 'kosong'),
(3, 'Meja 3', 'kosong'),
(4, 'Meja 4', 'kosong'),
(5, 'Takeaway', 'kosong');

INSERT IGNORE INTO roaster_status (machine_name, status) VALUES
('Pratter Roaster', 'disconnected'),
('SAS Roaster', 'disconnected'),
('ALBA Roaster', 'disconnected'),
('Mesin Roaster Utama', 'disconnected');
