import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import App from './App.vue';
import './style.css';
import { init, state, can } from './lib/api';
const Catalog = () => import('./views/Catalog.vue'),
  Auth = () => import('./views/Auth.vue'),
  Workspace = () => import('./views/Workspace.vue');
const router = createRouter({
  history: createWebHistory(),
  scrollBehavior: () => ({ top: 0 }),
  routes: [
    { path: '/', component: Catalog },
    { path: '/katalog', component: Catalog },
    { path: '/buku/:id', component: () => import('./views/BookDetail.vue') },
    { path: '/tentang', component: () => import('./views/About.vue') },
    ...['login', 'register', 'forgot-password', 'reset-password'].map((p) => ({
      path: '/' + p,
      component: Auth,
    })),
    ...[
      'dashboard',
      'pinjaman',
      'reservasi',
      'denda',
      'notifikasi',
      'profil',
    ].map((p) => ({
      path: '/' + p,
      component: Workspace,
      meta: { auth: true },
    })),
    ...Object.entries({
      buku: 'catalog.manage',
      inventaris: 'inventory.manage',
      referensi: 'catalog.manage',
      anggota: 'members.manage',
      perpanjangan: 'loans.manage',
      insiden: 'incidents.manage',
      laporan: 'reports.view',
      pengaturan: 'settings.manage',
      role: 'roles.manage',
      audit: 'audit.view',
    }).map(([p, permission]) => ({
      path: '/kelola/' + p,
      component: () => import('./views/Management.vue'),
      meta: { auth: true, permission },
    })),
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
});
router.beforeEach(async (to) => {
  if (!state.ready) {
    try {
      await init();
    } catch (e) {
      state.error = e.message;
      state.ready = true;
    }
  }
  if (to.meta.auth && !state.user)
    return { path: '/login', query: { next: to.fullPath } };
  if (to.meta.permission && !can(to.meta.permission)) return '/dashboard';
});
createApp(App).use(router).mount('#app');
