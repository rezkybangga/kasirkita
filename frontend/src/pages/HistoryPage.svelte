<script>
  import { onMount } from 'svelte';
  import { apiGet, apiUrl, formatRp } from '../lib/api.js';

  let filterDate = $state(new Date().toISOString().slice(0, 10));
  let filterName = $state('');
  let orders = $state([]);
  let totalRevenue = $state(0);

  async function load() {
    const res = await apiGet('history_list', { date: filterDate, name: filterName });
    if (res.success) {
      orders = res.orders || [];
      totalRevenue = res.total_revenue || 0;
    }
  }

  function reset() {
    filterDate = '';
    filterName = '';
    load();
  }

  onMount(load);
</script>

<div class="space-y-6">
  <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <p class="text-xs text-slate-500">Lihat riwayat penjualan dan cetak ulang struk kasir.</p>
    <div class="px-4 py-2.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-xs">
      <span class="text-[10px] font-bold uppercase text-emerald-600 block">Total Filter</span>
      <span class="text-base font-black text-emerald-700 dark:text-emerald-300">{formatRp(totalRevenue)}</span>
    </div>
  </div>

  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-4 flex flex-col sm:flex-row gap-3 items-end text-xs">
    <div class="flex-1 w-full">
      <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Tanggal</label>
      <input type="date" bind:value={filterDate} class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
    </div>
    <div class="flex-1 w-full">
      <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Nama Pelanggan</label>
      <input type="text" bind:value={filterName} placeholder="Cari nama..." class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
    </div>
    <button onclick={load} class="px-5 py-2.5 rounded-xl svelte-gradient-primary text-white font-extrabold">Filter</button>
    <button onclick={reset} class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Semua</button>
  </div>

  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs whitespace-nowrap">
        <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase text-slate-400">
          <tr>
            <th class="py-3.5 px-4">Waktu</th>
            <th class="py-3.5 px-4">No. Struk</th>
            <th class="py-3.5 px-4">Pelanggan</th>
            <th class="py-3.5 px-4">Kasir</th>
            <th class="py-3.5 px-4">Metode</th>
            <th class="py-3.5 px-4 text-right">Total</th>
            <th class="py-3.5 px-4 text-right">Struk</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          {#if orders.length === 0}
            <tr><td colspan="7" class="py-10 text-center text-slate-400">Tidak ada transaksi ditemukan.</td></tr>
          {:else}
            {#each orders as o}
              <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                <td class="py-3 px-4 text-slate-500">{o.created_at}</td>
                <td class="py-3 px-4 font-black">#{String(o.id).padStart(5, '0')}</td>
                <td class="py-3 px-4 font-bold">{o.customer_name || 'Umum'}</td>
                <td class="py-3 px-4 text-slate-500">{o.cashier_name || '-'}</td>
                <td class="py-3 px-4 uppercase font-bold">{o.payment_method || 'cash'}</td>
                <td class="py-3 px-4 text-right font-black text-[#ff3e00]">{formatRp(o.total)}</td>
                <td class="py-3 px-4 text-right">
                  <a href={apiUrl(`/admin/receipt.php?id=${o.id}`)} target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold hover:text-[#ff3e00]">
                    <i class="fa-solid fa-print"></i> Cetak
                  </a>
                </td>
              </tr>
            {/each}
          {/if}
        </tbody>
      </table>
    </div>
  </div>
</div>
