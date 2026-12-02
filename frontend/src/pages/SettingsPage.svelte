<script>
  import { onMount } from 'svelte';
  import { apiGet, apiUpload } from '../lib/api.js';
  import { appState, notify } from '../lib/stores.svelte.js';

  let form = $state({
    store_name: '',
    store_address: '',
    store_phone: '',
    receipt_footer: '',
    printer_width: '58mm',
    print_method: 'browser',
    ringtone_enabled: 0,
    ringtone_source: '',
  });
  let logoFile = $state(null);
  let saving = $state(false);

  async function load() {
    const res = await apiGet('settings_get');
    if (res.success && res.setting) {
      form = { ...form, ...res.setting };
    }
  }

  async function save(e) {
    e.preventDefault();
    saving = true;
    try {
      const fd = new FormData();
      fd.append('store_name', form.store_name || '');
      fd.append('store_address', form.store_address || '');
      fd.append('store_phone', form.store_phone || '');
      fd.append('receipt_footer', form.receipt_footer || '');
      fd.append('printer_width', form.printer_width || '58mm');
      fd.append('print_method', form.print_method || 'browser');
      if (form.ringtone_enabled) fd.append('ringtone_enabled', '1');
      fd.append('ringtone_source', form.ringtone_source || '');
      if (logoFile) fd.append('store_logo', logoFile);

      const res = await apiUpload('/api/save_settings.php', fd);
      if (res.success) {
        notify(res.message || 'Pengaturan disimpan!');
        appState.setting = { ...appState.setting, ...form, store_logo: res.store_logo || appState.setting.store_logo };
      } else {
        notify(res.message || 'Gagal menyimpan pengaturan.', 'error');
      }
    } finally {
      saving = false;
    }
  }

  onMount(load);
</script>

<div class="max-w-3xl">
  <div class="svelte-card bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-6">
    <h3 class="text-base font-black mb-1">Pengaturan Toko & Printer Struk</h3>
    <p class="text-xs text-slate-500 mb-5">Atur identitas toko yang muncul di login, header, dan cetakan struk.</p>

    <form onsubmit={save} class="space-y-4 text-xs">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block font-bold mb-1">Nama Toko / Kafe</label>
          <input type="text" bind:value={form.store_name} required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        </div>
        <div>
          <label class="block font-bold mb-1">No. Telepon Toko</label>
          <input type="text" bind:value={form.store_phone} class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
        </div>
      </div>

      <div>
        <label class="block font-bold mb-1">Alamat Lengkap</label>
        <textarea bind:value={form.store_address} rows="2" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold"></textarea>
      </div>

      <div>
        <label class="block font-bold mb-1">Catatan Kaki Struk (Footer)</label>
        <input type="text" bind:value={form.receipt_footer} class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold" />
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block font-bold mb-1">Ukuran Kertas Struk</label>
          <select bind:value={form.printer_width} class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold">
            <option value="58mm">58mm (Thermal Mini)</option>
            <option value="80mm">80mm (Thermal Besar)</option>
          </select>
        </div>
        <div>
          <label class="block font-bold mb-1">Metode Cetak</label>
          <select bind:value={form.print_method} class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold">
            <option value="browser">Browser Print Dialog</option>
            <option value="rawbt">RawBT Thermal Bluetooth</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block font-bold mb-1">Logo Toko Baru (Opsional)</label>
        <input type="file" accept="image/*" onchange={(e) => (logoFile = e.target.files?.[0] || null)} class="w-full text-[11px]" />
      </div>

      <div class="pt-3 flex justify-end">
        <button type="submit" disabled={saving} class="px-6 py-2.5 rounded-xl svelte-gradient-primary text-white font-extrabold shadow-md shadow-orange-500/20 disabled:opacity-60">
          {saving ? 'Menyimpan...' : 'Simpan Pengaturan'}
        </button>
      </div>
    </form>
  </div>
</div>
