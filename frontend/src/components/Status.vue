<script setup>
defineProps({ value: String });
const labels = {
  Available: 'Tersedia',
  Reserved: 'Dialokasikan',
  Borrowed: 'Dipinjam',
  Maintenance: 'Perawatan',
  Damaged: 'Rusak',
  Lost: 'Hilang',
  Archived: 'Diarsipkan',
  Pending: 'Menunggu',
  Active: 'Aktif',
  Suspended: 'Ditangguhkan',
  Expired: 'Kedaluwarsa',
  Rejected: 'Ditolak',
  Queued: 'Antrean',
  Ready: 'Siap diambil',
  Fulfilled: 'Selesai dipinjam',
  Cancelled: 'Dibatalkan',
  Returned: 'Dikembalikan',
  Overdue: 'Terlambat',
  Unpaid: 'Belum dibayar',
  'Partially Paid': 'Dibayar sebagian',
  Paid: 'Lunas',
  Waived: 'Dibebaskan',
  Approved: 'Disetujui',
  Open: 'Terbuka',
  Resolved: 'Selesai',
  Good: 'Baik',
};
</script>
<template>
  <span
    class="status"
    :class="value?.toLowerCase().replaceAll(' ', '-')"
    ><span class="status-dot"></span>{{ labels[value] || value }}</span
  >
</template>
