# Toko Sembako A1 — Sistem Informasi Manajemen Inventaris

Aplikasi inventaris berbasis web untuk **Toko Sembako A1**, sebuah toko kelontong di kota Malang. Sistem ini menggantikan buku stok kertas: mencatat alur barang masuk, barang keluar, dan penyesuaian stock opname, menjaga akurasi jumlah stok fisik, menandai produk yang menipis, serta menyediakan katalog daring publik agar pelanggan dapat mengecek ketersediaan stok sebelum berbelanja.

Hanya untuk inventaris. **Tidak melayani transaksi penjualan/kasir, pembayaran, faktur, maupun laporan keuangan** — fitur-fitur tersebut secara tegas berada di luar cakupan proyek (*non-goals*).

- Lingkup spesifikasi produk: [`PRD.md`](PRD.md)
- Panduan komponen dan konvensi UI/UX: [`DESIGN.md`](DESIGN.md)

| | |
|---|---|
| Jenis Proyek | PBL (Project Based Learning), Politeknik Negeri Malang, TI-2E |
| Mitra | Toko Sembako A1 |
| Waktu Pelaksanaan | 16 minggu |

**Tim Pengembang**

| Nama | Peran |
|---|---|
| Raja Moreno | Project Manager |
| Akhmad Sultan Zaky | Back-End Developer |
| Tegar Putra Pratama | Front-End Developer |
| Satria Rizky Ramadhan | UI/UX Designer |

Mata kuliah terintegrasi: Manajemen Proyek, Desain dan Pemrograman Web, Basis Data Lanjut, Sistem Informasi Manajemen.

---

## Status Proyek

Basis data PostgreSQL menopang seluruh modul: login, lapisan baca halaman (produk, kategori, pemasok, pengguna, mutasi), otorisasi per peran, **pencatatan transaksi barang masuk/keluar** (stok + `mutasi_stok` dalam satu transaksi DB, nomor `BM-/BK-` otomatis), **pelacakan batch kedaluwarsa FEFO** (`tanggal_expired` + `sisa_batch` per batch masuk, pengurangan otomatis *First Expired First Out*, panel peringatan di Dasbor dan indikator di Stock Opname), **halaman Cek Harga** untuk penjaga, **CRUD produk** (kode `PRD-###` otomatis, foto *smart resize*/WebP, ekspor CSV), **Stock Opname** (lembar hitung fisik, penyesuaian `SO-####`, riwayat), **modul Pemasok**, **modul Pengguna**, **Laporan Persediaan** (filter, rekap, unduh CSV, cetak), serta **Dasbor pemilik** (kartu harian, nilai persediaan, kerugian, tren 7 hari, terlaris, aktivitas terbaru, perlu restok, perlu perhatian kedaluwarsa). Daftar utama memakai **pagination SQL** `LIMIT/OFFSET` + pencarian `ILIKE` dengan *escape wildcard* (`pola_cari()`) + **AJAX partial swap**; formulir transaksi menyimpan **draft multi-item** di `sessionStorage`. Sesi PHP dan rate limit login disimpan di PostgreSQL (`app_sessions`, `login_attempts`) agar berjalan *stateless* di Vercel/Supabase. Yang belum: kop/ringkasan pada tata letak cetak, audit sesi opname tanpa selisih, dan pemolesan aksesibilitas.

| Bagian | Kondisi |
|---|---|
| Desain sistem (`assets/css/style.css`) | ✅ Lengkap — token visual, tata letak, seluruh komponen, aturan `@media print` untuk laporan |
| Katalog publik (`index.php`) | ✅ Antarmuka berfungsi — data dari PostgreSQL; pencarian, filter kategori, pengurutan ketersediaan, paginasi 8 kartu/halaman, *infinite scroll* + tombol "Muat lebih banyak" |
| Alur Login & Autentikasi | ✅ Terverifikasi menyeluruh dengan PostgreSQL (`auth/proses_login.php`, `includes/session.php`) |
| Data Produk (`admin/produk.php`) | ✅ Tabel, cari, filter DB, paginasi SQL 5 baris via `halaman_produk()`, ekspor CSV; ubah/hapus berfungsi (hapus ditolak bila ada riwayat mutasi) |
| Kategori (`admin/kategori.php`) | ✅ Daftar + jumlah produk dari DB, cari, paginasi SQL 5 baris via `halaman_kategori()`; tambah/ubah/hapus tersimpan (hapus ditolak bila masih dipakai produk) |
| Tambah/Ubah Produk (`admin/produk_tambah.php`) | ✅ Simpan & perbarui DB — kode `PRD-###` otomatis, kategori dinamis dari DB, foto JPG/PNG/WEBP ≤2 MB dengan *smart resize* (maks 1000px, kualitas 85%, WebP) |
| Barang Masuk / Keluar | ✅ Tersimpan ke DB + paginasi SQL 5 baris + draft `sessionStorage`; satu transaksi per formulir, stok diperbarui, `mutasi_stok` tercatat, nomor `BM-/BK-` dari *sequence* PostgreSQL. Barang masuk menerima tanggal kedaluwarsa per baris (batch berbeda tanggal = baris mutasi terpisah); barang keluar dan opname minus memotong `sisa_batch` secara FEFO. Ringkasan produk/unit di halaman Barang Masuk (IN-4) belum dirender |
| Dasbor (`admin/index.php`) | ✅ Kartu masuk/keluar hari ini + pembanding kemarin, nilai persediaan, kerugian bulan ini, tren 7 hari, terlaris, aktivitas terbaru, panel perlu restok, dan panel "Perlu perhatian kedaluwarsa" (badge Expired/Hampir Expired + sisa unit batch); diagram donat & indikator sesi jaga belum |
| Stock Opname (`admin/stock_opname.php`) | ✅ Lembar hitung fisik, ringkasan status, paginasi SQL 10 baris + draft `sessionStorage` lintas halaman, penyesuaian `SO-####`, riwayat per nomor, indikator `N unit expired` pada produk yang masih menyimpan batch kedaluwarsa |
| Pemasok (`admin/pemasok.php`, `admin/pemasok_tambah.php`) | ✅ Grid kartu + panel detail (kontak, pasokan bulan ini, riwayat nomor BM) + tambah/ubah; cari client-side; hapus POST + CSRF (pemasok tanpa riwayat pasokan terhapus, yang ber-riwayat ditolak) |
| Laporan (`admin/laporan.php`) | ✅ Filter periode/jenis/kategori/pencatat, kartu rekap, riwayat mutasi dengan paginasi SQL 7 baris (`?hal=`), unduh CSV (BOM UTF-8), cetak semua baris (`?semua=1`) |
| Pengguna (`admin/pengguna.php`) | ✅ Tab peran, tambah penjaga, ubah profil, atur ulang sandi, sakelar aktif/nonaktif (dilarang menonaktifkan akun sendiri) |
| Cek Harga (halaman utama penjaga) | ✅ Pencarian SQL + *chip* kategori, paginasi SQL 5 baris, kartu harga/stok/status, batang stok, tombol pintas Barang Keluar |
| Aksi Ubah/Hapus produk + ganti foto | ✅ Berfungsi — ubah lewat `?edit=`, hapus POST + CSRF dengan konfirmasi; hapus produk bermutasi ditolak |
| Ekspor data produk (CSV) | ✅ Tombol "Ekspor" mengunduh CSV UTF-8 (BOM) sesuai filter pencarian/kategori aktif |
| Pembatasan menu berbasis peran / Otorisasi per halaman | ✅ Aktif — `includes/auth.php` + `includes/akses.php`, menu 8 item (pemilik) / 3 item (penjaga), 9 halaman `wajib_peran('pemilik')` |

---

## Tumpukan Teknologi (Tech Stack)

- **PHP 8.1+** native — tanpa framework, tanpa *template engine*; Composer hanya untuk PHPMailer (kode OTP email)
- **PostgreSQL 14+** via ekstensi PDO (`pdo_pgsql`); mendukung SSL (`DB_SSLMODE`) untuk Supabase
- **Supabase** sebagai basis data produksi (pooler port `6543` atau direct port `5432`) — konfigurasi lewat Environment Variables Vercel
- **Sesi PHP & rate limit login di PostgreSQL** (`app_sessions`, `login_attempts`) — stateless untuk Vercel/Supabase, dengan fallback berkas lokal bila DB belum siap
- **PHPMailer 6** via Composer — dipakai login lewat kode OTP 6 digit yang dikirim ke email (dialog "Lupa password")
- **Ekstensi GD (opsional)** — *fallback* kompresi foto di server bila *smart resize* klien tidak berjalan
- **Vanilla CSS** (satu berkas stylesheet, memanfaatkan CSS *custom properties*) dan **vanilla JS** (tanpa tahapan *build*, tanpa npm)
- Tipografi Plus Jakarta Sans via Google Fonts
- 28 ikon SVG bawaan di direktori `assets/component/`

## Kebutuhan Sistem

| Kebutuhan | Keterangan |
|---|---|
| PHP ≥ 8.1 | Ekstensi `pdo_pgsql` dan `pgsql` aktif |
| PostgreSQL ≥ 14 | Lokal maupun server, port standar 5432; Supabase memakai `sslmode=require`. Juga menyimpan sesi (`app_sessions`) dan rate limit (`login_attempts`) |
| Konfigurasi | Berkas `.env` (lokal, disalin dari `.env.example`) atau Environment Variables Vercel/Supabase |
| Peramban (Browser) | Berjalan baik pada browser Android dan laptop; responsif hingga resolusi lebar minimal 360px |
| Node.js / Composer | Tidak wajib; **Composer** diperlukan sekali untuk `composer install` (PHPMailer, fitur kode OTP email) |

## Struktur Direktori

```
.
├── .htaccess                 Pengerasan Apache: tanpa directory listing, blokir sql/includes/tests/.git & *.md/*.sql, 404.php
├── .env.example              Templat Environment Variables: lokal, Supabase, dan SMTP (salin ke .env)
├── .gitignore                Abaikan /vendor/, .env*, unggahan, dan kredensial lokal
├── vercel.json               Satu fungsi PHP (api/index.php), aset statis, blokir 403, dan header keamanan Vercel
├── .vercelignore             Kecualikan .git/.env/tests/sql/*.md dari bundle serverless Vercel (api/ tetap ikut)
├── api/
│   └── index.php             Front controller Vercel: whitelist path publik + fallback 404
├── 404.php                   Halaman galat 404 (status 404, header keamanan, tombol kembali)
├── index.php                 Katalog publik (tanpa login)
├── PRD.md                    Spesifikasi kebutuhan produk
├── DESIGN.md                 Desain sistem & panduan konvensi UI
├── admin/                    Halaman terproteksi (login + pembatasan peran aktif)
│   ├── index.php             Dasbor (khusus pemilik) — kartu harian, tren, terlaris, restok
│   ├── produk.php            Daftar master produk (khusus pemilik) + ekspor CSV
│   ├── produk_tambah.php     Tambah/ubah produk + unggah & kompresi foto (khusus pemilik)
│   ├── kategori.php          Daftar kategori + panel tambah/ubah/hapus (khusus pemilik)
│   ├── barang_masuk.php      Pencatatan barang masuk + draft multi-item
│   ├── barang_keluar.php     Pencatatan barang keluar + draft multi-item
│   ├── cek_harga.php         Cek harga & stok (beranda penjaga)
│   ├── stock_opname.php      Lembar hitung + penyesuaian stok (khusus pemilik)
│   ├── pemasok.php           Grid pemasok + panel detail (khusus pemilik)
│   ├── pemasok_tambah.php    Tambah/ubah pemasok (`?id=<id>` untuk ubah)
│   ├── laporan.php           Laporan persediaan + unduh CSV (`?unduh=csv`)
│   └── pengguna.php          Kelola pengguna: tambah/ubah/sandi/aktif (khusus pemilik)
├── auth/
│   ├── login.php             Formulir login + dialog "Lupa password" (login lewat kode OTP email)
│   ├── proses_login.php      Pemroses login (POST, CSRF, password_verify)
│   ├── proses_lupa_password.php  Kirim kode OTP 6 digit bila email terdaftar & aktif, pesan generik untuk semua kasus (cooldown 60 detik)
│   ├── verifikasi_kode.php   Verifikasi kode OTP, aktifkan sesi login (JSON); pemilik diarahkan ke form reset password + pop-up pengingat
│   └── logout.php            Pembersihan sesi & penghapusan cookie
├── includes/
│   ├── session.php           Sesi PHP di PostgreSQL (`app_sessions`) + konfigurasi cookie & ingat-saya
│   ├── storage.php           Foto produk: Supabase Storage (produksi) / `assets/img/produk` (lokal)
│   ├── db.php                Pembuat PDO bersama (koneksi keras/lembut untuk sesi)
│   ├── header_admin.php      Kerangka admin: sidebar, kartu profil, CSP
│   ├── header_public.php     Kerangka publik: logo + tombol "Masuk Petugas"
│   ├── footer.php            Penutup tag halaman, pemanggilan file app.js
│   ├── auth.php              Pemeriksa login (wajib di-include di awal file admin)
│   ├── akses.php             Aturan peran: peran_sekarang(), beranda(), wajib_login(), wajib_peran()
│   ├── csrf.php              Helper token pengaman CSRF
│   ├── otp.php               Logika kode OTP login (konstanta + otp_status, dapat diuji)
│   ├── mailer.php            Pengiriman email lewat PHPMailer (kirim_kode_verifikasi, env SMTP_*)
│   ├── mailer_config.example.php  Fallback lama konfigurasi SMTP (utamakan env/.env)
│   ├── helpers.php           Fungsi bantuan: $base, e(), get_teks(), url_query(), status_stok(), rupiah(), inisial(), waktu_login(), ikon()
│   ├── koneksi.php           Koneksi PDO ke PostgreSQL (env: DB_*, sslmode, opsi pooler)
│   ├── env.php               Loader .env ringan: getenv/$_ENV, komentar, kutip, tanpa menimpa sistem
│   ├── login_limit.php       Rate limit login PostgreSQL (`login_attempts`): 5 gagal/10 menit, kunci 15 menit; fallback JSON temp
│   ├── kartu_produk.php      Potongan kartu produk (dipakai katalog & respons infinite scroll)
│   ├── panel_hari_ini.php    Panel samping transaksi hari ini (masuk/keluar)
│   ├── riwayat_laporan.php   Tabel riwayat mutasi + navigasi halaman laporan
│   ├── riwayat_opname.php    Riwayat penyesuaian opname per nomor
│   ├── mutasi.php            Penyimpanan transaksi: catat_transaksi(), catat_opname(), baris_dari_post(), nomor_transaksi(), validasi tanggal kedaluwarsa & FEFO (kurangi_batch_fefo())
│   └── query.php             Seluruh SQL: produk, kategori, pemasok, pengguna, opname, mutasi, rekap & riwayat laporan, pantauan batch kedaluwarsa (ambil_pantauan_expired())
├── assets/
│   ├── css/style.css         Seluruh aturan styling, desain sistem, dan `@media print` laporan
│   ├── js/app.js             Stepper, hitung stok, pencarian, preview/kompresi foto, paginasi AJAX, draft, infinite scroll, cetak
│   ├── img/produk/           Berkas foto produk hasil unggahan (nama acak; isi folder diabaikan Git)
│   └── component/*.svg       Koleksi aset ikon SVG
├── sql/
│   ├── 01_schema.sql         Skema 5 tabel inti + `app_sessions`/`login_attempts` + index + sequence nomor transaksi
│   ├── 02_seed.sql           Ekstensi pgcrypto + 2 akun default (pemilik & penjaga)
│   └── 03_seed_demo.sql      Data contoh: 8 kategori, 8 produk, 3 pemasok + 4 batch kedaluwarsa contoh (aman dijalankan berulang)
├── tests/
│   ├── vercel_config_test.php Cek 1 build api/index.php, regions sin1, favicon/aset 404, blokir 403, whitelist/traversal, dan cookie secure HTTPS
│   ├── stateless_storage_test.php Cek siklus sesi PostgreSQL (write/read/regenerate/destroy/gc), throttle 60 detik + rate limit DB
│   ├── storage_test.php      Cek URL foto lokal/Supabase, header auth `sb_secret_` vs `eyJ`, diagnostik `error_log`, dan tidak ada akses foto langsung
│   ├── konfigurasi_env_test.php Cek parser .env, DB_SSLMODE, ATTR_EMULATE_PREPARES, dan SMTP env
│   ├── opname_test.php       Cek integrasi catat_opname() (produk uji dibersihkan otomatis)
│   ├── expired_fefo_test.php Cek integrasi batch kedaluwarsa: 2 batch, pemotongan FEFO, pantauan expired
│   ├── pemasok_hapus_test.php Cek hapus_pemasok(): tanpa riwayat terhapus, ber-riwayat ditolak
│   ├── validasi_error_db_test.php Cek penolakan tanggal mustahil, stok_minimum overflow, dan penyaringan PDOException
│   ├── duplikat_konkurensi_test.php Cek username case-insensitive, duplikat pemasok saat ubah, constraint unik DB, dan token idempotensi
│   ├── sesi_nonaktif_test.php Cek akun dinonaktifkan langsung diputus pada request berikutnya (termasuk AJAX)
│   ├── login_rate_limit_test.php Cek 5 gagal login mengunci username+IP; password benar tetap ditolak; sukses mereset
│   ├── session_ingat_saya_test.php Cek cookie sesi tetap lifetime 0 tanpa centang "Ingat saya"; 30 hari bila dicentang
│   ├── tanggal_masa_depan_test.php Cek penolakan tanggal transaksi > hari ini (masuk/keluar/opname) + kedaluwarsa tetap boleh
│   ├── pengguna_validasi_test.php Cek nama > 255 karakter ditolak & reset sandi id_user tak ada bukan sukses
│   ├── keamanan_http_test.php Cek header keamanan, status 404, dan aturan blokir .htaccess
│   └── otp_test.php          Cek logika OTP tanpa mengirim email
└── docs/                     Dokumen acuan proposal & UI/UX PDF
```

---

## Petunjuk Instalasi

1. **Buat basis data baru** (catatan skema menggunakan nama `sembako_a1` dengan garis bawah):

   ```bash
   createdb sembako_a1
   psql -d sembako_a1 -f sql/01_schema.sql
   psql -d sembako_a1 -f sql/02_seed.sql
   psql -d sembako_a1 -f sql/03_seed_demo.sql
   ```

   Skema dan seeder bersifat idempoten (`IF NOT EXISTS` / `ON CONFLICT`). `01_schema.sql` juga menambahkan kolom `email`, kolom batch `tanggal_expired`/`sisa_batch`, seluruh index, serta index unik `LOWER(username)`/`LOWER(TRIM(nama))`/identitas pemasok lewat `ALTER TABLE`/`CREATE INDEX IF NOT EXISTS`, jadi aman dijalankan ulang pada database lama. Baris lama yang sudah kembar (mis. produk dengan nama sama dari balapan sebelum index ada) diberi akhiran `(duplikat <id>)` lebih dulu agar index unik bisa dipasang tanpa menghapus riwayat/stok. `03_seed_demo.sql` menambahkan satu transaksi contoh `BM-SEED` berisi 4 batch kedaluwarsa untuk 4 produk pertama (urut nama produk): 2 batch sudah kedaluwarsa dan 2 batch hampir kedaluwarsa; baris ini dilewati bila `BM-SEED` sudah ada.

   **Membersihkan/mengulang data dummy:** reset seluruh data contoh beserta nomor transaksi, lalu muat ulang seeder. Akun pengguna tidak ikut terhapus.

   ```bash
   psql -d sembako_a1 -c "TRUNCATE mutasi_stok, produk, kategori, pemasok RESTART IDENTITY CASCADE;"
   psql -d sembako_a1 -c "ALTER SEQUENCE bm_seq RESTART WITH 1; ALTER SEQUENCE bk_seq RESTART WITH 1; ALTER SEQUENCE so_seq RESTART WITH 1;"
   psql -d sembako_a1 -f sql/03_seed_demo.sql
   ```

   Jika hanya riwayat transaksi yang ingin dikosongkan (master produk tetap), cukup jalankan `TRUNCATE mutasi_stok RESTART IDENTITY;` lalu reset ketiga *sequence* di atas. Setelah mengubah skema, jalankan ulang `sql/01_schema.sql` untuk memastikan kolom dan index tersedia.

2. **Konfigurasi environment** — salin templat lalu sesuaikan:

   ```bash
   cp .env.example .env
   ```

   Untuk PostgreSQL lokal, nilai bawaan di `.env.example` sudah cocok (`DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_NAME=sembako_a1`, `DB_USER=postgres`, `DB_PASS=12345678`, `DB_SSLMODE=prefer`). Ubah `DB_*` bila kredensial komputer berbeda. Berkas `.env` dibaca `includes/env.php` dan **tidak pernah menimpa** variabel yang sudah diset sistem (Vercel), sehingga `.env` aman hanya untuk lokal. `.env` diabaikan Git; `.env.example` tetap dilacak.

   Untuk Supabase, isi salah satu opsi berikut di `.env` (lokal) atau di **Vercel → Project Settings → Environment Variables**:

   | Mode | Host | Port | User | SSL |
   |---|---|---|---|---|
   | Supavisor pooler (disarankan serverless) | `aws-0-<region>.pooler.supabase.com` | `6543` | `postgres.<project-ref>` | `DB_SSLMODE=require` |
   | Direct connection | `db.<project-ref>.supabase.co` | `5432` | `postgres` | `DB_SSLMODE=require` |

   `DB_NAME` Supabase umumnya `postgres`, `DB_PASS` = password database. Koneksi PDO selalu memakai `ATTR_EMULATE_PREPARES => false` agar *prepared statement* aman melalui transaction pooler port `6543`. Setelah variabel diisi, jalankan ulang web server. Kegagalan koneksi tetap diarahkan ke halaman 500 "layanan sedang tidak tersedia" tanpa membocorkan detail.

   Jika memakai Supabase, jalankan skema ke database tersebut:

   ```bash
   psql "postgresql://postgres.<project-ref>:<password>@aws-0-<region>.pooler.supabase.com:6543/postgres?sslmode=require" -f sql/01_schema.sql
   psql "postgresql://postgres.<project-ref>:<password>@aws-0-<region>.pooler.supabase.com:6543/postgres?sslmode=require" -f sql/02_seed.sql
   psql "postgresql://postgres.<project-ref>:<password>@aws-0-<region>.pooler.supabase.com:6543/postgres?sslmode=require" -f sql/03_seed_demo.sql
   ```

   Catatan Supabase: bila `psql` menolak DDL lewat pooler, jalankan berkas SQL lewat **direct connection port 5432**.

3. **Pasang dependensi & konfigurasi SMTP** (fitur login lewat kode OTP email):

   ```bash
   composer install
   ```

   Isi variabel SMTP di `.env` (lokal) atau Environment Variables Vercel: `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE` (`tls`/`ssl`/kosong), `SMTP_USER` (alamat Gmail pengirim), `SMTP_PASS` (**App Password** Gmail, bukan password akun), `SMTP_FROM_EMAIL` (opsional; kosong = `SMTP_USER`), `SMTP_FROM_NAME`, dan `SMTP_DEBUG` (`2` sementara untuk melihat percakapan SMTP di error log). Kredensial tidak lagi ditulis di kode. Berkas lama `includes/mailer_config.local.php` masih dibaca sebagai fallback lokal tetapi **tidak diperlukan** bila env sudah diisi. Selama nilainya masih kosong/placeholder, endpoint mengembalikan 500 dengan pesan jelas — bukan gagal diam-diam.

4. **Jalankan web server lokal**

   ```bash
   php -S localhost:8000
   ```

   Buka URL <http://localhost:8000> untuk mengakses katalog belanja publik, atau <http://localhost:8000/auth/login.php> untuk login petugas toko. Aplikasi juga dapat dijalankan dalam subfolder lokal — berkas `includes/helpers.php` telah dirancang untuk menentukan variabel jalur dasar (`$base`) secara otomatis.

5. **Data Akun Bawaan (Seed)**

   | Username | Password | Peran | Sesi Kerja |
   |---|---|---|---|
   | `sri` | `sri12345` | pemilik (admin) | semua sesi |
   | `ilham` | `ilham12345` | penjaga | malam |

   Kombinasi *hash* password dibuat menggunakan perintah `crypt(..., gen_salt('bf'))`, yang sepenuhnya kompatibel dengan fungsi bawaan PHP `password_verify()`. Segera perbarui kedua sandi ini sebelum memamerkan aplikasi ke pihak luar.

### Deploy Vercel + Supabase

1. Import repositori ke Vercel dengan Framework Preset **Other** dan tanpa build command. `vercel.json` memakai blok `builds` dengan **satu** fungsi `vercel-php@0.7.4` (PHP 8.3) untuk `api/index.php`; `assets/**` dibangun sebagai `@vercel/static` sehingga tetap dilayani CDN. `"regions": ["sin1"]` menempatkan kontainer PHP di Singapura, satu wilayah dengan Supabase `ap-southeast-1`. Satu front controller ini menggantikan 17 fungsi terpisah agar muat batas **12 Serverless Functions** paket Hobby. Blok `functions` tidak dipakai karena Vercel hanya menerima pola `functions` di dalam direktori `api/` pada proyek tanpa framework.
2. `api/index.php` memvalidasi path request terhadap whitelist ketat (`/`, `/index.php`, `/404.php`, `auth/<nama>.php`, `admin/<nama>.php`), menolak `..`, null byte, dan subfolder, lalu menyetel `SCRIPT_NAME`/`PHP_SELF`/`SCRIPT_FILENAME` ke path publik aslinya. `require $targetFile` dijalankan di **top-level** `api/index.php` (bukan di dalam fungsi) agar variabel halaman seperti `$pdo` masuk scope global; `includes/koneksi.php` juga menetapkan `$GLOBALS['pdo']`/`$GLOBALS['dsn']` agar `global $pdo` di `includes/query.php` tetap bekerja. Path di luar whitelist atau berkas yang tidak ada dirender oleh `404.php` dengan status **404**. Path asli diteruskan lewat parameter internal `_rute` (dibuang dari `$_GET`/`$_REQUEST` agar tidak bocor ke `url_query()`).
3. `vercel.json` menerjemahkan aturan `.htaccess`: **403** untuk `api/`, `sql/`, `includes/`, `tests/`, `vendor/`, `.git/`, ekstensi `*.sql|*.md|*.log|*.env|*.example`, dan dotfile; rute halaman (`/`, `/index.php`, `/404.php`, `auth|admin/*.php`) dan catch-all `/(.*)` dipetakan ke `/api/index.php?_rute=...`. Sebelum `handle: filesystem`, `/favicon.ico` dibalas **204** dengan `Cache-Control: public, max-age=86400`; sesudahnya `/assets(/.*)?` yang tidak ada dibalas **404** di CDN, sehingga keduanya tidak membangunkan PHP/DB. Header `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, dan `Referrer-Policy: strict-origin-when-cross-origin` dikirim dari CDN sebagai lapisan kedua setelah `includes/session.php`. Pola `routes[].src` dikompilasi Vercel dengan RegExp JavaScript, jadi tidak boleh memakai inline flag seperti `(?i)`; akibatnya pencocokan ekstensi bersifat case-sensitive (`/data.SQL` tidak diblokir, `/data.sql` diblokir).
4. `.vercelignore` mengecualikan `.vercel`, `.git`, `.env*`, `tests/`, `sql/`, `docs/`, `*.md`, `.htaccess`, dan `includes/mailer_config.local.php` dari unggahan CLI, tetapi **tidak** mengabaikan `api/`. Sebagai lapisan kedua, `builds[].config.excludeFiles` mengeluarkan pola yang sama (plus `.gitignore`) dari bundle lambda, karena `.vercelignore` tidak selalu difilter pada build lokal project ter-link; `includes/` dan `vendor/` tetap ikut agar PHP bisa `require` saat runtime.
5. Jalankan `sql/01_schema.sql`, `02_seed.sql`, dan `03_seed_demo.sql` pada database Supabase (lewat direct port `5432` bila pooler menolak DDL), lalu segera ganti password akun seed.
6. Di **Vercel → Project Settings → Environment Variables**, isi variabel berikut untuk environment Production/Preview. Jangan meng-commit `.env`; `.env` hanya untuk lokal.
7. Gunakan Supavisor **transaction pooler port `6543`** dengan `DB_SSLMODE=require` untuk arsitektur serverless. Alternatif **direct port `5432`** juga memakai `DB_SSLMODE=require`, tetapi Vercel memerlukan IPv6 atau add-on IPv4. `includes/db.php` memakai `PDO::ATTR_PERSISTENT => true` agar koneksi TCP+SSL dapat dipakai ulang selama kontainer masih *warm*.
8. Tidak perlu menyetel cookie manual: `includes/session.php` menandai `PHPSESSID` sebagai `Secure` saat mendeteksi `HTTPS=on` atau header proxy Vercel `x-forwarded-proto: https`. Handler `app_sessions` melewatkan `INSERT`/`UPDATE` bila payload tidak berubah dan `last_activity` belum berumur **60 detik**, serta tidak membuat baris kosong untuk pengunjung publik baru.
9. Buat bucket **Storage** `produk` dengan akses **Public**, lalu set `SUPABASE_URL`, `SUPABASE_SERVICE_ROLE_KEY`, dan (opsional) `SUPABASE_STORAGE_BUCKET` agar foto produk diunggah ke Supabase, bukan ke filesystem Vercel yang read-only.
10. Uji hasil deploy: `/` dan `/index.php` menampilkan katalog, login petugas serta satu halaman admin bekerja, `/api/index.php`, `/README.md`, dan `/includes/session.php` membalas **403**, `/favicon.ico` membalas **204**, `/assets/tidak-ada.webp` membalas **404**, serta `/alamat-tidak-ada` merender `404.php` dengan status **404**.

| Variabel | Wajib | Contoh Supabase |
|---|---|---|
| `DB_HOST` | Ya | `aws-0-<region>.pooler.supabase.com` |
| `DB_PORT` | Ya | `6543` (pooler) atau `5432` (direct) |
| `DB_NAME` | Ya | `postgres` |
| `DB_USER` | Ya | `postgres.<project-ref>` (pooler) atau `postgres` (direct) |
| `DB_PASS` | Ya | password database Supabase |
| `DB_SSLMODE` | Ya | `require` |
| `APP_TIMEZONE` | Tidak | `Asia/Jakarta` (default) |

| Variabel SMTP (opsional, untuk OTP email) | Contoh |
|---|---|
| `SMTP_HOST` | `smtp.gmail.com` |
| `SMTP_PORT` | `587` (`tls`) atau `465` (`ssl`) |
| `SMTP_SECURE` | `tls`, `ssl`, atau kosong |
| `SMTP_USER` | alamat Gmail pengirim |
| `SMTP_PASS` | App Password Gmail |
| `SMTP_FROM_EMAIL` | kosong = `SMTP_USER` |
| `SMTP_FROM_NAME` | `Toko Sembako A1` |
| `SMTP_DEBUG` | `2` hanya saat menelusuri masalah |

| Variabel Supabase Storage (opsional, foto produk) | Contoh |
|---|---|
| `SUPABASE_URL` | `https://<project-ref>.supabase.co` |
| `SUPABASE_SERVICE_ROLE_KEY` | `sb_secret_...` (jangan diekspos ke browser) |
| `SUPABASE_STORAGE_BUCKET` | `produk` (default bila kosong) |

Bila `SUPABASE_URL` dan `SUPABASE_SERVICE_ROLE_KEY` kosong, foto disimpan di `assets/img/produk/` seperti mode lokal. Bila diisi, unggahan dikirim ke Supabase Storage melalui REST API dan kolom `produk.foto` berisi URL publik; bucket `produk` harus dibuat dengan akses **Public** agar gambar tampil di katalog/admin. CSP `img-src` di header ikut menambahkan origin Supabase secara otomatis. Bila unggah gagal, **Vercel Runtime Logs** mencatat status HTTP Supabase dan potongan respons (tanpa service role key) untuk memudahkan diagnosis; kompresi GD otomatis turun ke JPEG/PNG atau memakai berkas asli bila WebP tidak tersedia.

Path aset dan redirect tidak mengasumsikan nama subfolder: `includes/helpers.php` menghitung `$base` dari lokasi skrip, halaman `auth/*.php` memakai `../assets/...`, dan tidak ada prefix `/K1`/`/sembako` yang di-hardcode. Nilai `$base` kosong saat aplikasi berada di root Vercel maupun root docroot lokal, dan berisi `../` saat halaman dibuka dari subdirektori.

Blok SQL migrasi sesi & rate limit (sama dengan bagian akhir `sql/01_schema.sql`; jalankan sekali di **Supabase SQL Editor**):

```sql
CREATE TABLE IF NOT EXISTS app_sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    payload TEXT NOT NULL,
    last_activity BIGINT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_app_sessions_last_activity ON app_sessions (last_activity);

CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_key VARCHAR(128) PRIMARY KEY,
    attempts INTEGER NOT NULL DEFAULT 0,
    first_attempt_at BIGINT NOT NULL,
    locked_until BIGINT NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS idx_login_attempts_locked_until ON login_attempts (locked_until);

ALTER TABLE public.app_sessions ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.login_attempts ENABLE ROW LEVEL SECURITY;
```

Aplikasi mengakses kedua tabel lewat koneksi database (user `postgres`, pemilik tabel), bukan anon key. RLS tanpa policy tetap menutup akses dari PostgREST/anon. Handler sesi memakai `ON CONFLICT` upsert; `session_regenerate_id(true)` dan logout benar-benar menghapus baris ID lama. Bila DB/tabel belum siap, `includes/session.php` otomatis memakai handler sesi bawaan PHP, dan `includes/login_limit.php` jatuh ke berkas JSON di temp.

### Pengerasan Server (Apache/Nginx/Vercel)

Berkas `.htaccess` di root mematikan *directory listing* (`Options -Indexes`), membalas **403** untuk `sql/`, `includes/`, `tests/`, `.git/` serta berkas `*.sql`, `*.md`, `*.log`, `*.env`, `*.example`, dan mengarahkan galat 404 ke `404.php`. Apache perlu mengizinkan `.htaccess` (`AllowOverride All`). Bila proyek dipasang di subfolder docroot, sesuaikan `ErrorDocument 404 /folder-proyek/404.php`.

Untuk Vercel, padanan aturan tersebut ada di `vercel.json`: `builds` memakai satu fungsi `vercel-php@0.7.4` (runtime komunitas, versi dipin agar build reprodusibel) untuk `api/index.php` dan `@vercel/static` untuk `assets/**`, `routes` memblokir direktori/ekstensi sensitif (termasuk akses langsung ke `api/`) dengan **403**, aset statis dilayani `handle: filesystem`, dan semua rute halaman/catch-all diarahkan ke front controller yang merender `404.php` status **404** untuk path tak dikenal. `.vercelignore` mengurangi isi bundle tanpa mengabaikan `api/`. `.htaccess` dan `vercel.json` adalah dua sumber aturan yang harus dijaga sinkron; menambah direktori sensitif baru berarti memperbarui keduanya.

Catatan lokal: `npx vercel build` di Windows bisa gagal dengan `Cannot set properties of undefined (setting 'mode')` karena bug pemisah path di builder `vercel-php` (kunci `php/php` menjadi `php\php`). Build di server Vercel (Linux) tidak terpengaruh; verifikasi cukup lewat deploy atau `vercel build` di WSL/Linux.

Nginx tidak membaca `.htaccess`; padanan minimal pada blok `server`:

```nginx
location ~ ^/(sql|includes|tests|\.git)(/|$) { return 403; }
location ~* \.(sql|md|log|env|example)$ { return 403; }
error_page 404 /404.php;
```

Server bawaan PHP (`php -S`) mengabaikan `.htaccess`; hanya pakai untuk pengembangan lokal (tambahkan skrip *router* sendiri bila ingin meniru blokir 403) dan jangan dipakai untuk produksi.

Header keamanan (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Content-Security-Policy: frame-ancestors 'self'`) dikirim `includes/session.php::mulai_sesi()` untuk semua respons PHP; halaman admin/publik menambahkan CSP `default-src` yang juga memuat `frame-ancestors 'self'`.

### Pemetaan Rute Halaman

| URL | Hak Akses | Status Fungsional |
|---|---|---|
| `index.php` | Publik | Berfungsi normal — katalog, filter, pengurutan; `?page=` & `?potongan=1` (infinite scroll) |
| `auth/login.php` | Publik | Tampilan aktif + pemroses login nyata |
| `auth/logout.php` | Pengguna Login | Berfungsi normal |
| `admin/index.php` | Pemilik | Dasbor: kartu harian, nilai persediaan, kerugian, tren 7 hari, terlaris, aktivitas, perlu restok |
| `admin/produk.php` | Pemilik | Daftar, cari, filter, paginasi SQL (`?hal=`), ekspor CSV (`?ekspor=csv`), ubah/hapus |
| `admin/produk_tambah.php` | Pemilik | Tambah produk dan ubah produk (`?edit=<id>`) + smart-resize foto |
| `admin/kategori.php` | Pemilik | Daftar dari DB, paginasi SQL (`?hal=`); tambah/ubah/hapus tersimpan (`?tambah=`, `?edit=`), hapus ditolak bila dipakai |
| `admin/barang_masuk.php` | Pemilik, Penjaga | Data dari DB + paginasi 5 baris + draft; POST menyimpan stok & nomor `BM-####` |
| `admin/barang_keluar.php` | Pemilik, Penjaga | Data dari DB + paginasi 5 baris + draft; POST menyimpan stok & nomor `BK-####`, ditolak bila melebihi stok |
| `admin/cek_harga.php` | Pemilik, Penjaga | Beranda penjaga: cari/filter produk, paginasi 5 baris, kartu harga + stok + status |
| `admin/stock_opname.php` | Pemilik | Lembar hitung fisik, filter kategori + paginasi 10 baris, simpan penyesuaian `SO-####`, riwayat grup per nomor |
| `admin/pemasok.php` | Pemilik | Grid kartu + cari + panel detail (`?id=`) berisi pasokan bulan ini & riwayat BM; hapus via POST + CSRF (ditolak bila ber-riwayat pasokan) |
| `admin/pemasok_tambah.php` | Pemilik | Tambah pemasok; `?id=<id>` untuk ubah |
| `admin/laporan.php` | Pemilik | Filter `periode`/`dari`/`sampai`/`jenis`/`kategori`/`pencatat`, rekap, riwayat paginasi 7 baris (`?hal=`), `?semua=1` cetak, `?unduh=csv` |
| `admin/pengguna.php` | Pemilik | Tab peran, tambah/ubah (`?tambah=`, `?ubah=`), atur ulang sandi (`?reset=`), sakelar aktif |

Halaman khusus pemilik yang dibuka akun penjaga akan mengalihkan kembali ke `admin/cek_harga.php` disertai pesan "Halaman ini hanya untuk pemilik toko." Navigasi pagination dan pencarian pada daftar utama berjalan lewat AJAX *partial swap* (kontainer `[data-paginasi-ajax]` + formulir `[data-cari-server]`), sehingga posisi gulir dan isian header transaksi tidak hilang.

---

## Model Data

Berkas `sql/01_schema.sql` mendefinisikan lima tabel inti dan dua tabel pendukung:

| Tabel | Deskripsi Penggunaan |
|---|---|
| `users` | Akun staf: peran `pemilik`/`penjaga`, sesi tugas `pagi`/`malam`, `is_aktif`, waktu `last_login`, `email` (kolom nullable di `sql/01_schema.sql`) |
| `kategori` | Kategori kelompok barang (nama + deskripsi opsional) |
| `pemasok` | Data mitra pemasok (nama kontak, nomor HP, alamat) — entitas data murni tanpa akses login |
| `produk` | Master produk: kode unik, nama produk, satuan, harga beli/jual, `stok`, `stok_minimum`, nama berkas foto |
| `mutasi_stok` | Rekaman mutasi stok bersifat *append-only*: jenis (`masuk`/`keluar`/`opname`), alasan, jumlah, riwayat stok sebelum/sesudah, no. transaksi, dan stempel waktu. Khusus jenis `masuk`: `tanggal_expired DATE NULL` dan `sisa_batch INTEGER NULL` (sisa unit batch, diisi = `jumlah` saat masuk) untuk pelacakan FEFO |
| `app_sessions` | Sesi PHP serverless: `session_id` (PK), `payload` serialisasi sesi, `last_activity` Unix detik; index `idx_app_sessions_last_activity` untuk `gc` |
| `login_attempts` | Rate limit login lintas instance: `attempt_key` (PK, hash username+IP), `attempts`, `first_attempt_at`, `locked_until` Unix detik; index `idx_login_attempts_locked_until` |

Prinsip integritas data yang wajib dijaga kode program:

1. Status stok **dihitung secara dinamis, bukan disimpan statis** — melalui fungsi `helpers.php::status_stok()`: label `Habis` bila stok 0, `Menipis` bila `stok < stok_minimum`, selebihnya `Tersedia`.
2. Stok barang tidak boleh negatif (< 0); setiap pembaruan stok wajib menuliskan baris `mutasi_stok` lengkap dengan `stok_sebelum`/`stok_sesudah` di dalam satu *database transaction*.
3. Seluruh rincian barang dalam satu formulir kirim harus menggunakan satu nomor transaksi yang sama: `BM-####` (masuk), `BK-####` (keluar), atau `SO-####` (opname). Nomor diambil dari *sequence* PostgreSQL `bm_seq`/`bk_seq`/`so_seq` (lihat `sql/01_schema.sql`); transaksi yang gagal dapat meninggalkan celah nomor — diterima.
4. Relasi `id_pemasok` hanya diisi pada mutasi barang masuk. Rekaman transaksi masa lalu tidak boleh hilang meski akun pembuatnya dinonaktifkan, dan penghapusan data kategori/pemasok wajib diblokir jika data tersebut masih digunakan.
5. Stock opname hanya menulis `mutasi_stok` untuk produk yang **selisih** (`stok_fisik != stok_sistem`); nilai `jumlah` bertanda (`+` menambah, `-` mengurangi). Produk yang sudah sesuai tidak menghasilkan baris karena stoknya tidak berubah.
6. **Pelacakan batch kedaluwarsa (FEFO):** barang masuk dengan tanggal kedaluwarsa disimpan sebagai batch (`tanggal_expired`, `sisa_batch` = jumlah masuk). Produk yang sama dengan tanggal berbeda menjadi baris mutasi terpisah; tanggal sama digabung. Setiap pengurangan stok (barang keluar semua alasan, termasuk `kedaluwarsa`, serta opname minus) memotong `sisa_batch` batch aktif berurutan `tanggal_expired ASC NULLS LAST, tanggal ASC, id_mutasi ASC`. Batch bersisa 0 otomatis hilang dari peringatan Dasbor/Stock Opname.

Harga beli dan jual difungsikan sebagai referensi informasi visual staf dan pembeli — sistem tidak mencatat nilai transaksi keuangan nominal.

Indeks performa: `sql/01_schema.sql` memasang `idx_mutasi_no_transaksi`, `idx_mutasi_tanggal`, `idx_mutasi_pemasok`, `idx_mutasi_jenis_tanggal`, `idx_mutasi_produk_tanggal` (covering: `INCLUDE (stok_sesudah)` untuk stok awal/akhir laporan), `idx_users_email_unique`, serta **`idx_mutasi_expired_aktif`** — indeks parsial `(id_produk, tanggal_expired ASC, id_mutasi ASC)` dengan predikat `jenis = 'masuk' AND tanggal_expired IS NOT NULL AND sisa_batch > 0` untuk pencarian batch aktif yang mendekati/melewati kedaluwarsa. Indeks `idx_produk_nama`, `idx_produk_kategori`, dan `idx_mutasi_user` sengaja tidak dipasang karena planner selalu memilih `Seq Scan`/`idx_mutasi_tanggal`. Semua daftar utama memakai `COUNT(*)` + `LIMIT/OFFSET` di `includes/query.php` (`ambil_halaman()`, `halaman_produk()`, `halaman_kategori()`), bukan memuat seluruh tabel ke browser.

## Validasi Input, Keamanan Sesi, Rate Limiting & Penanganan Galat Basis Data

Menutup temuan audit `BM-05`, `BM-06`, `LAP-04`, `PRD-14`, `USR-07`, `USR-09`, `USR-10`, `UMM-01`, `UMM-02`, `AKS-02`, `AUT-10`, dan `AUT-20`:

- **Tanggal kalender divalidasi ketat sebelum menyentuh DB** — `admin/barang_masuk.php`, `admin/barang_keluar.php`, dan `includes/mutasi.php::catat_transaksi()` (lapisan kedua) memakai `DateTime::createFromFormat('!Y-m-d', $tanggal)` lalu membandingkan `$dt->format('Y-m-d') === $tanggal`. Nilai mustahil seperti `2026-13-45` atau `2026-02-30` ditolak dengan `RuntimeException('Tanggal tidak valid.')`, bukan diteruskan ke PostgreSQL. Pola yang sama sudah dipakai `catat_opname()`.
- **Transaksi bertanggal masa depan ditolak (audit `BM-06`/`LAP-04`)** — setelah validasi kalender, `catat_transaksi()`, `catat_opname()`, serta handler `admin/barang_masuk.php`, `admin/barang_keluar.php`, dan `admin/stock_opname.php` memeriksa `$tanggal > date('Y-m-d')` (zona waktu `Asia/Jakarta` dari `includes/koneksi.php`) dan menolak dengan `'Tanggal transaksi tidak boleh melebihi hari ini.'` sebelum stok/mutasi berubah. Transaksi masa depan dulu langsung mengubah stok hari ini sehingga neraca laporan (`stok awal + arus ≠ stok akhir`) melenceng. Kolom `<input type="date" name="tanggal">` juga diberi `max` hari ini; `tanggal_expired` **tidak** dibatasi karena kedaluwarsa memang boleh di masa depan. Pengujian: `tests/tanggal_masa_depan_test.php`.
- **Rentang kolom `INTEGER` dibatasi di validasi** — `stok_minimum` pada `admin/produk_tambah.php` (termasuk mode ubah `?edit=`) divalidasi `FILTER_VALIDATE_INT` dengan `min_range => 0, max_range => 2147483647`; nilai `99999999999` ditolak dengan pesan ramah sebelum `INSERT`/`UPDATE`, sehingga tidak memicu `SQLSTATE[22003]`. `harga_beli`/`harga_jual` bertipe `NUMERIC(12,2)` dan sudah dibatasi `< 1e10`.
- **`PDOException` disaring dari `RuntimeException`** — seluruh handler admin dan `includes/mutasi.php` memakai `$e instanceof RuntimeException && !$e instanceof PDOException`. Detail `SQLSTATE` hanya dicatat ke `error_log()`; pengguna menerima pesan umum `'Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan.'` yang tidak pernah menampilkan teks mentah database.
- **Regresi otomatis** — `tests/validasi_error_db_test.php` menguji tanggal mustahil melalui handler nyata dan `catat_transaksi()`, `stok_minimum = 99999999999` melalui `admin/produk_tambah.php`, serta `PDOException` overflow INTEGER nyata yang harus di-*rollback* dan diganti pesan umum tanpa `SQLSTATE`.
- **Status akun diperiksa ulang setiap request (audit `USR-07`)** — setelah `wajib_login()`, `includes/auth.php` menjalankan `SELECT is_aktif, role AS peran FROM users WHERE id_user = ?`. Akun yang dinonaktifkan/dihapus langsung diputus: `$_SESSION = []`, cookie sesi dihapus, `session_destroy()`, lalu sesi baru singkat hanya menyimpan flash `'Akun Anda telah dinonaktifkan. Hubungi pemilik toko.'` dan redirect ke `auth/login.php`. Peran ikut disinkronkan bila berubah. Request `?potongan=1`/AJAX menerima **401 JSON** `{error, redirect}` — bukan potongan HTML login — sehingga `app.js` melakukan navigasi penuh.
- **Validasi pengguna di server (audit `USR-09`/`USR-10`)** — `admin/pengguna.php` menolak `nama` lebih dari 255 karakter (`nama_terlalu_panjang()`, `mb_strlen` bila tersedia) sebelum `INSERT`/`UPDATE`, dengan pesan `'Nama pengguna maksimal 255 karakter.'` alih-alih galat `VARCHAR(255)` dari PostgreSQL. `includes/query.php::ubah_password_pengguna()` kini mengembalikan `rowCount() > 0`, sehingga reset sandi untuk `id_user` yang tidak ada menampilkan `'Pengguna tidak ditemukan.'` tanpa `flash_ok`. Pengujian: `tests/pengguna_validasi_test.php`.
- **Header keamanan HTTP (audit `UMM-01`)** — `includes/session.php::mulai_sesi()` mengirim `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, dan `Content-Security-Policy: frame-ancestors 'self'` sebelum output apa pun (dengan penjaga `headers_sent()`). CSP halaman admin/publik yang dikirim setelahnya memuat `frame-ancestors 'self'` agar aturan anti-framing tidak hilang saat header CSP diganti.
- **Berkas internal tidak dapat diakses langsung (audit `AKS-02`)** — `.htaccess` root memasang `Options -Indexes`, memblokir `sql/`, `includes/`, `tests/`, `.git/` serta `*.sql`, `*.md`, `*.log`, `*.env`, `*.example` dengan **403**, dan mengarahkan `ErrorDocument 404` ke `404.php`. Pola `RewriteRule` relatif sehingga tetap benar di subfolder. Panduan Nginx ada di bagian *Pengerasan Server*.
- **Halaman 404 khusus (audit `UMM-02`)** — `404.php` mengirim `http_response_code(404)` dan merender halaman bergaya aplikasi (memakai kelas CSS yang sudah ada, tanpa CSS baru) dengan tombol kembali ke `index.php`/login, bukan halaman galat bawaan server. Pengujian: `tests/keamanan_http_test.php`.
- **Pembatasan percobaan login (audit `AUT-10`)** — `includes/login_limit.php` menyimpan penghitung gagal di tabel PostgreSQL `login_attempts` (`INSERT ... ON CONFLICT (attempt_key) DO UPDATE`) agar tidak bisa direset hanya dengan membuang cookie dan tetap konsisten antar-instance Vercel. Kunci = hash `strtolower(trim($username)) . '|' . $_SERVER['REMOTE_ADDR']` (header proxy tidak dipercaya). Setelah **5 kegagalan** dalam jendela **10 menit**, kunci aktif **15 menit (900 detik)**; `auth/proses_login.php` memeriksa kunci *sebelum* query dan `password_verify()`, sehingga password benar pun tetap ditolak dengan pesan `'Terlalu banyak percobaan login gagal. Coba lagi dalam N menit.'`. Login sukses menghapus baris kunci (`DELETE FROM login_attempts`). Bila `$pdo` tidak tersedia, penyimpanan jatuh ke JSON di `sys_get_temp_dir()` + `flock`. Pengujian: `tests/login_rate_limit_test.php` dan `tests/stateless_storage_test.php`.
- **Durasi cookie sesi mengikuti flag eksplisit (audit `AUT-20`)** — `includes/session.php` tidak lagi menebak "Ingat saya" dari keberadaan `$_COOKIE[session_name()]`: halaman login juga membuat cookie sementara (`lifetime=0`) untuk token CSRF, dan itulah yang dulu berubah menjadi cookie 30 hari setelah `session_regenerate_id(true)`. Cookie `lifetime` kini **2592000** hanya bila `mulai_sesi(true)` dipanggil atau `$_SESSION['_ingat_saya']` ada; selain itu **0** (session cookie biasa). `auth/proses_login.php` menyetel/menghapus flag tepat sebelum regenerasi ID sesi, dan sesi "Ingat saya" yang sudah berjalan menerbitkan ulang cookie 30 hari setiap request (sliding expiration). Pengujian: `tests/session_ingat_saya_test.php`.

## Mekanisme Kerja Autentikasi

- `includes/session.php::mulai_sesi(bool $ingat)` merupakan pintu tunggal inisialisasi sesi. Sesi disimpan di PostgreSQL melalui `SesiPostgres` (`session_set_save_handler`) bila DB + tabel `app_sessions` siap; tanpa DB, handler bawaan PHP dipakai sebagai fallback. Fungsi ini menetapkan flag keamanan `HttpOnly`, `SameSite=Lax`, penanda `secure` otomatis jika berjalan pada protokol HTTPS, serta masa aktif cookie 30 hari **hanya** jika opsi "Ingat saya" diminta secara eksplisit (argumen `$ingat` atau flag `$_SESSION['_ingat_saya']`); tanpa itu cookie tetap *session cookie* (`lifetime=0`) walau browser sudah membawa cookie sesi sementara. Tidak ada tabel token *remember-me* terpisah.
- `auth/proses_login.php` — Berjalan khusus metode POST → pengecekan token CSRF → pembatasan percobaan (5 gagal/10 menit per username+IP, kunci 15 menit) sebelum query → *prepared statement query* pada kolom `username` → verifikasi hash via `password_verify()` → penanganan pesan galat umum "Username atau password salah." (mencegah enumerasi akun) → pesan pembeda khusus untuk akun `is_aktif = false` → reset penghitung gagal → penyelarasan flag `$_SESSION['_ingat_saya']` dengan centang "Ingat saya" → regenerasi ID sesi `session_regenerate_id(true)` (baris ID lama dihapus dari `app_sessions`) → penyimpanan data `user_id`, `nama`, `peran`, `sesi_jaga` ke dalam variabel sesi → pembaruan kolom `last_login` → pengalihan rute lewat `beranda($peran)`: `pemilik` ke `admin/index.php`, `penjaga` ke `admin/cek_harga.php`.
- Kegagalan autentikasi akan dialirkan lewat *flash message* `$_SESSION['flash']` lalu dialihkan kembali ke formulir semula (pola PRG: *Post/Redirect/Get* guna mencegah aksi kirim ulang saat *refresh*).
- Berkas `includes/auth.php` mencegat pengguna tanpa sesi aktif dan mengarahkannya ke halaman login; `includes/akses.php` menambahkan `peran_sekarang()`, `beranda()`, dan `wajib_peran()` — halaman khusus pemilik mengembalikan akun penjaga ke berandanya sendiri disertai pesan singkat (bukan halaman 403 buntu). Sesi kerja (*shift*) **tidak memblokir** login; nilai `sesi_jaga` murni bersifat informatif.
- Token CSRF (`includes/csrf.php`) disematkan sebagai proteksi keamanan formulir login serta manipulasi form kategori/hapus.

---

## Masalah yang Diketahui (Known Issues)

| Masalah | Letak Berkas | Dampak |
|---|---|---|
| Hapus produk dengan riwayat mutasi ditolak | `admin/produk.php`, `sql/01_schema.sql` | FK `ON DELETE RESTRICT` menjaga audit stok; belum ada soft-delete/arsip, jadi produk lama tidak bisa dihapus permanen |
| Sesi opname tanpa selisih tidak muncul di Riwayat | `admin/stock_opname.php`, `includes/mutasi.php` | Riwayat khusus penyesuaian; sesi yang seluruh stoknya sesuai tidak menulis mutasi. Tambahkan tabel header opname bila audit sesi hitung penuh dibutuhkan |
| Diagram donat kondisi stok & indikator sesi jaga belum ada | `admin/index.php` | Dasbor sudah memuat tren batang 7 hari, terlaris, aktivitas, dan perlu restok; DASH-4/DASH-8 di PRD belum diimplementasikan |
| Thumbnail kartu produk memakai `object-fit: cover` | `assets/css/style.css` (`.thumb img`) | CSS memotong sisi berlebih agar kartu rapi; pratinjau unggah `.drop img` dan modal `.modal--gambar img` memakai `contain` agar foto utuh. Samakan bila ingin thumbnail utuh tanpa terpotong |
| Tata letak cetak masih minimal | `assets/css/style.css` (`@media print`) | Laporan tercetak sudah menyembunyikan sidebar/filter/tombol dan menampilkan semua baris, tetapi header kop surat, judul periode, dan ringkasan rekap belum ikut tercetak |
| Rasio kontras warna di bawah standar WCAG AA | `--primary #8B7CF6` (teks putih rasio ≈3.0:1), `--muted #8E8E99` di atas putih ≈3.2:1 | Keterbacaan visual layar; lihat catatan `DESIGN.md` §7 |
| Belum ada `:focus-visible` / `scope="col"` | `assets/css/style.css`, tabel `admin/*.php` | Navigasi keyboard tidak terlihat jelas; pembaca layar tidak mengumumkan hubungan judul-kolom |

## Tahapan Kerja Berikutnya

Disusun secara urut; penyelesaian tiga poin teratas akan membuka jalan untuk pengerjaan modul lainnya.

1. **✅ Integrasi Lapisan Basis Data — selesai** — `includes/query.php` menyediakan fungsi baca untuk produk, kategori, pemasok (+ pasokan & riwayat pemasok), pengguna, riwayat opname, mutasi terakhir, dasbor, serta rekap & riwayat laporan; array statis di `index.php` dan seluruh halaman `admin/*.php` sudah diganti query SQL. Indeks dasar dan indeks FK/filter ada di `sql/01_schema.sql`, dan `sql/03_seed_demo.sql` mengisi data contoh.
2. **✅ Penerapan Hak Akses (Otorisasi) — selesai** — `includes/auth.php` aktif di seluruh 12 halaman `admin/*.php`, `wajib_peran('pemilik')` dipasang di 9 halaman khusus pemilik (dasbor, produk, produk_tambah, kategori, stock_opname, pemasok, pemasok_tambah, laporan, pengguna), menu sidebar mengikuti peran (8 item vs 3 item), dan penjaga kini beranda di `admin/cek_harga.php`. Handler unduh CSV juga dijaga `wajib_peran('pemilik')` sebelum mengirim header berkas.
3. **✅ Pemroses Simpan Transaksi (POST) — selesai** — `includes/mutasi.php::catat_transaksi()` menjalankan satu *DB transaction*: kunci baris produk (`FOR UPDATE`), pembaruan stok, dan `INSERT` `mutasi_stok` per produk; nomor `BM-/BK-` dari *sequence* PostgreSQL (`bm_seq`, `bk_seq`), validasi server mencakup tanggal, pemasok, sesi, kuantitas > 0, serta `keluar ≤ stok`. Pesan sukses/gagal lewat *flash* (`.alert--ok` / `.alert`).
4. **✅ Halaman Cek Harga — selesai** — `admin/cek_harga.php` memuat pencarian SQL (`?q=`), *chip* kategori (`?kategori=`), paginasi 5 baris, kartu harga jual + status + `<progress>` stok (skala 3× minimum), jumlah hasil, keadaan kosong, dan tombol pintas ke Barang Keluar. Pencarian/paginasi berjalan lewat AJAX partial swap; tanpa JavaScript tetap berfungsi sebagai GET biasa.
5. **✅ Stock Opname — selesai** — `admin/stock_opname.php` memuat lembar hitung fisik dari DB (paginasi 10 baris), filter kategori/pencarian lewat GET, ringkasan Sesuai/Berselisih/Belum, validasi catatan wajib saat selisih, dan aksi "Simpan Penyesuaian". `includes/mutasi.php::catat_opname()` mengunci baris produk, memperbarui stok, dan menulis mutasi `opname` bernomor `SO-####` (jumlah bertanda) dalam satu DB transaction; `query.php::riwayat_opname()` menampilkan riwayat per nomor.
6. **✅ Laporan Persediaan — selesai** — `admin/laporan.php` memilih periode (hari ini / 7 hari / bulan ini / bulan lalu / kustom `dari`–`sampai`), jenis mutasi, kategori, dan pencatat; nilai filter dipertahankan di form setelah submit. `query.php::ambil_rekap_mutasi()` menghitung total transaksi, masuk, keluar (+ rincian terjual/rusak/kedaluwarsa), penyesuaian, nominal, stok awal (`DISTINCT ON` stok terakhir sebelum `$dari`), dan stok akhir; `ambil_riwayat_mutasi()` menampilkan pergerakan (JOIN produk/kategori/users/pemasok) dengan paginasi SQL 7 baris (`?hal=`) dan mode cetak `?semua=1` yang memuat seluruh baris. `?unduh=csv` mengalirkan seluruh baris terfilter sebagai CSV UTF-8 (BOM) dengan otorisasi pemilik; tombol "Cetak" memakai `@media print`.
7. **✅ Dasbor & Master Data — selesai** — Dasbor menampilkan kartu masuk/keluar hari ini (pembanding kemarin), nilai persediaan, kerugian bulan ini, tren 7 hari, terlaris bulan ini, aktivitas terbaru, dan panel perlu restok. Pemasok (`admin/pemasok.php`, `admin/pemasok_tambah.php`): grid kartu, cari client-side, panel detail, tambah/ubah. Pengguna (`admin/pengguna.php`): tab peran, tambah penjaga, ubah profil, atur ulang sandi, sakelar aktif. **Belum:** diagram donat kondisi stok dan indikator sesi jaga.
8. **✅ CRUD Produk + Foto + Ekspor — selesai** — `admin/produk_tambah.php` menyimpan/memperbarui produk, kode `PRD-###` dari MAX + advisory lock, kategori DB, validasi harga/stok, serta foto JPG/PNG/WEBP ≤2 MB dengan *smart resize* klien (maks 1000px, kualitas 85%, WebP) dan *fallback* GD server. `admin/produk.php` menyediakan ubah (`?edit=`), hapus (POST + CSRF + konfirmasi), dan ekspor CSV (`?ekspor=csv`) dengan filter aktif. Hapus produk bermutasi tetap ditolak FK.
9. **Penyempurnaan Akhir (*Finishing*)** — penanganan tampilan saat data kosong dan pesan galat, optimasi tampilan responsif layar ponsel untuk halaman admin, visualisasi fokus navigasi keyboard (*focus-visible*), `scope="col"` + *skip link*, perbaikan kontras rasio warna, serta kop dan ringkasan rekap pada tata letak cetak laporan.

## Daftar Periksa Pengujian Manual

Telah diuji dan diverifikasi langsung pada basis data lokal `sembako_a1` (menggunakan server internal PHP + curl):

- [x] Perintah `php -l` lolos tanpa galat sintaks pada seluruh file auth dan session
- [x] Pemanggilan `mulai_sesi(true)` berhasil mengatur atribut `lifetime=2592000`, `httponly=true`, `samesite=Lax`
- [x] Input kata sandi salah → memunculkan peringatan "Username atau password salah." dan kembali ke form login
- [x] Input *username* tidak terdaftar → memunculkan pesan peringatan identik (tidak membocorkan keberadaan akun)
- [ ] Lupa password dengan email tidak terdaftar atau akun nonaktif → pesan generik yang sama "Jika email terdaftar dan aktif, kode verifikasi akan dikirim." dan tidak ada email terkirim (anti-enumerasi)
- [ ] Kode OTP pemilik terverifikasi → dialihkan ke `admin/pengguna.php?reset=<id>`, form reset password terbuka, dan pop-up "Segera ganti password Anda" muncul sekali
- [x] Akun `sri` berhasil dialihkan ke `admin/index.php`; akun `ilham` dialihkan ke `admin/cek_harga.php`
- [x] Login dengan akun nonaktif (`is_aktif = false`) → memunculkan pesan "Akun ini dinonaktifkan. Hubungi pemilik toko."
- [x] Nilai `last_login` berhasil diperbarui di basis data saat login sukses
- [x] Opsi "Ingat saya" tercentang → menghasilkan cookie berumur `Max-Age=2592000`; tanpa centang → cookie sesi biasa
- [x] Aksi logout → sesi dihapus total dan browser dialihkan kembali ke formulir login
- [x] Pengiriman POST ke `proses_login.php` tanpa menyertakan token CSRF → otomatis ditolak dengan galat status 403
- [x] `sql/01_schema.sql` + `sql/03_seed_demo.sql` dijalankan ulang → 8 kategori, 8 produk, 3 pemasok, kolom email, dan seluruh indeks (dasar + filter) tersedia
- [x] Kelima halaman data (`index.php`, `admin/produk.php`, `admin/kategori.php`, `admin/barang_masuk.php`, `admin/barang_keluar.php`) merespons 200 tanpa `Fatal error`/`Warning` dan menampilkan data dari DB
- [x] `admin/produk.php` menampilkan "Menampilkan 1–5 dari 8 produk"; `?hal=2` bergeser ke baris berikutnya; `?q=indomie` menyaring satu produk
- [x] `admin/kategori.php` menampilkan "8 kategori · 8 produk" (jumlah produk sama dengan `SELECT count(*) FROM produk`)
- [x] Basis data dikosongkan (`TRUNCATE produk, kategori, pemasok CASCADE`) → semua halaman tetap 200 dengan pesan "Tidak ada produk/kategori yang cocok", bukan galat; data contoh dikembalikan setelahnya
- [x] Tanpa login, kesebelas URL `admin/*.php` → `302 ../auth/login.php`
- [x] Akun penjaga: 8 halaman khusus pemilik → `302 admin/cek_harga.php`; `barang_masuk`, `barang_keluar`, `cek_harga` → `200`
- [x] Akun pemilik: seluruh 11 halaman → `200`
- [x] Sidebar menampilkan 8 tautan untuk pemilik dan 3 tautan untuk penjaga (tautan `pengguna.php` tidak ada), label peran "Pemilik Toko"/"Penjaga Toko"
- [x] Flash "Halaman ini hanya untuk pemilik toko." tampil sekali lalu hilang setelah muat ulang
- [x] Penjaga yang sudah login membuka `auth/login.php` → `302 admin/cek_harga.php`; pemilik → `302 admin/index.php` (tidak ada loop)
- [x] Barang masuk 2 produk sekaligus → `BM-0001` dipakai kedua baris, stok masing-masing bertambah, `stok_sebelum`/`stok_sesudah` benar, flash "Barang masuk BM-0001 tersimpan: 2 produk · 8 unit."
- [x] Simpan berikutnya → `BM-0002` (nomor tidak dipakai ulang)
- [x] Barang keluar 2 baris → `BK-0001`, alasan tersimpan huruf kecil (`terjual`, `rusak`), stok berkurang
- [x] Keluar melebihi stok → ditolak "Jumlah keluar melebihi stok … (N tersisa)", `count(mutasi_stok)` dan stok tidak berubah
- [x] Semua jumlah 0 → ditolak "Isi jumlah minimal satu barang."
- [x] POST tanpa token CSRF → `403`, tidak ada baris tersimpan
- [x] Produk ganda dalam satu kiriman → digabung jadi satu baris mutasi (jumlah dijumlahkan)
- [x] Pemilik dan penjaga sama-sama dapat menyimpan transaksi; tanggal tidak valid (`26-10-2026`) dan alasan asing ditolak dengan flash
- [x] Data uji dibersihkan setelah pengujian (`DELETE FROM mutasi_stok`, stok dikembalikan ke nilai seed, `setval` sequence ke 1)
- [x] Stock Opname: GET menampilkan produk halaman pertama (10 baris), ringkasan awal sesuai data, dan 8 kategori; penjaga → `302 admin/cek_harga.php`
- [x] Stock Opname campuran: 2 selisih (+2 dan −1), 1 produk sesuai, sisanya kosong → `SO-0001` dipakai kedua baris, `jumlah` bertanda, `stok_sebelum`/`stok_sesudah` benar, produk yang sesuai tidak menulis mutasi
- [x] Stock Opname tanpa catatan pada baris selisih → `200` + pesan "Catatan wajib diisi …", isian fisik dipertahankan, stok dan jumlah mutasi tidak berubah
- [x] Stock Opname tanpa selisih → flash "Tidak ada selisih", tidak memakai nomor SO baru; fisik negatif dan formulir kosong ditolak; POST tanpa CSRF → `403`
- [x] Riwayat opname memuat satu grup `SO-0001`, jumlah item penyesuaian, dan total selisih; data uji lalu dibersihkan (`DELETE` mutasi opname, stok 4/5 dikembalikan, `setval('so_seq', 1, false)`)
- [x] Logika `app.js` diuji dengan Edge headless: status `Sesuai`/`Selisih`/`Belum`, selisih bertanda, `required` pada catatan selisih, dan ringkasan mengikuti hasil filter server
- [x] `php tests/opname_test.php` → `OK: stock opname`; produk uji dihapus, mutasi uji bersih, `so_seq` kembali `1, false`
- [x] `php tests/expired_fefo_test.php` → `OK: batch expired FEFO`; dua batch beda tanggal, pemotongan FEFO, dan pantauan expired terverifikasi, data uji dibersihkan
- [x] `php tests/pemasok_hapus_test.php` → `OK: hapus pemasok`; pemasok tanpa riwayat terhapus, pemasok ber-riwayat mutasi ditolak dengan pesan ramah, data uji dibersihkan
- [x] `php tests/validasi_error_db_test.php` → `OK: validasi tanggal, stok minimum, dan penyaringan PDOException`; tanggal `2026-13-45`/`2026-02-30` ditolak "Tanggal tidak valid.", `stok_min=99999999999` ditolak tanpa `SQLSTATE`, dan overflow INTEGER nyata di-*rollback* dengan pesan umum
- [x] Audit `BM-05`/`PRD-14` tertutup: input tanggal mustahil dan `stok_minimum` di luar `0`–`2.147.483.647` ditolak di antarmuka dengan pesan ramah; detail `SQLSTATE` hanya muncul di `error_log()` server
- [x] `php tests/sesi_nonaktif_test.php` → `OK: sesi akun nonaktif diputus`; sesi penjaga aktif lolos dan peran tersinkron, setelah `is_aktif=false` request berikutnya `302` ke login tanpa `user_id`, sesi lama tidak dapat dipakai, dan request AJAX/potongan menerima `401` JSON tanpa HTML login
- [x] `php tests/login_rate_limit_test.php` → `OK: rate limit login`; 5 gagal berturut-turut mengunci username+IP di `login_attempts`, percobaan ke-6 dengan password benar tetap ditolak dengan sisa waktu, dan login sukses sebelum batas menghapus record kunci; data uji dibersihkan
- [x] `php tests/stateless_storage_test.php` → `OK: stateless session & rate limit PostgreSQL`; `write`/`read`/`destroy`/`gc` handler `app_sessions` bekerja, `session_regenerate_id(true)` menghapus ID lama, payload sama <60 detik tidak menulis ulang (≥60 detik memperbarui `last_activity`), baris kosong pengunjung baru tidak dibuat tetapi pengosongan sesi lama tetap tersimpan, dan rate limit terkunci pada kegagalan ke-5 lalu terhapus saat reset
- [x] `php tests/storage_test.php` → `OK: URL foto lokal/Supabase, header auth, diagnostik error_log, dan tidak ada akses foto langsung`; URL lokal memakai `$basePrefix`, URL Supabase dikembalikan apa adanya, `sb_secret_...` hanya `apikey` sedangkan `eyJ...` memakai `Authorization: Bearer`, kegagalan HTTP menulis status + potongan respons ke `error_log` tanpa membocorkan key, dan tidak ada `move_uploaded_file`/`assets/img/produk` langsung di luar `includes/storage.php`
- [x] `php tests/vercel_config_test.php` → `OK: 1 fungsi Vercel, blokir 403, front controller whitelist/404, dan cookie secure HTTPS`; tepat satu build `vercel-php` (`api/index.php`) + satu `@vercel/static` (`assets/**`), `regions` = `["sin1"]`, `api`/`sql`/`includes`/`tests`/`vendor`/dotfile/ekstensi sensitif diblokir 403, `/favicon.ico` dibalas 204 + `Cache-Control` sebelum `handle: filesystem`, `/assets(/.*)?` yang tidak ada dibalas 404 setelah filesystem, semua `routes[].src` valid RegExp JavaScript (tanpa `(?i)`), seluruh halaman dipetakan ke `/api/index.php?_rute=...`, whitelist menolak traversal/null byte/subfolder, eksekusi root tiruan menyesuaikan `SCRIPT_NAME`/`SCRIPT_FILENAME` dan status 404, salinan `api/index.php` di proses terpisah membuktikan `require` top-level membuat variabel halaman terlihat via `$GLOBALS`, `koneksi.php` yang dimuat di dalam fungsi mengisi `$GLOBALS['pdo']`, dan `x-forwarded-proto: https` mengaktifkan cookie `Secure`
- [x] `php -l` bersih untuk `includes/db.php`, `includes/session.php`, `includes/storage.php`, `includes/login_limit.php`, `tests/stateless_storage_test.php`, `tests/storage_test.php`, dan `tests/vercel_config_test.php`
- [x] `php tests/session_ingat_saya_test.php` → `OK: durasi cookie "Ingat saya"`; login tanpa centang tetap `lifetime=0` (tanpa `Max-Age`/`Expires`) walau sudah ada cookie sesi dari halaman login, request berikutnya tetap `0`, dan login dengan centang mengirim `Max-Age=2592000` yang bertahan pada request berikutnya
- [x] `php tests/tanggal_masa_depan_test.php` → `OK: tolak transaksi bertanggal masa depan`; besok/`2030-01-01` ditolak pada masuk, keluar, dan opname tanpa mengubah stok atau menambah `mutasi_stok`; hari ini & kemarin diterima; `tanggal_expired` 2030 pada barang masuk tetap tersimpan
- [x] `php -l` bersih untuk `includes/session.php`, `auth/proses_login.php`, dan `tests/session_ingat_saya_test.php`
- [x] `php -l` bersih untuk `includes/login_limit.php`, `auth/proses_login.php`, dan `tests/login_rate_limit_test.php`
- [x] `php -l includes/auth.php` bersih setelah penambahan verifikasi status akun per request
- [x] `php -l` bersih untuk `includes/mutasi.php`, `admin/barang_masuk.php`, `admin/barang_keluar.php`, `admin/produk_tambah.php`, `admin/stock_opname.php`, `admin/pemasok_tambah.php`, `admin/pengguna.php`, `tests/validasi_error_db_test.php`, dan `tests/tanggal_masa_depan_test.php`
- [x] Seed `BM-SEED`: 4 batch contoh tersisip untuk 4 produk pertama Stock Opname; Dasbor menampilkan badge Expired/Hampir Expired dan Stock Opname menampilkan indikator unit expired
- [x] `php -l` bersih untuk `includes/mutasi.php`, `includes/query.php`, `admin/index.php`, `admin/stock_opname.php`, `admin/pemasok.php`, `tests/expired_fefo_test.php`, dan `tests/pemasok_hapus_test.php`
- [x] Cek Harga: 8 kartu tampil untuk kedua peran; `?q=indomie` → 1 kartu/"1 hasil"; `?kategori=2` → hanya Minyak, chip aktif + `aria-current`; kombinasi `q`+`kategori` bekerja
- [x] Cek Harga: kata kunci tanpa hasil → 0 kartu, "0 hasil", pesan kosong tampil; `?q=<script>` ter-*escape* (tidak ada HTML mentah)
- [x] Cek Harga: status/minimum benar (Bimoli 2/min 12 → Menipis + `text-warning`, `progress max=36 value=2`; Beras → Tersedia + `text-primary`); tidak ada atribut `style=` (CSP)
- [x] Cek Harga: uji Node (`test_cari.js`) membuktikan penyaringan kartu, jumlah hasil, dan keadaan kosong diperbarui tanpa muat ulang
- [x] Tambah Produk: GET menampilkan preview `PRD-072` dan 8 opsi kategori dari DB; penjaga → `302 admin/cek_harga.php`
- [x] Tambah Produk tanpa foto → `302 produk.php`, flash "Produk PRD-072 tersimpan.", baris DB benar (stok 0, harga 1500.00, foto NULL)
- [x] Tambah Produk berikutnya → `PRD-073` (nomor tidak bentrok)
- [x] Tambah Produk + PNG → berkas acak di `assets/img/produk/`, kolom `foto` terisi, katalog `index.php` menampilkan gambar
- [x] Isian tidak valid (nama kosong, kategori 999, harga negatif/bukan angka, stok minimum pecahan) → `200` + pesan `.alert`, nilai valid dipertahankan, tidak ada baris baru
- [x] Foto `.png` berisi teks dan berkas > 2 MB → ditolak dengan pesan, tidak ada baris/berkas tersimpan
- [x] Katalog `index.php`: foto 600×600 tampil terpotong rapi dalam thumbnail 158px (`object-fit: cover`), nama/harga tidak tertutup; berkas foto dihapus → kembali ke ikon placeholder; `src` memakai `$base`
- [x] Paginasi SQL Produk/Kategori: 11 produk → 5+5+1 dengan footer 1–5/6–10/11–11; pindah halaman lewat AJAX tanpa reload penuh; cari `aqua` → 1 baris + nav tersembunyi; `zzz` → footer 0 produk; 8 kategori → 5+3
- [x] Ubah Produk: `?edit=<id>` mengisi nama/kategori/harga/stok minimum dari DB, kode tetap, 8 kategori, foto lama tampil; ID palsu → `302 produk.php`
- [x] Ubah Produk tanpa foto → `302`, flash "diperbarui", kode/stok/foto tetap meski field stok palsu dikirim; ganti gambar → berkas baru tersimpan dan berkas lama terhapus; foto palsu ditolak
- [x] Ubah Produk tidak valid (nama kosong, kategori 999, harga `abc`) → `200`, 3 `.alert`, DB tidak berubah; POST tanpa CSRF → `403`
- [x] Hapus Produk: POST + CSRF + konfirmasi → baris & foto terhapus + flash sukses; produk dengan baris `mutasi_stok` → ditolak dengan flash, baris/foto tetap; penjaga → `302 cek_harga.php`
- [x] POST tanpa CSRF → `403`; baris & berkas uji dibersihkan setelah pengujian
- [x] Kategori: tambah kategori baru → flash "Kategori … tersimpan" dan opsi muncul di form produk; ubah nama/deskripsi → tabel langsung berubah; hapus kategori yang masih punya produk → ditolak
- [x] Pemasok: grid menampilkan avatar inisial + "Pasokan terakhir" + "N× bulan ini"; `?id=` membuka panel detail (kontak, telepon, alamat, pasokan bulan ini, riwayat BM); tambah pemasok → baris baru dan panel detail terbuka; telepon `abc` → flash galat
- [x] Pengguna: tab Semua/Admin/Penjaga menghitung jumlah per peran; tambah penjaga → dapat login; username ganda → ditolak; sandi < 8 → ditolak; atur ulang sandi → sandi lama gagal, baru berhasil; sakelar aktif → akun nonaktif gagal login; menonaktifkan akun sendiri → ditolak
- [x] `php tests/pengguna_validasi_test.php` → `OK: validasi nama pengguna & reset sandi`; nama 300 karakter ditolak pada tambah **dan** ubah dengan pesan `'Nama pengguna maksimal 255 karakter.'` tanpa galat basis data, reset `id_user=999999` → `'Pengguna tidak ditemukan.'` tanpa `flash_ok`, dan reset pengguna sah tetap sukses; akun uji dihapus
- [x] `php -l` bersih untuk `admin/pengguna.php`, `includes/query.php`, dan `tests/pengguna_validasi_test.php`
- [x] `php tests/keamanan_http_test.php` → `OK: header keamanan, 404, dan .htaccess`; `auth/login.php` dan `404.php` mengirim `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, serta CSP memuat `frame-ancestors 'self'`; `404.php` berstatus **404** tanpa galat PHP; `.htaccess` memuat `Options -Indexes`, blokir `sql`/`includes`/`tests`/`.git`, dan ekstensi `*.md`/`*.sql`
- [x] `php -l` bersih untuk `404.php`, `includes/session.php`, `includes/header_admin.php`, `includes/header_public.php`, dan `tests/keamanan_http_test.php`
- [x] `php tests/konfigurasi_env_test.php` → `OK: konfigurasi environment, koneksi SSL, dan SMTP`; parser membaca `KEY=value`, kutip tunggal/ganda, komentar penuh/sebaris; `.env` tidak menimpa `getenv()` sistem; DSN memuat `sslmode`, `ATTR_EMULATE_PREPARES=false`, dan `SMTP_*` terbaca dari environment
- [x] `php -l` bersih untuk `includes/env.php`, `includes/koneksi.php`, `includes/mailer.php`, dan `tests/konfigurasi_env_test.php`
- [x] Seluruh tes di `tests/*_test.php` (termasuk 12 tes lama) lulus tanpa regresi setelah migrasi env
- [x] Laporan: `?periode=bulan` (bawaan) menampilkan rekap bulan berjalan; `?periode=hari`, `7hari`, `lalu`, dan `kustom&dari=…&sampai=…` mengubah rentang; `jenis`, `kategori`, `pencatat` tersaring dan tetap `selected` setelah submit
- [x] Laporan: rekap memenuhi `stok_awal + masuk − keluar + penyesuaian = stok_akhir`; filter kosong → baris "Tidak ada pergerakan stok pada filter ini"
- [x] Laporan: `?unduh=csv` → `Content-Type: text/csv; charset=UTF-8` + `Content-Disposition: attachment; filename="laporan-mutasi-…-sd-….csv"`, diawali BOM `EF BB BF`, baris sesuai filter; penjaga/tanpa login → dialihkan, bukan men-download
- [x] Laporan: nilai tanggal tidak valid (`2026-02-30`, `2026-1-3`, `<script>`) jatuh ke bawaan dan tidak mengubah query
- [x] `php -l` bersih untuk `admin/laporan.php` dan `includes/query.php` setelah penambahan modul laporan
- [x] Validasi duplikat/konkurensi (DUP-06/07/09/11/12/13/14/17/20): `username_sudah_dipakai()` dan login memakai `LOWER(username)`; `admin/pemasok_tambah.php` menolak duplikat 4 kolom baik tambah maupun ubah (`LOWER(TRIM(...))`, isian form tetap terjaga) dan tetap menyimpan nama serupa dengan peringatan; `admin/produk_tambah.php`, `admin/kategori.php`, dan `admin/pemasok_tambah.php` memakai transaksi + `pg_advisory_xact_lock()` dan menangkap SQLSTATE `23505` sebagai pesan validasi; `sql/01_schema.sql` memasang `idx_users_username_lower_unique`, `idx_produk_nama_lower_unique`, `idx_kategori_nama_lower_unique`, dan `idx_pemasok_identik_unique`
- [x] Idempotensi form (DUP-17/20): `form_token_buat()`/`form_token_konsumsi()` di `includes/session.php` menyimpan set token aktif per form dan menghapusnya sekali pakai; `admin/barang_masuk.php` dan `admin/barang_keluar.php` mencantumkan hidden `form_token` dan menolak POST kedua dengan pesan "transaksi sudah diproses"; `assets/js/app.js` menonaktifkan tombol submit pada form POST agar klik berulang di koneksi lambat tidak mengirim request ganda (tanpa perubahan CSS/markup tampilan)
- [x] `php tests/duplikat_konkurensi_test.php` → `OK: duplikat username/pemasok, constraint unik, dan token idempotensi`; login `LOWER(username)` berhasil untuk huruf besar/kecil, duplikat pemasok saat ubah ditolak, nama serupa tetap tersimpan dengan peringatan, keempat indeks unik menolak baris kembar (23505), dan POST kedua barang masuk/keluar dengan token terpakai tidak menambah `mutasi_stok`
- [x] `php tests/keamanan_http_test.php` (UNIT-01) lulus: loop tunggu kesiapan server memakai `try/catch (Throwable)` sehingga exception koneksi sebelum server siap tidak menggagalkan skrip
- [x] `php -l` bersih untuk seluruh berkas yang diubah dan **17/17** skrip `tests/*_test.php` lulus
- [ ] Pengujian fungsionalitas pencarian katalog publik, filter *chip*, pengurutan ketersediaan, serta paginasi
- [ ] Validasi Barang Keluar sisi klien: kontrol stepper dilarang melampaui sisa stok; sisa stok berubah warna merah jika bernilai ≤ 0

Tambahan pemeriksaan untuk optimasi terbaru (belum dijalankan penuh):

- [ ] Pagination SQL semua daftar: `?hal=` di `produk.php`, `kategori.php`, `cek_harga.php`, `barang_masuk.php`, `barang_keluar.php` (5 baris) dan `stock_opname.php` (10 baris) menjepit halaman di luar jangkauan ke halaman terakhir
- [ ] Pencarian `ILIKE` aman: `?q=%` dan `?q=_` tidak menjadi wildcard bebas; `?q=<script>` tetap ter-*escape*
- [ ] AJAX partial swap: klik nomor halaman hanya menukar `[data-paginasi-ajax]`, `history.pushState` berubah, tombol back/forward bekerja, dan `scrollIntoView({ behavior: 'smooth' })` hanya berjalan saat kontainer di luar viewport
- [ ] Draft transaksi: isi jumlah barang di halaman 1, pindah ke halaman 2, kembali → nilai pulih; produk dari halaman lain ikut terkirim lewat input tersembunyi; draft terhapus setelah simpan sukses
- [ ] Smart resize foto: berkas 3000×2000 >200 KB menjadi WebP maksimal 1000px; berkas ≤1000px & ≤200 KB tidak dikompres ulang; bila `imagewebp` tidak tersedia server memakai PNG/JPG atau menyimpan asli
- [ ] Ekspor produk `?ekspor=csv` menghormati `?q=`/`?kategori=` dan mengirim CSV ber-BOM
- [ ] `php tests/opname_test.php` dan `php tests/otp_test.php` lolos
