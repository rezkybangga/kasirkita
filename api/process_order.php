<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

try {
    $pdo->beginTransaction();

    $customer_name = trim($input['customer_name']);
    $customer_phone = trim($input['customer_phone']);
    
    if (empty($customer_name)) {
        $customer_name = "Pelanggan";
    }

    $customer_id = NULL;

    // Try to find existing customer by phone if provided
    if (!empty($customer_phone)) {
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE phone = ? LIMIT 1");
        $stmt->execute([$customer_phone]);
        $existing = $stmt->fetch();
        if ($existing) {
            $customer_id = $existing['id'];
        }
    }

    // Insert new customer if not found
    if (!$customer_id) {
        $stmt = $pdo->prepare("INSERT INTO customers (name, phone) VALUES (?, ?)");
        $stmt->execute([$customer_name, $customer_phone]);
        $customer_id = $pdo->lastInsertId();
    }

    $user_id = $_SESSION['user_id'];
    $payment_method = $input['payment_method'] ?? 'cash';
    $total = $input['total'];
    $cash = $input['cash'];
    $change_amount = $input['change'];
    $table_id = $input['table_id'] ?: NULL;

    // Insert Order
    $stmt = $pdo->prepare("INSERT INTO orders (customer_id, user_id, total, cash, change_amount, payment_method, table_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$customer_id, $user_id, $total, $cash, $change_amount, $payment_method, $table_id]);
    $order_id = $pdo->lastInsertId();

    // Insert Order Items and Deduct Stock
    $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmtStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
    foreach ($input['items'] as $item) {
        $stmtItem->execute([$order_id, $item['id'], $item['qty'], $item['price']]);
        $stmtStock->execute([$item['qty'], $item['id']]);
    }

    // Update table status
    if ($table_id) {
        $pdo->prepare("UPDATE tables SET status = 'terisi' WHERE id = ?")->execute([$table_id]);
    }

    $pdo->commit();

    // Log Activity to notifications table
    try {
        $msg_notif = "Pesanan baru #" . str_pad($order_id, 5, '0', STR_PAD_LEFT) . " senilai Rp " . number_format($total, 0, ',', '.') . " masuk ke Riwayat.";
        $pdo->prepare("INSERT INTO notifications (message, type) VALUES (?, 'success')")->execute([$msg_notif]);
    } catch(Exception $e) {}

    // Trigger Notification
    require_once 'fcm_helper.php';
    // We wrap it in try-catch so if FCM fails, the order still succeeds
    try {
        $store_name = $pdo->query("SELECT store_name FROM settings WHERE id = 1")->fetchColumn();
        $msg_body = "Pesanan #" . $order_id . " sebesar Rp " . number_format($total, 0, ',', '.') . " berhasil dicetak.";
        sendFCMNotification($pdo, "Struk Tercetak: $store_name", $msg_body, "/kasirkita/pos/receipt.php?id=" . $order_id);
    } catch (Exception $e) {
        error_log("FCM Error: " . $e->getMessage());
    }

    echo json_encode(['success' => true, 'order_id' => $order_id]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
