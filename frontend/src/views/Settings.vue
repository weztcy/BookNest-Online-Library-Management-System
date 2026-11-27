<script setup>
import { ref, onMounted } from 'vue';
import { api, state, flash } from '../lib/api';
const data = ref(null),
  error = ref(''),
  busy = ref(false),
  holidays = ref('');
onMounted(async () => {
  try {
    data.value = await api('/settings');
    holidays.value = data.value.holidays.join('\n');
  } catch (e) {
    error.value = e.message;
  }
});
const groups = [
  [
    'Identitas perpustakaan',
    [
      ['library_name', 'Nama perpustakaan', 'text'],
      ['contact', 'Kontak / email', 'text'],
      ['address', 'Alamat', 'text'],
      ['timezone', 'Zona waktu', 'text'],
      ['date_format', 'Format tanggal', 'select'],
    ],
  ],
  [
    'Keanggotaan & layanan',
    [
      ['self_registration', 'Pendaftaran mandiri', 'checkbox'],
      [
        'registration_approval',
        'Pendaftaran memerlukan verifikasi',
        'checkbox',
      ],
      ['self_loan', 'Pengajuan peminjaman mandiri', 'checkbox'],
      [
        'loan_approval',
        'Peminjaman mandiri memerlukan persetujuan',
        'checkbox',
      ],
      [
        'block_unpaid',
        'Blokir transaksi baru jika denda belum lunas',
        'checkbox',
      ],
    ],
  ],
  [
    'Peminjaman & perpanjangan',
    [
      ['max_loans', 'Maksimal eksemplar per anggota', 'number'],
      ['loan_days', 'Durasi pinjaman (hari)', 'number'],
      ['max_renewals', 'Maksimal perpanjangan', 'number'],
      ['renewal_days', 'Tambahan durasi (hari)', 'number'],
      ['renewal_approval', 'Perpanjangan memerlukan persetujuan', 'checkbox'],
    ],
  ],
  [
    'Reservasi',
    [
      ['max_reservations', 'Maksimal reservasi aktif', 'number'],
      ['pickup_hours', 'Batas pengambilan (jam)', 'number'],
      ['reservation_approval', 'Reservasi memerlukan persetujuan', 'checkbox'],
    ],
  ],
  [
    'Denda & penggantian',
    [
      ['fine_per_day', 'Denda per hari (Rp)', 'number'],
      ['fine_rounding', 'Pembulatan ke atas (Rp)', 'number'],
      ['damage_fee', 'Acuan biaya kerusakan (Rp)', 'number'],
      ['lost_fee', 'Acuan biaya kehilangan (Rp)', 'number'],
      ['count_weekends', 'Hitung akhir pekan dan hari libur', 'checkbox'],
      ['partial_payments', 'Izinkan pembayaran sebagian', 'checkbox'],
    ],
  ],
  [
    'Notifikasi',
    [
      [
        'notifications_enabled',
        'Aktifkan notifikasi dalam aplikasi',
        'checkbox',
      ],
      ['reminder_days', 'Pengingat sebelum jatuh tempo (hari)', 'number'],
      ['reminder_frequency_days', 'Jarak antar-pengingat (hari)', 'number'],
    ],
  ],
];
async function save() {
  busy.value = true;
  error.value = '';
  try {
    const payload = {
      ...data.value,
      holidays: holidays.value
        .split(/[\n,]/)
        .map((s) => s.trim())
        .filter(Boolean),
    };
    for (const [, fields] of groups)
      for (const [k, , type] of fields)
        if (type === 'number') payload[k] = Number(payload[k]);
    data.value = await api('/settings', 'PUT', payload);
    state.info = await api('/info');
    flash(
      'Kebijakan berhasil disimpan. Pinjaman lama tetap memakai kebijakan saat transaksi dibuat.',
    );
  } catch (e) {
    error.value = e.message;
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <div
    v-if="error"
    class="alert error"
    role="alert"
  >
    {{ error }}
  </div>
  <form
    v-if="data"
    class="settings-form"
    @submit.prevent="save"
  >
    <div class="alert info">
      Perubahan berlaku untuk transaksi baru. Reservasi menggunakan urutan masuk
      (FIFO), satu perpustakaan, dan satu atau beberapa kategori per buku.
    </div>
    <section
      v-for="[title, fields] in groups"
      :key="title"
      class="panel setting-section"
    >
      <div>
        <h2>{{ title }}</h2>
        <p class="muted small-text">
          {{
            title === 'Denda & penggantian'
              ? 'Biaya kasus dicatat petugas berdasarkan pemeriksaan. Tarif ini menjadi acuan.'
              : 'Sesuaikan dengan kebijakan operasional perpustakaan.'
          }}
        </p>
      </div>
      <div class="form-grid">
        <label
          v-for="[key, label, type] in fields"
          :key="key"
          :class="{ 'checkbox-label': type === 'checkbox' }"
          ><input
            v-if="type === 'checkbox'"
            type="checkbox"
            v-model="data[key]" /><span>{{ label }}</span
          ><select
            v-if="type === 'select'"
            v-model="data[key]"
          >
            <option>d/m/Y</option>
            <option>d M Y</option>
            <option>Y-m-d</option></select
          ><input
            v-else-if="type !== 'checkbox'"
            v-model="data[key]"
            :type="type"
            :min="
              [
                'max_renewals',
                'fine_per_day',
                'reminder_days',
                'damage_fee',
                'lost_fee',
              ].includes(key)
                ? 0
                : 1
            "
            required /></label
        ><label
          v-if="title === 'Denda & penggantian'"
          class="wide"
          >Hari libur (YYYY-MM-DD, satu per baris)<textarea
            v-model="holidays"
            rows="3"
            placeholder="2026-12-25"
          ></textarea
          ><small
            >Dikecualikan bersama akhir pekan jika perhitungan hari libur
            dinonaktifkan.</small
          ></label
        >
      </div>
    </section>
    <div class="settings-save">
      <span class="muted small-text"
        >Perubahan kebijakan dicatat dalam audit log.</span
      ><button
        class="btn primary"
        :disabled="busy"
      >
        {{ busy ? 'Menyimpan…' : 'Simpan kebijakan' }}
      </button>
    </div>
  </form>
</template>
