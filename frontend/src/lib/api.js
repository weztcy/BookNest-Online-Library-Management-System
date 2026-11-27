import { reactive, computed } from 'vue';
export const state = reactive({
  user: null,
  info: null,
  ready: false,
  toast: '',
  error: '',
});
let csrf = '';
export const staff = computed(() =>
  ['Admin', 'Librarian'].includes(state.user?.role?.name),
);
export const can = (permission) =>
  state.user?.status === 'Active' &&
  !!state.user?.role?.permissions?.includes(permission);
export function flash(message) {
  state.toast = message;
  setTimeout(() => (state.toast = ''), 4500);
}
export function showError(error) {
  state.error = error.message || 'Terjadi kesalahan. Silakan coba lagi.';
}
export async function api(path, method = 'GET', data = null) {
  if (method !== 'GET' && !csrf) csrf = (await api('/csrf')).token;
  const res = await fetch('/api' + path, {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      ...(data ? { 'Content-Type': 'application/json' } : {}),
      ...(method !== 'GET' ? { 'X-CSRF-TOKEN': csrf } : {}),
    },
    ...(data ? { body: JSON.stringify(data) } : {}),
  });
  const result = await res
    .json()
    .catch(() => ({ message: 'Server tidak dapat dihubungi.' }));
  if (!res.ok) {
    if (res.status === 419) csrf = '';
    const e = new Error(
      result.errors
        ? Object.values(result.errors).flat().join(' ')
        : result.message || 'Permintaan gagal.',
    );
    e.status = res.status;
    e.fields = result.errors;
    throw e;
  }
  if (path === '/login' || path === '/logout' || path === '/register')
    csrf = '';
  return result;
}
export async function init() {
  const [me, info] = await Promise.all([api('/me'), api('/info')]);
  state.user = me.user;
  state.info = info;
  state.ready = true;
}
export const money = (value) =>
  new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(Number(value || 0));
export function date(value) {
  if (!value) return '—';
  const dateOnly = /^\d{4}-\d{2}-\d{2}$/.test(value);
  const input = dateOnly ? new Date(value + 'T12:00:00Z') : new Date(value);
  const format = state.info?.settings?.date_format || 'd/m/Y',
    timeZone = dateOnly
      ? 'UTC'
      : state.info?.settings?.timezone || 'Asia/Jakarta';
  if (format === 'd M Y')
    return new Intl.DateTimeFormat('id-ID', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
      timeZone,
    }).format(input);
  const p = Object.fromEntries(
    new Intl.DateTimeFormat('en-GB', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      timeZone,
    })
      .formatToParts(input)
      .map((p) => [p.type, p.value]),
  );
  return format === 'Y-m-d'
    ? `${p.year}-${p.month}-${p.day}`
    : `${p.day}/${p.month}/${p.year}`;
}
export const params = (obj) => {
  const p = new URLSearchParams();
  Object.entries(obj).forEach(([k, v]) => {
    if (v !== '' && v !== null && v !== undefined && v !== false)
      p.set(k, v === true ? '1' : v);
  });
  return p.toString();
};
export const dateTime = (value) =>
  value
    ? date(value) +
      ' ' +
      new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: state.info?.settings?.timezone || 'Asia/Jakarta',
      }).format(new Date(value))
    : '—';
export function calendarDate(offsetDays = 0) {
  const p = Object.fromEntries(
    new Intl.DateTimeFormat('en-GB', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      timeZone: state.info?.settings?.timezone || 'Asia/Jakarta',
    })
      .formatToParts(new Date())
      .map((p) => [p.type, p.value]),
  );
  const value = new Date(`${p.year}-${p.month}-${p.day}T12:00:00Z`);
  value.setUTCDate(value.getUTCDate() + offsetDays);
  return value.toISOString().slice(0, 10);
}
