<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
  Search,
  ArrowUpRight,
  ArrowRight,
  SlidersHorizontal,
  BookOpen,
  Sparkles,
  Check,
  ChevronDown,
} from 'lucide-vue-next';
import { api, state, params, showError } from '../lib/api';
import BookCover from '../components/BookCover.vue';
import Pagination from '../components/Pagination.vue';
const route = useRoute(),
  router = useRouter(),
  home = computed(() => route.path === '/'),
  filters = reactive({
    q: route.query.q || '',
    category: route.query.category || '',
    author: '',
    publisher: '',
    year: '',
    available: false,
    sort: 'title',
    page: 1,
  }),
  page = ref(null),
  busy = ref(false),
  expanded = ref(false),
  search = ref(filters.q);
let request = 0;
async function load() {
  const id = ++request;
  busy.value = true;
  try {
    const result = await api('/books?' + params(filters));
    if (id === request) page.value = result;
  } catch (e) {
    showError(e);
  } finally {
    if (id === request) busy.value = false;
  }
}
watch(filters, load, { immediate: true });
watch(
  () => route.query,
  () => {
    filters.q = route.query.q || '';
    search.value = filters.q;
    filters.category = route.query.category || '';
    filters.page = 1;
  },
);
function apply() {
  filters.q = search.value.trim();
  filters.page = 1;
  if (home.value)
    router.push({ path: '/katalog', query: filters.q ? { q: filters.q } : {} });
}
function category(id) {
  filters.category = filters.category === id ? '' : id;
  filters.page = 1;
}
function reset() {
  Object.assign(filters, {
    q: '',
    category: '',
    author: '',
    publisher: '',
    year: '',
    available: false,
    sort: 'title',
    page: 1,
  });
  search.value = '';
}
</script>
<template>
  <section
    v-if="home"
    class="hero"
  >
    <div class="hero-copy">
      <span class="eyebrow"
        ><span class="tiny-line"></span> PERPUSTAKAAN, LEBIH DEKAT.</span
      >
      <h1>Temukan buku.<br />Temukan <em>dunia baru.</em></h1>
      <p>
        Setiap halaman membuka kemungkinan.<br />Jelajahi koleksi, pilih bacaan,
        dan mulai perjalananmu<br class="desktop-only" />
        bersama BookNest.
      </p>
      <form
        class="hero-search"
        @submit.prevent="apply"
      >
        <Search :size="21" /><input
          v-model="search"
          aria-label="Cari buku"
          placeholder="Judul buku, penulis, atau ISBN…"
        /><button class="btn primary">
          Cari buku <ArrowRight :size="17" />
        </button>
      </form>
      <div class="hero-foot">
        <span
          ><BookOpen :size="16" /> {{ state.info?.counts.books || 0 }} judul
          untuk dijelajahi</span
        ><i></i
        ><span
          ><span class="green-dot"></span>
          {{ state.info?.counts.copies || 0 }} eksemplar tersedia</span
        >
      </div>
    </div>
    <div
      class="hero-visual"
      aria-hidden="true"
    >
      <div class="visual-orbit orbit-one"></div>
      <div class="visual-orbit orbit-two"></div>
      <span class="visual-star">✳</span>
      <div class="hero-book book-back">
        <BookCover
          :book="{
            title: 'Filosofi Teras',
            authors: [{ name: 'Henry Manampiring' }],
            cover_color: '#bd654b',
          }"
        />
      </div>
      <div class="hero-book book-front">
        <BookCover
          :book="{
            title: 'Laut Bercerita',
            authors: [{ name: 'Leila S. Chudori' }],
            cover_color: '#254e61',
          }"
        />
      </div>
      <div class="visual-caption">
        <span class="circle-icon"><Sparkles :size="18" /></span>
        <div>
          Bacaan baru, perspektif baru.<small
            >Temukan yang menginspirasimu.</small
          >
        </div>
      </div>
      <span class="visual-note">a little reading, a little wonder.</span>
    </div>
  </section>
  <section class="catalog-section">
    <div class="section-top">
      <div>
        <span class="eyebrow">RAK PILIHAN UNTUKMU</span>
        <h2>
          {{
            home
              ? 'Bacaan berikutnya, dimulai di sini.'
              : 'Jelajahi koleksi buku'
          }}
        </h2>
        <p class="muted">
          Dari cerita yang menghangatkan hingga gagasan yang menggerakkan.
        </p>
      </div>
      <RouterLink
        v-if="home"
        to="/katalog"
        class="text-link"
        >Lihat seluruh koleksi <ArrowUpRight :size="18"
      /></RouterLink>
    </div>
    <form
      v-if="!home"
      class="catalog-search"
      @submit.prevent="apply"
    >
      <Search :size="20" /><input
        v-model="search"
        placeholder="Cari judul, penulis, ISBN, atau kategori…"
        aria-label="Cari katalog"
      /><button class="btn primary">Cari buku</button>
    </form>
    <div class="category-row">
      <button
        :class="{ selected: !filters.category }"
        @click="
          filters.category = '';
          filters.page = 1;
        "
      >
        Semua buku</button
      ><button
        v-for="c in state.info?.categories"
        :key="c.id"
        :class="{ selected: Number(filters.category) === c.id }"
        @click="category(c.id)"
      >
        {{ c.name }}
      </button>
    </div>
    <div class="catalog-toolbar">
      <span class="muted"
        >{{ busy ? 'Memuat koleksi…' : `${page?.total || 0} buku ditemukan` }}
        <span v-if="filters.q">untuk “{{ filters.q }}”</span></span
      >
      <div class="row">
        <button
          class="btn plain"
          @click="expanded = !expanded"
          :aria-expanded="expanded"
        >
          <SlidersHorizontal :size="16" />Filter</button
        ><select
          v-model="filters.sort"
          aria-label="Urutkan buku"
          @change="filters.page = 1"
        >
          <option value="title">Judul A–Z</option>
          <option value="year">Tahun terbaru</option>
          <option value="popular">Paling populer</option>
        </select>
      </div>
    </div>
    <div
      v-if="expanded"
      class="filter-panel"
    >
      <label
        >Penulis<select
          v-model="filters.author"
          @change="filters.page = 1"
        >
          <option value="">Semua penulis</option>
          <option
            v-for="a in state.info?.authors"
            :value="a.id"
            :key="a.id"
          >
            {{ a.name }}
          </option>
        </select></label
      ><label
        >Penerbit<select
          v-model="filters.publisher"
          @change="filters.page = 1"
        >
          <option value="">Semua penerbit</option>
          <option
            v-for="p in state.info?.publishers"
            :value="p.id"
            :key="p.id"
          >
            {{ p.name }}
          </option>
        </select></label
      ><label
        >Tahun terbit<input
          type="number"
          v-model="filters.year"
          placeholder="Contoh: 2019"
          min="1000"
          max="2200"
          @input="filters.page = 1" /></label
      ><label class="checkbox-label"
        ><input
          type="checkbox"
          v-model="filters.available"
          @change="filters.page = 1"
        />Tersedia saja</label
      ><button
        class="text-link"
        @click="reset"
      >
        Reset filter
      </button>
    </div>
    <div
      class="book-grid"
      :aria-busy="busy"
    >
      <RouterLink
        v-for="book in page?.data"
        :key="book.id"
        :to="'/buku/' + book.id"
        class="book-card"
        ><div
          class="cover-stage"
          :style="{ background: book.cover_color + '10' }"
        >
          <BookCover :book="book" /><span class="cover-arrow"
            ><ArrowUpRight :size="18"
          /></span>
        </div>
        <div class="book-category">
          {{ book.categories.map((c) => c.name).join(' · ') }}
        </div>
        <h3>{{ book.title }}</h3>
        <p>{{ book.authors.map((a) => a.name).join(', ') }}</p>
        <div class="book-availability">
          <span
            class="green-dot"
            :class="{ empty: !book.available_count }"
          ></span
          >{{
            book.available_count
              ? `${book.available_count} eksemplar tersedia`
              : 'Saat ini dipinjam / dialokasikan'
          }}
        </div></RouterLink
      >
    </div>
    <div
      v-if="!busy && !page?.total"
      class="empty-state"
    >
      <Search :size="32" />
      <h3>Belum menemukan bacaanmu?</h3>
      <p>Coba kata kunci lain atau ubah filter pencarian.</p>
      <button
        class="btn secondary"
        @click="reset"
      >
        Reset pencarian
      </button>
    </div>
    <Pagination
      :page="page"
      @change="filters.page = $event"
    />
  </section>
  <section
    v-if="home"
    class="join-banner"
  >
    <div>
      <span class="eyebrow">MASIH BANYAK CERITA MENUNGGU</span>
      <h2>Bangun kebiasaan membaca,<br />satu halaman setiap hari.</h2>
    </div>
    <RouterLink
      class="btn cream"
      :to="state.user ? '/dashboard' : '/register'"
      >{{
        state.user ? 'Buka perpustakaan saya' : 'Mulai perjalanan membacamu'
      }}
      <ArrowUpRight :size="18"
    /></RouterLink>
  </section>
</template>
