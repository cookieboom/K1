# Product Requirements Document (PRD)

## Sistem Informasi Manajemen Inventaris — Toko Sembako A1

| | |
|---|---|
| **Versi** | 1.1 (pembaruan status implementasi, 26 Nov 2026) |
| **Jenis Proyek** | PBL (Project Based Learning), Politeknik Negeri Malang, Kelas TI-2E |
| **Mitra / Klien** | Toko Sembako A1 (kontak: Ilham) |
| **Durasi** | 16 minggu |
| **Sumber Acuan** | `Bukti_Proposal_Kelompok1_revisi8.pdf`, `Bukti_UI_UX_revisi5.pdf` |

**Tim Pengembang**

| Nama | Peran |
|---|---|
| Raja Moreno | Project Manager |
| Akhmad Sultan Zaky | Back-End Developer |
| Tegar Putra Pratama | Front-End Developer |
| Satria Rizky Ramadhan | UI/UX Designer |

---

## 1. Gambaran Umum

Sistem inventaris responsif berbasis web yang menggantikan pencatatan buku stok fisik di Toko Sembako A1. Sistem ini mencatat setiap mutasi stok (barang masuk, barang keluar, penyesuaian stok), menjaga akurasi stok terkini, menyimpan harga jual sebagai referensi bagi staf toko, memberikan peringatan saat stok menipis, serta menyediakan katalog publik agar pelanggan dapat memeriksa ketersediaan barang sebelum datang langsung ke toko.

**Produk ini murni sistem inventaris.** Sistem tidak memproses penjualan, kasir, pembayaran, faktur, maupun laporan keuangan.

## 2. Pernyataan Masalah

Temuan dari sesi wawancara pemilik toko (16 September 2026):

| # | Permasalahan | Dampak |
|---|---|---|
| 1 | Stok dicatat manual di buku kertas; pengeluaran barang jarang dibukukan | Stok di buku kerap berselisih dengan stok fisik di rak (terutama beras, minyak goreng, dan gula) |
| 2 | Buku catatan rentan robek, basah, atau hilang saat diganti | Riwayat keluar-masuk stok tidak dapat dilacak secara akurat |
| 3 | Staf hanya menghafal harga jual | Sering terjadi kesalahan penyebutan harga, terutama pasca kenaikan harga dari pemasok |
| 4 | Tidak ada indikator stok menipis | Pasokan ulang terlambat; barang baru disadari habis saat ada pembeli yang menanyakan |
| 5 | Nota dari pemasok disimpan tidak teratur | Tidak terdapat histori pasokan per pemasok |
| 6 | Barang rusak/kedaluwarsa dibuang atau diretur tanpa pencatatan | Nilai kerugian toko tidak terpantau secara transparan |
| 7 | Pelanggan menanyakan ketersediaan barang via WhatsApp atau datang langsung | Pelanggan kecewa dan membuang waktu jika barang yang dicari habis |

Batasan operasional dari pemilik toko: transaksi tetap tunai; toko memiliki ponsel pintar Android dan laptop yang terkoneksi internet; jam buka toko terbagi menjadi dua sesi: 07.00–12.00 dan 19.00–21.00 WIB.

## 3. Sasaran Proyek (Goals) dan Batasan Lingkup (Non-Goals)

### 3.1 Sasaran (Goals)

1. Mencatat barang masuk dan keluar secara digital sehingga angka stok diperbarui secara otomatis.
2. Menyimpan master data produk lengkap dengan harga beli dan harga jual.
3. Memberikan peringatan otomatis kepada pemilik saat stok menyentuh ambang batas minimum.
4. Menyediakan riwayat mutasi stok permanen yang dapat difilter sesuai kebutuhan.
5. Memungkinkan pembeli melihat ketersediaan stok melalui halaman web publik.

### 3.2 Batasan Lingkup (Non-Goals — Eksplisit di luar cakupan)

- Transaksi kasir/penjualan, integrasi pembayaran, faktur, maupun struk belanja
- Pembukuan arus kas (pemasukan/pengeluaran) dan laporan keuangan
- Pemesanan atau pembelian langsung secara daring oleh pelanggan
- Pengaturan dinamis jam operasional toko (jadwal operasional bersifat teks statis)
- Multi-cabang (sistem hanya ditujukan untuk satu toko fisik)

## 4. Pengguna dan Peran (Roles)

| Peran | Autentikasi | Tanggung Jawab |
|---|---|---|
| **Admin / Pemilik** (cth. Bu Sri) | Login | Mengelola seluruh master data (produk, kategori, pemasok, pengguna); mengatur harga dan stok minimum; mencatat barang masuk/keluar; melaksanakan stock opname; memantau dasbor dan laporan |
| **Penjaga Toko** (cth. Mas Ilham, Dewi) | Login | Mencatat barang masuk dan keluar selama sesi jaga; mencari informasi harga dan stok saat melayani pembeli |
| **Pelanggan / Pembeli** | Tanpa Login (Publik) | Menjelajahi katalog barang: foto, harga, satuan, stok, serta status ketersediaan. Tidak dapat melakukan pembelian langsung |

Pemasok hanya menjadi entitas data di dalam sistem, bukan pengguna dengan akses login.

## 5. Kebutuhan Fungsional

Tingkat Prioritas: **P0** = Wajib Ada (*Must have*), **P1** = Sebaiknya Ada (*Should have*).

**Status implementasi per 27 Nov 2026** (berdasarkan kode yang berjalan, bukan rancangan):

| Kelompok | Status | Catatan |
|---|---|---|
| 5.1 Autentikasi | ✅ Selesai | Login, peran, CSRF, login lewat kode OTP email (tanpa ubah sandi), `last_login` |
| 5.2 Dasbor | ⚠️ Sebagian | Kartu harian, nilai persediaan, kerugian, tren 7 hari, terlaris, aktivitas, perlu restok, dan panel "Perlu perhatian kedaluwarsa" aktif; DASH-4 (donat) & DASH-8 (sesi jaga) belum |
| 5.3 Produk | ✅ Selesai | Paginasi SQL 5 baris, ekspor CSV; stok awal dibuat 0, bukan input |
| 5.4 Kategori | ✅ Selesai | Paginasi SQL 5 baris, FK `RESTRICT` |
| 5.5 Pemasok | ✅ Selesai | Grid/detail/tambah/ubah; hapus POST + CSRF (tanpa riwayat pasokan terhapus, ber-riwayat ditolak); pintasan "Catat Masuk" ada di panel detail |
| 5.6 Barang Masuk | ⚠️ Sebagian | Paginasi SQL 5 baris + draft `sessionStorage`; tanggal kedaluwarsa per batch tersimpan dan ikut draft; ringkasan produk/unit (IN-4) belum dirender |
| 5.7 Barang Keluar | ✅ Selesai | Paginasi SQL 5 baris + draft `sessionStorage`; pengurangan stok memotong batch secara FEFO |
| 5.8 Stock Opname | ✅ Selesai | Paginasi 10 baris; filter/pencarian lewat GET; indikator batch expired aktif dan opname minus memotong batch FEFO |
| 5.9 Cek Harga | ✅ Selesai | Paginasi SQL 5 baris + AJAX partial swap |
| 5.10 Laporan | ✅ Selesai | Paginasi SQL 7 baris, CSV, cetak semua baris |
| 5.11 Pengguna | ✅ Selesai | Termasuk email untuk login lewat kode OTP |
| 5.12 Katalog Publik | ✅ Selesai | Server-side + *infinite scroll* |

Catatan paginasi: 5 baris untuk daftar/transaksi, 8 kartu untuk katalog publik, 10 untuk stock opname, dan 7 untuk riwayat laporan, agar pas di kartu lembut.

### 5.1 Autentikasi dan Kontrol Akses

| ID | Kebutuhan | Prioritas |
|---|---|---|
| AUTH-1 | Login menggunakan *username* dan *password*; opsi "Ingat saya" | P0 |
| AUTH-2 | Pengalihan rute (*redirect*) ke halaman awal sesuai peran (Admin → Dasbor, Penjaga → Cek Harga) | P0 |
| AUTH-3 | Pembatasan menu dan rute navigasi berdasarkan peran; pengguna non-login tidak dapat mengakses halaman manajemen | P0 |
| AUTH-4 | Akun yang dinonaktifkan tidak dapat login, namun rekaman data historisnya tetap tersimpan | P0 |
| AUTH-5 | Halaman login menyertakan tautan kembali ke katalog publik ("Lihat katalog barang") | P0 |
| AUTH-6 | Kata sandi disimpan dalam bentuk *hash* aman (bukan *plaintext*); panjang minimal 8 karakter | P0 |
| AUTH-7 | Login alternatif lewat kode OTP 6 digit yang dikirim ke email terdaftar (masa berlaku 10 menit, maks. 5 percobaan, jeda kirim ulang 60 detik); verifikasi berhasil langsung membuat sesi login **tanpa mengubah kata sandi** | P1 |

### 5.2 Dasbor (Admin)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| DASH-1 | Sapaan waktu otomatis dan tombol pintasan "Catat Barang Masuk" | P1 |
| DASH-2 | Kartu ringkasan: total varian produk, jumlah barang keluar hari ini (satuan unit) | P0 |
| DASH-3 | Daftar "Perlu Restock": daftar produk di bawah batas minimum dengan badge status (Menipis/Habis) serta indikator rasio `stok / min` | P0 |
| DASH-4 | Diagram donat "Kondisi Stok": persentase stok aman vs perlu pasokan ulang (cth. 194 dari 248 = 78%) | P1 |
| DASH-5 | Daftar "Aktivitas Terbaru": mutasi terakhir hari ini mencakup nama produk, jenis/alasan, waktu, jumlah; dilengkapi tautan menuju riwayat lengkap | P0 |
| DASH-6 | Diagram batang "Masuk vs Keluar" 7 hari terakhir beserta rekapitulasi total | P1 |
| DASH-7 | Kartu "Terlaris Minggu Ini": produk paling laris dalam pekan berjalan dengan info sisa stok, harga jual, total keluar 7 hari, dan stok minimum | P1 |
| DASH-8 | Indikator progres sesi jaga aktif (Pagi 07.00–12.00 / Malam 19.00–21.00) | P1 |
| DASH-9 | Panel "Perlu Perhatian Kedaluwarsa": daftar batch aktif yang sudah kedaluwarsa (badge merah `Expired`) atau akan kedaluwarsa ≤ 30 hari (badge kuning `Hampir Expired`), lengkap dengan sisa unit batch, tanggal terdekat, dan tombol pintas ke Catat Barang Keluar | P0 |

### 5.3 Manajemen Produk (Admin)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| PRD-1 | Tabel produk: nama + kode produk, kategori, satuan, harga beli, harga jual, stok, status, dan aksi (ubah/hapus) | P0 |
| PRD-2 | Pencarian berdasarkan nama atau kode; filter *chip* kategori; paginasi SQL (`LIMIT/OFFSET`, 5 baris per halaman) dengan pencarian `ILIKE` yang *escape wildcard* | P0 |
| PRD-3 | Tambah produk baru: nama, kode otomatis (`PRD-###`), kategori, satuan, harga beli, harga jual, stok minimum, dan foto; stok awal dibuat 0 | P0 |
| PRD-4 | Kode produk terkunci (*immutable*) setelah disimpan; stok awal 0 dan koreksi stok wajib lewat fitur Stock Opname | P0 |
| PRD-5 | Unggah foto: format JPG/PNG/WEBP, ukuran maksimal 2 MB; foto besar di-*resize* klien (maks 1000px, kualitas 85%, WebP) dengan *fallback* GD di server; nama file atau URL publik Supabase Storage disimpan di basis data, file fisik di `assets/img/produk/` saat lokal | P0 |
| PRD-6 | Fitur ubah (*edit*) dan hapus (*delete*) data produk | P0 |
| PRD-7 | Ekspor data produk ("Ekspor") dalam CSV UTF-8 (BOM), menghormati filter pencarian/kategori | P1 |
| PRD-8 | Tombol pintas navigasi ke halaman "Kelola Kategori" | P1 |

### 5.4 Manajemen Kategori (Admin)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| CAT-1 | Tampilan daftar kategori beserta deskripsi dan jumlah produk terkait; fitur pencarian | P0 |
| CAT-2 | Tambah / ubah / hapus data kategori (nama, deskripsi opsional) | P0 |
| CAT-3 | Kategori yang masih digunakan oleh produk tidak dapat dihapus | P0 |

Data awal kategori dari desain: Beras & Tepung, Minyak, Mi Instan, Minuman, Bumbu, Telur & Susu, Gula & Kopi, Kebutuhan Rumah.

### 5.5 Manajemen Pemasok (Admin)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| SUP-1 | Tampilan *grid card* pemasok: nama, kontak personel, nomor telepon, jenis kategori pasokan, tanggal kirim terakhir, jumlah transaksi bulan ini; fitur pencarian | P0 |
| SUP-2 | Panel detail: nama kontak, telepon, alamat, pasokan produk bulan ini, riwayat pasokan (nomor BM, tanggal, ragam produk, total unit) | P0 |
| SUP-3 | Tambah / ubah data pemasok (nama badan/toko, nama kontak, no. telepon, alamat) | P0 |
| SUP-4 | Hapus pemasok lewat tombol di panel detail (POST + CSRF + konfirmasi); ditolak di server dengan pesan ramah bila pemasok masih memiliki riwayat transaksi barang masuk, karena `mutasi_stok.id_pemasok` ber-FK `ON DELETE SET NULL` dan penghapusan akan menghapus jejak pasokan | P0 |
| SUP-5 | Pintasan "Catat Masuk" langsung dari panel detail pemasok | P1 |

### 5.6 Barang Masuk (Admin, Penjaga)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| IN-1 | Satu nomor transaksi `BM-####` mewadahi satu pemasok dengan banyak baris produk | P0 |
| IN-2 | Data *header*: tanggal, pemasok (*dropdown*), pencatat (terisi otomatis, terkunci) | P0 |
| IN-3 | Pencarian produk per baris (SQL, paginasi 5 baris); menampilkan stok saat ini, input kuantitas (kontrol `±`), serta estimasi stok baru beserta perubahannya (+N); isian disimpan sebagai draft `sessionStorage` saat pindah halaman/pencarian | P0 |
| IN-4 | Baris ringkasan: total varian produk dan total akumulasi unit barang | P1 |
| IN-5 | Saat disimpan, stok bertambah dan baris `masuk` dicatat ke mutasi stok dengan data stok sebelum/sesudah, `tanggal_expired`, dan `sisa_batch` (diisi sama dengan jumlah masuk) | P0 |
| IN-6 | Panel samping menampilkan daftar transaksi penerimaan dalam sesi jaga berjalan | P1 |
| IN-7 | Teks pengingat: lakukan verifikasi fisik sebelum menyimpan; kesalahan input diselesaikan oleh pemilik melalui Stock Opname | P1 |
| IN-8 | Input tanggal kedaluwarsa opsional per baris (`kedaluwarsa[]`), ikut tersimpan di draft `sessionStorage`; format `Y-m-d` divalidasi ketat. Produk sama dengan tanggal berbeda menjadi dua baris batch, tanggal sama digabung; kosong disimpan `NULL` | P0 |

### 5.7 Barang Keluar (Admin, Penjaga)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| OUT-1 | Satu nomor transaksi `BK-####` mewadahi banyak baris produk | P0 |
| OUT-2 | Data *header*: tanggal, sesi jaga (Pagi/Malam, otomatis), pencatat (terisi otomatis, terkunci); isian per baris tersimpan sebagai draft `sessionStorage` | P0 |
| OUT-3 | Rincian baris: stok saat ini, kuantitas keluar, **alasan** (Terjual / Rusak / Kedaluwarsa), estimasi sisa stok beserta batas minimum | P0 |
| OUT-4 | Kuantitas keluar tidak boleh melampaui sisa stok; stok tidak boleh bernilai negatif (< 0) | P0 |
| OUT-5 | Saat disimpan, stok berkurang dan data mutasi `keluar` dicatat sesuai alasan yang dipilih | P0 |
| OUT-6 | Panel samping "Keluar hari ini / sesi ini" berisi daftar pengeluaran barang terkini | P1 |
| OUT-7 | Catatan peringatan: sistem hanya memotong stok; nilai nominal transaksi dan pembayaran tidak dicatat | P0 |
| OUT-8 | Tombol alih (*toggle*) cepat antara Barang Masuk dan Barang Keluar pada bagian *header* | P1 |
| OUT-9 | Pengurangan stok otomatis memotong `sisa_batch` batch masuk secara FEFO (`tanggal_expired ASC NULLS LAST, tanggal ASC, id_mutasi ASC`) untuk semua alasan, termasuk Kedaluwarsa; batch yang habis tidak lagi muncul sebagai peringatan aktif | P0 |

### 5.8 Stock Opname (Admin)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| SO-1 | Pemilihan tanggal opname dan target kategori; nama petugas pemeriksa ditampilkan | P0 |
| SO-2 | Tabel produk: stok sistem, kolom isian stok fisik, selisih (±), catatan selisih, status verifikasi (Sesuai / Selisih / Belum) | P0 |
| SO-3 | Penghitung progres (cth. 12 / 18 terverifikasi) dan kartu ringkasan: Sesuai, Berselisih, Belum Dihitung | P1 |
| SO-4 | Kolom catatan wajib diisi jika terdapat selisih fisik | P0 |
| SO-5 | Aksi "Simpan Penyesuaian" memperbarui stok sistem dan mencatat mutasi `penyesuaian` bernomor transaksi `SO-####` | P0 |
| SO-6 | Tampilan riwayat penyesuaian ("Riwayat Opname") | P0 |
| SO-7 | Indikator kecil `N unit expired` pada baris produk yang masih memiliki batch `masuk` dengan `tanggal_expired < CURRENT_DATE` dan `sisa_batch > 0`, sebagai pengingat memisahkan barang kedaluwarsa saat hitung fisik; selisih minus ikut memotong batch FEFO | P1 |

### 5.9 Cek Harga dan Stok (Penjaga)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| CHK-1 | Halaman utama (*landing page*) penjaga; pencarian server-side (`?q=`) dengan jumlah hasil, paginasi 5 baris, dan tombol hapus pencarian | P0 |
| CHK-2 | Tombol *chip* filter kategori (server-side `?kategori=`) | P0 |
| CHK-3 | Kartu produk: nama produk, harga jual (ukuran besar/menonjol), sisa stok vs stok minimum beserta indikator batang (*progress bar*), status badge | P0 |
| CHK-4 | Tombol pintas cepat menuju "Catat Barang Keluar" | P1 |
| CHK-5 | Menu navigasi penjaga terbatas pada: Cek Harga, Barang Masuk, Barang Keluar | P0 |

### 5.10 Laporan Persediaan dan Riwayat Mutasi (Admin)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| RPT-1 | Filter laporan: rentang periode, jenis mutasi, kategori, petugas pencatat | P0 |
| RPT-2 | Kartu rekapitulasi: stok awal, barang masuk (beserta jumlah transaksi), barang keluar (rincian: terjual / rusak / kedaluwarsa), dan stok akhir | P0 |
| RPT-3 | Tabel riwayat mutasi: waktu, no. transaksi, nama produk, tipe mutasi, keterangan (alasan / nama pemasok), kuantitas, pencatat; dilengkapi paginasi SQL 7 baris | P0 |
| RPT-4 | Fitur cetak fisik ("Cetak") dan unduh berkas ("Unduh Laporan") | P0 |
| RPT-5 | Integritas data: Stok Awal + Masuk − Keluar ± Penyesuaian = Stok Akhir | P0 |

> **Catatan implementasi (bukan perubahan kebutuhan):** RPT-1 s.d. RPT-5 sudah terpenuhi di `admin/laporan.php` + `includes/query.php`; RPT-4 memakai CSV sesuai keputusan butir 13.8, sedangkan paginasi riwayat memakai SQL 7 baris (`?hal=`) dan tombol Cetak memuat semua baris (`?semua=1`). Pembacaan teknis (stok awal, nominal) dijelaskan di `DESIGN.md` §9.

### 5.11 Manajemen Pengguna (Admin)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| USR-1 | Tabel data pengguna: nama, *username*, peran, sesi jaga (Pagi / Malam / Semua sesi), login terakhir, sakelar status aktif; tab filter Semua / Admin / Penjaga dengan indikator angka | P0 |
| USR-2 | Form tambah penjaga: nama lengkap, *username*, *password* (min. 8 karakter), sesi tugas; akun langsung aktif | P0 |
| USR-3 | Aksi ubah profil pengguna, atur ulang sandi (*reset password*), aktifkan/nonaktifkan akun | P0 |
| USR-4 | Akun nonaktif tetap mempertahankan riwayat transaksi yang pernah dicatatnya | P0 |

### 5.12 Katalog Publik (Pembeli)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| CATL-1 | Halaman publik bebas login; bagian *hero banner* bertuliskan "Cek stok dulu, baru ke toko." dengan bilah pencarian | P0 |
| CATL-2 | Penayangan jam operasional toko (Pagi 07.00–12.00, Malam 19.00–21.00) serta alamat lengkap | P0 |
| CATL-3 | Filter kategori berbentuk tombol *chip* dan opsi pengurutan ("Tersedia dulu") | P0 |
| CATL-4 | Kartu katalog produk: foto (gambar *placeholder* jika kosong), kategori, nama produk, harga jual per unit, sisa stok beserta satuan, status ketersediaan | P0 |
| CATL-5 | Tombol navigasi "Masuk Petugas" yang mengarah ke halaman login sistem | P0 |
| CATL-6 | Informasi catatan bahwa transaksi pembelian tetap dilakukan langsung secara luring di toko | P0 |

## 6. Aturan Bisnis (Business Rules)

1. **Status stok** dihitung secara dinamis, tidak disimpan statis di database:
   - `Habis` jika stok = 0
   - `Menipis` jika 0 < stok < batas minimum stok *(perlu konfirmasi ambang batas, lihat Pertanyaan Terbuka)*
   - `Tersedia` untuk kondisi lainnya
2. Nilai stok tidak boleh bernilai negatif (< 0).
3. Setiap perubahan stok wajib menghasilkan satu baris data pada tabel `MUTASI_STOK` yang merekam nilai `stok_sebelum` dan `stok_sesudah`; riwayat bersifat *append-only* (hanya tambah, pantang ubah/hapus).
4. Penomoran transaksi standar: awalan `BM-` untuk barang masuk, `BK-` untuk barang keluar, `SO-` untuk stock opname. Semua item dalam satu formulir simpan berbagi nomor transaksi yang sama.
5. Kolom `id_pemasok` hanya terisi pada jenis mutasi barang masuk.
6. Alasan mutasi yang diakui: `terjual`, `rusak`, `kedaluwarsa`, `stock opname`.
7. Produk tidak mencatat kalkulasi laba/rugi transaksi finansial; harga bersifat data acuan informatif semata.
8. Kategori yang masih memuat produk dan pemasok yang memiliki histori pasokan dilarang dihapus.
9. Kode produk unik dan nilai stok awal terkunci permanen setelah data dibuat.
10. Menonaktifkan akun pengguna tidak menghapus jejak riwayat mutasi yang pernah dicatatnya.
11. **FEFO (First Expired, First Out):** setiap batch barang masuk yang berkedaluwarsa menyimpan `sisa_batch` sendiri. Pengurangan stok berikutnya (barang keluar alasan apa pun dan penyesuaian opname minus) memotong batch aktif berurutan menurut tanggal kedaluwarsa terdekat; batch tanpa tanggal diperlakukan terakhir (`NULLS LAST`). Batch dengan `sisa_batch = 0` dianggap habis dan tidak lagi masuk peringatan Dasbor/Stock Opname.

## 7. Model Data (Data Model)

Lima entitas utama (merujuk pada ERD proposal, Gambar 6.1), ditambah dua tabel pendukung untuk sesi dan rate limit serverless.

| Entitas | Atribut Utama |
|---|---|
| `USER` | id_user (PK), nama, username, password, email (nullable, `sql/01_schema.sql`), role (enum), sesi_jaga (enum), is_aktif (bool), last_login |
| `KATEGORI` | id_kategori (PK), nama_kategori, deskripsi |
| `PEMASOK` | id_pemasok (PK), nama_pemasok, nama_kontak, no_telp, alamat |
| `PRODUK` | id_produk (PK), id_kategori (FK), kode_produk, nama_produk, satuan, harga_beli, harga_jual, stok, stok_minimum, foto, created_at |
| `MUTASI_STOK` | id_mutasi (PK), id_produk (FK), id_user (FK), id_pemasok (FK, nullable), no_transaksi, jenis (masuk/keluar/opname), alasan, jumlah, stok_sebelum, stok_sesudah, tanggal, keterangan, `tanggal_expired` (DATE, nullable — batch masuk), `sisa_batch` (INTEGER, nullable — sisa unit batch masuk) |
| `APP_SESSIONS` (pendukung) | session_id (PK, VARCHAR 128), payload (TEXT), last_activity (BIGINT Unix detik); index `idx_app_sessions_last_activity` untuk `gc` |
| `LOGIN_ATTEMPTS` (pendukung) | attempt_key (PK, VARCHAR 128 — hash username+IP), attempts (INTEGER), first_attempt_at (BIGINT), locked_until (BIGINT); index `idx_login_attempts_locked_until` |

Relasi antarentitas: KATEGORI 1—N PRODUK; USER 1—N MUTASI_STOK; PEMASOK 1—N MUTASI_STOK; PRODUK 1—N MUTASI_STOK.

Catatan teknis implementasi:
- Eksekusi pembaruan kuantitas stok dan pembuatan baris riwayat mutasi wajib dienkapsulasi dalam satu *DB transaction* tunggal.
- `produk.foto` menyimpan nama berkas lokal atau URL publik Supabase Storage; berkas fisik berada di `assets/img/produk/` (lokal) atau bucket Storage (produksi).
- Buat indeks pada kolom: `produk.kode_produk` (UNIQUE), `produk.nama_produk`, `produk.id_kategori`, `mutasi_stok.no_transaksi`, `mutasi_stok.tanggal`, `mutasi_stok.id_user`, `mutasi_stok.id_pemasok`, `mutasi_stok(jenis, tanggal)`, `mutasi_stok(id_produk, tanggal DESC)`, index parsial `idx_mutasi_expired_aktif (id_produk, tanggal_expired, id_mutasi) WHERE jenis = 'masuk' AND tanggal_expired IS NOT NULL AND sisa_batch > 0`, serta `users(LOWER(email))` (UNIQUE parsial) — seluruhnya di `sql/01_schema.sql`.
- Pagination daftar memakai `COUNT(*)` + `LIMIT/OFFSET` (`ambil_halaman()`), bukan memuat seluruh tabel; pencarian memakai `ILIKE` dengan `ESCAPE '!'` lewat `pola_cari()`.

## 8. Kebutuhan Non-Fungsional

| Aspek | Deskripsi Kebutuhan |
|---|---|
| **Platform** | Aplikasi web responsif; wajib kompatibel di browser ponsel Android dan layar laptop; dapat dideploy di root domain Vercel (`https://<app>.vercel.app/`) dengan Supabase, aset statis via CDN, dan HTTPS |
| **Deployment** | `vercel.json` menyetel satu fungsi `vercel-php` untuk `api/index.php` (front controller, di bawah batas 12 fungsi paket Hobby, region `sin1`); `assets/**` statis; `/favicon.ico` 204 + cache harian dan aset hilang 404 di CDN; blokir 403 untuk `api/`/`sql/`/`includes/`/`tests/`/`vendor/`/`.git/`/ekstensi sensitif; rute halaman dan tak dikenal → `404.php` status 404; header keamanan dikirim CDN. `.vercelignore` mengecualikan `.git`, `.env*`, `tests/`, `sql/`, dan `*.md` |
| **Teknologi** | PHP Native, PostgreSQL, Front-End HTML/CSS; sesi PHP dan rate limit login disimpan di PostgreSQL (`app_sessions`, `login_attempts`) agar stateless di Vercel/Supabase |
| **Keamanan** | Hashing kata sandi, autentikasi berbasis sesi aman dengan penyimpanan PostgreSQL, pembatasan percobaan login (*rate limiting* per username+IP di `login_attempts`), durasi cookie sesi eksplisit (30 hari hanya jika "Ingat saya" dicentang), pemeriksaan ulang status akun (`is_aktif`) pada setiap request, validasi hak akses sisi server pada tiap rute tertutup, penggunaan *prepared statements* (pencegahan SQL Injection), *output escaping* (pencegahan XSS), validasi unggah berkas (tipe file, batasan ukuran) |
| **Kinerja** | Pencarian cepat dan respons tabel stabil untuk katalog ~250+ varian produk; paginasi SQL `LIMIT/OFFSET` untuk seluruh daftar utama; indeks FK/filter di `sql/01_schema.sql`; pencarian `ILIKE` aman wildcard |
| **Efisiensi Gambar** | Foto besar dikompresi di perangkat (HTML5 Canvas, maks 1000px, kualitas 85%, WebP) sebelum diunggah; *fallback* GD di server bila klien tidak mendukung; batas unggah 2 MB |
| **Input & Navigasi Mobile** | Navigasi pagination/pencarian memakai AJAX *partial swap* + *auto-scroll* halus tanpa reload penuh; draft transaksi multi-item disimpan di `sessionStorage` agar isian tidak hilang saat berpindah halaman; target sentuh ≥44px |
| **Keandalan** | Data tersimpan permanen di basis data (menghilangkan risiko kerusakan buku fisik); konsistensi nilai stok via *DB transactions* |
| **Kemudahan Penggunaan (Usability)** | Bahasa antarmuka Indonesia yang sederhana dan mudah dipahami; ukuran tombol sentuh ramah jari ponsel; tata letak bilah navigasi seragam di seluruh panel admin |
| **Ketersediaan** | Sistem dapat diakses daring tanpa kendala setiap saat, termasuk pada jeda pergantian sesi toko di siang hari |
| **Lokalisasi** | Antarmuka berbahasa Indonesia; format mata uang `Rp72.000`; format tanggal lokal seperti "Senin, 13 Okt 2026" |

### 8.1 Validasi Input, Keamanan Sesi, Rate Limiting & Penanganan Galat

Menutup temuan audit `BM-05`, `BM-06`, `LAP-04`, `PRD-14`, `USR-07`, `USR-09`, `USR-10`, `UMM-01`, `UMM-02`, `AKS-02`, `AUT-10`, dan `AUT-20`:

- **Tanggal kalender wajib valid di server.** Seluruh transaksi mutasi — Barang Masuk, Barang Keluar, dan Stock Opname — memvalidasi tanggal dengan `DateTime::createFromFormat('!Y-m-d', $tanggal)` + pembandingan `$dt->format('Y-m-d') === $tanggal` sebelum query dijalankan; `includes/mutasi.php::catat_transaksi()` mengulang validasi ini sebagai lapisan pertahanan kedua. Tanggal mustahil seperti `2026-13-45` atau `2026-02-30` ditolak dengan pesan "Tanggal tidak valid." dan tidak pernah sampai ke PostgreSQL sebagai `SQLSTATE[22008]`.
- **Nilai integer dibatasi sesuai tipe kolom.** Input `stok_minimum` pada form tambah/ubah produk hanya menerima rentang `0`–`2.147.483.647` (`FILTER_VALIDATE_INT` dengan `min_range`/`max_range`). Nilai `99999999999` ditolak sebagai kesalahan validasi sebelum `INSERT`/`UPDATE`, bukan `SQLSTATE[22003]`.
- **Detail `PDOException` tidak ditampilkan ke pengguna.** Handler admin dan `includes/mutasi.php` memakai pola `$e instanceof RuntimeException && !$e instanceof PDOException`; pesan `SQLSTATE` lengkap hanya ditulis ke `error_log()` server, sedangkan antarmuka menampilkan pesan umum "Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan."
- **Bukti regresi:** `tests/validasi_error_db_test.php` memverifikasi penolakan dua tanggal mustahil, `stok_minimum` di luar rentang, dan simulasi `PDOException` pada mutasi, memastikan tidak ada teks `SQLSTATE` yang tampil.
- **Tanggal transaksi tidak boleh melewati hari ini (menutup `BM-06`/`LAP-04`).** Validasi kalender ketat dilanjutkan dengan pembandingan `$tanggal > date('Y-m-d')` memakai zona waktu `Asia/Jakarta` (`includes/koneksi.php`). Pemeriksaan ada di handler `admin/barang_masuk.php`, `admin/barang_keluar.php`, `admin/stock_opname.php` dan diulang sebagai lapisan kedua di `includes/mutasi.php::catat_transaksi()`/`catat_opname()`, dengan pesan "Tanggal transaksi tidak boleh melebihi hari ini." Penolakan terjadi sebelum stok atau `mutasi_stok` berubah, sehingga transaksi masa depan tidak lagi mencampur stok hari ini dan neraca laporan tetap `stok awal + arus = stok akhir`. Elemen `<input type="date" name="tanggal">` juga diberi `max` hari ini, sedangkan `tanggal_expired` sengaja tidak dibatasi karena kedaluwarsa boleh di masa depan.
- **Bukti regresi tanggal masa depan:** `tests/tanggal_masa_depan_test.php` menolak besok dan `2030-01-01` pada barang masuk, barang keluar, dan opname tanpa mengubah stok/menambah baris mutasi; tanggal hari ini dan kemarin tetap tersimpan, dan barang masuk dengan `tanggal_expired` 2030 diterima.
- **Status akun diperiksa pada setiap request (menutup `USR-07`).** Setelah login/verifikasi OTP, penonaktifan akun oleh pemilik harus langsung berlaku. `includes/auth.php` menjalankan `SELECT is_aktif, role AS peran FROM users WHERE id_user = ?` pada setiap request admin; bila baris tidak ditemukan atau `is_aktif` tidak lagi aktif, sesi dan cookie dihapus (`session_destroy()`), sebuah sesi baru singkat menyimpan flash "Akun Anda telah dinonaktifkan. Hubungi pemilik toko.", lalu pengguna dialihkan ke halaman login. Perubahan peran ikut disinkronkan ke sesi. Permintaan potongan/AJAX (`?potongan=1`, `X-Requested-With`, atau `Accept: application/json`) dibalas **401 JSON** `{error, redirect}`, bukan potongan HTML login.
- **Bukti regresi sesi:** `tests/sesi_nonaktif_test.php` membuat akun penjaga sementara, membuktikan sesi aktif lolos, menonaktifkan akun di DB, lalu memverifikasi request berikutnya terputus (`302` ke login, `user_id` hilang, sesi lama mati) dan jalur AJAX menerima `401` JSON tanpa HTML login; data uji dihapus di akhir.
- **Validasi panjang nama & reset sandi pengguna (menutup `USR-09`/`USR-10`).** `admin/pengguna.php` memeriksa `mb_strlen($nama, 'UTF-8') > 255` sebelum query pada alur tambah maupun ubah, sehingga nama 300 karakter ditolak dengan pesan "Nama pengguna maksimal 255 karakter." alih-alih `SQLSTATE[22001]` dari kolom `VARCHAR(255)`. `includes/query.php::ubah_password_pengguna()` mengembalikan `rowCount() > 0`; reset sandi untuk `id_user` yang tidak ada menampilkan "Pengguna tidak ditemukan." tanpa menandai sukses.
- **Bukti regresi pengguna:** `tests/pengguna_validasi_test.php` menjalankan handler nyata via proses anak untuk menolak nama 300 karakter pada tambah dan ubah (tanpa baris baru/perubahan nama), menolak reset `id_user=999999` tanpa `flash_ok`, dan memastikan reset pengguna sah tetap sukses; akun uji dihapus di akhir.
- **Header keamanan HTTP (menutup `UMM-01`).** `includes/session.php::mulai_sesi()` mengirim `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, dan `Content-Security-Policy: frame-ancestors 'self'` untuk semua respons PHP sebelum output (`headers_sent()` dijaga). CSP halaman admin/publik yang dikirim belakangan memuat `frame-ancestors 'self'` agar penggantian header CSP tidak menghapus proteksi anti-framing.
- **Berkas internal & directory listing diblokir (menutup `AKS-02`).** `.htaccess` root memasang `Options -Indexes` dan membalas **403** untuk `sql/`, `includes/`, `tests/`, `.git/` serta berkas `*.sql`, `*.md`, `*.log`, `*.env`, `*.example`; `ErrorDocument 404` diarahkan ke `404.php`. README memuat padanan `location` Nginx dan catatan bahwa `php -S` mengabaikan `.htaccess`.
- **Halaman 404 khusus (menutup `UMM-02`).** `404.php` mengirim status **404** plus header keamanan, dan merender halaman bergaya aplikasi memakai kelas CSS yang sudah ada (tanpa CSS baru) dengan tombol kembali ke `index.php` dan login.
- **Bukti regresi HTTP:** `tests/keamanan_http_test.php` memeriksa header keamanan pada `auth/login.php` dan `404.php`, status 404 tanpa teks galat PHP, serta isi `.htaccess` untuk direktori dan ekstensi sensitif.
- **Pembatasan percobaan login (menutup `AUT-10`).** Login gagal maksimal **5 kali** dalam jendela **10 menit** per kombinasi `username + IP` (`$_SERVER['REMOTE_ADDR']`, header proxy tidak dipercaya). Setelah batas tercapai, kunci berlaku **15 menit (900 detik)**; handler memeriksa kunci **sebelum** query pengguna dan `password_verify()`, sehingga password yang benar pun ditolak dengan pesan "Terlalu banyak percobaan login gagal. Coba lagi dalam N menit." sampai masa tunggu berakhir. Login berhasil menghapus baris kunci. Penyimpanan utama ada di tabel PostgreSQL `login_attempts` melalui `INSERT ... ON CONFLICT (attempt_key) DO UPDATE` atomik, dengan fallback JSON di temp + `flock` hanya bila `$pdo` tidak tersedia. Dengan begitu penghitung tetap konsisten di beberapa instance Vercel dan tidak bisa direset hanya dengan membuang cookie.
- **Bukti regresi rate limit:** `tests/login_rate_limit_test.php` mensimulasikan 5 kegagalan (kegagalan ke-5 terkunci), percobaan ke-6 dengan password benar tetap ditolak, serta login sukses sebelum batas yang menghapus record kunci; `tests/stateless_storage_test.php` memverifikasi siklus DB langsung (5 kegagalan, tahan saat terkunci, reset menghapus baris).
- **Sesi stateless di PostgreSQL untuk Vercel/Supabase.** `includes/session.php` mendaftarkan `SesiPostgres` via `session_set_save_handler()` sebelum `session_start()`; `read` memfilter `last_activity >= now - gc_maxlifetime`, `write` memakai upsert `ON CONFLICT (session_id)`, `destroy` menghapus baris, dan `gc` membersihkan baris lama. `session_regenerate_id(true)` serta logout benar-benar menghapus ID lama dari `app_sessions`. Bila DB atau tabel belum siap, handler bawaan PHP dipakai agar `404.php`/`login.php` tetap berjalan; rate limit ikut jatuh ke berkas temp. Perilaku cookie “Ingat saya” (`lifetime=0` vs `2592000`) dan header keamanan tidak berubah.
- **Kesiapan deploy root domain Vercel.** `vercel.json` memakai satu front controller `api/index.php` (runtime `vercel-php@0.7.4`, cukup untuk batas 12 fungsi paket Hobby) yang memetakan `/`, `/index.php`, `/404.php`, dan `auth|admin/<nama>.php` ke berkas asli lewat whitelist ketat; path tak dikenal merender `404.php` status **404**. `vercel.json` memblokir direktori/ekstensi sensitif (termasuk akses langsung ke `api/`) dengan **403**, sedangkan `assets/**` tetap statis; `/favicon.ico` dibalas **204** dan aset hilang **404** tanpa menyentuh PHP. `includes/db.php` memakai koneksi PDO persisten, dan handler sesi melewati tulis `app_sessions` bila payload sama dan `last_activity` < 60 detik. `includes/session.php` menandai cookie `Secure` bila `HTTPS=on` atau `x-forwarded-proto: https` dari proxy Vercel. Semua tautan aset memakai `$base`/path relatif sehingga tidak bergantung pada nama subfolder. Pengujian: `tests/vercel_config_test.php`.
- **Durasi cookie sesi sesuai flag "Ingat saya" (menutup `AUT-20`).** `includes/session.php` tidak lagi mempertahankan durasi 30 hari hanya karena browser mengirim cookie sesi — halaman login sendiri membuat cookie sementara (`lifetime=0`) untuk token CSRF, sehingga login tanpa centang sebelumnya tetap berubah menjadi cookie persisten setelah `session_regenerate_id(true)`. Sekarang `lifetime` cookie bernilai **2592000** hanya bila `mulai_sesi(true)` dipanggil atau flag `$_SESSION['_ingat_saya']` ada; selain itu **0** (session cookie yang hilang saat browser ditutup). `auth/proses_login.php` menyetel flag saat centang aktif dan menghapusnya saat tidak, tepat sebelum regenerasi ID sesi; sesi "Ingat saya" yang sudah berjalan menerbitkan ulang cookie 30 hari pada setiap request (sliding expiration), dan `session.gc_maxlifetime` dinaikkan agar data server tidak dibersihkan lebih cepat dari cookie.
- **Bukti regresi cookie sesi:** `tests/session_ingat_saya_test.php` menjalankan server PHP nyata + cookie jar, lalu memverifikasi login tanpa centang tidak mengirim `Max-Age`/`Expires` (tetap `lifetime=0`, termasuk pada request berikutnya) dan login dengan centang mengirim `Max-Age=2592000` yang bertahan pada request berikutnya; akun uji dihapus di akhir.

## 9. Arah Desain Antarmuka (UI/UX)

Desain final merujuk pada berkas `Bukti_UI_UX_revisi5.pdf` (menggantikan rancangan *wireframe* awal proposal).

- **Gaya visual:** aksen ungu (rentang warna `#8B7CF6`), tombol sekunder bernuansa hitam lembut, kontainer kartu abu-abu lembut dengan sudut membulat (*rounded*), logo bulat "Sembako A1".
- **Warna indikator status:** Hijau = Tersedia, Kuning/Oranye = Menipis, Merah = Habis.
- **Tata letak Admin:** bilah navigasi samping kiri (Dasbor, Produk, Barang Masuk, Barang Keluar, Stock Opname, Pemasok, Laporan, Pengguna), panel info user dan tombol logout di bagian bawah.
- **Tata letak Penjaga:** bilah samping ringkas (Cek Harga, Barang Masuk, Barang Keluar).
- **Tata letak Publik:** navigasi bilah atas bersih tanpa bilah samping; menyertakan tombol pintas "Masuk Petugas".

**Daftar Halaman Desain (Telah Selesai Dirancang):**

1. Login
2. Dasbor Admin
3. Data Produk
4. Tambah Produk
5. Kategori (daftar + panel tambah)
6. Catat Barang Masuk (varian admin dan penjaga)
7. Catat Barang Keluar (varian admin dan penjaga)
8. Stock Opname
9. Pemasok (daftar + panel detail)
10. Tambah Pemasok
11. Laporan Persediaan
12. Pengguna (daftar + panel tambah)
13. Cek Harga & Stok (halaman kerja penjaga)
14. Katalog Pembeli (halaman publik)

**Halaman yang Sudah Diimplementasikan di Kode:** Ubah Produk, Ubah Pemasok/Kategori, Riwayat Stock Opname, dashboard analitik, pagination SQL + AJAX, serta smart-resize foto.

**Halaman/Status yang Masih Perlu Disempurnakan:** tampilan status kosong dan kesalahan (*empty/error states*) yang seragam, kop serta ringkasan rekap pada tata letak cetak, diagram donat kondisi stok, dan optimasi aksesibilitas (focus-visible, kontras, `scope="col"`).

## 10. Kriteria Keberhasilan

1. Seluruh master data barang terdata rapi beserta kategori, satuan, harga beli/jual, stok fisik, dan fotonya.
2. Setiap pencatatan barang masuk dan keluar langsung mengalkulasi stok secara *real-time* tanpa penghitungan manual.
3. Angka stok di sistem terbukti akurat sesuai dengan kondisi fisik saat periode uji coba berlangsung.
4. Barang yang menipis atau habis tertandai secara otomatis oleh sistem.
5. Penjaga toko dapat menemukan informasi stok dan harga barang dalam hitungan detik melalui pencarian.
6. Histori keluar-masuk stok dapat dilacak secara transparan kapan pun dibutuhkan.
7. Seluruh fungsionalitas lolos uji coba serta disetujui secara resmi oleh pihak pemilik toko.

## 11. Jadwal dan Tahapan Proyek (Milestones)

| Minggu | Agenda Kegiatan | Target (*Milestone*) |
|---|---|---|
| 1–4 | Wawancara mitra, penyusunan dan finalisasi proposal | CP-1 Proposal |
| 5–8 | Perancangan UI/UX dan basis data, integrasi front-end & back-end | CP-2 Milestone 1 |
| 9–12 | Uji coba demo sistem web dan pengujian bertahap dengan mitra | CP-3 Milestone 2 |
| 13–16 | Perbaikan bug, penyempurnaan UI, pengujian fungsional terstruktur | CP-4 Final / Gelar Karya |

**Pembagian Kerja (Proposal Tabel 7.1):** Manajemen proyek (Raja); perancangan skema DB/ERD/migrasi (Tegar); desain wireframe UI dan slicing HTML/CSS (Satria); logika fungsionalitas sistem (Tegar, Zaky): CRUD master, transaksi masuk/keluar, dan laporan.

**Mata Kuliah Terintegrasi:** Manajemen Proyek, Desain dan Pemrograman Web, Basis Data Lanjut, Sistem Informasi Manajemen.

## 12. Asumsi dan Mitigasi Risiko

**Asumsi**
- Pemilik dan penjaga toko bersedia mendisiplinkan diri mencatat seluruh transaksi stok ke aplikasi.
- Perangkat operasional (laptop/ponsel) dengan sambungan internet selalu tersedia di toko.
- Data inventaris awal dapat dikumpulkan langsung dari catatan buku lama atau melalui penghitungan fisik menyeluruh.

**Manajemen Risiko**

| Risiko | Peluang | Langkah Mitigasi |
|---|---|---|
| Penjaga lupa/melewatkan pencatatan barang keluar (akar masalah utama) | Tinggi | Formulir pencatatan barang keluar dibuat cepat dengan kontrol angka `±`; tautan langsung dari laman Cek Harga; audit Stock Opname berkala |
| Data stok awal berselisih dengan kondisi fisik | Sedang | Lakukan opname fisik menyeluruh sebelum sistem dirilis; gunakan fitur Stock Opname untuk penyesuaian |
| Koneksi internet toko lambat atau terputus | Sedang | Buat aset antarmuka seringan mungkin; minimalkan pemanggilan aset eksternal; beri pesan galat yang jelas saat gagal menyimpan |
| Perluasan lingkup (*scope creep*) ke sistem kasir/keuangan | Sedang | Tegaskan batas lingkup kerja; tolak penambahan fitur transaksi pada saat evaluasi berkala |
| Batasan waktu 16 minggu dengan kapasitas 4 anggota tim | Sedang | Terapkan prioritas P0/P1 secara ketat; fokus tuntaskan seluruh kebutuhan P0 terlebih dahulu |

## 13. Catatan Pertanyaan Terbuka dan Diskrepansi Dokumen

Perlu diselaraskan dan disepakati sebelum tahap pengembangan lanjut:

1. ~~**Ambang batas status "Menipis":**~~ — **Diputuskan:** `stok < stok_minimum` (stok sama dengan minimum masih `Tersedia`), sesuai `helpers.php::status_stok()`.
2. ~~**Hak akses pelaksanaan Stock Opname:**~~ — **Diputuskan:** hanya pemilik (`wajib_peran('pemilik')`).
3. **Cakupan Dasbor:** Gambar wireframe awal proposal (Gambar 6.3) hanya memuat tiga kartu statistik (Transaksi, Produk, Petugas) dan bilah navigasi terbatas. Desain akhir jauh lebih komprehensif. PRD ini mengacu pada desain UI/UX final; gambar proposal perlu diperbarui atau ditandai sebagai usang.
4. **Ketidaksesuaian keterangan gambar pada proposal:** Gambar 6.4 bertuliskan "Pencatatan Barang Masuk dan Keluar" padahal menampilkan formulir Tambah Produk; Gambar 6.5 bertuliskan "Katalog Pembeli" namun menampilkan tabel Data Produk milik admin. Perlu perbaikan penamaan atau penyesuaian tangkapan layar.
5. **Identitas Merek:** Wireframe awal menggunakan nama "Toko Sembako Online", sedangkan UI/UX final menggunakan "Sembako A1". Pastikan penamaan final yang disepakati mitra.
6. **Penamaan Entitas Pengguna:** Proposal mencatat Mas Ilham sebagai pemilik toko, sedangkan desain antarmuka menempatkan Bu Sri sebagai pemilik dan Mas Ilham sebagai penjaga toko. Perlu konfirmasi data riil dan peran sebenarnya.
7. **Komputasi widget dasbor "Terlaris Minggu Ini":** Apakah ditentukan murni berdasarkan volume unit keluar terbanyak dengan alasan `terjual`? Asumsi saat ini: ya.
8. ~~**Format berkas ekspor laporan:** Apakah berupa PDF, Excel/CSV, atau kedua-duanya untuk fungsi "Unduh Laporan" dan "Ekspor"?~~ — **Diputuskan:** CSV (UTF-8 dengan BOM agar terbaca rapi di Excel). PDF tidak diimplementasikan; "Cetak" memakai tata letak cetak peramban.
9. **Konversi satuan produk:** Barang yang sama sering kali dibeli dalam satuan karton/dus dan diecer per bungkus/pcs (cth. Aqua dus vs satuan). Pastikan apakah pencatatan sistem cukup menggunakan satu satuan tunggal per barang.
10. **Alamat dan nomor telepon toko** yang tertera pada katalog saat ini masih merupakan data contoh ("Jl. Contoh Raya No. 1").
11. **Tampilan foto kosong:** Katalog saat ini menggunakan kotak abu-abu *placeholder*; konfirmasikan apakah tampilan tersebut sudah memadai jika produk belum memiliki foto.
12. ~~**Validasi sesi kerja:**~~ — **Diputuskan:** `sesi_jaga` hanya informasi jadwal; tidak memblokir login. Sesi kerja pada transaksi keluar diisi otomatis/manual di formulir, bukan pembatas otorisasi.
