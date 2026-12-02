<script>
  import { onMount } from 'svelte';
  import { scale } from 'svelte/transition';
  import { Chart, registerables } from 'chart.js';
  import { apiGet, apiPost, apiUrl } from '../lib/api.js';
  import { appState, notify } from '../lib/stores.svelte.js';

  Chart.register(...registerables);

  let loading = $state(true);
  let testingPing = $state(false);
  let filterMachine = $state('');
  let showAddModal = $state(false);
  let showApiModal = $state(false);

  let summary = $state({
    roasted_today_kg: 0,
    batches_today: 0,
    roasted_month_kg: 0,
    batches_month: 0,
    avg_weight_loss: 0,
  });
  let brands = $state({});
  let connection = $state({ any_online: false, latest_machine: null, latest_time: null });
  let chartData = $state({ labels: [], roasted: [], green: [] });
  let logs = $state([]);
  let webhookUrl = $state('');

  let form = $state({
    roast_date: new Date().toISOString().slice(0, 10),
    bean_name: '',
    batch_no: '',
    green_weight: '',
    roasted_weight: '',
    roast_level: 'Medium',
    roaster_machine: 'Pratter Roaster',
    operator_name: appState.user?.name || 'Roaster Barista',
    duration_minutes: '',
    notes: '',
  });

  let canvasEl = $state(null);
  let chartInst = null;

  async function loadData(machine = filterMachine) {
    filterMachine = machine;
    loading = true;
    try {
      const res = await apiGet('roasting_init', machine ? { machine } : {});
      if (res.success) {
        summary = res.summary;
        brands = res.brands || {};
        connection = res.connection || { any_online: false };
        chartData = res.chart || { labels: [], roasted: [], green: [] };
        logs = res.logs || [];
        webhookUrl = res.webhook_url || '';
      } else {
        notify(res.message || 'Gagal memuat data roaster', 'error');
      }
    } catch (e) {
      notify('Gagal menghubungi API roaster.', 'error');
    } finally {
      loading = false;
    }
  }

  async function pingMachine(machineName) {
    testingPing = true;
    try {
      const res = await fetch(
        apiUrl(`/api/roast_sync.php?action=test_ping&machine=${encodeURIComponent(machineName)}`),
        { credentials: 'same-origin' }
      );
      const data = await res.json();
      if (data.success) {
        notify(`Sinyal ${machineName} terverifikasi ONLINE!`);
        await loadData();
      } else {
        notify(data.message || 'Gagal ping mesin.', 'error');
      }
    } catch (e) {
      notify('Gagal mengirim sinyal ping.', 'error');
    } finally {
      testingPing = false;
    }
  }

  async function submitBatch(e) {
    e.preventDefault();
    try {
      const res = await apiPost('roasting_add', form);
      if (res.success) {
        notify(res.message);
        showAddModal = false;
        form = {
          ...form,
          bean_name: '',
          batch_no: '',
          green_weight: '',
          roasted_weight: '',
          duration_minutes: '',
          notes: '',
        };
        await loadData();
      } else {
        notify(res.message || 'Gagal menyimpan batch.', 'error');
      }
    } catch (e) {
      notify('Kesalahan koneksi saat menyimpan batch.', 'error');
    }
  }

  async function deleteBatch(id) {
    if (!confirm('Hapus catatan batch roasting ini?')) return;
    const res = await apiPost('roasting_delete', { id });
    if (res.success) {
      notify(res.message);
      await loadData();
    } else {
      notify(res.message || 'Gagal menghapus.', 'error');
    }
  }

  function copyWebhook() {
    navigator.clipboard?.writeText(webhookUrl);
    notify('URL Webhook disalin ke clipboard!', 'info');
  }

  $effect(() => {
    const isDark = appState.darkMode;
    const labels = chartData.labels;
    const roasted = chartData.roasted;
    const green = chartData.green;
    if (canvasEl && labels.length > 0) {
      chartInst?.destroy();
      chartInst = new Chart(canvasEl.getContext('2d'), {
        type: 'bar',
        data: {
          labels,
          datasets: [
            { label: 'Roasted (Kg)', data: roasted, backgroundColor: '#ff3e00', borderRadius: 6, barPercentage: 0.55 },
            {
              label: 'Green Bean (Kg)',
              data: green,
              backgroundColor: isDark ? 'rgba(255,255,255,0.2)' : '#e2e8f0',
              borderRadius: 6,
              barPercentage: 0.55,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: true, position: 'top', align: 'end' } },
          scales: {
            y: {
              beginAtZero: true,
              grid: { color: isDark ? 'rgba(255,255,255,0.08)' : '#f1f5f9' },
              ticks: { color: isDark ? '#94a3b8' : '#64748b', callback: (v) => v + ' Kg' },
            },
            x: {
              grid: { display: false },
              ticks: { color: isDark ? '#94a3b8' : '#64748b' },
            },
          },
        },
      });
    }
  });

  onMount(() => {
    loadData();
    return () => chartInst?.destroy();
  });
</script>

<div class="space-y-6">
  <!-- Header Actions -->
  <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
      <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
        Monitoring hasil sangrai harian mesin <b>Pratter</b>, <b>SAS</b>, dan <b>ALBA Roaster</b> secara live
      </p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
      <button
        onclick={() => pingMachine('Pratter Roaster')}
        disabled={testingPing}
        class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold hover:border-emerald-500 hover:text-emerald-600 transition flex items-center gap-2 disabled:opacity-50"
      >
        <i class="fa-solid fa-arrows-rotate text-emerald-500 {testingPing ? 'animate-spin' : ''}"></i>
        <span>{testingPing ? 'Memeriksa...' : 'Uji Sinyal Mesin'}</span>
      </button>

      <button
        onclick={() => (showApiModal = true)}
        class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold hover:border-[#ff3e00] hover:text-[#ff3e00] transition flex items-center gap-2"
      >
        <i class="fa-solid fa-network-wired text-[#ff3e00]"></i>
        <span>Panduan Sinkronisasi</span>
      </button>

      <button
        onclick={() => (showAddModal = true)}
        class="px-4 py-2 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold shadow-md shadow-orange-500/20 hover:opacity-95 transition flex items-center gap-2"
      >
        <i class="fa-solid fa-plus"></i>
        <span>Catat Batch Roasting</span>
      </button>
    </div>
  </div>

  <!-- LIVE STATUS BANNER -->
  <div
    class="p-4 rounded-2xl border flex flex-col md:flex-row items-start md:items-center justify-between gap-4
    {connection.any_online
      ? 'bg-emerald-50/70 dark:bg-emerald-950/25 border-emerald-500/40'
      : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800'}"
  >
    <div class="flex items-center gap-3.5">
      <div
        class="w-11 h-11 rounded-xl flex items-center justify-center text-lg shrink-0
        {connection.any_online ? 'bg-emerald-500 text-white shadow-md shadow-emerald-500/30' : 'bg-slate-100 dark:bg-slate-800 text-slate-400'}"
      >
        <i class="fa-solid {connection.any_online ? 'fa-link' : 'fa-link-slash'}"></i>
      </div>
      <div>
        <div class="flex items-center gap-2 flex-wrap">
          <span class="text-xs font-bold uppercase tracking-wider">Status Integrasi Mesin:</span>
          {#if connection.any_online}
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-500 text-white">
              <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
              TERHUBUNG (ONLINE & SINKRON)
            </span>
          {:else}
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
              <span class="w-2 h-2 rounded-full bg-slate-400"></span>
              BELUM TERHUBUNG (MENUNGGU SINKRONISASI)
            </span>
          {/if}
        </div>
        <p class="text-xs mt-1 text-slate-500 dark:text-slate-400">
          {#if connection.any_online}
            Mesin <b>{connection.latest_machine}</b> aktif terhubung (sinyal terakhir: <b>{connection.latest_time} WIB</b>).
          {:else}
            Belum ada sinyal webhook dari Artisan Scope. Klik <b>Uji Sinyal Mesin</b> atau ikuti panduan integrasi.
          {/if}
        </p>
      </div>
    </div>
    <button
      onclick={() => pingMachine('Pratter Roaster')}
      class="px-4 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-2 shrink-0
      {connection.any_online ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700'}"
    >
      <i class="fa-solid fa-satellite-dish"></i> Test Ping Mesin
    </button>
  </div>

  <!-- 3 BRAND CARDS -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    {#each Object.entries(brands) as [machineName, b]}
      <div
        class="svelte-card bg-white dark:bg-slate-900 p-4 border transition flex flex-col justify-between space-y-3
        {filterMachine === b.key ? 'border-[#ff3e00] ring-2 ring-orange-500/20' : 'border-slate-100 dark:border-slate-800'}"
      >
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/40 text-[#ff3e00] flex items-center justify-center font-black text-sm">
              {b.short}
            </div>
            <div>
              <h4 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-white">{machineName}</h4>
              <p class="text-[11px] text-slate-400">Hari ini: <b class="text-slate-700 dark:text-slate-200">{Number(b.today_kg).toFixed(1)} Kg</b></p>
            </div>
          </div>
          <span
            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
            {b.online ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'}"
          >
            <span class="w-1.5 h-1.5 rounded-full {b.online ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'}"></span>
            {b.online ? 'Terhubung' : 'Offline'}
          </span>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
          <button
            onclick={() => loadData(filterMachine === b.key ? '' : b.key)}
            class="text-[#ff3e00] font-bold hover:underline"
          >
            {filterMachine === b.key ? 'Tampilkan Semua' : 'Filter Batch →'}
          </button>
          <button onclick={() => pingMachine(machineName)} class="text-slate-400 hover:text-emerald-500 font-semibold flex items-center gap-1">
            <i class="fa-solid fa-arrows-rotate text-[10px]"></i> Ping
          </button>
        </div>
      </div>
    {/each}
  </div>

  <!-- 4 SUMMARY METRICS -->
  <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
    <div class="svelte-card bg-white dark:bg-slate-900 p-4 border border-slate-100 dark:border-slate-800 flex items-center justify-between">
      <div>
        <span class="text-[11px] font-bold text-slate-400 uppercase">Roasting Hari Ini</span>
        <h3 class="text-2xl font-black mt-1">{Number(summary.roasted_today_kg).toFixed(1)} <span class="text-xs text-slate-400">Kg</span></h3>
      </div>
      <div class="w-11 h-11 rounded-xl svelte-gradient-primary text-white flex items-center justify-center"><i class="fa-solid fa-fire-flame-curved"></i></div>
    </div>

    <div class="svelte-card bg-white dark:bg-slate-900 p-4 border border-slate-100 dark:border-slate-800 flex items-center justify-between">
      <div>
        <span class="text-[11px] font-bold text-slate-400 uppercase">Batch Hari Ini</span>
        <h3 class="text-2xl font-black mt-1">{summary.batches_today} <span class="text-xs text-slate-400">Batch</span></h3>
      </div>
      <div class="w-11 h-11 rounded-xl svelte-gradient-primary text-white flex items-center justify-center"><i class="fa-solid fa-layer-group"></i></div>
    </div>

    <div class="svelte-card bg-white dark:bg-slate-900 p-4 border border-slate-100 dark:border-slate-800 flex items-center justify-between">
      <div>
        <span class="text-[11px] font-bold text-slate-400 uppercase">Produksi Bulan Ini</span>
        <h3 class="text-2xl font-black mt-1">{Number(summary.roasted_month_kg).toFixed(1)} <span class="text-xs text-slate-400">Kg</span></h3>
      </div>
      <div class="w-11 h-11 rounded-xl svelte-gradient-primary text-white flex items-center justify-center"><i class="fa-solid fa-calendar-check"></i></div>
    </div>

    <div class="svelte-card bg-white dark:bg-slate-900 p-4 border border-slate-100 dark:border-slate-800 flex items-center justify-between">
      <div>
        <span class="text-[11px] font-bold text-slate-400 uppercase">Rata-Rata Susut</span>
        <h3 class="text-2xl font-black mt-1">{summary.avg_weight_loss}%</h3>
      </div>
      <div class="w-11 h-11 rounded-xl svelte-gradient-primary text-white flex items-center justify-center"><i class="fa-solid fa-scale-balanced"></i></div>
    </div>
  </div>

  <!-- 7 DAYS CHART -->
  <div class="svelte-card bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800">
    <h4 class="text-sm font-black text-slate-800 dark:text-white mb-1">Tren Roasting 7 Hari Terakhir</h4>
    <p class="text-xs text-slate-400 mb-4">Perbandingan Green Bean masuk vs Roasted Bean matang (Kg)</p>
    <div class="h-60 relative">
      <canvas bind:this={canvasEl}></canvas>
    </div>
  </div>

  <!-- LOG TABLE -->
  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 overflow-hidden">
    <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
      <div>
        <h4 class="text-sm font-black text-slate-800 dark:text-white">Riwayat Batch Roasting</h4>
        <p class="text-xs text-slate-400">{filterMachine ? `Menampilkan mesin ${filterMachine}` : 'Menampilkan semua mesin'}</p>
      </div>
      {#if filterMachine}
        <button onclick={() => loadData('')} class="text-xs font-bold text-[#ff3e00] hover:underline">Reset Filter</button>
      {/if}
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs whitespace-nowrap">
        <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase text-slate-500">
          <tr>
            <th class="py-3.5 px-4">Tanggal & Batch</th>
            <th class="py-3.5 px-4">Biji Kopi</th>
            <th class="py-3.5 px-4">Mesin & Roaster</th>
            <th class="py-3.5 px-4 text-right">Green (Kg)</th>
            <th class="py-3.5 px-4 text-right">Roasted (Kg)</th>
            <th class="py-3.5 px-4 text-center">Susut</th>
            <th class="py-3.5 px-4 text-center">Level</th>
            <th class="py-3.5 px-4 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          {#if logs.length === 0}
            <tr><td colspan="8" class="py-10 text-center text-slate-400">Belum ada batch roasting tercatat.</td></tr>
          {:else}
            {#each logs as log}
              <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-800 dark:text-white">{log.roast_date}</div>
                  <div class="text-[10px] text-slate-400">{log.batch_no || '-'}</div>
                </td>
                <td class="py-3 px-4 font-bold">{log.bean_name}</td>
                <td class="py-3 px-4">
                  <span class="font-semibold">{log.roaster_machine}</span>
                  <div class="text-[10px] text-slate-400">{log.operator_name}</div>
                </td>
                <td class="py-3 px-4 text-right text-slate-500">{Number(log.green_weight).toFixed(2)} Kg</td>
                <td class="py-3 px-4 text-right font-black text-[#ff3e00]">{Number(log.roasted_weight).toFixed(2)} Kg</td>
                <td class="py-3 px-4 text-center">
                  <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 font-bold">{log.weight_loss_pct}%</span>
                </td>
                <td class="py-3 px-4 text-center">
                  <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 font-bold">{log.roast_level}</span>
                </td>
                <td class="py-3 px-4 text-right">
                  <button onclick={() => deleteBatch(log.id)} class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-500 hover:bg-red-100 transition">
                    <i class="fa-solid fa-trash-can"></i>
                  </button>
                </td>
              </tr>
            {/each}
          {/if}
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- MODAL TAMBAH BATCH -->
{#if showAddModal}
  <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div transition:scale={{ start: 0.95, duration: 160 }} class="bg-white dark:bg-slate-900 rounded-3xl w-full max-w-lg p-6 shadow-2xl border border-slate-100 dark:border-slate-800">
      <div class="flex items-center justify-between mb-5">
        <h3 class="text-lg font-black">Catat Batch Roasting Manual</h3>
        <button onclick={() => (showAddModal = false)} class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
      </div>
      <form onsubmit={submitBatch} class="space-y-3.5 text-xs">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold mb-1">Tanggal</label>
            <input type="date" bind:value={form.roast_date} required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
          </div>
          <div>
            <label class="block font-bold mb-1">No. Batch</label>
            <input type="text" bind:value={form.batch_no} placeholder="Otomatis jika kosong" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
          </div>
        </div>
        <div>
          <label class="block font-bold mb-1">Nama Biji Kopi (Bean) *</label>
          <input type="text" bind:value={form.bean_name} placeholder="Misal: Arabika Gayo Natural" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold mb-1">Mesin Roaster</label>
            <select bind:value={form.roaster_machine} class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold">
              <option value="Pratter Roaster">Pratter Roaster</option>
              <option value="SAS Roaster">SAS Roaster</option>
              <option value="ALBA Roaster">ALBA Roaster</option>
            </select>
          </div>
          <div>
            <label class="block font-bold mb-1">Level Sangrai</label>
            <select bind:value={form.roast_level} class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold">
              <option>Light</option>
              <option>Medium</option>
              <option>Medium-Dark</option>
              <option>Dark</option>
            </select>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold mb-1">Green Bean (Kg)</label>
            <input type="number" step="0.01" bind:value={form.green_weight} placeholder="5.00" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
          </div>
          <div>
            <label class="block font-bold mb-1">Hasil Roasted (Kg) *</label>
            <input type="number" step="0.01" bind:value={form.roasted_weight} placeholder="4.25" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
          </div>
        </div>
        <div>
          <label class="block font-bold mb-1">Catatan</label>
          <input type="text" bind:value={form.notes} placeholder="First crack 09:30, drop 11:15" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        </div>
        <div class="flex justify-end gap-2 pt-3">
          <button type="button" onclick={() => (showAddModal = false)} class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl svelte-gradient-primary text-white font-extrabold">Simpan Batch</button>
        </div>
      </form>
    </div>
  </div>
{/if}

<!-- MODAL PANDUAN SINKRONISASI ARTISAN -->
{#if showApiModal}
  <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div transition:scale={{ start: 0.95, duration: 160 }} class="bg-white dark:bg-slate-900 rounded-3xl w-full max-w-xl p-6 shadow-2xl border border-slate-100 dark:border-slate-800 space-y-4 text-xs">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-black">Panduan Sinkronisasi Artisan Scope</h3>
        <button onclick={() => (showApiModal = false)} class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
      </div>
      <div>
        <label class="block font-bold mb-1">Endpoint Webhook HTTP POST:</label>
        <div class="flex gap-2">
          <input type="text" readonly value={webhookUrl} class="flex-1 px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-mono text-[11px]" />
          <button onclick={copyWebhook} class="px-3.5 py-2 rounded-xl svelte-gradient-primary text-white font-bold">Copy</button>
        </div>
      </div>
      <div>
        <label class="block font-bold mb-1">Contoh Payload JSON (Drop Event Artisan):</label>
        <pre class="p-3 rounded-xl bg-slate-950 text-orange-300 font-mono text-[11px] overflow-x-auto">{`{
  "bean_name": "Arabika Gayo Wine",
  "batch_no": "B-01",
  "green_weight": 5.0,
  "roasted_weight": 4.25,
  "roast_level": "Medium",
  "roaster_machine": "Pratter Roaster",
  "operator_name": "Barista Akmal"
}`}</pre>
      </div>
      <div class="flex justify-end">
        <button onclick={() => (showApiModal = false)} class="px-5 py-2 rounded-xl svelte-gradient-primary text-white font-bold">Tutup</button>
      </div>
    </div>
  </div>
{/if}
