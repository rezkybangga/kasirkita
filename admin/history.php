<?php include 'layout/header.php'; ?>
<?php
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$filter_name = isset($_GET['name']) ? $_GET['name'] : '';

$query = "SELECT o.*, u.name as cashier_name, c.name as customer_name 
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          LEFT JOIN customers c ON o.customer_id = c.id
          WHERE 1=1";
$params = [];

if ($filter_date) {
    $query .= " AND DATE(o.created_at) = ?";
    $params[] = $filter_date;
}

if ($filter_name) {
    $query .= " AND c.name LIKE ?";
    $params[] = "%$filter_name%";
}

$query .= " ORDER BY o.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$total_revenue = 0;
foreach($orders as $o) {
    $total_revenue += $o['total'];
}
?>

<div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-black text-slate-800 tracking-tight">Riwayat Transaksi</h1>
        <p class="text-sm font-medium text-slate-500 mt-1">Lihat riwayat penjualan dan cetak ulang struk kasir.</p>
    </div>
    
    <div class="bg-emerald-50 border border-emerald-100 rounded-xl px-5 py-3 flex items-center gap-4 shadow-sm">
        <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
            <i class="fa-solid fa-rupiah-sign"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-widest mb-0.5">Total Filter</p>
            <p class="text-lg font-black text-emerald-700 leading-none">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></p>
        </div>
    </div>
</div>

<!-- Filter Section -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 mb-6">
    <form method="GET" class="flex flex-col md:flex-row gap-4 items-end">
        <div class="flex-1 w-full">
            <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Filter Tanggal</label>
            <div class="relative">
                <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block py-3 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
            </div>
        </div>
        <div class="flex-1 w-full">
            <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Cari Nama Pelanggan</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fa-solid fa-search text-slate-400"></i>
                </div>
                <input type="text" name="name" value="<?php echo htmlspecialchars($filter_name); ?>" placeholder="Nama Pelanggan..." class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
            </div>
        </div>
        <div>
            <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white font-bold py-3 px-6 rounded-xl text-sm shadow-md transition-colors flex items-center gap-2 h-[46px]">
                <i class="fa-solid fa-filter"></i> Terapkan Filter
            </button>
        </div>
        <?php if($filter_date || $filter_name): ?>
        <div>
            <a href="history.php" class="bg-red-50 hover:bg-red-100 text-red-600 font-bold py-3 px-6 rounded-xl text-sm transition-colors flex items-center gap-2 h-[46px]">
                <i class="fa-solid fa-xmark"></i> Reset
            </a>
        </div>
        <?php endif; ?>
    </form>
</div>

<!-- Table Section -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse whitespace-nowrap">
            <thead class="bg-slate-50/80 border-b border-slate-200">
                <tr>
                    <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Waktu</th>
                    <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">No. Pesanan</th>
                    <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Pelanggan</th>
                    <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Total Transaksi</th>
                    <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Pembayaran</th>
                    <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Kasir</th>
                    <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach($orders as $o): ?>
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="py-4 px-6 text-sm text-slate-500 font-bold">
                        <?php echo date('H:i', strtotime($o['created_at'])); ?>
                        <span class="block text-[10px] font-medium text-slate-400"><?php echo date('d M Y', strtotime($o['created_at'])); ?></span>
                    </td>
                    <td class="py-4 px-6 text-sm font-black text-slate-700">
                        #<?php echo str_pad($o['id'], 5, '0', STR_PAD_LEFT); ?>
                    </td>
                    <td class="py-4 px-6 text-sm font-bold text-slate-800">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px]">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <?php echo htmlspecialchars($o['customer_name'] ?: 'Umum'); ?>
                        </div>
                    </td>
                    <td class="py-4 px-6 text-sm font-black text-blue-600">Rp <?php echo number_format($o['total'], 0, ',', '.'); ?></td>
                    <td class="py-4 px-6 text-sm">
                        <span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-md text-[10px] font-bold whitespace-nowrap uppercase tracking-wider">
                            <?php echo htmlspecialchars($o['payment_method']); ?>
                        </span>
                    </td>
                    <td class="py-4 px-6 text-sm">
                        <?php if($o['cashier_name']): ?>
                            <span class="px-2.5 py-1 bg-blue-50 text-blue-600 rounded-md text-[10px] font-bold whitespace-nowrap"><i class="fa-solid fa-headset mr-1"></i><?php echo htmlspecialchars($o['cashier_name']); ?></span>
                        <?php else: ?>
                            <span class="px-2.5 py-1 bg-slate-100 text-slate-500 rounded-md text-[10px] font-bold whitespace-nowrap">Admin</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-4 px-6 text-sm text-right">
                        <a href="receipt.php?id=<?php echo $o['id']; ?>" target="_blank" class="w-8 h-8 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-600 hover:text-orange-700 transition-colors inline-flex items-center justify-center mr-1 shadow-sm" title="Cetak Struk">
                            <i class="fa-solid fa-print"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($orders)): ?>
                <tr>
                    <td colspan="7" class="py-12 text-center">
                        <div class="w-16 h-16 rounded-full bg-slate-50 text-slate-300 flex items-center justify-center mx-auto mb-3 text-2xl">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <p class="text-slate-500 font-bold">Tidak ada riwayat transaksi</p>
                        <p class="text-xs text-slate-400 mt-1">Pilih tanggal lain atau ganti kata kunci pencarian.</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'layout/footer.php'; ?>
