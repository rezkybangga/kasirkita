<script>
  import { onMount } from 'svelte';
  import { scale } from 'svelte/transition';
  import { apiGet, apiPost, apiUpload, formatRp, resolveUploadUrl } from '../lib/api.js';
  import { notify } from '../lib/stores.svelte.js';

  let products = $state([]);
  let categories = $state([]);
  let query = $state('');
  let showModal = $state(false);
  let showRestockModal = $state(false);
  let form = $state({ id: 0, name: '', price: '', category_id: '', stock: 100 });
  let imageFile = $state(null);
  let restockForm = $state({ id: 0, name: '', add_stock: 10 });

  let filtered = $derived(
    products.filter((p) => !query.trim() || p.name.toLowerCase().includes(query.trim().toLowerCase()))
  );

  async function load() {
    const res = await apiGet('products_list');
    if (res.success) {
      products = res.products || [];
      categories = res.categories || [];
    }
  }

  async function saveProduct(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'products_save');
    fd.append('id', String(form.id || 0));
    fd.append('name', form.name);
    fd.append('price', String(form.price));
    fd.append('category_id', String(form.category_id || ''));
    fd.append('stock', String(form.stock));
    if (imageFile) fd.append('image', imageFile);

    const res = await apiUpload('/api/app.php', fd);
    if (res.success) {
      notify(res.message);
      showModal = false;
      imageFile = null;
      await load();
    } else {
      notify(res.message || 'Gagal menyimpan produk.', 'error');
    }
  }

  async function submitRestock(e) {
    e.preventDefault();
    const res = await apiPost('products_restock', { id: restockForm.id, add_stock: restockForm.add_stock });
    if (res.success) {
      notify(res.message);
      showRestockModal = false;
      await load();
    }
  }

  async function remove(id) {
    if (!confirm('Hapus produk ini?')) return;
    const res = await apiPost('products_delete', { id });
    if (res.success) {
      notify(res.message);
      await load();
    }
  }

  onMount(load);
</script>

<div class="space-y-6">
  <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
    <input
      type="text"
      bind:value={query}
      placeholder="Cari produk..."
      class="w-full sm:w-64 px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-bold outline-none focus:border-[#ff3e00]"
    />
    <button
      onclick={() => { form = { id: 0, name: '', price: '', category_id: categories[0]?.id || '', stock: 100 }; imageFile = null; showModal = true; }}
      class="px-4 py-2.5 rounded-xl svelte-gradient-primary text-white text-xs font-extrabold shadow-md shadow-orange-500/20 flex items-center gap-2"
    >
      <i class="fa-solid fa-plus"></i> Tambah Produk
    </button>
  </div>

  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs whitespace-nowrap">
        <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase text-slate-400">
          <tr>
            <th class="py-3.5 px-4">Menu</th>
            <th class="py-3.5 px-4">Kategori</th>
            <th class="py-3.5 px-4 text-right">Harga</th>
            <th class="py-3.5 px-4 text-center">Stok</th>
            <th class="py-3.5 px-4 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          {#each filtered as p}
            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
              <td class="py-3 px-4">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden flex items-center justify-center shrink-0">
                    {#if p.image}
                      <img src={resolveUploadUrl(p.image)} alt={p.name} class="w-full h-full object-cover" />
                    {:else}
                      <i class="fa-solid fa-mug-hot text-slate-400"></i>
                    {/if}
                  </div>
                  <span class="font-bold text-slate-800 dark:text-white">{p.name}</span>
                </div>
              </td>
              <td class="py-3 px-4 text-slate-500">{p.category_name || '-'}</td>
              <td class="py-3 px-4 text-right font-black text-[#ff3e00]">{formatRp(p.price)}</td>
              <td class="py-3 px-4 text-center">
                <span class="px-2.5 py-0.5 rounded-full font-black {Number(p.stock) > 10 ? 'bg-emerald-500/10 text-emerald-600' : 'bg-red-500/15 text-red-600'}">
                  {p.stock}
                </span>
              </td>
              <td class="py-3 px-4 text-right space-x-1">
                <button
                  onclick={() => { restockForm = { id: p.id, name: p.name, add_stock: 20 }; showRestockModal = true; }}
                  class="px-2.5 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 font-bold"
                  title="Tambah Stok"
                >
                  + Stok
                </button>
                <button
                  onclick={() => { form = { id: p.id, name: p.name, price: p.price, category_id: p.category_id || '', stock: p.stock }; imageFile = null; showModal = true; }}
                  class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 hover:text-[#ff3e00]"
                >
                  <i class="fa-solid fa-pen"></i>
                </button>
                <button onclick={() => remove(p.id)} class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-500"><i class="fa-solid fa-trash-can"></i></button>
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
    <div transition:scale={{ start: 0.95, duration: 150 }} class="bg-white dark:bg-slate-900 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4">
      <h3 class="text-base font-black">{form.id ? 'Edit Produk' : 'Tambah Produk'}</h3>
      <form onsubmit={saveProduct} class="space-y-3 text-xs">
        <div>
          <label class="block font-bold mb-1">Nama Menu</label>
          <input type="text" bind:value={form.name} required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold mb-1">Harga (Rp)</label>
            <input type="number" bind:value={form.price} required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
          </div>
          <div>
            <label class="block font-bold mb-1">Stok</label>
            <input type="number" bind:value={form.stock} required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
          </div>
        </div>
        <div>
          <label class="block font-bold mb-1">Kategori</label>
          <select bind:value={form.category_id} class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold">
            {#each categories as c}
              <option value={c.id}>{c.name}</option>
            {/each}
          </select>
        </div>
        <div>
          <label class="block font-bold mb-1">Foto Menu (Opsional)</label>
          <input type="file" accept="image/*" onchange={(e) => (imageFile = e.target.files?.[0] || null)} class="w-full text-[11px]" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick={() => (showModal = false)} class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl svelte-gradient-primary text-white font-extrabold">Simpan</button>
        </div>
      </form>
    </div>
  </div>
{/if}

{#if showRestockModal}
  <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 rounded-3xl w-full max-w-sm p-6 shadow-2xl space-y-4">
      <h3 class="text-base font-black">Tambah Stok: {restockForm.name}</h3>
      <form onsubmit={submitRestock} class="space-y-3 text-xs">
        <input type="number" bind:value={restockForm.add_stock} required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        <div class="flex justify-end gap-2">
          <button type="button" onclick={() => (showRestockModal = false)} class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl svelte-gradient-primary text-white font-extrabold">Tambah</button>
        </div>
      </form>
    </div>
  </div>
{/if}
