<?php

namespace Database\Seeders;

use App\Http\Controllers\AdminController;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Publisher;
use App\Models\Role;
use App\Models\User;
use App\Services\Activity;
use App\Services\Policy;
use Illuminate\Database\Seeder;

class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::firstOrCreate(['name' => 'Admin'], ['permissions' => AdminController::PERMISSIONS]);
        $staff = Role::firstOrCreate(['name' => 'Librarian'], ['permissions' => array_values(array_diff(AdminController::PERMISSIONS, ['fines.waive', 'settings.manage', 'users.manage', 'roles.manage', 'audit.view']))]);
        $member = Role::firstOrCreate(['name' => 'Member'], ['permissions' => []]);
        LibrarySetting::firstOrCreate(['id' => 1], ['data' => Policy::DEFAULTS]);
        $password = config('app.demo_password');
        if (! $password) {
            $this->command?->warn('DEMO_PASSWORD belum diisi. Akun demo tidak dibuat.');

            return;
        }
        foreach ([['admin@booknest.local', 'Nadia Putri', $admin], ['petugas@booknest.local', 'Bima Pratama', $staff], ['anggota@booknest.local', 'Dimas Aditya', $member], ['sari@booknest.local', 'Sari Wulandari', $member]] as $i => [$email,$name,$role]) {
            User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => $password, 'role_id' => $role->id, 'status' => 'Active', 'member_number' => $role->name === 'Member' ? 'MBR-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT) : null, 'phone' => '081234567890', 'address' => 'Jakarta, Indonesia']);
        }
        $samples = [
            ['Laut Bercerita', 'Leila S. Chudori', 'Sastra', 'Kepustakaan Populer Gramedia', 2017, 379, '#244f61', 'Kisah tentang persahabatan, keluarga, dan keberanian menjaga ingatan di tengah perubahan zaman.'],
            ['Filosofi Teras', 'Henry Manampiring', 'Pengembangan Diri', 'Kompas', 2018, 346, '#bd654b', 'Mengenal filsafat Stoa dan menghubungkannya dengan tantangan kehidupan sehari-hari.'],
            ['Atomic Habits', 'James Clear', 'Pengembangan Diri', 'Gramedia Pustaka Utama', 2019, 352, '#c6ac82', 'Mengeksplorasi bagaimana kebiasaan kecil dapat membentuk perubahan yang berarti.'],
            ['Bumi Manusia', 'Pramoedya Ananta Toer', 'Sastra', 'Lentera Dipantara', 1980, 535, '#775346', 'Perjalanan seorang pemuda menemukan pemikiran, cinta, dan identitasnya di masa kolonial.'],
            ['Sapiens', 'Yuval Noah Harari', 'Sejarah', 'Kepustakaan Populer Gramedia', 2017, 528, '#a24d3b', 'Penelusuran sejarah manusia melalui perubahan budaya, pengetahuan, dan masyarakat.'],
            ['Hujan', 'Tere Liye', 'Fiksi', 'Gramedia Pustaka Utama', 2016, 320, '#496f71', 'Cerita tentang kenangan, pertemuan, dan pilihan yang membentuk perjalanan seseorang.'],
            ['The Psychology of Money', 'Morgan Housel', 'Bisnis & Ekonomi', 'Baca', 2021, 268, '#3d5b42', 'Membaca hubungan antara perilaku manusia, keputusan keuangan, dan pengalaman pribadi.'],
            ['Laskar Pelangi', 'Andrea Hirata', 'Sastra', 'Bentang Pustaka', 2005, 529, '#ba8d37', 'Semangat belajar dan persahabatan anak-anak Belitung dalam menghadapi keterbatasan.'],
            ['Dunia Sophie', 'Jostein Gaarder', 'Filsafat', 'Mizan', 2018, 800, '#62618a', 'Petualangan seorang remaja mengenal pertanyaan besar dalam sejarah filsafat.'],
            ['Pulang', 'Leila S. Chudori', 'Sastra', 'Kepustakaan Populer Gramedia', 2012, 552, '#813f43', 'Kisah keluarga yang berhadapan dengan jarak, sejarah, dan pencarian makna rumah.'],
            ['Negeri 5 Menara', 'Ahmad Fuadi', 'Fiksi', 'Gramedia Pustaka Utama', 2009, 423, '#a38754', 'Enam sahabat merawat mimpi dan keyakinan melalui kehidupan di pesantren.'],
            ['Berani Tidak Disukai', 'Ichiro Kishimi', 'Pengembangan Diri', 'Gramedia Pustaka Utama', 2019, 323, '#d19c39', 'Dialog tentang kebebasan pribadi, relasi sosial, dan keberanian mengambil keputusan.'],
            ['Cantik Itu Luka', 'Eka Kurniawan', 'Sastra', 'Gramedia Pustaka Utama', 2002, 505, '#924f55', 'Roman lintas generasi yang memadukan sejarah keluarga dengan realisme magis.'],
            ['A Brief History of Time', 'Stephen Hawking', 'Sains', 'Bantam', 1988, 256, '#293d64', 'Pengantar populer tentang waktu, ruang, dan pertanyaan mendasar mengenai alam semesta.'],
            ['Clean Code', 'Robert C. Martin', 'Teknologi', 'Prentice Hall', 2008, 464, '#354e63', 'Prinsip dan praktik menulis kode yang jelas, mudah dirawat, dan mudah dipahami.'],
            ['Design of Everyday Things', 'Don Norman', 'Desain', 'Basic Books', 2013, 368, '#b47139', 'Menelusuri hubungan antara desain, perilaku, dan pengalaman menggunakan benda sehari-hari.'],
        ];
        foreach ($samples as $n => [$title,$author,$category,$publisher,$year,$pages,$color,$synopsis]) {
            $a = Author::firstOrCreate(['name' => $author]);
            $c = Category::firstOrCreate(['name' => $category]);
            $p = Publisher::firstOrCreate(['name' => $publisher]);
            $b = Book::firstOrCreate(['title' => $title], ['synopsis' => $synopsis, 'publisher_id' => $p->id, 'year' => $year, 'pages' => $pages, 'cover_color' => $color, 'language' => 'Indonesia']);
            $b->authors()->syncWithoutDetaching([$a->id]);
            $b->categories()->syncWithoutDetaching([$c->id]);
            for ($j = 1; $j <= 3; $j++) {
                $copy = BookCopy::firstOrCreate(['inventory_code' => 'BN-'.str_pad((string) ($n + 1), 3, '0', STR_PAD_LEFT).'-'.$j], ['book_id' => $b->id, 'shelf' => chr(65 + intdiv($n, 4)).'-'.str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT), 'condition' => 'Baik', 'acquired_at' => now()->subDays(20)->toDateString(), 'source' => 'Koleksi awal', 'price' => 100000]);
                if ($copy->wasRecentlyCreated) {
                    Activity::copy($copy, [], 'Koleksi awal perpustakaan');
                }
            }
        }
        if (! Loan::exists()) {
            $u = User::where('email', 'anggota@booknest.local')->first();
            $l = Loan::create(['number' => 'PJM-DEMO-0001', 'user_id' => $u->id, 'actor_id' => User::where('email', 'petugas@booknest.local')->value('id'), 'status' => 'Active', 'policy' => Policy::get()]);
            foreach (BookCopy::whereIn('inventory_code', ['BN-001-1', 'BN-003-1'])->get() as $c) {
                LoanItem::create(['loan_id' => $l->id, 'book_copy_id' => $c->id, 'active_copy_id' => $c->id, 'borrowed_at' => now()->subDays(10), 'due_date' => now()->addDays(4)->toDateString()]);
                Activity::copy($c, ['status' => 'Borrowed'], 'Peminjaman contoh '.$l->number);
            }
            Activity::log('loan.seeded', $l);
            Activity::notify($u->id,'Selamat datang di BookNest','Jelajahi koleksi, kelola pinjaman, dan temukan bacaan berikutnya.');
        }
    }
}
