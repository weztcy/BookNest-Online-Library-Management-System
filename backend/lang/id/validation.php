<?php
return [
    'required'=>':attribute wajib diisi.', 'present'=>':attribute harus disertakan.', 'email'=>'Format :attribute tidak valid.',
    'unique'=>':attribute sudah digunakan.', 'exists'=>':attribute yang dipilih tidak ditemukan.', 'confirmed'=>'Konfirmasi :attribute tidak sama.',
    'string'=>':attribute harus berupa teks.', 'integer'=>':attribute harus berupa bilangan bulat.', 'numeric'=>':attribute harus berupa angka.',
    'boolean'=>':attribute harus bernilai benar atau salah.', 'array'=>':attribute harus berupa daftar.', 'distinct'=>':attribute tidak boleh berulang.',
    'date'=>':attribute harus berupa tanggal yang valid.', 'date_format'=>':attribute harus menggunakan format :format.',
    'after_or_equal'=>':attribute harus sama atau setelah :date.', 'before_or_equal'=>':attribute harus sama atau sebelum :date.',
    'in'=>'Pilihan :attribute tidak valid.', 'url'=>':attribute harus berupa URL HTTP atau HTTPS yang valid.', 'timezone'=>'Zona waktu tidak valid.',
    'regex'=>'Format :attribute tidak valid.',
    'min'=>['string'=>':attribute minimal :min karakter.','numeric'=>':attribute minimal :min.','array'=>':attribute minimal :min item.'],
    'max'=>['string'=>':attribute maksimal :max karakter.','numeric'=>':attribute maksimal :max.','array'=>':attribute maksimal :max item.'],
    'password'=>['letters'=>':attribute harus mengandung huruf.','numbers'=>':attribute harus mengandung angka.','mixed'=>':attribute harus mengandung huruf besar dan kecil.','symbols'=>':attribute harus mengandung simbol.'],
    'attributes'=>['name'=>'Nama','email'=>'Email','password'=>'Kata sandi','phone'=>'Nomor telepon','address'=>'Alamat','title'=>'Judul','isbn'=>'ISBN','reason'=>'Alasan','status'=>'Status','codes'=>'Kode inventaris','copy_ids'=>'Eksemplar','user_id'=>'Anggota','amount'=>'Nominal','from'=>'Tanggal mulai','to'=>'Tanggal akhir','book_id'=>'Buku','synopsis'=>'Sinopsis','pages'=>'Jumlah halaman','year'=>'Tahun terbit'],
];
