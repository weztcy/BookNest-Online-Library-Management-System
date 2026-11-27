# Product Requirements Document (PRD)

# BookNest --- Online Library Management System

  Informasi               Detail
  ----------------------- -----------------------------------
  Nama Produk             BookNest
  Jenis Produk            Online Library Management System
  Versi Dokumen           1.0
  Status                  Draft --- Functional Requirements
  Platform                Web Application
  Bahasa Antarmuka Awal   Bahasa Indonesia
  Frontend                Vue.js, Tailwind CSS
  Backend                 PHP, Laravel
  Database                MariaDB
  Infrastructure          Docker, Docker Compose

------------------------------------------------------------------------

## 1. Ringkasan Produk

BookNest adalah aplikasi perpustakaan berbasis web untuk mengelola
katalog buku, eksemplar, anggota, reservasi, peminjaman, pengembalian,
denda, dan pelaporan secara terpusat. Sistem melayani pengunjung,
anggota, petugas perpustakaan, dan administrator melalui antarmuka serta
hak akses yang berbeda.

Aplikasi harus mengurangi pencatatan manual, menjaga akurasi
ketersediaan setiap eksemplar, menyediakan proses transaksi yang dapat
ditelusuri, dan memberikan informasi operasional perpustakaan secara
aktual.

## 2. Tujuan Produk

1.  Menyediakan katalog buku yang dapat ditelusuri dan dicari secara
    online.
2.  Memungkinkan anggota melakukan reservasi dan mengajukan peminjaman
    sesuai kebijakan perpustakaan.
3.  Memudahkan petugas memproses peminjaman, pengembalian, perpanjangan,
    serta pencatatan kerusakan atau kehilangan.
4.  Menghitung jatuh tempo dan denda secara konsisten berdasarkan aturan
    yang ditetapkan.
5.  Menyediakan pengelolaan data buku, eksemplar, anggota, dan pengguna.
6.  Menyajikan statistik serta laporan untuk mendukung pengawasan
    operasional perpustakaan.

## 3. Ruang Lingkup

### 3.1 Termasuk dalam cakupan

-   Autentikasi dan manajemen akun.
-   Role dan permission pengguna.
-   Katalog, pencarian, detail buku, kategori, dan penerbit.
-   Pengelolaan judul buku dan eksemplar fisik.
-   Pendaftaran dan pengelolaan anggota.
-   Reservasi buku.
-   Pengajuan dan pemrosesan peminjaman.
-   Pengembalian, perpanjangan, dan perhitungan keterlambatan.
-   Denda serta pencatatan pembayaran denda.
-   Pencatatan buku rusak dan hilang.
-   Dashboard, statistik, laporan, dan riwayat aktivitas.
-   Notifikasi dalam aplikasi.
-   Pengaturan kebijakan perpustakaan.

### 3.2 Tidak termasuk dalam cakupan awal

-   Pembelian buku melalui e-commerce.
-   Pembaca e-book atau streaming konten digital.
-   Integrasi pembayaran daring dengan payment gateway.
-   Integrasi RFID, barcode scanner khusus, atau perangkat kiosk.
-   Aplikasi native Android/iOS.
-   Integrasi dengan sistem akademik atau sistem keanggotaan eksternal.

Fitur di luar cakupan awal dapat dipertimbangkan pada pengembangan
berikutnya.

## 4. Jenis Pengguna dan Hak Akses

### 4.1 Pengunjung (Guest)

Pengunjung belum login dan dapat: - Melihat halaman beranda. -
Menjelajahi katalog buku. - Mencari buku berdasarkan judul, penulis,
ISBN, atau kategori. - Melihat detail buku dan informasi ketersediaan. -
Melihat informasi umum perpustakaan. - Membuat permintaan pendaftaran
anggota apabila pendaftaran mandiri diaktifkan. - Login ke akun yang
sudah dimiliki.

Pengunjung tidak dapat melakukan reservasi atau transaksi peminjaman.

### 4.2 Anggota (Member)

Anggota dapat: - Mengelola profil dan informasi akun sendiri. -
Menjelajahi dan mencari katalog. - Melihat status ketersediaan buku. -
Membuat dan membatalkan reservasi sesuai ketentuan. - Mengajukan
peminjaman apabila metode pengajuan mandiri diaktifkan. - Melihat daftar
pinjaman aktif dan tanggal jatuh tempo. - Mengajukan perpanjangan
apabila memenuhi syarat. - Melihat riwayat peminjaman dan
pengembalian. - Melihat rincian denda dan status pembayarannya. -
Melihat notifikasi terkait reservasi, peminjaman, jatuh tempo, dan
denda.

Anggota hanya dapat mengakses data dan transaksi miliknya sendiri.

### 4.3 Petugas Perpustakaan (Librarian)

Petugas dapat: - Mengakses dashboard operasional. - Menambah, melihat,
mengubah, dan mengarsipkan data buku. - Mengelola eksemplar buku dan
kode inventaris. - Mengelola kategori dan penerbit. - Melihat,
memverifikasi, dan memperbarui data anggota. - Memproses reservasi. -
Memproses transaksi peminjaman. - Memproses pengembalian dan
perpanjangan. - Mencatat pembayaran denda. - Mencatat kondisi buku rusak
atau hilang. - Melihat laporan operasional. - Melihat riwayat transaksi
yang menjadi kewenangannya.

Petugas tidak boleh mengubah catatan transaksi yang sudah selesai tanpa
mekanisme koreksi yang tercatat dalam audit log.

### 4.4 Administrator (Admin)

Administrator memiliki akses pengelolaan sistem, termasuk: - Semua
kewenangan petugas. - Mengelola akun pengguna dan status akun. -
Menetapkan role dan permission. - Mengatur kebijakan peminjaman dan
reservasi. - Mengatur tarif denda dan batas maksimal pinjaman. -
Mengatur konfigurasi notifikasi. - Melihat seluruh laporan dan audit
log. - Mengelola konfigurasi dasar aplikasi.

Administrator tidak boleh menghapus permanen catatan transaksi yang
diperlukan untuk kepentingan audit.

## 5. Struktur Modul dan Persyaratan Fungsional

### 5.1 Modul Autentikasi dan Akun

**FR-AUTH-01 --- Registrasi anggota** - Sistem menyediakan formulir
pendaftaran anggota. - Data minimal: nama lengkap, email, nomor telepon,
alamat, dan kata sandi. - Email harus unik. - Sistem memvalidasi seluruh
field wajib dan format data. - Status akun baru dapat berupa `Pending`,
`Active`, atau `Rejected`, sesuai kebijakan pendaftaran. - Jika
verifikasi petugas diwajibkan, akun tidak dapat melakukan transaksi
sebelum diaktifkan.

**FR-AUTH-02 --- Login** - Pengguna login menggunakan email dan kata
sandi. - Sistem memvalidasi kredensial. - Pengguna diarahkan ke halaman
sesuai role. - Sistem menyediakan logout.

**FR-AUTH-03 --- Pemulihan kata sandi** - Pengguna dapat meminta tautan
atau kode reset kata sandi. - Token reset memiliki masa berlaku. - Token
hanya dapat digunakan sesuai mekanisme keamanan yang ditetapkan.

**FR-AUTH-04 --- Profil pengguna** - Pengguna dapat melihat dan
memperbarui informasi profil yang diizinkan. - Perubahan email atau data
sensitif dapat meminta verifikasi ulang. - Admin dapat mengubah status
akun dan data administratif pengguna.

**FR-AUTH-05 --- Kontrol akses** - Sistem membatasi halaman, menu,
endpoint, dan tindakan berdasarkan role serta permission. - Akses
langsung melalui URL atau API tidak boleh melewati pemeriksaan
otorisasi. - Sistem mencatat aktivitas penting pengguna.

### 5.2 Modul Katalog Buku

**FR-CAT-01 --- Daftar katalog** - Sistem menampilkan daftar buku yang
aktif. - Informasi ringkas meliputi sampul, judul, penulis, kategori,
dan ketersediaan. - Daftar mendukung pagination.

**FR-CAT-02 --- Pencarian buku** - Pengguna dapat mencari berdasarkan
judul, nama penulis, ISBN, atau kategori. - Pencarian mendukung kata
kunci parsial. - Sistem menampilkan kondisi kosong jika tidak ditemukan
hasil.

**FR-CAT-03 --- Filter dan pengurutan** - Filter berdasarkan kategori,
penulis, penerbit, tahun terbit, dan ketersediaan. - Pengurutan
berdasarkan judul, tahun terbit, atau popularitas. - Filter dapat
dikombinasikan dengan pencarian.

**FR-CAT-04 --- Detail buku** - Menampilkan judul, penulis, ISBN,
sinopsis, penerbit, tahun terbit, kategori, bahasa, jumlah halaman,
sampul, dan informasi lain yang tersedia. - Menampilkan jumlah eksemplar
berdasarkan status. - Menampilkan apakah buku dapat dipesan atau
dipinjam.

**FR-CAT-05 --- Pengelolaan data judul buku** - Petugas dapat
menambahkan, mengubah, dan mengarsipkan data judul buku. - ISBN dapat
divalidasi agar tidak terduplikasi apabila tersedia. - Buku yang sudah
memiliki riwayat transaksi tidak boleh dihapus permanen.

**FR-CAT-06 --- Pengelolaan kategori dan penerbit** - Petugas dapat
menambah, mengubah, dan mengarsipkan kategori serta penerbit. - Data
yang masih digunakan oleh buku tidak boleh dihapus permanen. - Sistem
mencegah duplikasi data berdasarkan aturan penamaan.

### 5.3 Modul Eksemplar dan Inventaris

Sistem harus membedakan **judul buku** dengan **eksemplar fisik**. Satu
judul dapat memiliki beberapa eksemplar dengan kode inventaris yang
berbeda.

**FR-INV-01 --- Penambahan eksemplar** - Petugas dapat menambahkan satu
atau beberapa eksemplar untuk satu judul buku. - Setiap eksemplar
memiliki kode inventaris unik. - Data dapat mencakup tanggal perolehan,
sumber perolehan, harga perolehan, lokasi rak, dan kondisi awal.

**FR-INV-02 --- Status eksemplar** Status minimum: - `Available` ---
tersedia untuk dipinjam. - `Reserved` --- dialokasikan untuk reservasi
yang telah dikonfirmasi. - `Borrowed` --- sedang dipinjam. -
`Maintenance` --- tidak dapat dipinjam karena perbaikan atau
pemeriksaan. - `Damaged` --- rusak dan tidak dapat dipinjam. - `Lost`
--- dinyatakan hilang. - `Archived` --- tidak lagi menjadi bagian
koleksi aktif.

**FR-INV-03 --- Perubahan kondisi** - Petugas dapat mencatat kondisi
eksemplar. - Perubahan status wajib memiliki alasan. - Perubahan status
dan petugas yang melakukan tindakan dicatat. - Eksemplar berstatus
selain `Available` tidak dapat dialokasikan untuk peminjaman baru.

**FR-INV-04 --- Riwayat inventaris** - Sistem menyimpan riwayat
perubahan status, lokasi, dan kondisi eksemplar. - Riwayat dapat
ditelusuri berdasarkan kode inventaris.

### 5.4 Modul Keanggotaan

**FR-MEM-01 --- Daftar anggota** - Petugas dapat melihat daftar
anggota. - Daftar mendukung pencarian berdasarkan nama, ID anggota,
email, atau nomor telepon. - Daftar dapat difilter berdasarkan status
keanggotaan.

**FR-MEM-02 --- Pembuatan dan verifikasi anggota** - Petugas dapat
membuat anggota secara manual. - Petugas dapat meninjau permohonan
pendaftaran. - Petugas dapat menyetujui atau menolak pendaftaran dengan
alasan. - Sistem menghasilkan ID anggota unik.

**FR-MEM-03 --- Detail anggota** - Menampilkan identitas, status akun,
tanggal bergabung, pinjaman aktif, reservasi aktif, riwayat transaksi,
dan denda. - Informasi administratif hanya dapat diakses oleh role
berwenang.

**FR-MEM-04 --- Status keanggotaan** Status minimum: `Pending`,
`Active`, `Suspended`, `Expired`, dan `Rejected`. - Anggota `Active`
dapat melakukan transaksi sesuai ketentuan. - Anggota `Suspended` atau
`Expired` tidak dapat membuat transaksi baru. - Pinjaman yang sudah
berjalan tetap tercatat dan harus diselesaikan sesuai kebijakan.

### 5.5 Modul Reservasi Buku

Reservasi digunakan anggota untuk mengantre atau meminta alokasi buku
yang belum dapat langsung dipinjam.

**FR-RES-01 --- Membuat reservasi** - Anggota dapat memilih buku dan
membuat reservasi jika memenuhi syarat. - Sistem memeriksa status
keanggotaan, batas reservasi, pinjaman aktif, dan aturan lain. - Sistem
membuat nomor reservasi unik. - Reservasi terhubung ke judul buku dan,
setelah dialokasikan, ke eksemplar tertentu.

**FR-RES-02 --- Status reservasi** Status minimum: - `Pending` ---
permintaan menunggu diproses. - `Queued` --- masuk antrean. - `Ready`
--- eksemplar tersedia dan dialokasikan untuk diambil. - `Fulfilled` ---
reservasi berhasil menjadi transaksi peminjaman. - `Cancelled` ---
dibatalkan anggota atau petugas. - `Expired` --- batas pengambilan
terlewati.

**FR-RES-03 --- Antrean reservasi** - Jika permintaan melebihi jumlah
eksemplar tersedia, sistem mengelola antrean berdasarkan waktu
reservasi. - Sistem menampilkan posisi antrean kepada anggota. - Alokasi
dilakukan kepada anggota dengan urutan yang memenuhi syarat. - Petugas
dapat melihat dan mengelola antrean.

**FR-RES-04 --- Masa pengambilan** - Saat reservasi berstatus `Ready`,
sistem menetapkan batas waktu pengambilan berdasarkan konfigurasi. -
Jika batas waktu terlewati, reservasi menjadi `Expired`. - Eksemplar
dilepaskan untuk anggota berikutnya atau kembali menjadi `Available`.

**FR-RES-05 --- Pembatalan reservasi** - Anggota dapat membatalkan
reservasi yang belum menjadi transaksi peminjaman. - Petugas dapat
membatalkan reservasi dengan alasan. - Sistem memperbarui antrean
setelah pembatalan.

### 5.6 Modul Peminjaman

**FR-LOAN-01 --- Pengajuan peminjaman oleh anggota** - Anggota dapat
mengajukan peminjaman buku yang tersedia atau yang telah dialokasikan
melalui reservasi. - Sistem memeriksa kelayakan anggota dan eksemplar. -
Pengajuan tidak otomatis menjadi peminjaman aktif jika perpustakaan
menerapkan persetujuan petugas. - Status pengajuan ditampilkan kepada
anggota.

**FR-LOAN-02 --- Pemrosesan peminjaman oleh petugas** - Petugas dapat
mencari anggota dan memindai atau memasukkan kode inventaris. - Sistem
memvalidasi status anggota, status eksemplar, batas jumlah pinjaman, dan
tunggakan yang membatasi transaksi. - Petugas mengonfirmasi transaksi. -
Sistem menghasilkan nomor transaksi peminjaman. - Sistem mencatat
petugas, waktu transaksi, tanggal pinjam, dan tanggal jatuh tempo.

**FR-LOAN-03 --- Status peminjaman** Status minimum: - `Pending` ---
menunggu persetujuan atau pemrosesan. - `Active` --- sedang dipinjam. -
`Returned` --- seluruh eksemplar dalam transaksi telah dikembalikan. -
`Overdue` --- melewati tanggal jatuh tempo dan belum dikembalikan. -
`Cancelled` --- dibatalkan sebelum transaksi aktif.

**FR-LOAN-04 --- Banyak buku dalam satu transaksi** - Satu transaksi
dapat memuat beberapa eksemplar selama tidak melebihi batas pinjaman. -
Setiap item memiliki tanggal jatuh tempo dan status pengembalian
sendiri. - Pengembalian sebagian harus didukung.

**FR-LOAN-05 --- Informasi jatuh tempo** - Sistem menghitung tanggal
jatuh tempo berdasarkan tanggal peminjaman dan durasi pinjaman yang
berlaku. - Anggota dapat melihat tanggal jatuh tempo setiap eksemplar. -
Sistem menandai pinjaman terlambat secara otomatis berdasarkan tanggal
dan zona waktu yang ditetapkan.

**FR-LOAN-06 --- Perpanjangan** - Anggota dapat mengajukan perpanjangan
jika kebijakan mengizinkan. - Petugas dapat menyetujui atau menolak
pengajuan. - Perpanjangan ditolak jika melewati batas perpanjangan, buku
telah dipesan anggota lain, atau syarat lain tidak terpenuhi. - Sistem
memperbarui tanggal jatuh tempo dan menyimpan riwayat perubahan.

### 5.7 Modul Pengembalian

**FR-RET-01 --- Pemrosesan pengembalian** - Petugas mencari transaksi
atau memasukkan kode inventaris. - Sistem menampilkan informasi
peminjam, tanggal pinjam, jatuh tempo, dan status keterlambatan. -
Petugas memeriksa kondisi fisik buku. - Sistem mencatat tanggal dan
petugas penerima pengembalian.

**FR-RET-02 --- Pengembalian sebagian** - Petugas dapat mengembalikan
satu atau beberapa eksemplar dari transaksi yang memiliki lebih dari
satu item. - Status item yang dikembalikan diperbarui tanpa menutup item
lain yang masih dipinjam.

**FR-RET-03 --- Penentuan status setelah pengembalian** - Eksemplar yang
layak dipinjam kembali menjadi `Available`, kecuali dialokasikan untuk
reservasi berikutnya. - Eksemplar rusak menjadi `Damaged` atau
`Maintenance`. - Eksemplar yang dilaporkan hilang mengikuti proses
pencatatan kehilangan. - Sistem menyimpan kondisi buku saat
dikembalikan.

### 5.8 Modul Denda dan Pembayaran

**FR-FINE-01 --- Perhitungan denda keterlambatan** - Sistem menghitung
keterlambatan berdasarkan tanggal jatuh tempo dan tanggal pengembalian
aktual. - Tarif denda per hari dan aturan hari libur mengikuti
konfigurasi perpustakaan. - Denda dihitung per eksemplar. - Sistem
menyimpan dasar perhitungan agar nominal dapat diaudit.

**FR-FINE-02 --- Denda kerusakan atau kehilangan** - Petugas dapat
mencatat denda atau biaya penggantian karena kerusakan atau
kehilangan. - Nominal dan alasan harus dicatat. - Sistem membedakan
denda keterlambatan dari biaya kerusakan atau kehilangan.

**FR-FINE-03 --- Status denda** Status minimum: - `Unpaid` -
`Partially Paid` - `Paid` - `Waived`

**FR-FINE-04 --- Pencatatan pembayaran** - Petugas dapat mencatat
pembayaran secara manual. - Data pembayaran mencakup nominal, tanggal,
metode pembayaran, petugas, dan referensi bukti jika ada. - Sistem
mendukung pembayaran sebagian jika kebijakan mengizinkan. - Saldo denda
diperbarui otomatis.

**FR-FINE-05 --- Penghapusan atau pembebasan denda** - Hanya role yang
memiliki permission khusus yang dapat membebaskan denda. - Alasan wajib
diisi. - Sistem mencatat nilai sebelum dan sesudah perubahan serta
pelakunya.

### 5.9 Modul Buku Rusak dan Hilang

**FR-ISS-01 --- Pelaporan kerusakan** - Petugas dapat melaporkan
kerusakan pada eksemplar. - Data mencakup jenis kerusakan, deskripsi,
tanggal, kondisi, dan dokumentasi opsional. - Sistem mengubah status
eksemplar sesuai hasil pemeriksaan.

**FR-ISS-02 --- Pelaporan kehilangan** - Petugas dapat menandai
eksemplar sebagai hilang. - Sistem menyimpan tanggal, pelapor,
kronologi, dan pihak terkait jika tersedia. - Eksemplar berstatus `Lost`
tidak dapat dipinjam.

**FR-ISS-03 --- Tindak lanjut** - Petugas atau admin dapat memperbarui
hasil pemeriksaan, perbaikan, penggantian, atau penyelesaian kasus. -
Perubahan status harus memiliki catatan. - Riwayat kasus tetap
tersimpan.

### 5.10 Modul Dashboard dan Statistik

**FR-DASH-01 --- Dashboard anggota** Menampilkan: - Ringkasan pinjaman
aktif. - Buku yang mendekati jatuh tempo. - Reservasi dan posisi
antrean. - Denda yang belum dibayar. - Riwayat aktivitas terbaru.

**FR-DASH-02 --- Dashboard petugas** Menampilkan: - Total judul buku dan
total eksemplar. - Jumlah eksemplar tersedia, dipinjam, rusak, dan
hilang. - Jumlah anggota aktif. - Peminjaman yang perlu diproses. -
Pengembalian hari ini. - Pinjaman terlambat. - Reservasi yang perlu
ditindaklanjuti.

**FR-DASH-03 --- Dashboard admin** - Menampilkan seluruh metrik
operasional. - Menyediakan ringkasan tren peminjaman. - Menampilkan buku
terpopuler. - Menampilkan aktivitas anggota. - Menampilkan ringkasan
denda dan kondisi inventaris.

**FR-DASH-04 --- Filter statistik** - Statistik dapat difilter
berdasarkan rentang tanggal. - Data dapat dikelompokkan per hari, bulan,
atau tahun. - Sistem menjelaskan periode yang digunakan dalam setiap
visualisasi.

### 5.11 Modul Laporan

**FR-REP-01 --- Laporan koleksi** - Daftar judul buku dan jumlah
eksemplar. - Rekap status dan kondisi inventaris. - Filter kategori,
penerbit, dan periode perolehan.

**FR-REP-02 --- Laporan peminjaman** - Daftar transaksi peminjaman. -
Jumlah peminjaman berdasarkan periode. - Buku yang paling sering
dipinjam. - Peminjaman aktif, selesai, dan terlambat.

**FR-REP-03 --- Laporan anggota** - Daftar anggota. - Anggota paling
aktif berdasarkan jumlah peminjaman. - Status keanggotaan. - Riwayat
aktivitas anggota sesuai hak akses.

**FR-REP-04 --- Laporan denda** - Denda yang terbentuk. - Pembayaran
yang diterima. - Denda belum lunas, lunas, dibebaskan, dan pembayaran
sebagian.

**FR-REP-05 --- Ekspor laporan** - Petugas dan admin dapat mengekspor
laporan sesuai permission. - Format ekspor awal: CSV. - Data ekspor
mengikuti filter yang sedang diterapkan. - Sistem mencatat aktivitas
ekspor untuk kebutuhan audit.

### 5.12 Modul Notifikasi

**FR-NOT-01 --- Notifikasi dalam aplikasi** Sistem menyediakan
notifikasi untuk: - Pendaftaran disetujui atau ditolak. - Reservasi
diterima, masuk antrean, siap diambil, dibatalkan, atau kedaluwarsa. -
Pengajuan peminjaman diproses. - Peminjaman berhasil. - Pengingat jatuh
tempo. - Pinjaman terlambat. - Denda terbentuk atau pembayaran
tercatat. - Perpanjangan disetujui atau ditolak.

**FR-NOT-02 --- Status notifikasi** - Notifikasi memiliki status sudah
dibaca dan belum dibaca. - Pengguna dapat menandai notifikasi sebagai
telah dibaca. - Pengguna hanya dapat melihat notifikasi miliknya
sendiri.

**FR-NOT-03 --- Pengingat otomatis** - Sistem menjalankan pemeriksaan
terjadwal untuk pinjaman yang mendekati jatuh tempo dan yang
terlambat. - Frekuensi pengingat dapat diatur admin. - Pengingat tidak
boleh dikirim berulang secara tidak terkendali untuk peristiwa yang
sama.

### 5.13 Modul Pengaturan Kebijakan

**FR-SET-01 --- Kebijakan peminjaman** Admin dapat mengatur: - Maksimal
jumlah eksemplar yang dapat dipinjam anggota. - Durasi peminjaman. -
Maksimal jumlah perpanjangan. - Durasi tambahan saat perpanjangan. -
Syarat kelayakan peminjaman.

**FR-SET-02 --- Kebijakan reservasi** Admin dapat mengatur: - Maksimal
reservasi aktif per anggota. - Masa berlaku pengambilan buku. - Aturan
antrean. - Ketentuan pembatalan.

**FR-SET-03 --- Kebijakan denda** Admin dapat mengatur: - Tarif
keterlambatan per hari. - Apakah hari libur dihitung. - Aturan
pembulatan nominal. - Aturan denda kerusakan dan kehilangan.

**FR-SET-04 --- Pengaturan umum** - Identitas perpustakaan. - Zona waktu
aplikasi. - Format tanggal. - Informasi kontak. - Konfigurasi
notifikasi.

## 6. Alur Proses Utama

### 6.1 Alur pendaftaran anggota

1.  Pengunjung membuka halaman registrasi.
2.  Pengunjung mengisi data dan mengirim formulir.
3.  Sistem memvalidasi data dan membuat akun berstatus `Pending` jika
    verifikasi diperlukan.
4.  Petugas meninjau permohonan.
5.  Petugas menyetujui atau menolak permohonan.
6.  Sistem memperbarui status akun dan mengirim notifikasi.
7.  Anggota yang aktif dapat login dan menggunakan fitur anggota.

### 6.2 Alur reservasi

1.  Anggota login dan memilih buku.
2.  Anggota mengirim permintaan reservasi.
3.  Sistem memeriksa kelayakan anggota dan kebijakan reservasi.
4.  Sistem membuat reservasi dan menentukan antrean atau alokasi.
5.  Petugas memproses permintaan jika persetujuan manual diwajibkan.
6.  Ketika eksemplar tersedia, sistem mengubah status menjadi `Ready`
    dan menetapkan batas pengambilan.
7.  Anggota mengambil buku dan petugas memproses peminjaman.
8.  Reservasi berubah menjadi `Fulfilled`.
9.  Jika tidak diambil tepat waktu, reservasi menjadi `Expired` dan
    alokasi dilepaskan.

### 6.3 Alur peminjaman langsung di perpustakaan

1.  Anggota datang ke perpustakaan.
2.  Petugas mencari akun anggota.
3.  Petugas memilih atau memindai kode eksemplar.
4.  Sistem memeriksa kelayakan anggota dan ketersediaan eksemplar.
5.  Petugas mengonfirmasi transaksi.
6.  Sistem membuat transaksi, menetapkan tanggal jatuh tempo, dan
    mengubah status eksemplar menjadi `Borrowed`.
7.  Anggota dapat melihat transaksi pada dashboard.

### 6.4 Alur pengembalian

1.  Anggota menyerahkan buku kepada petugas.
2.  Petugas mencari transaksi atau kode inventaris.
3.  Sistem menampilkan data pinjaman dan potensi keterlambatan.
4.  Petugas memeriksa kondisi fisik buku.
5.  Petugas mengonfirmasi pengembalian.
6.  Sistem mencatat tanggal pengembalian dan menghitung denda jika ada.
7.  Sistem memperbarui status transaksi dan eksemplar.
8.  Anggota menerima notifikasi hasil pengembalian.

### 6.5 Alur perpanjangan

1.  Anggota membuka daftar pinjaman aktif.
2.  Anggota memilih item yang ingin diperpanjang.
3.  Sistem memeriksa syarat perpanjangan.
4.  Jika perlu persetujuan petugas, permintaan masuk ke antrean
    pemeriksaan.
5.  Petugas menyetujui atau menolak.
6.  Jika disetujui, sistem memperbarui tanggal jatuh tempo dan menyimpan
    riwayat.
7.  Sistem memberi notifikasi kepada anggota.

### 6.6 Alur denda

1.  Sistem mendeteksi pengembalian terlambat atau petugas mencatat
    kerusakan/kehilangan.
2.  Sistem menghitung denda sesuai kebijakan atau petugas memasukkan
    biaya yang telah disetujui.
3.  Sistem membuat catatan denda dengan status `Unpaid`.
4.  Anggota melihat rincian denda.
5.  Petugas menerima pembayaran dan mencatat nominal serta metode.
6.  Sistem memperbarui saldo dan status pembayaran.
7.  Jika denda dibebaskan, petugas berwenang mencatat alasan dan sistem
    menyimpan audit log.

## 7. Aturan Bisnis

1.  Hanya anggota dengan status `Active` yang dapat membuat reservasi
    atau peminjaman.
2.  Anggota tidak dapat meminjam eksemplar yang tidak berstatus
    `Available`, kecuali eksemplar telah dialokasikan secara sah melalui
    reservasi.
3.  Satu eksemplar tidak boleh memiliki lebih dari satu transaksi
    peminjaman aktif pada waktu yang sama.
4.  Batas jumlah pinjaman dihitung berdasarkan eksemplar yang masih
    berstatus dipinjam, bukan jumlah judul unik.
5.  Tanggal jatuh tempo ditentukan dari kebijakan yang berlaku pada saat
    transaksi dibuat.
6.  Perubahan kebijakan tidak mengubah transaksi lama secara retroaktif,
    kecuali dilakukan melalui mekanisme koreksi yang tercatat.
7.  Perpanjangan tidak boleh dilakukan jika melanggar batas perpanjangan
    atau terdapat reservasi lain yang memenuhi syarat.
8.  Pengembalian sebagian hanya menutup item yang benar-benar
    dikembalikan.
9.  Denda keterlambatan dihitung per eksemplar sesuai periode
    keterlambatan dan tarif yang berlaku.
10. Perubahan status eksemplar wajib menjaga konsistensi dengan
    transaksi dan reservasi.
11. Pembatalan reservasi harus melepaskan alokasi eksemplar dan
    memperbarui antrean.
12. Eksemplar rusak, hilang, dalam perawatan, atau diarsipkan tidak
    dapat dipinjam.
13. Catatan transaksi dan pembayaran tidak dihapus permanen; koreksi
    dilakukan melalui tindakan yang dapat diaudit.
14. Setiap operasi transaksi harus mencegah dua pengguna mengalokasikan
    eksemplar yang sama secara bersamaan.
15. Sistem menyimpan waktu transaksi secara konsisten dan menampilkan
    waktu sesuai zona waktu aplikasi.

## 8. Model Data Konseptual

Entitas utama yang perlu disediakan:

  -----------------------------------------------------------------------
  Entitas                             Fungsi dan data utama
  ----------------------------------- -----------------------------------
  Users                               Akun login, email, kata sandi
                                      terenkripsi, status akun

  Roles                               Definisi role pengguna

  Permissions                         Daftar hak akses

  Role Permissions                    Relasi role dengan permission

  Members                             Nomor anggota, profil, tanggal
                                      bergabung, status

  Books                               Data bibliografi judul buku, ISBN,
                                      sinopsis, penerbit, tahun

  Authors                             Data penulis

  Book Authors                        Relasi buku dan penulis

  Categories                          Kategori buku

  Publishers                          Data penerbit

  Book Copies                         Eksemplar, kode inventaris, lokasi,
                                      kondisi, status

  Reservations                        Permintaan reservasi, antrean,
                                      alokasi, masa berlaku

  Loans                               Header transaksi peminjaman

  Loan Items                          Eksemplar dalam transaksi, tanggal
                                      pinjam, jatuh tempo, status

  Renewals                            Permintaan dan riwayat perpanjangan

  Returns                             Catatan pengembalian

  Fines                               Denda keterlambatan, kerusakan,
                                      atau kehilangan

  Fine Payments                       Catatan pembayaran denda

  Book Incidents                      Kerusakan, kehilangan, dan tindak
                                      lanjut

  Notifications                       Pesan notifikasi dan status baca

  Library Settings                    Kebijakan dan konfigurasi
                                      perpustakaan

  Audit Logs                          Catatan aktivitas penting pengguna
                                      dan perubahan data
  -----------------------------------------------------------------------

Relasi konseptual: - Satu `Book` dapat memiliki banyak `Book Copies`. -
Satu `Book` dapat memiliki banyak `Authors`, dan satu `Author` dapat
menulis banyak buku. - Satu `Book` dapat terhubung ke satu atau lebih
`Categories` sesuai keputusan desain katalog. - Satu `Member` dapat
memiliki banyak `Reservations` dan `Loans`. - Satu `Loan` memiliki satu
atau lebih `Loan Items`. - Satu `Loan Item` merujuk ke satu
`Book Copy`. - Satu `Loan Item` dapat memiliki catatan pengembalian dan
denda. - Satu `Fine` dapat memiliki satu atau lebih `Fine Payments` jika
pembayaran sebagian diaktifkan. - Aktivitas penting direkam dalam
`Audit Logs`.

## 9. Kebutuhan Antarmuka dan Halaman

### 9.1 Halaman publik

-   Beranda.
-   Katalog buku.
-   Hasil pencarian dan filter.
-   Detail buku.
-   Tentang perpustakaan.
-   Registrasi.
-   Login.
-   Lupa kata sandi.

### 9.2 Halaman anggota

-   Dashboard anggota.
-   Profil.
-   Reservasi saya.
-   Detail reservasi.
-   Pengajuan peminjaman (jika diaktifkan).
-   Pinjaman aktif.
-   Detail pinjaman.
-   Riwayat peminjaman.
-   Denda dan pembayaran.
-   Notifikasi.

### 9.3 Halaman petugas

-   Dashboard petugas.
-   Manajemen buku.
-   Form tambah/edit buku.
-   Manajemen eksemplar.
-   Detail inventaris.
-   Manajemen kategori dan penerbit.
-   Manajemen anggota.
-   Detail anggota.
-   Manajemen reservasi dan antrean.
-   Pemrosesan peminjaman.
-   Pemrosesan pengembalian.
-   Pengajuan perpanjangan.
-   Manajemen denda dan pembayaran.
-   Pencatatan kerusakan dan kehilangan.
-   Laporan.

### 9.4 Halaman administrator

-   Dashboard admin.
-   Manajemen pengguna.
-   Manajemen role dan permission.
-   Pengaturan kebijakan.
-   Pengaturan umum.
-   Audit log.
-   Seluruh halaman operasional yang diizinkan.

## 10. Kebutuhan Nonfungsional

Walaupun PRD ini berfokus pada fungsionalitas, aspek berikut wajib
menjadi kriteria implementasi:

### 10.1 Keamanan

-   Kata sandi disimpan menggunakan hashing yang aman.
-   Validasi dan otorisasi dilakukan di backend.
-   Endpoint transaksi dilindungi autentikasi dan permission.
-   Input pengguna divalidasi dan disanitasi sesuai konteks.
-   Proteksi terhadap CSRF, SQL injection, XSS, dan serangan umum web
    diterapkan.
-   Data anggota tidak boleh dapat diakses oleh anggota lain.
-   Rahasia aplikasi tidak disimpan di repository.

### 10.2 Konsistensi data

-   Operasi peminjaman, pengembalian, dan reservasi menggunakan database
    transaction bila melibatkan beberapa perubahan data.
-   Constraint dan indeks diterapkan untuk menjaga keunikan serta
    performa pencarian.
-   Konflik alokasi eksemplar ditangani agar tidak terjadi peminjaman
    ganda.

### 10.3 Performa dan kemudahan penggunaan

-   Katalog mendukung pagination dan pencarian yang efisien.
-   Antarmuka responsif pada desktop, tablet, dan ponsel.
-   Formulir menampilkan validasi dan pesan kesalahan yang jelas.
-   Status transaksi menggunakan label yang konsisten.
-   Tindakan penting memerlukan konfirmasi yang sesuai.

### 10.4 Audit dan pencadangan

-   Aktivitas penting dapat ditelusuri melalui audit log.
-   Pencadangan database dilakukan secara berkala.
-   Prosedur pemulihan data perlu disiapkan dan diuji.

## 11. Kriteria Penerimaan Utama

Produk dinyatakan memenuhi kebutuhan inti apabila:

1.  Pengunjung dapat mencari dan melihat detail buku beserta
    ketersediaan eksemplar.
2.  Anggota dapat mendaftar, login, dan melihat profilnya.
3.  Petugas dapat mengelola judul buku dan eksemplar secara terpisah.
4.  Anggota dapat membuat reservasi dan melihat status antrean.
5.  Petugas dapat memproses transaksi peminjaman dengan validasi
    ketersediaan.
6.  Sistem mencegah satu eksemplar dipinjam oleh lebih dari satu
    transaksi aktif.
7.  Sistem menetapkan tanggal jatuh tempo sesuai kebijakan.
8.  Petugas dapat memproses pengembalian penuh maupun sebagian.
9.  Sistem menghitung denda keterlambatan secara konsisten.
10. Petugas dapat mencatat pembayaran denda, kerusakan, dan kehilangan.
11. Anggota dapat melihat pinjaman aktif, riwayat, reservasi, dan denda
    miliknya.
12. Dashboard menampilkan statistik yang sesuai dengan data transaksi.
13. Laporan dapat difilter dan diekspor ke CSV.
14. Pembatasan role berlaku di antarmuka dan backend.
15. Perubahan penting dan transaksi dapat ditelusuri melalui audit log.

## 12. Prioritas Pengembangan

### P0 --- Fondasi dan operasional inti

-   Autentikasi, akun, role, dan permission.
-   Manajemen anggota.
-   Katalog buku, kategori, penulis, dan penerbit.
-   Manajemen eksemplar dan status inventaris.
-   Peminjaman dan pengembalian.
-   Perhitungan jatuh tempo dan denda dasar.
-   Dashboard operasional dasar.

### P1 --- Layanan anggota dan pengelolaan lanjutan

-   Reservasi dan antrean.
-   Perpanjangan peminjaman.
-   Pencatatan pembayaran denda.
-   Kerusakan dan kehilangan.
-   Notifikasi dalam aplikasi.
-   Laporan dan ekspor CSV.

### P2 --- Penyempurnaan

-   Pengingat otomatis terjadwal.
-   Statistik tren dan analisis buku populer.
-   Penyempurnaan audit log dan laporan.
-   Pengembangan integrasi eksternal jika dibutuhkan.

## 13. Asumsi dan Keputusan yang Perlu Ditetapkan

Sebelum implementasi, pemilik produk perlu menetapkan nilai kebijakan
berikut. Nilainya tidak diasumsikan tetap dalam PRD ini dan sebaiknya
disimpan sebagai konfigurasi:

1.  Apakah pendaftaran anggota dilakukan mandiri, oleh petugas, atau
    keduanya?
2.  Apakah pengajuan peminjaman online langsung disetujui atau tetap
    harus dikonfirmasi petugas?
3.  Berapa maksimal jumlah eksemplar yang dapat dipinjam anggota?
4.  Berapa lama durasi peminjaman?
5.  Berapa maksimal jumlah perpanjangan dan berapa lama tambahan
    waktunya?
6.  Berapa maksimal reservasi aktif per anggota?
7.  Berapa lama masa pengambilan buku setelah reservasi berstatus
    `Ready`?
8.  Berapa tarif denda keterlambatan per hari?
9.  Apakah hari libur dan akhir pekan dihitung dalam denda?
10. Apakah anggota dengan denda belum lunas dapat melakukan peminjaman
    baru?
11. Bagaimana biaya penggantian buku hilang atau rusak ditentukan?
12. Apakah pembayaran denda sebagian diperbolehkan?
13. Apakah notifikasi hanya di dalam aplikasi atau juga melalui email?
14. Apakah satu buku dapat memiliki lebih dari satu kategori?
15. Apakah perpustakaan memiliki lebih dari satu cabang atau lokasi?

## 14. Rekomendasi Batas MVP

Untuk menjaga implementasi tahap pertama tetap terarah, MVP sebaiknya
mencakup: - Role Guest, Member, Librarian, dan Admin. - Registrasi/login
dan manajemen anggota. - Katalog, pencarian, filter, detail buku. -
Manajemen judul dan eksemplar. - Peminjaman yang diproses petugas. -
Pengembalian dan pengembalian sebagian. - Penetapan jatuh tempo dan
denda keterlambatan. - Dashboard anggota dan petugas. - Riwayat
transaksi. - Pengaturan dasar kebijakan perpustakaan.

Reservasi dengan antrean, perpanjangan mandiri, pembayaran sebagian,
notifikasi terjadwal, dan analitik lanjutan dapat dirilis setelah alur
inti stabil.

------------------------------------------------------------------------

**Akhir dokumen PRD BookNest --- Online Library Management System.**
