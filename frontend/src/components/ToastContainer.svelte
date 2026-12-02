<script>
  import { fly } from 'svelte/transition';
  import { appState } from '../lib/stores.svelte.js';

  function dismiss(id) {
    appState.toasts = appState.toasts.filter((t) => t.id !== id);
  }
</script>

<div class="fixed top-4 right-4 z-[999] flex flex-col gap-2.5 max-w-sm w-full pointer-events-none px-4 sm:px-0">
  {#each appState.toasts as toast (toast.id)}
    <div
      transition:fly={{ x: 40, duration: 220 }}
      class="pointer-events-auto flex items-start gap-3 px-4 py-3.5 rounded-2xl shadow-xl border backdrop-blur-md text-xs font-bold
      {toast.type === 'error'
        ? 'bg-red-50/95 dark:bg-red-950/90 border-red-200 dark:border-red-800 text-red-700 dark:text-red-200'
        : toast.type === 'info'
          ? 'bg-slate-900/95 text-white border-slate-700'
          : 'bg-emerald-50/95 dark:bg-emerald-950/90 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-200'}"
    >
      <div class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0
        {toast.type === 'error'
          ? 'bg-red-500 text-white'
          : toast.type === 'info'
            ? 'bg-orange-500 text-white'
            : 'bg-emerald-500 text-white'}">
        <i class="fa-solid {toast.type === 'error' ? 'fa-triangle-exclamation' : toast.type === 'info' ? 'fa-bolt' : 'fa-check'}"></i>
      </div>
      <div class="flex-1 leading-relaxed pt-0.5">{toast.message}</div>
      <button onclick={() => dismiss(toast.id)} class="opacity-60 hover:opacity-100 transition pt-0.5">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
  {/each}
</div>
