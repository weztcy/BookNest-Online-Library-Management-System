# API BookNest

Base URL pada browser: `/api`. Semua request menerima `Accept: application/json`. Frontend dan API disajikan melalui origin yang sama. Otentikasi memakai cookie session Laravel, bukan token yang disimpan di localStorage.

## Session dan CSRF

1. `GET /csrf` memperoleh `{ "token": "..." }` serta cookie session.
2. Sertakan cookie dan header `X-CSRF-TOKEN` pada POST/PUT/PATCH.
3. `POST /login` dengan email/password. Session diregenerasi; ambil kembali CSRF setelah login/logout/registrasi.
4. `GET /me` mengembalikan `{user: ...}` atau `{user: null}`.

Kesalahan: 401 tanpa login, 403 tanpa izin/ownership, 404 tidak ditemukan, 419 CSRF tidak cocok, 422 validasi/aturan bisnis, 429 throttling. Respons 422 berisi `errors`. Pembuatan model dapat menghasilkan 201; endpoint lain menggunakan respons sukses 2xx.

## Endpoint utama

| Metode dan path | Fungsi / izin |
| --- | --- |
| GET `/info` | Identitas publik, referensi aktif, kebijakan layanan publik, hitungan katalog |
| GET `/books` | `q`, `category`, `author`, `publisher`, `year`, `available`, `sort=title/year/popular`, `page`, `per_page` |
| GET `/books/{id}` | Bibliografi, ketersediaan, eksemplar; data pengadaan hanya untuk inventory.manage |
| POST `/register` | name, email, phone, address, password, password_confirmation |
| POST `/login`, `/logout` | Login/logout session |
| POST `/forgot-password` | email; respons generik untuk mencegah enumerasi akun |
| POST `/reset-password` | email, token, password, password_confirmation |
| PUT `/profile` | Profil sendiri; current_password untuk perubahan sensitif |
| GET `/dashboard` | Ringkasan sesuai role; from, to, group=day/month/year |
| GET/POST `/reservations` | Daftar sendiri untuk anggota; buat dengan book_id |
| POST `/reservations/{id}/action` | action=approve/cancel; reason wajib untuk pembatalan petugas |
| GET/POST `/loans` | Daftar; buat dengan copy_ids dan user_id khusus petugas |
| GET `/loans/{id}` | Detail dengan pemeriksaan ownership/permission |
| POST `/loans/{id}/action` | action=approve/cancel; pemrosesan Pending |
| POST `/loans/{id}/returns` | loans.manage; `items: [{item_id, condition, reason?, fee?}]` |
| POST `/loan-items/{id}/renew` | Permintaan perpanjangan item milik sendiri atau petugas berizin |
| GET `/renewals` | loans.manage |
| POST `/renewals/{id}/action` | loans.manage; approve/reject, reason untuk penolakan |
| GET `/fines` | Denda sendiri atau fines.manage |
| POST `/fines/{id}/payments` | fines.manage; amount, method=Cash/Transfer/Other, paid_at, reference? |
| POST `/fines/{id}/waive` | fines.waive; reason wajib |
| GET `/notifications` | Hanya pemilik session |
| PATCH `/notifications/{id}` | Tandai dibaca, hanya pemilik |
| POST/PUT `/books[/{id}]` | catalog.manage; metadata + author_ids/category_ids |
| GET/POST/PUT `/references/{type}[/{id}]` | catalog.manage; authors/categories/publishers; name, archived |
| GET `/copies` | inventory.manage; q, status, book_id, page |
| GET `/copies/{id}` | inventory.manage; metadata dan inventory events |
| POST `/copies` | inventory.manage; book_id, codes[], shelf, condition, acquired_at, source?, price |
| PUT `/copies/{id}` | inventory.manage; status, shelf, condition, reason; tidak boleh menimpa alokasi |
| GET/POST/PUT `/users[/{id}]` | members.manage; perubahan role/non-Member membutuhkan users.manage |
| GET `/user-roles` | users.manage; opsi role ID/nama |
| GET/POST/PUT `/incidents[/{id}]` | incidents.manage; kasus fisik, kronologi dan penyelesaian |
| GET `/reports` | reports.view; type=collection/loans/members/fines/payments, from, to, status, category, publisher |
| GET `/reports?export=1&...` | reports.export; CSV, filter identik dengan laporan JSON, dicatat di audit |
| GET/PUT `/settings` | settings.manage; konfigurasi tervalidasi lengkap |
| GET `/roles`, PUT `/roles/{id}` | roles.manage; permissions dari daftar yang diizinkan |
| GET `/audit` | audit.view; q untuk nama aktivitas, page |

Daftar transaksi/anggota/inventaris/notifikasi/insiden dipaginasi. Koleksi `data`, `current_page`, `last_page`, `total`, `from`, `to` mengikuti paginator Laravel. Anggota tidak dapat meminta data pengguna lain melalui parameter user_id pada daftar; scope ditentukan backend.

## Contoh transaksi

```json
POST /api/loans
{
  "user_id": 3,
  "copy_ids": [4, 10]
}
```

ID diperoleh dari API, bukan mengasumsikan ID seed tetap. Untuk pengembalian sebagian:

```json
POST /api/loans/123/returns
{
  "items": [
    { "item_id": 456, "condition": "Good" }
  ]
}
```

Kondisi pengembalian: Good, Damaged, Lost, Maintenance. Selain Good wajib alasan. Biaya penggantian opsional berupa bilangan bulat Rupiah. Saldo tidak dapat dibayar melebihi nilai terutang; denda lunas/dibebaskan tidak menerima pembayaran baru.

Tidak ada endpoint DELETE untuk transaksi, pembayaran, atau buku yang memiliki riwayat. Gunakan pengarsipan dan tindakan lanjutan yang tercatat.
