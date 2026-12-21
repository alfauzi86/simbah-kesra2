# SIMBAH KESRA

**Sistem Informasi dan Manajemen Hibah — Bagian Kesejahteraan Rakyat Kabupaten Kediri**

Aplikasi berbasis **Laravel 13**, **Bootstrap 5.3**, dan **MySQL** untuk pengelolaan data hibah pada Bagian Kesejahteraan Rakyat Kabupaten Kediri. Saat ini tersedia autentikasi administrator, dasbor hibah, halaman data lembaga, halaman data proposal, dan formulir input proposal yang tersimpan di database.

## Kebutuhan

- PHP 8.3+ dengan ekstensi `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `zip`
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

> **Catatan migrasi data:** migrasi `2026_12_18_000000_pisahkan_lembaga_dari_proposal` memisahkan tabel `lembaga` dari `proposals`. Pada database yang sudah berisi data, baris-baris lama digabung per nama lembaga dan nomor SKT/IJOP proposal terbaru dipakai sebagai identitas lembaga; beberapa proposal kemudian dapat berbagi satu lembaga. Buat cadangan database sebelum menjalankan migrasi ini pada data produksi. Migrasi balik (`down`) hanya dapat mempertahankan satu proposal per lembaga.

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
- **Data Lembaga** — daftar lembaga pemohon hibah beserta jumlah proposalnya.
- **Input Proposal** — formulir penambahan proposal hibah baru.

Menu aktif ditandai dengan `aria-current="page"`, tersedia tombol hamburger pada layar kecil, serta *skip link* "Langsung ke konten" untuk pengguna keyboard.

## Aset lambang

Logo pada halaman login, navbar, dan favicon menggunakan **lambang resmi Kabupaten Kediri** yang bersumber dari portal Pemerintah Kabupaten Kediri (`kedirikab.go.id`). Berkas disimpan lokal di `public/images/` agar tampilan tidak bergantung pada situs eksternal:

- `lambang-kabupaten-kediri.png` — lambang untuk login dan navbar;
- `favicon-32x32.png` dan `favicon-16x16.png` — favicon aplikasi.

Lambang pemerintah daerah tersebut berstatus domain publik menurut UU No. 28 Tahun 2014 tentang Hak Cipta.

## Dasbor hibah

Setelah login, dasbor menampilkan:

- ringkasan penerima terdaftar, jumlah penyaluran, total dana, dan calon penerima (total usulan dua tahun rencana);
- grafik tren dana hibah 2021 sampai tahun berjalan (Chart.js);
- rencana dua tahun ke depan: jumlah proposal dan total RAB per tahun dalam diagram donat;
- progres penyaluran dana per tahun: nominal tersalurkan (proposal berstatus Realisasi) vs proses pencairan;
- komposisi dana per jenis lembaga (diagram donat) dan sebaran alokasi per kecamatan;
- filter tahun anggaran 2021–2026 di header (`?tahun=2024`, default tahun berjalan) yang berlaku untuk panel analitik.

Data pada dasbor dihitung dari tabel `proposals` yang terhubung ke `lembaga` (halaman **Data Proposal**) melalui `app/Support/RingkasanProposal.php`. Proposal tahun 2021 sampai tahun berjalan dihitung sebagai penyaluran, sedangkan proposal dua tahun mendatang dihitung sebagai calon penerima. Jumlah penerima terdaftar dihitung dari lembaga unik berdasarkan `nomor_skt_ijop`.

## Data lembaga

Halaman **Data Lembaga** (`/lembaga`) menampilkan lembaga pemohon hibah dari tabel `lembaga` dengan:

- ringkasan total lembaga, total proposal, dan total RAB proposal;
- tabel berisi nomor SKT/IJOP, nama lembaga, jenis, ketua, nomor HP, alamat (jalan, desa, kecamatan), nomor rekening Bank Jatim, dan jumlah proposal milik lembaga, dengan tombol **Detail** di bawah nama lembaga;
- kartu bertumpuk pada layar kecil agar seluruh data tetap terbaca, lengkap dengan tombol **Detail Lembaga**;
- pencarian *server-side* (`?q=...`) yang tidak peka huruf besar/kecil dan mendukung beberapa kata pada field lembaga (`nomor_skt_ijop`, `nama_lembaga`, `jenis`, `ketua`, `nomor_hp`, `alamat`, `desa`, `kecamatan`, `nomor_rekening_bank_jatim`) melalui scope `Lembaga::cari()`.

Halaman ini hanya menampilkan data yang tersimpan; lembaga baru didaftarkan melalui formulir input proposal atau impor massal. Pengelolaan route berada di `app/Http/Controllers/LembagaController.php`.

### Detail lembaga

Halaman detail (`/lembaga/{slug}`) dapat dibuka melalui tombol **Detail** pada daftar lembaga. Karena `nomor_skt_ijop` dapat mengandung tanda `/`, setiap lembaga memiliki kolom `slug` unik yang dibuat otomatis dari nomor SKT/IJOP (migrasi `2026_12_18_010000_tambah_slug_pada_lembaga.php` mengisi slug untuk data yang sudah ada). Halaman detail menampilkan:

- **hero** — nama lembaga, jenis, nomor SKT/IJOP, dan jumlah proposal;
- **identitas lembaga** — seluruh field lembaga termasuk kontak, alamat, dan nomor rekening Bank Jatim;
- **ringkasan proposal** — total nilai RAB, jumlah proposal, jumlah & nilai proposal berstatus Realisasi, jumlah proposal yang masih diproses, serta proposal terakhir masuk;
- **riwayat proposal** — seluruh proposal milik lembaga diurutkan dari `tanggal_masuk` terbaru, berisi nomor proposal, tanggal proposal, tanggal masuk, peruntukan, nilai RAB, dan progres;
- pada setiap baris/kartu riwayat terdapat tombol **Detail Proposal** di bawah nomor proposal yang membuka halaman detail proposal (`/proposal/{slug}`) melalui `route('proposal.show', $proposal)`.

Slug lembaga yang tidak dikenal menghasilkan respons 404.

## Data proposal

Halaman **Data Proposal** (`/proposal`) menampilkan proposal hibah yang masuk dengan kolom:

- nama lembaga;
- nomor SKT/IJOP;
- alamat lengkap (jalan, desa, kecamatan);
- ketua lembaga;
- nilai RAB;
- peruntukan;
- progres proposal berupa badge dan *progress bar* dengan tujuh tahapan: Berkas Masuk (10%), Verifikasi Berkas (25%), Survey Lokasi (40%), Diusulkan (55%), NPHD (70%), SPP (85%), dan Realisasi (100%).

Pada layar kecil, tabel berubah menjadi kartu bertumpuk agar seluruh field tetap terbaca tanpa geser horizontal. Setiap proposal memiliki tautan **Lihat detail** di bawah nama lembaga.

Halaman detail (`/proposal/{slug}`) menampilkan rincian yang dikelompokkan agar mudah dibaca:

- **ringkasan** — nama lembaga, jenis, nomor proposal, dan status progres;
- **ringkasan permohonan** — nilai RAB, peruntukan, nama pengirim, dan nama penerima;
- **progres proposal** — *progress bar* dan stepper tujuh tahap dari Berkas Masuk hingga Realisasi;
- **identitas proposal** — nomor proposal, tanggal proposal, tanggal masuk, dan pemberi rekomendasi;
- **lembaga & kontak** — nomor SKT/IJOP, jenis lembaga, ketua lembaga, nomor HP, alamat, desa, kecamatan, dan nomor rekening Bank Jatim.

Data proposal tersimpan di tabel `proposals` dan dibaca melalui model `App\Models\Proposal`. Identitas lembaga disimpan terpisah di tabel `lembaga` dengan `nomor_skt_ijop` sebagai primary key; satu lembaga dapat memiliki banyak proposal. Setiap baris dan kartu memiliki `data-proposal-id` berisi ID numerik proposal. Proposal yang tidak dikenal akan menghasilkan respons 404.

### Input proposal

Halaman **Input Proposal** (`/proposal/create`) dapat dibuka dari menu navbar atau tombol pada halaman Data Proposal. Formulir dikelompokkan menjadi tiga bagian:

- **identitas lembaga** — nomor SKT/IJOP, nama lembaga, jenis lembaga, ketua lembaga, nomor HP (opsional), alamat, kecamatan, desa, dan nomor rekening Bank Jatim (opsional);
- **identitas proposal** — nomor proposal, tanggal proposal, tanggal masuk, dan rekomendasi;
- **permohonan hibah** — nilai RAB, peruntukan, pengirim, dan penerima.

Ketentuan penting:

- `nomor_skt_ijop` menjadi **primary key** tabel `lembaga`, wajib diisi, dan menjadi identitas lembaga. Jika nomor tersebut sudah terdaftar, data lembaga otomatis terisi dan dikunci pada formulir, lalu admin cukup melengkapi data proposal. Perubahan field lembaga dari klien untuk SKT yang sudah terdaftar diabaikan oleh server.
- Jika nomor SKT/IJOP belum terdaftar, lembaga baru didaftarkan otomatis dalam transaksi yang sama saat proposal disimpan.
- Satu lembaga dapat memiliki banyak proposal. `nomor_proposal` bersifat unik, sedangkan beberapa proposal boleh memakai `nomor_skt_ijop` yang sama.
- Nomor SKT/IJOP dapat mengandung tanda `/`, sehingga URL detail proposal memakai kolom `slug`. Untuk data baru slug dibuat dari `nomor_proposal`, sedangkan data lama mempertahankan slug yang sudah ada.
- Nomor HP dan nomor rekening Bank Jatim boleh dikosongkan.
- Nilai RAB diformat otomatis dengan pemisah ribuan.

Daftar kecamatan Kabupaten Kediri diambil dari API wilayah Indonesia (`emsifa.com`, kode wilayah `3506`) dan disimpan dalam cache. Saat kecamatan dipilih, daftar desa dimuat melalui endpoint `/wilayah/desa/{kode}`. Field desa memakai combobox: daftar desa dapat dibuka dan difilter dengan mengetik, sekaligus tetap menerima nama desa bebas di luar daftar API.

### Input massal proposal

Tombol **Input Massal** di header halaman Input Proposal membuka dialog untuk mengunggah banyak proposal sekaligus dari berkas **`.xlsx`** atau **`.csv`** (maksimal 5 MB dan 1.000 baris data).

- **Tahun Proposal** wajib dipilih (2021 sampai tahun berjalan). Tahun terpilih menggantikan tahun pada `tanggal_proposal` dan `tanggal_masuk`, sedangkan bulan dan hari dipertahankan dari berkas, sehingga semua data masuk ke kelompok tahun yang dipilih.
- Kolom berkas sama dengan formulir input tunggal. Header dapat berupa label kolom (misalnya `Nomor SKT/IJOP`) atau nama field database (`nomor_skt_ijop`), tidak peka huruf besar/kecil, dan urutan kolom bebas. CSV mendukung pemisah `,`, `;`, atau tab serta UTF-8 BOM.
- Tanggal menerima format `YYYY-MM-DD`, `DD/MM/YYYY`, `DD-MM-YYYY`, atau serial tanggal Excel. `Nilai RAB` menerima angka maupun teks seperti `Rp 25.000.000`.
- Tersedia tautan **Template XLSX** dan **Template CSV** (berisi baris header) pada dialog impor.
- Normalisasi mengikuti formulir: nomor SKT/IJOP huruf besar, nomor HP `62…` menjadi `08…`, nomor rekening hanya angka, dan teks di-*trim*.
- Lembaga baru didaftarkan otomatis dari kolom lembaga pada baris impor. Kolom lembaga hanya diwajibkan bila `nomor_skt_ijop` belum terdaftar; untuk SKT/IJOP yang sudah terdaftar, data lembaga yang dikirim harus konsisten dengan data terdaftar.
- Beberapa baris dalam satu berkas boleh memakai `nomor_skt_ijop` yang sama selama data lembaga konsisten. Data lembaga yang berbeda untuk SKT yang sama dan `nomor_proposal` duplikat (di dalam berkas maupun database) ditolak.
- Validasi setiap baris memakai aturan yang sama dengan formulir input tunggal dan impor bersifat **all-or-nothing**: bila ada satu kesalahan, tidak ada lembaga maupun proposal yang disimpan dan daftar kesalahan per baris/kolom ditampilkan pada dialog. Jika berhasil, seluruh proposal disimpan dengan progres **Berkas Masuk** dan pengguna diarahkan ke halaman Data Proposal dengan pesan jumlah proposal yang diimpor.

Aturan bersama berada di `app/Support/AturanProposal.php`, pembacaan/penulisan berkas di `app/Services/ProposalImportService.php`, dan route `POST /proposal/import` serta `GET /proposal/import/template/{format}` dilindungi middleware `auth`.

### Pencarian proposal

Kotak pencarian di atas daftar mengirim parameter `q` secara *server-side* (`/proposal?q=...`), sehingga hasil dapat di-refresh dan dibagikan lewat URL. Pencarian:

- tidak peka huruf besar/kecil dan mendukung beberapa kata (semua kata harus cocok);
- mencakup field lembaga (`nama_lembaga`, `jenis`, `alamat`, `desa`, `kecamatan`, `ketua`, `nomor_hp`) dan field proposal (`nomor_proposal`, `nomor_skt_ijop`, `rekomendasi`, `peruntukan`, `pengirim`, `penerima`, `progres`);
- menampilkan jumlah hasil (`x dari 26 proposal`) beserta total RAB hasil pencarian;
- menampilkan pesan khusus dan tautan **Reset pencarian** bila tidak ada yang cocok.

Logika pencarian berada pada scope `Proposal::cari()` dan dijalankan sebagai query database.

## Struktur utama

```
app/Exceptions/ProposalImportException.php
app/Http/Controllers/Auth/LoginController.php
app/Http/Controllers/DashboardController.php
app/Http/Controllers/LembagaController.php
app/Http/Controllers/ProposalController.php
app/Http/Controllers/ProposalImportController.php
app/Http/Controllers/WilayahController.php
app/Http/Requests/Auth/LoginRequest.php
app/Http/Requests/ImportProposalRequest.php
app/Http/Requests/StoreProposalRequest.php
app/Models/Lembaga.php
app/Models/Proposal.php
app/Models/User.php
app/Services/ProposalImportService.php
app/Services/WilayahKediriService.php
app/Support/AturanProposal.php
app/Support/ProposalKelompok.php
app/Support/ProposalPlaceholder.php
app/Support/RingkasanProposal.php
database/migrations/2026_12_14_000000_create_proposals_table.php
database/migrations/2026_12_17_000000_perbarui_tahapan_progres_proposal.php
database/migrations/2026_12_18_000000_pisahkan_lembaga_dari_proposal.php
database/migrations/2026_12_18_010000_tambah_slug_pada_lembaga.php
database/seeders/AdminSeeder.php
database/seeders/ProposalSeeder.php
public/css/simbah.css
public/css/dashboard.css
public/css/lembaga.css
public/css/proposal.css
public/css/proposal-form.css
public/images/lambang-kabupaten-kediri.png
public/images/favicon-32x32.png
public/images/favicon-16x16.png
resources/views/auth/login.blade.php
resources/views/layouts/app.blade.php
resources/views/dashboard.blade.php
resources/views/lembaga/index.blade.php
resources/views/lembaga/show.blade.php
resources/views/proposal/create.blade.php
resources/views/proposal/index.blade.php
resources/views/proposal/show.blade.php
tests/Feature/Auth/LoginTest.php
tests/Feature/DashboardTest.php
tests/Feature/LembagaTest.php
tests/Feature/NavigationTest.php
tests/Feature/ProposalImportTest.php
tests/Feature/ProposalTest.php
tests/Feature/WilayahTest.php
tests/Unit/ProposalKelompokTest.php
tests/Unit/ProposalPlaceholderTest.php
tests/Unit/RingkasanProposalTest.php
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
