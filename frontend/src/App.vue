<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
  BookOpen,
  ArrowUpRight,
  LayoutDashboard,
  BookMarked,
  CalendarClock,
  Wallet,
  Bell,
  User,
  Library,
  Layers,
  Users,
  FileBarChart,
  Settings,
  Shield,
  ScrollText,
  LogOut,
  Menu,
  X,
  Bookmark,
  RotateCw,
  TriangleAlert,
  Tags,
} from 'lucide-vue-next';
import { state, staff, can, api, showError } from './lib/api';
const route = useRoute(),
  router = useRouter(),
  mobile = ref(false);
const workspace = computed(() => route.meta.auth);
const items = computed(() =>
  [
    ['/dashboard', 'Ringkasan', LayoutDashboard],
    ['/pinjaman', staff.value ? 'Sirkulasi buku' : 'Pinjaman saya', BookMarked],
    [
      '/reservasi',
      staff.value ? 'Reservasi & antrean' : 'Reservasi saya',
      CalendarClock,
    ],
    ['/denda', staff.value ? 'Denda & pembayaran' : 'Denda saya', Wallet],
    ...[
      ['buku', 'Koleksi buku', Library, 'catalog.manage'],
      ['inventaris', 'Eksemplar', Layers, 'inventory.manage'],
      ['referensi', 'Data referensi', Tags, 'catalog.manage'],
      ['anggota', 'Anggota & pengguna', Users, 'members.manage'],
      ['perpanjangan', 'Perpanjangan', RotateCw, 'loans.manage'],
      ['insiden', 'Rusak & hilang', TriangleAlert, 'incidents.manage'],
      ['laporan', 'Laporan', FileBarChart, 'reports.view'],
      ['pengaturan', 'Pengaturan', Settings, 'settings.manage'],
      ['role', 'Role & izin', Shield, 'roles.manage'],
      ['audit', 'Audit log', ScrollText, 'audit.view'],
    ]
      .filter((i) => can(i[3]))
      .map((i) => ['/kelola/' + i[0], i[1], i[2]]),
    ['/notifikasi', 'Notifikasi', Bell],
    ['/profil', 'Profil saya', User],
  ].filter(
    ([path]) =>
      !staff.value ||
      !['/pinjaman', '/reservasi', '/denda'].includes(path) ||
      can(
        {
          '/pinjaman': 'loans.manage',
          '/reservasi': 'reservations.manage',
          '/denda': 'fines.manage',
        }[path],
      ),
  ),
);
async function logout() {
  try {
    await api('/logout', 'POST');
    state.user = null;
    mobile.value = false;
    router.push('/');
  } catch (e) {
    showError(e);
  }
}
</script>
<template>
  <div>
    <header class="topbar">
      <RouterLink
        class="brand"
        to="/"
        ><span class="brand-icon"><BookOpen :size="23" /></span>BookNest<span
          class="brand-dot"
          >.</span
        ></RouterLink
      >
      <nav class="public-nav">
        <RouterLink to="/katalog">Jelajahi buku</RouterLink
        ><RouterLink to="/tentang">Tentang perpustakaan</RouterLink>
      </nav>
      <div class="row top-actions">
        <template v-if="state.user"
          ><RouterLink
            class="icon-btn"
            to="/notifikasi"
            aria-label="Notifikasi"
            ><Bell :size="20" /></RouterLink
          ><RouterLink
            class="account"
            to="/dashboard"
            ><span class="avatar">{{ state.user.name[0] }}</span
            ><span
              >{{ state.user.name.split(' ')[0]
              }}<small>{{ state.user.role?.name }}</small></span
            ></RouterLink
          ></template
        ><template v-else
          ><RouterLink
            class="login-link"
            to="/login"
            >Masuk</RouterLink
          ><RouterLink
            class="btn primary"
            to="/register"
            v-if="state.info?.settings.self_registration"
            >Jadi anggota <ArrowUpRight :size="17" /></RouterLink></template
        ><button
          v-if="workspace"
          class="icon-btn mobile-toggle"
          @click="mobile = !mobile"
          aria-label="Buka menu"
        >
          <Menu />
        </button>
      </div>
    </header>
    <div :class="{ 'workspace-shell': workspace }">
      <aside
        v-if="workspace"
        class="sidebar"
        :class="{ visible: mobile }"
      >
        <div class="sidebar-label">
          {{ staff ? 'RUANG PENGELOLA' : 'PERPUSTAKAAN SAYA' }}
        </div>
        <nav>
          <RouterLink
            v-for="[path, label, Icon] in items"
            :key="path"
            :to="path"
            @click="mobile = false"
            ><component
              :is="Icon"
              :size="18"
            />{{ label }}</RouterLink
          >
        </nav>
        <div class="sidebar-bottom">
          <div class="reading-note">
            <Bookmark :size="19" />
            <p>Satu buku, banyak<br />kemungkinan baru.</p>
          </div>
          <RouterLink
            to="/katalog"
            class="sidebar-explore"
            >Jelajahi katalog <ArrowUpRight :size="16" /></RouterLink
          ><button
            class="logout"
            @click="logout"
          >
            <LogOut :size="17" />Keluar akun
          </button>
        </div>
      </aside>
      <main
        :class="workspace ? 'workspace-main' : 'public-main'"
        id="main-content"
      >
        <div
          class="alert warning"
          v-if="workspace && state.user?.status !== 'Active'"
        >
          Status keanggotaan Anda: {{ state.user?.status }}. Transaksi baru
          tersedia setelah keanggotaan aktif.
        </div>
        <RouterView :key="route.path" />
      </main>
    </div>
    <footer
      v-if="!workspace"
      class="site-footer"
    >
      <RouterLink
        class="brand"
        to="/"
        ><BookOpen :size="23" /> BookNest.</RouterLink
      ><span>Ruang untuk setiap rasa ingin tahu.</span
      ><span>© {{ new Date().getFullYear() }} BookNest Library</span>
    </footer>
    <div
      v-if="state.toast"
      class="toast"
      role="status"
    >
      {{ state.toast }}
    </div>
    <div
      v-if="state.error"
      class="global-error"
      role="alert"
    >
      <span>{{ state.error }}</span
      ><button
        class="icon-btn"
        @click="state.error = ''"
        aria-label="Tutup pesan"
      >
        <X :size="18" />
      </button>
    </div>
  </div>
</template>
