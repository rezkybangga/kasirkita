<?php include 'layout/header.php'; ?>
<?php
$months = ['01'=>'Januari', '02'=>'Februari', '03'=>'Maret', '04'=>'April', '05'=>'Mei', '06'=>'Juni', '07'=>'Juli', '08'=>'Agustus', '09'=>'September', '10'=>'Oktober', '11'=>'November', '12'=>'Desember'];

// Default to current month
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Calculate Income
$stmt = $pdo->prepare("SELECT SUM(total) FROM orders WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
$stmt->execute([$month, $year]);
$total_income = $stmt->fetchColumn() ?: 0;

// Calculate Expenses
$stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ?");
$stmt->execute([$month, $year]);
$total_expense = $stmt->fetchColumn() ?: 0;

$profit = $total_income - $total_expense;

// Get Daily Income Data for Chart/Table
$stmt = $pdo->prepare("SELECT DATE(created_at) as date, SUM(total) as income FROM orders WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? GROUP BY DATE(created_at) ORDER BY date DESC");
$stmt->execute([$month, $year]);
$daily_incomes = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Get Daily Expense Data
$stmt = $pdo->prepare("SELECT expense_date as date, SUM(amount) as expense FROM expenses WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ? GROUP BY expense_date ORDER BY date DESC");
$stmt->execute([$month, $year]);
$daily_expenses = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Merge dates
$all_dates = array_unique(array_merge(array_keys($daily_incomes), array_keys($daily_expenses)));
rsort($all_dates);

// Get Detailed Expenses
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ? ORDER BY expense_date DESC");
$stmt->execute([$month, $year]);
$detailed_expenses = $stmt->fetchAll();

// Get Detailed Incomes (Orders)
$stmt = $pdo->prepare("SELECT id, created_at, payment_method, total FROM orders WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? ORDER BY created_at DESC");
$stmt->execute([$month, $year]);
$detailed_incomes = $stmt->fetchAll();
?>

<style>
/* CSS Khusus Web View */
.print-only-layout { display: none; }

/* CSS Khusus Print */
@media print {
    @page { size: A4; margin: 20mm; }
    
    /* Sembunyikan elemen web */
    .web-only, aside, header, form, button { display: none !important; }
    
    body, html, main { 
        background: white !important; 
        margin: 0 !important; 
        padding: 0 !important; 
        width: 100% !important;
        height: auto !important;
        overflow: visible !important;
    }
    
    /* Tampilkan area khusus print */
    .print-only-layout { 
        display: block !important;
        width: 100%;
        color: #000;
        font-family: Arial, sans-serif;
    }
    
    /* Style untuk Laporan Cetak */
    .print-title { text-align: center; font-size: 20px; font-weight: bold; margin-bottom: 5px; text-transform: uppercase; }
    .print-subtitle { text-align: center; font-size: 14px; margin-bottom: 20px; color: #333; }
    
    .print-summary { display: flex; justify-content: space-between; margin-bottom: 25px; border: 1px solid #000; padding: 15px; }
    .print-summary div { text-align: center; flex: 1; }
    .print-summary div:not(:last-child) { border-right: 1px solid #000; }
    .print-summary .label { font-size: 11px; text-transform: uppercase; color: #000; margin-bottom: 5px; font-weight: bold; }
    .print-summary .value { font-size: 16px; font-weight: bold; }
    
    .print-section-title { font-size: 14px; font-weight: bold; margin-bottom: 10px; margin-top: 25px; text-transform: uppercase; }
    
    .print-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 12px; }
    .print-table th, .print-table td { border: 1px solid #000; padding: 8px; text-align: left; }
    .print-table th { background-color: #f0f0f0 !important; font-weight: bold; -webkit-print-color-adjust: exact; color-adjust: exact; }
    .print-table .text-right { text-align: right; }
    .print-table .text-center { text-align: center; }
}
</style>

<div class="web-only">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Laporan Keuangan</h1>
        
        <form method="GET" class="flex gap-2 bg-white p-2 rounded-2xl shadow-sm border border-slate-100">
            <select name="month" class="bg-slate-50 border-none rounded-xl px-4 py-2 text-sm font-bold text-slate-700 outline-none">
                <?php
                foreach($months as $num => $name) {
                    $sel = ($num == $month) ? 'selected' : '';
                    echo "<option value='$num' $sel>$name</option>";
                }
                ?>
            </select>
            <select name="year" class="bg-slate-50 border-none rounded-xl px-4 py-2 text-sm font-bold text-slate-700 outline-none">
                <?php
                for($y = date('Y')-2; $y <= date('Y'); $y++) {
                    $sel = ($y == $year) ? 'selected' : '';
                    echo "<option value='$y' $sel>$y</option>";
                }
                ?>
            </select>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-xl text-sm font-bold shadow-md hover:bg-blue-700 transition">Tampilkan</button>
            <button type="button" onclick="window.print()" class="bg-slate-800 text-white px-4 py-2 rounded-xl text-sm font-bold shadow-md hover:bg-slate-900 transition flex items-center gap-2">
                <i class="fa-solid fa-file-pdf"></i> Cetak PDF
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 relative overflow-hidden flex flex-col justify-center">
            <div class="absolute -right-4 -bottom-4 opacity-10 text-green-500"><i class="fa-solid fa-arrow-trend-up text-9xl"></i></div>
            <p class="text-slate-500 font-bold text-sm uppercase tracking-wider mb-1">Total Pendapatan</p>
            <h2 class="text-3xl font-black text-slate-800">Rp <?php echo number_format($total_income, 0, ',', '.'); ?></h2>
        </div>
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 relative overflow-hidden flex flex-col justify-center">
            <div class="absolute -right-4 -bottom-4 opacity-10 text-red-500"><i class="fa-solid fa-arrow-trend-down text-9xl"></i></div>
            <p class="text-slate-500 font-bold text-sm uppercase tracking-wider mb-1">Total Pengeluaran</p>
            <h2 class="text-3xl font-black text-slate-800">Rp <?php echo number_format($total_expense, 0, ',', '.'); ?></h2>
        </div>
        <div class="bg-blue-600 rounded-3xl p-6 shadow-lg shadow-blue-200 relative overflow-hidden flex flex-col justify-center text-white">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full transform translate-x-10 -translate-y-10"></div>
            <p class="text-blue-100 font-bold text-sm uppercase tracking-wider mb-1">Keuntungan Bersih (Laba)</p>
            <h2 class="text-3xl font-black">Rp <?php echo number_format($profit, 0, ',', '.'); ?></h2>
        </div>
    </div>

    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <h3 class="font-bold text-lg text-slate-800">Rincian Harian (<?php echo $months[$month] . ' ' . $year; ?>)</h3>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr>
                    <th class="py-3 px-6 bg-slate-50 font-semibold text-sm text-slate-500 border-b">Tanggal</th>
                    <th class="py-3 px-6 bg-slate-50 font-semibold text-sm text-slate-500 border-b text-right">Pendapatan</th>
                    <th class="py-3 px-6 bg-slate-50 font-semibold text-sm text-slate-500 border-b text-right">Pengeluaran</th>
                    <th class="py-3 px-6 bg-slate-50 font-semibold text-sm text-slate-500 border-b text-right">Laba/Rugi Harian</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($all_dates as $d): 
                    $inc = $daily_incomes[$d] ?? 0;
                    $exp = $daily_expenses[$d] ?? 0;
                    $daily_prof = $inc - $exp;
                ?>
                <tr class="hover:bg-slate-50 transition">
                    <td class="py-3 px-6 border-b text-sm font-bold text-slate-700"><?php echo date('d M Y', strtotime($d)); ?></td>
                    <td class="py-3 px-6 border-b text-sm font-bold text-emerald-600 text-right">Rp <?php echo number_format($inc, 0, ',', '.'); ?></td>
                    <td class="py-3 px-6 border-b text-sm font-bold text-red-500 text-right">Rp <?php echo number_format($exp, 0, ',', '.'); ?></td>
                    <td class="py-3 px-6 border-b text-sm font-bold text-right <?php echo $daily_prof >= 0 ? 'text-blue-600' : 'text-orange-500'; ?>">
                        Rp <?php echo number_format($daily_prof, 0, ',', '.'); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($all_dates)): ?>
                <tr><td colspan="4" class="text-center py-6 text-slate-400 text-sm">Belum ada data keuangan untuk bulan ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden mt-8">
        <div class="p-6 border-b border-slate-100">
            <h3 class="font-bold text-lg text-slate-800">Rincian Pengeluaran (<?php echo $months[$month] . ' ' . $year; ?>)</h3>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr>
                    <th class="py-3 px-6 bg-slate-50 font-semibold text-sm text-slate-500 border-b">Tanggal</th>
                    <th class="py-3 px-6 bg-slate-50 font-semibold text-sm text-slate-500 border-b">Keterangan</th>
                    <th class="py-3 px-6 bg-slate-50 font-semibold text-sm text-slate-500 border-b text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($detailed_expenses as $exp): ?>
                <tr class="hover:bg-slate-50 transition">
                    <td class="py-3 px-6 border-b text-sm font-bold text-slate-700"><?php echo date('d M Y', strtotime($exp['expense_date'])); ?></td>
                    <td class="py-3 px-6 border-b text-sm font-medium text-slate-600"><?php echo htmlspecialchars($exp['title']); ?></td>
                    <td class="py-3 px-6 border-b text-sm font-bold text-red-500 text-right">Rp <?php echo number_format($exp['amount'], 0, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($detailed_expenses)): ?>
                <tr><td colspan="3" class="text-center py-6 text-slate-400 text-sm">Tidak ada pengeluaran di bulan ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- AREA KHUSUS PRINT PDF -->
<div class="print-only-layout">
    <div class="print-title">Laporan Keuangan Bulanan</div>
    <div class="print-subtitle">Periode: <?php echo $months[$month] . ' ' . $year; ?></div>
    
    <div class="print-summary">
        <div>
            <div class="label">Total Pendapatan</div>
            <div class="value">Rp <?php echo number_format($total_income, 0, ',', '.'); ?></div>
        </div>
        <div>
            <div class="label">Total Pengeluaran</div>
            <div class="value">Rp <?php echo number_format($total_expense, 0, ',', '.'); ?></div>
        </div>
        <div>
            <div class="label">Keuntungan Bersih</div>
            <div class="value">Rp <?php echo number_format($profit, 0, ',', '.'); ?></div>
        </div>
    </div>
    
    <div class="print-section-title">1. Rincian Pendapatan (Pemasukan)</div>
    <table class="print-table">
        <thead>
            <tr>
                <th style="width: 50px;">No</th>
                <th style="width: 150px;">Tanggal & Waktu</th>
                <th>Keterangan / No. Pesanan</th>
                <th style="width: 150px;" class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach($detailed_incomes as $inc): ?>
            <tr>
                <td class="text-center"><?php echo $no++; ?></td>
                <td><?php echo date('d M Y H:i', strtotime($inc['created_at'])); ?></td>
                <td>Pesanan #<?php echo $inc['id']; ?> (<?php echo strtoupper($inc['payment_method']); ?>)</td>
                <td class="text-right">Rp <?php echo number_format($inc['total'], 0, ',', '.'); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($detailed_incomes)): ?>
            <tr><td colspan="4" class="text-center">Belum ada pendapatan di bulan ini.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div class="print-section-title">2. Rincian Pengeluaran</div>
    <table class="print-table">
        <thead>
            <tr>
                <th style="width: 50px;">No</th>
                <th style="width: 150px;">Tanggal</th>
                <th>Keterangan Pengeluaran</th>
                <th style="width: 150px;" class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach($detailed_expenses as $exp): ?>
            <tr>
                <td class="text-center"><?php echo $no++; ?></td>
                <td><?php echo date('d M Y', strtotime($exp['expense_date'])); ?></td>
                <td><?php echo htmlspecialchars($exp['title']); ?></td>
                <td class="text-right">Rp <?php echo number_format($exp['amount'], 0, ',', '.'); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($detailed_expenses)): ?>
            <tr><td colspan="4" class="text-center">Belum ada pengeluaran di bulan ini.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'layout/footer.php'; ?>
