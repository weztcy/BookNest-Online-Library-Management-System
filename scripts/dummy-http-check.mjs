// End-to-end reads against persisted data; only sign-ins/CSV exports append audit records.
import { readFileSync, writeFileSync } from 'node:fs';
import assert from 'node:assert/strict';

const base = process.env.BOOKNEST_URL || 'http://localhost:8088';
assert.match(base, /^http:\/\/(localhost|127\.0\.0\.1):\d+$/);
const env = Object.fromEntries(readFileSync(new URL('../.env', import.meta.url), 'utf8').replace(/^\uFEFF/, '').split(/\r?\n/).filter(l => l.includes('=')).map(l => [l.slice(0, l.indexOf('=')), l.slice(l.indexOf('=') + 1)]));
let checks = 0;
const result = { checked_at: new Date().toISOString(), modules: {}, reports: {}, accounts: {} };
function client() {
  const cookies = new Map();
  let token;
  return async function request(path, method = 'GET', data, retry = 0) {
    const response = await fetch(base + '/api' + path, { method, headers: { Accept: 'application/json', Cookie: [...cookies].map(([k, v]) => k + '=' + v).join('; '), ...(data ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token } : {}) }, ...(data ? { body: JSON.stringify(data) } : {}) });
    for (const cookie of response.headers.getSetCookie()) {
      const pair = cookie.split(';')[0], index = pair.indexOf('=');
      cookies.set(pair.slice(0, index), pair.slice(index + 1));
    }
    const text = await response.text();
    if (response.status === 429 && retry < 2) {
      const waitMs = Math.min(60000, Math.max(1000, Number(response.headers.get('retry-after') || 60) * 1000));
      console.log(`Menunggu pembatasan permintaan lokal: ${Math.ceil(waitMs / 1000)} detik.`);
      await new Promise(resolve => setTimeout(resolve, waitMs));
      return request(path, method, data, retry + 1);
    }
    assert(response.ok, `${path}: HTTP ${response.status} ${text.slice(0, 300)}`);
    checks++;
    const body = response.headers.get('content-type')?.includes('json') ? JSON.parse(text) : text;
    if (path === '/csrf') token = body.token;
    return body;
  };
}
async function login(email) {
  const c = client();
  await c('/csrf');
  await c('/login', 'POST', { email, password: env.DEMO_PASSWORD });
  await c('/csrf');
  return c;
}
const publicClient = client();
const info = await publicClient('/info');
assert(info.counts.books >= 600);
const first = await publicClient('/books');
const second = await publicClient('/books?page=2');
assert(!first.data.some(b => second.data.some(c => c.id === b.id)), 'Pagination repeats records');
const known = (await publicClient('/books?q=Rekayasa%20Sistem%20Digital')).data[0];
assert(known);
const detail = await publicClient('/books/' + known.id);
assert(detail.synopsis && detail.copies.length === 5 && detail.authors.length && detail.categories.length && detail.publisher);
for (const query of [`q=${encodeURIComponent(detail.isbn)}`, `author=${detail.authors[0].id}`, `category=${detail.categories[0].id}&publisher=${detail.publisher.id}&year=${detail.year}`, 'available=1', 'sort=popular', 'sort=year']) {
  assert((await publicClient('/books?' + query)).total > 0, query);
}
assert.equal((await publicClient('/books?q=ZZZ_NO_MATCH_223366')).total, 0);
await publicClient('/csrf');
await publicClient('/forgot-password', 'POST', { email: 'dummy.member0001@booknest.test' });
const admin = await login('admin@booknest.local');
const aggregateDashboard = await admin('/dashboard');
for (const endpoint of ['books?include_archived=1', 'copies', 'users', 'loans', 'reservations', 'renewals', 'fines', 'incidents', 'notifications', 'audit']) {
  const page = await admin('/' + endpoint);
  assert(page.total > 0 && page.data.length > 0, endpoint);
  result.modules[endpoint.split('?')[0]] = page.total;
  if (page.last_page > 1) {
    const next = await admin('/' + endpoint + (endpoint.includes('?') ? '&' : '?') + 'page=2');
    assert(next.data.length && next.current_page === 2, endpoint + ' page 2');
    assert(!page.data.some(x => next.data.some(y => y.id === x.id)), endpoint + ' duplicate pagination');
  }
}
for (const [endpoint, statuses] of Object.entries({ copies: ['Available', 'Borrowed', 'Reserved', 'Damaged', 'Lost', 'Maintenance', 'Archived'], users: ['Active', 'Pending', 'Suspended', 'Expired', 'Rejected'], loans: ['Active', 'Overdue', 'Pending', 'Returned', 'Cancelled'], reservations: ['Pending', 'Queued', 'Ready', 'Fulfilled', 'Cancelled', 'Expired'], fines: ['Unpaid', 'Partially Paid', 'Paid', 'Waived'] })) {
  for (const status of statuses) {
    const page = await admin(`/${endpoint}?status=${encodeURIComponent(status)}`);
    assert(page.total > 0, endpoint + ' empty ' + status);
    assert(page.data.every(r => r.status === status));
  }
}
for (const type of ['authors', 'categories', 'publishers']) assert((await admin('/references/' + type)).length > 0);
assert((await admin('/roles')).roles.length >= 3);
assert((await admin('/settings')).library_name);
for (const endpoint of ['users?q=dummy.member', 'copies?q=DUMMY-BN-', 'loans?q=PJM-', 'audit?q=loan.']) assert((await admin('/' + endpoint)).total > 0);
const copy = (await admin('/copies?q=DUMMY-BN-')).data[0];
assert((await admin('/copies/' + copy.id)).events.length > 0);
const loan = (await admin('/loans')).data[0];
assert((await admin('/loans/' + loan.id)).items.length > 0);
const member = (await admin('/users?q=dummy.member0001')).data[0];
const profile = await admin('/users/' + member.id);
assert(profile.loans.length && profile.reservations.length && profile.fines.length);
for (const group of ['day', 'month', 'year']) {
  const dashboard = await admin('/dashboard?group=' + group);
  assert(Object.keys(dashboard.trend).length > 0 && dashboard.popular.length && dashboard.activity.length);
  assert(dashboard.counts.active_loans > 0 && dashboard.counts.pending_loans > 0 && dashboard.counts.returned_today > 0 && dashboard.counts.fine_balance > 0);
}
for (const type of ['collection', 'loans', 'members', 'fines', 'payments']) {
  const url = '/reports?type=' + type;
  const report = await admin(url);
  assert(report.total > 0 && report.total === report.rows.length, type + ' default 30-day report');
  if (report.rows[0].Status) {
    const status = report.rows[0].Status;
    const filtered = await admin(url + '&status=' + encodeURIComponent(status));
    assert(filtered.total > 0 && filtered.rows.every(row => row.Status === status), type + ' report status filter');
  }
  const csv = await admin(url + '&export=1');
  assert(typeof csv === 'string');
  const lines = csv.trim().split(/\r?\n/);
  assert.equal(lines.length - 1, report.total, type + ' CSV row count');
  result.reports[type] = { last_30_days: report.total, csv_rows: lines.length - 1 };
  const fullHistory = await admin(url + '&from=2000-01-01&to=2099-01-01');
  assert(fullHistory.total >= report.total && fullHistory.rows.length === fullHistory.total, type + ' full history');
  result.reports[type].full_history = fullHistory.total;
  if (type === 'fines') {
    const balance = report.rows.filter(row => ['Unpaid', 'Partially Paid'].includes(row.Status)).reduce((sum, row) => sum + Number(row.Saldo), 0);
    assert.equal(Number(aggregateDashboard.counts.fine_balance), balance, 'Dashboard balance differs from fine report');
    result.reports[type].outstanding_balance = balance;
  }
  if (type === 'collection') assert((await admin(url + '&from=2000-01-01&to=2099-01-01&category=' + detail.categories[0].id)).total > 0);
}
for (const email of ['anggota@booknest.local', 'sari@booknest.local', 'dummy.member0001@booknest.test', 'petugas@booknest.local']) {
  const c = await login(email);
  const account = (await c('/me')).user;
  const summary = {};
  for (const endpoint of ['loans', 'reservations', 'fines', 'notifications']) {
    const page = await c('/' + endpoint);
    assert(page.total > 0, email + ' empty ' + endpoint);
    if (account.role.name === 'Member') assert(page.data.every(row => row.user_id === account.id), email + ' ownership: ' + endpoint);
    summary[endpoint] = page.total;
  }
  const dashboard = await c('/dashboard');
  assert(dashboard.activity.length > 0 && Object.keys(dashboard.trend).length > 0 && dashboard.popular.length > 0);
  summary.trend_points = Object.keys(dashboard.trend).length;
  result.accounts[email] = summary;
}
result.http_checks = checks;
writeFileSync(new URL('../docs/DUMMY_HTTP_VERIFICATION.json', import.meta.url), JSON.stringify(result, null, 2) + '\n');
console.log(JSON.stringify(result, null, 2));
