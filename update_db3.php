<?php
require_once 'config.php';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        expense_date DATE NOT NULL,
        title VARCHAR(255) NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        store_name VARCHAR(100) NULL,
        store_address TEXT NULL,
        store_phone VARCHAR(20) NULL,
        photo VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    if(!is_dir('uploads/expenses')) {
        mkdir('uploads/expenses', 0777, true);
    }
    
    echo 'Expenses DB updated successfully.';
} catch(PDOException $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
