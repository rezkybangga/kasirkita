<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['expense_date'] ?? date('Y-m-d');
    $title = $_POST['title'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    $store_name = $_POST['store_name'] ?? '';
    $store_address = $_POST['store_address'] ?? '';
    $store_phone = $_POST['store_phone'] ?? '';
    $user_id = $_SESSION['user_id'];
    
    if (empty($title) || empty($amount)) {
        echo json_encode(['success' => false, 'message' => 'Kolom Keterangan dan Biaya wajib diisi']);
        exit;
    }

    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $photo = time() . '_' . basename($_FILES['photo']['name']);
        move_uploaded_file($_FILES['photo']['tmp_name'], '../uploads/expenses/' . $photo);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO expenses (expense_date, title, amount, store_name, store_address, store_phone, user_id, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$date, $title, $amount, $store_name, $store_address, $store_phone, $user_id, $photo]);
        
        echo json_encode(['success' => true, 'message' => 'Pengeluaran berhasil dicatat']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
}
