<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookIncident;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\LoanItem;
use App\Models\Publisher;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\User;
use App\Services\Activity;
use App\Services\Circulation;
use App\Services\Policy;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Additive, atomic, repeatable local dataset. Never runs from DatabaseSeeder. */
class MassiveDummySeeder extends Seeder
{
    public const VERSION = 'booknest-dummy-v1';

    private Carbon $clock;

    private Circulation $circulation;

    private array $copies = [];

    private array $freeAfter = [];

    private array $memberFreeAfter = [];

    private array $members = [];

    private array $staff = [];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Dataset dummy hanya untuk lingkungan local/testing.');
        }
        if (! config('app.demo_password')) {
            throw new \RuntimeException('DEMO_PASSWORD wajib diisi; kata sandi akun asli tidak diubah.');
        }
        $this->clock = now()->startOfSecond();
        $this->circulation = app(Circulation::class);
        $previousActor = Auth::user();
        $previousClock = Carbon::getTestNow();
        try {
            DB::transaction(function () {
                LibrarySetting::whereKey(1)->lockForUpdate()->firstOrFail();
                if (AuditLog::where('action', self::VERSION.'.completed')->exists()) {
                    $this->command?->info('Dataset dummy sudah lengkap; tidak ada data yang ditambah/diubah.');

                    return;
                }
                if (User::where('email', 'dummy.admin@booknest.test')->exists() || BookCopy::where('inventory_code', 'like', 'DUMMY-BN-%')->exists()) {
                    throw new \RuntimeException('Namespace dummy sudah dipakai tanpa penanda selesai. Tidak menimpa data.');
                }
                $this->accounts();
                $this->catalog();
                $this->history();
                $this->currentWork();
                $this->at($this->clock);
                $this->inbox();
                Activity::log(self::VERSION.'.completed', LibrarySetting::findOrFail(1), null,
                    'Data simulasi lokal; akun *.test dan inventaris DUMMY-BN-. Seluruh data sebelumnya dipertahankan.',
                    ['version' => self::VERSION, 'anchor' => $this->clock->toIso8601String()]);
            });
        } finally {
            Carbon::setTestNow($previousClock);
            $previousActor ? Auth::setUser($previousActor) : Auth::forgetUser();
        }
    }

    private function at(Carbon $time): void
    {
        Carbon::setTestNow($time);
    }

    private function accounts(): void
    {
        $this->command?->info('Membuat akun dan profil anggota...');
        $hash = Hash::make(config('app.demo_password'));
        $roles = Role::all()->keyBy('name');
        $first = ['Aditya', 'Aisyah', 'Bagas', 'Citra', 'Dewi', 'Eko', 'Farhan', 'Gita', 'Hendra', 'Intan', 'Joko', 'Kartika', 'Laras', 'Muhammad', 'Nabila', 'Putra', 'Ratna', 'Salsa', 'Taufik', 'Yuni'];
        $last = ['Pratama', 'Wulandari', 'Saputra', 'Kusuma', 'Ramadhan', 'Permatasari', 'Nugroho', 'Pertiwi', 'Hidayat', 'Maharani', 'Setiawan', 'Anggraini', 'Wijaya', 'Utami', 'Firmansyah', 'Lestari', 'Santoso', 'Safitri', 'Kurniawan', 'Handayani', 'Wibowo', 'Rahmawati', 'Hakim', 'Oktaviani', 'Susanto', 'Maulana', 'Pangestu', 'Febriani', 'Gunawan', 'Damayanti'];
        $cities = ['Jakarta', 'Bandung', 'Surabaya', 'Yogyakarta', 'Semarang', 'Malang', 'Bogor', 'Depok', 'Bekasi', 'Tangerang'];
        $streets = ['Melati', 'Kenanga', 'Anggrek', 'Cendana', 'Merdeka', 'Diponegoro', 'Pahlawan', 'Flamboyan'];
        $this->at($this->clock->copy()->subDays(430));
        for ($i = 0; $i < 11; $i++) {
            $user = User::create(['name' => $i === 0 ? 'Alya Maharani' : $first[$i].' '.$last[$i + 3],
                'email' => $i === 0 ? 'dummy.admin@booknest.test' : sprintf('dummy.staff%03d@booknest.test', $i),
                'password' => $hash, 'role_id' => $roles[$i === 0 ? 'Admin' : 'Librarian']->id,
                'status' => 'Active', 'phone' => sprintf('08990001%04d', $i), 'address' => 'Jl. Literasi No. '.($i + 1).', Jakarta',
                'status_reason' => 'Petugas simulasi untuk pengujian operasional perpustakaan', 'email_verified_at' => now()]);
            $this->staff[] = $user;
        }
        Auth::setUser($this->staff[0]);
        $count = config('dummy.members', 600);
        for ($i = 0; $i < $count; $i++) {
            $this->at($this->clock->copy()->subDays(400 - (int) floor($i * 399 / $count)));
            $status = match ($i % 60) {
                50, 51, 52 => 'Pending', 53, 54 => 'Suspended', 55, 56 => 'Expired', 57 => 'Rejected', default => 'Active'
            };
            $name = $first[$i % count($first)].' '.$last[intdiv($i, count($first)) % count($last)];
            $user = User::create(['name' => $name, 'email' => sprintf('dummy.member%04d@booknest.test', $i + 1),
                'password' => $hash, 'role_id' => $roles['Member']->id, 'status' => $status,
                'member_number' => sprintf('DUMMY-MBR-%05d', $i + 1), 'phone' => sprintf('08990002%04d', $i + 1),
                'address' => 'Jl. '.$streets[$i % count($streets)].' No. '.($i % 180 + 1).', RT '.sprintf('%02d', $i % 15 + 1).'/RW '.sprintf('%02d', $i % 8 + 1).', '.$cities[$i % count($cities)],
                'status_reason' => match ($status) {
                    'Pending' => 'Menunggu verifikasi kartu identitas', 'Suspended' => 'Keanggotaan ditangguhkan atas permintaan anggota', 'Expired' => 'Masa keanggotaan perlu diperbarui', 'Rejected' => 'Dokumen pendaftaran belum memenuhi persyaratan', default => 'Identitas dan alamat telah diverifikasi petugas'
                },
                'email_verified_at' => $status === 'Pending' ? null : now()]);
            Activity::log('member.registered', $user, null, 'Profil simulasi lokal '.self::VERSION);
            Activity::notify($user->id, 'Status keanggotaan', $name.', status keanggotaan Anda: '.$status.'. '.$user->status_reason);
            if ($status === 'Active') {
                $this->members[] = $user;
            }
        }
    }

    private function catalog(): void
    {
        $this->command?->info('Membuat referensi, judul, eksemplar, dan riwayat perolehan...');
        $subjects = ['Sastra' => 'Jejak Cerita Nusantara', 'Fiksi' => 'Senja di Kota Pelabuhan', 'Sejarah' => 'Lintasan Sejarah Kepulauan', 'Sains' => 'Menjelajahi Rahasia Alam', 'Teknologi' => 'Rekayasa Sistem Digital', 'Desain' => 'Ruang dan Rupa', 'Filsafat' => 'Pertanyaan tentang Kehidupan', 'Pengembangan Diri' => 'Langkah Kecil Bertumbuh', 'Bisnis & Ekonomi' => 'Membangun Usaha Berkelanjutan', 'Pendidikan' => 'Belajar Sepanjang Hayat', 'Psikologi' => 'Memahami Pikiran Manusia', 'Kesehatan' => 'Hidup Sehat Setiap Hari', 'Lingkungan' => 'Merawat Bumi Bersama', 'Seni & Budaya' => 'Ragam Warisan Budaya', 'Arsitektur' => 'Hunian untuk Masa Depan', 'Kuliner' => 'Rasa dari Dapur Nusantara', 'Pertanian' => 'Kebun Produktif Perkotaan', 'Bahasa' => 'Jembatan Bahasa dan Makna', 'Anak & Remaja' => 'Petualangan Sahabat Hutan', 'Biografi' => 'Perjalanan Para Perintis', 'Agama & Spiritualitas' => 'Menyemai Kebijaksanaan', 'Matematika' => 'Pola dalam Kehidupan', 'Hukum & Sosial' => 'Masyarakat dan Keadilan', 'Geografi & Perjalanan' => 'Catatan dari Seberang Pulau'];
        $contexts = ['Perspektif Baru', 'Kisah dari Timur', 'Dari Teori ke Praktik', 'Catatan Seorang Pembelajar', 'Dialog Antargenerasi', 'Untuk Masa Depan', 'Pengalaman di Lapangan', 'Menemukan Keseimbangan', 'Melampaui Batas', 'Dari Desa ke Kota', 'Membaca Perubahan', 'Tradisi dan Inovasi', 'Suara dari Komunitas', 'Melihat Lebih Dekat', 'Menyusun Harapan', 'Jalan Menuju Pemahaman', 'Menyambut Zaman Baru', 'Jejak Kolaborasi', 'Inspirasi Sehari-hari', 'Merangkai Gagasan', 'Membuka Cakrawala', 'Menjaga Ingatan', 'Warisan untuk Esok', 'Peta Pengetahuan', 'Sebuah Pengantar'];
        $colors = ['#244f61', '#bd654b', '#775346', '#496f71', '#3d5b42', '#62618a', '#813f43', '#a38754', '#293d64', '#b47139', '#355e52', '#846349'];
        $categories = [];
        $publishers = [];
        $authors = [];
        $this->at($this->clock->copy()->subDays(430));
        foreach (array_keys($subjects) as $name) {
            $categories[] = Category::firstOrCreate(['name' => $name]);
        }
        foreach (['Aksara', 'Cakrawala', 'Lentera', 'Pustaka', 'Nusa', 'Ruang'] as $brand) {
            foreach (['Ilmu', 'Karya', 'Media', 'Literasi'] as $suffix) {
                $publishers[] = Publisher::firstOrCreate(['name' => $brand.' '.$suffix]);
            }
        }
        $first = ['Anindya', 'Baskara', 'Cahyani', 'Damar', 'Elvira', 'Fajar', 'Galih', 'Hana', 'Irfan', 'Jihan', 'Kemal', 'Lintang'];
        $last = ['Abimanyu', 'Basuki', 'Cakranegara', 'Darmawan', 'Effendi', 'Fadilah', 'Gumilang', 'Hardiansyah', 'Iskandar', 'Jayanti'];
        for ($i = 0; $i < 120; $i++) {
            $authors[] = Author::firstOrCreate(['name' => $first[$i % 12].' '.$last[intdiv($i, 12)]]);
        }
        $titles = array_values($subjects);
        for ($i = 0; $i < config('dummy.books', 600); $i++) {
            $acquired = $this->clock->copy()->subDays(420 - $i % 400);
            $this->at($acquired->copy()->subDay());
            $base = '978990'.sprintf('%06d', $i + 1);
            $sum = 0;
            for ($d = 0; $d < 12; $d++) {
                $sum += (int) $base[$d] * ($d % 2 === 0 ? 1 : 3);
            }
            $subject = $i % count($categories);
            $book = Book::create(['title' => $titles[$subject].': '.$contexts[intdiv($i, count($categories)) % count($contexts)],
                'isbn' => $base.((10 - $sum % 10) % 10), 'publisher_id' => $publishers[($i * 7 + intdiv($i, 24)) % 24]->id,
                'synopsis' => 'Buku simulasi bertema '.mb_strtolower($categories[$subject]->name).' ini mengajak pembaca memahami '.$contexts[intdiv($i, 24) % count($contexts)].'. Pembahasan disusun melalui cerita, studi kasus, ilustrasi, dan latihan refleksi yang dekat dengan kehidupan masyarakat Indonesia. Setiap bab membangun pemahaman secara bertahap, disertai contoh penerapan untuk pelajar, mahasiswa, dan pembaca umum. Cocok sebagai bacaan mandiri maupun bahan diskusi komunitas literasi.',
                'year' => 2000 + ($i * 7 + intdiv($i, 24)) % 24, 'language' => $i % 11 === 0 ? 'Inggris' : ($i % 37 === 0 ? 'Jawa' : 'Indonesia'),
                'pages' => 128 + $i * 17 % 520, 'cover_color' => $colors[$i % count($colors)], 'archived' => false]);
            $book->authors()->attach($authors[$i % 120]->id);
            if ($i % 4 === 0) {
                $book->authors()->attach($authors[($i + 13) % 120]->id);
            }
            $book->categories()->attach($categories[$subject]->id);
            if ($i % 3 === 0) {
                $book->categories()->attach($categories[($subject + 5) % 24]->id);
            }
            Activity::log('book.saved', $book, null, 'Koleksi simulasi '.self::VERSION);
            $this->at($acquired);
            for ($j = 1; $j <= 5; $j++) {
                $copy = BookCopy::create(['book_id' => $book->id, 'inventory_code' => sprintf('DUMMY-BN-%04d-%02d', $i + 1, $j),
                    'status' => 'Available', 'shelf' => chr(65 + $subject).'-'.sprintf('%02d-%02d', intdiv($i, 24) + 1, $j),
                    'condition' => 'Baik', 'acquired_at' => $acquired->toDateString(),
                    'source' => ['Pembelian dana koleksi', 'Hibah komunitas literasi', 'Donasi alumni', 'Pengadaan tahunan'][$i % 4],
                    'price' => 45000 + ($i * 7 + $j * 3) % 45 * 5000]);
                Activity::copy($copy, [], 'Perolehan koleksi simulasi: '.$copy->source);
                $this->copies[$copy->id] = $copy;
                $this->freeAfter[$copy->id] = $acquired->timestamp;
            }
        }
    }

    private function available(Carbon $at, int $count, int $offset, array $excludeBooks = []): array
    {
        $pool = array_values($this->copies);
        $chosen = [];
        $books = array_fill_keys($excludeBooks, true);
        for ($k = 0; $k < count($pool) && count($chosen) < $count; $k++) {
            $copy = $pool[($offset + $k) % count($pool)];
            if (($this->freeAfter[$copy->id] ?? PHP_INT_MAX) <= $at->timestamp && ! isset($books[$copy->book_id])) {
                $chosen[] = $copy;
                $books[$copy->book_id] = true;
            }
        }

        return $chosen;
    }

    private function history(): void
    {
        $this->command?->info('Mencatat riwayat sirkulasi, reservasi, pengembalian, denda, dan pembayaran melalui layanan bisnis...');
        $sequence = 0;
        $days = config('dummy.history_days', 365);
        $currentIds = array_map(fn ($u) => $u->id, array_slice($this->members, 0, config('dummy.current_members', 180)));
        for ($day = $days; $day >= 0; $day--) {
            $borrow = $this->clock->copy()->subDays($day)->startOfDay()->addHours(2);
            // Spread load, including quieter weekends and busier weekdays.
            $daily = config('dummy.daily_loans', 8) + ($borrow->isWeekend() ? -2 : $day % 3);
            for ($n = 0; $n < max(1, $daily); $n++, $sequence++) {
                $at = $borrow->copy()->addMinutes($n * 11);
                $this->at($at);
                Auth::setUser($this->staff[1 + $sequence % 10]);
                $eligible = array_values(array_filter($this->members, fn ($u) => $u->created_at->lte($at)
                    && ($this->memberFreeAfter[$u->id] ?? 0) <= $at->timestamp
                    && ($day > 60 || ! in_array($u->id, $currentIds))));
                if (! $eligible) {
                    continue;
                }
                $user = $eligible[$sequence % count($eligible)];
                // Recent transactions return today, so every recent date has usable report data.
                $duration = min($day, 5 + $sequence % 22);
                $copies = $this->available($at, 1 + $sequence % 3, $sequence * 31);
                if (! $copies) {
                    continue;
                }
                $bookTemporallyFree = collect($this->copies)->where('book_id', $copies[0]->book_id)
                    ->every(fn ($c) => ($this->freeAfter[$c->id] ?? PHP_INT_MAX) <= $at->timestamp);
                if ($sequence % 4 === 0 && $bookTemporallyFree && count($copies) < Policy::get()['max_loans']) {
                    $r = $this->circulation->reserve($user, Book::findOrFail($copies[0]->book_id));
                    if ($r->copy && ($this->freeAfter[$r->book_copy_id] ?? 0) <= $at->timestamp) {
                        $copies[0] = $r->copy;
                    } else {
                        $this->circulation->reservationAction($r, 'cancel', 'Pilihan jadwal pengambilan berubah');
                    }
                }
                $ids = array_map(fn ($c) => $c->id, $copies);
                $pending = $sequence % 9 === 0;
                $loan = $this->circulation->createLoan($user, $ids, $pending);
                if ($pending && $loan->status === 'Pending') {
                    $this->at($at->copy()->addMinutes(20));
                    if ($sequence % 27 === 0) {
                        $this->circulation->loanAction($loan, 'cancel', 'Anggota membatalkan pengajuan karena jadwal berubah');
                        foreach ($loan->items as $item) {
                            if ($item->reservation_id) {
                                $reservation = Reservation::findOrFail($item->reservation_id);
                                if ($reservation->status === 'Ready') {
                                    $this->circulation->reservationAction($reservation, 'cancel', 'Reservasi dilepas bersama pengajuan yang dibatalkan');
                                }
                            }
                        }
                        foreach ($ids as $id) {
                            $this->freeAfter[$id] = now()->timestamp;
                        }

                        continue;
                    }
                    $loan = $this->circulation->loanAction($loan, 'approve', 'Verifikasi anggota dan eksemplar selesai');
                }
                if ($sequence % 5 === 0 && $day > 8 && Policy::get()['max_renewals'] > 0) {
                    $this->at($at->copy()->addDays(3));
                    $renewal = $this->circulation->requestRenewal($loan->items->first());
                    if ($renewal->status === 'Pending') {
                        $this->circulation->decideRenewal($renewal, $sequence % 10 === 0 ? 'approve' : 'reject', 'Jadwal penggunaan koleksi telah ditinjau petugas');
                    }
                }
                $returned = $at->copy()->addDays($duration)->addHours(1);
                $this->at($returned);
                // Partial returns are real separate operations on multi-item transactions.
                foreach ($loan->items as $index => $item) {
                    $this->circulation->returnItems($loan, [['item_id' => $item->id, 'condition' => 'Good']]);
                }
                foreach ($ids as $id) {
                    $this->freeAfter[$id] = $returned->timestamp;
                }
                $this->memberFreeAfter[$user->id] = $returned->timestamp;
                foreach (Fine::whereIn('loan_item_id', $loan->items->pluck('id'))->get() as $fine) {
                    $this->settle($fine, $sequence % 7 === 0 ? 'Waived' : 'Paid', $sequence);
                }
                if ($sequence % 350 === 0) {
                    $this->command?->info('Riwayat diproses: '.$sequence.' transaksi');
                }
            }
        }
    }

    private function settle(Fine $fine, string $status, int $index): void
    {
        if ($status === 'Waived') {
            $fine->update(['status' => 'Waived']);
            Activity::log('fine.waived', $fine, null, 'Pembebasan berdasarkan evaluasi petugas pada simulasi');
            Activity::notify($fine->user_id, 'Denda dibebaskan', 'Saldo denda telah dibebaskan setelah peninjauan petugas.');

            return;
        }
        if ($status === 'Unpaid') {
            return;
        }
        $part = max(1, (int) floor($fine->amount / 2));
        $data = ['amount' => $part, 'method' => ['Cash', 'Transfer', 'Other'][$index % 3],
            'paid_at' => Policy::today()->toDateString(), 'reference' => sprintf('DUMMY-PAY-%07d-A', $fine->id)];
        $this->circulation->pay($fine, $data);
        if ($status === 'Paid' && $fine->fresh()->paid < $fine->amount) {
            $this->circulation->pay($fine, array_replace($data, ['amount' => $fine->amount - $part, 'reference' => sprintf('DUMMY-PAY-%07d-B', $fine->id)]));
        }
    }

    private function currentWork(): void
    {
        $this->command?->info('Menyiapkan transaksi berjalan, antrean, kasus, dan semua variasi status...');
        $this->at($this->clock);
        $demo = User::whereIn('email', ['anggota@booknest.local', 'sari@booknest.local'])->where('status', 'Active')->get()->all();
        $users = array_merge($demo, array_slice($this->members, 0, config('dummy.current_members', 180)));
        foreach ($users as $i => $user) {
            Auth::setUser($this->staff[1 + $i % 10]);
            if (Fine::where('user_id', $user->id)->whereIn('status', ['Unpaid', 'Partially Paid'])->exists() || $this->circulation->activeCount($user->id) >= Policy::get()['max_loans'] - 2) {
                continue;
            }
            $borrow = $this->clock->copy()->subDays($i % 4 === 0 ? 20 : 3)->subHours(1);
            // Use copies whose prior return preceded this checkout.
            $copies = $this->available($borrow, 2, $i * 47);
            if (count($copies) < 2) {
                continue;
            }
            $this->at($borrow);
            $loan = $this->circulation->createLoan($user, array_map(fn ($c) => $c->id, $copies));
            foreach ($copies as $copy) {
                $this->freeAfter[$copy->id] = PHP_INT_MAX;
            }
            $this->at($this->clock);
            if ($loan->items->first()->due_date->toDateString() < Policy::today()->toDateString()) {
                $loan->update(['status' => 'Overdue']);
                Activity::log('loan.overdue', $loan);
            } elseif ($i % 3 === 1 && Policy::get()['max_renewals'] > 0
                && ! Reservation::where('book_id', $copies[0]->book_id)->where('user_id', '!=', $user->id)
                    ->whereIn('status', ['Pending', 'Queued', 'Ready'])->exists()) {
                $renewal = $this->circulation->requestRenewal($loan->items->first());
                if ($renewal->status === 'Pending' && $i % 2 === 0) {
                    $this->circulation->decideRenewal($renewal, 'approve', 'Perpanjangan disetujui setelah pemeriksaan antrean');
                }
            }
            // Some active transactions have one returned item and one outstanding item.
            if ($i % 5 === 0) {
                $this->circulation->returnItems($loan, [['item_id' => $loan->items->last()->id, 'condition' => 'Good']]);
                $this->freeAfter[$copies[1]->id] = $this->clock->timestamp;
                foreach (Fine::where('loan_item_id', $loan->items->last()->id)->get() as $fine) {
                    $this->settle($fine, 'Paid', $i);
                }
            }
            $exclude = LoanItem::whereNotNull('active_copy_id')->whereHas('loan', fn ($q) => $q->where('user_id', $user->id))
                ->with('copy')->get()->pluck('copy.book_id')->all();
            $extra = $this->available($this->clock, 3, $i * 73 + 100, $exclude);
            if (count($extra) === 3) {
                $pending = $this->circulation->createLoan($user, [$extra[0]->id], true);
                $this->freeAfter[$extra[0]->id] = PHP_INT_MAX;
                $reservation = $this->circulation->reserve($user, Book::findOrFail($extra[1]->book_id));
                if ($reservation->book_copy_id) {
                    $this->freeAfter[$reservation->book_copy_id] = PHP_INT_MAX;
                }
                // Terminal reservation history gives every filter a meaningful sample.
                $old = Reservation::create(['number' => sprintf('DUMMY-RSV-H%05d', $i), 'user_id' => $user->id,
                    'book_id' => $extra[2]->book_id, 'status' => $i % 2 === 0 ? 'Expired' : 'Cancelled',
                    'reason' => $i % 2 === 0 ? 'Batas pengambilan dua hari telah berakhir' : 'Anggota mengubah rencana bacaan',
                    'expires_at' => $this->clock->copy()->subDays(2), 'created_at' => $this->clock->copy()->subDays(4), 'updated_at' => $this->clock->copy()->subDays(2)]);
                Activity::log($old->status === 'Expired' ? 'reservation.expired' : 'reservation.cancel', $old, null, $old->reason);
            }
        }
        // Dedicated queue titles: every copy has a valid Ready hold before adding FIFO waiters.
        $this->at($this->clock);
        $queueUsers = array_slice($this->members, -80);
        $bookIds = BookCopy::where('inventory_code', 'like', 'DUMMY-BN-%')->where('status', 'Available')->select('book_id')->groupBy('book_id')->havingRaw('COUNT(*) = 5')->limit(8)->pluck('book_id');
        foreach ($bookIds as $b => $bookId) {
            foreach (array_slice($queueUsers, 0, 8) as $j => $user) {
                // Each group of users holds at most one queue reservation per title batch.
                $user = $queueUsers[($b * 8 + $j) % count($queueUsers)];
                if (Reservation::where('user_id', $user->id)->whereIn('status', ['Pending', 'Queued', 'Ready'])->count() >= Policy::get()['max_reservations']) {
                    continue;
                }
                $r = $this->circulation->reserve($user, Book::findOrFail($bookId));
                if ($r->book_copy_id) {
                    $this->freeAfter[$r->book_copy_id] = PHP_INT_MAX;
                }
            }
        }
        // Pending requests capture the manual verification branch without changing library policy.
        foreach (array_slice($queueUsers, 0, 12) as $i => $user) {
            $copy = $this->available($this->clock, 1, $i * 19)[0] ?? null;
            if ($copy && Reservation::where('user_id', $user->id)->whereIn('status', ['Pending', 'Queued', 'Ready'])->count() < Policy::get()['max_reservations']) {
                $r = Reservation::create(['number' => sprintf('DUMMY-RSV-P%05d', $i), 'user_id' => $user->id, 'book_id' => $copy->book_id,
                    'status' => 'Pending', 'reason' => 'Permintaan simulasi pada tahap verifikasi manual petugas']);
                Activity::log('reservation.created', $r, null, $r->reason);
            }
        }
        // Archive only our own unused titles/copies; retain normal non-archived catalog data.
        $archiveIds = BookCopy::where('inventory_code', 'like', 'DUMMY-BN-%')->where('status', 'Available')
            ->whereNotIn('book_id', Reservation::whereIn('status', ['Pending', 'Queued', 'Ready'])->select('book_id'))
            ->select('book_id')->groupBy('book_id')->havingRaw('COUNT(*) = 5')->limit(6)->pluck('book_id');
        $archivePublisher = Publisher::firstOrCreate(['name' => 'Dokumentasi Pustaka Tempo'], ['archived' => true]);
        $archiveAuthor = Author::firstOrCreate(['name' => 'Tim Dokumentasi Pustaka Tempo'], ['archived' => true]);
        $archiveCategory = Category::firstOrCreate(['name' => 'Arsip Edisi Lama'], ['archived' => true]);
        foreach ($archiveIds as $bookId) {
            $book = Book::findOrFail($bookId);
            $book->update(['archived' => true, 'publisher_id' => $archivePublisher->id]);
            $book->authors()->attach($archiveAuthor->id);
            $book->categories()->attach($archiveCategory->id);
            Activity::log('book.saved', $book, null, 'Edisi lama dipindahkan ke arsip koleksi');
            foreach ($book->copies as $copy) {
                Activity::copy($copy, ['status' => 'Archived'], 'Arsip koleksi simulasi');
                $this->freeAfter[$copy->id] = PHP_INT_MAX;
            }
        }
        $this->incidents($users);
    }

    private function incidents(array $users): void
    {
        for ($i = 0; $i < config('dummy.incidents', 150); $i++) {
            $copy = $this->available($this->clock, 1, $i * 29 + 17)[0] ?? null;
            if (! $copy) {
                break;
            }
            $type = ['Damaged', 'Lost', 'Maintenance'][$i % 3];
            $resolved = $i % 4 === 3;
            $user = $users[$i % count($users)];
            $description = match ($type) {
                'Damaged' => 'Sampul terlepas dan beberapa halaman sobek saat pemeriksaan koleksi.', 'Lost' => 'Eksemplar dilaporkan hilang setelah penelusuran rak dan konfirmasi anggota.', default => 'Penjilidan ulang dan pembersihan koleksi dijadwalkan oleh petugas.'
            };
            $incident = BookIncident::create(['book_copy_id' => $copy->id, 'user_id' => $type === 'Maintenance' ? null : $user->id,
                'actor_id' => Auth::id(), 'type' => $type, 'description' => $description, 'occurred_at' => Policy::today()->toDateString(),
                'status' => $resolved ? 'Resolved' : 'Open', 'resolution' => $resolved ? ($type === 'Lost' ? 'Eksemplar ditemukan kembali, diperiksa, dan dikembalikan ke rak.' : 'Perbaikan selesai, kondisi buku layak dipinjam kembali.') : null]);
            Activity::copy($copy, ['status' => $resolved ? 'Available' : $type, 'condition' => $resolved ? 'Baik' : $type], $description);
            Activity::log('incident.saved', $incident, null, $description);
            if (! $resolved) {
                $this->freeAfter[$copy->id] = PHP_INT_MAX;
            }
            if ($type !== 'Maintenance' && ! $resolved) {
                $fine = $this->circulation->fine($user->id, null, $type, $type === 'Lost' ? $copy->price : max(5000, Policy::get()['damage_fee']), $description);
                $this->settle($fine, ['Unpaid', 'Partially Paid', 'Paid', 'Waived'][$i % 4], $i);
            }
        }
    }

    private function inbox(): void
    {
        $users = array_merge($this->staff, User::whereIn('email', ['admin@booknest.local', 'petugas@booknest.local', 'anggota@booknest.local', 'sari@booknest.local'])->get()->all());
        foreach ($users as $user) {
            for ($i = 0; $i < 26; $i++) {
                $time = $this->clock->copy()->subHours($i * 7);
                AppNotification::create(['user_id' => $user->id,
                    'title' => ['Ringkasan aktivitas perpustakaan', 'Pembaruan koleksi bacaan', 'Informasi layanan perpustakaan'][$i % 3],
                    'message' => ['Aktivitas sirkulasi, reservasi, dan pengembalian telah tersimpan. Periksa dashboard untuk rincian terbaru.', 'Koleksi lintas kategori tersedia di katalog. Gunakan pencarian dan filter untuk menemukan bacaan.', 'Layanan peminjaman, perpanjangan, dan pembayaran denda dapat diakses melalui menu akun.'][$i % 3],
                    'event_key' => self::VERSION.'-inbox-'.$user->id.'-'.$i, 'created_at' => $time, 'updated_at' => $time,
                    'read_at' => $i % 3 === 0 ? null : $time->copy()->addMinutes(15)]);
            }
        }
    }
}
