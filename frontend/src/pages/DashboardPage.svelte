<script>
  import { onMount } from 'svelte';
  import { Chart, registerables } from 'chart.js';
  import { apiGet, formatRp } from '../lib/api.js';
  import { appState, navigate, notify } from '../lib/stores.svelte.js';

  Chart.register(...registerables);

  let loading = $state(true);
  let stats = $state({
    total_sales_today: 0,
    total_orders_today: 0,
    total_sales_month: 0,
    expense_today: 0,
    expense_month: 0,
    net_profit_month: 0,
    total_products: 0,
    total_customers: 0,
    roasting_today_kg: 0,
    roasting_today_batches: 0,
    online_roasters: 0,
  });
  let charts = $state({
    last7_labels: [],
    last7_sales: [],
    last7_orders: [],
    overview_labels: [],
    overview_sales: [],
    overview_expenses: [],
  });
  let bestSellers = $state([]);
  let recentOrders = $state([]);

  let activeUsersCanvas = $state(null);
  let salesOverviewCanvas = $state(null);
  let barChart = null;
  let lineChart = null;

  async function loadDashboard() {
    loading = true;
    try {
      const res = await apiGet('dashboard');
      if (res.success) {
        stats = res.stats;
        charts = res.charts;
        bestSellers = res.best_sellers || [];
        recentOrders = res.recent_orders || [];
      } else {
        notify(res.message || 'Gagal memuat dashboard', 'error');
      }
    } catch (e) {
      notify('Koneksi ke dashboard API gagal.', 'error');
    } finally {
      loading = false;
    }
  }

  $effect(() => {
    const isDark = appState.darkMode;
    const labels7 = charts.last7_labels;
    const orders7 = charts.last7_orders;
    const labelsOv = charts.overview_labels;
    const salesOv = charts.overview_sales;
    const expOv = charts.overview_expenses;

    if (activeUsersCanvas && labels7.length > 0) {
      barChart?.destroy();
      barChart = new Chart(activeUsersCanvas.getContext('2d'), {
        type: 'bar',
        data: {
          labels: labels7,
          datasets: [
            {
              label: 'Transaksi',
              data: orders7,
              backgroundColor: '#ffffff',
              borderRadius: 6,
              barThickness: 10,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: {
              beginAtZero: true,
              grid: { color: 'rgba(255,255,255,0.12)', drawBorder: false },
              ticks: { color: 'rgba(255,255,255,0.75)', font: { size: 10 }, precision: 0 },
            },
            x: {
              grid: { display: false },
              ticks: { color: 'rgba(255,255,255,0.8)', font: { size: 10 } },
            },
          },
        },
      });
    }

    if (salesOverviewCanvas && labelsOv.length > 0) {
      lineChart?.destroy();
      const ctx = salesOverviewCanvas.getContext('2d');
      const gradSales = ctx.createLinearGradient(0, 0, 0, 260);
      gradSales.addColorStop(0, 'rgba(255, 62, 0, 0.28)');
      gradSales.addColorStop(1, 'rgba(255, 62, 0, 0.0)');

      const gradExp = ctx.createLinearGradient(0, 0, 0, 260);
      gradExp.addColorStop(0, 'rgba(121, 40, 202, 0.2)');
      gradExp.addColorStop(1, 'rgba(121, 40, 202, 0.0)');

      lineChart = new Chart(ctx, {
        type: 'line',
        data: {
          labels: labelsOv,
          datasets: [
            {
              label: 'Omzet Penjualan',
              data: salesOv,
              borderColor: '#ff3e00',
              backgroundColor: gradSales,
              borderWidth: 3,
              tension: 0.4,
              fill: true,
              pointRadius: 3,
              pointBackgroundColor: '#ff3e00',
            },
            {
              label: 'Pengeluaran',
              data: expOv,
              borderColor: '#7928ca',
              backgroundColor: gradExp,
              borderWidth: 2.5,
              tension: 0.4,
              fill: true,
              pointRadius: 3,
              pointBackgroundColor: '#7928ca',
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: true,
              position: 'top',
              align: 'end',
              labels: {
                boxWidth: 10,
                color: isDark ? '#cbd5e1' : '#475569',
                font: { size: 11, weight: 'bold' },
              },
            },
          },
          scales: {
            y: {
              beginAtZero: true,
              grid: { color: isDark ? 'rgba(255,255,255,0.08)' : '#f1f5f9', drawBorder: false },
              ticks: {
                color: isDark ? '#94a3b8' : '#64748b',
                font: { size: 10 },
                callback: (v) => 'Rp ' + (Number(v) / 1000).toLocaleString('id-ID') + 'k',
              },
            },
            x: {
              grid: { display: false },
              ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 11 } },
            },
          },
        },
      });
    }
  });

  onMount(() => {
    loadDashboard();
    return () => {
      barChart?.destroy();
      lineChart?.destroy();
    };
  });
</script>

<div class="space-y-6">
  <!-- TOP 4 KPI CARDS -->
  <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
    <div class="svelte-card bg-white dark:bg-slate-900 p-4 border border-slate-100 dark:border-slate-800 flex items-center justify-between">
      <div>
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Omzet Hari Ini</span>
        <div class="flex items-baseline gap-2 mt-1">
          <h3 class="text-xl font-black text-slate-800 dark:text-white">{formatRp(stats.total_sales_today)}</h3>
        </div>
        <span class="text-[11px] font-bold text-emerald-500">Live Penjualan</span>
      </div>
      <div class="w-12 h-12 rounded-xl svelte-gradient-primary text-white flex items-center justify-center text-lg shadow-md shadow-orange-500/20">
        <i class="fa-solid fa-coins"></i>
      </div>
    </div>

    <div class="svelte-card bg-white dark:bg-slate-900 p-4 border border-slate-100 dark:border-slate-800 flex items-center justify-between">
      <div>
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Order Hari Ini</span>
        <div class="flex items-baseline gap-2 mt-1">
          <h3 class="text-xl font-black text-slate-800 dark:text-white">{stats.total_orders_today} Struk</h3>
        </div>
        <span class="text-[11px] font-bold text-orange-500">Total Pelanggan: {stats.total_customers}</span>
      </div>
      <div class="w-12 h-12 rounded-xl svelte-gradient-primary text-white flex items-center justify-center text-lg shadow-md shadow-orange-500/20">
        <i class="fa-solid fa-receipt"></i>
      </div>
    </div>

    <div class="svelte-card bg-white dark:bg-slate-900 p-4 border border-slate-100 dark:border-slate-800 flex items-center justify-between">
      <div>
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Laba Bulan Ini</span>
        <div class="flex items-baseline gap-2 mt-1">
          <h3 class="text-xl font-black text-slate-800 dark:text-white">{formatRp(stats.net_profit_month)}</h3>
        </div>
        <span class="text-[11px] font-bold text-purple-500">Biaya: {formatRp(stats.expense_month)}</span>
      </div>
      <div class="w-12 h-12 rounded-xl svelte-gradient-primary text-white flex items-center justify-center text-lg shadow-md shadow-orange-500/20">
        <i class="fa-solid fa-wallet"></i>
      </div>
    </div>

    <div class="svelte-card bg-white dark:bg-slate-900 p-4 border border-slate-100 dark:border-slate-800 flex items-center justify-between">
      <div>
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Omzet Bulan Ini</span>
        <div class="flex items-baseline gap-2 mt-1">
          <h3 class="text-xl font-black text-slate-800 dark:text-white">{formatRp(stats.total_sales_month)}</h3>
        </div>
        <span class="text-[11px] font-bold text-sky-500">{stats.total_products} Menu Aktif</span>
      </div>
      <div class="w-12 h-12 rounded-xl svelte-gradient-primary text-white flex items-center justify-center text-lg shadow-md shadow-orange-500/20">
        <i class="fa-solid fa-cart-shopping"></i>
      </div>
    </div>
  </div>

  <!-- ROASTER MACHINE MONITORING STRIP -->
  <div class="rounded-2xl p-4 bg-gradient-to-r from-orange-500/10 via-pink-500/10 to-purple-600/10 border border-orange-500/25 flex flex-col sm:flex-row items-center justify-between gap-4">
    <div class="flex items-center gap-3.5">
      <div class="w-11 h-11 rounded-xl svelte-gradient-primary text-white flex items-center justify-center text-base shadow-md shadow-orange-500/25 shrink-0">
        <i class="fa-solid fa-fire-burner"></i>
      </div>
      <div>
        <div class="flex items-center gap-2 flex-wrap">
          <h4 class="text-sm font-black text-slate-800 dark:text-white">Monitoring Mesin Roaster (Pratter • SAS • ALBA)</h4>
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black
            {stats.online_roasters > 0
              ? 'bg-emerald-500 text-white'
              : 'bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400'}">
            {stats.online_roasters > 0 ? `${stats.online_roasters} Mesin Online` : 'Menunggu Sinyal'}
          </span>
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
          Hasil sangrai hari ini: <b class="text-[#ff3e00]">{Number(stats.roasting_today_kg).toFixed(1)} Kg</b> ({stats.roasting_today_batches} Batch selesai)
        </p>
      </div>
    </div>
    <button
      onclick={() => navigate('admin/roasting')}
      class="px-4 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-[#ff3e00] hover:text-[#ff3e00] text-xs font-extrabold transition flex items-center gap-2 shrink-0"
    >
      <span>Buka Mesin Roaster</span>
      <i class="fa-solid fa-arrow-right text-[10px]"></i>
    </button>
  </div>

  <!-- HERO ROW -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 svelte-card bg-white dark:bg-slate-900 p-6 border border-slate-100 dark:border-slate-800 flex flex-col md:flex-row items-center justify-between gap-6">
      <div class="flex-1 space-y-2.5">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#ff3e00]">Svelte 5 Reactive Architecture</span>
        <h3 class="text-xl font-black text-slate-800 dark:text-white">Soft UI Svelte KasirKita</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
          Navigasi instan tanpa reload halaman, terhubung real-time ke TiDB Cloud, sistem kasir POS cepat, monitor dapur, dan sinkronisasi mesin roaster.
        </p>
        <div class="pt-2 flex flex-wrap gap-2">
          <button
            onclick={() => navigate('pos')}
            class="px-4 py-2 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold shadow-md shadow-orange-500/20 flex items-center gap-2 hover:opacity-95 transition"
          >
            <i class="fa-solid fa-cash-register"></i> Buka POS Kasir
          </button>
          <button
            onclick={() => navigate('admin/reports')}
            class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition"
          >
            Laporan Keuangan
          </button>
        </div>
      </div>

      <div class="w-full md:w-52 h-44 rounded-2xl svelte-gradient-primary flex items-center justify-center shadow-lg shadow-orange-500/25 relative overflow-hidden shrink-0">
        <div class="absolute inset-0 opacity-20 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:12px_12px]"></div>
        <svg class="w-24 h-24 drop-shadow-[0_12px_14px_rgba(0,0,0,0.35)]" viewBox="0 0 120 120" fill="none">
          <path d="M60 15C60 15 76 35 76 70C76 75 74 85 70 90H50C46 85 44 75 44 70C44 35 60 15 60 15Z" fill="#FFFFFF"/>
          <path d="M60 15C64 22 68 30 70 36H50C52 30 56 22 60 15Z" fill="#FF3E00"/>
          <circle cx="60" cy="50" r="10" fill="#7928CA"/>
          <circle cx="60" cy="50" r="7" fill="#FDBA74"/>
          <path d="M46 65L30 82C29 83 31 87 34 87L44 85L46 65Z" fill="#FF3E00"/>
          <path d="M74 65L90 82C91 83 89 87 86 87L76 85L74 65Z" fill="#CB0C9F"/>
          <path d="M55 92C55 92 60 110 60 113C60 110 65 92 65 92H55Z" fill="#F59E0B"/>
        </svg>
      </div>
    </div>

    <div
      class="lg:col-span-5 svelte-card p-6 text-white relative overflow-hidden flex flex-col justify-between min-h-[200px]"
      style="background: linear-gradient(rgba(15, 23, 42, 0.78), rgba(15, 23, 42, 0.94)), url('https://images.unsplash.com/photo-1556742049-0a67c5574f73?auto=format&fit=crop&w=800&q=80') center/cover no-repeat;"
    >
      <div>
        <span class="px-2.5 py-0.5 rounded-full bg-orange-500/20 border border-orange-400/30 text-orange-300 text-[10px] font-black uppercase">Live Kitchen</span>
        <h4 class="text-lg font-black mt-3">Monitor Dapur & Barista</h4>
        <p class="text-xs text-slate-300 leading-relaxed mt-1.5">
          Pantau antrean pesanan masuk dari kasir secara instan lengkap dengan notifikasi suara dan status meja.
        </p>
      </div>
      <button
        onclick={() => navigate('kitchen')}
        class="inline-flex items-center gap-2 text-xs font-extrabold text-orange-300 hover:text-white transition pt-4"
      >
        <span>Buka Tampilan Dapur</span>
        <i class="fa-solid fa-arrow-right text-[10px]"></i>
      </button>
    </div>
  </div>

  <!-- CHARTS ROW -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Bar Chart -->
    <div class="lg:col-span-5 svelte-card bg-white dark:bg-slate-900 p-4 border border-slate-100 dark:border-slate-800 flex flex-col justify-between">
      <div class="rounded-xl p-4 soft-gradient-dark mb-4 shadow-md">
        <div class="h-[180px] relative">
          <canvas bind:this={activeUsersCanvas}></canvas>
        </div>
      </div>
      <div class="px-1">
        <h5 class="text-sm font-black text-slate-800 dark:text-white">Aktivitas 7 Hari Terakhir</h5>
        <p class="text-xs text-slate-500 dark:text-slate-400">Grafik jumlah transaksi harian</p>
        <div class="grid grid-cols-4 gap-2 mt-4 pt-3 border-t border-slate-100 dark:border-slate-800">
          <div>
            <span class="text-[10px] text-slate-400 font-bold uppercase">Pelanggan</span>
            <p class="text-sm font-black text-slate-800 dark:text-white">{stats.total_customers}</p>
          </div>
          <div>
            <span class="text-[10px] text-slate-400 font-bold uppercase">Order</span>
            <p class="text-sm font-black text-slate-800 dark:text-white">{stats.total_orders_today}</p>
          </div>
          <div>
            <span class="text-[10px] text-slate-400 font-bold uppercase">Produk</span>
            <p class="text-sm font-black text-slate-800 dark:text-white">{stats.total_products}</p>
          </div>
          <div>
            <span class="text-[10px] text-slate-400 font-bold uppercase">Roast Kg</span>
            <p class="text-sm font-black text-[#ff3e00]">{Number(stats.roasting_today_kg).toFixed(1)}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Line Chart -->
    <div class="lg:col-span-7 svelte-card bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800 flex flex-col justify-between">
      <div class="flex items-center justify-between mb-3">
        <div>
          <h5 class="text-sm font-black text-slate-800 dark:text-white">Sales Overview ({new Date().getFullYear()})</h5>
          <p class="text-xs text-slate-500 dark:text-slate-400">Perbandingan omzet penjualan & pengeluaran bulanan</p>
        </div>
        <button onclick={loadDashboard} class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-bold hover:text-[#ff3e00] transition">
          <i class="fa-solid fa-arrows-rotate {loading ? 'animate-spin' : ''}"></i> Refresh
        </button>
      </div>
      <div class="h-[240px] relative">
        <canvas bind:this={salesOverviewCanvas}></canvas>
      </div>
    </div>
  </div>

  <!-- BOTTOM TABLES -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Best Sellers -->
    <div class="lg:col-span-7 svelte-card bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800">
      <div class="flex items-center justify-between mb-4">
        <h5 class="text-sm font-black text-slate-800 dark:text-white">Menu Terlaris</h5>
        <button onclick={() => navigate('admin/products')} class="text-xs font-bold text-[#ff3e00] hover:underline">Kelola Produk &rarr;</button>
      </div>
      {#if bestSellers.length === 0}
        <p class="text-xs text-slate-400 py-8 text-center">Belum ada transaksi produk tercatat.</p>
      {:else}
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="text-[10px] uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
              <tr>
                <th class="pb-2.5">Menu</th>
                <th class="pb-2.5">Kategori</th>
                <th class="pb-2.5 text-center">Terjual</th>
                <th class="pb-2.5 text-right">Pendapatan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              {#each bestSellers as item}
                <tr>
                  <td class="py-3 font-bold text-slate-800 dark:text-slate-100">{item.name}</td>
                  <td class="py-3 text-slate-500">{item.category || 'Umum'}</td>
                  <td class="py-3 text-center">
                    <span class="px-2 py-0.5 rounded-full bg-orange-500/10 text-[#ff3e00] font-black">{item.total_sold}</span>
                  </td>
                  <td class="py-3 text-right font-black text-slate-800 dark:text-white">{formatRp(item.total_revenue)}</td>
                </tr>
              {/each}
            </tbody>
          </table>
        </div>
      {/if}
    </div>

    <!-- Recent Orders -->
    <div class="lg:col-span-5 svelte-card bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800">
      <div class="flex items-center justify-between mb-4">
        <h5 class="text-sm font-black text-slate-800 dark:text-white">Transaksi Terbaru</h5>
        <button onclick={() => navigate('admin/history')} class="text-xs font-bold text-[#ff3e00] hover:underline">Lihat Semua &rarr;</button>
      </div>
      {#if recentOrders.length === 0}
        <p class="text-xs text-slate-400 py-8 text-center">Belum ada transaksi masuk.</p>
      {:else}
        <div class="space-y-3">
          {#each recentOrders as o}
            <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800">
              <div>
                <p class="text-xs font-black text-slate-800 dark:text-white">
                  #{String(o.id).padStart(5, '0')} • {o.customer_name || 'Umum'}
                </p>
                <p class="text-[10px] text-slate-400 mt-0.5">
                  {o.kasir_name || 'Kasir'} • {(o.payment_method || 'cash').toUpperCase()}
                </p>
              </div>
              <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">{formatRp(o.total)}</span>
            </div>
          {/each}
        </div>
      {/if}
    </div>
  </div>
</div>
