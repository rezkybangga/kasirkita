<?php
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS kasirkita");
    $pdo->exec("USE kasirkita");

    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        role ENUM('admin', 'kasir') DEFAULT 'kasir',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create categories table
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create products table
    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT,
        name VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        image VARCHAR(255) DEFAULT NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    )");

    // Create customers table
    $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) DEFAULT NULL,
        email VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create orders table
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT DEFAULT NULL,
        user_id INT,
        total DECIMAL(10,2) NOT NULL,
        cash DECIMAL(10,2) NOT NULL,
        change_amount DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    // Create order items table
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT,
        product_id INT,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
    )");

    // Create settings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        store_name VARCHAR(100) NOT NULL,
        store_address TEXT,
        store_phone VARCHAR(20),
        receipt_footer TEXT
    )");

    // Insert Default Admin (qwerty = d8578edf8458ce06fbc5bb76a58c5ca4)
    $checkAdmin = $pdo->query("SELECT id FROM users WHERE username = 'admin'")->fetch();
    if (!$checkAdmin) {
        $pdo->exec("INSERT INTO users (username, password, name, role) VALUES ('admin', md5('qwerty'), 'Administrator', 'admin')");
    }

    // Insert Default Settings
    $checkSettings = $pdo->query("SELECT id FROM settings")->fetch();
    if (!$checkSettings) {
        $pdo->exec("INSERT INTO settings (store_name, store_address, store_phone, receipt_footer) VALUES ('KasirKita Cafe', 'Jl. Sudirman No. 123, Jakarta', '081234567890', 'Terima kasih atas kunjungan Anda!')");
    }

    // Insert Dummy Categories
    $checkCat = $pdo->query("SELECT id FROM categories")->fetch();
    if (!$checkCat) {
        $pdo->exec("INSERT INTO categories (name) VALUES ('Kopi'), ('Non-Kopi'), ('Makanan Ringan'), ('Makanan Berat')");
        // Get category IDs
        $kopiId = $pdo->query("SELECT id FROM categories WHERE name = 'Kopi'")->fetchColumn();
        $nonKopiId = $pdo->query("SELECT id FROM categories WHERE name = 'Non-Kopi'")->fetchColumn();
        $makananRinganId = $pdo->query("SELECT id FROM categories WHERE name = 'Makanan Ringan'")->fetchColumn();
        
        // Insert Dummy Products
        $pdo->exec("INSERT INTO products (category_id, name, price, image) VALUES 
            ($kopiId, 'Espresso', 15000, NULL),
            ($kopiId, 'Americano', 18000, NULL),
            ($kopiId, 'Cappuccino', 22000, NULL),
            ($kopiId, 'Caffe Latte', 24000, NULL),
            ($nonKopiId, 'Matcha Latte', 25000, NULL),
            ($nonKopiId, 'Chocolate Ice', 20000, NULL),
            ($makananRinganId, 'Kentang Goreng', 15000, NULL),
            ($makananRinganId, 'Roti Bakar Coklat', 18000, NULL)
        ");
    }

    // Insert Dummy Customer
    $checkCust = $pdo->query("SELECT id FROM customers")->fetch();
    if (!$checkCust) {
        $pdo->exec("INSERT INTO customers (name, phone) VALUES ('Umum', '-')");
    }

    echo 'Database setup successfully!';
} catch(PDOException $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
