<?php 
include 'layout/header.php'; 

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

    $check = $pdo->query("SELECT COUNT(*) FROM roaster_status")->fetchColumn();
    if ($check == 0) {
        $pdo->exec("INSERT IGNORE INTO roaster_status (machine_name, status) VALUES 
            ('Pratter Roaster', 'disconnected'),
            ('SAS Roaster', 'disconnected'),
            ('ALBA Roaster', 'disconnected'),
            ('Mesin Roaster Utama', 'disconnected')");
    }
} catch (Exception $e) {}

// Handle Manual Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_roast') {
    $roast_date = $_POST['roast_date'] ?: date('Y-m-d');
    $bean_name = trim($_POST['bean_name']);
    $batch_no = trim($_POST['batch_no']) ?: ('B-' . date('Ymd-His'));
    $green_weight = (float)$_POST['green_weight'];
    $roasted_weight = (float)$_POST['roasted_weight'];
    $roast_level = $_POST['roast_level'] ?: 'Medium';
    $roaster_machine = trim($_POST['roaster_machine']) ?: 'Pratter Roaster';
    $operator_name = trim($_POST['operator_name']) ?: $_SESSION['name'];
    $duration_minutes = $_POST['duration_minutes'] ? (int)$_POST['duration_minutes'] : null;
    $notes = trim($_POST['notes']);

    // Calculate weight loss %
    $weight_loss_pct = 0;
    if ($green_weight > 0 && $roasted_weight > 0) {
        $weight_loss_pct = round((($green_weight - $roasted_weight) / $green_weight) * 100, 2);
    }

    if (!empty($bean_name) && $roasted_weight > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO roasting_logs (roast_date, bean_name, batch_no, green_weight, roasted_weight, weight_loss_pct, roast_level, roaster_machine, operator_name, duration_minutes, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$roast_date, $bean_name, $batch_no, $green_weight, $roasted_weight, $weight_loss_pct, $roast_level, $roaster_machine, $operator_name, $duration_minutes, $notes]);

            // Update machine status as connected
            try {
                $client_ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                $pdo->prepare("INSERT INTO roaster_status (machine_name, status, last_sync_at, last_ip, last_batch_no, last_bean) 
                    VALUES (?, 'connected', NOW(), ?, ?, ?)
                    ON DUPLICATE KEY UPDATE status='connected', last_sync_at=NOW(), last_ip=?, last_batch_no=?, last_bean=?")
                    ->execute([$roaster_machine, $client_ip, $batch_no, $bean_name, $client_ip, $batch_no, $bean_name]);
            } catch (Exception $e) {}

            $_SESSION['success'] = "Batch roasting $bean_name ($roasted_weight Kg) di mesin $roaster_machine berhasil dicatat!";
            echo "<script>window.location.href='roasting.php';</script>";
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal mencatat roasting: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Nama biji kopi dan berat hasil sangrai wajib diisi!";
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    try {
        $pdo->prepare("DELETE FROM roasting_logs WHERE id = ?")->execute([$del_id]);
        $_SESSION['success'] = "Catatan batch roasting berhasil dihapus.";
        echo "<script>window.location.href='roasting.php';</script>";
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus: " . $e->getMessage();
    }
}

// Filter Machine
$filter_machine = $_GET['machine'] ?? '';

// Stats Calculation
$today = date('Y-m-d');
$this_month = date('m');
$this_year = date('Y');

// Today
$roasted_today_kg = $pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today'")->fetchColumn() ?: 0;
$batches_today = $pdo->query("SELECT COUNT(id) FROM roasting_logs WHERE roast_date = '$today'")->fetchColumn() ?: 0;

// Month
$roasted_month_kg = $pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE MONTH(roast_date) = '$this_month' AND YEAR(roast_date) = '$this_year'")->fetchColumn() ?: 0;
$batches_month = $pdo->query("SELECT COUNT(id) FROM roasting_logs WHERE MONTH(roast_date) = '$this_month' AND YEAR(roast_date) = '$this_year'")->fetchColumn() ?: 0;

// Average Weight Loss
$avg_weight_loss = $pdo->query("SELECT AVG(weight_loss_pct) FROM roasting_logs WHERE weight_loss_pct > 0 AND MONTH(roast_date) = '$this_month' AND YEAR(roast_date) = '$this_year'")->fetchColumn() ?: 0;

// Machine Breakdown stats today
$pratter_today = $pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today' AND roaster_machine LIKE '%Pratter%'")->fetchColumn() ?: 0;
$sas_today = $pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today' AND roaster_machine LIKE '%SAS%'")->fetchColumn() ?: 0;
$alba_today = $pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today' AND roaster_machine LIKE '%ALBA%'")->fetchColumn() ?: 0;

// Fetch Machine Connection Statuses
$machine_statuses = [];
try {
    $rows = $pdo->query("SELECT * FROM roaster_status")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $machine_statuses[$r['machine_name']] = $r;
    }
} catch (Exception $e) {}

// Check connection helper
function isMachineOnline($m_info) {
    if (!$m_info || ($m_info['status'] ?? '') !== 'connected' || empty($m_info['last_sync_at'])) {
        return false;
    }
    // Considered online if connected within last 24 hours
    $diff_seconds = time() - strtotime($m_info['last_sync_at']);
    return $diff_seconds < 86400; // 24 hours
}

$pratter_online = isMachineOnline($machine_statuses['Pratter Roaster'] ?? null);
$sas_online = isMachineOnline($machine_statuses['SAS Roaster'] ?? null);
$alba_online = isMachineOnline($machine_statuses['ALBA Roaster'] ?? null);

$any_online = $pratter_online || $sas_online || $alba_online;

// Find latest sync machine
$latest_sync_machine = null;
$latest_sync_time = null;
foreach ($machine_statuses as $name => $info) {
    if (!empty($info['last_sync_at'])) {
        if (!$latest_sync_time || strtotime($info['last_sync_at']) > strtotime($latest_sync_time)) {
            $latest_sync_machine = $name;
            $latest_sync_time = $info['last_sync_at'];
        }
    }
}

// 7 Days Trend Data for Chart.js
$chart_7d_labels = [];
$chart_7d_roasted = [];
$chart_7d_green = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chart_7d_labels[] = date('d M', strtotime("-$i days"));
    $r_kg = $pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$d'")->fetchColumn() ?: 0;
    $g_kg = $pdo->query("SELECT SUM(green_weight) FROM roasting_logs WHERE roast_date = '$d'")->fetchColumn() ?: 0;
    $chart_7d_roasted[] = (float)$r_kg;
    $chart_7d_green[] = (float)$g_kg;
}

// Fetch Log Data with Machine Filter
if (!empty($filter_machine)) {
    $stmt = $pdo->prepare("SELECT * FROM roasting_logs WHERE roaster_machine LIKE ? ORDER BY roast_date DESC, id DESC LIMIT 50");
    $stmt->execute(["%$filter_machine%"]);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $logs = $pdo->query("SELECT * FROM roasting_logs ORDER BY roast_date DESC, id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
}

// Base Webhook URL
$current_protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https://" : "http://";
$webhook_url = $current_protocol . $_SERVER['HTTP_HOST'] . str_replace('/admin/roasting.php', '/api/roast_sync.php', $_SERVER['REQUEST_URI']);
$webhook_url = strtok($webhook_url, '?');
?>

<div class="space-y-6" x-data="{ openModal: false, openApiModal: false, isTestingPing: false }">

    <!-- PAGE HEADER -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl soft-gradient-primary text-white flex items-center justify-center text-sm shadow-md shadow-pink-500/20">
                    <i class="fa-solid fa-fire-burner"></i>
                </span>
                <span>Mesin Roaster & Monitoring Kopi</span>
            </h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-xs mt-0.5">
                Monitoring hasil sangrai harian untuk mesin <b>Pratter</b>, <b>SAS</b>, dan <b>ALBA Roaster</b> terintegrasi real-time
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Button Uji Koneksi Ping -->
            <button @click="testRoasterPing('Pratter Roaster')" :disabled="isTestingPing" class="px-3.5 py-2 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold shadow-sm hover:border-emerald-500 hover:text-emerald-600 transition flex items-center gap-2 active:scale-95 disabled:opacity-50">
                <i class="fa-solid fa-arrows-rotate text-emerald-500" :class="{ 'animate-spin': isTestingPing }"></i>
                <span x-text="isTestingPing ? 'Memeriksa...' : 'Uji Sinyal Mesin'"></span>
            </button>

            <!-- Button API Webhook Sync -->
            <button @click="openApiModal = true" class="px-3.5 py-2 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold shadow-sm hover:border-pink-500 hover:text-pink-600 transition flex items-center gap-2 active:scale-95">
                <i class="fa-solid fa-network-wired text-pink-500"></i>
                <span>Panduan Sinkronisasi</span>
            </button>

            <!-- Button Tambah Manual -->
            <button @click="openModal = true" class="px-4 py-2 bg-gradient-to-r from-purple-700 to-pink-500 text-white rounded-xl text-xs font-bold shadow-md shadow-pink-500/25 hover:opacity-95 transition flex items-center gap-2 active:scale-95">
                <i class="fa-solid fa-plus"></i>
                <span>Catat Batch Roasting</span>
            </button>
        </div>
    </div>

    <!-- CONNECTION STATUS BANNER (STATUS SINKRONISASI LIVE) -->
    <div class="p-4 rounded-2xl border transition-all duration-300 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 shadow-sm <?php echo $any_online ? 'bg-emerald-50/60 dark:bg-emerald-950/20 border-emerald-500/40 text-emerald-900 dark:text-emerald-200' : 'bg-slate-50 dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300'; ?>">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg shrink-0 <?php echo $any_online ? 'bg-emerald-500 text-white shadow-md shadow-emerald-500/30' : 'bg-slate-200 dark:bg-slate-800 text-slate-500'; ?>">
                <i class="fa-solid <?php echo $any_online ? 'fa-link' : 'fa-link-slash'; ?>"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider">Status Integrasi Mesin:</span>
                    <?php if ($any_online): ?>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-500 text-white shadow-sm shadow-emerald-500/20">
                            <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                            TERHUBUNG (ONLINE & SINKRON)
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            BELUM TERHUBUNG (MENUNGGU SINKRONISASI)
                        </span>
                    <?php endif; ?>
                </div>
                <p class="text-xs mt-1 <?php echo $any_online ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-500 dark:text-slate-400'; ?>">
                    <?php if ($any_online): ?>
                        Mesin <b><?php echo htmlspecialchars($latest_sync_machine); ?></b> aktif terhubung. Sinyal terakhir diterima pada: <b><?php echo date('d/m/Y H:i', strtotime($latest_sync_time)); ?> WIB</b>. Setiap batch yang di-DROP di software roasting akan otomatis masuk!
                    <?php else: ?>
                        Belum ada sinyal webhook yang diterima dari software roasting (Artisan Scope). Klik tombol <b>"Uji Sinyal Mesin"</b> atau ikuti panduan untuk menghubungkan software di laptop Anda.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 w-full md:w-auto justify-end">
            <button @click="testRoasterPing('Pratter Roaster')" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 <?php echo $any_online ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-white'; ?>">
                <i class="fa-solid fa-satellite-dish"></i>
                <span>Test Ping Mesin</span>
            </button>
        </div>
    </div>

    <!-- BRAND ROASTER SUMMARY CARDS (PRATTER, SAS, ALBA) WITH INDIVIDUAL STATUS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        
        <!-- PRATTER -->
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border <?php echo $filter_machine == 'Pratter' ? 'border-pink-500 ring-2 ring-pink-500/20' : 'border-slate-100 dark:border-slate-800'; ?> shadow-sm hover:shadow-md transition flex flex-col justify-between space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/40 text-orange-600 flex items-center justify-center font-black text-sm">
                        PR
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-slate-800 dark:text-white uppercase tracking-wider">Pratter Roaster</h4>
                        <p class="text-[11px] text-slate-400">Hari ini: <b class="text-slate-700 dark:text-slate-200"><?php echo number_format($pratter_today, 1); ?> Kg</b></p>
                    </div>
                </div>
                <!-- Status Badge -->
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $pratter_online ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'; ?>">
                    <span class="w-1.5 h-1.5 rounded-full <?php echo $pratter_online ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'; ?>"></span>
                    <?php echo $pratter_online ? 'Terhubung' : 'Offline'; ?>
                </span>
            </div>
            
            <div class="flex items-center justify-between pt-2 border-t border-slate-50 dark:border-slate-800/80 text-[11px]">
                <a href="roasting.php?machine=Pratter" class="text-pink-600 dark:text-pink-400 font-bold hover:underline">Filter Batch &rarr;</a>
                <button @click="testRoasterPing('Pratter Roaster')" class="text-slate-400 hover:text-emerald-500 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-arrows-rotate text-[10px]"></i> Ping
                </button>
            </div>
        </div>

        <!-- SAS -->
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border <?php echo $filter_machine == 'SAS' ? 'border-pink-500 ring-2 ring-pink-500/20' : 'border-slate-100 dark:border-slate-800'; ?> shadow-sm hover:shadow-md transition flex flex-col justify-between space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 flex items-center justify-center font-black text-sm">
                        SAS
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-slate-800 dark:text-white uppercase tracking-wider">SAS Roaster</h4>
                        <p class="text-[11px] text-slate-400">Hari ini: <b class="text-slate-700 dark:text-slate-200"><?php echo number_format($sas_today, 1); ?> Kg</b></p>
                    </div>
                </div>
                <!-- Status Badge -->
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $sas_online ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'; ?>">
                    <span class="w-1.5 h-1.5 rounded-full <?php echo $sas_online ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'; ?>"></span>
                    <?php echo $sas_online ? 'Terhubung' : 'Offline'; ?>
                </span>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-slate-50 dark:border-slate-800/80 text-[11px]">
                <a href="roasting.php?machine=SAS" class="text-pink-600 dark:text-pink-400 font-bold hover:underline">Filter Batch &rarr;</a>
                <button @click="testRoasterPing('SAS Roaster')" class="text-slate-400 hover:text-emerald-500 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-arrows-rotate text-[10px]"></i> Ping
                </button>
            </div>
        </div>

        <!-- ALBA -->
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border <?php echo $filter_machine == 'ALBA' ? 'border-pink-500 ring-2 ring-pink-500/20' : 'border-slate-100 dark:border-slate-800'; ?> shadow-sm hover:shadow-md transition flex flex-col justify-between space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 flex items-center justify-center font-black text-sm">
                        ALB
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-slate-800 dark:text-white uppercase tracking-wider">ALBA Roaster</h4>
                        <p class="text-[11px] text-slate-400">Hari ini: <b class="text-slate-700 dark:text-slate-200"><?php echo number_format($alba_today, 1); ?> Kg</b></p>
                    </div>
                </div>
                <!-- Status Badge -->
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $alba_online ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'; ?>">
                    <span class="w-1.5 h-1.5 rounded-full <?php echo $alba_online ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'; ?>"></span>
                    <?php echo $alba_online ? 'Terhubung' : 'Offline'; ?>
                </span>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-slate-50 dark:border-slate-800/80 text-[11px]">
                <a href="roasting.php?machine=ALBA" class="text-pink-600 dark:text-pink-400 font-bold hover:underline">Filter Batch &rarr;</a>
                <button @click="testRoasterPing('ALBA Roaster')" class="text-slate-400 hover:text-emerald-500 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-arrows-rotate text-[10px]"></i> Ping
                </button>
            </div>
        </div>

    </div>

    <!-- 4 SOFT UI METRIC CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        
        <!-- Card 1: Hasil Roasting Hari Ini -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300 hover:shadow-md">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Roasting Hari Ini</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-black text-slate-800 dark:text-white"><?php echo number_format($roasted_today_kg, 1, ',', '.'); ?> <span class="text-xs font-bold text-slate-400">Kg</span></h3>
                    <span class="text-[11px] font-bold text-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 px-2 py-0.5 rounded-full">Siap Pakai</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-lg shadow-md shadow-pink-500/20 shrink-0 soft-gradient-primary">
                <i class="fa-solid fa-fire-flame-curved"></i>
            </div>
        </div>

        <!-- Card 2: Batch Selesai Hari Ini -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300 hover:shadow-md">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Batch Hari Ini</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-black text-slate-800 dark:text-white"><?php echo $batches_today; ?> <span class="text-xs font-bold text-slate-400">Batch</span></h3>
                    <span class="text-[11px] font-bold text-purple-600 dark:text-purple-400 bg-purple-50 dark:bg-purple-950/40 px-2 py-0.5 rounded-full">Hari Ini</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-lg shadow-md shadow-pink-500/20 shrink-0 soft-gradient-primary">
                <i class="fa-solid fa-layer-group"></i>
            </div>
        </div>

        <!-- Card 3: Total Roasting Bulan Ini -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300 hover:shadow-md">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Produksi Bulan Ini</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-black text-slate-800 dark:text-white"><?php echo number_format($roasted_month_kg, 1, ',', '.'); ?> <span class="text-xs font-bold text-slate-400">Kg</span></h3>
                    <span class="text-[11px] font-bold text-pink-600 dark:text-pink-400"><?php echo $batches_month; ?> Batch</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-lg shadow-md shadow-pink-500/20 shrink-0 soft-gradient-primary">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
        </div>

        <!-- Card 4: Rata-Rata Susut Bobot -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300 hover:shadow-md">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rata-Rata Susut Bobot</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-black text-slate-800 dark:text-white"><?php echo number_format($avg_weight_loss, 1, ',', '.'); ?>%</h3>
                    <span class="text-[11px] font-bold text-amber-500 bg-amber-50 dark:bg-amber-950/40 px-2 py-0.5 rounded-full">Weight Loss</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-lg shadow-md shadow-pink-500/20 shrink-0 soft-gradient-primary">
                <i class="fa-solid fa-percent"></i>
            </div>
        </div>

    </div>

    <!-- ROW 2: CHART TREN ROASTING 7 HARI & SUMMARY BOX -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Left: Chart 7 Hari Roasting (Kg) -->
        <div class="lg:col-span-8 bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-800">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h3 class="font-extrabold text-sm text-slate-800 dark:text-white">Tren Hasil Roasting (7 Hari Terakhir)</h3>
                    <p class="text-xs text-slate-400">Total berat kopi mentah (Green) vs kopi matang (Roasted) dalam Kilogram</p>
                </div>
                <div class="flex items-center gap-3 text-xs font-bold">
                    <span class="flex items-center gap-1.5 text-pink-600">
                        <span class="w-2.5 h-2.5 rounded-full bg-pink-500"></span> Roasted (Kg)
                    </span>
                    <span class="flex items-center gap-1.5 text-slate-400">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span> Green Bean (Kg)
                    </span>
                </div>
            </div>

            <div class="relative w-full h-[240px]">
                <canvas id="roastingChart"></canvas>
            </div>
        </div>

        <!-- Right: Status Sinkronisasi & Roaster Machine Card -->
        <div class="lg:col-span-4 bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[10px] font-black text-pink-600 uppercase tracking-widest bg-pink-50 dark:bg-pink-950/40 px-2.5 py-1 rounded-lg">Auto Sync IoT</span>
                    <span class="flex items-center gap-1.5 text-xs font-bold <?php echo $any_online ? 'text-emerald-500' : 'text-slate-400'; ?>">
                        <span class="w-2 h-2 rounded-full <?php echo $any_online ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'; ?>"></span> 
                        <?php echo $any_online ? 'Sinkron Aktif' : 'Menunggu Sinyal'; ?>
                    </span>
                </div>
                <h4 class="font-extrabold text-slate-800 dark:text-white text-base">Kompatibilitas Mesin</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                    Mendukung sinkronisasi langsung dari software <b>Artisan Scope</b> yang biasa dipakai pada mesin <b>Pratter</b>, <b>SAS</b>, dan <b>ALBA</b>.
                </p>
                
                <div class="mt-4 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700 space-y-1.5">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Webhook Sync URL:</div>
                    <div class="text-[11px] font-mono text-slate-700 dark:text-slate-300 break-all select-all font-bold">
                        <?php echo htmlspecialchars($webhook_url); ?>
                    </div>
                </div>
            </div>

            <div class="pt-4 mt-4 border-t border-slate-100 dark:border-slate-800">
                <button @click="openApiModal = true" class="w-full py-2.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-black rounded-xl transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-sliders text-pink-500"></i>
                    <span>Cara Setting di Artisan Scope</span>
                </button>
            </div>
        </div>

    </div>

    <!-- ROW 3: TABEL RIWAYAT BATCH ROASTING -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        
        <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h3 class="font-black text-slate-800 dark:text-white text-base">Riwayat Batch Roasting</h3>
                <p class="text-xs text-slate-400">Daftar semua batch penyangraian kopi yang tersimpan dalam sistem</p>
            </div>

            <!-- Filter Buttons: Semua, Pratter, SAS, ALBA -->
            <div class="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl text-xs font-bold">
                <a href="roasting.php" class="px-3 py-1.5 rounded-lg transition <?php echo empty($filter_machine) ? 'bg-white dark:bg-slate-700 text-pink-600 shadow-sm' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'; ?>">
                    Semua Mesin
                </a>
                <a href="roasting.php?machine=Pratter" class="px-3 py-1.5 rounded-lg transition <?php echo $filter_machine == 'Pratter' ? 'bg-white dark:bg-slate-700 text-pink-600 shadow-sm' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'; ?>">
                    Pratter
                </a>
                <a href="roasting.php?machine=SAS" class="px-3 py-1.5 rounded-lg transition <?php echo $filter_machine == 'SAS' ? 'bg-white dark:bg-slate-700 text-pink-600 shadow-sm' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'; ?>">
                    SAS
                </a>
                <a href="roasting.php?machine=ALBA" class="px-3 py-1.5 rounded-lg transition <?php echo $filter_machine == 'ALBA' ? 'bg-white dark:bg-slate-700 text-pink-600 shadow-sm' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'; ?>">
                    ALBA
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-50/50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                        <th class="py-3 px-5">Tanggal & Waktu</th>
                        <th class="py-3 px-5">Biji Kopi (Origin)</th>
                        <th class="py-3 px-5">Mesin Roaster</th>
                        <th class="py-3 px-5">Batch #</th>
                        <th class="py-3 px-5 text-right">Green (Kg)</th>
                        <th class="py-3 px-5 text-right">Roasted (Kg)</th>
                        <th class="py-3 px-5 text-center">Susut (%)</th>
                        <th class="py-3 px-5 text-center">Profil Sangrai</th>
                        <th class="py-3 px-5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    <?php foreach ($logs as $log): ?>
                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                        <td class="py-3 px-5 text-slate-500 dark:text-slate-400 font-mono text-[11px]">
                            <?php echo date('d/m/Y', strtotime($log['roast_date'])); ?>
                            <div class="text-[9px] text-slate-400"><?php echo date('H:i', strtotime($log['created_at'])); ?> WIB</div>
                        </td>
                        <td class="py-3 px-5 font-bold text-slate-800 dark:text-white">
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-pink-50 dark:bg-pink-900/20 text-pink-500 flex items-center justify-center text-[10px]">
                                    <i class="fa-solid fa-seedling"></i>
                                </span>
                                <span><?php echo htmlspecialchars($log['bean_name']); ?></span>
                            </div>
                            <?php if (!empty($log['notes'])): ?>
                            <div class="text-[10px] text-slate-400 font-normal mt-0.5"><?php echo htmlspecialchars($log['notes']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-5">
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider <?php 
                                if (stripos($log['roaster_machine'], 'Pratter') !== false) echo 'bg-orange-50 text-orange-600 dark:bg-orange-950/40';
                                elseif (stripos($log['roaster_machine'], 'SAS') !== false) echo 'bg-blue-50 text-blue-600 dark:bg-blue-950/40';
                                elseif (stripos($log['roaster_machine'], 'ALBA') !== false) echo 'bg-purple-50 text-purple-600 dark:bg-purple-950/40';
                                else echo 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300';
                            ?>">
                                <?php echo htmlspecialchars($log['roaster_machine']); ?>
                            </span>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?php echo htmlspecialchars($log['operator_name'] ?: 'Roaster'); ?></div>
                        </td>
                        <td class="py-3 px-5 font-mono text-[11px] text-slate-600 dark:text-slate-300">
                            <?php echo htmlspecialchars($log['batch_no'] ?: '-'); ?>
                        </td>
                        <td class="py-3 px-5 text-right text-slate-600 dark:text-slate-300 font-semibold">
                            <?php echo number_format($log['green_weight'], 2, ',', '.'); ?> Kg
                        </td>
                        <td class="py-3 px-5 text-right font-black text-pink-600 dark:text-pink-400">
                            <?php echo number_format($log['roasted_weight'], 2, ',', '.'); ?> Kg
                        </td>
                        <td class="py-3 px-5 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $log['weight_loss_pct'] > 18 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'; ?>">
                                <?php echo number_format($log['weight_loss_pct'], 1, ',', '.'); ?>%
                            </span>
                        </td>
                        <td class="py-3 px-5 text-center">
                            <span class="px-2 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                <?php echo htmlspecialchars($log['roast_level']); ?>
                            </span>
                        </td>
                        <td class="py-3 px-5 text-center">
                            <a href="roasting.php?delete=<?php echo $log['id']; ?>" onclick="return confirm('Hapus catatan batch roasting ini?')" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/40 transition">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-12 text-slate-400 text-xs">
                            <i class="fa-solid fa-fire-burner text-3xl mb-2 opacity-30"></i>
                            <p class="font-bold">Belum ada data batch roasting<?php echo !empty($filter_machine) ? " untuk mesin $filter_machine" : ""; ?>.</p>
                            <p class="mt-1">Catat manual melalui tombol di atas atau hubungkan dengan software roaster.</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <!-- MODAL 1: FORM TAMBAH BATCH ROASTING MANUAL -->
    <div x-cloak x-show="openModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
        <div @click.away="openModal = false" class="bg-white dark:bg-slate-900 rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 dark:border-slate-800 relative">
            <div class="flex justify-between items-center mb-5 border-b border-slate-100 dark:border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl soft-gradient-primary text-white flex items-center justify-center text-xs">
                        <i class="fa-solid fa-fire-burner"></i>
                    </span>
                    <h3 class="font-extrabold text-base text-slate-800 dark:text-white">Catat Batch Roasting Baru</h3>
                </div>
                <button @click="openModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <form action="roasting.php" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add_roast">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tanggal Sangrai</label>
                        <input type="date" name="roast_date" value="<?php echo date('Y-m-d'); ?>" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Pilih Mesin Roaster *</label>
                        <select name="roaster_machine" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500 font-bold">
                            <option value="Pratter Roaster" selected>Pratter Roaster</option>
                            <option value="SAS Roaster">SAS Roaster</option>
                            <option value="ALBA Roaster">ALBA Roaster</option>
                            <option value="Mesin Roaster Lainnya">Mesin Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Biji Kopi / Asal (Origin) *</label>
                        <input type="text" name="bean_name" required placeholder="Contoh: Arabika Gayo Natural" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nomor Batch (Opsional)</label>
                        <input type="text" name="batch_no" placeholder="Contoh: B-01" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Berat Biji Mentah (Green Kg)</label>
                        <input type="number" step="0.01" name="green_weight" placeholder="Contoh: 5.0" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Hasil Matang (Roasted Kg) *</label>
                        <input type="number" step="0.01" name="roasted_weight" required placeholder="Contoh: 4.25" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Profil Sangrai</label>
                        <select name="roast_level" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500">
                            <option value="Light">Light Roast (Filter/V60)</option>
                            <option value="Medium-Light">Medium-Light</option>
                            <option value="Medium" selected>Medium Roast (Omni)</option>
                            <option value="Medium-Dark">Medium-Dark (Espresso)</option>
                            <option value="Dark">Dark Roast</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Durasi Roasting (Menit)</label>
                        <input type="number" name="duration_minutes" placeholder="Contoh: 11" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Roaster / Operator</label>
                    <input type="text" name="operator_name" value="<?php echo htmlspecialchars($_SESSION['name'] ?? 'Roaster Barista'); ?>" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Catatan Profil / Tasting Notes</label>
                    <textarea name="notes" rows="2" placeholder="Contoh: First crack di 09:30, aroma caramel & peach terasa kuat." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-pink-500"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="openModal = false" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-200 transition">Batal</button>
                    <button type="submit" class="px-5 py-2 soft-gradient-primary text-white rounded-xl text-xs font-bold shadow-md shadow-pink-500/25 hover:opacity-95 transition">Simpan Hasil Roasting</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: PANDUAN INTEGRASI MESIN PRATTER, SAS, & ALBA VIA ARTISAN SCOPE -->
    <div x-cloak x-show="openApiModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
        <div @click.away="openApiModal = false" class="bg-white dark:bg-slate-900 rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-slate-100 dark:border-slate-800 relative">
            <div class="flex justify-between items-center mb-4 border-b border-slate-100 dark:border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-code"></i>
                    </span>
                    <h3 class="font-extrabold text-base text-slate-800 dark:text-white">Panduan Sinkronisasi: Pratter, SAS & ALBA</h3>
                </div>
                <button @click="openApiModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <div class="space-y-4 text-xs leading-relaxed text-slate-600 dark:text-slate-300 max-h-[70vh] overflow-y-auto pr-1">
                
                <div class="p-3.5 bg-pink-50 dark:bg-pink-950/40 border border-pink-200 dark:border-pink-800/60 rounded-2xl">
                    <h4 class="font-bold text-pink-700 dark:text-pink-300 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-info"></i> Bagaimana Mesin Roaster Anda Terhubung?
                    </h4>
                    Mesin <b>Pratter</b>, <b>SAS</b>, dan <b>ALBA</b> umumnya menggunakan kabel USB/Serial (Modbus / Autonics / Phidget) yang terhubung ke laptop menjalankan software <b>Artisan Roaster Scope</b>.
                </div>

                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">1. Target Webhook URL KasirKita:</label>
                    <div class="flex items-center gap-2">
                        <input type="text" readonly id="webhookUrlInput" value="<?php echo htmlspecialchars($webhook_url); ?>" class="flex-1 px-3 py-2 font-mono text-[11px] bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-pink-600 dark:text-pink-400 font-bold select-all">
                        <button onclick="navigator.clipboard.writeText(document.getElementById('webhookUrlInput').value); alert('URL berhasil disalin ke clipboard!');" class="px-3.5 py-2 bg-pink-500 hover:bg-pink-600 text-white rounded-xl font-bold transition flex items-center gap-1.5 shrink-0">
                            <i class="fa-solid fa-copy"></i> Salin URL
                        </button>
                    </div>
                </div>

                <div class="space-y-2">
                    <h5 class="font-black text-slate-800 dark:text-white text-xs">2. Cara Setting Otomatis di Artisan Scope (Laptop Roasting):</h5>
                    <ol class="list-decimal list-inside space-y-1.5 pl-1 text-[11px]">
                        <li>Buka software <b>Artisan</b> di laptop yang terhubung ke mesin <b>Pratter / SAS / ALBA</b> Anda.</li>
                        <li>Klik menu <b>Config</b> &rarr; <b>Alarms</b>.</li>
                        <li>Tambahkan Alarm baru saat event <b>DROP</b> (kopi matang keluar dari drum).</li>
                        <li>Pilih action: <b>Program / Webhook (HTTP POST)</b> dan tempelkan URL di atas.</li>
                        <li>Kirimkan parameter: <code>green_weight</code>, <code>roasted_weight</code>, dan <code>roaster_machine</code> ("Pratter", "SAS", atau "ALBA").</li>
                    </ol>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">3. Contoh Payload JSON yang Diterima:</label>
                    <pre class="p-3 bg-slate-900 text-pink-300 rounded-xl font-mono text-[11px] overflow-x-auto leading-relaxed">{
  "bean_name": "Arabika Gayo Wine",
  "batch_no": "B-01",
  "green_weight": 5.0,
  "roasted_weight": 4.25,
  "roast_level": "Medium",
  "roaster_machine": "Pratter Roaster",
  "operator_name": "Barista Akmal",
  "notes": "First crack di 09:30, drop di 11:15"
}</pre>
                </div>

                <div class="p-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-xl text-emerald-800 dark:text-emerald-300 text-[11px]">
                    <span class="font-bold">Keuntungan:</span> Setiap kali Anda menekan tombol DROP di software Artisan, total kilogram kopi hari ini di KasirKita otomatis bertambah tanpa perlu dicatat manual lagi di buku!
                </div>

            </div>

            <div class="flex justify-end pt-4 mt-4 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="openApiModal = false" class="px-5 py-2 soft-gradient-primary text-white rounded-xl text-xs font-bold">Mengerti & Tutup</button>
            </div>
        </div>
    </div>

</div>

<!-- AJAX TEST PING SCRIPT -->
<script>
function testRoasterPing(machineName) {
    const appEl = document.querySelector('[x-data]');
    if (appEl && appEl.__x) {
        appEl.__x.$data.isTestingPing = true;
    }
    
    fetch('../api/roast_sync.php?action=test_ping&machine=' + encodeURIComponent(machineName))
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('Berhasil! Sinyal koneksi untuk ' + machineName + ' terverifikasi ONLINE.\nStatus langsung diperbarui.');
                window.location.reload();
            } else {
                alert('Gagal uji koneksi: ' + data.message);
            }
        })
        .catch(err => {
            alert('Terjadi kesalahan koneksi saat memanggil API.');
        })
        .finally(() => {
            if (appEl && appEl.__x) {
                appEl.__x.$data.isTestingPing = false;
            }
        });
}
</script>

<!-- CHART.JS INITIALIZATION FOR ROASTING TREND -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const canvas = document.getElementById('roastingChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    const labels = <?php echo json_encode($chart_7d_labels); ?>;
    const roastedData = <?php echo json_encode($chart_7d_roasted); ?>;
    const greenData = <?php echo json_encode($chart_7d_green); ?>;

    const isDark = document.documentElement.classList.contains('dark');
    const textColor = isDark ? '#a1a1aa' : '#8392ab';
    const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : '#f1f5f9';

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Roasted (Kg)',
                    data: roastedData,
                    backgroundColor: '#cb0c9f',
                    borderRadius: 6,
                    borderSkipped: false,
                    barPercentage: 0.5,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Green Bean (Kg)',
                    data: greenData,
                    backgroundColor: isDark ? 'rgba(255, 255, 255, 0.2)' : '#e2e8f0',
                    borderRadius: 6,
                    borderSkipped: false,
                    barPercentage: 0.5,
                    categoryPercentage: 0.7
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#141727',
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(ctx) {
                            return ' ' + ctx.dataset.label + ': ' + ctx.raw + ' Kg';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: gridColor, drawBorder: false, borderDash: [4, 4] },
                    ticks: {
                        color: textColor,
                        font: { size: 10 },
                        callback: function(val) { return val + ' Kg'; }
                    }
                },
                x: {
                    grid: { display: false, drawBorder: false },
                    ticks: { color: textColor, font: { size: 10 } }
                }
            }
        }
    });
});
</script>

<?php include 'layout/footer.php'; ?>
