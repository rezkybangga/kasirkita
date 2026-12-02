<script>
  import { onMount } from 'svelte';
  import { apiGet, apiPost } from '../lib/api.js';
  import { notify } from '../lib/stores.svelte.js';

  let users = $state([]);
  let showModal = $state(false);
  let form = $state({ id: 0, username: '', name: '', role: 'kasir', phone: '', address: '', password: '' });

  async function load() {
    const res = await apiGet('users_list');
    if (res.success) users = res.users || [];
  }

  async function save(e) {
    e.preventDefault();
    const res = await apiPost('users_save', form);
    if (res.success) {
      notify(res.message);
      showModal = false;
      await load();
    } else {
      notify(res.message || 'Gagal menyimpan user.', 'error');
    }
  }

  async function remove(id) {
    if (!confirm('Hapus pengguna ini?')) return;
    const res = await apiPost('users_delete', { id });
    if (res.success) {
      notify(res.message);
      await load();
    } else {
      notify(res.message || 'Gagal menghapus user.', 'error');
    }
  }

  onMount(load);
</script>

<div class="space-y-6">
  <div class="flex justify-between items-center">
    <p class="text-xs text-slate-500">Kelola akun Admin, Kasir, dan Staf Dapur.</p>
    <button
      onclick={() => { form = { id: 0, username: '', name: '', role: 'kasir', phone: '', address: '', password: '' }; showModal = true; }}
      class="px-4 py-2.5 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold"
    >
      <i class="fa-solid fa-plus mr-1"></i> Tambah Pengguna
    </button>
  </div>

  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase text-slate-400">
          <tr>
            <th class="py-3.5 px-5">Nama</th>
            <th class="py-3.5 px-5">Username</th>
            <th class="py-3.5 px-5">Role</th>
            <th class="py-3.5 px-5">Telepon</th>
            <th class="py-3.5 px-5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          {#each users as u}
            <tr>
              <td class="py-3.5 px-5 font-bold">{u.name}</td>
              <td class="py-3.5 px-5 font-mono text-slate-500">{u.username}</td>
              <td class="py-3.5 px-5">
                <span class="px-2.5 py-0.5 rounded-full uppercase text-[10px] font-black
                  {u.role === 'admin' ? 'bg-orange-500/15 text-[#ff3e00]' : u.role === 'kitchen' ? 'bg-purple-500/15 text-purple-600' : 'bg-emerald-500/15 text-emerald-600'}">
                  {u.role}
                </span>
              </td>
              <td class="py-3.5 px-5 text-slate-500">{u.phone || '-'}</td>
              <td class="py-3.5 px-5 text-right space-x-1">
                <button
                  onclick={() => { form = { id: u.id, username: u.username, name: u.name, role: u.role, phone: u.phone || '', address: u.address || '', password: '' }; showModal = true; }}
                  class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800"
                >
                  <i class="fa-solid fa-pen"></i>
                </button>
                <button onclick={() => remove(u.id)} class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-500"><i class="fa-solid fa-trash-can"></i></button>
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
      <h3 class="text-base font-black">{form.id ? 'Edit Pengguna' : 'Tambah Pengguna'}</h3>
      <form onsubmit={save} class="space-y-3 text-xs">
        <input type="text" bind:value={form.name} placeholder="Nama Lengkap *" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <div class="grid grid-cols-2 gap-3">
          <input type="text" bind:value={form.username} placeholder="Username *" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
          <select bind:value={form.role} class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold">
            <option value="kasir">Kasir</option>
            <option value="kitchen">Dapur (Kitchen)</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <input type="password" bind:value={form.password} placeholder={form.id ? 'Password baru (kosongkan jika tetap)' : 'Password *'} required={!form.id} class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <input type="text" bind:value={form.phone} placeholder="No. HP" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick={() => (showModal = false)} class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl svelte-gradient-primary text-white font-extrabold">Simpan</button>
        </div>
      </form>
    </div>
  </div>
{/if}
