<?php
require_once 'config.php';
try {
    // Create tables table
    $pdo->exec("CREATE TABLE IF NOT EXISTS tables (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        status ENUM('kosong', 'terisi') DEFAULT 'kosong'
    )");

    // Add table_id to orders
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN table_id INT NULL AFTER customer_id");
        $pdo->exec("ALTER TABLE orders ADD FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE SET NULL");
    } catch (Exception $e) {} // ignore if exists

    // Insert dummy tables
    $check = $pdo->query("SELECT id FROM tables")->fetch();
    if (!$check) {
        $pdo->exec("INSERT INTO tables (name, status) VALUES ('Meja 1', 'kosong'), ('Meja 2', 'kosong'), ('Meja 3', 'kosong'), ('Meja 4', 'kosong'), ('Takeaway', 'kosong')");
    }

    echo 'Tables DB updated successfully.';
} catch(PDOException $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
