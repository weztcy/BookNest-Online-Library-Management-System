# Cakupan implementasi dan keputusan

PRD asli disalin tanpa perubahan ke `docs/PRD_BookNest.md`. Implementasi dikerjakan berurutan: P0 (fondasi, katalog, anggota, inventaris, sirkulasi), P1 (reservasi, perpanjangan, denda/pembayaran, insiden, notifikasi, laporan), lalu P2 dalam cakupan (scheduler, tren, buku populer, audit, backup). Integrasi eksternal yang hanya disebut sebagai kemungkinan pengembangan berikutnya tidak diimplementasikan.

## Pemetaan persyaratan

| Persyaratan | Implementasi |
| --- | --- |
| FR-AUTH-01–02 | Registrasi tervalidasi, email unik, status awal berdasarkan kebijakan, password hash, login session, regenerasi session, logout, dashboard sesuai role |
| FR-AUTH-03 | Laravel password broker, email reset melalui SMTP, token hash dengan kedaluwarsa 60 menit, sekali pakai, pencabutan session lama setelah reset |
| FR-AUTH-04–05 | Profil sendiri; kata sandi saat ini wajib untuk perubahan email/password; pengelolaan administratif; middleware permission dan pemeriksaan ownership server-side |
| FR-CAT-01–04 | Katalog berpaginasi, pencarian parsial judul/penulis/ISBN/kategori, kombinasi filter, urut judul/tahun/popularitas, detail bibliografi dan status eksemplar |
| FR-CAT-05–06 | Tambah/edit/arsip judul, ISBN unik opsional, kategori/penerbit/penulis dengan nama unik, referensi diarsipkan dan tidak dihapus |
| FR-INV-01–04 | Kode unik, penambahan banyak eksemplar, tanggal/sumber/harga/rak/kondisi, tujuh status inventaris, alasan perubahan, riwayat sebelum/sesudah dan petugas |
| FR-MEM-01–04 | Pencarian nama/ID/email/telepon, filter status, pembuatan manual, verifikasi/tolak dengan alasan, nomor anggota unik, detail transaksi/denda, lima status anggota |
| FR-RES-01–05 | Validasi anggota dan batas transaksi, nomor reservasi, Pending/Queued/Ready/Fulfilled/Cancelled/Expired, FIFO, posisi antrean, alokasi fisik, batas pengambilan, pembatalan dan pelepasan alokasi |
| FR-LOAN-01–05 | Pengajuan mandiri opsional, persetujuan opsional, peminjaman langsung oleh petugas, multi-item, snapshot kebijakan, tanggal jatuh tempo per item, status terlambat otomatis |
| FR-LOAN-06 | Pengajuan dan persetujuan/penolakan perpanjangan, pemeriksaan ulang batas/antrean/status/denda, riwayat tanggal lama/baru |
| FR-RET-01–03 | Cari transaksi/kode inventaris, pengembalian penuh/sebagian, petugas penerima, kondisi setiap item, pengembalian ke tersedia atau status insiden, alokasi antrean berikutnya |
| FR-FINE-01–05 | Denda per item, tarif snapshot, pengecualian akhir pekan/hari libur, pembulatan, dasar hitung tersimpan, biaya rusak/hilang, pembayaran parsial/penuh, metode/tanggal/referensi/petugas, waiver khusus dengan alasan dan audit |
| FR-ISS-01–03 | Kerusakan/kehilangan/perawatan, kronologi/tanggal/pelapor/anggota terkait, URL dokumentasi opsional, penyelesaian/perbaikan dengan catatan, riwayat kasus dipertahankan |
| FR-DASH-01–04 | Dashboard sesuai peran, pinjaman/jatuh tempo/reservasi/denda/notifikasi, inventaris/anggota/pengajuan/pengembalian/terlambat, rentang tanggal, grup harian/bulanan/tahunan, tren dan buku populer |
| FR-REP-01–05 | Koleksi/inventaris, peminjaman, anggota beserta hitungan aktivitas, denda, pembayaran; filter periode/status serta kategori/penerbit pada koleksi; CSV menggunakan filter yang sama; audit ekspor |
| FR-NOT-01–03 | Notifikasi status keanggotaan, reservasi, peminjaman, pengembalian, denda, pembayaran, perpanjangan; read/unread; ownership; pengingat otomatis dengan event key unik |
| FR-SET-01–04 | Kebijakan peminjaman, reservasi, denda, syarat kelayakan, identitas, zona waktu, format tanggal, kontak, notifikasi; validasi dan audit perubahan |
| NFR keamanan | Session HttpOnly/SameSite Laravel, CSRF pada seluruh write HTTP, throttling autentikasi/reset, hash password, query binding/ORM, whitelist validasi, escaping Vue, izin backend, rahasia melalui environment |
| NFR konsistensi | DB transaction, lock deterministik, unique active_copy_id, kode inventaris/nomor transaksi/ISBN/email unik, foreign key, rollback saat satu item gagal |
| NFR audit/backup | Log aktivitas penting, riwayat inventaris, transaksi/pembayaran tanpa hard delete, backup setiap 24 jam, script restore ke schema pemeriksaan terpisah |

## Keputusan atas pertanyaan PRD bagian 13

Nilai di bawah adalah **default implementasi**, bukan klaim bahwa PRD sudah menetapkannya. Nilai kebijakan dapat diubah admin.

| Keputusan | Default |
| --- | --- |
| Pendaftaran | Mandiri dan oleh petugas; verifikasi petugas diwajibkan |
| Pengajuan online | Diaktifkan; menunggu persetujuan petugas |
| Maksimal pinjaman | 5 eksemplar, termasuk alokasi pengajuan Pending |
| Durasi pinjaman | 14 hari kalender |
| Perpanjangan | Maksimal 2 kali, masing-masing 7 hari, persetujuan petugas |
| Maksimal reservasi | 3 aktif per anggota; satu reservasi aktif per judul |
| Pengambilan | 48 jam setelah Ready |
| Tarif keterlambatan | Rp1.000 per hari per item |
| Hari libur/akhir pekan | Dihitung; dapat dikecualikan beserta daftar tanggal libur |
| Denda belum lunas | Memblokir transaksi baru |
| Biaya penggantian | Dicatat nominal/alasan oleh petugas; acuan rusak Rp25.000 dan hilang Rp100.000 dapat diubah |
| Pembayaran sebagian | Diizinkan |
| Notifikasi | Dalam aplikasi; email digunakan untuk pemulihan akun |
| Kategori | Satu atau lebih kategori per buku |
| Cabang | Satu perpustakaan; lokasi rak per eksemplar |

Reservasi dapat diatur memerlukan persetujuan manual. Antrean tetap FIFO menurut waktu dan ID; anggota yang saat alokasi tidak memenuhi syarat dilewati tanpa menghapus permintaannya. Anggota dapat membatalkan permintaan yang belum menjadi pinjaman. Petugas wajib menyertakan alasan pembatalan.

## Model dan konsistensi

`users` juga menyimpan profil anggota (`member_number`, status, telepon, alamat). Hal ini menyatukan akun dan profil anggota secara satu-ke-satu tanpa duplikasi identitas. Users terhubung ke `roles`; permission disimpan sebagai daftar terkontrol pada role. Role sistem adalah Admin, Librarian, Member; guest adalah request tanpa session. Hak Admin dipertahankan untuk pemulihan sistem. Anggota tidak dapat diberi permission operasional.

Judul (`books`) terpisah dari fisik (`book_copies`). Penulis dan kategori memakai pivot many-to-many. Loan memiliki beberapa loan items. Data pengembalian disimpan satu-ke-satu pada item (`returned_at`, `returned_by`, `return_condition`); riwayat stok disimpan pada inventory events. Fines, payments, renewals, incidents, notifications, settings, dan audit memiliki tabel tersendiri.

Setiap workflow yang mengalokasikan atau melepaskan stok berjalan dalam transaksi MariaDB dan mengambil lock baris konfigurasi terlebih dahulu. Ini memberikan urutan lock yang konsisten bagi operasi petugas, anggota, dan scheduler. Selain pemeriksaan status, `loan_items.active_copy_id` memiliki unique constraint: satu eksemplar hanya dapat memiliki satu alokasi pinjaman aktif/Pending. Saat selesai, kolom diisi NULL sehingga riwayat lama tetap tersimpan.

Global lock tersebut sengaja menyederhanakan konsistensi untuk satu perpustakaan. Jika volume menjadi sangat tinggi, lock dapat dipersempit per anggota/judul dengan mempertahankan urutan lock dan constraint unik.

Pengajuan Pending menahan eksemplar sebagai Reserved, tetapi belum menetapkan borrowed_at atau due_date. Saat disetujui, item menjadi Borrowed dan due_date dihitung. Reservasi terkait baru Fulfilled saat buku diserahkan. Pembatalan atau kedaluwarsa melepaskan hold secara atomik.

Kebijakan peminjaman dan denda disimpan pada header loan. Perubahan kebijakan tidak mengganti durasi/tarif pinjaman lama. Perpanjangan menyimpan tanggal sebelumnya dan tanggal baru. Denda dihitung menggunakan tanggal perpustakaan, bukan pembulatan selisih jam, dan menyimpan hari, tarif, pembulatan serta tanggal dasar hitung.

Waktu transaksi disimpan UTC. Tanggal kalender seperti due date, tanggal pembayaran, dan tanggal perolehan merupakan field tanggal. Tampilan memakai zona waktu dan format tanggal perpustakaan. Scheduler berjalan setiap menit untuk memperbarui overdue, memproses masa pengambilan, mengalokasikan antrean, dan membuat pengingat. Event key unik mencegah pengingat berulang untuk item/tanggal jatuh tempo/periode yang sama.

Tidak tersedia pengubahan bebas atau penghapusan transaksi yang sudah selesai. Penyelesaian kasus, pembayaran tambahan, pembebasan denda, dan perubahan inventaris menghasilkan catatan tambahan yang dapat ditelusuri. Dokumentasi insiden berupa URL opsional; penyimpanan upload biner tidak diwajibkan oleh PRD dan tidak ditambahkan.
