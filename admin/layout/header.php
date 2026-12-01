<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}
require_once '../config.php';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id" x-data="globalApp()" x-init="initApp()" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KasirKita - Soft UI Admin Dashboard</title>
    <script>
        function globalApp() {
            return {
                darkMode: localStorage.getItem('theme') === 'dark',
                currentTime: '',
                currentDate: '',
                sidebarOpen: false,
                initApp() {
                    this.$watch('darkMode', val => localStorage.setItem('theme', val ? 'dark' : 'light'));
                    const updateTime = () => {
                        const now = new Date();
                        const optionsDate = { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' };
                        const optionsTime = { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta' };
                        this.currentDate = new Intl.DateTimeFormat('id-ID', optionsDate).format(now);
                        this.currentTime = new Intl.DateTimeFormat('id-ID', optionsTime).format(now).replace(/\./g, ':');
                    };
                    updateTime();
                    setInterval(updateTime, 1000);
                }
            }
        }
    </script>
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        softpink: '#cb0c9f',
                        softpurple: '#7928ca',
                        softdark: '#141727'
                    },
                    boxShadow: {
                        'soft-xl': '0 20px 27px 0 rgba(0, 0, 0, 0.05)',
                        'soft-md': '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8f9fa; }
        [x-cloak] { display: none !important; }
        
        .soft-gradient-primary {
            background: linear-gradient(310deg, #7928ca 0%, #ff0080 100%);
        }
        .soft-gradient-dark {
            background: linear-gradient(310deg, #141727 0%, #3a416f 100%);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
        
        /* DARK MODE OVERRIDES */
        html.dark body { background-color: #0f172a !important; color: #f8fafc !important; }
        html.dark .bg-slate-50, html.dark .bg-gray-50 { background-color: #0f172a !important; }
        html.dark .bg-white { background-color: #1e293b !important; border-color: #334155 !important; }
        html.dark .border-slate-100, html.dark .border-slate-200 { border-color: #334155 !important; }
        html.dark .text-slate-800, html.dark .text-slate-700 { color: #f8fafc !important; }
        html.dark .text-slate-500, html.dark .text-slate-400 { color: #94a3b8 !important; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800 transition-colors duration-200">
    
    <!-- SOFT UI DASHBOARD FLOATING SIDEBAR -->
    <aside class="w-64 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-3xl my-4 ml-4 h-[calc(100vh-2rem)] flex flex-col hidden md:flex z-30 transition-all duration-300 shadow-xl shadow-slate-200/50 dark:shadow-none">
        
        <!-- Logo Header -->
        <div class="px-6 py-5 flex items-center gap-3 border-b border-slate-100 dark:border-slate-800/80">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white text-sm shadow-md shadow-pink-500/30 shrink-0 soft-gradient-primary">
                <i class="fa-solid fa-cash-register"></i>
            </div>
            <div class="flex flex-col">
                <span class="text-sm font-black text-slate-800 dark:text-white tracking-tight uppercase leading-none">KasirKita</span>
                <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mt-1">Soft UI POS</span>
            </div>
        </div>
        
        <!-- Navigation Menu -->
        <div class="px-4 py-4 flex-1 overflow-y-auto hide-scrollbar space-y-1">
            
            <!-- Section: Pages -->
            <p class="px-4 text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2 mt-2">Pages</p>
            
            <!-- Dashboard -->
            <a href="index.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'index.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'index.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-house"></i>
                </div>
                <span class="text-xs">Dashboard</span>
            </a>

            <!-- POS Kasir -->
            <a href="pos.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'pos.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'pos.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-cash-register"></i>
                </div>
                <span class="text-xs">Buka POS Kasir</span>
            </a>

            <!-- Riwayat Transaksi -->
            <a href="history.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'history.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'history.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <span class="text-xs">Riwayat Transaksi</span>
            </a>

            <!-- Section: Resto & Katalog -->
            <p class="px-4 text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2 mt-4">Katalog & Meja</p>

            <!-- Kategori Menu -->
            <a href="categories.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'categories.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'categories.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <span class="text-xs">Kategori Menu</span>
            </a>

            <!-- Data Produk -->
            <a href="products.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'products.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'products.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                <span class="text-xs">Data Produk</span>
            </a>

            <!-- Manajemen Meja -->
            <a href="tables.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'tables.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'tables.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-chair"></i>
                </div>
                <span class="text-xs">Manajemen Meja</span>
            </a>

            <!-- Pelanggan -->
            <a href="customers.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'customers.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'customers.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-users"></i>
                </div>
                <span class="text-xs">Data Pelanggan</span>
            </a>

                        <!-- Section: Roastery & Produksi -->
            <p class="px-4 text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2 mt-4">Roastery & Produksi</p>

            <!-- Mesin Roaster -->
            <a href="roasting.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'roasting.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'roasting.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-fire-burner"></i>
                </div>
                <span class="text-xs">Mesin Roaster</span>
            </a>

            <!-- Section: Keuangan -->
            <p class="px-4 text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2 mt-4">Keuangan & Laporan</p>

            <!-- Pengeluaran -->
            <a href="expenses.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'expenses.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'expenses.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <span class="text-xs">Pengeluaran</span>
            </a>

            <!-- Laporan -->
            <a href="reports.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'reports.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'reports.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
                <span class="text-xs">Laporan PDF</span>
            </a>

            <!-- Section: Account Pages -->
            <p class="px-4 text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2 mt-4">Account Pages</p>

            <!-- Pengguna -->
            <a href="users.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'users.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'users.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-user-gear"></i>
                </div>
                <span class="text-xs">Pengguna</span>
            </a>

            <!-- Pengaturan -->
            <a href="settings.php" class="flex items-center px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo $currentPage == 'settings.php' ? 'bg-white dark:bg-slate-800 shadow-md shadow-slate-200/70 dark:shadow-none text-slate-800 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/50 font-semibold'; ?>">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 text-xs shrink-0 <?php echo $currentPage == 'settings.php' ? 'soft-gradient-primary text-white shadow-md shadow-pink-500/20' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-700'; ?>">
                    <i class="fa-solid fa-gear"></i>
                </div>
                <span class="text-xs">Pengaturan</span>
            </a>

            <!-- BOTTOM CARD (NEED HELP? / DOKUMENTASI) - EXACT SOFT UI STYLE -->
            <div class="pt-3 pb-2">
                <div class="bg-gradient-to-br from-slate-100 to-slate-200/90 dark:from-slate-800 dark:to-slate-800/80 rounded-2xl p-4 text-center border border-slate-200/80 dark:border-slate-700 relative overflow-hidden shadow-sm">
                    <div class="w-9 h-9 rounded-xl bg-white dark:bg-slate-700 shadow-sm flex items-center justify-center mx-auto mb-2 text-pink-500">
                        <i class="fa-solid fa-diamond text-sm"></i>
                    </div>
                    <h5 class="text-xs font-bold text-slate-800 dark:text-white">Need help?</h5>
                    <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">Please check our docs</p>
                    <a href="settings.php" class="mt-3 block w-full py-2 bg-white dark:bg-slate-900 text-slate-800 dark:text-white rounded-xl text-[10px] font-black uppercase tracking-wider shadow-sm hover:bg-slate-50 transition active:scale-95">
                        DOCUMENTATION
                    </a>
                </div>
            </div>

            <!-- Logout Link -->
            <a href="../logout.php" class="flex items-center px-4 py-2 text-red-500 hover:text-red-600 text-xs font-bold transition">
                <i class="fa-solid fa-arrow-right-from-bracket mr-2"></i> Log Out
            </a>
            
        </div>
    </aside>

    <!-- TOAST NOTIFICATION -->
    <?php 
    if(isset($_SESSION['success'])): 
        try {
            $pdo->prepare("INSERT INTO notifications (message, type) VALUES (?, 'success')")->execute([$_SESSION['success']]);
        } catch(Exception $e) {}
    ?>
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)" class="fixed top-6 right-6 z-50 bg-emerald-500 text-white px-5 py-3 rounded-2xl shadow-xl flex items-center gap-3 transition-all" x-transition>
        <i class="fa-solid fa-circle-check text-lg"></i>
        <div>
            <h4 class="font-bold text-xs uppercase tracking-wider">Berhasil</h4>
            <p class="text-xs"><?php echo $_SESSION['success']; ?></p>
        </div>
    </div>
    <?php unset($_SESSION['success']); endif; ?>

    <?php 
    if(isset($_SESSION['error'])): 
        try {
            $pdo->prepare("INSERT INTO notifications (message, type) VALUES (?, 'error')")->execute([$_SESSION['error']]);
        } catch(Exception $e) {}
    ?>
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="fixed top-6 right-6 z-50 bg-red-500 text-white px-5 py-3 rounded-2xl shadow-xl flex items-center gap-3 transition-all" x-transition>
        <i class="fa-solid fa-triangle-exclamation text-lg"></i>
        <div>
            <h4 class="font-bold text-xs uppercase tracking-wider">Gagal</h4>
            <p class="text-xs"><?php echo $_SESSION['error']; ?></p>
        </div>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden relative">
        
        <!-- SOFT UI TOP NAVBAR -->
        <header class="px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 z-10">
            
            <!-- Breadcrumbs & Page Title -->
            <nav aria-label="breadcrumb">
                <ol class="flex items-center text-xs text-slate-400 dark:text-slate-500 space-x-1">
                    <li><a href="index.php" class="hover:text-slate-700 dark:hover:text-slate-300">Pages</a></li>
                    <li>/</li>
                    <li class="capitalize text-slate-700 dark:text-slate-300 font-bold"><?php echo str_replace(['.php', '_'], ['', ' '], $currentPage); ?></li>
                </ol>
                <h6 class="text-lg font-black text-slate-800 dark:text-white capitalize tracking-tight mt-0.5">
                    <?php echo $currentPage == 'index.php' ? 'Dashboard' : ucfirst(str_replace(['.php', '_'], ['', ' '], $currentPage)); ?>
                </h6>
            </nav>
            
            <!-- Navbar Right: Search, Clock, Notification & User -->
            <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                
                <!-- Search Input (Soft UI style) -->
                <div class="relative w-44 sm:w-56">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" placeholder="Type here..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm focus:outline-none focus:ring-2 focus:ring-pink-500 text-slate-700 dark:text-slate-200 transition">
                </div>

                <!-- Live Clock -->
                <div class="hidden lg:flex items-center gap-2 bg-white dark:bg-slate-800 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 shadow-sm text-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="font-bold text-slate-500 dark:text-slate-300" x-text="currentDate"></span>
                    <span class="font-black text-pink-600 dark:text-pink-400" x-text="currentTime"></span>
                </div>

                <!-- Notification Bell -->
                <div class="relative" x-data="notificationManager()" x-init="initNotif()">
                    <button @click="toggleDropdown()" class="w-9 h-9 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-500 hover:text-pink-600 transition shadow-sm relative">
                        <i class="fa-solid fa-bell text-xs"></i>
                        <span x-cloak x-show="unreadCount > 0" x-text="unreadCount > 99 ? '99+' : unreadCount" class="absolute -top-1 -right-1 bg-pink-500 text-white text-[9px] font-bold h-4 min-w-[16px] px-1 rounded-full flex items-center justify-center border border-white"></span>
                    </button>
                    
                    <!-- Dropdown -->
                    <div x-cloak x-show="open" @click.away="open = false" class="absolute right-0 mt-3 w-80 bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-800 z-50 overflow-hidden" x-transition>
                        <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50 dark:bg-slate-950">
                            <h3 class="font-bold text-xs text-slate-800 dark:text-slate-200 uppercase tracking-wider">Notifikasi</h3>
                            <button @click="markAllRead()" class="text-[10px] font-bold text-pink-600 hover:underline uppercase tracking-wider">Tandai Dibaca</button>
                        </div>
                        <div class="max-h-80 overflow-y-auto">
                            <template x-for="notif in list" :key="notif.id">
                                <div class="p-3 border-b border-slate-50 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition flex gap-3" :class="notif.is_read == 0 ? 'bg-pink-50/30' : ''">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 mt-0.5 text-xs" :class="notif.type === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600'">
                                        <i class="fa-solid" :class="notif.type === 'success' ? 'fa-check' : 'fa-exclamation'"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-slate-700 dark:text-slate-300" x-text="notif.message"></p>
                                        <p class="text-[9px] text-slate-400 mt-0.5 font-mono" x-text="notif.created_at"></p>
                                    </div>
                                </div>
                            </template>
                            <div x-show="list.length === 0" class="p-6 text-center text-slate-400 text-xs font-semibold">Belum ada notifikasi.</div>
                        </div>
                    </div>
                </div>

                <!-- Dark Mode Toggle -->
                <button @click="darkMode = !darkMode" class="w-9 h-9 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-500 hover:text-slate-800 transition shadow-sm">
                    <i class="fa-solid text-xs" :class="darkMode ? 'fa-sun text-yellow-500' : 'fa-moon'"></i>
                </button>

                <!-- User Profile / Sign In -->
                <a href="users.php" class="flex items-center gap-2 text-xs font-bold text-slate-600 dark:text-slate-300 hover:text-pink-600 transition pl-1">
                    <i class="fa-solid fa-user text-xs"></i>
                    <span class="hidden md:inline"><?php echo htmlspecialchars($_SESSION['name'] ?? 'Admin'); ?></span>
                </a>

            </div>
        </header>

        <!-- Main Scrollable Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto px-6 pb-8">
