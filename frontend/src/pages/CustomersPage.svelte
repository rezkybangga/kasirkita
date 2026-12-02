<script>
  import { onMount } from 'svelte';
  import { apiGet, apiPost } from '../lib/api.js';
  import { notify } from '../lib/stores.svelte.js';

  let customers = $state([]);
  let showModal = $state(false);
  let form = $state({ id: 0, name: '', phone: '', email: '' });

  async function load() {
    const res = await apiGet('customers_list');
    if (res.success) customers = res.customers || [];
  }

  async function save(e) {
    e.preventDefault();
    const res = await apiPost('customers_save', form);
    if (res.success) {
      notify(res.message);
      showModal = false;
      await load();
    }
  }

  async function remove(id) {
    if (!confirm('Hapus pelanggan ini?')) return;
    const res = await apiPost('customers_delete', { id });
    if (res.success) {
      notify(res.message);
      await load();
    }
  }

  onMount(load);
</script>

<div class="space-y-6">
  <div class="flex justify-between items-center">
    <p class="text-xs text-slate-500">Daftar pelanggan setia kafe Anda.</p>
    <button onclick={() => { form = { id: 0, name: '', phone: '', email: '' }; showModal = true; }} class="px-4 py-2.5 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold">
      <i class="fa-solid fa-plus mr-1"></i> Tambah Pelanggan
    </button>
  </div>

  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase text-slate-400">
          <tr>
            <th class="py-3.5 px-5">Nama</th>
            <th class="py-3.5 px-5">Telepon</th>
            <th class="py-3.5 px-5">Email</th>
            <th class="py-3.5 px-5 text-center">Order</th>
            <th class="py-3.5 px-5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          {#each customers as c}
            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
              <td class="py-3.5 px-5 font-bold">{c.name}</td>
              <td class="py-3.5 px-5 text-slate-500">{c.phone || '-'}</td>
              <td class="py-3.5 px-5 text-slate-500">{c.email || '-'}</td>
              <td class="py-3.5 px-5 text-center font-black text-[#ff3e00]">{c.order_count ?? 0}</td>
              <td class="py-3.5 px-5 text-right space-x-1">
                <button onclick={() => { form = { id: c.id, name: c.name, phone: c.phone || '', email: c.email || '' }; showModal = true; }} class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800"><i class="fa-solid fa-pen"></i></button>
                <button onclick={() => remove(c.id)} class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-500"><i class="fa-solid fa-trash-can"></i></button>
              </td>
            </tr>
          {/each}
        </tbody>
      </table>
    </div>
  </div>
</div>

{#if showModal}
  <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4">
      <h3 class="text-base font-black">{form.id ? 'Edit Pelanggan' : 'Tambah Pelanggan'}</h3>
      <form onsubmit={save} class="space-y-3 text-xs">
        <input type="text" bind:value={form.name} placeholder="Nama Pelanggan" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <input type="text" bind:value={form.phone} placeholder="No. HP / WhatsApp" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <input type="email" bind:value={form.email} placeholder="Email (opsional)" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick={() => (showModal = false)} class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl svelte-gradient-primary text-white font-extrabold">Simpan</button>
        </div>
      </form>
    </div>
  </div>
{/if}
