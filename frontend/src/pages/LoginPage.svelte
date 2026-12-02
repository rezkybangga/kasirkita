<script>
  import { fly } from 'svelte/transition';
  import { apiPost, resolveUploadUrl } from '../lib/api.js';
  import { appState, defaultRouteForRole, navigate, notify, toggleDarkMode } from '../lib/stores.svelte.js';

  let username = $state('');
  let password = $state('');
  let showPassword = $state(false);
  let submitting = $state(false);
  let errorMsg = $state('');

  async function handleLogin(e) {
    e.preventDefault();
    if (!username.trim() || !password) {
      errorMsg = 'Username dan password wajib diisi.';
      return;
    }
    submitting = true;
    errorMsg = '';
    try {
      const res = await apiPost('login', { username: username.trim(), password });
      if (res.success && res.user) {
        appState.user = res.user;
        if (res.setting) appState.setting = res.setting;
        notify(`Selamat datang, ${res.user.name}!`);
        navigate(defaultRouteForRole(res.user.role));
      } else {
        errorMsg = res.message || 'Username atau password salah.';
      }
    } catch (err) {
      errorMsg = 'Gagal terhubung ke server API.';
    } finally {
      submitting = false;
    }
  }
</script>

<div class="min-h-screen bg-[#f8f9fa] dark:bg-slate-950 flex items-center justify-center p-4 sm:p-6 relative overflow-hidden">
  <!-- Ambient Glows -->
  <div class="absolute -top-32 -left-32 w-96 h-96 rounded-full bg-orange-500/15 blur-3xl pointer-events-none"></div>
  <div class="absolute -bottom-32 -right-32 w-96 h-96 rounded-full bg-fuchsia-600/15 blur-3xl pointer-events-none"></div>

  <!-- Theme Switch -->
  <button
    onclick={toggleDarkMode}
    class="fixed top-5 right-5 z-20 w-10 h-10 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex items-center justify-center text-slate-600 dark:text-amber-400"
  >
    <i class="fa-solid {appState.darkMode ? 'fa-sun' : 'fa-moon'}"></i>
  </button>

  <div
    in:fly={{ y: 18, duration: 300 }}
    class="w-full max-w-4xl grid grid-cols-1 lg:grid-cols-12 bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-100 dark:border-slate-800 overflow-hidden relative z-10"
  >
    <!-- Left Visual Hero -->
    <div class="lg:col-span-5 svelte-gradient-primary p-8 text-white flex flex-col justify-between relative overflow-hidden">
      <div class="absolute inset-0 opacity-15 bg-[radial-gradient(#fff_1.2px,transparent_1.2px)] [background-size:16px_16px]"></div>
      <div class="relative z-10">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 backdrop-blur-xs text-[10px] font-extrabold uppercase tracking-widest mb-6">
          <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
          <span>Svelte 5 Edition</span>
        </div>
        <h1 class="text-3xl font-black tracking-tight leading-tight">
          {appState.setting.store_name || 'KasirKita'}
        </h1>
        <p class="text-xs text-white/85 mt-3 leading-relaxed">
          Sistem Kasir Modern, Manajemen Meja & Dapur Live, serta Monitoring Produksi Mesin Roaster Kopi (Pratter, SAS, ALBA).
        </p>
      </div>

      <div class="relative z-10 mt-10 space-y-2.5 text-xs">
        <div class="flex items-center gap-2.5 bg-white/10 rounded-xl px-3.5 py-2.5 backdrop-blur-xs">
          <i class="fa-solid fa-bolt text-amber-300"></i>
          <span class="font-bold">Reaktif & Super Cepat Tanpa Reload</span>
        </div>
        <div class="flex items-center gap-2.5 bg-white/10 rounded-xl px-3.5 py-2.5 backdrop-blur-xs">
          <i class="fa-solid fa-fire-burner text-amber-200"></i>
          <span class="font-bold">Sinkronisasi Mesin Roaster Live</span>
        </div>
      </div>
    </div>

    <!-- Right Form -->
    <div class="lg:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
      <div class="flex items-center gap-3.5 mb-7">
        {#if appState.setting.store_logo}
          <img
            src={resolveUploadUrl(appState.setting.store_logo, 'settings')}
            alt="Store Logo"
            class="w-12 h-12 rounded-2xl object-cover shadow-md border border-slate-100"
          />
        {:else}
          <div class="w-12 h-12 rounded-2xl soft-gradient-svelte text-white flex items-center justify-center text-xl shadow-lg shadow-orange-500/25">
            <i class="fa-solid fa-cash-register"></i>
          </div>
        {/if}
        <div>
          <h2 class="text-xl font-black text-slate-800 dark:text-white tracking-tight">Masuk ke KasirKita</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">Masukkan kredensial akun Admin, Kasir, atau Dapur.</p>
        </div>
      </div>

      {#if errorMsg}
        <div class="mb-5 p-3.5 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-300 text-xs font-bold flex items-center gap-2.5">
          <i class="fa-solid fa-circle-exclamation"></i>
          <span>{errorMsg}</span>
        </div>
      {/if}

      <form onsubmit={handleLogin} class="space-y-4">
        <div>
          <label class="block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Username</label>
          <div class="relative">
            <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input
              type="text"
              bind:value={username}
              placeholder="Contoh: admin"
              autocomplete="username"
              required
              class="w-full pl-10 pr-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-800 dark:text-white outline-none focus:border-[#ff3e00] focus:ring-2 focus:ring-orange-500/20 transition"
            />
          </div>
        </div>

        <div>
          <label class="block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Password</label>
          <div class="relative">
            <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input
              type={showPassword ? 'text' : 'password'}
              bind:value={password}
              placeholder="••••••••"
              autocomplete="current-password"
              required
              class="w-full pl-10 pr-11 py-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-800 dark:text-white outline-none focus:border-[#ff3e00] focus:ring-2 focus:ring-orange-500/20 transition"
            />
            <button
              type="button"
              onclick={() => (showPassword = !showPassword)}
              class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs"
            >
              <i class="fa-solid {showPassword ? 'fa-eye-slash' : 'fa-eye'}"></i>
            </button>
          </div>
        </div>

        <button
          type="submit"
          disabled={submitting}
          class="w-full py-3.5 rounded-xl svelte-gradient-primary text-white font-black text-sm shadow-lg shadow-orange-500/25 hover:opacity-95 active:scale-[0.99] transition flex items-center justify-center gap-2 disabled:opacity-60 mt-2"
        >
          {#if submitting}
            <i class="fa-solid fa-spinner animate-spin"></i>
            <span>Memverifikasi...</span>
          {:else}
            <span>Masuk Sekarang</span>
            <i class="fa-solid fa-arrow-right text-xs"></i>
          {/if}
        </button>
      </form>

      <div class="mt-7 pt-5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-400 font-semibold">
        <span>&copy; {new Date().getFullYear()} KasirKita POS</span>
        <span class="text-[#ff3e00] font-bold">Powered by Svelte 5</span>
      </div>
    </div>
  </div>
</div>
