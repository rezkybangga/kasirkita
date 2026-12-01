<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'kitchen') {
    header("Location: ../index.php");
    exit;
}
require_once '../config.php';
date_default_timezone_set('Asia/Jakarta');

$today = date('Y-m-d');
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];
$setting = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch();

$stmt = $pdo->query("
    SELECT o.id as order_id, o.created_at, c.name as customer_name, t.name as table_name,
           oi.quantity, p.name as product_name
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id 
    LEFT JOIN tables t ON o.table_id = t.id 
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE DATE(o.created_at) = '$today'
    ORDER BY o.id DESC
");
$raw_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$orders = [];
foreach ($raw_orders as $row) {
    $oid = $row['order_id'];
    if (!isset($orders[$oid])) {
        $orders[$oid] = [
            'id' => $oid,
            'time' => date('H:i', strtotime($row['created_at'])),
            'customer' => $row['customer_name'] ?: 'Pelanggan',
            'table' => $row['table_name'] ?: 'Bawa Pulang / Tanpa Meja',
            'items' => []
        ];
    }
    $orders[$oid]['items'][] = [
        'qty' => $row['quantity'],
        'name' => $row['product_name']
    ];
}
$orders = array_values($orders);
$expenses = $pdo->query("SELECT * FROM expenses WHERE DATE(expense_date) = '$today' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id" x-data="kitchenApp(
        <?php echo htmlspecialchars(json_encode($orders), ENT_QUOTES, 'UTF-8'); ?>,
        <?php echo htmlspecialchars(json_encode($expenses), ENT_QUOTES, 'UTF-8'); ?>
      )" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#131B2A">
    <title>Kitchen - <?php echo htmlspecialchars($setting['store_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap');
        body { font-family: 'Nunito', sans-serif; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        [x-cloak] { display: none !important; }
        .pb-safe { padding-bottom: env(safe-area-inset-bottom); }
        html.dark { background-color: #0f172a; color: #f8fafc; }
        html.dark body, html.dark main, html.dark header { background-color: #0f172a !important; color: #f8fafc !important; border-color: #1e293b !important; }
        html.dark .bg-slate-900 { background-color: #0f172a !important; }
        html.dark .bg-white, html.dark .bg-slate-800 { background-color: #1e293b !important; border-color: #334155 !important; }
    </style>
</head>
<body class="h-[100dvh] w-full overflow-hidden flex bg-[#f4f7f5] dark:bg-slate-900 text-slate-800 dark:text-slate-100 antialiased transition-colors duration-200">
    <main class="flex-1 flex flex-col h-full relative overflow-hidden bg-[#f4f7f5] dark:bg-slate-900 transition-colors">
        <!-- ORDERS SCREEN -->
        <div x-show="currentScreen === 'orders'" class="flex-1 flex flex-col h-full w-full relative z-0">
            <header class="px-6 pt-10 pb-4 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-black text-slate-800 dark:text-white leading-none tracking-tight">Pesanan Dapur</h1>
                    <p class="text-[11px] font-bold text-slate-500 mt-1" x-text="currentDate"></p>
                </div>
                <div class="flex items-center gap-2">
                    <button @click="toggleDarkMode()" class="w-9 h-9 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 shadow-sm active:scale-95 transition-transform">
                        <i class="fa-solid text-sm" :class="darkMode ? 'fa-sun text-amber-500' : 'fa-moon'"></i>
                    </button>
                    <button @click="window.location.href='../logout.php'" class="w-9 h-9 rounded-full bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 flex items-center justify-center text-red-500 shadow-sm active:scale-95 transition-transform">
                        <i class="fa-solid fa-power-off text-sm"></i>
                    </button>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto px-6 pb-32 hide-scrollbar">
                <template x-if="orders.length === 0">
                    <div class="bg-white dark:bg-slate-800 rounded-3xl p-8 text-center shadow-sm mt-4 border border-slate-200 dark:border-slate-700">
                        <i class="fa-solid fa-mug-hot text-4xl text-slate-300 dark:text-slate-600 mb-3"></i>
                        <h3 class="text-slate-500 dark:text-slate-400 font-bold">Belum ada pesanan masuk.</h3>
                    </div>
                </template>
                
                <div class="flex flex-col gap-4 mt-2">
                    <template x-for="order in orders" :key="order.id">
                        <div class="bg-white dark:bg-slate-800 rounded-3xl p-5 shadow-sm border border-slate-200 dark:border-slate-700 relative overflow-hidden">
                            <div class="absolute left-0 top-0 bottom-0 w-2 bg-orange-400"></div>
                            
                            <div class="flex justify-between items-start mb-3 border-b border-slate-100 dark:border-slate-700 pb-3 pl-2">
                                <div>
                                    <h3 class="font-black text-lg text-slate-800 dark:text-white" x-text="order.customer"></h3>
                                    <p class="text-xs text-orange-500 font-bold mt-0.5"><i class="fa-solid fa-map-pin mr-1"></i> <span x-text="order.table"></span></p>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] font-bold bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 px-2 py-1 rounded-md" x-text="'#' + order.id"></span>
                                    <p class="text-[10px] font-bold text-slate-400 mt-1" x-text="order.time"></p>
                                </div>
                            </div>
                            
                            <div class="pl-2">
                                <ul class="space-y-2">
                                    <template x-for="(item, idx) in order.items" :key="idx">
                                        <li class="flex items-start gap-3">
                                            <span class="font-black text-sm text-slate-800 dark:text-white" x-text="item.qty + 'x'"></span>
                                            <span class="font-bold text-sm text-slate-600 dark:text-slate-300" x-text="item.name"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- EXPENSES SCREEN -->
        <div x-cloak x-show="currentScreen === 'expenses'" class="flex-1 flex flex-col h-full w-full overflow-y-auto pb-32 hide-scrollbar bg-[#f4f7f5] dark:bg-slate-900">
            <header class="px-6 pt-10 pb-4">
                <h1 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight">Pengeluaran Dapur</h1>
            </header>
            <div class="px-6 py-2">
                <form @submit.prevent="submitExpense" class="bg-white dark:bg-slate-800 rounded-3xl p-5 shadow-sm border border-slate-200 dark:border-slate-700">
                    <div class="mb-4">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-1.5">Nominal (Rp)</label>
                        <input type="number" x-model="expenseForm.amount" required class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-white rounded-2xl px-4 py-3.5 text-sm font-bold focus:ring-2 focus:ring-[#5a7359] outline-none" placeholder="0">
                    </div>
                    <div class="mb-4">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-1.5">Kategori</label>
                        <select x-model="expenseForm.category" required class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-white rounded-2xl px-4 py-3.5 text-sm font-bold focus:ring-2 focus:ring-[#5a7359] outline-none appearance-none">
                            <option value="Bahan Baku">Bahan Baku Dapur</option>
                            <option value="Operasional">Operasional Dapur</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-6">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-1.5">Keterangan</label>
                        <input type="text" x-model="expenseForm.note" required class="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-white rounded-2xl px-4 py-3.5 text-sm font-bold focus:ring-2 focus:ring-[#5a7359] outline-none" placeholder="Contoh: Beli beras...">
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-2xl bg-[#5a7359] dark:bg-indigo-500 text-white font-bold text-sm shadow-md transition-transform active:scale-95" :disabled="loading">
                        <span x-show="!loading"><i class="fa-solid fa-floppy-disk mr-2"></i> Simpan</span>
                        <span x-show="loading"><i class="fa-solid fa-spinner fa-spin"></i> Processing...</span>
                    </button>
                </form>
            </div>
            
            <div class="px-6 mt-6">
                <h3 class="text-sm font-black text-slate-800 dark:text-white tracking-tight mb-4">Riwayat Hari Ini</h3>
                <div class="flex flex-col gap-3">
                    <template x-for="exp in expenses" :key="exp.id">
                        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-slate-700 flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-red-50 dark:bg-red-500/10 text-red-500 flex items-center justify-center"><i class="fa-solid fa-arrow-up-right-from-square text-xs"></i></div>
                                <div>
                                    <h4 class="font-bold text-sm text-slate-800 dark:text-white" x-text="exp.title"></h4>
                                    <p class="text-[10px] text-slate-500 font-bold uppercase mt-0.5" x-text="'Pengeluaran'"></p>
                                </div>
                            </div>
                            <span class="font-black text-sm text-slate-800 dark:text-white" x-text="'-' + formatMoney(exp.amount)"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="fixed bottom-0 left-0 right-0 bg-white dark:bg-slate-800 border-t border-slate-100 dark:border-slate-800 pb-safe z-40 shadow-[0_-10px_30px_rgba(0,0,0,0.03)]">
            <div class="flex justify-around items-center h-[4.5rem]">
                <button @click="currentScreen = 'orders'" class="flex-1 flex flex-col items-center justify-center h-full transition-colors" :class="currentScreen === 'orders' ? 'text-[#5a7359] dark:text-indigo-400' : 'text-slate-400 dark:text-slate-600'">
                    <i class="fa-solid fa-clipboard-list mb-1 text-[22px]"></i>
                    <div class="w-1 h-1 rounded-full mt-0.5" :class="currentScreen === 'orders' ? 'bg-[#5a7359] dark:bg-indigo-400' : 'bg-transparent'"></div>
                </button>
                <button @click="currentScreen = 'expenses'" class="flex-1 flex flex-col items-center justify-center h-full transition-colors" :class="currentScreen === 'expenses' ? 'text-[#5a7359] dark:text-indigo-400' : 'text-slate-400 dark:text-slate-600'">
                    <i class="fa-solid fa-wallet mb-1 text-[22px]"></i>
                    <div class="w-1 h-1 rounded-full mt-0.5" :class="currentScreen === 'expenses' ? 'bg-[#5a7359] dark:bg-indigo-400' : 'bg-transparent'"></div>
                </button>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('kitchenApp', (initOrders, initExpenses) => ({
                currentScreen: 'orders',
                darkMode: localStorage.getItem('posDarkMode') === 'true',
                orders: initOrders,
                expenses: initExpenses,
                loading: false,
                expenseForm: { amount: '', category: 'Bahan Baku', note: '' },
                currentDate: '',
                
                init() {
                    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                    this.currentDate = new Date().toLocaleDateString('id-ID', options);
                },
                
                toggleDarkMode() {
                    this.darkMode = !this.darkMode;
                    localStorage.setItem('posDarkMode', this.darkMode);
                },
                
                formatMoney(amount) {
                    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount);
                },
                
                async submitExpense() {
                    if (!this.expenseForm.amount || !this.expenseForm.note) return;
                    this.loading = true;
                    
                    const formData = new FormData();
                    formData.append('amount', this.expenseForm.amount);
                    
                    formData.append('title', '[' + this.expenseForm.category + '] ' + this.expenseForm.note);
                    
                    try {
                        const response = await fetch('../api/save_expense.php', {
                            method: 'POST',
                            body: formData
                        });
                        const data = await response.json();
                        if (data.success) {
                            alert('Pengeluaran berhasil disimpan!');
                            window.location.reload();
                        } else {
                            alert('Gagal menyimpan pengeluaran.');
                        }
                    } catch (err) {
                        alert('Terjadi kesalahan jaringan.');
                    }
                    this.loading = false;
                }
            }));
        });
    </script>
</body>
</html>
