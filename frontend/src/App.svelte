<script>
  import { onMount } from 'svelte';
  import { appState, bootstrapSession, navigate } from './lib/stores.svelte.js';
  import ToastContainer from './components/ToastContainer.svelte';
  import AdminLayout from './components/AdminLayout.svelte';
  import LoginPage from './pages/LoginPage.svelte';
  import DashboardPage from './pages/DashboardPage.svelte';
  import RoastingPage from './pages/RoastingPage.svelte';
  import PosPage from './pages/PosPage.svelte';
  import KitchenPage from './pages/KitchenPage.svelte';
  import CategoriesPage from './pages/CategoriesPage.svelte';
  import ProductsPage from './pages/ProductsPage.svelte';
  import TablesPage from './pages/TablesPage.svelte';
  import CustomersPage from './pages/CustomersPage.svelte';
  import HistoryPage from './pages/HistoryPage.svelte';
  import ExpensesPage from './pages/ExpensesPage.svelte';
  import ReportsPage from './pages/ReportsPage.svelte';
  import UsersPage from './pages/UsersPage.svelte';
  import SettingsPage from './pages/SettingsPage.svelte';

  onMount(() => {
    bootstrapSession();
    const onHash = () => {
      const h = window.location.hash.replace(/^#\/?/, '').split('?')[0];
      if (h) appState.route = h;
    };
    window.addEventListener('hashchange', onHash);
    return () => window.removeEventListener('hashchange', onHash);
  });
</script>

<ToastContainer />

{#if appState.loading}
  <div class="min-h-screen bg-[#f8f9fa] dark:bg-slate-950 flex flex-col items-center justify-center gap-3 text-slate-500">
    <div class="w-12 h-12 rounded-2xl svelte-gradient-primary text-white flex items-center justify-center text-xl shadow-lg shadow-orange-500/25 animate-pulse">
      <i class="fa-solid fa-fire-flame-curved"></i>
    </div>
    <p class="text-xs font-extrabold tracking-wider uppercase text-[#ff3e00]">Memuat KasirKita Svelte...</p>
  </div>
{:else if !appState.user || appState.route === 'login'}
  <LoginPage />
{:else if appState.route === 'pos'}
  <PosPage />
{:else if appState.route === 'kitchen'}
  <KitchenPage />
{:else if appState.user.role === 'admin'}
  <AdminLayout>
    {#if appState.route === 'admin/dashboard'}
      <DashboardPage />
    {:else if appState.route === 'admin/roasting'}
      <RoastingPage />
    {:else if appState.route === 'admin/categories'}
      <CategoriesPage />
    {:else if appState.route === 'admin/products'}
      <ProductsPage />
    {:else if appState.route === 'admin/tables'}
      <TablesPage />
    {:else if appState.route === 'admin/customers'}
      <CustomersPage />
    {:else if appState.route === 'admin/history'}
      <HistoryPage />
    {:else if appState.route === 'admin/expenses'}
      <ExpensesPage />
    {:else if appState.route === 'admin/reports'}
      <ReportsPage />
    {:else if appState.route === 'admin/users'}
      <UsersPage />
    {:else if appState.route === 'admin/settings'}
      <SettingsPage />
    {:else}
      <DashboardPage />
    {/if}
  </AdminLayout>
{:else}
  <PosPage />
{/if}
