<script setup>
import { ref, onMounted, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ArrowLeft, Bookmark, BookOpen, MapPin } from 'lucide-vue-next';
import { api, state, staff, flash, showError } from '../lib/api';
import BookCover from '../components/BookCover.vue';
import Status from '../components/Status.vue';
import FormModal from '../components/FormModal.vue';
const route = useRoute(),
  router = useRouter(),
  book = ref(null),
  modal = ref(null);
const available = computed(
  () => book.value?.copies.filter((c) => c.status === 'Available') || [],
);
async function load() {
  try {
    book.value = await api('/books/' + route.params.id);
  } catch (e) {
    showError(e);
  }
}
onMounted(load);
function action(type) {
  if (!state.user) {
    router.push({ path: '/login', query: { next: route.fullPath } });
    return;
  }
  modal.value = type;
}
async function submit(f) {
  if (modal.value === 'reserve')
    await api('/reservations', 'POST', { book_id: book.value.id });
  else await api('/loans', 'POST', { copy_ids: [Number(f.copy_id)] });
  flash(
    modal.value === 'reserve'
      ? 'Reservasi berhasil dibuat. Lihat status di Reservasi saya.'
      : 'Pengajuan peminjaman berhasil dikirim.',
  );
  await load();
}
</script>
<template>
  <div
    class="detail-page"
    v-if="book"
  >
    <RouterLink
      to="/katalog"
      class="back-link"
      ><ArrowLeft :size="16" />Kembali ke katalog</RouterLink
    >
    <div class="detail-grid">
      <div
        class="detail-cover"
        :style="{ background: book.cover_color + '12' }"
      >
        <BookCover :book="book" /><span class="shelf-note"
          ><BookOpen :size="16" /> KOLEKSI BOOKNEST</span
        >
      </div>
      <div class="detail-copy">
        <span class="eyebrow">{{
          book.categories.map((c) => c.name).join(' / ')
        }}</span>
        <h1>{{ book.title }}</h1>
        <p class="detail-author">
          {{ book.authors.map((a) => a.name).join(', ') }}
        </p>
        <div class="detail-availability">
          <span
            class="green-dot"
            :class="{ empty: !available.length }"
          ></span
          >{{ available.length }} dari {{ book.copies.length }} eksemplar
          tersedia
        </div>
        <p class="synopsis">{{ book.synopsis }}</p>
        <dl class="book-facts">
          <div>
            <dt>Penerbit</dt>
            <dd>{{ book.publisher.name }}</dd>
          </div>
          <div>
            <dt>Tahun terbit</dt>
            <dd>{{ book.year }}</dd>
          </div>
          <div>
            <dt>Bahasa</dt>
            <dd>{{ book.language }}</dd>
          </div>
          <div>
            <dt>Halaman</dt>
            <dd>{{ book.pages }} halaman</dd>
          </div>
          <div>
            <dt>ISBN</dt>
            <dd>{{ book.isbn || 'Belum dicantumkan' }}</dd>
          </div>
        </dl>
        <div
          v-if="!staff"
          class="detail-actions"
        >
          <button
            v-if="state.info?.settings.self_loan"
            class="btn primary"
            :disabled="
              !available.length ||
              (state.user && state.user.status !== 'Active')
            "
            @click="action('loan')"
          >
            <BookOpen :size="18" />Ajukan peminjaman</button
          ><button
            class="btn secondary"
            :disabled="state.user && state.user.status !== 'Active'"
            @click="action('reserve')"
          >
            <Bookmark :size="18" />Reservasi buku
          </button>
        </div>
        <p class="muted small-text">
          Pengambilan dan pengembalian buku dilakukan di perpustakaan.
        </p>
      </div>
    </div>
    <section class="panel detail-inventory">
      <div class="panel-title">
        <h2>Ketersediaan eksemplar</h2>
        <span class="muted">{{ book.copies.length }} eksemplar</span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Kode inventaris</th>
              <th>Lokasi rak</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="copy in book.copies"
              :key="copy.id"
            >
              <td class="mono">{{ copy.inventory_code }}</td>
              <td>
                <span class="row"><MapPin :size="15" />{{ copy.shelf }}</span>
              </td>
              <td><Status :value="copy.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
    <FormModal
      v-if="modal"
      :title="modal === 'reserve' ? 'Reservasi buku' : 'Ajukan peminjaman'"
      :description="
        modal === 'reserve'
          ? 'Buku akan dialokasikan sesuai urutan antrean dan kelayakan keanggotaan. Batas pengambilan terlihat pada reservasi.'
          : 'Permintaan akan diproses sesuai kebijakan perpustakaan. Tanggal jatuh tempo ditetapkan saat peminjaman aktif.'
      "
      :fields="
        modal === 'reserve'
          ? []
          : [
              {
                key: 'copy_id',
                label: 'Pilih eksemplar',
                type: 'select',
                required: true,
                options: available.map((c) => ({
                  value: c.id,
                  label: c.inventory_code + ' · Rak ' + c.shelf,
                })),
              },
            ]
      "
      :initial="{ copy_id: available[0]?.id }"
      :save="submit"
      submit-label="Konfirmasi"
      @close="modal = null"
    />
  </div>
  <div
    v-else
    class="empty-state"
  >
    Memuat detail buku…
  </div>
</template>
