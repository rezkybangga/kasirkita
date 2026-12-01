<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../config.php';

// Ensure tables exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS roasting_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        roast_date DATE NOT NULL,
        bean_name VARCHAR(150) NOT NULL,
        batch_no VARCHAR(50) NULL,
        green_weight DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        roasted_weight DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        weight_loss_pct DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
        roast_level VARCHAR(50) DEFAULT 'Medium',
        roaster_machine VARCHAR(100) DEFAULT 'Pratter Roaster',
        operator_name VARCHAR(100) DEFAULT 'Roaster Barista',
        duration_minutes INT DEFAULT NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS roaster_status (
        id INT AUTO_INCREMENT PRIMARY KEY,
        machine_name VARCHAR(100) NOT NULL UNIQUE,
        status VARCHAR(20) DEFAULT 'disconnected',
        last_sync_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        last_ip VARCHAR(50) NULL,
        last_batch_no VARCHAR(50) NULL,
        last_bean VARCHAR(150) NULL
    )");

    // Seed default machines if empty
    $check = $pdo->query("SELECT COUNT(*) FROM roaster_status")->fetchColumn();
    if ($check == 0) {
        $pdo->exec("INSERT IGNORE INTO roaster_status (machine_name, status) VALUES 
            ('Pratter Roaster', 'disconnected'),
            ('SAS Roaster', 'disconnected'),
            ('ALBA Roaster', 'disconnected'),
            ('Mesin Roaster Utama', 'disconnected')");
    }
} catch (Exception $e) {}

$client_ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

// Handle Ping / Heartbeat Check (GET or POST)
$action = $_GET['action'] ?? $_POST['action'] ?? '';
if ($action === 'ping' || $action === 'test_ping') {
    $machine = trim($_GET['machine'] ?? $_POST['machine'] ?? 'Pratter Roaster');
    
    try {
        $stmt = $pdo->prepare("INSERT INTO roaster_status (machine_name, status, last_sync_at, last_ip, last_bean) 
            VALUES (?, 'connected', NOW(), ?, 'Uji Koneksi Ping')
            ON DUPLICATE KEY UPDATE status='connected', last_sync_at=NOW(), last_ip=?, last_bean='Uji Koneksi Ping'");
        $stmt->execute([$machine, $client_ip, $client_ip]);

        echo json_encode([
            'success' => true,
            'status' => 'connected',
            'message' => "Koneksi ke $machine berhasil diverifikasi!",
            'machine' => $machine,
            'ip' => $client_ip,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Only allow POST for logging batch
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => true,
        'message' => 'API Sinkronisasi Mesin Roaster Aktif. Kirimkan HTTP POST batch atau ?action=ping untuk uji koneksi.',
        'endpoint' => 'api/roast_sync.php'
    ]);
    exit;
}

// Get input (JSON or Form POST)
$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true);

if (!$data) {
    $data = $_POST;
}

$bean_name = trim($data['bean_name'] ?? $data['title'] ?? 'Kopi Blend Roastery');
$batch_no = trim($data['batch_no'] ?? $data['batch'] ?? ('B-' . date('Ymd-His')));
$green_weight = (float)($data['green_weight'] ?? $data['green_kg'] ?? 0);
$roasted_weight = (float)($data['roasted_weight'] ?? $data['roasted_kg'] ?? $data['weight'] ?? 0);
$roast_level = trim($data['roast_level'] ?? $data['profile'] ?? 'Medium');
$roaster_machine = trim($data['roaster_machine'] ?? $data['machine'] ?? 'Pratter Roaster');
$operator_name = trim($data['operator_name'] ?? $data['operator'] ?? 'Roaster');
$duration_minutes = isset($data['duration_minutes']) ? (int)$data['duration_minutes'] : (isset($data['duration']) ? (int)$data['duration'] : null);
$notes = trim($data['notes'] ?? $data['comment'] ?? '');
$roast_date = $data['roast_date'] ?? date('Y-m-d');

// Calculate weight loss percentage
$weight_loss_pct = 0.00;
if ($green_weight > 0 && $roasted_weight > 0) {
    $weight_loss_pct = round((($green_weight - $roasted_weight) / $green_weight) * 100, 2);
} elseif (isset($data['weight_loss_pct'])) {
    $weight_loss_pct = (float)$data['weight_loss_pct'];
}

if ($roasted_weight <= 0 && $green_weight <= 0) {
    echo json_encode(['success' => false, 'message' => 'Berat kopi (green bean atau roasted bean) harus lebih dari 0']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO roasting_logs (roast_date, bean_name, batch_no, green_weight, roasted_weight, weight_loss_pct, roast_level, roaster_machine, operator_name, duration_minutes, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $roast_date,
        $bean_name,
        $batch_no,
        $green_weight,
        $roasted_weight,
        $weight_loss_pct,
        $roast_level,
        $roaster_machine,
        $operator_name,
        $duration_minutes,
        $notes
    ]);

    $insert_id = $pdo->lastInsertId();

    // Update connection status
    try {
        $stmt_status = $pdo->prepare("INSERT INTO roaster_status (machine_name, status, last_sync_at, last_ip, last_batch_no, last_bean) 
            VALUES (?, 'connected', NOW(), ?, ?, ?)
            ON DUPLICATE KEY UPDATE status='connected', last_sync_at=NOW(), last_ip=?, last_batch_no=?, last_bean=?");
        $stmt_status->execute([$roaster_machine, $client_ip, $batch_no, $bean_name, $client_ip, $batch_no, $bean_name]);
    } catch (Exception $e) {}

    // Insert live notification into system
    try {
        $notif_msg = "🔥 [$roaster_machine] Roasting Selesai: $bean_name (#$batch_no) - Hasil: {$roasted_weight} Kg [Susut {$weight_loss_pct}%]";
        $pdo->prepare("INSERT INTO notifications (message, type) VALUES (?, 'success')")->execute([$notif_msg]);
    } catch (Exception $e) {}

    echo json_encode([
        'success' => true,
        'status' => 'connected',
        'message' => "Data roasting $roaster_machine berhasil disimpan dan disinkronkan",
        'data' => [
            'id' => $insert_id,
            'machine' => $roaster_machine,
            'bean_name' => $bean_name,
            'batch_no' => $batch_no,
            'green_weight' => $green_weight,
            'roasted_weight' => $roasted_weight,
            'weight_loss_pct' => $weight_loss_pct,
            'roast_date' => $roast_date
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan ke database: ' . $e->getMessage()
    ]);
}
?>
