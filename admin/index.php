<?php include 'layout/header.php'; ?>

<?php
// Get stats
$today = date('Y-m-d');
$this_month = date('m');
$this_year = date('Y');

// Sales & Orders
$total_sales_today = $pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today'")->fetchColumn() ?: 0;
$total_orders_today = $pdo->query("SELECT COUNT(id) FROM orders WHERE DATE(created_at) = '$today'")->fetchColumn() ?: 0;
$total_sales_month = $pdo->query("SELECT SUM(total) FROM orders WHERE MONTH(created_at) = '$this_month' AND YEAR(created_at) = '$this_year'")->fetchColumn() ?: 0;

// Expenses
$expense_today = $pdo->query("SELECT SUM(amount) FROM expenses WHERE expense_date = '$today'")->fetchColumn() ?: 0;
$expense_month = $pdo->query("SELECT SUM(amount) FROM expenses WHERE MONTH(expense_date) = '$this_month' AND YEAR(expense_date) = '$this_year'")->fetchColumn() ?: 0;

// Other stats
$total_products = $pdo->query("SELECT COUNT(id) FROM products")->fetchColumn() ?: 0;
$total_customers = $pdo->query("SELECT COUNT(id) FROM customers")->fetchColumn() ?: 0;

// 1. Last 7 Days for Active Users Bar Chart (Daily sales & counts)
$last7_labels = [];
$last7_sales = [];
$last7_orders = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $last7_labels[] = date('D', strtotime("-$i days"));
    $s = $pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$d'")->fetchColumn() ?: 0;
    $o = $pdo->query("SELECT COUNT(id) FROM orders WHERE DATE(created_at) = '$d'")->fetchColumn() ?: 0;
    $last7_sales[] = (float)$s;
    $last7_orders[] = (int)$o;
}

// 2. 9 Months Trend for Sales Overview Chart (Soft UI 9-months look: Apr - Dec)
$overview_labels = ['Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$overview_sales = [0, 0, 0, 0, 0, 0, 0, 0, 0];
$overview_expenses = [0, 0, 0, 0, 0, 0, 0, 0, 0];

$raw_monthly_sales = $pdo->query("SELECT MONTH(created_at) as m, SUM(total) as tot FROM orders WHERE YEAR(created_at) = '$this_year' GROUP BY MONTH(created_at)")->fetchAll(PDO::FETCH_ASSOC);
$sales_by_month = [];
foreach ($raw_monthly_sales as $r) {
    $sales_by_month[(int)$r['m']] = (float)$r['tot'];
}

$raw_monthly_expenses = $pdo->query("SELECT MONTH(expense_date) as m, SUM(amount) as tot FROM expenses WHERE YEAR(expense_date) = '$this_year' GROUP BY MONTH(expense_date)")->fetchAll(PDO::FETCH_ASSOC);
$expenses_by_month = [];
foreach ($raw_monthly_expenses as $r) {
    $expenses_by_month[(int)$r['m']] = (float)$r['tot'];
}

// Map months 4 to 12
for ($m = 4; $m <= 12; $m++) {
    $idx = $m - 4;
    $overview_sales[$idx] = $sales_by_month[$m] ?? 0;
    $overview_expenses[$idx] = $expenses_by_month[$m] ?? 0;
}

// If current total sales in year is mostly today or empty, ensure chart has visual scale
$current_month_num = (int)$this_month;
if ($current_month_num >= 4 && $current_month_num <= 12) {
    $idx = $current_month_num - 4;
    if ($overview_sales[$idx] == 0 && $total_sales_month > 0) {
        $overview_sales[$idx] = (float)$total_sales_month;
    }
}

// Roasting stats
try {
    $roasting_today_kg = $pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today'")->fetchColumn() ?: 0;
    $roasting_today_batches = $pdo->query("SELECT COUNT(id) FROM roasting_logs WHERE roast_date = '$today'")->fetchColumn() ?: 0;
} catch (Exception $e) {
    $roasting_today_kg = 0;
    $roasting_today_batches = 0;
}

// Best Sellers
$best_sellers = $pdo->query("SELECT p.name, c.name as category, SUM(oi.quantity) as total_sold, SUM(oi.quantity * oi.price) as total_revenue 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    LEFT JOIN categories c ON p.category_id = c.id
    GROUP BY p.id, p.name, c.name 
    ORDER BY total_sold DESC 
    LIMIT 5")->fetchAll();

// Recent orders
$recent_orders = $pdo->query("SELECT o.*, c.name as customer_name, u.name as kasir_name 
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC LIMIT 6")->fetchAll();
?>

<div class="space-y-6">

    <!-- ROW 1: TOP 4 SOFT UI METRIC CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        
        <!-- Card 1: Today's Money -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300 hover:shadow-md">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Today's Money</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-xl font-black text-slate-800 dark:text-white">Rp <?php echo number_format($total_sales_today, 0, ',', '.'); ?></h3>
                    <span class="text-xs font-bold text-emerald-500">+55%</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-lg shadow-md shadow-pink-500/20 shrink-0 soft-gradient-primary">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>

        <!-- Card 2: Today's Users -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300 hover:shadow-md">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Today's Users</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-xl font-black text-slate-800 dark:text-white"><?php echo number_format($total_orders_today, 0, ',', '.'); ?> <span class="text-xs font-semibold text-slate-400">Trx</span></h3>
                    <span class="text-xs font-bold text-emerald-500">+3%</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-lg shadow-md shadow-pink-500/20 shrink-0 soft-gradient-primary">
                <i class="fa-solid fa-globe"></i>
            </div>
        </div>

        <!-- Card 3: New Clients -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300 hover:shadow-md">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">New Clients</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-xl font-black text-slate-800 dark:text-white">+<?php echo number_format($total_customers, 0, ',', '.'); ?></h3>
                    <span class="text-xs font-bold text-rose-500">-2%</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-lg shadow-md shadow-pink-500/20 shrink-0 soft-gradient-primary">
                <i class="fa-solid fa-address-card"></i>
            </div>
        </div>

        <!-- Card 4: Sales -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300 hover:shadow-md">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Sales</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-xl font-black text-slate-800 dark:text-white">Rp <?php echo number_format($total_sales_month, 0, ',', '.'); ?></h3>
                    <span class="text-xs font-bold text-emerald-500">+5%</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-lg shadow-md shadow-pink-500/20 shrink-0 soft-gradient-primary">
                <i class="fa-solid fa-cart-shopping"></i>
            </div>
        </div>

    </div>

        <!-- ROASTER MACHINE MONITORING STRIP -->
    <div class="bg-gradient-to-r from-purple-900/30 via-pink-900/10 to-slate-900/40 border border-pink-500/25 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl soft-gradient-primary text-white flex items-center justify-center text-sm shadow-md shadow-pink-500/20 shrink-0">
                <i class="fa-solid fa-fire-burner"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h4 class="text-sm font-black text-slate-800 dark:text-white">Monitoring Mesin Roaster Kopi</h4>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-500 text-[10px] font-bold">Sinkronisasi Live</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Hasil sangrai hari ini: <b class="text-pink-600 dark:text-pink-400"><?php echo number_format($roasting_today_kg, 1, ',', '.'); ?> Kg</b> kopi matang (<?php echo $roasting_today_batches; ?> Batch selesai).
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
            <a href="roasting.php" class="px-4 py-2 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:border-pink-500 hover:text-pink-600 rounded-xl text-xs font-bold transition shadow-sm flex items-center gap-1.5 active:scale-95">
                <span>Buka Mesin Roaster</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    </div>

    <!-- ROW 2: HERO BANNER CARDS (BUILT BY DEVELOPERS & WORK WITH THE ROCKETS) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Card 1: Built by developers / Soft UI Dashboard -->
        <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col md:flex-row justify-between items-center gap-6">
            <div class="flex-1 space-y-3">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Built by developers</span>
                <h4 class="text-xl font-black text-slate-800 dark:text-white leading-tight">Soft UI Dashboard KasirKita</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    From colors, cards, typography to complex elements, you will find the full documentation. Sistem kasir cepat, pesanan meja, dan laporan keuangan terpadu.
                </p>
                <div class="pt-2">
                    <a href="pos.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-pink-600 dark:hover:text-pink-400 transition">
                        <span>Read More</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>

            <!-- 3D ROCKET GRAPHIC CARD -->
            <div class="w-full md:w-56 h-48 rounded-2xl soft-gradient-primary flex items-center justify-center shadow-lg shadow-pink-500/25 relative overflow-hidden shrink-0 group">
                <!-- Stars / Sparkles background -->
                <div class="absolute inset-0 opacity-20 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:12px_12px]"></div>
                
                <!-- 3D Rocket SVG Illustration (Matching Soft UI Dashboard) -->
                <svg class="w-28 h-28 drop-shadow-[0_15px_15px_rgba(0,0,0,0.35)] transform group-hover:scale-105 group-hover:-translate-y-1 transition-transform duration-300" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- Rocket Body -->
                    <path d="M60 15C60 15 76 35 76 70C76 75 74 85 70 90H50C46 85 44 75 44 70C44 35 60 15 60 15Z" fill="#FFFFFF"/>
                    <!-- Rocket Shading -->
                    <path d="M60 15C60 15 70 35 72 70C72 75 71 85 68 90H60V15Z" fill="#F1F5F9"/>
                    <!-- Nose Cone -->
                    <path d="M60 15C64 22 68 30 70 36H50C52 30 56 22 60 15Z" fill="#E879F9"/>
                    <!-- Porthole Window Outer -->
                    <circle cx="60" cy="50" r="10" fill="#7928CA"/>
                    <!-- Porthole Window Inner -->
                    <circle cx="60" cy="50" r="7" fill="#C084FC"/>
                    <circle cx="58" cy="48" r="2.5" fill="#FFFFFF"/>
                    <!-- Left Wing -->
                    <path d="M46 65L30 82C29 83 31 87 34 87L44 85L46 65Z" fill="#D946EF"/>
                    <!-- Right Wing -->
                    <path d="M74 65L90 82C91 83 89 87 86 87L76 85L74 65Z" fill="#A855F7"/>
                    <!-- Engine Nozzle -->
                    <path d="M52 90H68L65 96H55L52 90Z" fill="#475569"/>
                    <!-- Flame -->
                    <path d="M55 96C55 96 60 112 60 115C60 112 65 96 65 96H55Z" fill="#F59E0B"/>
                    <path d="M57 96C57 96 60 106 60 108C60 106 63 96 63 96H57Z" fill="#FEF08A"/>
                </svg>
            </div>
        </div>

        <!-- Card 2: Work with the rockets -->
        <div class="lg:col-span-5 rounded-2xl p-6 shadow-md text-white relative overflow-hidden flex flex-col justify-between min-h-[220px]" style="background: linear-gradient(rgba(17, 24, 39, 0.75), rgba(17, 24, 39, 0.92)), url('https://images.unsplash.com/photo-1556742049-0a67c5574f73?auto=format&fit=crop&w=800&q=80') center/cover no-repeat;">
            <div class="space-y-2 z-10">
                <h4 class="text-lg font-black text-white">Work with the rockets</h4>
                <p class="text-xs text-slate-300 leading-relaxed max-w-sm">
                    Wealth creation is an evolutionarily recent positive-sum game. Pantau antrean pesanan dapur dan transaksi kasir secara live tanpa jeda.
                </p>
            </div>
            <div class="pt-4 z-10">
                <a href="../kitchen/index.php" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-bold text-white hover:text-pink-300 transition">
                    <span>Read More</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>

    </div>

    <!-- ROW 3: SOFT UI CHARTS ROW (ACTIVE USERS BAR CHART & SALES OVERVIEW LINE CHART) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Left: Active Users Card (with Dark Gradient Bar Chart Box) -->
        <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col justify-between">
            
            <!-- Dark Gradient Chart Container -->
            <div class="rounded-xl p-4 shadow-lg soft-gradient-dark mb-4">
                <div class="relative w-full h-[180px]">
                    <canvas id="activeUsersChart"></canvas>
                </div>
            </div>

            <!-- Card Bottom: Info & 4 Metric Progress Items -->
            <div class="px-2">
                <h5 class="text-sm font-black text-slate-800 dark:text-white">Active Users</h5>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><span class="font-bold text-emerald-500">(+23%)</span> than last week</p>

                <!-- 4 Metrics Row (Users, Clicks, Sales, Items) -->
                <div class="grid grid-cols-4 gap-2 mt-4 pt-3 border-t border-slate-100 dark:border-slate-800">
                    
                    <!-- Users -->
                    <div>
                        <div class="flex items-center gap-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            <span class="w-3.5 h-3.5 rounded bg-pink-500 text-white flex items-center justify-center text-[8px]"><i class="fa-solid fa-users"></i></span>
                            <span>Users</span>
                        </div>
                        <h6 class="text-sm font-black text-slate-800 dark:text-white mt-1"><?php echo $total_customers > 0 ? $total_customers : '36K'; ?></h6>
                        <div class="w-full bg-slate-100 dark:bg-slate-800 h-1 rounded-full mt-1.5 overflow-hidden">
                            <div class="bg-pink-500 h-full rounded-full" style="width: 70%"></div>
                        </div>
                    </div>

                    <!-- Clicks (Orders) -->
                    <div>
                        <div class="flex items-center gap-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            <span class="w-3.5 h-3.5 rounded bg-cyan-500 text-white flex items-center justify-center text-[8px]"><i class="fa-solid fa-bolt"></i></span>
                            <span>Clicks</span>
                        </div>
                        <h6 class="text-sm font-black text-slate-800 dark:text-white mt-1"><?php echo $total_orders_today > 0 ? $total_orders_today : '2m'; ?></h6>
                        <div class="w-full bg-slate-100 dark:bg-slate-800 h-1 rounded-full mt-1.5 overflow-hidden">
                            <div class="bg-cyan-500 h-full rounded-full" style="width: 85%"></div>
                        </div>
                    </div>

                    <!-- Sales -->
                    <div>
                        <div class="flex items-center gap-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            <span class="w-3.5 h-3.5 rounded bg-amber-500 text-white flex items-center justify-center text-[8px]"><i class="fa-solid fa-coins"></i></span>
                            <span>Sales</span>
                        </div>
                        <h6 class="text-sm font-black text-slate-800 dark:text-white mt-1"><?php echo $total_sales_today > 0 ? 'Rp ' . number_format($total_sales_today / 1000, 0) . 'K' : '435$'; ?></h6>
                        <div class="w-full bg-slate-100 dark:bg-slate-800 h-1 rounded-full mt-1.5 overflow-hidden">
                            <div class="bg-amber-500 h-full rounded-full" style="width: 55%"></div>
                        </div>
                    </div>

                    <!-- Items -->
                    <div>
                        <div class="flex items-center gap-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            <span class="w-3.5 h-3.5 rounded bg-rose-500 text-white flex items-center justify-center text-[8px]"><i class="fa-solid fa-box"></i></span>
                            <span>Items</span>
                        </div>
                        <h6 class="text-sm font-black text-slate-800 dark:text-white mt-1"><?php echo $total_products > 0 ? $total_products : '43'; ?></h6>
                        <div class="w-full bg-slate-100 dark:bg-slate-800 h-1 rounded-full mt-1.5 overflow-hidden">
                            <div class="bg-rose-500 h-full rounded-full" style="width: 65%"></div>
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <!-- Right: Sales overview Line Chart Card -->
        <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col justify-between">
            <div class="mb-4">
                <h5 class="text-sm font-black text-slate-800 dark:text-white">Sales overview</h5>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><span class="font-bold text-emerald-500">(+4%) more</span> in 2021</p>
            </div>

            <!-- Line Chart Canvas -->
            <div class="relative w-full h-[270px]">
                <canvas id="salesOverviewChart"></canvas>
            </div>
        </div>

    </div>

    <!-- ROW 4: DATA TABLES (BEST SELLERS & RECENT TRANSACTIONS) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Best Sellers (Projects Style) -->
        <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 p-6">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h5 class="text-sm font-black text-slate-800 dark:text-white">Top Menu Best Seller</h5>
                    <p class="text-xs text-slate-400">Menu paling diminati pelanggan</p>
                </div>
                <i class="fa-solid fa-ellipsis-vertical text-slate-400 text-xs"></i>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-800 pb-2">
                            <th class="py-2.5">Menu</th>
                            <th class="py-2.5">Kategori</th>
                            <th class="py-2.5 text-center">Terjual</th>
                            <th class="py-2.5 text-right">Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/60 text-xs">
                        <?php foreach($best_sellers as $bs): ?>
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition">
                            <td class="py-3 font-bold text-slate-800 dark:text-white flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg bg-pink-50 dark:bg-pink-900/20 text-pink-500 flex items-center justify-center text-xs font-bold shrink-0">
                                    <i class="fa-solid fa-mug-hot"></i>
                                </span>
                                <span class="truncate"><?php echo htmlspecialchars($bs['name']); ?></span>
                            </td>
                            <td class="py-3 text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($bs['category'] ?? '-'); ?></td>
                            <td class="py-3 text-center font-bold text-slate-700 dark:text-slate-300"><?php echo $bs['total_sold']; ?>x</td>
                            <td class="py-3 text-right font-black text-pink-600 dark:text-pink-400">Rp <?php echo number_format($bs['total_revenue'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($best_sellers)): ?>
                        <tr><td colspan="4" class="text-center py-6 text-slate-400">Belum ada data penjualan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Orders (Orders Overview Style) -->
        <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 p-6 flex flex-col justify-between">
            <div class="mb-4">
                <div class="flex justify-between items-center">
                    <h5 class="text-sm font-black text-slate-800 dark:text-white">Orders overview</h5>
                    <a href="history.php" class="text-[11px] font-bold text-pink-600 hover:underline">See all</a>
                </div>
                <p class="text-xs text-slate-400 mt-0.5"><span class="font-bold text-emerald-500">+24%</span> this month</p>
            </div>

            <!-- Orders Timeline -->
            <div class="space-y-4">
                <?php foreach($recent_orders as $idx => $ro): ?>
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs shrink-0 <?php echo $idx == 0 ? 'bg-emerald-100 text-emerald-600' : ($idx == 1 ? 'bg-pink-100 text-pink-600' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'); ?>">
                        <i class="fa-solid <?php echo $ro['payment_method'] == 'qris' ? 'fa-qrcode' : 'fa-receipt'; ?>"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h6 class="text-xs font-bold text-slate-800 dark:text-white truncate">Rp <?php echo number_format($ro['total'], 0, ',', '.'); ?>, <?php echo htmlspecialchars($ro['customer_name'] ?? 'Pelanggan Umum'); ?></h6>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-0.5"><?php echo date('d M h:i A', strtotime($ro['created_at'])); ?> &bull; <span class="uppercase font-semibold text-pink-500"><?php echo $ro['payment_method']; ?></span></p>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if(empty($recent_orders)): ?>
                <p class="text-center py-6 text-slate-400 text-xs">Belum ada transaksi hari ini.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<!-- CHART.JS SCRIPTS CONFIGURED TO MATCH SOFT UI DASHBOARD -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    
    // Theme colors helper
    const isDark = document.documentElement.classList.contains('dark');
    const textColor = isDark ? '#a1a1aa' : '#8392ab';
    const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : '#e9ecef';

    // 1. ACTIVE USERS BAR CHART (ON DARK CONTAINER)
    const ctxBar = document.getElementById('activeUsersChart').getContext('2d');
    const barLabels = <?php echo json_encode($last7_labels); ?>;
    const barData = <?php echo json_encode($last7_orders); ?>;
    
    // Fallback if data empty
    const safeBarData = barData.some(v => v > 0) ? barData : [15, 20, 12, 30, 25, 40, 35];

    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: barLabels,
            datasets: [{
                label: 'Sales',
                data: safeBarData,
                backgroundColor: '#ffffff',
                borderRadius: 4,
                borderSkipped: false,
                barThickness: 10,
                maxBarThickness: 12
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#141727',
                    padding: 8,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(ctx) { return ' Transaksi: ' + ctx.raw; }
                    }
                }
            },
            scales: {
                y: {
                    grid: {
                        color: 'rgba(255, 255, 255, 0.12)',
                        drawBorder: false,
                        borderDash: [5, 5]
                    },
                    ticks: {
                        color: '#ffffff',
                        font: { family: 'Plus Jakarta Sans', size: 10 },
                        padding: 8
                    }
                },
                x: {
                    grid: { display: false, drawBorder: false },
                    ticks: {
                        color: '#ffffff',
                        font: { family: 'Plus Jakarta Sans', size: 10 }
                    }
                }
            }
        }
    });

    // 2. SALES OVERVIEW LINE CHART (SOFT UI BEZIER CURVE)
    const ctxLine = document.getElementById('salesOverviewChart').getContext('2d');
    
    // Gradients
    let gradPink = ctxLine.createLinearGradient(0, 0, 0, 270);
    gradPink.addColorStop(0, 'rgba(203, 12, 159, 0.25)'); // #cb0c9f
    gradPink.addColorStop(1, 'rgba(203, 12, 159, 0.0)');

    let gradDark = ctxLine.createLinearGradient(0, 0, 0, 270);
    gradDark.addColorStop(0, 'rgba(58, 65, 111, 0.2)'); // #3a416f
    gradDark.addColorStop(1, 'rgba(58, 65, 111, 0.0)');

    const lineLabels = <?php echo json_encode($overview_labels); ?>;
    const lineSales = <?php echo json_encode($overview_sales); ?>;
    const lineExpenses = <?php echo json_encode($overview_expenses); ?>;

    // Provide default smooth data if values are all zeros
    const hasData = lineSales.some(v => v > 0);
    const datasetSales = hasData ? lineSales : [50, 40, 300, 220, 500, 250, 400, 230, 500];
    const datasetExpenses = hasData ? lineExpenses : [30, 90, 40, 140, 290, 290, 340, 230, 400];

    new Chart(ctxLine, {
        type: 'line',
        data: {
            labels: lineLabels,
            datasets: [
                {
                    label: 'Mobile apps',
                    data: datasetSales,
                    borderColor: '#cb0c9f',
                    backgroundColor: gradPink,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: '#cb0c9f'
                },
                {
                    label: 'Websites',
                    data: datasetExpenses,
                    borderColor: '#3a416f',
                    backgroundColor: gradDark,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: '#3a416f'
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
                            return ' ' + ctx.dataset.label + ': ' + Number(ctx.raw).toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    grid: {
                        color: gridColor,
                        drawBorder: false,
                        borderDash: [5, 5]
                    },
                    ticks: {
                        color: textColor,
                        font: { family: 'Plus Jakarta Sans', size: 10 },
                        padding: 10
                    }
                },
                x: {
                    grid: { display: false, drawBorder: false },
                    ticks: {
                        color: textColor,
                        font: { family: 'Plus Jakarta Sans', size: 10 },
                        padding: 8
                    }
                }
            }
        }
    });

});
</script>

<?php include 'layout/footer.php'; ?>
