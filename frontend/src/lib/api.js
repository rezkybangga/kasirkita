export function getBasePath() {
  if (typeof window !== 'undefined' && typeof window.__KASIRKITA_BASE__ === 'string') {
    return window.__KASIRKITA_BASE__.replace(/\/+$/, '');
  }
  return '';
}

export function apiUrl(path) {
  const base = getBasePath();
  const clean = path.startsWith('/') ? path : `/${path}`;
  return `${base}${clean}`;
}

export async function apiGet(action, params = {}) {
  const qs = new URLSearchParams({ action, ...params });
  const res = await fetch(apiUrl(`/api/app.php?${qs.toString()}`), {
    credentials: 'same-origin',
  });
  return res.json();
}

export async function apiPost(action, payload = {}) {
  const res = await fetch(apiUrl(`/api/app.php?action=${encodeURIComponent(action)}`), {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action, ...payload }),
  });
  return res.json();
}

export async function apiUpload(endpoint, formData) {
  const res = await fetch(apiUrl(endpoint), {
    method: 'POST',
    credentials: 'same-origin',
    body: formData,
  });
  return res.json();
}

export function formatRp(val) {
  const n = Number(val) || 0;
  return 'Rp ' + n.toLocaleString('id-ID', { maximumFractionDigits: 0 });
}

export function formatNumber(val, decimals = 0) {
  const n = Number(val) || 0;
  return n.toLocaleString('id-ID', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  });
}

export function resolveUploadUrl(path, subdir = '') {
  if (!path) return '';
  if (path.startsWith('http://') || path.startsWith('https://')) return path;
  if (path.startsWith('../')) return apiUrl('/' + path.replace(/^\.\.\//, ''));
  if (path.startsWith('uploads/')) return apiUrl('/' + path);
  if (subdir) return apiUrl(`/uploads/${subdir}/${path}`);
  return apiUrl(`/uploads/${path}`);
}
