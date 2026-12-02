<script>
  import { onMount } from 'svelte';
  import { scale } from 'svelte/transition';
  import { apiGet, apiUpload, apiUrl, formatRp, resolveUploadUrl } from '../lib/api.js';
  import { appState, logoutUser, navigate, notify, toggleDarkMode } from '../lib/stores.svelte.js';

  let loading = $state(true);
  let activeTab = $state('pos'); // 'pos' | 'history' | 'bestseller'
  let products = $state([]);
  let categories = $state([]);
  let tables = $state([]);
  let history = $state([]);
  let bestSellers = $state([]);
  let stats = $state({ total_sales: 0, total_customers_today: 0, cash_today: 0, qris_today: 0, transfer_today: 0 });

  let selectedCategory = $state('all');
  let searchQuery = $state('');
  let cart = $state([]);
  let selectedTable = $state('');
  let customerName = $state('Umum');
  let customerPhone = $state('');
  let paymentMethod = $state('cash');
  let cashPaid = $state(0);
  let processingOrder = $state(false);
  let receiptModalOrderId = $state(null);

  let showExpenseModal = $state(false);
  let expenseForm = $state({ title: '', amount: '', store_name: '' });

  let filteredProducts = $derived(
    products.filter((p) => {
      const matchCat = selectedCategory === 'all' || String(p.category_id) === String(selectedCategory);
      const matchSearch = !searchQuery.trim() || p.name.toLowerCase().includes(searchQuery.trim().toLowerCase());
      return matchCat && matchSearch;
    })
  );

  let cartTotal = $derived(cart.reduce((sum, item) => sum + item.price * item.qty, 0));
  let changeAmount = $derived(paymentMethod === 'cash' ? Math.max(0, (Number(cashPaid) || 0) - cartTotal) : 0);

  async function loadPos() {
    loading = true;
    try {
      const res = await apiGet('pos_init');
      if (res.success) {
        products = res.products || [];
        categories = res.categories || [];
        tables = res.tables || [];
        history = res.history || [];
        bestSellers = res.best_sellers || [];
        stats = res.stats || stats;
      } else {
        notify(res.message || 'Gagal memuat kasir POS.', 'error');
      }
    } catch (e) {
      notify('Gagal menghubungi API POS.', 'error');
    } finally {
      loading = false;
    }
  }

  function getCartQty(id) {
    return cart.find((c) => c.id === id)?.qty || 0;
  }

  function getLiveStock(product) {
    return (Number(product.stock) || 0) - getCartQty(product.id);
  }

  function addToCart(product) {
    if (getLiveStock(product) <= 0) {
      notify(`Stok ${product.name} habis!`, 'error');
      return;
    }
    const existing = cart.find((c) => c.id === product.id);
    if (existing) {
      cart = cart.map((c) => (c.id === product.id ? { ...c, qty: c.qty + 1 } : c));
    } else {
      cart = [...cart, { id: product.id, name: product.name, price: Number(product.price), qty: 1, maxStock: Number(product.stock) }];
    }
  }

  function updateQty(id, delta) {
    const product = products.find((p) => p.id === id);
    if (delta > 0 && product && getLiveStock(product) <= 0) {
      notify('Melebihi sisa stok tersedia.', 'error');
      return;
    }
    cart = cart
      .map((c) => (c.id === id ? { ...c, qty: c.qty + delta } : c))
      .filter((c) => c.qty > 0);
  }

  async function checkout() {
    if (cart.length === 0) {
      notify('Keranjang masih kosong!', 'error');
      return;
    }
    if (paymentMethod === 'cash' && Number(cashPaid) < cartTotal) {
      notify('Uang tunai kurang dari total tagihan!', 'error');
      return;
    }
    processingOrder = true;
    try {
      const payload = {
        items: cart,
        customer_name: customerName || 'Umum',
        customer_phone: customerPhone,
        payment_method: paymentMethod,
        total: cartTotal,
        cash: paymentMethod === 'cash' ? Number(cashPaid) : cartTotal,
        change: paymentMethod === 'cash' ? changeAmount : 0,
        table_id: selectedTable || null,
      };
      const res = await fetch(apiUrl('/api/process_order.php'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (data.success) {
        notify('Transaksi berhasil disimpan!');
        receiptModalOrderId = data.order_id;
        cart = [];
        cashPaid = 0;
        selectedTable = '';
        await loadPos();
      } else {
        notify(data.message || 'Transaksi gagal diproses.', 'error');
      }
    } catch (e) {
      notify('Terjadi kesalahan koneksi saat checkout.', 'error');
    } finally {
      processingOrder = false;
    }
  }

  async function freeTable(tableId) {
    try {
      const res = await fetch(apiUrl('/api/free_table.php'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ table_id: tableId }),
      });
      const data = await res.json();
      if (data.success) {
        notify('Meja berhasil dikosongkan.', 'info');
        await loadPos();
      }
    } catch (e) {}
  }

  async function submitExpense(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('title', expenseForm.title);
    fd.append('amount', expenseForm.amount);
    fd.append('store_name', expenseForm.store_name);
    const data = await apiUpload('/api/save_expense.php', fd);
    if (data.success) {
      notify(data.message || 'Pengeluaran dicatat!');
      showExpenseModal = false;
      expenseForm = { title: '', amount: '', store_name: '' };
    } else {
      notify(data.message || 'Gagal mencatat pengeluaran.', 'error');
    }
  }

  onMount(loadPos);
</script>

<div class="min-h-screen bg-[#f8f9fa] dark:bg-slate-950 text-slate-800 dark:text-slate-100 flex flex-col">
  <!-- POS TOPBAR -->
  <header class="sticky top-0 z-30 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200/70 dark:border-slate-800 px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
      {#if appState.user?.role === 'admin'}
        <button
          onclick={() => navigate('admin/dashboard')}
          class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-extrabold hover:text-[#ff3e00] transition flex items-center gap-1.5"
        >
          <i class="fa-solid fa-arrow-left"></i> Admin
        </button>
      {/if}
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl svelte-gradient-primary text-white flex items-center justify-center shadow-md shadow-orange-500/20">
          <i class="fa-solid fa-cash-register"></i>
        </div>
        <div>
          <h1 class="text-sm font-black tracking-tight">{appState.setting.store_name || 'KasirKita POS'}</h1>
          <p class="text-[10px] font-bold text-[#ff3e00]">Svelte POS • {appState.user?.name}</p>
        </div>
      </div>
    </div>

    <!-- Navigation Pills -->
    <div class="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl text-xs font-bold">
      <button onclick={() => (activeTab = 'pos')} class="px-3 py-1.5 rounded-lg transition {activeTab === 'pos' ? 'bg-white dark:bg-slate-900 text-[#ff3e00] shadow-xs' : 'text-slate-500'}">
        Kasir
      </button>
      <button onclick={() => (activeTab = 'history')} class="px-3 py-1.5 rounded-lg transition {activeTab === 'history' ? 'bg-white dark:bg-slate-900 text-[#ff3e00] shadow-xs' : 'text-slate-500'}">
        Riwayat ({history.length})
      </button>
      <button onclick={() => (activeTab = 'bestseller')} class="px-3 py-1.5 rounded-lg transition {activeTab === 'bestseller' ? 'bg-white dark:bg-slate-900 text-[#ff3e00] shadow-xs' : 'text-slate-500'}">
        Terlaris
      </button>
    </div>

    <div class="flex items-center gap-2">
      <button onclick={() => (showExpenseModal = true)} class="px-3 py-2 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 text-xs font-extrabold hover:bg-amber-500/20 transition">
        <i class="fa-solid fa-wallet mr-1"></i> Catat Biaya
      </button>
      <button onclick={toggleDarkMode} class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-amber-400">
        <i class="fa-solid {appState.darkMode ? 'fa-sun' : 'fa-moon'}"></i>
      </button>
      <button onclick={logoutUser} class="w-9 h-9 rounded-xl bg-red-50 dark:bg-red-950/40 text-red-500 flex items-center justify-center">
        <i class="fa-solid fa-right-from-bracket"></i>
      </button>
    </div>
  </header>

  {#if activeTab === 'pos'}
    <!-- POS MAIN SPLIT -->
    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5 p-4 sm:p-6 max-w-[1600px] w-full mx-auto">
      <!-- LEFT: MENU & TABLES -->
      <div class="lg:col-span-8 space-y-5">
        <!-- Quick Today Revenue Bar -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
          <div class="bg-white dark:bg-slate-900 p-3 rounded-2xl border border-slate-100 dark:border-slate-800">
            <span class="text-[10px] font-bold text-slate-400 uppercase">Omzet Hari Ini</span>
            <p class="text-sm font-black text-[#ff3e00] mt-0.5">{formatRp(stats.total_sales)}</p>
          </div>
          <div class="bg-white dark:bg-slate-900 p-3 rounded-2xl border border-slate-100 dark:border-slate-800">
            <span class="text-[10px] font-bold text-slate-400 uppercase">Tunai</span>
            <p class="text-sm font-black mt-0.5">{formatRp(stats.cash_today)}</p>
          </div>
          <div class="bg-white dark:bg-slate-900 p-3 rounded-2xl border border-slate-100 dark:border-slate-800">
            <span class="text-[10px] font-bold text-slate-400 uppercase">QRIS</span>
            <p class="text-sm font-black mt-0.5">{formatRp(stats.qris_today)}</p>
          </div>
          <div class="bg-white dark:bg-slate-900 p-3 rounded-2xl border border-slate-100 dark:border-slate-800">
            <span class="text-[10px] font-bold text-slate-400 uppercase">Transfer</span>
            <p class="text-sm font-black mt-0.5">{formatRp(stats.transfer_today)}</p>
          </div>
        </div>

        <!-- Search & Category Pills -->
        <div class="flex flex-col sm:flex-row gap-3">
          <div class="relative flex-1">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input
              type="text"
              bind:value={searchQuery}
              placeholder="Cari menu kopi, makanan..."
              class="w-full pl-9 pr-4 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-bold outline-none focus:border-[#ff3e00]"
            />
          </div>
          <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            <button
              onclick={() => (selectedCategory = 'all')}
              class="px-3.5 py-2 rounded-xl text-xs font-extrabold shrink-0 transition
              {selectedCategory === 'all' ? 'svelte-gradient-primary text-white shadow-sm' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800'}"
            >
              Semua
            </button>
            {#each categories as cat}
              <button
                onclick={() => (selectedCategory = cat.id)}
                class="px-3.5 py-2 rounded-xl text-xs font-extrabold shrink-0 transition
                {String(selectedCategory) === String(cat.id) ? 'svelte-gradient-primary text-white shadow-sm' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800'}"
              >
                {cat.name}
              </button>
            {/each}
          </div>
        </div>

        <!-- Occupied Tables Quick Free Strip -->
        {#if tables.some((t) => t.status === 'terisi')}
          <div class="flex flex-wrap items-center gap-2 p-3 rounded-2xl bg-red-50/70 dark:bg-red-950/20 border border-red-200/70 dark:border-red-900/50 text-xs">
            <span class="font-black text-red-600 dark:text-red-400 mr-1"><i class="fa-solid fa-chair mr-1"></i> Meja Terisi:</span>
            {#each tables.filter((t) => t.status === 'terisi') as t}
              <button
                onclick={() => freeTable(t.id)}
                class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-red-200 dark:border-red-800 font-bold text-red-600 hover:bg-red-600 hover:text-white transition flex items-center gap-1"
                title="Klik untuk kosongkan meja"
              >
                <span>{t.name}</span>
                <i class="fa-solid fa-check text-[10px]"></i>
              </button>
            {/each}
          </div>
        {/if}

        <!-- Product Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
          {#each filteredProducts as product (product.id)}
            {@const liveStock = getLiveStock(product)}
            <button
              onclick={() => addToCart(product)}
              disabled={liveStock <= 0}
              class="svelte-card text-left bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-3 flex flex-col justify-between group active:scale-[0.98] disabled:opacity-50"
            >
              <div>
                <div class="w-full h-28 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden mb-2.5 relative flex items-center justify-center">
                  {#if product.image}
                    <img src={resolveUploadUrl(product.image)} alt={product.name} class="w-full h-full object-cover group-hover:scale-105 transition-transform" />
                  {:else}
                    <i class="fa-solid fa-mug-hot text-2xl text-slate-300 dark:text-slate-600"></i>
                  {/if}
                  <span
                    class="absolute top-1.5 right-1.5 px-2 py-0.5 rounded-full text-[10px] font-black
                    {liveStock > 0 ? 'bg-slate-900/75 text-white' : 'bg-red-600 text-white'}"
                  >
                    Stok: {liveStock}
                  </span>
                </div>
                <span class="text-[10px] font-bold text-slate-400 uppercase">{product.category_name || 'Menu'}</span>
                <h4 class="text-xs font-black text-slate-800 dark:text-white leading-snug line-clamp-2">{product.name}</h4>
              </div>
              <div class="pt-2 flex items-center justify-between">
                <span class="text-xs font-black text-[#ff3e00]">{formatRp(product.price)}</span>
                <span class="w-6 h-6 rounded-lg bg-orange-500/10 text-[#ff3e00] flex items-center justify-center text-[10px] group-hover:bg-[#ff3e00] group-hover:text-white transition">
                  <i class="fa-solid fa-plus"></i>
                </span>
              </div>
            </button>
          {/each}
        </div>
      </div>

      <!-- RIGHT: CART & CHECKOUT -->
      <div class="lg:col-span-4">
        <div class="sticky top-20 svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-5 space-y-4">
          <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <h3 class="text-sm font-black flex items-center gap-2">
              <i class="fa-solid fa-basket-shopping text-[#ff3e00]"></i>
              <span>Pesanan ({cart.reduce((s, c) => s + c.qty, 0)})</span>
            </h3>
            {#if cart.length > 0}
              <button onclick={() => (cart = [])} class="text-[11px] font-bold text-red-500 hover:underline">Kosongkan</button>
            {/if}
          </div>

          <!-- Table & Customer -->
          <div class="grid grid-cols-2 gap-2.5 text-xs">
            <div>
              <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Meja</label>
              <select bind:value={selectedTable} class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold">
                <option value="">Bawa Pulang</option>
                {#each tables as t}
                  <option value={t.id}>{t.name} ({t.status})</option>
                {/each}
              </select>
            </div>
            <div>
              <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Pelanggan</label>
              <input type="text" bind:value={customerName} placeholder="Umum" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
            </div>
          </div>

          <!-- Cart Items -->
          <div class="max-h-60 overflow-y-auto space-y-2.5 pr-1">
            {#if cart.length === 0}
              <div class="py-8 text-center text-xs text-slate-400">Klik menu di sebelah kiri untuk menambahkan pesanan.</div>
            {:else}
              {#each cart as item (item.id)}
                <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                  <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold truncate">{item.name}</p>
                    <p class="text-[11px] text-[#ff3e00] font-black">{formatRp(item.price * item.qty)}</p>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <button onclick={() => updateQty(item.id, -1)} class="w-7 h-7 rounded-lg bg-white dark:bg-slate-700 font-black text-xs">-</button>
                    <span class="w-6 text-center text-xs font-black">{item.qty}</span>
                    <button onclick={() => updateQty(item.id, 1)} class="w-7 h-7 rounded-lg bg-white dark:bg-slate-700 font-black text-xs">+</button>
                  </div>
                </div>
              {/each}
            {/if}
          </div>

          <!-- Payment Method -->
          <div class="space-y-2 pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
            <label class="block text-[10px] font-bold uppercase text-slate-400">Metode Bayar</label>
            <div class="grid grid-cols-3 gap-2">
              {#each ['cash', 'qris', 'transfer'] as m}
                <button
                  type="button"
                  onclick={() => (paymentMethod = m)}
                  class="py-2 rounded-xl font-extrabold uppercase text-[11px] border transition
                  {paymentMethod === m ? 'svelte-gradient-primary text-white border-transparent' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700'}"
                >
                  {m}
                </button>
              {/each}
            </div>

            {#if paymentMethod === 'cash'}
              <div class="pt-1 space-y-2">
                <input
                  type="number"
                  bind:value={cashPaid}
                  placeholder="Nominal Tunai..."
                  class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-black text-sm"
                />
                <div class="flex flex-wrap gap-1.5">
                  <button type="button" onclick={() => (cashPaid = cartTotal)} class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold text-[10px]">Uang Pas</button>
                  {#each [20000, 50000, 100000] as preset}
                    <button type="button" onclick={() => (cashPaid = preset)} class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold text-[10px]">{formatRp(preset)}</button>
                  {/each}
                </div>
              </div>
            {:else if paymentMethod === 'qris'}
              <div class="p-2 rounded-xl bg-slate-50 dark:bg-slate-800 text-center">
                <img src={apiUrl('/assets/img/qris.jpg')} alt="QRIS" class="w-32 h-32 mx-auto rounded-lg object-contain" />
              </div>
            {/if}
          </div>

          <!-- Total & Pay -->
          <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2">
            <div class="flex justify-between text-xs font-bold">
              <span class="text-slate-500">Total Tagihan</span>
              <span class="text-lg font-black text-slate-900 dark:text-white">{formatRp(cartTotal)}</span>
            </div>
            {#if paymentMethod === 'cash'}
              <div class="flex justify-between text-xs font-bold">
                <span class="text-slate-500">Kembalian</span>
                <span class="font-black text-emerald-500">{formatRp(changeAmount)}</span>
              </div>
            {/if}
            <button
              onclick={checkout}
              disabled={processingOrder || cart.length === 0}
              class="w-full py-3.5 rounded-xl svelte-gradient-primary text-white font-black text-sm shadow-lg shadow-orange-500/25 hover:opacity-95 disabled:opacity-50 transition"
            >
              {processingOrder ? 'Memproses...' : 'Bayar & Cetak Struk'}
            </button>
          </div>
        </div>
      </div>
    </div>
  {:else if activeTab === 'history'}
    <div class="max-w-5xl w-full mx-auto p-4 sm:p-6">
      <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="p-5 border-b border-slate-100 dark:border-slate-800">
          <h3 class="text-sm font-black">Riwayat Transaksi Hari Ini</h3>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800 text-[10px] uppercase text-slate-400">
              <tr>
                <th class="p-3.5">Struk</th>
                <th class="p-3.5">Pelanggan / Meja</th>
                <th class="p-3.5">Metode</th>
                <th class="p-3.5 text-right">Total</th>
                <th class="p-3.5 text-right">Cetak</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              {#each history as h}
                <tr>
                  <td class="p-3.5 font-black">#{String(h.id).padStart(5, '0')}</td>
                  <td class="p-3.5 font-bold">{h.customer_name || 'Umum'} <span class="text-slate-400">({h.table_name || 'Takeaway'})</span></td>
                  <td class="p-3.5 uppercase font-bold">{h.payment_method}</td>
                  <td class="p-3.5 text-right font-black text-[#ff3e00]">{formatRp(h.total)}</td>
                  <td class="p-3.5 text-right">
                    <a href={apiUrl(`/pos/receipt.php?id=${h.id}`)} target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold hover:text-[#ff3e00]">
                      <i class="fa-solid fa-print"></i> Struk
                    </a>
                  </td>
                </tr>
              {/each}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  {:else}
    <div class="max-w-3xl w-full mx-auto p-4 sm:p-6">
      <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-6 space-y-3">
        <h3 class="text-sm font-black">Menu Terlaris Hari Ini</h3>
        {#if bestSellers.length === 0}
          <p class="text-xs text-slate-400 py-6 text-center">Belum ada penjualan hari ini.</p>
        {:else}
          {#each bestSellers as bs, idx}
            <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 text-xs font-bold">
              <span>#{idx + 1} • {bs.name}</span>
              <span class="px-2.5 py-0.5 rounded-full bg-orange-500/15 text-[#ff3e00]">{bs.total_sold} terjual</span>
            </div>
          {/each}
        {/if}
      </div>
    </div>
  {/if}
</div>

<!-- RECEIPT MODAL -->
{#if receiptModalOrderId}
  <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div transition:scale={{ start: 0.94, duration: 160 }} class="bg-white dark:bg-slate-900 rounded-3xl max-w-sm w-full p-6 text-center space-y-4 shadow-2xl">
      <div class="w-14 h-14 rounded-2xl bg-emerald-500 text-white flex items-center justify-center text-2xl mx-auto shadow-lg shadow-emerald-500/30">
        <i class="fa-solid fa-check"></i>
      </div>
      <h3 class="text-lg font-black">Transaksi Sukses!</h3>
      <p class="text-xs text-slate-500">Order #{String(receiptModalOrderId).padStart(5, '0')} telah tercatat ke dapur dan laporan.</p>
      <div class="flex gap-2.5 pt-2">
        <button onclick={() => (receiptModalOrderId = null)} class="flex-1 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold">Transaksi Baru</button>
        <a href={apiUrl(`/pos/receipt.php?id=${receiptModalOrderId}`)} target="_blank" class="flex-1 py-2.5 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold">
          Cetak Struk
        </a>
      </div>
    </div>
  </div>
{/if}

<!-- QUICK EXPENSE MODAL -->
{#if showExpenseModal}
  <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
      <h3 class="text-base font-black">Catat Pengeluaran Kasir</h3>
      <form onsubmit={submitExpense} class="space-y-3 text-xs">
        <input type="text" bind:value={expenseForm.title} placeholder="Keterangan (misal: Beli Es Batu)" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <input type="number" bind:value={expenseForm.amount} placeholder="Nominal (Rp)" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <input type="text" bind:value={expenseForm.store_name} placeholder="Nama Toko / Supplier (opsional)" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick={() => (showExpenseModal = false)} class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
          <button type="submit" class="px-4 py-2 rounded-xl svelte-gradient-primary text-white font-extrabold">Simpan</button>
        </div>
      </form>
    </div>
  </div>
{/if}
