# SIMBAH KESRA

**Sistem Informasi dan Manajemen Hibah — Bagian Kesejahteraan Rakyat Kabupaten Kediri**

Aplikasi berbasis **Laravel 13**, **Bootstrap 5.3**, dan **MySQL** untuk pengelolaan data hibah pada Bagian Kesejahteraan Rakyat Kabupaten Kediri. Saat ini tersedia autentikasi administrator, dasbor hibah, dan halaman data proposal dengan data ilustrasi.

## Kebutuhan

- PHP 8.3+ dengan ekstensi `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`, `tokenizer`, `xml`, `ctype`
- Composer 2
- MySQL 8
- Koneksi internet untuk memuat Bootstrap dan ikon dari CDN

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database pada `.env`, lalu buat database:

```sql
CREATE DATABASE simbah_kesra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Jalankan migrasi dan seeder:

```bash
php artisan migrate --seed
```

Jalankan server pengembangan:

```bash
php artisan serve
```

Buka `http://localhost:8000`.

## Kredensial awal

| Field | Nilai |
| --- | --- |
| Username | `admin@kesra` |
| Password | `hibah@kesra86` |

Nilai tersebut dapat diubah melalui variabel `ADMIN_NAME`, `ADMIN_USERNAME`, dan `ADMIN_PASSWORD` di `.env`, kemudian jalankan ulang `php artisan db:seed --class=AdminSeeder`. Seeder bersifat idempoten (menggunakan `updateOrCreate`).

## Keamanan kredensial

- **Username** disimpan terenkripsi menggunakan cast `encrypted` Laravel (AES-256-CBC dengan `APP_KEY`).
- **Username hash** (`username_hash`) berisi HMAC-SHA256 dari username dan berfungsi sebagai *blind index*, sehingga pencarian saat login tetap cepat tanpa menyimpan username plaintext. Kolom ini diberi indeks unik.
- **Password** disimpan sebagai hash bcrypt (`Hash::make`, 12 rounds) dan tidak dapat didekripsi.
- Login dibatasi 5 percobaan per menit per kombinasi username + alamat IP.
- Pesan kesalahan dibuat generik agar tidak membocorkan akun mana yang valid.
- Sesi diperbarui (`regenerate`) setelah login dan dihapus saat logout.

> **Penting:** karena username terenkripsi bergantung pada `APP_KEY`, jangan mengganti `APP_KEY` setelah data dibuat. Jika terpaksa berganti, jalankan ulang `php artisan db:seed --class=AdminSeeder` (atau migrasi ulang) agar username dapat dibaca kembali.

## Navigasi

Navbar utama bersifat *sticky*, responsif, dan dapat diakses dengan keyboard:

- **Dasbor** — dasbor hibah, halaman awal setelah login.
- **Data Proposal** — daftar proposal hibah yang masuk beserta progres verifikasinya.

Menu aktif ditandai dengan `aria-current="page"`, tersedia tombol hamburger pada layar kecil, serta *skip link* "Langsung ke konten" untuk pengguna keyboard.

## Dasbor hibah

Setelah login, dasbor menampilkan:

- ringkasan penerima terdaftar, jumlah penyaluran, total dana, dan calon penerima;
- grafik tren dana hibah 2021 sampai tahun berjalan serta komposisi kategori (Chart.js);
- tabel penerima per tahun melalui tab 2021–2026 (`?tahun=2024`);
- daftar calon penerima dua tahun mendatang beserta status usulan.

Data pada dasbor masih berupa **placeholder/ilustrasi** dari `app/Support/HibahPlaceholder.php`. Setelah fitur pengelolaan hibah tersedia, ganti pemanggilan di `DashboardController` dengan query database; struktur baris dibuat menyerupai entitas final agar tampilan tidak perlu diubah.

## Data proposal

Halaman **Data Proposal** (`/proposal`) menampilkan proposal hibah yang masuk dengan kolom:

- nama lembaga dan jenisnya;
- nomor SKT/IJOP;
- alamat;
- ketua lembaga;
- nilai RAB;
- peruntukan;
- progres verifikasi berupa badge dan *progress bar* (Berkas Masuk, Verifikasi, Survey Lokasi, Disetujui).

Pada layar kecil, tabel berubah menjadi kartu bertumpuk agar seluruh field tetap terbaca tanpa geser horizontal. Data masih berupa **placeholder/ilustrasi** dari `app/Support/ProposalPlaceholder.php`. Setiap baris dan kartu sudah memiliki `data-proposal-id` untuk menyiapkan halaman detail pada pengembangan berikutnya.

### Pencarian proposal

Kotak pencarian di atas daftar mengirim parameter `q` secara *server-side* (`/proposal?q=...`), sehingga hasil dapat di-refresh dan dibagikan lewat URL. Pencarian:

- tidak peka huruf besar/kecil dan mendukung beberapa kata (semua kata harus cocok);
- mencakup nama lembaga, jenis, nomor SKT/IJOP, alamat, ketua lembaga, peruntukan, dan progres;
- menampilkan jumlah hasil (`x dari 12 proposal`) beserta total RAB hasil pencarian;
- menampilkan pesan khusus dan tautan **Reset pencarian** bila tidak ada yang cocok.

Logika pencarian berada di `ProposalPlaceholder::cari()` agar mudah diuji dan nantinya dapat diganti dengan query Eloquent.

## Struktur utama

```
app/Http/Controllers/Auth/LoginController.php
app/Http/Controllers/DashboardController.php
app/Http/Controllers/ProposalController.php
app/Http/Requests/Auth/LoginRequest.php
app/Models/User.php
app/Support/HibahPlaceholder.php
app/Support/ProposalPlaceholder.php
database/seeders/AdminSeeder.php
public/css/simbah.css
public/css/dashboard.css
public/css/proposal.css
resources/views/auth/login.blade.php
resources/views/layouts/app.blade.php
resources/views/dashboard.blade.php
resources/views/proposal/index.blade.php
tests/Feature/Auth/LoginTest.php
tests/Feature/DashboardTest.php
tests/Feature/NavigationTest.php
tests/Feature/ProposalTest.php
tests/Unit/HibahPlaceholderTest.php
tests/Unit/ProposalPlaceholderTest.php
```

## Pengujian

```bash
php artisan test
```

Pengujian menggunakan SQLite in-memory (lihat `phpunit.xml`), sehingga tidak mengganggu database MySQL.

## Catatan produksi

- Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` sesuai domain.
- Gunakan HTTPS dan aktifkan cookie sesi `secure` bila memungkinkan.
- Ganti password administrator awal sebelum aplikasi digunakan.
- Batasi akses aplikasi hanya untuk jaringan/internal instansi.
- Aset Bootstrap, Bootstrap Icons, dan Chart.js saat ini dimuat dari CDN. Untuk lingkungan tanpa internet, unduh aset tersebut ke `public/vendor/` lalu ubah tag `<link>`/`<script>` pada layout dan dasbor.
