# Dataset dummy BookNest

Dataset tambahan `booknest-dummy-v1` tersimpan di MariaDB aplikasi. Seeder terpisah dari `DatabaseSeeder`, sehingga setup biasa tidak otomatis mengisi data massal. Desain, frontend, skema database, kebijakan perpustakaan, dan izin peran tidak diubah.

## Hasil pengisian — 22 November 2026

| Data tersimpan | Jumlah total |
| --- | ---: |
| Pengguna, termasuk anggota dan petugas | 618 |
| Judul buku | 616 (610 aktif, 6 arsip) |
| Eksemplar | 3.048 |
| Penulis / kategori / penerbit | 136 / 25 / 35 |
| Transaksi pinjaman / item pinjaman | 3.257 / 6.324 |
| Reservasi | 741 |
| Perpanjangan | 580 |
| Denda / pembayaran | 2.950 / 4.993 |
| Insiden | 150 |
| Riwayat inventaris | 16.117 |
| Notifikasi | Lebih dari 20.000 |
| Audit | Lebih dari 43.000 |

Hasil verifikasi:

- 24 tes otomatis lulus, dengan 1.651 assertion pada database pengujian terisolasi. Image backend yang dibangun ulang juga lulus seluruh suite.
- 139 pemeriksaan HTTP lulus pada aplikasi MariaDB, termasuk seluruh status, pencarian, filter, pagination, detail, akun anggota/petugas, dashboard harian/bulanan/tahunan, serta lima laporan pada periode 30 hari dan seluruh riwayat.
- 16 pemeriksaan konsistensi database menghasilkan **nol pelanggaran**. Termasuk tidak ada pinjaman eksemplar bertumpang tindih, alokasi yatim, atau selisih total pembayaran terhadap `fines.paid`.
- Kelima ekspor CSV 30 hari cocok dengan jumlah baris API: koleksi 45, item pinjaman 1.034, anggota 45, denda 387, dan pembayaran 591. Saldo denda dashboard dan laporan sama: Rp3.287.500.
- Seluruh 450 baris awal pada 20 tabel bisnis identik selama pengisian. Hasilnya ada di `DUMMY_PRESERVATION_VERIFICATION.json`. Scheduler kemudian diaktifkan kembali; perubahan status jatuh tempo dan pengingat sesudahnya adalah pemrosesan normal aplikasi.
- Pemanggilan ulang dibandingkan terhadap lebih dari 105.000 baris dan menghasilkan nol perubahan; dataset tidak digandakan.
- Pemeriksaan antarmuka mencakup 20 halaman/menu dan formulir peminjaman: halaman utama, katalog, detail buku, tentang, dashboard/grafik, pinjaman, reservasi, denda, buku, inventaris, referensi, pengguna, perpanjangan, insiden, laporan, audit, notifikasi, profil, pengaturan, dan role. Semua bagian data utama tampil terisi. Formulir peminjaman memuat 30 pilihan anggota aktif dari database dan ditutup tanpa menyimpan transaksi baru.
- Backup awal `backups/booknest-20261122-144207.sql` dan backup hasil pengisian `backups/booknest-20261122-081245.sql` berhasil dipulihkan ke schema pemeriksaan terpisah; `CHECK TABLE` menghasilkan OK. File dump hasil pengisian berukuran sekitar 52 MB.
- Database, API, frontend, scheduler, Mailpit, dan backup otomatis aktif. Pemulihan akun berhasil mengirim email ke Mailpit lokal.

## Cakupan

- 600 judul sintetis dengan ISBN ber-checksum valid, sinopsis, penulis, kategori, penerbit, tahun, bahasa, jumlah halaman, dan sampul tipografi lokal bawaan aplikasi.
- 3.000 eksemplar tambahan dengan kode inventaris, rak, kondisi, tanggal/sumber perolehan, harga, dan riwayat inventaris.
- 600 profil anggota dan 11 akun petugas tambahan, dengan variasi status keanggotaan dan alamat fiktif.
- Riwayat sirkulasi selama setahun, transaksi multi-item, pengembalian sebagian, permohonan/persetujuan/pembatalan pinjaman, reservasi dan antrean FIFO, perpanjangan, denda, pembayaran bertahap/penuh, pembebasan, insiden, notifikasi, dan audit.
- Data terbaru untuk dashboard dan laporan 30 hari; data setahun untuk filter periode, pengelompokan hari/bulan/tahun, peringkat buku, dan ekspor CSV.

Nama, alamat, nomor telepon, judul tambahan, dan ISBN adalah data simulasi, bukan katalog bibliografi atau identitas orang sungguhan. Kolom opsional tetap mengikuti makna bisnisnya: misalnya tanggal pengembalian pinjaman aktif, tanggal baca notifikasi belum dibaca, dan penyelesaian insiden terbuka harus kosong. Formulir transaksi baru tetap menunggu input pengguna; pilihan referensi dan detail edit mengambil data tersimpan. Tabel teknis antrean, cache, dan sesi tidak diisi dengan baris palsu.

## Akun dan identifikasi

| Peran | Email |
| --- | --- |
| Admin tambahan | `dummy.admin@booknest.test` |
| Petugas tambahan | `dummy.staff001@booknest.test` sampai `dummy.staff010@booknest.test` |
| Anggota tambahan | `dummy.member0001@booknest.test` sampai `dummy.member0600@booknest.test` |

Kata sandi akun tambahan memakai `DEMO_PASSWORD` dari `.env` lokal. Kata sandi akun lama tidak diubah. Akun `admin@booknest.local`, `petugas@booknest.local`, `anggota@booknest.local`, dan `sari@booknest.local` tetap dapat digunakan. Kedua anggota demo juga mendapat data operasional terkait dan kotak notifikasi terisi.

Kode eksemplar tambahan diawali `DUMMY-BN-`, nomor anggota `DUMMY-MBR-`, dan penanda selesai tercatat sebagai aksi audit `booknest-dummy-v1.completed`.

## Menjalankan ulang

```powershell
.\scripts\seed-dummy.ps1
```

Script menyalakan database/API/frontend, membuat backup, menyalin seeder dan pemeriksa ke container, mengambil sidik data, menjalankan seed, membandingkan baris sebelumnya, lalu memeriksa relasi dan HTTP. Memerlukan Node.js untuk pengujian HTTP dan konfigurasi `.env` lokal yang sudah berfungsi.

Jika scheduler sedang aktif, script menghentikannya sementara selama pemeriksaan sidik data dan menyalakannya kembali melalui `finally`, termasuk ketika pemeriksaan gagal. Ini menghindari perubahan tanggal/status otomatis selama perbandingan.

Seeder hanya berjalan pada lingkungan `local`/`testing`. Seluruh pengisian berlangsung dalam satu transaksi database dan menggunakan lock alokasi yang sama dengan sirkulasi. Kegagalan membatalkan seluruh tambahan. Jika penanda selesai sudah ada, pemanggilan berikutnya tidak menambah atau memperbarui dataset. Tidak menggunakan `truncate`, `migrate:fresh`, penghapusan, atau penonaktifan foreign key.

Transaksi sirkulasi, pengembalian, perpanjangan, dan pembayaran memakai layanan bisnis aplikasi. Fixture reservasi terminal/verifikasi dan referensi arsip dilengkapi secara terbatas sesuai kolom yang tersedia. Kebijakan dan hak akses yang sudah ada dipertahankan. Dataset ini disiapkan terhadap kebijakan lokal saat pengisian; penyesuaian batas peminjaman yang sangat berbeda dapat memerlukan profil fixture lain.

## Pemeriksaan

- `backend/tests/Feature/MassiveDummySeederTest.php`: seed pada SQLite terisolasi, keutuhan baris asli, idempotensi, pembayaran, tanggal pengembalian, status, laporan, dan pagination.
- `scripts/dummy-state.php`: hash SHA-256 per baris pada 20 tabel bisnis sebelum/sesudah pengisian.
- `scripts/verify-dummy.php`: konsistensi alokasi eksemplar, riwayat yang bertumpang tindih, perolehan, saldo/pembayaran, reservasi, perpanjangan, kelengkapan metadata, serta relasi anggota.
- `scripts/dummy-http-check.mjs`: endpoint modul, pencarian, kombinasi filter, halaman kedua, semua status, dashboard, detail, laporan, jumlah baris CSV, isolasi tampilan akun, dan pengiriman pemulihan kata sandi ke Mailpit lokal.

Hasil HTTP tersimpan di `docs/DUMMY_HTTP_VERIFICATION.json`; jumlah data dan pemeriksaan relasi di `docs/DUMMY_DATABASE_VERIFICATION.json`. Backup awal dan salinan sidik data disimpan di `backups/`. Backup dapat diuji pada schema terpisah `booknest_restore_check` melalui `scripts/verify-backup.ps1`; database aplikasi tidak ditimpa.

## Lingkungan lokal

Aplikasi: http://localhost:8088. Port Mailpit bawaan `8028` sedang digunakan proyek lain pada mesin ini, sehingga Mailpit BookNest dijalankan pada http://localhost:8029 menggunakan override lokal yang disimpan di folder backup:

```powershell
docker compose -f compose.yaml -f backups/booknest-mailpit.override.yaml up -d mailpit
```

Seeder tidak mengirim email massal. Pemeriksaan pemulihan akun mengirim satu email ke kotak Mailpit lokal untuk akun dummy.

Dataset memiliki tanggal acuan ketika seed pertama dijalankan. Statistik periode yang jauh di luar riwayat dan kombinasi filter tanpa kecocokan tetap dapat menghasilkan hasil kosong yang sah. Scheduler dan penggunaan aplikasi sesudah pengisian akan memperbarui status, pengingat, dan antrean secara normal; seeder tidak memutar kembali data saat dijalankan ulang.
