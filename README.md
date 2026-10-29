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
| Ahmad Sultan Zaky | Back-End Developer |
| Tegar Putra Pratama | Front-End Developer |
| Satria Rizky Ramadhan | UI/UX Designer |

Mata kuliah terintegrasi: Manajemen Proyek, Desain dan Pemrograman Web, Basis Data Lanjut, Sistem Informasi Manajemen.

---

## Status Proyek

Front-end hampir seluruhnya selesai. Basis data PostgreSQL menopang modul login, lapisan baca halaman (produk, kategori, pemasok, mutasi hari ini), otorisasi per peran, **pencatatan transaksi barang masuk/keluar** (stok + `mutasi_stok` dalam satu transaksi DB, nomor `BM-/BK-` otomatis), **halaman Cek Harga** untuk penjaga, **tambah, ubah, dan hapus produk** (kode `PRD-###` otomatis + unggah foto), serta **Stock Opname** (lembar hitung fisik, penyesuaian `SO-####`, riwayat). Yang belum ada: ekspor produk, penyimpanan formulir kategori, modul pemasok/laporan/pengguna, dan dasbor dinamis.

| Bagian | Kondisi |
|---|---|
| Desain sistem (`assets/css/style.css`) | ✅ Lengkap — token visual, tata letak, seluruh komponen |
| Katalog publik (`index.php`) | ✅ Antarmuka berfungsi — data dari PostgreSQL; pencarian, filter kategori, pengurutan ketersediaan, paginasi |
| Alur Login & Autentikasi | ✅ Terverifikasi menyeluruh dengan PostgreSQL (`auth/proses_login.php`, `includes/session.php`) |
| Data Produk (`admin/produk.php`) | ✅ Tabel, cari, filter DB, paginasi client-side; ubah/hapus berfungsi (hapus ditolak bila ada riwayat mutasi); ekspor belum |
| Kategori (`admin/kategori.php`) | ⚠️ Daftar + jumlah produk dari DB, paginasi client-side; panel tambah/ubah belum menyimpan |
| Tambah/Ubah Produk (`admin/produk_tambah.php`) | ✅ Simpan & perbarui DB — kode `PRD-###` otomatis, 8 kategori DB, foto JPG/PNG ≤2 MB bisa diganti; ekspor belum |
| Barang Masuk / Keluar | ✅ Tersimpan ke DB — satu transaksi per formulir, stok produk diperbarui, baris `mutasi_stok` tercatat, nomor `BM-/BK-` dari *sequence* PostgreSQL |
| Dasbor (`admin/index.php`) | ⚠️ Menampilkan angka statis (120 / 86 / 248) |
| Stock Opname (`admin/stock_opname.php`) | ✅ Lembar hitung fisik, ringkasan status, penyesuaian `SO-####`, riwayat per nomor |
| Pemasok, Laporan, Pengguna | ⛔ Masih berupa kerangka kosong (hanya judul) |
| Cek Harga (halaman utama penjaga) | ✅ Pencarian live + fallback GET, *chip* kategori, kartu harga/stok/status, batang stok, tombol pintas Barang Keluar |
| Aksi Ubah/Hapus produk + ganti foto | ✅ Berfungsi — ubah lewat `?edit=`, hapus POST + CSRF dengan konfirmasi; hapus produk bermutasi ditolak |
| Ekspor data produk (CSV) | ❌ Belum dibangun |
| Pembatasan menu berbasis peran / Otorisasi per halaman | ✅ Aktif — `includes/auth.php` + `includes/akses.php`, menu 8 item (pemilik) / 3 item (penjaga) |

---

## Tumpukan Teknologi (Tech Stack)

- **PHP 8.1+** native — tanpa framework, tanpa Composer, tanpa *template engine*
- **PostgreSQL 14+** via ekstensi PDO (`pdo_pgsql`)
- **Vanilla CSS** (satu berkas stylesheet, memanfaatkan CSS *custom properties*) dan **vanilla JS** (tanpa tahapan *build*, tanpa npm)
- Tipografi Plus Jakarta Sans via Google Fonts
- 27 ikon SVG bawaan di direktori `assets/component/`

## Kebutuhan Sistem

| Kebutuhan | Keterangan |
|---|---|
| PHP ≥ 8.1 | Ekstensi `pdo_pgsql` dan `pgsql` aktif |
| PostgreSQL ≥ 14 | Lokal maupun server, port standar 5432 |
| Peramban (Browser) | Berjalan baik pada browser Android dan laptop; responsif hingga resolusi lebar minimal 360px |
| Node.js / Composer | **Tidak diperlukan** |

## Struktur Direktori

```
.
├── index.php                 Katalog publik (tanpa login)
├── PRD.md                    Spesifikasi kebutuhan produk
├── DESIGN.md                 Desain sistem & panduan konvensi UI
├── admin/                    Halaman terproteksi (login + pembatasan peran aktif)
│   ├── index.php             Dasbor (khusus pemilik)
│   ├── produk.php            Daftar master produk (khusus pemilik)
│   ├── produk_tambah.php     Tambah/ubah produk + unggah foto (khusus pemilik)
│   ├── kategori.php          Daftar kategori + panel tambah/ubah (khusus pemilik)
│   ├── barang_masuk.php      Pencatatan barang masuk
│   ├── barang_keluar.php     Pencatatan barang keluar
│   ├── cek_harga.php         Cek harga & stok (beranda penjaga)
│   ├── stock_opname.php      Lembar hitung + penyesuaian stok (khusus pemilik)
│   ├── pemasok.php           Halaman cadangan (placeholder)
│   ├── laporan.php           Halaman cadangan (placeholder)
│   └── pengguna.php          Halaman cadangan (placeholder)
├── auth/
│   ├── login.php             Formulir login
│   ├── proses_login.php      Pemroses login (POST, CSRF, password_verify)
│   └── logout.php            Pembersihan sesi & penghapusan cookie
├── includes/
│   ├── session.php           Inisialisasi sesi (konfigurasi cookie, fitur ingat-saya)
│   ├── header_admin.php      Kerangka admin: sidebar, kartu profil, CSP
│   ├── header_public.php     Kerangka publik: logo + tombol "Masuk Petugas"
│   ├── footer.php            Penutup tag halaman, pemanggilan file app.js
│   ├── auth.php              Pemeriksa login (wajib di-include di awal file admin)
│   ├── akses.php             Aturan peran: peran_sekarang(), beranda(), wajib_peran()
│   ├── csrf.php              Helper token pengaman CSRF
│   ├── helpers.php           Fungsi bantuan: $base, e(), status_stok(), rupiah(), ikon()
│   ├── koneksi.php           Koneksi PDO ke PostgreSQL
│   ├── mutasi.php            Penyimpanan transaksi: catat_transaksi(), catat_opname(), baris_dari_post(), nomor_transaksi()
│   ├── pagination.php        Komponen tombol paginasi server-side (katalog publik)
│   └── query.php             Fungsi baca data: ambil_produk(), ambil_produk_id(), ambil_kategori(), ambil_pemasok(), riwayat_opname(), mutasi_terakhir()
├── assets/
│   ├── css/style.css         Seluruh aturan styling dan desain sistem
│   ├── js/app.js             Logika stepper, hitung stok, live filter, preview foto
│   ├── img/produk/           Berkas foto produk hasil unggahan (nama acak)
│   └── component/*.svg       Koleksi aset ikon SVG
├── sql/
│   ├── 01_schema.sql         Skema struktur 5 tabel utama + indeks + sequence nomor transaksi
│   ├── 02_seed.sql           Data awal 2 akun default (membutuhkan modul pgcrypto)
│   └── 03_seed_demo.sql      Data contoh: 8 kategori, 8 produk, 3 pemasok
├── tests/
│   └── opname_test.php       Cek integrasi catat_opname() (produk uji dibersihkan otomatis)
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

   Skema bersifat idempoten (`IF NOT EXISTS`). Jika basis data sudah dibuat sebelum tahap transaksi/opname, jalankan ulang `psql -d sembako_a1 -f sql/01_schema.sql` untuk menambahkan *sequence* `bm_seq`/`bk_seq`/`so_seq`.

2. **Hubungkan konfigurasi aplikasi** — sesuaikan berkas `includes/koneksi.php`:

   ```php
   $host = "localhost";
   $port = "5432";
   $db   = "sembako_a1";
   $user = "...";
   $pass = "...";
   ```

   Salinan saat ini dikonfigurasi ke database `sembako_a1` dengan kredensial lokal pengguna `postgres`. Sesuaikan keempat variabel tersebut jika dijalankan pada komputer lain; kegagalan koneksi akan otomatis mengarahkan ke halaman pesan kesalahan 500 "layanan sedang tidak tersedia" secara terstruktur (bukan menampilkan *stack trace* mentah).

3. **Jalankan web server lokal**

   ```bash
   php -S localhost:8000
   ```

   Buka URL <http://localhost:8000> untuk mengakses katalog belanja publik, atau <http://localhost:8000/auth/login.php> untuk login petugas toko. Aplikasi juga dapat dijalankan dalam subfolder lokal — berkas `includes/helpers.php` telah dirancang untuk menentukan variabel jalur dasar (`$base`) secara otomatis.

4. **Data Akun Bawaan (Seed)**

   | Username | Password | Peran | Sesi Kerja |
   |---|---|---|---|
   | `sri` | `sri12345` | pemilik (admin) | semua sesi |
   | `ilham` | `ilham12345` | penjaga | malam |

   Kombinasi *hash* password dibuat menggunakan perintah `crypt(..., gen_salt('bf'))`, yang sepenuhnya kompatibel dengan fungsi bawaan PHP `password_verify()`. Segera perbarui kedua sandi ini sebelum memamerkan aplikasi ke pihak luar.

### Pemetaan Rute Halaman

| URL | Hak Akses | Status Fungsional |
|---|---|---|
| `index.php` | Publik | Berfungsi normal |
| `auth/login.php` | Publik | Tampilan aktif + pemroses login nyata |
| `auth/logout.php` | Pengguna Login | Berfungsi normal |
| `admin/index.php` | Pemilik | Menampilkan data statis |
| `admin/produk.php` | Pemilik | Daftar, cari, filter, paginasi client-side, ubah/hapus |
| `admin/produk_tambah.php` | Pemilik | Tambah produk dan ubah produk (`?edit=<id>`) + ganti foto |
| `admin/kategori.php` | Pemilik | Daftar dari DB, panel belum menyimpan |
| `admin/barang_masuk.php` | Pemilik, Penjaga | Data dari DB + kalkulasi JS; POST menyimpan stok & nomor `BM-####` |
| `admin/barang_keluar.php` | Pemilik, Penjaga | Data dari DB + kalkulasi JS; POST menyimpan stok & nomor `BK-####`, ditolak bila melebihi stok |
| `admin/cek_harga.php` | Pemilik, Penjaga | Beranda penjaga: cari/filter produk, kartu harga + stok + status |
| `admin/stock_opname.php` | Pemilik | Lembar hitung fisik, filter kategori, simpan penyesuaian `SO-####`, riwayat grup per nomor |
| `admin/pemasok.php` | Pemilik | Masih kosong |
| `admin/laporan.php` | Pemilik | Masih kosong |
| `admin/pengguna.php` | Pemilik | Masih kosong |

Halaman khusus pemilik yang dibuka akun penjaga akan mengalihkan kembali ke `admin/cek_harga.php` disertai pesan "Halaman ini hanya untuk pemilik toko."

---

## Model Data

Berkas `sql/01_schema.sql` mendefinisikan lima tabel utama:

| Tabel | Deskripsi Penggunaan |
|---|---|
| `users` | Akun staf: peran `pemilik`/`penjaga`, sesi tugas `pagi`/`malam`, `is_aktif`, waktu `last_login` |
| `kategori` | Kategori kelompok barang (nama + deskripsi opsional) |
| `pemasok` | Data mitra pemasok (nama kontak, nomor HP, alamat) — entitas data murni tanpa akses login |
| `produk` | Master produk: kode unik, nama produk, satuan, harga beli/jual, `stok`, `stok_minimum`, nama berkas foto |
| `mutasi_stok` | Rekaman mutasi stok bersifat *append-only*: jenis (`masuk`/`keluar`/`opname`), alasan, jumlah, riwayat stok sebelum/sesudah, no. transaksi, dan stempel waktu |

Prinsip integritas data yang wajib dijaga kode program:

1. Status stok **dihitung secara dinamis, bukan disimpan statis** — melalui fungsi `helpers.php::status_stok()`: label `Habis` bila stok 0, `Menipis` bila `stok < stok_minimum`, selebihnya `Tersedia`.
2. Stok barang tidak boleh negatif (< 0); setiap pembaruan stok wajib menuliskan baris `mutasi_stok` lengkap dengan `stok_sebelum`/`stok_sesudah` di dalam satu *database transaction*.
3. Seluruh rincian barang dalam satu formulir kirim harus menggunakan satu nomor transaksi yang sama: `BM-####` (masuk), `BK-####` (keluar), atau `SO-####` (opname). Nomor diambil dari *sequence* PostgreSQL `bm_seq`/`bk_seq`/`so_seq` (lihat `sql/01_schema.sql`); transaksi yang gagal dapat meninggalkan celah nomor — diterima.
4. Relasi `id_pemasok` hanya diisi pada mutasi barang masuk. Rekaman transaksi masa lalu tidak boleh hilang meski akun pembuatnya dinonaktifkan, dan penghapusan data kategori/pemasok wajib diblokir jika data tersebut masih digunakan.
5. Stock opname hanya menulis `mutasi_stok` untuk produk yang **selisih** (`stok_fisik != stok_sistem`); nilai `jumlah` bertanda (`+` menambah, `-` mengurangi). Produk yang sudah sesuai tidak menghasilkan baris karena stoknya tidak berubah.

Harga beli dan jual difungsikan sebagai referensi informasi visual staf dan pembeli — sistem tidak mencatat nilai transaksi keuangan nominal.

## Mekanisme Kerja Autentikasi

- `includes/session.php::mulai_sesi(bool $ingat)` merupakan pintu tunggal inisialisasi sesi. Fungsi ini menetapkan flag keamanan `HttpOnly`, `SameSite=Lax`, penanda `secure` otomatis jika berjalan pada protokol HTTPS, serta masa aktif cookie 30 hari jika opsi "Ingat saya" dipilih. Tidak ada tabel token *remember-me* terpisah di basis data.
- `auth/proses_login.php` — Berjalan khusus metode POST → pengecekan token CSRF → *prepared statement query* pada kolom `username` → verifikasi hash via `password_verify()` → penanganan pesan galat umum "Username atau password salah." (mencegah enumerasi akun) → pesan pembeda khusus untuk akun `is_aktif = false` → regenerasi ID sesi `session_regenerate_id(true)` → penyimpanan data `user_id`, `nama`, `peran`, `sesi_jaga` ke dalam variabel sesi → pembaruan kolom `last_login` → pengalihan rute lewat `beranda($peran)`: `pemilik` ke `admin/index.php`, `penjaga` ke `admin/cek_harga.php`.
- Kegagalan autentikasi akan dialirkan lewat *flash message* `$_SESSION['flash']` lalu dialihkan kembali ke formulir semula (pola PRG: *Post/Redirect/Get* guna mencegah aksi kirim ulang saat *refresh*).
- Berkas `includes/auth.php` mencegat pengguna tanpa sesi aktif dan mengarahkannya ke halaman login; `includes/akses.php` menambahkan `peran_sekarang()`, `beranda()`, dan `wajib_peran()` — halaman khusus pemilik mengembalikan akun penjaga ke berandanya sendiri disertai pesan singkat (bukan halaman 403 buntu). Sesi kerja (*shift*) **tidak memblokir** login; nilai `sesi_jaga` murni bersifat informatif.
- Token CSRF (`includes/csrf.php`) disematkan sebagai proteksi keamanan formulir login serta manipulasi form kategori/hapus.

---

## Masalah yang Diketahui (Known Issues)

| Masalah | Letak Berkas | Dampak |
|---|---|---|
| Penyimpanan formulir kategori belum ada | `admin/kategori.php` | Tambah/ubah kategori masih antarmuka saja; produk (tambah/ubah/hapus), transaksi sudah menulis ke DB |
| Hapus produk dengan riwayat mutasi ditolak | `admin/produk.php`, `sql/01_schema.sql` | FK `ON DELETE RESTRICT` menjaga audit stok; belum ada soft-delete/arsip, jadi produk lama tidak bisa dihapus permanen |
| Sesi opname tanpa selisih tidak muncul di Riwayat | `admin/stock_opname.php`, `includes/mutasi.php` | Riwayat khusus penyesuaian; sesi yang seluruh stoknya sesuai tidak menulis mutasi. Tambahkan tabel header opname bila audit sesi hitung penuh dibutuhkan |
| Kredensial koneksi DB tertulis langsung (*hardcoded*) | `includes/koneksi.php` | Relatif aman untuk keperluan repositori lokal tugas PBL, tetapi wajib dipindahkan ke berkas lingkungan (*env/config*) sebelum tahap rilis/hosting |
| Jumlah 5 baris data per halaman di tabel admin | `admin/produk.php`, `admin/kategori.php` | Dokumen desain PRD menentukan standar 8 baris per halaman |
| Belum ada stylesheet khusus cetak (*print*) | — | Kebutuhan PRD RPT-4 tombol "Cetak" belum dapat menghasilkan tata letak fisik yang rapi |
| Rasio kontras warna di bawah standar WCAG AA | `--primary #8B7CF6` (teks putih rasio ≈3.0:1), `--muted #8E8E99` di atas putih ≈3.2:1 | Keterbacaan visual layar; lihat catatan `DESIGN.md` §7 |
| Belum memiliki pengaman frekuensi akses (*rate limiting*) | `auth/proses_login.php` | Kerentanan serangan *brute force*; wajib ditambahkan sebelum aplikasi dirilis daring |

## Tahapan Kerja Berikutnya

Disusun secara urut; penyelesaian tiga poin teratas akan membuka jalan untuk pengerjaan modul lainnya.

1. **✅ Integrasi Lapisan Basis Data — selesai** — `includes/query.php` menyediakan `ambil_produk()`, `ambil_kategori()`, `ambil_pemasok()`, dan `mutasi_terakhir()`; `includes/data_produk.php` beserta array statis di `index.php`, `admin/produk.php`, `admin/kategori.php`, `admin/barang_masuk.php`, dan `admin/barang_keluar.php` sudah diganti query SQL. Indeks `nama_produk`, `no_transaksi`, dan `tanggal` sudah ditambahkan di `sql/01_schema.sql`, dan `sql/03_seed_demo.sql` mengisi data contoh.
2. **✅ Penerapan Hak Akses (Otorisasi) — selesai** — `includes/auth.php` aktif di seluruh 11 halaman `admin/*.php`, `wajib_peran('pemilik')` dipasang di 8 halaman khusus pemilik, menu sidebar mengikuti peran (8 item vs 3 item), dan penjaga kini beranda di `admin/cek_harga.php`.
3. **✅ Pemroses Simpan Transaksi (POST) — selesai** — `includes/mutasi.php::catat_transaksi()` menjalankan satu *DB transaction*: kunci baris produk (`FOR UPDATE`), pembaruan stok, dan `INSERT` `mutasi_stok` per produk; nomor `BM-/BK-` dari *sequence* PostgreSQL (`bm_seq`, `bk_seq`), validasi server mencakup tanggal, pemasok, sesi, kuantitas > 0, serta `keluar ≤ stok`. Pesan sukses/gagal lewat *flash* (`.alert--ok` / `.alert`).
4. **✅ Halaman Cek Harga — selesai** — `admin/cek_harga.php` kini memuat pencarian live (`?q=`, fallback GET), *chip* kategori (`?kategori=`), kartu harga jual + status + `<progress>` stok (skala 3× minimum), jumlah hasil, keadaan kosong, dan tombol pintas ke Barang Keluar. `app.js` memperbarui jumlah hasil serta menyembunyikan kartu tanpa perlu memuat ulang.
5. **✅ Stock Opname — selesai** — `admin/stock_opname.php` memuat lembar hitung fisik dari DB, filter kategori client-side, ringkasan Sesuai/Berselisih/Belum, validasi catatan wajib saat selisih, dan aksi "Simpan Penyesuaian". `includes/mutasi.php::catat_opname()` mengunci baris produk, memperbarui stok, dan menulis mutasi `opname` bernomor `SO-####` (jumlah bertanda) dalam satu DB transaction; `query.php::riwayat_opname()` menampilkan riwayat per nomor.
6. **Laporan Persediaan** — filter data, kartu rekapitulasi (stok awal/masuk/keluar/akhir), tabel detail pergerakan mutasi, serta fitur cetak + unduh data (format berkas menyesuaikan poin kesepakatan PRD nomor 8).
7. **Master Data** — modul Pemasok (tampilan *card grid* + riwayat suplai), modul Pengguna (tab peran, tambah/ubah data, atur ulang sandi, sakelar aktivasi), dan widget Dasbor (daftar perlu restock, donat stok, mutasi terbaru, grafik tren 7 hari).
8. **✅ CRUD Produk + Unggah Foto — selesai; ekspor menyusul** — `admin/produk_tambah.php` menyimpan dan memperbarui produk, kode `PRD-###` dari MAX + advisory lock, kategori dari `ambil_kategori()`, validasi harga/stok, foto JPG/PNG ≤2 MB dengan nama acak ke `assets/img/produk/`, serta render ulang yang mempertahankan isian saat validasi gagal. Halaman daftar punya aksi ubah (`?edit=`) dan hapus (POST + CSRF + konfirmasi) yang menghapus berkas foto; hapus produk dengan riwayat mutasi ditolak. Ekspor CSV (PRD-7) belum dibangun.
9. **Penyempurnaan Akhir (*Finishing*)** — penanganan tampilan saat data kosong dan pesan galat, optimasi tampilan responsif layar ponsel untuk halaman admin, visualisasi fokus navigasi keyboard (*focus-visible*), perbaikan kontras rasio warna, dan styling CSS cetak.

## Daftar Periksa Pengujian Manual

Telah diuji dan diverifikasi langsung pada basis data lokal `sembako_a1` (menggunakan server internal PHP + curl):

- [x] Perintah `php -l` lolos tanpa galat sintaks pada seluruh file auth dan session
- [x] Pemanggilan `mulai_sesi(true)` berhasil mengatur atribut `lifetime=2592000`, `httponly=true`, `samesite=Lax`
- [x] Input kata sandi salah → memunculkan peringatan "Username atau password salah." dan kembali ke form login
- [x] Input *username* tidak terdaftar → memunculkan pesan peringatan identik (tidak membocorkan keberadaan akun)
- [x] Akun `sri` berhasil dialihkan ke `admin/index.php`; akun `ilham` dialihkan ke `admin/cek_harga.php`
- [x] Login dengan akun nonaktif (`is_aktif = false`) → memunculkan pesan "Akun ini dinonaktifkan. Hubungi pemilik toko."
- [x] Nilai `last_login` berhasil diperbarui di basis data saat login sukses
- [x] Opsi "Ingat saya" tercentang → menghasilkan cookie berumur `Max-Age=2592000`; tanpa centang → cookie sesi biasa
- [x] Aksi logout → sesi dihapus total dan browser dialihkan kembali ke formulir login
- [x] Pengiriman POST ke `proses_login.php` tanpa menyertakan token CSRF → otomatis ditolak dengan galat status 403
- [x] `sql/01_schema.sql` + `sql/03_seed_demo.sql` dijalankan ulang → 8 kategori, 8 produk, 3 pemasok, 3 indeks baru
- [x] Kelima halaman data (`index.php`, `admin/produk.php`, `admin/kategori.php`, `admin/barang_masuk.php`, `admin/barang_keluar.php`) merespons 200 tanpa `Fatal error`/`Warning` dan menampilkan data dari DB
- [x] `admin/produk.php` menampilkan "Menampilkan 1–5 dari 8 produk"; `?page=2` bergeser ke baris berikutnya; `?q=indomie` menyaring satu produk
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
- [x] Stock Opname: GET menampilkan 9 produk, ringkasan awal 0 Sesuai / 0 Berselisih / 9 Belum, dan 8 kategori; penjaga → `302 admin/cek_harga.php`
- [x] Stock Opname campuran: 2 selisih (+2 dan −1), 1 produk sesuai, sisanya kosong → `SO-0001` dipakai kedua baris, `jumlah` bertanda, `stok_sebelum`/`stok_sesudah` benar, produk yang sesuai tidak menulis mutasi
- [x] Stock Opname tanpa catatan pada baris selisih → `200` + pesan "Catatan wajib diisi …", isian fisik dipertahankan, stok dan jumlah mutasi tidak berubah
- [x] Stock Opname tanpa selisih → flash "Tidak ada selisih", tidak memakai nomor SO baru; fisik negatif dan formulir kosong ditolak; POST tanpa CSRF → `403`
- [x] Riwayat opname memuat satu grup `SO-0001`, jumlah item penyesuaian, dan total selisih; data uji lalu dibersihkan (`DELETE` mutasi opname, stok 4/5 dikembalikan, `setval('so_seq', 1, false)`)
- [x] Logika `app.js` diuji dengan Edge headless: status `Sesuai`/`Selisih`/`Belum`, selisih bertanda, `required` pada catatan selisih, dan ringkasan mengikuti filter kategori
- [x] `php tests/opname_test.php` → `OK: stock opname`; produk uji dihapus, mutasi uji bersih, `so_seq` kembali `1, false`
- [x] Cek Harga: 8 kartu tampil untuk kedua peran; `?q=indomie` → 1 kartu/"1 hasil"; `?kategori=2` → hanya Minyak, chip aktif + `aria-current`; kombinasi `q`+`kategori` bekerja
- [x] Cek Harga: kata kunci tanpa hasil → 0 kartu, "0 hasil", pesan kosong tampil; `?q=<script>` ter-*escape* (tidak ada HTML mentah)
- [x] Cek Harga: status/minimum benar (Bimoli 2/min 12 → Menipis + `text-warning`, `progress max=36 value=2`; Beras → Tersedia + `text-primary`); tidak ada atribut `style=` (CSP)
- [x] Cek Harga: uji Node (`test_cari.js`) membuktikan penyaringan kartu, jumlah hasil, dan keadaan kosong diperbarui tanpa muat ulang
- [x] Tambah Produk: GET menampilkan preview `PRD-072` dan 8 opsi kategori dari DB; penjaga → `302 admin/cek_harga.php`
- [x] Tambah Produk tanpa foto → `302 produk.php`, flash "Produk PRD-072 tersimpan.", baris DB benar (stok 7, harga 1500.00, foto NULL)
- [x] Tambah Produk berikutnya → `PRD-073` (nomor tidak bentrok)
- [x] Tambah Produk + PNG → berkas acak di `assets/img/produk/`, kolom `foto` terisi, katalog `index.php` menampilkan gambar
- [x] Isian tidak valid (nama kosong, kategori 999, harga negatif/bukan angka, stok pecahan) → `200` + 6 pesan `.alert`, nilai valid dipertahankan, tidak ada baris baru
- [x] Foto `.png` berisi teks dan berkas > 2 MB → ditolak dengan pesan, tidak ada baris/berkas tersimpan
- [x] Katalog `index.php`: foto 600×600 tampil terpotong rapi dalam thumbnail 158px (`object-fit: cover`), nama/harga tidak tertutup; berkas foto dihapus → kembali ke ikon placeholder; `src` memakai `$base`
- [x] Paginasi client-side Produk/Kategori: 11 produk → 5+5+1 dengan footer 1–5/6–10/11–11; klik nomor tidak memuat ulang halaman; cari `aqua` → 1 baris + nav sembunyi; `zzz` → footer 0 produk; 8 kategori → 5+3; `data-baris-kosong` tidak dihitung
- [x] Ubah Produk: `?edit=<id>` mengisi nama/kategori/harga/stok minimum dari DB, kode & stok `readonly`, 8 kategori, foto lama tampil; ID palsu → `302 produk.php`
- [x] Ubah Produk tanpa foto → `302`, flash "diperbarui", kode/stok/foto tetap meski `stok_awal=999` dikirim; ganti PNG → berkas baru tersimpan dan berkas lama terhapus; foto palsu ditolak
- [x] Ubah Produk tidak valid (nama kosong, kategori 999, harga `abc`) → `200`, 3 `.alert`, DB tidak berubah; POST tanpa CSRF → `403`
- [x] Hapus Produk: POST + CSRF + konfirmasi → baris & foto terhapus + flash sukses; produk dengan baris `mutasi_stok` → ditolak dengan flash, baris/foto tetap; penjaga → `302 cek_harga.php`
- [x] POST tanpa CSRF → `403`; baris & berkas uji dibersihkan setelah pengujian
- [ ] Pengujian fungsionalitas pencarian katalog publik, filter *chip*, pengurutan ketersediaan, serta paginasi
- [ ] Validasi Barang Keluar sisi klien: kontrol stepper dilarang melampaui sisa stok; sisa stok berubah warna merah jika bernilai ≤ 0
