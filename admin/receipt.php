<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}
require_once '../config.php';

if (!isset($_GET['id'])) {
    die("ID Pesanan tidak valid");
}

$order_id = $_GET['id'];

// Get Order Data
$stmt = $pdo->prepare("SELECT o.*, c.name as customer_name, c.phone as customer_phone, u.name as kasir_name, t.name as table_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.id LEFT JOIN users u ON o.user_id = u.id LEFT JOIN tables t ON o.table_id = t.id WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    die("Pesanan tidak ditemukan");
}

// Get Order Items
$stmtItems = $pdo->prepare("SELECT oi.*, p.name FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$stmtItems->execute([$order_id]);
$items = $stmtItems->fetchAll();

// Get Settings
$setting = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch();
$printer_width = $setting['printer_width'] ?? '58mm';
$print_method = $setting['print_method'] ?? 'browser';

$payment_labels = [
    'cash' => 'TUNAI',
    'qris' => 'QRIS',
    'transfer' => 'TRANSFER BANK'
];
$payment_method_label = $payment_labels[$order['payment_method']] ?? 'TUNAI';

// Construct RawBT Text
$rawText = "";
if (!empty($setting['store_logo'])) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $image_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . '/uploads/settings/' . $setting['store_logo'];
    $rawText .= "<image>" . $image_url . "</image>\n";
}
$rawText .= "[C]<b>" . $setting['store_name'] . "</b>\n";
$rawText .= "[C]" . str_replace(["\r\n", "\r", "\n"], " ", $setting['store_address']) . "\n";
$rawText .= "[C]Telp: " . $setting['store_phone'] . "\n";
$rawText .= str_repeat("-", 32) . "\n";
$rawText .= "No: #" . $order['id'] . "   " . date('d/m/y H:i', strtotime($order['created_at'])) . "\n";
$rawText .= "Kasir: " . $order['kasir_name'] . "\n";
$rawText .= "Plg  : " . ($order['customer_name'] ?: 'Umum') . "\n";
if($order['table_name']) {
    $rawText .= "Meja : " . $order['table_name'] . "\n";
}
$rawText .= str_repeat("-", 32) . "\n";

foreach($items as $item) {
    $rawText .= $item['name'] . "\n";
    $qty_price = $item['quantity'] . "x " . number_format($item['price'], 0, ',', '.');
    $subtotal = number_format($item['price'] * $item['quantity'], 0, ',', '.');
    
    // Pad right for subtotal
    $space_len = 32 - strlen($qty_price) - strlen($subtotal);
    if($space_len < 1) $space_len = 1;
    $rawText .= $qty_price . str_repeat(" ", $space_len) . $subtotal . "\n";
}

$rawText .= str_repeat("-", 32) . "\n";
$total_str = "Total Tagihan";
$total_val = "Rp " . number_format($order['total'], 0, ',', '.');
$rawText .= $total_str . str_repeat(" ", 32 - strlen($total_str) - strlen($total_val)) . $total_val . "\n";

$pay_str = "Metode Bayar";
$rawText .= $pay_str . str_repeat(" ", 32 - strlen($pay_str) - strlen($payment_method_label)) . $payment_method_label . "\n";

if($order['payment_method'] === 'cash') {
    $c_str = "Tunai";
    $c_val = "Rp " . number_format($order['cash'], 0, ',', '.');
    $rawText .= $c_str . str_repeat(" ", 32 - strlen($c_str) - strlen($c_val)) . $c_val . "\n";
    
    $k_str = "Kembali";
    $k_val = "Rp " . number_format($order['change_amount'], 0, ',', '.');
    $rawText .= $k_str . str_repeat(" ", 32 - strlen($k_str) - strlen($k_val)) . $k_val . "\n";
} else {
    $t_str = "Total Dibayar";
    $rawText .= $t_str . str_repeat(" ", 32 - strlen($t_str) - strlen($total_val)) . $total_val . "\n";
}

$rawText .= str_repeat("-", 32) . "\n";
$rawText .= "[C]" . str_replace(["\r\n", "\r", "\n"], " ", $setting['receipt_footer']) . "\n";
$rawText .= "\n\n";

// Base64 encode for RawBT
$rawBase64 = base64_encode($rawText);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk #<?php echo $order['id']; ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; font-size: 12px; color: #000; margin: 0; padding: 0; background: #eee; display: flex; flex-direction: column; align-items: center; }
        .receipt-container { background: #fff; width: <?php echo $printer_width; ?>; margin: 20px auto; padding: 10px; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .divider { border-bottom: 1px dashed #000; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }
        .store-name { font-size: 16px; font-weight: bold; margin-bottom: 2px; }
        .store-address { font-size: 10px; margin-bottom: 2px; }
        .info-row { display: flex; justify-content: space-between; font-size: 10px; margin-bottom: 2px; }
        .actions { margin: 20px 0; display: flex; gap: 10px; }
        .btn { padding: 10px 20px; text-decoration: none; border-radius: 5px; font-family: sans-serif; font-weight: bold; cursor: pointer; border: none; }
        .btn-print { background: #3b82f6; color: white; }
        .btn-rawbt { background: #10b981; color: white; }
        .btn-back { background: #6b7280; color: white; }
        @media print {
            body { background: #fff; display: block; margin: 0; padding: 0; }
            .receipt-container { width: <?php echo $printer_width; ?>; margin: 0; padding: 0; box-shadow: none; }
            .actions { display: none; }
            @page { margin: 0; }
        }
    </style>
</head>
<body>

    <div class="actions">
        <a href="history.php" class="btn btn-back">Kembali</a>
        <?php if ($print_method === 'rawbt'): ?>
            <a href="intent:base64,<?php echo $rawBase64; ?>#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;" class="btn btn-rawbt">Cetak RawBT</a>
        <?php else: ?>
            <button onclick="window.print()" class="btn btn-print">Cetak Struk</button>
        <?php endif; ?>
    </div>

    <div class="receipt-container" id="receipt">
        <div class="text-center">
            <?php if(!empty($setting['store_logo'])): ?>
            <div style="margin-bottom: 5px;">
                <img src="../uploads/settings/<?php echo htmlspecialchars($setting['store_logo']); ?>" style="max-width: 60%; max-height: 80px; object-fit: contain; filter: grayscale(100%);">
            </div>
            <?php endif; ?>
            <div class="store-name"><?php echo htmlspecialchars($setting['store_name']); ?></div>
            <div class="store-address"><?php echo nl2br(htmlspecialchars($setting['store_address'])); ?></div>
            <div class="store-address">Telp: <?php echo htmlspecialchars($setting['store_phone']); ?></div>
        </div>
        
        <div class="divider"></div>
        
        <div class="info-row">
            <span>No: #<?php echo $order['id']; ?></span>
            <span><?php echo date('d/m/y H:i', strtotime($order['created_at'])); ?></span>
        </div>
        <div class="info-row">
            <span>Kasir: <?php echo $order['kasir_name']; ?></span>
            <span>Plg: <?php echo $order['customer_name'] ?: 'Umum'; ?></span>
        </div>
        <?php if($order['table_name']): ?>
        <div class="info-row">
            <span>Meja: <span class="bold"><?php echo $order['table_name']; ?></span></span>
        </div>
        <?php endif; ?>
        
        <div class="divider"></div>
        
        <table>
            <?php foreach($items as $item): ?>
            <tr>
                <td colspan="3" class="text-left"><?php echo htmlspecialchars($item['name']); ?></td>
            </tr>
            <tr>
                <td class="text-left" style="width: 25%;"><?php echo $item['quantity']; ?>x</td>
                <td class="text-left" style="width: 35%;"><?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                <td class="text-right" style="width: 40%;"><?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        
        <div class="divider"></div>
        
        <table>
            <tr>
                <td class="bold">Total Tagihan</td>
                <td class="bold text-right">Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td>Metode Bayar</td>
                <td class="text-right"><?php echo $payment_method_label; ?></td>
            </tr>
            <?php if($order['payment_method'] === 'cash'): ?>
            <tr>
                <td>Tunai</td>
                <td class="text-right">Rp <?php echo number_format($order['cash'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td>Kembali</td>
                <td class="text-right">Rp <?php echo number_format($order['change_amount'], 0, ',', '.'); ?></td>
            </tr>
            <?php else: ?>
            <tr>
                <td>Total Dibayar</td>
                <td class="text-right">Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></td>
            </tr>
            <?php endif; ?>
        </table>
        
        <div class="divider"></div>
        
        <div class="text-center" style="font-size: 10px; margin-top: 10px;">
            <?php echo nl2br(htmlspecialchars($setting['receipt_footer'])); ?>
        </div>
    </div>
    
    <?php if ($print_method === 'rawbt'): ?>
    <script>
        // Auto print via RawBT on load
        window.onload = function() {
            window.location.href = "intent:base64,<?php echo $rawBase64; ?>#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;";
        };
    </script>
    <?php endif; ?>
</body>
</html>

