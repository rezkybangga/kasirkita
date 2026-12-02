<script>
  import { onMount } from 'svelte';
  import { scale } from 'svelte/transition';
  import { apiGet, apiPost } from '../lib/api.js';
  import { notify } from '../lib/stores.svelte.js';

  let categories = $state([]);
  let showModal = $state(false);
  let form = $state({ id: 0, name: '' });

  async function load() {
    const res = await apiGet('categories_list');
    if (res.success) categories = res.categories || [];
  }

  async function save(e) {
    e.preventDefault();
    const res = await apiPost('categories_save', form);
    if (res.success) {
      notify(res.message);
      showModal = false;
      await load();
    } else {
      notify(res.message || 'Gagal menyimpan kategori.', 'error');
    }
  }

  async function remove(id) {
    if (!confirm('Yakin ingin menghapus kategori ini?')) return;
    const res = await apiPost('categories_delete', { id });
    if (res.success) {
      notify(res.message);
      await load();
    }
  }

  onMount(load);
</script>

<div class="space-y-6">
  <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <p class="text-xs text-slate-500">Kelola kategori menu kopi, non-kopi, makanan ringan, atau berat.</p>
    <button
      onclick={() => { form = { id: 0, name: '' }; showModal = true; }}
      class="px-4 py-2.5 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold shadow-md shadow-orange-500/20 flex items-center gap-2"
    >
      <i class="fa-solid fa-plus"></i> Tambah Kategori
    </button>
  </div>

  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 overflow-hidden">
    <table class="w-full text-left text-xs">
      <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase text-slate-400">
        <tr>
          <th class="py-3.5 px-5">ID</th>
          <th class="py-3.5 px-5">Nama Kategori</th>
          <th class="py-3.5 px-5 text-center">Jumlah Menu</th>
          <th class="py-3.5 px-5 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
        {#if categories.length === 0}
          <tr><td colspan="4" class="py-10 text-center text-slate-400">Belum ada kategori.</td></tr>
        {:else}
          {#each categories as c}
            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
              <td class="py-3.5 px-5 font-bold text-slate-400">#{c.id}</td>
              <td class="py-3.5 px-5 font-bold text-slate-800 dark:text-white">{c.name}</td>
              <td class="py-3.5 px-5 text-center">
                <span class="px-2.5 py-0.5 rounded-full bg-orange-500/10 text-[#ff3e00] font-black">{c.product_count ?? 0}</span>
              </td>
              <td class="py-3.5 px-5 text-right space-x-1">
                <button onclick={() => { form = { id: c.id, name: c.name }; showModal = true; }} class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 hover:text-[#ff3e00]"><i class="fa-solid fa-pen"></i></button>
                <button onclick={() => remove(c.id)} class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-500"><i class="fa-solid fa-trash-can"></i></button>
              </td>
            </tr>
          {/each}
        {/if}
      </tbody>
    </table>
  </div>
</div>

{#if showModal}
  <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div transition:scale={{ start: 0.95, duration: 150 }} class="bg-white dark:bg-slate-900 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4">
      <h3 class="text-base font-black">{form.id ? 'Edit Kategori' : 'Tambah Kategori'}</h3>
      <form onsubmit={save} class="space-y-4 text-xs">
        <div>
          <label class="block font-bold mb-1">Nama Kategori</label>
          <input type="text" bind:value={form.name} placeholder="Misal: Signature Coffee" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" onclick={() => (showModal = false)} class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl svelte-gradient-primary text-white font-extrabold">Simpan</button>
        </div>
      </form>
    </div>
  </div>
{/if}
