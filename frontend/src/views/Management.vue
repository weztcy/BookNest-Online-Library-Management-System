<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { Plus, Search, X, FileText } from 'lucide-vue-next';
import {
  calendarDate,
  api,
  state,
  params,
  date,
  money,
  flash,
  showError,
  can,
} from '../lib/api';
import FormModal from '../components/FormModal.vue';
import Pagination from '../components/Pagination.vue';
import DataTable from '../components/DataTable.vue';
import Status from '../components/Status.vue';
import Settings from './Settings.vue';
import Reports from './Reports.vue';
import Roles from './Roles.vue';
const route = useRoute(),
  section = route.path.split('/').pop(),
  result = ref(null),
  busy = ref(false),
  modal = ref(null),
  detail = ref(null),
  referenceType = ref('categories'),
  filter = reactive({ q: '', status: '', page: 1 }),
  lookup = reactive({ books: [], members: [], copies: [] }),
  lookupSearch = ref('');
const title = {
  buku: 'Koleksi buku',
  inventaris: 'Eksemplar & inventaris',
  referensi: 'Data referensi',
  anggota: 'Anggota & pengguna',
  perpanjangan: 'Permintaan perpanjangan',
  insiden: 'Buku rusak & hilang',
  laporan: 'Laporan perpustakaan',
  pengaturan: 'Pengaturan perpustakaan',
  role: 'Role & hak akses',
  audit: 'Jejak audit',
}[section];
const path = computed(
  () =>
    ({
      buku: '/books',
      inventaris: '/copies',
      referensi: '/references/' + referenceType.value,
      anggota: '/users',
      perpanjangan: '/renewals',
      insiden: '/incidents',
      audit: '/audit',
    })[section],
);
const columns = computed(
  () =>
    ({
      buku: [
        { key: 'title', label: 'Judul buku' },
        {
          key: 'authors',
          label: 'Penulis',
          format: (r) => r.authors.map((a) => a.name).join(', '),
        },
        { key: 'year', label: 'Tahun' },
        { key: 'copies_count', label: 'Eksemplar' },
        { key: 'available_count', label: 'Tersedia' },
        {
          key: 'archived',
          label: 'Status',
          format: (r) => (r.archived ? 'Diarsipkan' : 'Aktif'),
        },
      ],
      inventaris: [
        { key: 'inventory_code', label: 'Kode inventaris' },
        { key: 'book.title', label: 'Judul buku' },
        { key: 'shelf', label: 'Rak' },
        { key: 'status', label: 'Status' },
        { key: 'condition', label: 'Kondisi' },
      ],
      referensi: [
        { key: 'name', label: 'Nama' },
        {
          key: 'archived',
          label: 'Status',
          format: (r) => (r.archived ? 'Diarsipkan' : 'Aktif'),
        },
      ],
      anggota: [
        { key: 'name', label: 'Nama' },
        { key: 'member_number', label: 'ID anggota' },
        { key: 'email', label: 'Email' },
        { key: 'role.name', label: 'Role' },
        { key: 'status', label: 'Status' },
      ],
      perpanjangan: [
        { key: 'item.copy.book.title', label: 'Buku' },
        { key: 'item.loan.user.name', label: 'Anggota' },
        {
          key: 'old_due_date',
          label: 'Jatuh tempo lama',
          format: (r) => date(r.old_due_date),
        },
        {
          key: 'new_due_date',
          label: 'Jatuh tempo baru',
          format: (r) => date(r.new_due_date),
        },
        { key: 'status', label: 'Status' },
      ],
      insiden: [
        { key: 'copy.inventory_code', label: 'Kode inventaris' },
        { key: 'copy.book.title', label: 'Buku' },
        { key: 'type', label: 'Jenis' },
        {
          key: 'occurred_at',
          label: 'Tanggal',
          format: (r) => date(r.occurred_at),
        },
        { key: 'status', label: 'Status' },
      ],
      audit: [
        {
          key: 'created_at',
          label: 'Waktu',
          format: (r) => date(r.created_at),
        },
        { key: 'actor.name', label: 'Pelaku' },
        { key: 'action', label: 'Aktivitas' },
        { key: 'entity_type', label: 'Entitas' },
        { key: 'entity_id', label: 'ID' },
      ],
    })[section] || [],
);
const rows = computed(() =>
  Array.isArray(result.value) ? result.value : result.value?.data || [],
);
const opts = (arr) =>
  arr.map((i) => ({
    value: i.id,
    label: i.name || i.title || i.inventory_code,
  }));
const field = (key, label, type = 'text', extra = {}) => ({
  key,
  label,
  type,
  required: true,
  ...extra,
});
const today = () => calendarDate();
async function load() {
  if (!path.value) return;
  busy.value = true;
  try {
    result.value = await api(
      path.value +
        '?' +
        params({ ...filter, include_archived: section === 'buku' }),
    );
  } catch (e) {
    showError(e);
  } finally {
    busy.value = false;
  }
}
onMounted(load);
async function findLookup(kind) {
  try {
    const p =
      kind === 'books'
        ? '/books?per_page=48&q='
        : kind === 'members'
          ? '/users?members_only=1&q='
          : '/copies?q=';
    lookup[kind] = (await api(p + encodeURIComponent(lookupSearch.value))).data;
  } catch (e) {
    showError(e);
  }
}
async function edit(row = null) {
  try {
    let fields = [],
      initial = {},
      description = '',
      kind = '',
      save;
    if (section === 'buku') {
      const [authors, categories, publishers] = await Promise.all(
        ['authors', 'categories', 'publishers'].map((t) =>
          api('/references/' + t),
        ),
      );
      fields = [
        field('title', 'Judul buku'),
        field('isbn', 'ISBN', 'text', { required: false }),
        field('synopsis', 'Sinopsis', 'textarea'),
        field('author_ids', 'Penulis', 'multiselect', {
          options: opts(authors.filter((a) => !a.archived)),
          hint: 'Gunakan Ctrl / Cmd untuk memilih lebih dari satu.',
        }),
        field('category_ids', 'Kategori', 'multiselect', {
          options: opts(categories.filter((a) => !a.archived)),
        }),
        field('publisher_id', 'Penerbit', 'select', {
          options: opts(publishers.filter((a) => !a.archived)),
        }),
        field('year', 'Tahun terbit', 'number', { min: 1000, max: 2200 }),
        field('language', 'Bahasa'),
        field('pages', 'Jumlah halaman', 'number', { min: 1 }),
        field('cover_url', 'URL sampul', 'url', { required: false }),
        field('cover_color', 'Warna sampul', 'color'),
        field('archived', 'Arsipkan judul', 'checkbox', { required: false }),
      ];
      initial = row
        ? {
            ...row,
            author_ids: row.authors.map((a) => a.id),
            category_ids: row.categories.map((a) => a.id),
          }
        : {
            title: '',
            isbn: '',
            synopsis: '',
            author_ids: [],
            category_ids: [],
            publisher_id: '',
            year: new Date().getFullYear(),
            language: 'Indonesia',
            pages: 1,
            cover_url: '',
            cover_color: '#244c43',
            archived: false,
          };
      description =
        'Data judul dipisahkan dari eksemplar fisik. Tambahkan eksemplar melalui menu Inventaris.';
      save = async (f) =>
        api('/books' + (row ? '/' + row.id : ''), row ? 'PUT' : 'POST', {
          ...f,
          year: Number(f.year),
          pages: Number(f.pages),
        });
    } else if (section === 'referensi') {
      fields = [
        field('name', 'Nama'),
        field('archived', 'Arsipkan data', 'checkbox', { required: false }),
      ];
      initial = row
        ? { name: row.name, archived: !!row.archived }
        : { name: '', archived: false };
      save = (f) =>
        api(path.value + (row ? '/' + row.id : ''), row ? 'PUT' : 'POST', f);
    } else if (section === 'inventaris') {
      if (row) {
        fields = [
          field('status', 'Status', 'select', {
            options: [
              'Available',
              'Maintenance',
              'Damaged',
              'Lost',
              'Archived',
            ],
          }),
          field('shelf', 'Lokasi rak'),
          field('condition', 'Kondisi'),
          field('reason', 'Alasan perubahan', 'textarea'),
        ];
        initial = { ...row, reason: '' };
        save = (f) => api('/copies/' + row.id, 'PUT', f);
      } else {
        await findLookup('books');
        kind = 'books';
        fields = [
          field('book_id', 'Judul buku', 'select', {
            options: opts(lookup.books),
          }),
          field('codes', 'Kode inventaris', 'textarea', {
            hint: 'Pisahkan kode unik dengan koma atau baris baru.',
          }),
          field('shelf', 'Lokasi rak'),
          field('condition', 'Kondisi awal'),
          field('acquired_at', 'Tanggal perolehan', 'date'),
          field('source', 'Sumber perolehan', 'text', { required: false }),
          field('price', 'Harga per eksemplar (Rp)', 'number', { min: 0 }),
        ];
        initial = {
          book_id: '',
          codes: '',
          shelf: '',
          condition: 'Baik',
          acquired_at: today(),
          source: '',
          price: 0,
        };
        save = (f) =>
          api('/copies', 'POST', {
            ...f,
            book_id: Number(f.book_id),
            price: Number(f.price),
            codes: f.codes
              .split(/[,\n]/)
              .map((s) => s.trim())
              .filter(Boolean),
          });
      }
    } else if (section === 'anggota') {
      const roles = can('users.manage') ? await api('/user-roles') : [];
      fields = [
        field('name', 'Nama lengkap'),
        field('email', 'Email', 'email'),
        field('phone', 'Nomor telepon', 'tel'),
        field('address', 'Alamat', 'textarea'),
        field('status', 'Status', 'select', {
          options: ['Pending', 'Active', 'Suspended', 'Expired', 'Rejected'],
        }),
        ...(can('users.manage')
          ? [field('role_id', 'Role', 'select', { options: opts(roles) })]
          : []),
        field(
          'password',
          row ? 'Kata sandi baru (opsional)' : 'Kata sandi',
          'password',
          {
            required: !row,
            hint: 'Minimal 10 karakter dengan huruf dan angka.',
          },
        ),
        field('reason', 'Alasan / catatan administratif', 'textarea'),
      ];
      initial = row
        ? { ...row, password: '', reason: '' }
        : {
            name: '',
            email: '',
            phone: '',
            address: '',
            status: 'Active',
            password: '',
            role_id: roles.find((r) => r.name === 'Member')?.id,
            reason: '',
          };
      save = (f) =>
        api('/users' + (row ? '/' + row.id : ''), row ? 'PUT' : 'POST', {
          ...f,
          ...(f.role_id ? { role_id: Number(f.role_id) } : {}),
        });
    } else if (section === 'insiden') {
      await Promise.all([findLookup('copies'), findLookup('members')]);
      kind = 'copies';
      fields = [
        field('book_copy_id', 'Eksemplar', 'select', {
          options: lookup.copies.map((c) => ({
            value: c.id,
            label: c.inventory_code + ' · ' + c.book.title,
          })),
        }),
        field('type', 'Jenis kasus', 'select', {
          options: ['Damaged', 'Lost', 'Maintenance'],
        }),
        field('description', 'Jenis kerusakan / kronologi', 'textarea'),
        field('occurred_at', 'Tanggal kejadian', 'date'),
        field('user_id', 'Anggota terkait', 'select', {
          required: false,
          options: opts(lookup.members),
        }),
        field('documentation_url', 'URL dokumentasi', 'url', {
          required: false,
        }),
        field('status', 'Status kasus', 'select', {
          options: ['Open', 'Resolved'],
        }),
        field('copy_status', 'Status eksemplar setelah tindakan', 'select', {
          options: ['Available', 'Damaged', 'Lost', 'Maintenance', 'Archived'],
        }),
        field('resolution', 'Tindak lanjut / penyelesaian', 'textarea', {
          required: false,
        }),
        ...(!row
          ? [
              field('fee', 'Biaya penggantian (Rp)', 'number', {
                required: false,
                min: 0,
              }),
            ]
          : []),
      ];
      initial = row
        ? {
            ...row,
            user_id: row.user_id || '',
            copy_status: row.copy.status,
            documentation_url: row.documentation_url || '',
            resolution: row.resolution || '',
            fee: 0,
          }
        : {
            book_copy_id: '',
            user_id: '',
            type: 'Damaged',
            description: '',
            occurred_at: today(),
            status: 'Open',
            copy_status: 'Damaged',
            resolution: '',
            documentation_url: '',
            fee: 0,
          };
      save = (f) =>
        api('/incidents' + (row ? '/' + row.id : ''), row ? 'PUT' : 'POST', {
          ...f,
          book_copy_id: Number(f.book_copy_id),
          user_id: f.user_id ? Number(f.user_id) : null,
          fee: Number(f.fee) || 0,
        });
    }
    modal.value = {
      title:
        (row ? 'Ubah ' : 'Tambah ') +
        {
          buku: 'judul buku',
          inventaris: 'eksemplar',
          referensi: 'data referensi',
          anggota: 'anggota / pengguna',
          insiden: 'kasus buku',
        }[section],
      fields,
      initial,
      description,
      kind,
      save: async (f) => {
        await save(f);
        flash('Data berhasil disimpan.');
        state.info = await api('/info');
      },
    };
  } catch (e) {
    showError(e);
  }
}
async function inspect(row) {
  try {
    detail.value =
      section === 'inventaris'
        ? await api('/copies/' + row.id)
        : section === 'anggota'
          ? await api('/users/' + row.id)
          : row;
  } catch (e) {
    showError(e);
  }
}
function decide(row, action) {
  modal.value = {
    title: action === 'approve' ? 'Setujui perpanjangan' : 'Tolak perpanjangan',
    description:
      'Persetujuan memeriksa ulang kelayakan dan reservasi anggota lain.',
    fields:
      action === 'reject'
        ? [field('reason', 'Alasan penolakan', 'textarea')]
        : [],
    initial: { reason: '' },
    save: async (f) => {
      await api('/renewals/' + row.id + '/action', 'POST', {
        action,
        reason: f.reason,
      });
      flash('Perpanjangan diproses.');
    },
  };
}
async function refreshLookup() {
  await findLookup(modal.value.kind);
  const kind = modal.value.kind;
  modal.value.fields[0].options =
    kind === 'copies'
      ? lookup.copies.map((c) => ({
          value: c.id,
          label: c.inventory_code + ' · ' + c.book.title,
        }))
      : opts(lookup[kind]);
}
</script>
<template>
  <div class="page-heading">
    <div>
      <span class="eyebrow">RUANG PENGELOLA / BOOKNEST</span>
      <h1>{{ title }}</h1>
      <p class="muted">
        {{
          {
            buku: 'Rawat koleksi yang memperluas cakrawala pembaca.',
            inventaris:
              'Setiap eksemplar memiliki identitas dan riwayatnya sendiri.',
            referensi: 'Kelola penulis, kategori, dan penerbit koleksi.',
            anggota:
              'Kelola keanggotaan, verifikasi pendaftaran, dan status akun.',
            perpanjangan:
              'Tinjau permintaan dengan memperhatikan ketersediaan dan antrean.',
            insiden:
              'Catat kondisi, biaya penggantian, dan tindak lanjut kasus.',
            laporan: 'Data operasional yang dapat difilter dan diekspor.',
            pengaturan: 'Sesuaikan layanan dengan kebijakan perpustakaan.',
            role: 'Atur tindakan yang dapat dilakukan setiap peran.',
            audit: 'Telusuri pelaku, waktu, dan perubahan data penting.',
          }[section]
        }}
      </p>
    </div>
    <button
      v-if="
        ['buku', 'inventaris', 'referensi', 'anggota', 'insiden'].includes(
          section,
        )
      "
      class="btn primary"
      @click="edit()"
    >
      <Plus :size="17" />Tambah data
    </button>
  </div>
  <Settings v-if="section === 'pengaturan'" /><Reports
    v-else-if="section === 'laporan'"
  /><Roles v-else-if="section === 'role'" /><template v-else
    ><div
      v-if="busy"
      class="loading-bar"
    ></div>
    <form
      class="list-toolbar"
      @submit.prevent="
        filter.page = 1;
        load();
      "
    >
      <select
        v-if="section === 'referensi'"
        v-model="referenceType"
        @change="load"
        aria-label="Jenis referensi"
      >
        <option value="categories">Kategori</option>
        <option value="authors">Penulis</option>
        <option value="publishers">Penerbit</option>
      </select>
      <div
        class="search-input"
        v-if="['buku', 'inventaris', 'anggota', 'audit'].includes(section)"
      >
        <Search :size="18" /><input
          v-model="filter.q"
          :placeholder="
            section === 'audit'
              ? 'Cari aktivitas…'
              : 'Cari nama, judul, atau kode…'
          "
          aria-label="Cari data"
        />
      </div>
      <select
        v-if="['inventaris', 'anggota'].includes(section)"
        v-model="filter.status"
        aria-label="Status data"
      >
        <option value="">Semua status</option>
        <option
          v-for="s in section === 'anggota'
            ? ['Pending', 'Active', 'Suspended', 'Expired', 'Rejected']
            : [
                'Available',
                'Reserved',
                'Borrowed',
                'Maintenance',
                'Damaged',
                'Lost',
                'Archived',
              ]"
          :key="s"
        >
          {{ s }}
        </option></select
      ><button class="btn secondary">Terapkan</button
      ><span class="muted">{{ result?.total ?? rows.length }} catatan</span>
    </form>
    <DataTable
      :rows="rows"
      :columns="columns"
      ><template #title="{ row }"
        ><RouterLink :to="'/buku/' + row.id"
          ><strong>{{ row.title }}</strong></RouterLink
        ></template
      ><template #actions="{ row }"
        ><template
          v-if="
            ['buku', 'inventaris', 'referensi', 'anggota', 'insiden'].includes(
              section,
            )
          "
          ><button
            class="btn secondary small"
            @click="edit(row)"
          >
            Ubah</button
          ><button
            v-if="['inventaris', 'anggota', 'insiden'].includes(section)"
            class="btn plain small"
            @click="inspect(row)"
          >
            Detail
          </button></template
        ><template v-if="section === 'perpanjangan'"
          ><button
            v-if="row.status === 'Pending'"
            class="btn primary small"
            @click="decide(row, 'approve')"
          >
            Setujui</button
          ><button
            v-if="row.status === 'Pending'"
            class="btn secondary small"
            @click="decide(row, 'reject')"
          >
            Tolak</button
          ><span
            v-if="row.reason"
            class="small-text"
            >{{ row.reason }}</span
          ></template
        ><button
          v-if="section === 'audit'"
          class="btn secondary small"
          @click="inspect(row)"
        >
          Lihat perubahan
        </button></template
      ></DataTable
    ><Pagination
      v-if="!Array.isArray(result)"
      :page="result"
      @change="
        filter.page = $event;
        load();
      "
    />
    <section
      v-if="detail"
      class="panel inspect-panel"
    >
      <div class="panel-title">
        <h2>
          Detail
          {{
            section === 'anggota'
              ? 'anggota'
              : section === 'inventaris'
                ? 'inventaris'
                : section === 'audit'
                  ? 'perubahan'
                  : 'kasus'
          }}
        </h2>
        <button
          class="icon-btn"
          @click="detail = null"
          aria-label="Tutup detail"
        >
          <X />
        </button>
      </div>
      <template v-if="section === 'anggota'"
        ><h3>{{ detail.user.name }} · {{ detail.user.member_number }}</h3>
        <p class="muted">{{ detail.user.email }} · {{ detail.user.phone }}</p>
        <p class="muted small-text">
          Bergabung {{ date(detail.user.created_at) }}
        </p>
        <p>{{ detail.user.address }}</p>
        <p class="small-text muted">
          Catatan administratif: {{ detail.user.status_reason || '—' }}
        </p>
        <h3>Pinjaman ({{ detail.loans.length }})</h3>
        <p
          v-for="l in detail.loans"
          :key="l.id"
        >
          {{ l.number }} · {{ l.status }} ·
          {{ l.items.map((i) => i.copy.book.title).join(', ') }}
        </p>
        <h3>Reservasi ({{ detail.reservations.length }})</h3>
        <p
          v-for="r in detail.reservations"
          :key="r.id"
        >
          {{ r.book.title }} · {{ r.status }}
        </p>
        <h3>Denda ({{ detail.fines.length }})</h3>
        <p
          v-for="f in detail.fines"
          :key="f.id"
        >
          {{ f.reason }} · {{ money(f.amount) }} · {{ f.status }}
        </p></template
      ><template v-else-if="section === 'inventaris'"
        ><h3>{{ detail.inventory_code }} · {{ detail.book.title }}</h3>
        <p class="muted">
          Sumber: {{ detail.source || '—' }} · Perolehan
          {{ date(detail.acquired_at) }} · {{ money(detail.price) }}
        </p>
        <h3>Riwayat inventaris</h3>
        <article
          class="inventory-event"
          v-for="e in detail.events"
          :key="e.id"
        >
          <strong>{{ e.reason }}</strong>
          <p>
            {{ e.before?.status || 'Baru' }} → {{ e.after.status }} · Rak
            {{ e.before?.shelf || '—' }} → {{ e.after.shelf }} · Kondisi
            {{ e.after.condition }}
          </p>
          <small class="muted"
            >{{ date(e.created_at) }} · Petugas #{{
              e.actor_id || 'Sistem'
            }}</small
          >
        </article></template
      ><template v-else-if="section === 'insiden'"
        ><p>{{ detail.description }}</p>
        <p>
          Tanggal: {{ date(detail.occurred_at) }} · Pelapor #{{
            detail.actor_id
          }}
          · Anggota terkait #{{ detail.user_id || '—' }}
        </p>
        <p>Tindak lanjut: {{ detail.resolution || 'Belum ada' }}</p>
        <a
          v-if="detail.documentation_url"
          :href="detail.documentation_url"
          target="_blank"
          rel="noopener"
          >Lihat dokumentasi ↗</a
        ></template
      ><template v-else
        ><p>Alasan: {{ detail.reason || '—' }}</p>
        <div class="audit-diff">
          <div>
            <h3>Sebelum</h3>
            <pre>{{ JSON.stringify(detail.before, null, 2) }}</pre>
          </div>
          <div>
            <h3>Sesudah</h3>
            <pre>{{ JSON.stringify(detail.after, null, 2) }}</pre>
          </div>
        </div></template
      >
    </section></template
  ><FormModal
    v-if="modal"
    :title="modal.title"
    :description="modal.description"
    :fields="modal.fields"
    :initial="modal.initial"
    :save="modal.save"
    @close="
      modal = null;
      lookupSearch = '';
    "
    @saved="load"
    ><div
      v-if="modal.kind"
      class="member-search"
    >
      <label
        >Cari {{ modal.kind === 'books' ? 'judul buku' : 'kode inventaris' }}
        <div class="row">
          <input
            v-model="lookupSearch"
            placeholder="Kata kunci pencarian"
          /><button
            type="button"
            class="btn secondary"
            @click="refreshLookup"
          >
            Cari
          </button>
        </div></label
      >
    </div></FormModal
  >
</template>
