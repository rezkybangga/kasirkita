<script>
  import { onMount } from 'svelte';
  import { apiGet, apiPost, apiUpload, formatRp } from '../lib/api.js';
  import { notify } from '../lib/stores.svelte.js';

  let expenses = $state([]);
  let showModal = $state(false);
  let form = $state({ id: 0, expense_date: new Date().toISOString().slice(0, 10), title: '', amount: '', store_name: '', store_address: '', store_phone: '' });
  let photoFile = $state(null);

  async function load() {
    const res = await apiGet('expenses_list');
    if (res.success) expenses = res.expenses || [];
  }

  async function save(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'expenses_save');
    fd.append('id', String(form.id || 0));
    fd.append('expense_date', form.expense_date);
    fd.append('title', form.title);
    fd.append('amount', String(form.amount));
    fd.append('store_name', form.store_name);
    fd.append('store_address', form.store_address);
    fd.append('store_phone', form.store_phone);
    if (photoFile) fd.append('photo', photoFile);

    const res = await apiUpload('/api/app.php', fd);
    if (res.success) {
      notify(res.message);
      showModal = false;
      photoFile = null;
      await load();
    } else {
      notify(res.message || 'Gagal menyimpan pengeluaran.', 'error');
    }
  }

  async function remove(id) {
    if (!confirm('Hapus data pengeluaran ini?')) return;
    const res = await apiPost('expenses_delete', { id });
    if (res.success) {
      notify(res.message);
      await load();
    }
  }

  onMount(load);
</script>

<div class="space-y-6">
  <div class="flex justify-between items-center">
    <p class="text-xs text-slate-500">Catat biaya operasional, bahan baku kopi, dan kebutuhan toko.</p>
    <button
      onclick={() => { form = { id: 0, expense_date: new Date().toISOString().slice(0, 10), title: '', amount: '', store_name: '', store_address: '', store_phone: '' }; photoFile = null; showModal = true; }}
      class="px-4 py-2.5 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold"
    >
      <i class="fa-solid fa-plus mr-1"></i> Catat Pengeluaran
    </button>
  </div>

  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs whitespace-nowrap">
        <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase text-slate-400">
          <tr>
            <th class="py-3.5 px-4">Tanggal</th>
            <th class="py-3.5 px-4">Keterangan</th>
            <th class="py-3.5 px-4">Toko / Supplier</th>
            <th class="py-3.5 px-4">Dicatat Oleh</th>
            <th class="py-3.5 px-4 text-right">Biaya</th>
            <th class="py-3.5 px-4 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          {#if expenses.length === 0}
            <tr><td colspan="6" class="py-10 text-center text-slate-400">Belum ada pengeluaran tercatat.</td></tr>
          {:else}
            {#each expenses as e}
              <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                <td class="py-3 px-4 font-bold">{e.expense_date}</td>
                <td class="py-3 px-4 font-bold">{e.title}</td>
                <td class="py-3 px-4 text-slate-500">{e.store_name || '-'}</td>
                <td class="py-3 px-4 text-slate-500">{e.user_name || 'Admin'}</td>
                <td class="py-3 px-4 text-right font-black text-red-500">{formatRp(e.amount)}</td>
                <td class="py-3 px-4 text-right space-x-1">
                  <button
                    onclick={() => { form = { id: e.id, expense_date: e.expense_date, title: e.title, amount: e.amount, store_name: e.store_name || '', store_address: e.store_address || '', store_phone: e.store_phone || '' }; showModal = true; }}
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800"
                  >
                    <i class="fa-solid fa-pen"></i>
                  </button>
                  <button onclick={() => remove(e.id)} class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-500"><i class="fa-solid fa-trash-can"></i></button>
                </td>
              </tr>
            {/each}
          {/if}
        </tbody>
      </table>
    </div>
  </div>
</div>

{#if showModal}
  <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4">
      <h3 class="text-base font-black">{form.id ? 'Edit Pengeluaran' : 'Catat Pengeluaran'}</h3>
      <form onsubmit={save} class="space-y-3 text-xs">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold mb-1">Tanggal</label>
            <input type="date" bind:value={form.expense_date} required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
          </div>
          <div>
            <label class="block font-bold mb-1">Biaya (Rp)</label>
            <input type="number" bind:value={form.amount} required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
          </div>
        </div>
        <input type="text" bind:value={form.title} placeholder="Keterangan Pengeluaran *" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <input type="text" bind:value={form.store_name} placeholder="Nama Toko / Supplier" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <input type="text" bind:value={form.store_phone} placeholder="No. HP Toko" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <div>
          <label class="block font-bold mb-1">Foto Nota (Opsional)</label>
          <input type="file" accept="image/*" onchange={(e) => (photoFile = e.target.files?.[0] || null)} class="w-full text-[11px]" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick={() => (showModal = false)} class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl svelte-gradient-primary text-white font-extrabold">Simpan</button>
        </div>
      </form>
    </div>
  </div>
{/if}
