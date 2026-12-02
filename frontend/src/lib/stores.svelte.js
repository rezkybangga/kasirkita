import { apiGet, apiPost } from './api.js';

function createInitialRoute() {
  if (typeof window === 'undefined') return 'login';
  const hash = window.location.hash.replace(/^#\/?/, '');
  if (hash) return hash.split('?')[0];

  const p = window.location.pathname;
  if (p.includes('/admin/roasting')) return 'admin/roasting';
  if (p.includes('/admin/pos')) return 'pos';
  if (p.includes('/admin/history')) return 'admin/history';
  if (p.includes('/admin/categories')) return 'admin/categories';
  if (p.includes('/admin/products')) return 'admin/products';
  if (p.includes('/admin/tables')) return 'admin/tables';
  if (p.includes('/admin/customers')) return 'admin/customers';
  if (p.includes('/admin/expenses')) return 'admin/expenses';
  if (p.includes('/admin/reports')) return 'admin/reports';
  if (p.includes('/admin/users')) return 'admin/users';
  if (p.includes('/admin/settings')) return 'admin/settings';
  if (p.includes('/admin')) return 'admin/dashboard';
  if (p.includes('/pos')) return 'pos';
  if (p.includes('/kitchen')) return 'kitchen';
  return 'login';
}

export const appState = $state({
  loading: true,
  user: null,
  setting: {
    store_name: 'KasirKita Cafe',
    store_address: '',
    store_phone: '',
    receipt_footer: 'Terima kasih atas kunjungan Anda!',
    printer_width: '58mm',
    print_method: 'browser',
    store_logo: null,
    ringtone_enabled: 0,
    ringtone_source: '',
  },
  route: createInitialRoute(),
  darkMode: typeof localStorage !== 'undefined' && localStorage.getItem('theme') === 'dark',
  toasts: [],
  sidebarOpen: false,
});

export function syncThemeClass() {
  if (typeof document !== 'undefined') {
    document.documentElement.classList.toggle('dark', appState.darkMode);
  }
  if (typeof localStorage !== 'undefined') {
    localStorage.setItem('theme', appState.darkMode ? 'dark' : 'light');
  }
}

export function toggleDarkMode() {
  appState.darkMode = !appState.darkMode;
  syncThemeClass();
}

export function notify(message, type = 'success') {
  const id = Date.now() + Math.random();
  appState.toasts = [...appState.toasts, { id, message, type }];
  setTimeout(() => {
    appState.toasts = appState.toasts.filter((t) => t.id !== id);
  }, 4000);
}

export function navigate(targetRoute) {
  appState.route = targetRoute;
  appState.sidebarOpen = false;
  if (typeof window !== 'undefined') {
    window.location.hash = `#/${targetRoute}`;
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
}

export function defaultRouteForRole(role) {
  if (role === 'admin') return 'admin/dashboard';
  if (role === 'kitchen') return 'kitchen';
  return 'pos';
}

export async function bootstrapSession() {
  syncThemeClass();
  appState.loading = true;
  try {
    const res = await apiGet('me');
    if (res.setting) {
      appState.setting = res.setting;
    }
    if (res.logged_in && res.user) {
      appState.user = res.user;
      if (!appState.route || appState.route === 'login') {
        navigate(defaultRouteForRole(res.user.role));
      } else if (res.user.role !== 'admin' && appState.route.startsWith('admin/')) {
        navigate(defaultRouteForRole(res.user.role));
      }
    } else {
      appState.user = null;
      appState.route = 'login';
    }
  } catch (err) {
    notify('Gagal memuat sesi aplikasi: ' + (err?.message || 'Network error'), 'error');
  } finally {
    appState.loading = false;
  }
}

export async function logoutUser() {
  try {
    await apiPost('logout');
  } catch (e) {}
  appState.user = null;
  navigate('login');
  notify('Anda telah keluar dari sistem.', 'info');
}
