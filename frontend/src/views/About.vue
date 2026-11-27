<script setup>
import { state } from '../lib/api';
import { BookOpen, MapPin, Mail, ArrowUpRight } from 'lucide-vue-next';
</script>
<template>
  <section class="about-page">
    <span class="eyebrow">TENTANG PERPUSTAKAAN</span>
    <h1>Rumah untuk cerita.<br /><em>Ruang untuk bertumbuh.</em></h1>
    <p class="about-lead">
      {{ state.info?.settings.library_name }} mempertemukan pembaca dengan buku,
      gagasan, dan sudut pandang baru. Jelajahi katalog secara online, lalu
      kunjungi perpustakaan untuk mengambil bacaanmu.
    </p>
    <div class="about-grid">
      <article class="panel">
        <BookOpen />
        <h2>Mulai dari rasa ingin tahu</h2>
        <p>
          Daftar sebagai anggota, tunggu verifikasi petugas jika diperlukan,
          lalu ajukan pinjaman atau reservasi. Pantau jatuh tempo dan status
          buku dari akunmu.
        </p>
      </article>
      <article class="panel">
        <MapPin />
        <h2>Kunjungi kami</h2>
        <p>{{ state.info?.settings.address }}</p>
        <a :href="'mailto:' + state.info?.settings.contact">{{
          state.info?.settings.contact
        }}</a>
      </article>
    </div>
    <RouterLink
      class="btn primary"
      to="/katalog"
      >Temukan bacaanmu <ArrowUpRight :size="18"
    /></RouterLink>
  </section>
</template>
