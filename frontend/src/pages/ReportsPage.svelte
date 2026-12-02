<script>
  import { onMount } from 'svelte';
  import { apiGet, formatRp } from '../lib/api.js';

  const months = [
    ['01', 'Januari'], ['02', 'Februari'], ['03', 'Maret'], ['04', 'April'],
    ['05', 'Mei'], ['06', 'Juni'], ['07', 'Juli'], ['08', 'Agustus'],
    ['09', 'September'], ['10', 'Oktober'], ['11', 'November'], ['12', 'Desember'],
  ];

  let month = $state(String(new Date().getMonth() + 1).padStart(2, '0'));
  let year = $state(String(new Date().getFullYear()));
  let summary = $state({ total_income: 0, total_expense: 0, profit: 0 });
  let dailyRows = $state([]);

  async function load() {
    const res = await apiGet('reports_data', { month, year });
    if (res.success) {
      summary = res.summary || summary;
      dailyRows = res.daily_rows || [];
    }
  }

  onMount(load);
</script>

<div class="space-y-6">
  <div class="flex flex-wrap justify-between items-center gap-3 no-print">
    <p class="text-xs text-slate-500">Rekapitulasi pemasukan, pengeluaran, dan laba bersih bulanan.</p>
    <div class="flex items-center gap-2">
      <select bind:value={month} onchange={load} class="px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-bold">
        {#each months as [num, label]}
          <option value={num}>{label}</option>
        {/each}
      </select>
      <select bind:value={year} onchange={load} class="px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-bold">
        {#each [Number(year) - 2, Number(year) - 1, Number(year), Number(year) + 1] as y}
          <option value={String(y)}>{y}</option>
        {/each}
      </select>
      <button onclick={() => window.print()} class="px-4 py-2 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold">
        <i class="fa-solid fa-print mr-1"></i> Cetak PDF
      </button>
    </div>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="svelte-card bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800">
      <span class="text-[11px] font-bold uppercase text-slate-400">Total Pemasukan</span>
      <h3 class="text-2xl font-black text-emerald-500 mt-1">{formatRp(summary.total_income)}</h3>
    </div>
    <div class="svelte-card bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800">
      <span class="text-[11px] font-bold uppercase text-slate-400">Total Pengeluaran</span>
      <h3 class="text-2xl font-black text-red-500 mt-1">{formatRp(summary.total_expense)}</h3>
    </div>
    <div class="svelte-card bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800">
      <span class="text-[11px] font-bold uppercase text-slate-400">Laba Bersih</span>
      <h3 class="text-2xl font-black text-[#ff3e00] mt-1">{formatRp(summary.profit)}</h3>
    </div>
  </div>

  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 overflow-hidden">
    <div class="p-4 border-b border-slate-100 dark:border-slate-800 font-black text-sm">Rincian Harian</div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase text-slate-400">
          <tr>
            <th class="py-3.5 px-5">Tanggal</th>
            <th class="py-3.5 px-5 text-right">Pemasukan</th>
            <th class="py-3.5 px-5 text-right">Pengeluaran</th>
            <th class="py-3.5 px-5 text-right">Selisih / Laba</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          {#if dailyRows.length === 0}
            <tr><td colspan="4" class="py-10 text-center text-slate-400">Belum ada data pada bulan ini.</td></tr>
          {:else}
            {#each dailyRows as row}
              <tr>
                <td class="py-3 px-5 font-bold">{row.date}</td>
                <td class="py-3 px-5 text-right font-bold text-emerald-500">{formatRp(row.income)}</td>
                <td class="py-3 px-5 text-right font-bold text-red-500">{formatRp(row.expense)}</td>
                <td class="py-3 px-5 text-right font-black">{formatRp(row.profit)}</td>
              </tr>
            {/each}
          {/if}
        </tbody>
      </table>
    </div>
  </div>
</div>
