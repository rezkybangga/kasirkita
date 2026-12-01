<?php
require_once 'config.php';
try {
    // Check if karyawan exists
    $stmt = $pdo->query("SELECT id FROM users WHERE username = 'karyawan'");
    if (!$stmt->fetch()) {
        $pdo->exec("INSERT INTO users (username, password, name, role) VALUES ('karyawan', md5('12345'), 'Kasir Cafe', 'kasir')");
        echo 'Akun karyawan berhasil ditambahkan.';
    } else {
        echo 'Akun karyawan sudah ada.';
    }
} catch(PDOException $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
