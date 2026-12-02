<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}
require_once '../config.php';
date_default_timezone_set('Asia/Jakarta');

$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$tables = $pdo->query("SELECT * FROM tables ORDER BY id ASC")->fetchAll();
$setting = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch();

$today = date('Y-m-d');
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];

// Stats Logic
$total_sales = $pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today' AND user_id = $user_id")->fetchColumn() ?: 0;
$total_customers_today = $pdo->query("SELECT COUNT(DISTINCT customer_id) FROM orders WHERE DATE(created_at) = '$today' AND user_id = $user_id")->fetchColumn() ?: 0;
$cash_today = $pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today' AND payment_method = 'cash' AND user_id = $user_id")->fetchColumn() ?: 0;
$qris_today = $pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today' AND payment_method = 'qris' AND user_id = $user_id")->fetchColumn() ?: 0;
$transfer_today = $pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today' AND payment_method = 'transfer' AND user_id = $user_id")->fetchColumn() ?: 0;

$history = $pdo->query("SELECT o.id, o.total, o.created_at, o.payment_method, c.name as customer_name, t.name as table_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.id LEFT JOIN tables t ON o.table_id = t.id WHERE DATE(o.created_at) = '$today' AND o.user_id = $user_id ORDER BY o.id DESC")->fetchAll(PDO::FETCH_ASSOC);

$best_sellers = $pdo->query("SELECT p.name, SUM(oi.quantity) as total_sold FROM order_items oi JOIN orders o ON oi.order_id = o.id JOIN products p ON oi.product_id = p.id WHERE DATE(o.created_at) = '$today' GROUP BY p.id, p.name ORDER BY total_sold DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id" x-data="posApp(
        <?php echo htmlspecialchars(json_encode($products), ENT_QUOTES, 'UTF-8'); ?>, 
        <?php echo htmlspecialchars(json_encode($categories), ENT_QUOTES, 'UTF-8'); ?>,
        <?php echo htmlspecialchars(json_encode($tables), ENT_QUOTES, 'UTF-8'); ?>,
        <?php echo htmlspecialchars(json_encode($history), ENT_QUOTES, 'UTF-8'); ?>,
        <?php echo htmlspecialchars(json_encode($best_sellers), ENT_QUOTES, 'UTF-8'); ?>,
        <?php echo htmlspecialchars(json_encode($setting), ENT_QUOTES, 'UTF-8'); ?>
      )" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#131B2A">
    <!-- PWA / iOS Support -->
    <link rel="manifest" href="../manifest.json">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="KasirKita">
    <link rel="apple-touch-icon" href="../icon-192.png">
    <title>Karyawan - <?php echo htmlspecialchars($setting['store_name']); ?></title>
    <script>
        if (localStorage.getItem('posDarkMode') === 'true') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap');
        body { font-family: 'Nunito', sans-serif; -webkit-tap-highlight-color: transparent; overscroll-behavior-y: none; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        [x-cloak] { display: none !important; }
        .pb-safe { padding-bottom: env(safe-area-inset-bottom); }
        .icon-gradient-coffee { background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); color: #d97706; }
        .icon-gradient-noncoffee { background: linear-gradient(135deg, #fce7f3 0%, #fbcfe8 100%); color: #db2777; }
        .icon-gradient-snack { background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%); color: #0284c7; }
        .icon-gradient-food { background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%); color: #16a34a; }
        
        /* DARK MODE OVERRIDES - NAVY THEME */
        html.dark { background-color: #0f172a; color: #f8fafc; }
        html.dark body, html.dark main, html.dark aside, html.dark header { background-color: #0f172a !important; color: #f8fafc !important; border-color: #1e293b !important; }
        html.dark .bg-slate-950, html.dark .dark\:bg-slate-950, html.dark .bg-slate-50\/30, html.dark .bg-slate-50\/50, html.dark .dark\:bg-\[\#050505\] { background-color: #0f172a !important; }
        html.dark .bg-white, html.dark .bg-slate-900, html.dark .dark\:bg-slate-900, html.dark .dark\:bg-\[\#121212\], html.dark .dark\:bg-\[\#1e1e1e\], html.dark .dark\:bg-\[\#1a1a1a\] { background-color: #1e293b !important; border-color: #334155 !important; }
        html.dark .border-slate-800, html.dark .dark\:border-slate-800 { border-color: #334155 !important; }
        
        /* Interactive States */
        html.dark button.hover\:bg-slate-50:hover, html.dark button.dark\:hover\:bg-slate-800\/50:hover { background-color: rgba(79, 70, 229, 0.15) !important; color: #818cf8 !important; }
        html.dark button.dark\:bg-amber-900\/30 { background-color: rgba(79, 70, 229, 0.2) !important; color: #818cf8 !important; }
        html.dark .text-amber-400, html.dark .dark\:text-amber-400 { color: #818cf8 !important; }
        
    </style>
</head>
<body class="h-[100dvh] w-full overflow-hidden flex bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased transition-colors duration-200">

    <aside class="hidden lg:flex w-20 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex-col items-center py-6 z-20 transition-colors shadow-[2px_0_15px_rgba(0,0,0,0.03)] dark:shadow-none">
        <div class="w-10 h-10 bg-[#131B2A] rounded-lg flex items-center justify-center text-amber-500 mb-8 shadow-md border border-slate-800">
            <i class="fa-solid fa-store"></i>
        </div>
        
        <div class="flex-1 flex flex-col w-full px-3 space-y-2">
            <button @click="currentScreen = 'home'" :class="currentScreen === 'home' ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50'" class="w-full aspect-square rounded-xl flex flex-col items-center justify-center transition-colors">
                <i class="fa-solid fa-house mb-1 text-[16px]"></i><span class="text-[9px] font-bold uppercase">Home</span>
            </button>
            <button @click="currentScreen = 'pos'" :class="currentScreen === 'pos' ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50'" class="w-full aspect-square rounded-xl flex flex-col items-center justify-center transition-colors relative">
                <i class="fa-solid fa-cash-register mb-1 text-[16px]"></i><span class="text-[9px] font-bold uppercase">POS</span>
                <div x-show="cart.length > 0" class="absolute top-2 right-2 w-2 h-2 bg-amber-500 rounded-full animate-pulse shadow-sm shadow-amber-500/50"></div>
            </button>
            <button @click="currentScreen = 'tables'" :class="currentScreen === 'tables' ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50'" class="w-full aspect-square rounded-xl flex flex-col items-center justify-center transition-colors">
                <i class="fa-solid fa-chair mb-1 text-[16px]"></i><span class="text-[9px] font-bold uppercase">Meja</span>
            </button>
            <button @click="currentScreen = 'history'" :class="currentScreen === 'history' ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50'" class="w-full aspect-square rounded-xl flex flex-col items-center justify-center transition-colors">
                <i class="fa-solid fa-clock-rotate-left mb-1 text-[16px]"></i><span class="text-[9px] font-bold uppercase">Riwayat</span>
            </button>
            <button @click="currentScreen = 'expenses'" :class="currentScreen === 'expenses' ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50'" class="w-full aspect-square rounded-xl flex flex-col items-center justify-center transition-colors">
                <i class="fa-solid fa-money-bill-transfer mb-1 text-[16px]"></i><span class="text-[9px] font-bold uppercase">Pengeluaran</span>
            </button>
            <button @click="currentScreen = 'settings'" :class="currentScreen === 'settings' ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50'" class="w-full aspect-square rounded-xl flex flex-col items-center justify-center transition-colors">
                <i class="fa-solid fa-gear mb-1 text-[16px]"></i><span class="text-[9px] font-bold uppercase">Pengaturan</span>
            </button>
        </div>

        <div class="mt-auto flex flex-col items-center gap-3 w-full px-3">
            <button @click="toggleDarkMode()" class="w-10 h-10 rounded-lg bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 flex items-center justify-center hover:bg-slate-100 transition-colors">
                <i class="fa-solid" :class="darkMode ? 'fa-sun text-amber-500' : 'fa-moon'"></i>
            </button>
            <button @click="window.location.href='../logout.php'" class="w-10 h-10 rounded-lg bg-red-50 dark:bg-red-900/10 text-red-600 dark:text-red-500 border border-red-100 dark:border-red-900/30 flex items-center justify-center hover:bg-red-100 transition-colors">
                <i class="fa-solid fa-power-off"></i>
            </button>
        </div>
    </aside>

    <main class="flex-1 flex flex-col h-full relative overflow-hidden bg-slate-50 dark:bg-slate-950 transition-colors">
        
        <!-- HOME SCREEN (Human & Professional) -->
        <div x-show="currentScreen === 'home'" class="flex-1 flex flex-col h-full w-full overflow-y-auto pb-24 lg:pb-8 bg-[#f4f7f5] dark:bg-slate-900">
            
            <!-- Header Greeting -->
            <div class="px-6 pt-10 pb-6 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 mb-1 flex items-center gap-1.5">
                        <i class="fa-regular fa-sun text-amber-500"></i> Selamat bertugas!
                    </p>
                    <h1 class="text-2xl font-black text-slate-800 dark:text-white leading-tight">
                        Halo, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?> <span class="text-2xl">&#128075;</span>
                    </h1>
                </div>
                
                <div class="flex items-center gap-2">
                    <button @click="toggleDarkMode()" class="w-9 h-9 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 shadow-sm active:scale-95 transition-transform">
                        <i class="fa-solid text-sm" :class="darkMode ? 'fa-sun text-amber-500' : 'fa-moon'"></i>
                    </button>
                    <button @click="window.location.href='../logout.php'" class="w-9 h-9 rounded-full bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 flex items-center justify-center text-red-500 shadow-sm active:scale-95 transition-transform">
                        <i class="fa-solid fa-power-off text-sm"></i>
                    </button>
                    <div class="w-11 h-11 ml-1 rounded-full overflow-hidden bg-[#e9eee9] shadow-inner border-2 border-white dark:border-slate-800">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user_name); ?>&background=556b54&color=ffffff&bold=true" class="w-full h-full object-cover">
                    </div>
                </div>
            </div>

            <!-- Main Revenue Card -->
            <div class="px-6 mb-6">
                <!-- Solid, vibrant, premium gradient (Sage for Light, Navy for Dark) -->
                <div class="bg-gradient-to-r from-[#5a7359] to-[#739072] dark:from-[#1e293b] dark:to-[#0f172a] rounded-[2rem] p-6 shadow-[0_15px_40px_rgba(90,115,89,0.2)] dark:shadow-none relative overflow-hidden">
                    <!-- Soft organic accent shapes -->
                    <div class="absolute -top-16 -right-16 w-48 h-48 bg-white opacity-[0.05] rounded-full blur-2xl"></div>
                    <div class="absolute -bottom-10 -left-10 w-32 h-32 bg-amber-400 opacity-[0.08] rounded-full blur-xl"></div>
                    
                    <div class="flex justify-between items-start mb-6 relative z-10">
                        <div class="bg-white/10 text-white/90 text-[10px] font-bold px-3 py-1.5 rounded-full uppercase tracking-widest backdrop-blur-sm border border-white/10">
                            Pendapatan Hari Ini
                        </div>
                        <i class="fa-solid fa-chart-line text-amber-300 opacity-90 text-xl drop-shadow-sm"></i>
                    </div>
                    
                    <div class="relative z-10 flex items-baseline gap-1.5 mb-1">
                        <span class="text-xl font-bold text-[#e1e9e1] dark:text-slate-400">Rp</span>
                        <span class="text-4xl font-black text-white tracking-tight drop-shadow-sm"><?php echo number_format($total_sales, 0, ',', '.'); ?></span>
                    </div>
                    
                    <div class="relative z-10 mt-6 flex items-center gap-3">
                        <div class="flex items-center gap-2 bg-black/20 rounded-xl px-3 py-2 border border-black/5">
                            <div class="w-5 h-5 rounded-full bg-amber-300 flex items-center justify-center text-[#5a7359] dark:text-[#0f172a]"><i class="fa-solid fa-users text-[9px]"></i></div>
                            <span class="text-xs font-bold text-white"><?php echo $total_customers_today; ?> Pelanggan</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Date & Time (Clean iOS widget style) -->
            <div class="px-6 mb-6">
                <div class="bg-white dark:bg-slate-800 rounded-[1.5rem] p-4 flex items-center justify-between border border-slate-100 dark:border-slate-800 shadow-sm transition-all hover:shadow-md">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-sky-50 dark:bg-sky-900/20 text-sky-500 rounded-2xl flex items-center justify-center shadow-sm">
                            <i class="fa-regular fa-calendar-check text-xl"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-0.5" x-text="currentDate"></p>
                            <p class="text-sm font-black text-slate-800 dark:text-white leading-none tracking-tight" x-text="currentTime + ' WIB'"></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Methods Grid (Friendly Colors) -->
            <div class="px-6 mb-6">
                <h2 class="text-sm font-black text-slate-800 dark:text-white tracking-tight mb-3 ml-1">Detail Pemasukan</h2>
                <div class="grid grid-cols-3 gap-3">
                    <!-- Tunai -->
                    <div class="bg-emerald-50 dark:bg-emerald-900/10 rounded-[1.25rem] p-3 border border-emerald-100/50 dark:border-emerald-900/20 flex flex-col justify-between h-[100px] shadow-sm hover:shadow-md transition-shadow">
                        <div class="w-8 h-8 bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 rounded-full flex items-center justify-center mb-2">
                            <i class="fa-solid fa-money-bill-wave text-xs"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 mb-0.5">Tunai</p>
                            <p class="text-xs font-black text-slate-800 dark:text-white truncate tracking-tight">Rp <?php echo number_format($cash_today, 0, ',', '.'); ?></p>
                        </div>
                    </div>
                    <!-- QRIS -->
                    <div class="bg-blue-50 dark:bg-blue-900/10 rounded-[1.25rem] p-3 border border-blue-100/50 dark:border-blue-900/20 flex flex-col justify-between h-[100px] shadow-sm hover:shadow-md transition-shadow">
                        <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 rounded-full flex items-center justify-center mb-2">
                            <i class="fa-solid fa-qrcode text-xs"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 mb-0.5">QRIS</p>
                            <p class="text-xs font-black text-slate-800 dark:text-white truncate tracking-tight">Rp <?php echo number_format($qris_today, 0, ',', '.'); ?></p>
                        </div>
                    </div>
                    <!-- Transfer -->
                    <div class="bg-purple-50 dark:bg-purple-900/10 rounded-[1.25rem] p-3 border border-purple-100/50 dark:border-purple-900/20 flex flex-col justify-between h-[100px] shadow-sm hover:shadow-md transition-shadow">
                        <div class="w-8 h-8 bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400 rounded-full flex items-center justify-center mb-2">
                            <i class="fa-solid fa-building-columns text-xs"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 mb-0.5">Transfer</p>
                            <p class="text-xs font-black text-slate-800 dark:text-white truncate tracking-tight">Rp <?php echo number_format($transfer_today, 0, ',', '.'); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Best Sellers (Organic List) -->
            <div class="px-6">
                <h2 class="text-sm font-black text-slate-800 dark:text-white tracking-tight mb-3 ml-1 flex items-center gap-2">
                    <div class="w-6 h-6 bg-orange-100 dark:bg-orange-900/20 text-orange-500 rounded-full flex items-center justify-center"><i class="fa-solid fa-fire text-[10px]"></i></div>
                    Menu Terlaris Hari Ini
                </h2>
                <div class="bg-white dark:bg-slate-800 rounded-[1.5rem] p-2 border border-slate-100 dark:border-slate-800 shadow-sm">
                    <template x-if="bestSellers.length === 0">
                        <p class="text-center text-xs font-bold text-slate-400 p-8">Belum ada menu terjual.</p>
                    </template>
                    <div class="flex flex-col gap-1">
                        <template x-for="(item, index) in bestSellers" :key="index">
                            <div class="flex items-center justify-between p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-[#1a1a1a] transition-colors group">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 font-black text-xs text-slate-600 dark:text-slate-300 flex items-center justify-center transition-colors group-hover:bg-amber-100 group-hover:text-amber-600" x-text="index + 1"></div>
                                    <span class="font-bold text-sm text-slate-800 dark:text-white tracking-tight" x-text="item.name"></span>
                                </div>
                                <div class="px-3 py-1 bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 rounded-full text-[10px] font-bold">
                                    <span x-text="item.total_sold"></span> Porsi
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
            
            <div class="h-10"></div>
        </div>

        <!-- POS SCREEN (Modern Clinic-Style Design) -->
        <div x-cloak x-show="currentScreen === 'pos'" class="flex-1 flex flex-col h-full w-full relative z-0 bg-slate-50 dark:bg-slate-900">
            <!-- Header -->
            <header class="px-6 pt-10 pb-4 flex items-center justify-between gap-4 relative">
                <h1 class="text-2xl font-black text-slate-800 dark:text-white leading-none tracking-tight">Katalog Menu</h1>
                <div class="relative z-50">
                    <button @click="showNotifs = !showNotifs; if(showNotifs) markNotifsRead();" class="w-10 h-10 rounded-full bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 flex items-center justify-center text-slate-500 relative">
                        <i class="fa-solid fa-bell"></i>
                        <span x-cloak x-show="unreadCount > 0" x-text="unreadCount > 99 ? '99+' : unreadCount" class="absolute -top-1 -right-1 bg-red-500 text-white text-[9px] font-bold h-4 min-w-[16px] px-1 rounded-full flex items-center justify-center border border-white"></span>
                    </button>
                    <!-- Dropdown -->
                    <div x-cloak x-show="showNotifs" @click.away="showNotifs = false" class="absolute right-0 mt-2 w-72 bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-100 dark:border-slate-700 overflow-hidden" x-transition>
                        <div class="p-3 border-b border-slate-50 dark:border-slate-700/50 bg-slate-50 dark:bg-slate-800/80">
                            <h3 class="font-bold text-sm text-slate-800 dark:text-slate-200">Notifikasi</h3>
                        </div>
                        <div class="max-h-64 overflow-y-auto">
                            <template x-for="notif in notifsList" :key="notif.id">
                                <div class="p-3 border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition flex gap-3" :class="notif.is_read == 0 ? 'bg-indigo-50/50 dark:bg-indigo-900/20' : ''">
                                    <div class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 mt-0.5 text-[10px]" :class="notif.type === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600'">
                                        <i class="fa-solid" :class="notif.type === 'success' ? 'fa-check' : 'fa-exclamation'"></i>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-bold text-slate-700 dark:text-slate-300 leading-tight" x-text="notif.message"></p>
                                        <p class="text-[8px] text-slate-400 mt-1 font-mono" x-text="notif.created_at"></p>
                                    </div>
                                </div>
                            </template>
                            <div x-show="notifsList.length === 0" class="p-6 text-center text-slate-400 text-xs font-bold">Belum ada notifikasi.</div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto pb-32 hide-scrollbar">
                <!-- Categories Strip -->
                <div class="px-6 py-2">
                    
                    <div class="flex gap-4 overflow-x-auto hide-scrollbar pb-4 -mx-6 px-6">
                        <button @click="activeCategory = 'all'" 
                                class="flex-shrink-0 flex flex-col items-center justify-center w-24 h-28 rounded-[1.5rem] transition-all duration-300 relative overflow-hidden"
                                :class="activeCategory === 'all' ? 'bg-[#4f46e5] text-white shadow-lg shadow-indigo-500/40 -translate-y-1' : 'bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-800 text-[#4f46e5] shadow-sm'">
                            <i class="fa-solid fa-border-all text-3xl mb-2 drop-shadow-sm"></i>
                            <span class="text-[11px] font-bold tracking-wide">Semua</span>
                        </button>
                        
                        <template x-for="cat in categories" :key="cat.id">
                            <button @click="activeCategory = cat.id" 
                                    class="flex-shrink-0 flex flex-col items-center justify-center w-24 h-28 rounded-[1.5rem] transition-all duration-300 relative overflow-hidden"
                                    :class="activeCategory === cat.id ? 'bg-[#4f46e5] text-white shadow-lg shadow-indigo-500/40 -translate-y-1' : 'bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-800 text-[#4f46e5] shadow-sm'">
                                <i class="fa-solid text-3xl mb-2 drop-shadow-sm" :class="getIconStyle(cat.name).icon"></i>
                                <span class="text-[11px] font-bold truncate w-full px-2 text-center tracking-wide" x-text="cat.name"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Menu Grid -->
                <div class="px-6 pt-2">
                    
                    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                        <template x-for="product in filteredProducts()" :key="product.id">
                            <div class="bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-[1.5rem] p-3 flex flex-col h-full shadow-[0_4px_20px_rgba(0,0,0,0.03)] dark:shadow-none relative group transition-all"
                                 :class="getLiveStock(product.id) <= 0 ? 'opacity-60' : 'hover:-translate-y-1 hover:shadow-[0_8px_30px_rgba(79,70,229,0.1)]'">
                                
                                <!-- Image Thumbnail (Top) -->
                                <div class="w-full aspect-square rounded-[1.15rem] overflow-hidden bg-slate-50 dark:bg-slate-800 flex-shrink-0 flex items-center justify-center relative mb-3">
                                    <template x-if="product.image">
                                        <img :src="'../' + product.image" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!product.image">
                                        <i class="fa-solid text-4xl text-indigo-300" :class="getIconStyle(product.category_name).icon"></i>
                                    </template>
                                    <!-- Stock badge -->
                                    <div class="absolute top-2 left-2 bg-black/60 backdrop-blur text-white text-[9px] font-bold px-2 py-1 rounded-lg"
                                         :class="getLiveStock(product.id) <= 3 ? 'text-red-400' : ''">
                                        Stok <span x-text="getLiveStock(product.id)"></span>
                                    </div>
                                </div>
                                
                                <!-- Info -->
                                <div class="flex-1 flex flex-col px-1">
                                    <h3 class="text-[13px] font-black text-slate-800 dark:text-white leading-tight mb-0.5 tracking-tight" x-text="product.name"></h3>
                                    <p class="text-[9px] font-bold text-slate-400 truncate mb-2 uppercase tracking-widest" x-text="product.category_name"></p>
                                    
                                    <div class="mt-auto pt-2 border-t border-slate-100 dark:border-slate-800 border-dashed">
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-sm font-black text-[#4f46e5] dark:text-indigo-400" x-text="formatMoney(product.price)"></span>
                                        </div>
                                        
                                        <!-- Action -->
                                        <div x-show="getItemQty(product.id) === 0">
                                            <button @click="addToCart(product)" :disabled="getLiveStock(product.id) <= 0" 
                                                    class="w-full py-2.5 rounded-xl text-xs font-bold transition-transform active:scale-95 flex items-center justify-center gap-2"
                                                    :class="getLiveStock(product.id) <= 0 ? 'bg-slate-100 dark:bg-slate-800 text-slate-400 cursor-not-allowed' : 'bg-[#1e1e1e] hover:bg-black text-white dark:bg-[#4f46e5] shadow-md shadow-black/10 dark:shadow-indigo-500/20'">
                                                <i class="fa-solid" :class="getLiveStock(product.id) <= 0 ? 'fa-ban' : 'fa-plus'"></i>
                                                <span x-text="getLiveStock(product.id) <= 0 ? 'Habis' : 'Tambah'"></span>
                                            </button>
                                        </div>
                                        
                                        <div x-cloak x-show="getItemQty(product.id) > 0" class="flex items-center justify-between bg-indigo-50 dark:bg-[#1e1e1e] p-1 rounded-xl border border-indigo-100 dark:border-slate-700">
                                            <button @click="updateQty(product.id, -1)" class="w-8 h-8 rounded-lg bg-white dark:bg-[#2a2a2a] text-[#4f46e5] shadow-sm flex items-center justify-center transition-transform active:scale-95">
                                                <i class="fa-solid fa-minus text-[10px]"></i>
                                            </button>
                                            <span class="font-black text-xs text-[#4f46e5] dark:text-white" x-text="getItemQty(product.id)"></span>
                                            <button @click="updateQty(product.id, 1)" :disabled="getLiveStock(product.id) <= 0" 
                                                    class="w-8 h-8 rounded-lg flex items-center justify-center text-white transition-transform active:scale-95"
                                                    :class="getLiveStock(product.id) <= 0 ? 'bg-slate-400' : 'bg-[#4f46e5] shadow-md shadow-indigo-500/30'">
                                                <i class="fa-solid fa-plus text-[10px]"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                        
                        <template x-if="filteredProducts().length === 0">
                            <div class="py-12 text-center">
                                <i class="fa-solid fa-folder-open text-5xl text-slate-200 dark:text-slate-800 mb-4"></i>
                                <p class="text-sm font-bold text-slate-500">Katalog kosong.</p>
                            </div>
                        </template>
                    </div>
                </div>
                
                <div class="w-full h-10"></div>
            </div>
            
            <!-- Sticky Cart Trigger -->
            <div class="lg:hidden fixed bottom-[90px] left-0 right-0 px-6 z-30 pointer-events-none pb-safe" x-cloak x-show="cart.length > 0 && currentScreen === 'pos'">
                <button @click="showCart = true" class="w-full bg-[#4f46e5] text-white rounded-[1.75rem] p-4 shadow-xl shadow-indigo-500/30 flex items-center justify-between pointer-events-auto border border-indigo-400">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-white/20 rounded-2xl flex items-center justify-center relative backdrop-blur-sm">
                            <i class="fa-solid fa-bag-shopping text-white text-lg"></i>
                            <span class="absolute -top-1.5 -right-1.5 bg-rose-500 text-white text-[10px] font-black w-5 h-5 flex items-center justify-center rounded-full border-2 border-[#4f46e5]" x-text="totalItems()"></span>
                        </div>
                        <div class="ml-3 text-left">
                            <p class="text-[10px] text-indigo-200 font-bold uppercase tracking-widest mb-0.5">Total Belanja</p>
                            <p class="text-lg font-black tracking-tight" x-text="formatMoney(cartTotal())"></p>
                        </div>
                    </div>
                    <div class="flex items-center text-sm font-black bg-white text-[#4f46e5] px-5 py-2.5 rounded-2xl shadow-sm">Bayar <i class="fa-solid fa-arrow-right ml-2 text-xs"></i></div>
                </button>
            </div>
        </div>

        <!-- EXPENSES SCREEN -->
        <div x-cloak x-show="currentScreen === 'expenses'" class="flex-1 flex flex-col h-full w-full relative z-0 pb-20 lg:pb-0 bg-slate-50 dark:bg-slate-950">
            <header class="bg-white dark:bg-slate-900 px-5 py-4 border-b border-slate-200 dark:border-slate-800 z-10 flex items-center shadow-sm">
                <button @click="currentScreen = 'home'" class="lg:hidden w-8 h-8 mr-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-600"><i class="fa-solid fa-arrow-left text-sm"></i></button>
                <div class="flex-1"><h1 class="text-lg font-black text-slate-900 dark:text-white">Lapor Pengeluaran</h1></div>
            </header>

            <div class="flex-1 overflow-y-auto p-5 hide-scrollbar relative">
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 shadow-sm border border-slate-200 dark:border-slate-800">
                    <p class="text-xs text-slate-500 font-bold mb-4">Catat biaya operasional atau belanja bahan pokok di sini. Data akan otomatis masuk ke tabel pengeluaran Admin.</p>
                    
                    <form @submit.prevent="submitExpense" class="space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Tanggal</label>
                                <input type="date" x-model="expenseData.date" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl py-3 px-3 text-sm font-bold focus:ring-2 focus:ring-blue-500 outline-none" required>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Total Biaya (Rp)</label>
                                <input type="number" x-model="expenseData.amount" placeholder="0" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl py-3 px-3 text-sm font-bold focus:ring-2 focus:ring-blue-500 outline-none" required>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Nama Bahan Pokok / Pengeluaran</label>
                            <input type="text" x-model="expenseData.title" placeholder="Misal: Beli Kopi Susu 5Kg" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-xl py-3 px-4 text-sm font-bold focus:ring-2 focus:ring-blue-500 outline-none" required>
                        </div>
                        
                        <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-200 dark:border-slate-700/50">
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-3"><i class="fa-solid fa-shop mr-1"></i> Data Toko (Opsional)</p>
                            <div class="grid grid-cols-2 gap-2 mb-2">
                                <input type="text" x-model="expenseData.store_name" placeholder="Nama Toko" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg py-2.5 px-3 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none">
                                <input type="text" x-model="expenseData.store_phone" placeholder="No HP/WA" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg py-2.5 px-3 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                            <textarea x-model="expenseData.store_address" placeholder="Alamat Toko" rows="2" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg py-2.5 px-3 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Bukti Foto / Nota (Opsional)</label>
                            <input type="file" id="expensePhoto" accept="image/*" class="w-full text-xs text-slate-500 dark:text-slate-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-100 file:text-amber-700 hover:file:bg-amber-200 transition">
                        </div>
                        
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            <button type="submit" :disabled="isSubmittingExpense" class="w-full bg-amber-500 hover:bg-amber-600 text-[#131B2A] font-black py-4 rounded-xl flex items-center justify-center text-sm shadow-md active:scale-[0.98] disabled:opacity-50 transition">
                                <i class="fa-solid fa-spinner fa-spin mr-2" x-show="isSubmittingExpense"></i>
                                <span x-text="isSubmittingExpense ? 'Mengirim Data...' : 'Kirim Laporan Pengeluaran'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- TABLES / HISTORY SCREENS (Omitted to keep succinct, matching exact logic of pos_v6) -->
        <div x-cloak x-show="currentScreen === 'tables'" class="flex-1 flex flex-col h-full w-full relative z-0 pb-20 lg:pb-0 bg-slate-50 dark:bg-slate-950">
            <header class="bg-white dark:bg-slate-900 px-5 py-4 border-b border-slate-200 z-10 flex items-center shadow-sm">
                <button @click="currentScreen = 'home'" class="lg:hidden w-8 h-8 mr-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-600"><i class="fa-solid fa-arrow-left text-sm"></i></button>
                <div class="flex-1"><h1 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">Status Meja</h1></div>
            </header>
            <div class="flex-1 overflow-y-auto px-5 py-5 hide-scrollbar">
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4 pb-12 lg:pb-6">
                    <template x-for="table in tables" :key="table.id">
                        <div class="bg-white rounded-2xl p-4 shadow-sm border flex flex-col items-center justify-center relative" :class="table.status === 'kosong' ? 'border-slate-200' : 'border-red-300 bg-red-50/50'">
                            <div class="absolute top-2 right-2 flex items-center gap-1">
                                <div class="w-2 h-2 rounded-full shadow-sm" :class="table.status === 'kosong' ? 'bg-emerald-500' : 'bg-red-500 animate-pulse'"></div>
                            </div>
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center mb-3" :class="table.status === 'kosong' ? 'bg-slate-100 text-slate-400' : 'bg-red-100 text-red-500'"><i class="fa-solid fa-chair text-lg"></i></div>
                            <h3 class="font-black text-sm mb-0.5" x-text="table.name"></h3>
                            <p class="text-[9px] font-bold uppercase tracking-widest mb-3" :class="table.status === 'kosong' ? 'text-emerald-600' : 'text-red-600'" x-text="table.status"></p>
                            <div class="w-full mt-auto" x-show="table.status === 'terisi'">
                                <button @click="freeTable(table.id)" class="w-full py-2 bg-red-100 text-red-700 rounded-xl text-[10px] font-bold uppercase"><i class="fa-solid fa-rotate-right mr-1"></i> Reset</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div x-cloak x-show="currentScreen === 'history'" class="flex-1 flex flex-col h-full w-full relative z-0 pb-20 lg:pb-0 bg-slate-50 dark:bg-slate-950">
            <header class="bg-white dark:bg-slate-900 px-5 py-4 border-b border-slate-200 z-10 flex items-center shadow-sm">
                <button @click="currentScreen = 'home'" class="lg:hidden w-8 h-8 mr-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-600"><i class="fa-solid fa-arrow-left text-sm"></i></button>
                <div class="flex-1"><h1 class="text-lg font-black text-slate-900 dark:text-white">Riwayat Hari Ini</h1></div>
            </header>
            <div class="flex-1 overflow-y-auto px-5 py-5 hide-scrollbar">
                <template x-if="history.length === 0">
                    <div class="text-center text-slate-400 mt-10">
                        <i class="fa-solid fa-receipt text-5xl mb-4 opacity-20"></i>
                        <p class="text-sm font-bold tracking-tight">Belum ada nota transaksi hari ini.</p>
                    </div>
                </template>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <template x-for="trx in history" :key="trx.id">
                        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 flex flex-col border-l-4 border-l-blue-500 relative">
                            <div class="flex justify-between items-start mb-3 border-b border-slate-100 pb-3">
                                <div>
                                    <h3 class="font-black text-sm" x-text="'#' + trx.id + ' - ' + (trx.customer_name || 'Pelanggan')"></h3>
                                    <p class="text-[10px] text-slate-500 font-bold" x-text="trx.created_at"></p>
                                </div>
                                <span class="text-[9px] font-bold uppercase bg-amber-50 text-amber-600 px-2 py-1 rounded-md" x-text="trx.payment_method"></span>
                            </div>
                            <div class="flex justify-between items-center mt-auto">
                                <div>
                                    <p class="text-[10px] font-bold text-slate-500 uppercase mb-0.5">Total</p>
                                    <p class="text-sm font-black text-slate-900" x-text="formatMoney(trx.total)"></p>
                                </div>
                                <button @click="window.location.href = 'receipt.php?id=' + trx.id" class="px-4 py-2 bg-slate-100 border border-slate-200 hover:bg-slate-200 text-slate-800 rounded-xl text-[11px] font-bold active:scale-95">
                                    <i class="fa-solid fa-print mr-1"></i> Cetak Ulang
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

                <div x-cloak x-show="currentScreen === 'settings'" class="flex-1 flex flex-col h-full w-full relative z-0 pb-20 lg:pb-0 bg-slate-50 dark:bg-slate-950">
            <header class="bg-white dark:bg-slate-900 px-5 py-4 border-b border-slate-200 dark:border-slate-800 z-10 flex items-center shadow-sm">
                <button @click="currentScreen = 'home'" class="lg:hidden w-8 h-8 mr-3 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-400"><i class="fa-solid fa-arrow-left text-sm"></i></button>
                <div class="flex-1"><h1 class="text-lg font-black text-slate-900 dark:text-white">Pengaturan</h1></div>
            </header>
            <div class="flex-1 overflow-y-auto px-5 py-5 hide-scrollbar">
                <div class="space-y-6 max-w-lg mx-auto pb-10">
                    <template x-if="settingsSuccess">
                        <div class="bg-[#5a7359]/10 border border-[#5a7359]/20 text-[#5a7359] dark:text-[#739072] px-4 py-3 rounded-xl text-sm font-bold flex items-center">
                            <i class="fa-solid fa-check-circle mr-2 text-lg"></i>
                            <span x-text="settingsSuccess"></span>
                        </div>
                    </template>
                    <template x-if="settingsError">
                        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm font-bold flex items-center">
                            <i class="fa-solid fa-circle-exclamation mr-2 text-lg"></i>
                            <span x-text="settingsError"></span>
                        </div>
                    </template>

                    <form @submit.prevent="saveSettings">
                        <div class="bg-white dark:bg-slate-900 rounded-[2rem] shadow-sm border border-slate-100 dark:border-slate-800 p-6 mb-6">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-4">Informasi Dasar</h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-2">Logo Toko</label>
                                    <template x-if="settingForm.store_logo">
                                        <div class="mb-3">
                                            <img :src="'../uploads/settings/' + settingForm.store_logo" class="max-w-[100px] rounded-xl border border-slate-200 p-1 bg-white">
                                        </div>
                                    </template>
                                    <input type="file" x-ref="storeLogoInput" accept="image/*" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-2 text-sm font-semibold outline-none focus:ring-2 focus:ring-[#5a7359]">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-2">Nama Toko</label>
                                    <input x-model="settingForm.store_name" type="text" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold outline-none focus:ring-2 focus:ring-[#5a7359]">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-2">No HP / Telp</label>
                                    <input x-model="settingForm.store_phone" type="text" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold outline-none focus:ring-2 focus:ring-[#5a7359]">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-2">Alamat Lengkap</label>
                                    <textarea x-model="settingForm.store_address" rows="2" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold outline-none focus:ring-2 focus:ring-[#5a7359]"></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white dark:bg-slate-900 rounded-[2rem] shadow-sm border border-slate-100 dark:border-slate-800 p-6 mb-6">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-4">Hardware Printer</h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-2">Lebar Kertas</label>
                                    <select x-model="settingForm.printer_width" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold outline-none focus:ring-2 focus:ring-[#5a7359]">
                                        <option value="58mm">58 mm (Kecil)</option>
                                        <option value="80mm">80 mm (Besar)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-2">Metode Cetak</label>
                                    <select x-model="settingForm.print_method" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold outline-none focus:ring-2 focus:ring-[#5a7359]">
                                        <option value="browser">Browser (Standar)</option>
                                        <option value="rawbt">RawBT (Otomatis & Cepat)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white dark:bg-slate-900 rounded-[2rem] shadow-sm border border-slate-100 dark:border-slate-800 p-6 mb-6">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-4">Pengaturan Nota</h3>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-2">Ucapan Bawah Nota</label>
                                <textarea x-model="settingForm.receipt_footer" rows="2" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold outline-none focus:ring-2 focus:ring-[#5a7359]"></textarea>
                            </div>
                        </div>

                        <button type="submit" :disabled="isSavingSettings" class="w-full bg-[#5a7359] text-white font-bold py-4 rounded-[1.5rem] shadow-xl shadow-[#5a7359]/20 active:scale-95 transition-transform flex items-center justify-center">
                            <span x-show="!isSavingSettings"><i class="fa-solid fa-save mr-2"></i> Simpan Pengaturan</span>
                            <span x-show="isSavingSettings"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Menyimpan...</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- 6-ITEM MOBILE BOTTOM NAVIGATION -->
                <div class="lg:hidden fixed bottom-0 left-0 right-0 bg-white dark:bg-slate-800 border-t border-slate-100 dark:border-slate-800 pb-safe z-40 shadow-[0_-10px_30px_rgba(0,0,0,0.03)]">
            <div class="flex justify-around items-center h-[4.5rem]">
                <button @click="currentScreen = 'home'" class="flex-1 flex flex-col items-center justify-center h-full transition-colors" :class="currentScreen === 'home' ? 'text-[#5a7359] dark:text-indigo-400' : 'text-slate-400 dark:text-slate-600'">
                    <i class="fa-solid fa-house mb-1 text-[22px]"></i>
                    <div class="w-1 h-1 rounded-full mt-0.5" :class="currentScreen === 'home' ? 'bg-[#5a7359] dark:bg-indigo-400' : 'bg-transparent'"></div>
                </button>
                <button @click="currentScreen = 'pos'" class="flex-1 flex flex-col items-center justify-center h-full relative transition-colors" :class="currentScreen === 'pos' ? 'text-[#5a7359] dark:text-indigo-400' : 'text-slate-400 dark:text-slate-600'">
                    <div class="relative">
                        <i class="fa-solid fa-layer-group mb-1 text-[22px]"></i>
                        <div x-cloak x-show="cart.length > 0" class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-red-500 border-2 border-white dark:border-slate-900 rounded-full animate-pulse"></div>
                    </div>
                    <div class="w-1 h-1 rounded-full mt-0.5" :class="currentScreen === 'pos' ? 'bg-[#5a7359] dark:bg-indigo-400' : 'bg-transparent'"></div>
                </button>
                <button @click="currentScreen = 'expenses'" class="flex-1 flex flex-col items-center justify-center h-full transition-colors" :class="currentScreen === 'expenses' ? 'text-[#5a7359] dark:text-indigo-400' : 'text-slate-400 dark:text-slate-600'">
                    <i class="fa-solid fa-wallet mb-1 text-[22px]"></i>
                    <div class="w-1 h-1 rounded-full mt-0.5" :class="currentScreen === 'expenses' ? 'bg-[#5a7359] dark:bg-indigo-400' : 'bg-transparent'"></div>
                </button>
                <button @click="currentScreen = 'tables'" class="flex-1 flex flex-col items-center justify-center h-full transition-colors" :class="currentScreen === 'tables' ? 'text-[#5a7359] dark:text-indigo-400' : 'text-slate-400 dark:text-slate-600'">
                    <i class="fa-solid fa-chair mb-1 text-[22px]"></i>
                    <div class="w-1 h-1 rounded-full mt-0.5" :class="currentScreen === 'tables' ? 'bg-[#5a7359] dark:bg-indigo-400' : 'bg-transparent'"></div>
                </button>
                <button @click="currentScreen = 'history'" class="flex-1 flex flex-col items-center justify-center h-full transition-colors" :class="currentScreen === 'history' ? 'text-[#5a7359] dark:text-indigo-400' : 'text-slate-400 dark:text-slate-600'">
                    <i class="fa-solid fa-clock-rotate-left mb-1 text-[22px]"></i>
                    <div class="w-1 h-1 rounded-full mt-0.5" :class="currentScreen === 'history' ? 'bg-[#5a7359] dark:bg-indigo-400' : 'bg-transparent'"></div>
                </button>
                <button @click="currentScreen = 'settings'" class="flex-1 flex flex-col items-center justify-center h-full transition-colors" :class="currentScreen === 'settings' ? 'text-[#5a7359] dark:text-indigo-400' : 'text-slate-400 dark:text-slate-600'">
                    <i class="fa-solid fa-gear mb-1 text-[22px]"></i>
                    <div class="w-1 h-1 rounded-full mt-0.5" :class="currentScreen === 'settings' ? 'bg-[#5a7359] dark:bg-indigo-400' : 'bg-transparent'"></div>
                </button>
            </div>
        </div>
    </main>

    <!-- CHECKOUT PANEL -->
    <aside class="fixed inset-0 z-50 flex flex-col bg-slate-50 transition-transform duration-300 lg:static lg:w-[380px] lg:h-full lg:z-30 lg:border-l lg:translate-y-0" 
         :class="showCart ? 'translate-y-0' : 'translate-y-full'"
         x-show="currentScreen === 'pos' || (!isDesktop() && showCart)">
         
        <div class="bg-white px-5 py-4 border-b border-slate-200 flex items-center z-10">
            <button @click="showCart = false" class="lg:hidden w-9 h-9 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-600 active:scale-95"><i class="fa-solid fa-chevron-down text-sm"></i></button>
            <h2 class="ml-4 lg:ml-0 text-base font-black text-slate-900">Detail Pesanan</h2>
            <button @click="cart = []" class="ml-auto text-[10px] font-bold uppercase text-red-400 px-3 py-1.5 bg-red-50 rounded-lg">Kosongkan</button>
        </div>

        <div class="flex-1 overflow-y-auto px-5 py-5 hide-scrollbar">
            <template x-if="cart.length === 0">
                <div class="text-center text-slate-400 mt-10">
                    <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fa-solid fa-basket-shopping text-3xl opacity-50"></i></div>
                    <p class="text-sm font-bold">Keranjang masih kosong.</p>
                </div>
            </template>
            <div x-show="cart.length > 0">
                <div class="mb-4 bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-3">Pesanan</label>
                    <div class="space-y-3 max-h-48 overflow-y-auto hide-scrollbar">
                        <template x-for="item in cart" :key="item.id">
                            <div class="flex justify-between items-center">
                                <div class="flex-1 min-w-0 pr-2">
                                    <p class="text-[13px] font-bold text-slate-900 truncate" x-text="item.name"></p>
                                    <p class="text-[10px] font-bold text-amber-600" x-text="formatMoney(item.price) + ' x ' + item.qty"></p>
                                </div>
                                <p class="text-sm font-black text-slate-900" x-text="formatMoney(item.price * item.qty)"></p>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="mb-4 bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-3">Data Pelanggan (Wajib)</label>
                    <input type="text" x-model="customerName" placeholder="Nama Lengkap" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-4 text-sm font-bold focus:ring-2 focus:ring-blue-500 mb-2 outline-none">
                </div>

                <div class="mb-4 bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-3">Lokasi Makan</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button @click="selectedTable = ''" :class="selectedTable === '' ? 'bg-amber-500 text-white' : 'bg-white border-slate-200'" class="flex items-center justify-center border rounded-xl px-2 py-3 w-full"><i class="fa-solid fa-bag-shopping mr-2 text-sm"></i><span class="text-xs font-bold">Bawa Pulang</span></button>
                        <template x-for="tbl in tables" :key="tbl.id">
                            <button @click="if(tbl.status === 'kosong') selectedTable = tbl.id" :disabled="tbl.status === 'terisi'" :class="{ 'bg-amber-500 text-white': selectedTable === tbl.id, 'bg-white': selectedTable !== tbl.id && tbl.status === 'kosong', 'bg-slate-50 opacity-50': tbl.status === 'terisi' }" class="flex flex-col items-center justify-center border rounded-xl px-2 py-2.5 w-full">
                                <span class="text-xs font-black mb-0.5" x-text="tbl.name"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="mb-4 bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-3">Metode Pembayaran</label>
                    <div class="grid grid-cols-3 gap-2">
                        <button @click="setPaymentMethod('cash')" :class="paymentMethod === 'cash' ? 'bg-amber-500 text-white' : 'bg-white text-slate-700'" class="py-3 border rounded-xl text-[11px] font-bold flex flex-col items-center gap-1.5"><i class="fa-solid fa-money-bill-wave text-lg" :class="paymentMethod === 'cash' ? 'text-white' : 'text-emerald-500'"></i> Tunai</button>
                        <button @click="setPaymentMethod('qris')" :class="paymentMethod === 'qris' ? 'bg-amber-500 text-white' : 'bg-white text-slate-700'" class="py-3 border rounded-xl text-[11px] font-bold flex flex-col items-center gap-1.5"><i class="fa-solid fa-qrcode text-lg" :class="paymentMethod === 'qris' ? 'text-white' : 'text-blue-500'"></i> QRIS</button>
                        <button @click="setPaymentMethod('transfer')" :class="paymentMethod === 'transfer' ? 'bg-amber-500 text-white' : 'bg-white text-slate-700'" class="py-3 border rounded-xl text-[11px] font-bold flex flex-col items-center gap-1.5"><i class="fa-solid fa-building-columns text-lg" :class="paymentMethod === 'transfer' ? 'text-white' : 'text-purple-500'"></i> Transfer</button>
                    </div>
                </div>

                <div x-cloak x-show="paymentMethod === 'cash'" class="bg-white rounded-2xl p-4 border mb-4">
                    <div class="relative mb-3">
                        <span class="absolute left-4 top-1/2 transform -translate-y-1/2 text-slate-400 font-bold text-sm">Rp</span>
                        <input type="number" x-model.number="cash" class="w-full bg-slate-50 border rounded-xl py-3 pl-11 pr-4 text-xl font-black text-right" placeholder="0">
                    </div>
                    <div class="flex gap-2">
                        <button @click="cash = cartTotal()" class="flex-1 bg-slate-100 py-2 rounded-xl text-[11px] font-bold">Pas</button>
                        <button @click="cash = 50000" class="flex-1 bg-slate-100 py-2 rounded-xl text-[11px] font-bold">50k</button>
                        <button @click="cash = 100000" class="flex-1 bg-slate-100 py-2 rounded-xl text-[11px] font-bold">100k</button>
                    </div>
                </div>

                <div x-cloak x-show="paymentMethod === 'qris'" class="bg-white rounded-2xl p-4 border mb-4 flex flex-col items-center justify-center text-center">
                    <img src="../assets/img/qris.jpg" alt="QRIS" class="w-48 h-auto rounded-xl shadow-sm mb-3 border border-slate-200">
                    <p class="text-[11px] font-bold text-slate-500">Pastikan pembayaran berhasil sebelum memproses.</p>
                </div>
            </div>
        </div>

        <div class="bg-white p-5 border-t border-slate-200 z-10 pb-safe">
            <div class="flex justify-between items-end mb-4">
                <div>
                    <span class="block text-[10px] font-bold text-slate-500 uppercase">Total Tagihan</span>
                    <span class="text-2xl font-black text-slate-900" x-text="formatMoney(cartTotal())"></span>
                </div>
                <div class="text-right" x-show="paymentMethod === 'cash'">
                    <span class="block text-[10px] font-bold text-slate-500 uppercase">Kembalian</span>
                    <span class="text-lg font-black" :class="change() >= 0 ? 'text-emerald-600' : 'text-red-500'" x-text="change() >= 0 ? formatMoney(change()) : 'Kurang'"></span>
                </div>
            </div>
            
            <button @click="processOrder()" :disabled="!canProceed() || isProcessing" class="w-full bg-amber-500 hover:bg-amber-600 text-[#131B2A] font-black py-4 rounded-2xl shadow-lg disabled:opacity-50">
                <i class="fa-solid fa-spinner fa-spin mr-2" x-show="isProcessing"></i>
                <span x-text="isProcessing ? 'Memproses Transaksi...' : 'Proses & Cetak Nota'"></span>
            </button>
        </div>
    </aside>
    
    <script>
        function posApp(productsList, categoriesList, tablesList, historyList, bestSellersList, settingData) {
            return {
                darkMode: localStorage.getItem('posDarkMode') === 'true',
                currentScreen: 'home', 
                products: productsList,
                categories: categoriesList,
                tables: tablesList,
                history: historyList,
                bestSellers: bestSellersList,
                settingForm: settingData || {},
                isSavingSettings: false,
                settingsSuccess: '',
                settingsError: '',
                activeCategory: 'all',
                cart: [],
                showCart: false,
                
                currentTime: '',
                currentDate: '',
                lastNotifId: 0,
                unreadCount: 0,
                showNotifs: false,
                notifsList: [],
                init() {
                    const updateTime = () => {
                        const now = new Date();
                        const optionsDate = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' };
                        const optionsTime = { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta' };
                        this.currentDate = new Intl.DateTimeFormat('id-ID', optionsDate).format(now);
                        this.currentTime = new Intl.DateTimeFormat('id-ID', optionsTime).format(now).replace(/\./g, ':');
                    };
                    updateTime();
                    setInterval(updateTime, 1000);
                    this.pollNotifications(true);
                    setInterval(() => this.pollNotifications(false), 5000);
                },
                markNotifsRead() {
                    fetch('../api/mark_notifications_read.php').then(() => {
                        this.unreadCount = 0;
                        this.notifsList.forEach(n => n.is_read = 1);
                    });
                },
                pollNotifications(isInitial) {
                    fetch('../api/get_notifications.php?last_id=' + this.lastNotifId)
                    .then(res => res.json())
                    .then(data => {
                        this.unreadCount = data.unread;
                        if (isInitial) {
                            this.notifsList = data.recent || []; if (data.recent && data.recent.length > 0) this.lastNotifId = data.recent[0].id;
                        } else {
                            if (data.new && data.new.length > 0) {
                                this.notifsList = [...data.new, ...this.notifsList].slice(0, 50); this.lastNotifId = data.new[0].id;
                                if (window.RINGTONE_CONFIG && window.RINGTONE_CONFIG.enabled) {
                                    const audio = new Audio(window.RINGTONE_CONFIG.source);
                                    audio.play().catch(e => console.log('Autoplay prevented', e));
                                }
                            }
                        }
                    });
                },
                
                customerName: '',
                selectedTable: '',
                paymentMethod: 'qris',
                cash: '',
                isProcessing: false,
                
                // For Expense Form
                expenseData: {
                    date: new Date().toISOString().split('T')[0],
                    title: '',
                    amount: '',
                    store_name: '',
                    store_phone: '',
                    store_address: ''
                },
                isSubmittingExpense: false,
                search: '',

                isDesktop() { return window.innerWidth >= 1024; },
                toggleDarkMode() { this.darkMode = !this.darkMode; localStorage.setItem('posDarkMode', this.darkMode); },
                getIconStyle(categoryName) {
                    const name = (categoryName || '').toLowerCase();
                    if (name.includes('kopi') && !name.includes('non')) return { bg: 'icon-gradient-coffee', icon: 'fa-mug-hot' };
                    if (name.includes('non')) return { bg: 'icon-gradient-noncoffee', icon: 'fa-glass-water' };
                    if (name.includes('ringan') || name.includes('snack')) return { bg: 'icon-gradient-snack', icon: 'fa-cookie-bite' };
                    return { bg: 'icon-gradient-food', icon: 'fa-burger' };
                },
                filteredProducts() { 
                    let result = this.products;
                    if (this.activeCategory !== 'all') {
                        result = result.filter(p => p.category_id == this.activeCategory);
                    }
                    if (this.search.trim() !== '') {
                        const query = this.search.toLowerCase();
                        result = result.filter(p => p.name.toLowerCase().includes(query) || p.category_name.toLowerCase().includes(query));
                    }
                    return result;
                },
                getItemQty(id) { const item = this.cart.find(i => i.id === id); return item ? item.qty : 0; },
                getLiveStock(id) {
                    const product = this.products.find(p => p.id == id);
                    if (!product) return 0;
                    return parseInt(product.stock) - this.getItemQty(id);
                },
                addToCart(product) { 
                    if (this.getLiveStock(product.id) <= 0) { alert('Stok habis!'); return; }
                    this.cart.push({ ...product, qty: 1 }); 
                    if(this.paymentMethod !== 'cash') this.cash = this.cartTotal(); 
                },
                updateQty(id, changeQty) {
                    if (changeQty > 0 && this.getLiveStock(id) <= 0) { alert('Stok tidak mencukupi!'); return; }
                    const index = this.cart.findIndex(i => i.id === id);
                    if (index > -1) { this.cart[index].qty += changeQty; if (this.cart[index].qty <= 0) this.cart.splice(index, 1); }
                    if(this.paymentMethod !== 'cash') this.cash = this.cartTotal();
                },
                totalItems() { return this.cart.reduce((sum, item) => sum + item.qty, 0); },
                cartTotal() { return this.cart.reduce((sum, item) => sum + (item.price * item.qty), 0); },
                formatMoney(amount) { return 'Rp ' + parseInt(amount).toLocaleString('id-ID'); },
                setPaymentMethod(method) { this.paymentMethod = method; this.cash = (method !== 'cash') ? this.cartTotal() : ''; },
                change() {
                    if(this.paymentMethod !== 'cash') return 0;
                    if(this.cash === '' || this.cash === null) return -1;
                    return parseInt(this.cash) - this.cartTotal();
                },
                canProceed() {
                    if(this.cart.length === 0 || this.customerName.trim() === '') return false;
                    if(this.paymentMethod === 'cash' && this.change() < 0) return false;
                    return true;
                },
                async processOrder() {
                    if (!this.canProceed() || this.isProcessing) return;
                    this.isProcessing = true;
                    if (this.paymentMethod !== 'cash') this.cash = this.cartTotal();

                    const payload = {
                        customer_type: 'manual', customer_name: this.customerName, customer_phone: '',
                        table_id: this.selectedTable, payment_method: this.paymentMethod,
                        total: this.cartTotal(), cash: this.cash, change: this.change() > 0 ? this.change() : 0,
                        items: this.cart.map(item => ({ id: item.id, qty: item.qty, price: item.price }))
                    };

                    try {
                        const response = await fetch('../api/process_order.php', {
                            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
                        });
                        const data = await response.json();
                        if (data.success) {
                            window.location.href = 'receipt.php?id=' + data.order_id;
                        } else {
                            alert('Gagal memproses pesanan: ' + data.message);
                            this.isProcessing = false;
                        }
                    } catch (e) {
                        alert('Terjadi kesalahan koneksi.');
                        this.isProcessing = false;
                    }
                },
                
                                async saveSettings() {
                    if (this.isSavingSettings) return;
                    this.isSavingSettings = true;
                    this.settingsSuccess = '';
                    this.settingsError = '';
                    
                    const formData = new FormData();
                    formData.append('store_name', this.settingForm.store_name || '');
                    formData.append('store_address', this.settingForm.store_address || '');
                    formData.append('store_phone', this.settingForm.store_phone || '');
                    formData.append('receipt_footer', this.settingForm.receipt_footer || '');
                    formData.append('printer_width', this.settingForm.printer_width || '58mm');
                    formData.append('print_method', this.settingForm.print_method || 'browser');
                    
                    if (this.$refs.storeLogoInput && this.$refs.storeLogoInput.files.length > 0) {
                        formData.append('store_logo', this.$refs.storeLogoInput.files[0]);
                    }

                    try {
                        const response = await fetch('../api/save_settings.php', {
                            method: 'POST',
                            body: formData
                        });
                        const result = await response.json();
                        if(result.success) {
                            this.settingsSuccess = result.message;
                            if (result.store_logo) {
                                this.settingForm.store_logo = result.store_logo;
                            }
                            if (this.$refs.storeLogoInput) this.$refs.storeLogoInput.value = '';
                            setTimeout(() => { this.settingsSuccess = ''; }, 3000);
                        } else {
                            this.settingsError = result.message;
                        }
                    } catch (error) {
                        this.settingsError = "Terjadi kesalahan jaringan.";
                    } finally {
                        this.isSavingSettings = false;
                    }
                },
                async submitExpense() {
                    if(this.isSubmittingExpense) return;
                    this.isSubmittingExpense = true;
                    
                    const formData = new FormData();
                    formData.append('expense_date', this.expenseData.date);
                    formData.append('title', this.expenseData.title);
                    formData.append('amount', this.expenseData.amount);
                    formData.append('store_name', this.expenseData.store_name);
                    formData.append('store_phone', this.expenseData.store_phone);
                    formData.append('store_address', this.expenseData.store_address);
                    
                    const fileInput = document.getElementById('expensePhoto');
                    if (fileInput && fileInput.files[0]) {
                        formData.append('photo', fileInput.files[0]);
                    }

                    try {
                        const response = await fetch('../api/save_expense.php', {
                            method: 'POST',
                            body: formData
                        });
                        const data = await response.json();
                        
                        if(data.success) {
                            alert('Pengeluaran berhasil dicatat!');
                            this.expenseData = { date: new Date().toISOString().split('T')[0], title: '', amount: '', store_name: '', store_phone: '', store_address: '' };
                            if (fileInput) fileInput.value = '';
                            this.currentScreen = 'home';
                        } else {
                            alert('Gagal mencatat: ' + data.message);
                        }
                    } catch (e) {
                        alert('Terjadi kesalahan koneksi saat mencatat pengeluaran.');
                    }
                    this.isSubmittingExpense = false;
                }
            }
        }
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('../sw.js')
                    .then(registration => {
                        console.log('SW registered: ', registration);
                    })
                    .catch(registrationError => {
                        console.log('SW registration failed: ', registrationError);
                    });
            });
        }
    </script>
    <?php
    $ringtone_enabled = $setting['ringtone_enabled'] ?? 0;
    $ringtone_source = $setting['ringtone_source'] ?? 'https://actions.google.com/sounds/v1/alarms/dinner_bell_triangle.ogg';
    ?>
    <script>
        window.RINGTONE_CONFIG = {
            enabled: <?php echo $ringtone_enabled ? 'true' : 'false'; ?>,
            source: '<?php echo $ringtone_source; ?>'
        };
    </script>
    <script src="../assets/js/fcm.js"></script>
</body>
</html>








