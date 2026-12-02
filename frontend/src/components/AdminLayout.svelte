<script>
  import { onMount } from 'svelte';
  import { appState, navigate, logoutUser, toggleDarkMode } from '../lib/stores.svelte.js';
  import { apiUrl, resolveUploadUrl } from '../lib/api.js';

  let { children } = $props();

  let nowDate = $state('');
  let nowTime = $state('');
  let notifOpen = $state(false);
  let notifications = $state([]);
  let unreadCount = $state(0);
  let quickQuery = $state('');

  const menuGroups = [
    {
      title: 'Pages',
      items: [
        { route: 'admin/dashboard', label: 'Dashboard', icon: 'fa-house' },
        { route: 'pos', label: 'Buka POS Kasir', icon: 'fa-cash-register' },
        { route: 'kitchen', label: 'Monitor Dapur', icon: 'fa-kitchen-set' },
        { route: 'admin/history', label: 'Riwayat Transaksi', icon: 'fa-receipt' },
      ],
    },
    {
      title: 'Katalog & Meja',
      items: [
        { route: 'admin/categories', label: 'Kategori Menu', icon: 'fa-layer-group' },
        { route: 'admin/products', label: 'Data Produk', icon: 'fa-mug-hot' },
        { route: 'admin/tables', label: 'Manajemen Meja', icon: 'fa-chair' },
        { route: 'admin/customers', label: 'Data Pelanggan', icon: 'fa-users' },
      ],
    },
    {
      title: 'Roastery & Produksi',
      items: [
        { route: 'admin/roasting', label: 'Mesin Roaster', icon: 'fa-fire-burner', badge: 'LIVE' },
      ],
    },
    {
      title: 'Keuangan & Sistem',
      items: [
        { route: 'admin/expenses', label: 'Pengeluaran', icon: 'fa-wallet' },
        { route: 'admin/reports', label: 'Laporan Keuangan', icon: 'fa-chart-line' },
        { route: 'admin/users', label: 'Data Pengguna', icon: 'fa-user-shield' },
        { route: 'admin/settings', label: 'Pengaturan', icon: 'fa-sliders' },
      ],
    },
  ];

  const pageTitles = {
    'admin/dashboard': 'Dashboard',
    'admin/history': 'Riwayat Transaksi',
    'admin/categories': 'Kategori Menu',
    'admin/products': 'Data Produk',
    'admin/tables': 'Manajemen Meja',
    'admin/customers': 'Data Pelanggan',
    'admin/roasting': 'Mesin Roaster',
    'admin/expenses': 'Pengeluaran',
    'admin/reports': 'Laporan Keuangan',
    'admin/users': 'Data Pengguna',
    'admin/settings': 'Pengaturan',
  };

  function updateClock() {
    const now = new Date();
    nowDate = new Intl.DateTimeFormat('id-ID', {
      weekday: 'short',
      day: 'numeric',
      month: 'short',
      year: 'numeric',
      timeZone: 'Asia/Jakarta',
    }).format(now);
    nowTime = new Intl.DateTimeFormat('id-ID', {
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      timeZone: 'Asia/Jakarta',
    })
      .format(now)
      .replace(/\./g, ':');
  }

  async function fetchNotifications() {
    try {
      const res = await fetch(apiUrl('/api/get_notifications.php?last_id=0'), { credentials: 'same-origin' });
      const data = await res.json();
      if (data && Array.isArray(data.recent)) {
        notifications = data.recent.slice(0, 12);
        unreadCount = Number(data.unread) || 0;
      }
    } catch (e) {}
  }

  async function markAllRead() {
    try {
      await fetch(apiUrl('/api/mark_notifications_read.php'), { method: 'POST', credentials: 'same-origin' });
      unreadCount = 0;
      notifications = notifications.map((n) => ({ ...n, is_read: 1 }));
    } catch (e) {}
  }

  function handleQuickSearch(e) {
    if (e.key === 'Enter' && quickQuery.trim()) {
      const q = quickQuery.trim().toLowerCase();
      for (const g of menuGroups) {
        const hit = g.items.find((i) => i.label.toLowerCase().includes(q));
        if (hit) {
          navigate(hit.route);
          quickQuery = '';
          return;
        }
      }
    }
  }

  onMount(() => {
    updateClock();
    fetchNotifications();
    const clockTimer = setInterval(updateClock, 1000);
    const notifTimer = setInterval(fetchNotifications, 15000);
    return () => {
      clearInterval(clockTimer);
      clearInterval(notifTimer);
    };
  });
</script>

<div class="min-h-screen bg-[#f8f9fa] dark:bg-slate-950 text-slate-800 dark:text-slate-100 flex">
  <!-- Mobile Backdrop -->
  {#if appState.sidebarOpen}
    <button
      aria-label="Tutup menu"
      onclick={() => (appState.sidebarOpen = false)}
      class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 lg:hidden"
    ></button>
  {/if}

  <!-- SIDEBAR (Svelte Soft UI) -->
  <aside
    class="fixed lg:sticky top-0 left-0 z-50 h-screen w-[264px] shrink-0 bg-[#f8f9fa] dark:bg-slate-950 border-r border-slate-200/70 dark:border-slate-800/80 flex flex-col transition-transform duration-300 no-print
    {appState.sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'}"
  >
    <!-- Brand -->
    <div class="px-5 py-5 flex items-center justify-between">
      <button onclick={() => navigate('admin/dashboard')} class="flex items-center gap-3 text-left group">
        {#if appState.setting.store_logo}
          <img
            src={resolveUploadUrl(appState.setting.store_logo, 'settings')}
            alt="Logo"
            class="w-10 h-10 rounded-xl object-cover shadow-md border border-white/50"
          />
        {:else}
          <div class="w-10 h-10 rounded-xl svelte-gradient-primary text-white flex items-center justify-center shadow-lg shadow-orange-500/25 group-hover:scale-105 transition-transform">
            <i class="fa-solid fa-fire-flame-curved text-lg"></i>
          </div>
        {/if}
        <div class="leading-tight">
          <div class="text-sm font-black tracking-tight text-slate-800 dark:text-white flex items-center gap-1.5">
            <span>{appState.setting.store_name || 'KasirKita'}</span>
          </div>
          <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#ff3e00]">Svelte Soft UI</span>
        </div>
      </button>
      <button onclick={() => (appState.sidebarOpen = false)} class="lg:hidden text-slate-400 hover:text-slate-600 p-1">
        <i class="fa-solid fa-xmark text-lg"></i>
      </button>
    </div>

    <div class="mx-5 h-px bg-gradient-to-r from-transparent via-slate-300/70 dark:via-slate-700/70 to-transparent mb-2"></div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto px-3.5 py-2 space-y-5">
      {#each menuGroups as group}
        <div>
          <div class="px-3 mb-2 text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
            {group.title}
          </div>
          <div class="space-y-1">
            {#each group.items as item}
              {@const active = appState.route === item.route}
              <button
                onclick={() => navigate(item.route)}
                class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition-all duration-150
                {active
                  ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm border border-slate-100 dark:border-slate-800'
                  : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-white/60 dark:hover:bg-slate-900/50'}"
              >
                <div class="flex items-center gap-3">
                  <span
                    class="w-8 h-8 rounded-xl flex items-center justify-center text-xs transition-all
                    {active
                      ? 'svelte-gradient-primary text-white shadow-md shadow-orange-500/25'
                      : 'bg-white dark:bg-slate-900 text-slate-500 dark:text-slate-400 shadow-xs border border-slate-100 dark:border-slate-800'}"
                  >
                    <i class="fa-solid {item.icon}"></i>
                  </span>
                  <span>{item.label}</span>
                </div>
                {#if item.badge}
                  <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                    {item.badge}
                  </span>
                {/if}
              </button>
            {/each}
          </div>
        </div>
      {/each}
    </nav>

    <!-- Bottom Promo & Logout -->
    <div class="p-4 space-y-2.5">
      <div class="rounded-2xl p-4 text-white relative overflow-hidden svelte-gradient-primary shadow-lg shadow-orange-500/20">
        <div class="relative z-10">
          <div class="w-8 h-8 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center mb-2.5">
            <i class="fa-solid fa-mug-saucer text-sm"></i>
          </div>
          <p class="text-xs font-black">Butuh Flyer / Panduan?</p>
          <p class="text-[10px] text-white/80 mt-0.5 mb-3">Lihat materi promosi & fitur lengkap KasirKita.</p>
          <a
            href={apiUrl('/flyer.html')}
            target="_blank"
            class="block text-center w-full py-1.5 bg-white text-slate-900 rounded-xl text-[11px] font-extrabold hover:bg-orange-50 transition"
          >
            Buka Flyer Promo
          </a>
        </div>
      </div>

      <button
        onclick={logoutUser}
        class="w-full py-2.5 px-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30 text-xs font-bold flex items-center justify-center gap-2 transition"
      >
        <i class="fa-solid fa-right-from-bracket"></i>
        <span>Keluar Akun</span>
      </button>
    </div>
  </aside>

  <!-- MAIN CONTENT WRAPPER -->
  <div class="flex-1 min-w-0 flex flex-col">
    <!-- Top Navbar -->
    <header class="sticky top-0 z-30 bg-[#f8f9fa]/85 dark:bg-slate-950/85 backdrop-blur-md px-4 sm:px-7 py-4 flex items-center justify-between gap-4 border-b border-slate-200/40 dark:border-slate-800/50 no-print">
      <div class="flex items-center gap-3">
        <button
          onclick={() => (appState.sidebarOpen = true)}
          class="lg:hidden w-10 h-10 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300"
        >
          <i class="fa-solid fa-bars"></i>
        </button>
        <div>
          <div class="text-[11px] font-semibold text-slate-400">
            Pages / <span class="text-slate-700 dark:text-slate-200 font-bold">{pageTitles[appState.route] || 'Dashboard'}</span>
          </div>
          <h2 class="text-lg sm:text-xl font-black text-slate-800 dark:text-white tracking-tight">
            {pageTitles[appState.route] || 'Dashboard'}
          </h2>
        </div>
      </div>

      <div class="flex items-center gap-2.5 sm:gap-3">
        <!-- Quick Jump Search -->
        <div class="hidden md:flex items-center bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs shadow-xs w-52 focus-within:border-[#ff3e00] transition">
          <i class="fa-solid fa-magnifying-glass text-slate-400 mr-2"></i>
          <input
            type="text"
            bind:value={quickQuery}
            onkeydown={handleQuickSearch}
            placeholder="Cari menu & Enter..."
            class="bg-transparent outline-none w-full text-slate-700 dark:text-slate-200 font-medium"
          />
        </div>

        <!-- Clock Pill -->
        <div class="hidden sm:flex items-center gap-2 px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-[11px] font-bold shadow-xs">
          <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
          <span class="text-slate-500 dark:text-slate-400">{nowDate}</span>
          <span class="text-[#ff3e00] font-black">{nowTime}</span>
        </div>

        <!-- Notifications -->
        <div class="relative">
          <button
            onclick={() => (notifOpen = !notifOpen)}
            class="w-10 h-10 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 hover:border-[#ff3e00] transition relative"
          >
            <i class="fa-solid fa-bell"></i>
            {#if unreadCount > 0}
              <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-[#ff3e00] text-white text-[9px] font-black flex items-center justify-center">
                {unreadCount}
              </span>
            {/if}
          </button>

          {#if notifOpen}
            <div class="absolute right-0 mt-2 w-80 bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden z-50">
              <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <span class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200">Notifikasi</span>
                <button onclick={markAllRead} class="text-[11px] font-bold text-[#ff3e00] hover:underline">Tandai Dibaca</button>
              </div>
              <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                {#if notifications.length === 0}
                  <div class="p-6 text-center text-xs text-slate-400">Belum ada notifikasi baru.</div>
                {:else}
                  {#each notifications as n}
                    <div class="p-3 text-xs {n.is_read == 0 ? 'bg-orange-50/50 dark:bg-orange-950/20' : ''}">
                      <p class="font-semibold text-slate-700 dark:text-slate-200 leading-snug">{n.message}</p>
                      <span class="text-[10px] text-slate-400 mt-1 block">{n.created_at}</span>
                    </div>
                  {/each}
                {/if}
              </div>
            </div>
          {/if}
        </div>

        <!-- Dark Mode Toggle -->
        <button
          onclick={toggleDarkMode}
          aria-label="Toggle tema"
          class="w-10 h-10 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-600 dark:text-amber-400 hover:border-[#ff3e00] transition"
        >
          <i class="fa-solid {appState.darkMode ? 'fa-sun' : 'fa-moon'}"></i>
        </button>

        <!-- User Pill -->
        <div class="hidden sm:flex items-center gap-2 pl-2 pr-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
          <div class="w-7 h-7 rounded-lg svelte-gradient-primary text-white flex items-center justify-center text-xs font-black">
            {(appState.user?.name || 'A')[0].toUpperCase()}
          </div>
          <span class="text-xs font-bold text-slate-700 dark:text-slate-200">{appState.user?.name || 'Admin'}</span>
        </div>
      </div>
    </header>

    <!-- Page Body -->
    <main class="flex-1 px-4 sm:px-7 pb-10 pt-4">
      {@render children()}
    </main>
  </div>
</div>
