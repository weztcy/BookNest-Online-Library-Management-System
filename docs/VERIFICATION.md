# Verifikasi implementasi

Tanggal pemeriksaan: 10 November 2026. Lingkungan: Windows + Docker Desktop Linux containers. Hasil berikut adalah pengujian lokal, bukan sertifikasi deployment produksi.

## Otomatis

- PHPUnit: **23 tes lulus, 150 assertion**, mencakup registrasi/verifikasi, hashing, otorisasi, isolasi data anggota, katalog/filter, pengelolaan referensi/judul/eksemplar, ISBN/kode unik, pengarsipan, batas keanggotaan, pinjaman multi-item, rollback, pencegahan alokasi ganda, pengembalian sebagian, kebijakan denda historis, reservasi FIFO/expiry, hold pengajuan, perpanjangan, kasus rusak/hilang, pembayaran/waiver, akhir pekan/hari libur/pembulatan, pengingat deduplikasi, CSV/audit, reset token kedaluwarsa/sekali pakai, dan batas tanggal statistik menurut zona waktu perpustakaan. Output tersimpan pada `test-results.txt`.
- Database pengujian PHPUnit: SQLite in-memory. Guard menolak database selain `:memory:` agar pengujian tidak memigrasi database aplikasi.
- Build Vite pada host dan Docker berhasil. Bundle dipisah per halaman melalui dynamic import. Pemeriksaan dependency npm saat pemasangan: tidak ada vulnerability yang dilaporkan.
- Pengujian HTTP terhadap Laravel + MariaDB melalui Nginx: session login, CSRF (request tanpa token ditolak 419), guest 401, member tanpa izin 403, transaksi peminjaman/pengembalian, reservasi, dashboard, laporan dan email reset berhasil.
- Dua session independen mengirim request peminjaman eksemplar yang sama secara bersamaan. Tepat satu berhasil; request lain ditolak sebagai konflik validasi 422. Backend lokal dijalankan dengan empat worker PHP dan constraint unik di MariaDB.
- `scripts/setup.ps1` dijalankan ulang dengan konfigurasi/database yang sudah ada: berhasil; konfigurasi dan koleksi tetap tersimpan.

## Browser

- Beranda membaca jumlah koleksi/eksemplar dari API.
- Pencarian “Laut” menghasilkan buku yang sesuai; detail menampilkan eksemplar dan status.
- Pengunjung yang menekan reservasi diarahkan ke login dengan tujuan kembali ke detail buku.
- Login anggota uji berhasil; reservasi tersimpan dan mengurangi jumlah eksemplar tersedia.
- Reservasi tampil sebagai siap diambil dengan kode inventaris dan batas pengambilan; pengajuan peminjamannya tampil Pending.
- Login petugas uji berhasil; pengajuan disetujui melalui modal konfirmasi, lalu menjadi Active dengan jatuh tempo.
- Petugas memilih item pada formulir pengembalian. Setelah disimpan, transaksi tampil Returned dan stok tersedia kembali.
- Login administrator dan formulir kebijakan diperiksa pada build akhir. Penyimpanan nilai kebijakan yang sama berhasil dan menampilkan konfirmasi. Halaman laporan menampilkan 48 eksemplar, rekap status, filter, dan tombol ekspor. Console browser tidak mencatat error pada pemeriksaan akhir.
- Dashboard dan menu petugas diperiksa pada viewport **390 × 844**. Ringkasan tersusun dua kolom, menu samping dibuka melalui tombol, dan tautan manajemen koleksi berfungsi. Override viewport dikembalikan setelah pemeriksaan.
- Akun fixture dibuat hanya untuk pengujian lokal dan ditangguhkan setelah pemeriksaan; transaksi uji tetap disimpan untuk audit.

## Scheduler dan backup

- Log scheduler menunjukkan `library:tick` selesai berjalan setiap menit.
- Service backup menghasilkan pesan `Database backup completed` dan file SQL pada folder `backups/`.
- Backup manual berhasil dipulihkan melalui `scripts/verify-backup.ps1` ke schema terpisah `booknest_restore_check`.
- Pemeriksaan `CHECK TABLE` untuk books, book_copies, loans, loan_items, fines, dan fine_payments menghasilkan **OK**. Database aplikasi tidak ditimpa.

## Batas verifikasi

Pengujian otomatis mencakup aturan bisnis penting dan API lintas modul. Browser digunakan untuk alur representatif dan responsivitas, bukan seluruh kombinasi field pada seluruh browser/perangkat. Uji beban skala besar, deployment internet/HTTPS, dan pengiriman SMTP eksternal belum dilakukan karena hasil yang diminta adalah project lokal terintegrasi. Keputusan kebijakan awal dan batas implementasi dijelaskan pada IMPLEMENTATION.md.
