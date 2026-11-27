<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import {
  BookOpen,
  ArrowUpRight,
  Plus,
  CalendarClock,
  Wallet,
  Bell,
  Check,
  ArrowRight,
  Search,
  RotateCw,
  ArrowDownLeft,
} from 'lucide-vue-next';
import {
  calendarDate,
  api,
  state,
  staff,
  can,
  params,
  money,
  date,
  dateTime,
  flash,
  showError,
} from '../lib/api';
import Status from '../components/Status.vue';
import BookCover from '../components/BookCover.vue';
import Pagination from '../components/Pagination.vue';
import FormModal from '../components/FormModal.vue';
const route = useRoute(),
  section = computed(() => route.path.slice(1)),
  result = ref(null),
  busy = ref(true),
  modal = ref(null),
  members = ref([]),
  memberSearch = ref(''),
  filter = reactive({ status: '', q: '', page: 1 }),
  period = reactive({
    from: calendarDate(-29),
    to: calendarDate(),
    group: 'day',
  }),
  profile = reactive({
    ...state.user,
    password: '',
    password_confirmation: '',
    current_password: '',
  }),
  profileError = ref('');
const title = computed(
  () =>
    ({
      dashboard: 'Setiap hari, cerita baru.',
      pinjaman: staff.value ? 'Sirkulasi buku' : 'Pinjaman saya',
      reservasi: staff.value ? 'Reservasi & antrean' : 'Reservasi saya',
      denda: staff.value ? 'Denda & pembayaran' : 'Denda saya',
      notifikasi: 'Kotak notifikasi',
      profil: 'Profil saya',
    })[section.value],
);
const subtitle = computed(
  () =>
    ({
      dashboard: staff.value
        ? 'Pantau koleksi dan aktivitas perpustakaan dalam satu tempat.'
        : 'Bacaan, rencana, dan perjalanan membacamu, semuanya di sini.',
      pinjaman:
        'Kelola pengajuan, jatuh tempo, pengembalian, dan riwayat peminjaman.',
      reservasi: 'Pantau antrean dan buku yang siap diambil.',
      denda: 'Rincian tagihan dan riwayat pembayaran yang tercatat.',
      notifikasi: 'Kabar terbaru seputar aktivitas perpustakaanmu.',
      profil: 'Perbarui informasi pribadi dan keamanan akun.',
    })[section.value],
);
const statuses = computed(() =>
  section.value === 'pinjaman'
    ? ['Pending', 'Active', 'Overdue', 'Returned', 'Cancelled']
    : section.value === 'reservasi'
      ? ['Pending', 'Queued', 'Ready', 'Fulfilled', 'Cancelled', 'Expired']
      : ['Unpaid', 'Partially Paid', 'Paid', 'Waived'],
);
const endpoint = computed(
  () =>
    ({
      pinjaman: 'loans',
      reservasi: 'reservations',
      denda: 'fines',
      notifikasi: 'notifications',
      dashboard: 'dashboard',
    })[section.value],
);
async function load() {
  busy.value = true;
  try {
    if (section.value !== 'profil')
      result.value = await api(
        '/' +
          endpoint.value +
          '?' +
          params(section.value === 'dashboard' ? period : filter),
      );
  } catch (e) {
    showError(e);
  } finally {
    busy.value = false;
  }
}
onMounted(load);
function setPage(p) {
  filter.page = p;
  load();
}
async function searchMembers() {
  try {
    members.value = (
      await api(
        '/users?' +
          params({
            q: memberSearch.value,
            members_only: true,
            status: 'Active',
          }),
      )
    ).data;
  } catch (e) {
    showError(e);
  }
}
async function checkout() {
  await searchMembers();
  modal.value = {
    title: 'Catat peminjaman baru',
    description:
      'Pilih anggota aktif dan masukkan kode inventaris setiap eksemplar. Tanggal jatuh tempo dihitung otomatis.',
    fields: [
      {
        key: 'user_id',
        label: 'Anggota',
        type: 'select',
        required: true,
        options: members.value.map((u) => ({
          value: u.id,
          label: u.member_number + ' · ' + u.name,
        })),
      },
      {
        key: 'codes',
        label: 'Kode inventaris',
        type: 'textarea',
        required: true,
        hint: 'Pisahkan beberapa kode dengan koma atau baris baru.',
      },
    ],
    initial: { user_id: '', codes: '' },
    kind: 'checkout',
    save: async (f) => {
      const codes = [
        ...new Set(
          f.codes
            .split(/[,\n]/)
            .map((s) => s.trim())
            .filter(Boolean),
        ),
      ];
      const ids = [];
      for (const code of codes) {
        const p = await api('/copies?q=' + encodeURIComponent(code));
        const c = p.data.find((c) => c.inventory_code === code);
        if (!c) throw new Error('Kode ' + code + ' tidak ditemukan.');
        ids.push(c.id);
      }
      await api('/loans', 'POST', {
        user_id: Number(f.user_id),
        copy_ids: ids,
      });
      flash('Peminjaman berhasil dicatat.');
    },
  };
}
function confirm(title, path, data = {}, reason = false) {
  modal.value = {
    title,
    description: 'Pastikan data sudah sesuai sebelum melanjutkan.',
    fields: reason
      ? [{ key: 'reason', label: 'Alasan', type: 'textarea', required: true }]
      : [],
    initial: { reason: '' },
    save: async (f) => {
      await api(path, 'POST', {
        ...data,
        ...(reason ? { reason: f.reason } : {}),
      });
      flash('Tindakan berhasil diproses.');
    },
  };
}
function returnLoan(loan) {
  modal.value = {
    title: 'Proses pengembalian',
    description:
      'Pilih eksemplar yang dikembalikan. Item lainnya tetap menjadi pinjaman aktif.',
    fields: [],
    kind: 'returns',
    initial: {
      items: loan.items
        .filter((i) => !i.returned_at)
        .map((i) => ({
          item_id: i.id,
          code: i.copy.inventory_code,
          title: i.copy.book.title,
          selected: false,
          condition: 'Good',
          reason: '',
          fee: 0,
        })),
    },
    save: async (f) => {
      const items = f.items
        .filter((i) => i.selected)
        .map((i) => ({
          item_id: i.item_id,
          condition: i.condition,
          reason: i.reason,
          fee: Number(i.fee) || 0,
        }));
      if (!items.length) throw new Error('Pilih minimal satu eksemplar.');
      await api('/loans/' + loan.id + '/returns', 'POST', { items });
      flash('Pengembalian berhasil dicatat.');
    },
  };
}
function payment(f) {
  modal.value = {
    title: 'Catat pembayaran denda',
    description:
      'Saldo tersisa ' +
      money(f.amount - f.paid) +
      '. Pembayaran dicatat secara manual oleh petugas.',
    fields: [
      {
        key: 'amount',
        label: 'Nominal (Rp)',
        type: 'number',
        min: 1,
        max: f.amount - f.paid,
        required: true,
      },
      {
        key: 'method',
        label: 'Metode',
        type: 'select',
        options: [
          { value: 'Cash', label: 'Tunai' },
          { value: 'Transfer', label: 'Transfer bank' },
          { value: 'Other', label: 'Lainnya' },
        ],
        required: true,
      },
      {
        key: 'paid_at',
        label: 'Tanggal pembayaran',
        type: 'date',
        required: true,
      },
      { key: 'reference', label: 'Referensi bukti' },
    ],
    initial: {
      amount: f.amount - f.paid,
      method: 'Cash',
      paid_at: calendarDate(),
      reference: '',
    },
    save: async (v) => {
      await api('/fines/' + f.id + '/payments', 'POST', {
        ...v,
        amount: Number(v.amount),
      });
      flash('Pembayaran berhasil dicatat.');
    },
  };
}
async function read(n) {
  try {
    await api('/notifications/' + n.id, 'PATCH');
    await load();
  } catch (e) {
    showError(e);
  }
}
async function saveProfile() {
  busy.value = true;
  profileError.value = '';
  try {
    const r = await api('/profile', 'PUT', profile);
    state.user = r.user;
    profile.password = '';
    profile.password_confirmation = '';
    profile.current_password = '';
    flash('Profil berhasil diperbarui.');
  } catch (e) {
    profileError.value = e.message;
  } finally {
    busy.value = false;
  }
}
const tiles = computed(() => {
  const c = result.value?.counts || {};
  return staff.value
    ? [
        ['Judul dalam koleksi', c.books, BookOpen, 'green'],
        ['Transaksi aktif', c.active_loans, CalendarClock, 'orange'],
        ['Anggota aktif', c.active_members, BookOpen, 'blue'],
        ['Denda belum lunas', money(c.fine_balance), Wallet, 'pink'],
      ]
    : [
        ['Transaksi aktif', c.active_loans, BookOpen, 'green'],
        ['Reservasi aktif', c.reservations, CalendarClock, 'orange'],
        ['Denda belum lunas', money(c.fine_balance), Wallet, 'pink'],
        ['Kabar belum dibaca', c.unread, Bell, 'blue'],
      ];
});
const maxTrend = computed(() =>
  Math.max(1, ...Object.values(result.value?.trend || {})),
);
</script>
<template>
  <div class="page-heading">
    <div>
      <span class="eyebrow">{{
        section === 'dashboard'
          ? `HALO, ${state.user?.name.split(' ')[0].toUpperCase()}`
          : 'PERPUSTAKAAN / ' + (staff ? 'OPERASIONAL' : 'AKUN SAYA')
      }}</span>
      <h1>{{ title }}</h1>
      <p class="muted">{{ subtitle }}</p>
    </div>
    <button
      v-if="section === 'pinjaman' && can('loans.manage')"
      class="btn primary"
      @click="checkout"
    >
      <Plus :size="17" />Catat peminjaman</button
    ><RouterLink
      v-else-if="section === 'dashboard' || section === 'reservasi'"
      to="/katalog"
      class="btn secondary"
      >Jelajahi buku <ArrowUpRight :size="17"
    /></RouterLink>
  </div>
  <div
    v-if="busy"
    class="loading-bar"
    aria-label="Memuat data"
  ></div>
  <template v-if="section === 'dashboard' && result"
    ><div class="dashboard-tiles">
      <div
        v-for="[label, value, Icon, color] in tiles"
        class="stat-tile"
        :key="label"
      >
        <span
          class="stat-icon"
          :class="color"
          ><component
            :is="Icon"
            :size="20" /></span
        ><span class="muted">{{ label }}</span
        ><strong>{{ value ?? 0 }}</strong>
      </div>
    </div>
    <div
      class="dashboard-alert"
      v-if="result.counts.overdue_loans"
    >
      <CalendarClock :size="20" /><span
        ><strong
          >{{ result.counts.overdue_loans }} transaksi melewati jatuh
          tempo.</strong
        >
        {{
          staff
            ? 'Segera tindak lanjuti pengembalian.'
            : 'Kembalikan buku untuk menghindari tambahan denda.'
        }}</span
      ><RouterLink to="/pinjaman">Lihat pinjaman →</RouterLink>
    </div>
    <div class="dashboard-columns">
      <section class="panel">
        <div class="panel-title">
          <div>
            <span class="eyebrow">JANGAN LEWATKAN CERITANYA</span>
            <h2>{{ staff ? 'Jatuh tempo terdekat' : 'Sedang kamu baca' }}</h2>
          </div>
          <RouterLink
            to="/pinjaman"
            class="text-link"
            >Lihat semua <ArrowUpRight :size="16"
          /></RouterLink>
        </div>
        <div
          v-for="item in result.due_items"
          class="due-book"
          :key="item.id"
        >
          <BookCover
            :book="item.copy.book"
            small
          />
          <div>
            <h3>{{ item.copy.book.title }}</h3>
            <p class="muted mono">{{ item.copy.inventory_code }}</p>
            <span class="small-text"
              >Jatuh tempo {{ date(item.due_date) }}</span
            >
          </div>
          <Status :value="item.loan.status" />
        </div>
        <div
          v-if="!result.due_items.length"
          class="empty-state compact"
        >
          <BookOpen />
          <p>Belum ada buku yang sedang dipinjam.</p>
          <RouterLink
            to="/katalog"
            class="text-link"
            >Temukan bacaan baru →</RouterLink
          >
        </div>
      </section>
      <section class="panel activity-panel">
        <div class="panel-title">
          <h2>Aktivitas terbaru</h2>
          <span class="small-text muted">Tercatat otomatis</span>
        </div>
        <div
          v-for="a in result.activity"
          :key="a.id"
          class="activity-item"
        >
          <span class="activity-dot"></span>
          <div>
            <strong>{{ a.title || a.action }}</strong>
            <p>{{ a.message || a.actor?.name || 'Sistem' }}</p>
            <small>{{ date(a.created_at) }}</small>
          </div>
        </div>
        <p
          v-if="!result.activity.length"
          class="muted"
        >
          Belum ada aktivitas.
        </p>
      </section>
    </div>
    <section class="panel">
      <div class="panel-title">
        <div>
          <h2>{{ staff ? 'Tren peminjaman' : 'Perjalanan membacamu' }}</h2>
          <p class="muted small-text">
            Jumlah eksemplar dipinjam · {{ date(result.period.from) }} —
            {{ date(result.period.to) }}
          </p>
        </div>
        <form
          class="row date-filters"
          @submit.prevent="load"
        >
          <input
            type="date"
            v-model="period.from"
            aria-label="Mulai periode"
            required
          /><span>—</span
          ><input
            type="date"
            v-model="period.to"
            aria-label="Akhir periode"
            required
          /><select
            v-model="period.group"
            aria-label="Kelompok statistik"
          >
            <option value="day">Harian</option>
            <option value="month">Bulanan</option>
            <option value="year">Tahunan</option></select
          ><button class="btn secondary">Terapkan</button>
        </form>
      </div>
      <div
        class="trend-chart"
        v-if="Object.keys(result.trend).length"
      >
        <div
          v-for="(count, key) in result.trend"
          :key="key"
          class="trend-column"
        >
          <strong>{{ count }}</strong>
          <div
            class="trend-bar"
            :style="{ height: (count / maxTrend) * 110 + 6 + 'px' }"
          ></div>
          <span>{{ key }}</span>
        </div>
      </div>
      <p
        v-else
        class="empty-state compact"
      >
        Belum ada peminjaman pada periode ini.
      </p>
      <div
        class="popular-list"
        v-if="result.popular.length"
      >
        <h3>Buku populer pada periode ini</h3>
        <div
          v-for="(b, i) in result.popular"
          :key="b.title"
        >
          <span class="muted">0{{ i + 1 }}</span
          ><strong>{{ b.title }}</strong
          ><span>{{ b.count }} peminjaman</span>
        </div>
      </div>
      <div
        v-if="staff"
        class="inventory-summary"
      >
        <span>{{ result.counts.copies }} total eksemplar</span>
        <span>{{ result.counts.reservations }} reservasi aktif</span>
        <span
          v-for="s in result.counts.copy_statuses"
          :key="s.status"
          ><Status :value="s.status" /> <b>{{ s.count }}</b></span
        ><span
          >{{ result.counts.returned_today }} item dikembalikan hari ini</span
        ><span>{{ result.counts.pending_loans }} pengajuan menunggu</span>
      </div>
    </section>
    <section
      v-if="!staff && result.active_reservations?.length"
      class="panel"
    >
      <div class="panel-title">
        <h2>Reservasi & antreanmu</h2>
        <RouterLink
          to="/reservasi"
          class="text-link"
          >Lihat semua →</RouterLink
        >
      </div>
      <div
        v-for="r in result.active_reservations"
        :key="r.id"
        class="due-book"
      >
        <div>
          <RouterLink :to="'/buku/' + r.book_id"
            ><h3>{{ r.book.title }}</h3></RouterLink
          >
          <p class="muted small-text">
            {{
              r.queue_position
                ? 'Urutan antrean ' + r.queue_position
                : r.status === 'Ready'
                  ? 'Ambil sebelum ' + dateTime(r.expires_at)
                  : 'Menunggu pemeriksaan petugas'
            }}
          </p>
        </div>
        <Status :value="r.status" />
      </div></section></template
  ><template v-else-if="['pinjaman', 'reservasi', 'denda'].includes(section)"
    ><form
      class="list-toolbar"
      @submit.prevent="
        filter.page = 1;
        load();
      "
    >
      <div
        class="search-input"
        v-if="section === 'pinjaman'"
      >
        <Search :size="18" /><input
          v-model="filter.q"
          placeholder="Nomor transaksi atau kode inventaris"
          aria-label="Cari pinjaman"
        />
      </div>
      <select
        v-model="filter.status"
        aria-label="Filter status"
      >
        <option value="">Semua status</option>
        <option
          v-for="s in statuses"
          :key="s"
          :value="s"
        >
          {{ s }}
        </option></select
      ><button class="btn secondary">Terapkan filter</button
      ><span class="muted">{{ result?.total || 0 }} catatan</span>
    </form>
    <template v-if="section === 'pinjaman'"
      ><article
        class="panel loan-card"
        v-for="loan in result?.data"
        :key="loan.id"
      >
        <div class="loan-head">
          <div>
            <strong class="mono">{{ loan.number }}</strong>
            <p class="muted small-text">
              {{ staff ? loan.user.name + ' · ' : ''
              }}{{ date(loan.created_at) }}
            </p>
          </div>
          <Status :value="loan.status" />
        </div>
        <div
          class="loan-item"
          v-for="i in loan.items"
          :key="i.id"
        >
          <BookCover
            :book="i.copy.book"
            small
          />
          <div class="loan-item-info">
            <RouterLink :to="'/buku/' + i.copy.book_id"
              ><strong>{{ i.copy.book.title }}</strong></RouterLink
            >
            <p class="muted mono small-text">{{ i.copy.inventory_code }}</p>
            <p
              v-if="i.borrowed_at"
              class="small-text muted"
            >
              Dipinjam {{ date(i.borrowed_at) }}
            </p>
            <span class="small-text">{{
              i.returned_at
                ? 'Dikembalikan ' + date(i.returned_at)
                : 'Jatuh tempo ' + date(i.due_date)
            }}</span>
            <p
              v-if="i.returned_at"
              class="small-text muted"
            >
              Kondisi: {{ i.return_condition }}
            </p>
            <p
              v-for="r in i.renewals"
              :key="r.id"
              class="small-text muted"
            >
              Perpanjangan: {{ r.status }} {{ r.reason ? '— ' + r.reason : '' }}
            </p>
          </div>
          <button
            v-if="
              !i.returned_at &&
              i.borrowed_at &&
              state.user.role.name === 'Member'
            "
            class="btn secondary small"
            @click="
              confirm('Ajukan perpanjangan', '/loan-items/' + i.id + '/renew')
            "
          >
            <RotateCw :size="15" />Perpanjang
          </button>
        </div>
        <div class="loan-footer">
          <span class="small-text muted"
            >{{ loan.items.length }} eksemplar · Durasi
            {{ loan.policy.loan_days }} hari</span
          >
          <div class="row">
            <template v-if="loan.status === 'Pending'"
              ><button
                class="btn secondary small"
                @click="
                  confirm(
                    'Batalkan pengajuan',
                    '/loans/' + loan.id + '/action',
                    { action: 'cancel' },
                    true,
                  )
                "
              >
                Batalkan</button
              ><button
                v-if="can('loans.manage')"
                class="btn primary small"
                @click="
                  confirm(
                    'Setujui peminjaman',
                    '/loans/' + loan.id + '/action',
                    { action: 'approve' },
                  )
                "
              >
                Setujui & serahkan buku
              </button></template
            ><button
              v-if="
                ['Active', 'Overdue'].includes(loan.status) &&
                can('loans.manage')
              "
              class="btn primary small"
              @click="returnLoan(loan)"
            >
              <ArrowDownLeft :size="16" />Proses pengembalian
            </button>
          </div>
        </div>
      </article></template
    ><template v-if="section === 'reservasi'"
      ><div class="panel table-wrap">
        <table>
          <thead>
            <tr>
              <th>Reservasi / buku</th>
              <th v-if="staff">Anggota</th>
              <th>Status</th>
              <th>Antrean / pengambilan</th>
              <th>Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="r in result?.data"
              :key="r.id"
            >
              <td>
                <RouterLink :to="'/buku/' + r.book_id"
                  ><strong>{{ r.book.title }}</strong></RouterLink
                ><small class="block muted mono">{{ r.number }}</small>
              </td>
              <td v-if="staff">{{ r.user.name }}</td>
              <td><Status :value="r.status" /></td>
              <td>
                <span v-if="r.queue_position"
                  >Urutan {{ r.queue_position }}</span
                ><span v-else-if="r.status === 'Ready'"
                  >Sebelum {{ dateTime(r.expires_at)
                  }}<small class="block">{{
                    r.copy?.inventory_code
                  }}</small></span
                ><span v-else>—</span>
              </td>
              <td>
                <div class="row wrap">
                  <button
                    v-if="can('reservations.manage') && r.status === 'Pending'"
                    class="btn primary small"
                    @click="
                      confirm(
                        'Setujui reservasi',
                        '/reservations/' + r.id + '/action',
                        { action: 'approve' },
                      )
                    "
                  >
                    Setujui</button
                  ><button
                    v-if="
                      ['Pending', 'Queued', 'Ready'].includes(r.status) &&
                      (!staff || can('reservations.manage'))
                    "
                    class="btn secondary small"
                    @click="
                      confirm(
                        'Batalkan reservasi',
                        '/reservations/' + r.id + '/action',
                        { action: 'cancel' },
                        true,
                      )
                    "
                  >
                    Batalkan</button
                  ><button
                    v-if="
                      r.status === 'Ready' &&
                      !staff &&
                      state.info?.settings.self_loan
                    "
                    class="btn primary small"
                    @click="
                      confirm('Ajukan peminjaman buku reservasi', '/loans', {
                        copy_ids: [r.book_copy_id],
                      })
                    "
                  >
                    Ajukan pinjam
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div></template
    ><template v-if="section === 'denda'"
      ><article
        v-for="f in result?.data"
        :key="f.id"
        class="panel fine-card"
      >
        <div class="loan-head">
          <div>
            <span class="eyebrow">DENDA #{{ f.id }} · {{ f.type }}</span>
            <h2>{{ money(f.amount) }}</h2>
            <p class="muted">
              {{ staff ? f.user.name + ' · ' : '' }}{{ f.reason }}
            </p>
          </div>
          <Status :value="f.status" />
        </div>
        <div class="fine-summary">
          <span
            >Dibayar <strong>{{ money(f.paid) }}</strong></span
          ><span
            >Saldo
            <strong>{{
              money(f.status === 'Waived' ? 0 : f.amount - f.paid)
            }}</strong></span
          ><span v-if="f.calculation"
            >{{ f.calculation.days }} hari × {{ money(f.calculation.rate)
            }}<small class="block muted"
              >{{ date(f.calculation.due_date) }} —
              {{ date(f.calculation.returned_date) }}</small
            ></span
          >
        </div>
        <details v-if="f.payments.length">
          <summary>Riwayat pembayaran ({{ f.payments.length }})</summary>
          <div
            v-for="p in f.payments"
            :key="p.id"
            class="payment-row"
          >
            <span>{{ date(p.paid_at) }}</span
            ><strong>{{ money(p.amount) }}</strong
            ><span
              >{{ p.method }} · {{ p.reference || 'Tanpa referensi' }}</span
            >
          </div>
        </details>
        <div
          class="row justify-end"
          v-if="!['Paid', 'Waived'].includes(f.status)"
        >
          <button
            v-if="can('fines.waive')"
            class="btn secondary small"
            @click="
              confirm(
                'Bebaskan saldo denda',
                '/fines/' + f.id + '/waive',
                {},
                true,
              )
            "
          >
            Bebaskan denda</button
          ><button
            v-if="can('fines.manage')"
            class="btn primary small"
            @click="payment(f)"
          >
            Catat pembayaran
          </button>
        </div>
      </article></template
    >
    <div
      v-if="!busy && !result?.total"
      class="empty-state panel"
    >
      <BookOpen :size="30" />
      <h3>Belum ada catatan</h3>
      <p>Aktivitas yang sesuai filter akan muncul di sini.</p>
    </div>
    <Pagination
      :page="result"
      @change="setPage" /></template
  ><template v-else-if="section === 'notifikasi'"
    ><section class="panel">
      <article
        v-for="n in result?.data"
        :key="n.id"
        class="notification"
        :class="{ unread: !n.read_at }"
      >
        <span class="stat-icon green"><Bell :size="19" /></span>
        <div>
          <strong>{{ n.title }}</strong>
          <p>{{ n.message }}</p>
          <small class="muted">{{ date(n.created_at) }}</small>
        </div>
        <button
          v-if="!n.read_at"
          class="btn secondary small"
          @click="read(n)"
        >
          <Check :size="15" />Tandai dibaca</button
        ><span
          v-else
          class="muted small-text"
          >Sudah dibaca</span
        >
      </article>
      <div
        v-if="!result?.total && !busy"
        class="empty-state"
      >
        <Bell />
        <h3>Semua tenang di sini.</h3>
        <p>Notifikasi perpustakaanmu akan muncul di sini.</p>
      </div>
    </section>
    <Pagination
      :page="result"
      @change="setPage"
  /></template>
  <section
    v-else-if="section === 'profil'"
    class="panel profile-panel"
  >
    <div class="profile-header">
      <span class="avatar large">{{ state.user.name[0] }}</span>
      <div>
        <h2>{{ state.user.name }}</h2>
        <p class="muted">
          {{ state.user.member_number || state.user.role.name }} · Bergabung
          {{ date(state.user.created_at) }}
        </p>
      </div>
      <Status :value="state.user.status" />
    </div>
    <div
      v-if="profileError"
      class="alert error"
      role="alert"
    >
      {{ profileError }}
    </div>
    <form @submit.prevent="saveProfile">
      <div class="form-grid">
        <label
          >Nama lengkap<input
            v-model="profile.name"
            required
            autocomplete="name" /></label
        ><label
          >Email<input
            v-model="profile.email"
            type="email"
            required
            autocomplete="email" /></label
        ><label
          >Telepon<input
            v-model="profile.phone"
            required
            autocomplete="tel" /></label
        ><label class="wide"
          >Alamat<textarea
            v-model="profile.address"
            required
            autocomplete="street-address"
          ></textarea>
        </label>
      </div>
      <h3 class="form-section-title">Keamanan akun</h3>
      <p class="muted small-text">
        Isi kata sandi saat ini jika mengubah email atau kata sandi.
      </p>
      <div class="form-grid">
        <label
          >Kata sandi saat ini<input
            v-model="profile.current_password"
            type="password"
            autocomplete="current-password" /></label
        ><label
          >Kata sandi baru<input
            v-model="profile.password"
            type="password"
            minlength="10"
            autocomplete="new-password" /></label
        ><label
          >Konfirmasi kata sandi baru<input
            v-model="profile.password_confirmation"
            type="password"
            minlength="10"
            autocomplete="new-password"
        /></label>
      </div>
      <div class="modal-footer">
        <button
          class="btn primary"
          :disabled="busy"
        >
          Simpan profil
        </button>
      </div>
    </form>
  </section>
  <FormModal
    v-if="modal"
    :title="modal.title"
    :description="modal.description"
    :fields="modal.fields"
    :initial="modal.initial"
    :save="modal.save"
    @close="modal = null"
    @saved="load"
    ><template #default="{ form }"
      ><div
        v-if="modal.kind === 'checkout'"
        class="member-search"
      >
        <label
          >Cari anggota
          <div class="row">
            <input
              v-model="memberSearch"
              placeholder="Nama, ID, atau email"
            /><button
              type="button"
              class="btn secondary"
              @click="
                searchMembers().then(
                  () =>
                    (modal.fields[0].options = members.map((u) => ({
                      value: u.id,
                      label: u.member_number + ' · ' + u.name,
                    }))),
                )
              "
            >
              Cari
            </button>
          </div></label
        >
      </div>
      <div
        v-if="modal.kind === 'returns'"
        class="return-items"
      >
        <div
          class="return-entry"
          v-for="i in form.items"
          :key="i.item_id"
        >
          <label class="checkbox-label"
            ><input
              type="checkbox"
              v-model="i.selected"
            /><strong>{{ i.title }}</strong>
            <span class="mono muted">{{ i.code }}</span></label
          >
          <div
            v-if="i.selected"
            class="form-grid"
          >
            <label
              >Kondisi<select
                v-model="i.condition"
                @change="
                  i.fee =
                    i.condition === 'Lost'
                      ? state.info.settings.lost_fee
                      : i.condition === 'Damaged'
                        ? state.info.settings.damage_fee
                        : 0
                "
              >
                <option value="Good">Baik</option>
                <option value="Damaged">Rusak</option>
                <option value="Lost">Hilang</option>
                <option value="Maintenance">Perawatan</option>
              </select></label
            ><template v-if="i.condition !== 'Good'"
              ><label
                >Biaya kerusakan / kehilangan (Rp)<input
                  v-model="i.fee"
                  type="number"
                  min="0" /></label
              ><label class="wide"
                >Alasan / kronologi<textarea
                  v-model="i.reason"
                  required
                ></textarea></label
            ></template>
          </div>
        </div></div></template
  ></FormModal>
</template>
