<script>
  import { onMount } from 'svelte';
  import { apiGet, formatRp } from '../lib/api.js';
  import { appState, logoutUser, navigate, notify, toggleDarkMode } from '../lib/stores.svelte.js';

  let orders = $state([]);
  let expenses = $state([]);
  let doneIds = $state(new Set());
  let loading = $state(true);

  async function loadKitchen() {
    try {
      const res = await apiGet('kitchen_init');
      if (res.success) {
        orders = res.orders || [];
        expenses = res.expenses || [];
      } else {
        notify(res.message || 'Gagal memuat antrean dapur.', 'error');
      }
    } catch (e) {}
    loading = false;
  }

  function toggleDone(id) {
    const next = new Set(doneIds);
    if (next.has(id)) next.delete(id);
    else next.add(id);
    doneIds = next;
  }

  onMount(() => {
    loadKitchen();
    const timer = setInterval(loadKitchen, 10000);
    return () => clearInterval(timer);
  });
</script>

<div class="min-h-screen bg-[#f8f9fa] dark:bg-slate-950 text-slate-800 dark:text-slate-100">
  <header class="sticky top-0 z-30 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 px-5 py-3.5 flex items-center justify-between">
    <div class="flex items-center gap-3">
      {#if appState.user?.role === 'admin'}
        <button onclick={() => navigate('admin/dashboard')} class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-extrabold hover:text-[#ff3e00]">
          <i class="fa-solid fa-arrow-left mr-1"></i> Admin
        </button>
      {/if}
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl svelte-gradient-primary text-white flex items-center justify-center"><i class="fa-solid fa-kitchen-set"></i></div>
        <div>
          <h1 class="text-sm font-black">Monitor Dapur (KDS) • Svelte Live</h1>
          <p class="text-[10px] text-emerald-500 font-bold">Auto-refresh tiap 10 detik</p>
        </div>
      </div>
    </div>

    <div class="flex items-center gap-2">
      <button onclick={loadKitchen} class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold">
        <i class="fa-solid fa-arrows-rotate {loading ? 'animate-spin' : ''}"></i> Refresh
      </button>
      <button onclick={toggleDarkMode} class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center">
        <i class="fa-solid {appState.darkMode ? 'fa-sun' : 'fa-moon'}"></i>
      </button>
      <button onclick={logoutUser} class="w-9 h-9 rounded-xl bg-red-50 dark:bg-red-950/40 text-red-500 flex items-center justify-center">
        <i class="fa-solid fa-right-from-bracket"></i>
      </button>
    </div>
  </header>

  <div class="max-w-7xl mx-auto p-5 space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      {#if orders.length === 0}
        <div class="col-span-full py-16 text-center text-slate-400 text-sm font-bold">Belum ada pesanan masuk hari ini.</div>
      {:else}
        {#each orders as order (order.id)}
          {@const isDone = doneIds.has(order.id)}
          <div class="svelte-card bg-white dark:bg-slate-900 border p-5 flex flex-col justify-between transition {isDone ? 'opacity-60 border-emerald-500/40' : 'border-slate-200 dark:border-slate-800'}">
            <div>
              <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                  <span class="text-xs font-black text-[#ff3e00]">#{String(order.id).padStart(5, '0')}</span>
                  <h4 class="text-sm font-black">{order.table}</h4>
                  <p class="text-[11px] text-slate-400">{order.customer}</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-black">{order.time} WIB</span>
              </div>

              <ul class="py-3 space-y-2 text-xs">
                {#each order.items as it}
                  <li class="flex items-center justify-between font-bold">
                    <span>{it.name}</span>
                    <span class="px-2 py-0.5 rounded-md bg-orange-500/15 text-[#ff3e00] font-black">{it.qty}x</span>
                  </li>
                {/each}
              </ul>
            </div>

            <button
              onclick={() => toggleDone(order.id)}
              class="w-full py-2.5 rounded-xl text-xs font-extrabold transition mt-2
              {isDone ? 'bg-emerald-500 text-white' : 'svelte-gradient-primary text-white'}"
            >
              {isDone ? '✓ Sudah Disajikan' : 'Tandai Selesai'}
            </button>
          </div>
        {/each}
      {/if}
    </div>

    {#if expenses.length > 0}
      <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-500 mb-3">Pengeluaran Hari Ini</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
          {#each expenses as e}
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 flex justify-between items-center font-bold">
              <span>{e.title}</span>
              <span class="text-amber-600">{formatRp(e.amount)}</span>
            </div>
          {/each}
        </div>
      </div>
    {/if}
  </div>
</div>
