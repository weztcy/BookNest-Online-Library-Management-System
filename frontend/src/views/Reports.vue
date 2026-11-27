<script setup>
import { reactive, ref, onMounted, watch, computed } from 'vue';
import { Download, Filter } from 'lucide-vue-next';
import {
  api,
  state,
  params,
  can,
  showError,
  money,
  calendarDate,
} from '../lib/api';
const filter = reactive({
    type: 'collection',
    from: calendarDate(-365),
    to: calendarDate(),
    status: '',
    category: '',
    publisher: '',
  }),
  data = ref(null),
  busy = ref(false);
async function load() {
  busy.value = true;
  try {
    data.value = await api('/reports?' + params(filter));
  } catch (e) {
    showError(e);
  } finally {
    busy.value = false;
  }
}
onMounted(load);
watch(
  () => filter.type,
  () => {
    filter.status = '';
    filter.category = '';
    filter.publisher = '';
  },
);
function exportCsv() {
  window.location.assign('/api/reports?' + params({ ...filter, export: true }));
}
const summary = computed(() => {
  const rows = data.value?.rows || [];
  if (!rows.length) return [];
  if ('Nominal' in rows[0])
    return ['Nominal', 'Dibayar', 'Saldo']
      .filter((k) => k in rows[0])
      .map((k) => ({
        label: k,
        value: money(rows.reduce((n, r) => n + Number(r[k] || 0), 0)),
      }));
  return Object.entries(
    rows.reduce((counts, r) => {
      if (r.Status) counts[r.Status] = (counts[r.Status] || 0) + 1;
      return counts;
    }, {}),
  ).map(([label, value]) => ({ label, value }));
});
const popular = computed(() => {
  if (!data.value?.rows[0]?.Pinjam) return [];
  return Object.entries(
    data.value.rows
      .filter((r) => r.Pinjam)
      .reduce((counts, r) => {
        counts[r.Judul] = (counts[r.Judul] || 0) + 1;
        return counts;
      }, {}),
  )
    .sort((a, b) => b[1] - a[1])
    .slice(0, 5);
});
</script>
<template>
  <section class="panel report-filter">
    <form @submit.prevent="load">
      <div class="form-grid report-fields">
        <label
          >Jenis laporan<select v-model="filter.type">
            <option value="collection">Koleksi & inventaris</option>
            <option value="loans">Peminjaman</option>
            <option value="members">Keanggotaan</option>
            <option value="fines">Denda</option>
            <option value="payments">Pembayaran denda</option>
          </select></label
        ><label
          >Periode mulai<input
            type="date"
            v-model="filter.from"
            required /></label
        ><label
          >Periode akhir<input
            type="date"
            v-model="filter.to"
            required /></label
        ><label v-if="filter.type !== 'payments'"
          >Status<input
            v-model="filter.status"
            placeholder="Semua (contoh: Active)" /></label
        ><template v-if="filter.type === 'collection'"
          ><label
            >Kategori<select v-model="filter.category">
              <option value="">Semua kategori</option>
              <option
                v-for="c in state.info?.categories"
                :value="c.id"
                :key="c.id"
              >
                {{ c.name }}
              </option>
            </select></label
          ><label
            >Penerbit<select v-model="filter.publisher">
              <option value="">Semua penerbit</option>
              <option
                v-for="c in state.info?.publishers"
                :value="c.id"
                :key="c.id"
              >
                {{ c.name }}
              </option>
            </select></label
          ></template
        >
      </div>
      <div class="row justify-end">
        <button
          class="btn primary"
          :disabled="busy"
        >
          <Filter :size="16" />{{
            busy ? 'Memuat…' : 'Tampilkan laporan'
          }}</button
        ><button
          v-if="can('reports.export')"
          type="button"
          class="btn secondary"
          @click="exportCsv"
        >
          <Download :size="17" />Ekspor CSV
        </button>
      </div>
    </form>
  </section>
  <div class="report-caption">
    <h2>
      Hasil laporan <span class="muted">({{ data?.total || 0 }})</span>
    </h2>
    <span class="muted small-text"
      >{{ data?.period.from }} — {{ data?.period.to }}</span
    >
  </div>
  <div
    v-if="summary.length"
    class="report-summary"
  >
    <div
      v-for="s in summary"
      :key="s.label"
      class="panel"
    >
      <span class="muted small-text">{{ s.label }}</span>
      <h2>{{ s.value }}</h2>
    </div>
  </div>
  <section
    v-if="popular.length"
    class="panel popular-list"
  >
    <h3>Buku paling sering dipinjam pada periode terpilih</h3>
    <div
      v-for="[title, count] in popular"
      :key="title"
    >
      <strong>{{ title }}</strong
      ><span>{{ count }} peminjaman</span>
    </div>
  </section>
  <div class="panel table-wrap">
    <table v-if="data?.rows.length">
      <thead>
        <tr>
          <th
            v-for="k in Object.keys(data.rows[0])"
            :key="k"
          >
            {{ k }}
          </th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(r, i) in data.rows"
          :key="i"
        >
          <td
            v-for="(v, k) in r"
            :key="k"
          >
            {{ v ?? '—' }}
          </td>
        </tr>
      </tbody>
    </table>
    <div
      v-else
      class="empty-state"
    >
      <h3>Belum ada data pada periode ini.</h3>
      <p>Ubah periode atau filter untuk melihat laporan lain.</p>
    </div>
  </div>
</template>
