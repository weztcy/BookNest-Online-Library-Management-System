<script setup>
import { ref, onMounted } from 'vue';
import { Shield, LockKeyhole } from 'lucide-vue-next';
import { api, state, flash, showError } from '../lib/api';
const data = ref(null),
  busy = ref(false);
onMounted(async () => {
  try {
    data.value = await api('/roles');
  } catch (e) {
    showError(e);
  }
});
const names = {
  'catalog.manage': 'Kelola katalog & referensi',
  'inventory.manage': 'Kelola eksemplar',
  'members.manage': 'Kelola anggota',
  'reservations.manage': 'Proses reservasi',
  'loans.manage': 'Proses sirkulasi & perpanjangan',
  'fines.manage': 'Catat pembayaran',
  'fines.waive': 'Bebaskan denda',
  'incidents.manage': 'Kelola rusak & hilang',
  'reports.view': 'Lihat laporan',
  'reports.export': 'Ekspor laporan',
  'settings.manage': 'Ubah kebijakan',
  'users.manage': 'Kelola akun & role pengguna',
  'roles.manage': 'Ubah hak akses role',
  'audit.view': 'Lihat audit log',
};
async function save(role) {
  busy.value = true;
  try {
    await api('/roles/' + role.id, 'PUT', { permissions: role.permissions });
    state.user = (await api('/me')).user;
    flash('Hak akses berhasil disimpan.');
  } catch (e) {
    showError(e);
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <div class="alert info">
    <Shield :size="18" />Hak akses diperiksa pada setiap endpoint. Anggota hanya
    dapat mengakses data pribadinya.
  </div>
  <div
    class="roles-grid"
    v-if="data"
  >
    <section
      v-for="role in data.roles"
      :key="role.id"
      class="panel"
    >
      <div class="panel-title">
        <h2>{{ role.name }}</h2>
        <LockKeyhole
          v-if="role.name !== 'Librarian'"
          :size="19"
        />
      </div>
      <p class="muted small-text">
        {{
          role.name === 'Admin'
            ? 'Akses penuh sistem, dipertahankan untuk pemulihan.'
            : role.name === 'Member'
              ? 'Profil, katalog, reservasi, pinjaman, dan denda sendiri.'
              : 'Atur kewenangan operasional petugas.'
        }}
      </p>
      <form @submit.prevent="save(role)">
        <label
          v-for="p in data.permissions"
          :key="p"
          class="permission-label"
          ><input
            type="checkbox"
            :value="p"
            v-model="role.permissions"
            :disabled="role.name !== 'Librarian'"
          /><span>{{ names[p] }}</span></label
        ><button
          v-if="role.name === 'Librarian'"
          class="btn primary full"
          :disabled="busy"
        >
          Simpan hak akses
        </button>
      </form>
    </section>
  </div>
</template>
