<script>
  import { onMount } from 'svelte';
  import { apiGet, apiPost } from '../lib/api.js';
  import { notify } from '../lib/stores.svelte.js';

  let tables = $state([]);
  let showModal = $state(false);
  let form = $state({ id: 0, name: '' });

  async function load() {
    const res = await apiGet('tables_list');
    if (res.success) tables = res.tables || [];
  }

  async function save(e) {
    e.preventDefault();
    const res = await apiPost('tables_save', form);
    if (res.success) {
      notify(res.message);
      showModal = false;
      await load();
    }
  }

  async function toggleStatus(t) {
    const next = t.status === 'kosong' ? 'terisi' : 'kosong';
    const res = await apiPost('tables_toggle', { id: t.id, status: next });
    if (res.success) {
      notify(`Meja ${t.name} ditandai ${next}.`, 'info');
      await load();
    }
  }

  async function remove(id) {
    if (!confirm('Hapus meja ini?')) return;
    const res = await apiPost('tables_delete', { id });
    if (res.success) {
      notify(res.message);
      await load();
    }
  }

  onMount(load);
</script>

<div class="space-y-6">
  <div class="flex justify-between items-center">
    <p class="text-xs text-slate-500">Kelola meja & status ketersediaan tempat duduk pelanggan.</p>
    <button onclick={() => { form = { id: 0, name: '' }; showModal = true; }} class="px-4 py-2.5 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold">
      <i class="fa-solid fa-plus mr-1"></i> Tambah Meja
    </button>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
    {#each tables as t}
      <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-4 flex flex-col justify-between space-y-3">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl {t.status === 'kosong' ? 'bg-emerald-500/15 text-emerald-600' : 'bg-red-500/15 text-red-600'} flex items-center justify-center">
              <i class="fa-solid fa-chair"></i>
            </div>
            <div>
              <h4 class="text-sm font-black">{t.name}</h4>
              <span class="text-[10px] font-black uppercase {t.status === 'kosong' ? 'text-emerald-500' : 'text-red-500'}">{t.status}</span>
            </div>
          </div>
        </div>
        <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
          <button onclick={() => toggleStatus(t)} class="font-bold text-[#ff3e00] hover:underline">
            Set {t.status === 'kosong' ? 'Terisi' : 'Kosong'}
          </button>
          <div class="space-x-1">
            <button onclick={() => { form = { id: t.id, name: t.name }; showModal = true; }} class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800"><i class="fa-solid fa-pen"></i></button>
            <button onclick={() => remove(t.id)} class="px-2 py-1 rounded bg-red-50 dark:bg-red-950/40 text-red-500"><i class="fa-solid fa-trash-can"></i></button>
          </div>
        </div>
      </div>
    {/each}
  </div>
</div>

{#if showModal}
  <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4">
      <h3 class="text-base font-black">{form.id ? 'Edit Meja' : 'Tambah Meja'}</h3>
      <form onsubmit={save} class="space-y-4 text-xs">
        <input type="text" bind:value={form.name} placeholder="Misal: Meja 5 / Rooftop" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <div class="flex justify-end gap-2">
          <button type="button" onclick={() => (showModal = false)} class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl svelte-gradient-primary text-white font-extrabold">Simpan</button>
        </div>
      </form>
    </div>
  </div>
{/if}
