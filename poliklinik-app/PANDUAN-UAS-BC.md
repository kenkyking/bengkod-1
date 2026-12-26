# Panduan demo Poliklinik untuk bagian B dan C

## Menjalankan di komputer ini

GD dan ZIP sudah aktif di PHP XAMPP pada komputer ini. Dari folder poliklinik-app, jalankan `php artisan serve`. Untuk penggunaan biasa, buka http://127.0.0.1:8000/login. Jika server lama masih aktif, hentikan dulu dengan Ctrl+C.

Aplikasi utama memakai database yang diatur di .env. Membuka halaman dapat menyimpan sesi dan ganti password akan memperbarui tabel users. Gunakan lingkungan terpisah dengan data fiktif jika database asli harus tetap sama.

Pada instalasi baru, aktifkan GD dan ZIP sebelum `composer install`, siapkan .env dan database seperti proyek awal, lalu jalankan `npm ci` dan `npm run build`. Tidak ada migrasi baru untuk B dan C.

## B. Ekspor data dari halaman admin

1. Login sebagai admin. Di Data Dokter, klik Export Excel dan Export PDF. Cocokkan jumlah baris dan nama poli dengan daftar. Ulangi untuk pasien dan obat. Gunakan akun dan data contoh saat presentasi agar KTP serta kontak pribadi tidak terlihat.
2. Tunjukkan `resources/views/admin/{dokter,pasien,obat}/index.blade.php`. Ketiganya memakai komponen `resources/views/components/export-buttons.blade.php`. Setiap tautan mengirim jenis data dan format ke route bernama `admin.export`.
3. Buka `routes/web.php`. GET /admin/export/{data}/{format} dibatasi oleh auth dan role:admin. Jenis data hanya dokter, pasien, atau obat. Format hanya excel atau pdf. Pengguna yang belum login diarahkan ke login, sedangkan dokter dan pasien mendapat 403 meskipun menyalin URL.
4. Di `app/Http/Controllers/Admin/ExportController.php`, metode __invoke menyusun judul kolom dan baris untuk kedua format. Daftar diurutkan berdasarkan nama. Hanya kolom yang diperlukan masuk ke laporan.

| Data | Sumber | Isi laporan |
| --- | --- | --- |
| Dokter | users dengan role dokter, relasi User::poli() melalui id_poli ke poli.id | Nama, email, KTP, HP, alamat, poli |
| Pasien | users dengan role pasien | Nama, email, KTP, HP, alamat |
| Obat | tabel obat | Nama obat, kemasan, stok, harga dalam rupiah |

`with('poli')` mengambil poli untuk semua dokter sekaligus. Dokter tanpa poli ditandai “Belum Dipilih”. Ekspor membaca stok terkini tanpa mengubah stok atau resep.

- **Excel** menggunakan maatwebsite/excel melalui `app/Exports/DataExport.php`. headings() menghasilkan judul dan collection() mengirim baris. bindValue() menjaga nomor sebagai teks dan mencegah input seperti =1+1 dijalankan sebagai rumus. Stok dan harga bertipe angka. WithStrictNullComparison menjaga stok 0 tetap terlihat.
- **PDF** menggunakan barryvdh/laravel-dompdf untuk merender `resources/views/admin/export.blade.php`. Laporan dokter dan pasien memakai A4 mendatar agar kolom alamat muat. Laporan obat memakai A4 tegak. Data kosong menampilkan pesan di tabel.

## C. Ganti password untuk ketiga role

1. Buka Profile di sidebar. Menu dipilih menurut role akun aktif agar tautan dashboard dan menu tiap role tetap muncul di /profile. Header memakai kolom nama milik model User.
2. GET /profile menampilkan `resources/views/profile.blade.php`. Form menyertakan token CSRF dan mengirim PUT /profile/password. Kedua route memerlukan login. Tidak ada ID pengguna yang perlu dikirim.
3. `app/Http/Controllers/ProfileController.php` memeriksa password lama dengan current_password. Password baru wajib minimal 6 karakter sesuai registrasi dan harus berbeda dari yang lama. Aturan same:password diletakkan di password_confirmation agar kesalahan muncul di bawah konfirmasi.
4. Jika validasi gagal, Laravel kembali ke form. Blade menampilkan pesan melalui @error pada kolom terkait. Jika lolos, hanya password milik request->user() yang diperbarui. Cast hashed di `app/Models/User.php` mengubah password menjadi hash sebelum disimpan. Layout menampilkan pesan sukses dari session.

### Urutan pengujian saat presentasi

- Coba password lama yang salah, password baru pendek, dan konfirmasi berbeda. Tunjukkan tiga pesan di bawah input masing-masing.
- Gunakan akun contoh, masukkan data valid, lalu tunjukkan pesan sukses. Logout dan coba login dengan password lama kemudian password baru. Ulangi sebagai admin, dokter, dan pasien.
- Saat login sebagai dokter atau pasien, buka /admin/export/obat/pdf untuk menunjukkan penolakan akses.

### Pengujian otomatis

Dari folder aplikasi jalankan `php -d extension=gd -d extension=zip vendor/bin/phpunit` jika GD dan ZIP belum aktif. Tes fitur di `tests/Feature/ExportProfileTest.php` menggunakan SQLite di memori. Tes membaca kembali file XLSX, memeriksa nama dan penanda PDF, menguji pembatasan akses, serta memeriksa pesan validasi dan hash password. Tes bawaan di `tests/Feature/ExampleTest.php` disesuaikan dengan redirect / ke /login yang sudah ada.
