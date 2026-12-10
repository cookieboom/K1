# DESIGN.md — Toko Sembako A1

Sistem desain (*design system*) dan panduan konvensi UI untuk basis kode yang ada saat ini. Berkas ini merupakan sumber acuan utama untuk pengerjaan visual antarmuka; spesifikasi lingkup produk berada di berkas `PRD.md`.

- **Implementasi:** `assets/css/style.css` (satu berkas *stylesheet*, tanpa framework), `assets/js/app.js`, `assets/component/*.svg`
- **Status:** Didokumentasikan langsung dari kode yang sedang berjalan (*working code*), bukan dari rancangan mockup semata. Jika terdapat perbedaan antara kode dan berkas `docs/Bukti_UI_UX_revisi5.pdf`, maka **kode yang menjadi acuan utama** sampai dokumen desain diselaraskan kembali.

---

## 1. Identitas Visual

Minimalis, lembut, dan membulat (*rounded*). Konsep tampilan: satu layar = satu lembar putih mengambang di atas latar kanvas lavender. Warna ungu = aksi utama (*primary action*), warna mendekati hitam = aksi sekunder/dekstruktif.

**Logo** — bentuk cincin murni menggunakan CSS, tanpa berkas gambar:

```html
<span class="logo"></span>
```

Ukuran `34×34`, garis tepi `8px` dengan warna `--primary`, bagian tengah transparan. Pada latar gradasi atau kartu gelap, warna garis tepi otomatis berubah putih (`.card--gradient .logo`).

### Palet Warna

| Token | Nilai Hex | Penggunaan |
|---|---|---|
| `--bg` | `#E4E2EF` | Latar kanvas halaman di balik kerangka utama (*shell*) |
| `--surface` | `#FFFFFF` | Kerangka lembar utama, baris tabel, input di dalam kartu lembut |
| `--soft` | `#F5F5F8` | Kontainer kartu, *chip*, tab nonaktif, warna dasar input |
| `--soft-hover` | `#EBEBF0` | Efek *hover* untuk permukaan elemen bernuansa *soft* |
| `--text` | `#17171C` | Teks utama (*body text*) |
| `--muted` | `#8E8E99` | Teks sekunder, judul kolom tabel, keterangan satuan |
| `--dark` | `#1D1D23` | Tombol sekunder, kartu info gelap, *chip* aktif, ubin ikon gelap |
| `--dark-hover` | `#34343D` | Efek *hover* untuk elemen gelap |
| `--primary` | `#8B7CF6` | Tombol utama, item menu aktif, cincin fokus keyboard, warna ikon |
| `--primary-hover` | `#6F5EF0` | Efek *hover* untuk warna utama |
| `--gradient` | `135deg #A99CFA → #6B59EE` | Kartu *hero* bergradasi (halaman login, katalog publik) |
| Aksen lavender | `#EEEBFE` | Ubin ikon lembut, aksen tombol *stepper* |
| Aksen avatar | `#DCD6FD` | Latar belakang lingkaran avatar inisial nama |

Status Stok (dihitung dinamis melalui fungsi `status_stok()` di `includes/helpers.php`, tidak disimpan statis di DB):

| Status | Warna Teks | Warna Latar | Kelas CSS |
|---|---|---|---|
| Tersedia | `#1E8A4C` | `#E5F6EC` | `.status_available` |
| Menipis (0 < stok < min) | `#C27400` | `#FFF2DE` | `.status_low` |
| Habis (stok = 0) | `#B42326` | `#FDE9E9` | `.status_out` |

Stock Opname memakai lencana verifikasi terpisah: `Sesuai` (`.status_available`), `Selisih` (`.status_low`), dan `Belum` (`.status_belum`, teks `--muted` di atas `--soft`), masing-masing dengan ikon centang/peringatan/jam. Tiga kartu ringkasan memakai latar hijau lembut, amber lembut, dan abu-abu netral. Batch kedaluwarsa memakai ulang lencana status yang sama: `Expired` = `.status_out` (merah) dan `Hampir Expired` = `.status_low` (kuning), tanpa kelas CSS baru.

Kelas utilitas warna teks: bahaya/merah `.text-danger`; peringatan/kuning `.text-warning`; utama/ungu `.text-primary`; sukses/hijau `.text-success`; netral/gelap `.text-dark`.

### Tipografi

`--font: 'Plus Jakarta Sans', sans-serif` (Google Fonts, ketebalan *font weight* 400/500/600/700).

| Elemen | Ukuran / Ketebalan | Keterangan |
|---|---|---|
| `.display` | 40px / 600 | Judul utama *hero*, angka statistik besar. Turun ke 30px di layar ≤640px |
| `h1` | 30px / 600 | Judul halaman, `letter-spacing: -0.01em` |
| `h3`, `h4` | 15px / 600 | Judul kartu, judul baris data |
| Body | 14px / 400, *line-height* 1.5 | Paragraf teks umum |
| `label` | 13px / 600 | Label kolom input formulir |
| `.small` | 12px | Keterangan tambahan, metadata, angka jumlah |
| `.price` | 22px / 600 | Tampilan harga jual pada kartu produk |
| `.price--lg` | 30px / 600 | Harga jual besar pada kartu Cek Harga |
| `.muted` | — | Hanya kelas warna teks: `#8E8E99` |

### Jari-Jari Lengkungan (*Radius*) & Jarak Spasi

Nilai lengkungan (*border-radius*): `32` kerangka utama (*shell*) · `28` kartu utama · `24` kartu lembut (*soft card*), *chip*, tab, item navigasi · `20` *stepper*, pil *chip* · `18` *thumbnail* · `16` ubin (*tile*), ujung baris tabel · `14` input formulir, notifikasi peringatan · `50%` lingkaran ikon, avatar, logo.

*Padding* halaman `20px` (`8px` pada layar ≤640px); *padding* kerangka utama `28px 32px` (`20px 16px` pada layar ≤640px); *padding* kartu `32px` (`24px` jika berada di dalam kartu *soft*); jarak tumpukan vertikal (*stack gap*) `16px`; jarak baris (*row gap*) `10px`; jarak *grid* `18px`; jarak pemisah antar-seksi navigasi samping `40px`.

---

## 2. Tata Letak (Layout)

```
body (--bg, padding 20px)
└─ .shell (lembar putih, radius 32, tinggi minimal calc(100vh - 40px))
   ├─ header / baris navigasi
   └─ .split (baris, gap 20)  →  main + .aside (lebar tetap 340px)
```

- Kontainer `.shell` digunakan pada **setiap** halaman. Jangan pernah menaruh konten langsung di bawah tag `body`.
- `.split` menempatkan elemen anak secara berdampingan dengan rasio `flex: 1`; elemen anak dengan kelas `.aside` memiliki lebar tetap `340px`.
- `.stack` = flexbox arah vertikal, spasi `16px`. `.row` = flexbox arah horizontal rata tengah, spasi `10px`. Modifier pendukung: `.between` (*space-between*), `.start` (*flex-start*), `.center` (*place-items center*), `.fill` (*flex: 1*), `.push` (*margin-top auto*), `.push-left` (*margin-left auto*), `.scroll` (*overflow-x auto* untuk tabel data), `.narrow` (*max-width 400px*, formulir rata tengah).
- `.cols` = grid responsif otomatis (*auto-fit*) dengan lebar kolom minimal 180px; `.cols--2` = grid tetap 2 kolom.
- `.grid` = tata letak grid untuk katalog/produk: 4 kolom pada tampilan desktop.

### Kerangka Halaman Panel Admin

```php
<?php
require_once __DIR__ . '/../includes/auth.php';   // wajib di baris pertama
wajib_peran('pemilik');                            // hanya untuk halaman khusus pemilik
$page_title = 'Produk';
include __DIR__ . '/../includes/header_admin.php';
?>
    <header class="row between">
        <h1>Data Produk</h1>
        <div class="row">…aksi…</div>
    </header>

    <section class="card card--soft stack fill">…konten…</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
```

Variabel `$page_title` memiliki dua fungsi sekaligus: akhiran judul peramban (*browser tab*) dan penanda item aktif di menu samping. Menu bilah samping dikelola di berkas `includes/header_admin.php`; halaman aktif otomatis mendapatkan kelas `.active`, ikon panah (*chevron*), serta atribut `aria-current="page"`.

Daftar menu navigasi mengikuti peran pengguna: 8 menu untuk pemilik (Dasbor, Produk, Barang Masuk, Barang Keluar, Stock Opname, Pemasok, Laporan, Pengguna) dan 3 menu untuk penjaga (Cek Harga, Barang Masuk, Barang Keluar) - dilengkapi kartu profil pengguna di bagian paling bawah yang memuat avatar inisial, nama, label peran ("Pemilik Toko"/"Penjaga Toko"), dan tombol keluar (*logout*). Pesan *flash* (`$_SESSION['flash']`) ditampilkan sekali di bagian atas `<main>` sebagai `.alert`.

### Titik Putus Responsif (*Breakpoints*)

| Lebar Layar | Perilaku Responsif |
|---|---|
| ≤ 1400px | Tata letak `.split.fill` bertumpuk vertikal (formulir utama di atas `.aside`) agar ruang tabel tetap longgar |
| ≤ 1100px | Navigasi samping berubah menjadi bilah atas + tombol hamburger (`#nav-toggle-btn`, `.nav-open`), `.split` bertumpuk, grid katalog menjadi 2 kolom |
| ≤ 640px | *Padding* body menjadi 8px, *padding* kerangka utama 20px/16px, *padding* kartu 24px, ukuran teks `.display` menjadi 30px, grid dan `.cols--2` menjadi 1 kolom penuh |

Aturan tampilan ponsel: antarmuka harus tetap nyaman dioperasikan pada resolusi lebar 360px dengan target sentuhan tombol minimal 44px. Tombol utama secara baku memiliki tinggi 48px — pertahankan standar ini.

---

## 3. Komponen Antarmuka

### Tombol (Buttons)

```html
<a class="btn" href="…">Batal</a>
<button class="btn btn--primary" type="submit">Simpan</button>
<button class="btn btn--dark" type="submit">Simpan</button>
<a class="btn btn--icon" href="…" aria-label="Ubah">…ikon…</a>
```

| Kelas | Tampilan Visual | Makna Penggunaan |
|---|---|---|
| `.btn` | Latar putih/soft + garis tepi tipis gelap 1px | Netral: Batal, Ekspor, tombol sekunder |
| `.btn--primary` | Latar pejal `--primary`, teks putih | Aksi utama: Simpan, Tambah, Cari |
| `.btn--dark` | Latar pejal `--dark`, teks putih | Aksi utama alternatif (Barang Keluar, Masuk Petugas) |
| `.btn--danger` | Latar pejal `--danger` (`#B42326`), teks putih | Konfirmasi aksi destruktif di dialog hapus |
| `.btn--icon` | Lingkaran 40px tanpa garis tepi | Tombol ubah, hapus, tutup, atau pengatur angka *stepper* |

Aturan penataan: tinggi 48px (tombol ikon 40px, *stepper* 32px), lengkungan sudut 24px, ketebalan teks 600, spasi `gap: 8px` sebelum ikon. Jangan pernah menyandingkan dua tombol varian *primary* berdampingan. Aksi destruktif (seperti hapus) memakai dialog `<dialog id="dialog-hapus">` di `includes/footer.php`; tombol konfirmasinya memakai `.btn--danger` (merah pejal), sedangkan tombol Batal memakai `.btn` netral.

### Kolom Isian (Inputs)

```html
<label>Nama produk
    <span class="input"><input type="text" name="nama" required></span>
</label>

<label class="input"><?php echo ikon('search'); ?><input type="search" name="q"></label>
```

Elemen `.input` berfungsi sebagai kotak pembungkus (tinggi 48px, latar `--soft`, sudut lengkung 14px, area ikon di sebelah kiri). Input di dalam kontainer `.card--soft` otomatis memiliki latar berwarna putih. Indikator fokus berupa garis tepi ungu 2px melalui selektor `:focus-within`. Gunakan `.input--area` untuk area teks (*textarea*), dan `.input--search` untuk kolom pencarian berbentuk kapsul setinggi 56px dengan tombol terintegrasi di dalamnya. Tambahkan `.input--wide` bila kolom pencarian harus memenuhi lebar konten (Cek Harga).

Kolom isian yang hanya bisa dibaca (`Dicatat oleh`) menggunakan atribut `readonly` + ikon gembok + teks keterangan "otomatis". Jangan gunakan atribut `disabled` pada kolom yang nilainya wajib terkirim ke server saat formulir disubmit.

### Tombol Filter (Chips), Tab Navigasi, dan Lencana (Badges)

- `.chip` — tombol kapsul untuk filter data; kelas `.chip.active` = kapsul gelap dengan teks putih; `.chip--glass` = kapsul transparan untuk kartu bergradasi/gelap.
- `.tabs` — pembungkus kendali segmen yang menampung dua `.chip` berdampingan (contoh: Barang Masuk / Barang Keluar), di mana segmen aktif berwarna gelap.
- `.status` + `status_*` — lencana status ketersediaan barang dengan titik indikator otomatis via pseudo-elemen `::before`. Penulisan teks status harus presisi: `Tersedia`, `Menipis`, atau `Habis`.
- `<select class="status text-primary">` merupakan solusi sementara yang saat ini digunakan untuk dropdown "Alasan" pada modul Barang Keluar. Lebih disarankan memakai gaya komponen `.select` tersendiri saat diperbarui nanti.

### Kontainer Kartu (Cards)

| Kelas | Penggunaan |
|---|---|
| `.card` | *Padding* 32px, lengkungan 28px, tanpa warna latar belakang bawaan |
| `.card--soft` | Warna latar `--soft`, *padding* 14px (24px jika berada di dalam tag `main`) — kartu konten standar |
| `.card--dark` | Kartu berwarna mendekati hitam dengan teks putih — panel informasi (seperti jam buka toko) |
| `.card--gradient` | Kartu dengan warna gradasi ungu dan teks putih — panel formulir login, *hero banner* katalog |

Struktur kartu: gunakan `.card--soft stack` untuk konten berorientasi vertikal; blok bagian dalam menggunakan kelas `.tile` (ubin putih, lengkungan 16px, *padding* 12px/14px) untuk baris data daftar di dalam kartu lembut.

### Tabel Data Bergaya Kartu

```html
<section class="card card--soft stack fill">
    <div class="scroll">
        <table class="table">…</table>
    </div>
    <footer class="row between push">…jumlah data + paginasi…</footer>
</section>
```

Tiap baris data tabel tampak seperti kartu putih terpisah (`border-spacing: 0 8px`), dengan sudut sel pertama dan terakhir membulat. Sel judul tabel (*th*) berukuran 12px dengan warna *muted* dan tidak dicetak tebal. Semua isi sel diberi aturan `white-space: nowrap` → selalu bungkus elemen tabel di dalam kontainer `.scroll`.

### Pengatur Kuantitas (Stepper)

```html
<div class="row stepper">
    <button class="btn btn--icon" type="button" data-step="-">–</button>
    <input type="number" name="jumlah[]" min="1" max="STOK">
    <button class="btn btn--icon btn--primary" type="button" data-step="+">+</button>
</div>
```

Dijalankan oleh logika di berkas `app.js`: atribut `data-step` mengubah nilai input angka di sampingnya sekaligus memicu ulang event `input`. Baris tabel wajib menyertakan atribut `data-stok` agar kalkulasi selisih stok secara langsung (*live math*) dapat berfungsi.

### Area Unggah Berkas Foto (Dropzone)

```html
<label class="tile drop center">
    <img alt="" hidden data-preview>
    <span class="text-primary" data-ikon-unggah>…ikon upload…</span>
    <span data-info-file>Klik untuk memilih foto…</span>
    <input type="file" name="foto" accept="image/jpeg,image/png">
</label>
```

Memiliki garis putus-putus (*dashed*) bernuansa lavender dengan tinggi minimal 300px. Skrip JavaScript memanggil `perkecilFoto()`: foto >1000px atau >200 KB diperkecil lewat `<canvas>` (sisi terpanjang maks 1000px, kualitas 85%) dan dikonversi ke WebP, dengan cadangan JPEG bila WebP tidak didukung. Batas 2 MB diperiksa **setelah** resize; pratinjau memakai `URL.createObjectURL`, dan tombol Simpan ditunda sampai proses foto selesai. Server mengulangi validasi (MIME via `getimagesize`, ekstensi dari MIME, nama berkas acak) serta menjalankan `kompres_gambar()` berbasis GD sebagai *fallback* bila klien mengirim berkas besar/WebP yang belum dikompresi. Hasil kompresi ditulis ke folder sementara, lalu `includes/storage.php` mengunggahnya ke Supabase Storage (bila `SUPABASE_URL` + `SUPABASE_SERVICE_ROLE_KEY` diset) atau memindahkannya ke `assets/img/produk/` (lokal); kolom `produk.foto` menyimpan URL publik atau nama berkas lokal.

### Batang Stok (Progress Bar)

```html
<progress class="bar text-warning" max="36" value="4" aria-label="Stok 4, minimum 12">4</progress>
```

Memakai elemen asli `<progress>` agar lebar isi tidak perlu atribut `style` (ditolak CSP `style-src 'self'`). Tinggi 4px, kapsul penuh, trek `--soft-hover`; warna isi mengikuti `currentColor` sehingga cukup menambahkan `text-primary` (Tersedia), `text-warning` (Menipis), atau `text-danger` (Habis). Skala `max` = 3× `stok_minimum` (atau 30 bila minimum 0).

### Komponen Paginasi

Daftar admin memakai paginasi **server-side** melalui `helpers.php::nav_halaman(array $halaman, string $label)`. `query.php::ambil_halaman()` menghitung `COUNT(*)`, menjepit nomor halaman ke rentang valid, lalu mengambil satu halaman dengan `LIMIT/OFFSET`. `nav_halaman()` mencetak info "Menampilkan X–Y dari N …" dan maksimal lima tombol (awal, halaman sekitar, akhir) dengan `aria-current="page"` pada halaman aktif. Untuk daftar admin, parameter URL baku adalah `hal` (bukan `page`). Katalog publik memakai mekanisme terpisah (`page` + `[data-muat-lagi]`, lihat di bawah).

| Halaman | Baris/halaman | Sumber data / pemanggil |
|---|---|---|
| `admin/produk.php`, `admin/kategori.php` | 5 | `halaman_produk()` / `halaman_kategori()` |
| `admin/barang_masuk.php`, `admin/barang_keluar.php` | 5 | `halaman_produk()` |
| `admin/cek_harga.php` | 5 | `halaman_produk(..., id_kategori:)` |
| `admin/stock_opname.php` | 10 | `halaman_produk()` |
| `admin/laporan.php` (riwayat) | 7 | `ambil_riwayat_mutasi(..., $per_hal, $offset)` |
| `index.php` (katalog publik) | 8 | `halaman_produk(..., 8, get_teks('page'))` |

```html
<div class="scroll" data-paginasi-ajax id="area-daftar">...</div>
<footer class="row between push">
    <p class="muted small">Menampilkan 1–5 dari 8 produk</p>
    <nav class="row" aria-label="Halaman">...</nav>
</footer>
```

**AJAX partial swap:** kontainer daftar diberi `[data-paginasi-ajax]` dan formulir pencarian `[data-cari-server]`. `app.js` mencegat klik tautan pagination serta submit formulir GET, mengambil halaman penuh lewat `fetch`, lalu hanya menukar isi kontainer tersebut (plus elemen `[data-ajax-refresh]` seperti "N hasil"/"N produk"). `history.pushState` memperbarui URL dan `popstate` memuat ulang area, sehingga tombol back/forward tetap bekerja. Nilai kontrol formulir disinkronkan dari URL. Bila kontainer hasil berada di luar viewport, `scrollIntoView({ behavior: 'smooth', block: 'start' })` menggulir halus ke awal daftar; bila masih terlihat, posisi gulir dipertahankan. Tanpa JavaScript, tautan `?hal=` tetap berfungsi sebagai navigasi GET biasa.

Katalog publik `index.php` tetap memakai paginasi **server-side berbasis potongan**: `?page=N` menjadi URL yang bisa dibagikan dan fallback tanpa JavaScript, sedangkan `app.js` memuat halaman berikutnya lewat `fetch` ke `?page=N&potongan=1` (hanya kartu produk dari `includes/kartu_produk.php`) melalui `IntersectionObserver` pada `[data-muat-lagi]` dengan `rootMargin: 600px`. Saat semua halaman termuat, penanda diganti teks "Semua barang sudah ditampilkan." Tombol "Muat lebih banyak" tetap berfungsi sebagai tautan biasa bila skrip gagal.

### Draft Transaksi Multi-Item

Formulir `admin/barang_masuk.php`, `admin/barang_keluar.php`, dan `admin/stock_opname.php` memakai atribut `data-draft="masuk|keluar|opname"`. Setiap perubahan pada baris produk direkam `app.js` ke `sessionStorage` dengan kunci `draf:<id_user>:<jenis>`; saat halaman dimuat ulang, berpindah pagination, atau berganti hasil pencarian, nilai jumlah/alasan/stok fisik dipulihkan berdasarkan `data-id-produk`. Produk yang berada di halaman lain ikut terkirim sebagai input tersembunyi (`id_produk[]`, `jumlah[]`, `alasan[]`, atau `stok_fisik[id]`/`keterangan[id]`) ketika formulir disubmit. Setelah simpan sukses, server menandai `$_SESSION['draft_selesai']` dan `body[data-draft-selesai]` memicu penghapusan draft. `app.js` memperbarui `[data-ringkasan]` bila elemen itu ada, tetapi **tidak ada view yang mencetaknya saat ini** sehingga ringkasan "N produk · N unit" belum tampil; progres opname `[data-opname-progress]` sudah dirender `admin/stock_opname.php` dan diperbarui setelah swap AJAX.

### Notifikasi, Garis Pembatas, dan Avatar

- `.alert` - khusus untuk notifikasi sebaris: teks merah di atas latar merah muda untuk galat, atau `.alert--ok` (teks hijau `--success`, latar `--success-bg`) untuk konfirmasi sukses seperti "Barang masuk BM-0001 tersimpan". Selalu gunakan atribut `role="alert"`; pesan diambil dari `$_SESSION['flash']` dan ditampilkan sekali di atas `<main>` oleh `header_admin.php`.
- `.divider` — garis pemisah horizontal dengan teks label di tengah (contoh: teks "atau" antara tombol masuk dan tautan katalog).
- `.avatar` — lingkaran berdiameter 44px yang memuat inisial nama dengan latar belakang warna `#DCD6FD`.

### Filter Otomatis, Kartu Tautan, dan Kartu Ringkas

Berbagai kait `data-*` menyambungkan kontrol formulir ke `app.js` tanpa perlu skrip per halaman:

- `[data-kirim-otomatis]` pada `<form method="get">` — setiap `change` pada `select` langsung mengirim formulir; input `type="date"` dikecualikan agar halaman tidak dimuat ulang dua kali dan rentang dikirim lewat tombol ✓. Dipakai formulir filter `admin/laporan.php`.
- `[data-cetak]` pada tombol — memanggil `window.print()`; tata letak cetak diatur `@media print` (lihat §9).
- `.kartu-tautan` pada `<article class="card card--soft">` — kartu yang seluruh isinya dapat diklik lewat tautan di dalamnya; diberi `aria-current="true"` saat menandai item yang sedang terbuka di panel detail. Dipakai grid pemasok.
- `.card--ringkas` — kartu statistik laporan (padding lebih padat); paduannya `.card--gradient` dan `.card--dark` masing-masing untuk barang masuk dan barang keluar, dengan *chip* `.chip--glass` merinci terjual/rusak/kedaluwarsa/opname.
- `[data-baris-kosong]` — baris tabel penanda "tidak ada data"; dikecualikan dari hitungan paginasi dan disembunyikan otomatis bila ada baris data.

### Status Data Kosong (Empty State)

Belum memiliki komponen khusus yang baku. Pola yang saat ini diterapkan adalah kartu lembut dengan teks rata tengah berwarna abu-abu redup (*muted*) disertai tautan pemulihan:

```html
<p class="card card--soft muted text-center">Tidak ada … <a href="…">Lihat semua</a></p>
```

---

## 4. Pola Tata Letak Halaman

**Halaman Daftar (List Page)** — Bagian header (judul h1 + aksi utama) → bilah alat / *toolbar* (formulir pencarian `[data-cari-server]` + *chip* filter kategori) → kartu lembut `[data-paginasi-ajax]` yang menampung tabel dengan pembungkus `.scroll` → bagian footer berisi `nav_halaman()` (info total + tombol halaman). Pencarian dikirim via `GET` ke halaman yang sama (`?q=`, `?kategori=`, `?hal=`) dan dipercepat AJAX *partial swap*; tanpa JavaScript formulir tetap berfungsi biasa. Pindah halaman/pencarian tidak boleh menghilangkan isian header transaksi — draft `sessionStorage` menanganinya.

**Halaman Formulir (Form Page)** — Bagian header dilengkapi remah roti (*breadcrumb*, contoh: `Produk › Tambah Produk`) + tombol ikon silang untuk menutup → `<form class="split fill">` dengan kartu lembut di sisi kiri (terbagi atas seksi info dasar, harga, dan stok) dan `.aside` di sisi kanan (area unggah foto) → baris footer yang ditahan di bagian bawah dengan kelas `.push` yang memuat teks pengingat, tombol Batal, dan tombol Simpan.

**Halaman Mutasi Stok (Masuk/Keluar)** — Bagian header dilengkapi kontrol beralih tab `.tabs` → kartu lembut dengan bidang input informasi umum via kelas `.cols` (tanggal, pemasok/sesi, nama pencatat) → area `[data-paginasi-ajax]` berisi bilah pencarian, tabel 5 baris per halaman, dan `nav_halaman()` → catatan peringatan footer + tombol Batal + tombol Simpan → panel samping `.aside` berisi daftar transaksi hari ini ("Masuk Hari Ini" / "Keluar Hari Ini") yang disusun menggunakan baris `.tile`. Tabel Barang Masuk memiliki kolom tambahan "Kedaluwarsa" (`<input type="date" name="kedaluwarsa[]">`, opsional) per baris; nilai ikut tersimpan di draft dan dipulihkan saat pindah halaman. Formulir memakai `data-draft="masuk|keluar"` agar isian bertahan saat pindah halaman/pencarian; produk dari halaman lain dikirim lewat input tersembunyi. Baris ringkasan `N produk · N unit` belum dirender di view — hook `[data-ringkasan]` baru disiapkan di `app.js`.

**Halaman Stock Opname** — Header h1 + jumlah produk/kategori → kartu lembut berisi `.cols` (tanggal, target kategori, petugas readonly) → tiga kartu ringkasan `.grid.grid--3` untuk Sesuai / Ada selisih / Belum dihitung, masing-masing horizontal: ikon bulat 44px di kiri, label dan angka "N produk" di kanan → area `[data-paginasi-ajax]` dengan pencarian/kategori GET dan tabel 10 baris per halaman berisi stok sistem, input stok fisik, selisih bertanda, lencana status, dan catatan → footer progres `x / y terverifikasi` + tombol "Simpan Penyesuaian" → kartu riwayat di bawahnya. Baris produk yang masih memiliki batch expired aktif menampilkan baris kecil `N unit expired` (`text-danger` + ikon `alert`) di bawah kode produk. Filter kategori dan pencarian dikirim ke server (`?kategori=`, `?q=`, `?hal=`) sehingga isian di halaman lain tetap aman di `sessionStorage`; `app.js::hitungOpname()` memperbarui selisih, status, `required` catatan, dan ringkasan pada halaman aktif. Server tetap menghitung ulang selisih dari stok DB yang dikunci dan memvalidasi semua baris non-kosong, termasuk yang tersembunyi di halaman lain.

**Dasbor (Dashboard)** — Judul h1 + tombol cepat "Catat Barang Masuk" → baris `.grid` berisi empat kartu ringkas: barang masuk hari ini, barang keluar hari ini (dengan pembanding kemarin), nilai persediaan (kartu gradasi), dan kerugian bulan ini (kartu gelap) → `.split` dengan kolom utama berisi kartu tren batang "Masuk vs keluar · 7 hari" serta `.cols--2` untuk "Terlaris bulan ini" dan "Aktivitas terbaru"; `.aside` berisi dua kartu: panel "Perlu perhatian kedaluwarsa (N)" — daftar batch aktif dengan nama produk, kode, sisa unit, tanggal, lencana `Expired`/`Hampir Expired`, dan tombol "Catat barang keluar" — lalu panel "Perlu restok (N)". Angka diambil dari `mutasi_stok`, `produk`, dan fungsi dasbor di `includes/query.php`. Diagram donat kondisi stok dan indikator sesi jaga belum ditambahkan.

**Halaman Pemasok** — Header h1 + pencarian `#search-input` (saring kartu di browser) + tombol "Tambah Pemasok" → tata letak `.split`: kiri grid `.grid.cols--2` berisi kartu `.card--soft.kartu-tautan` (avatar inisial, nama sebagai tautan `?id=`, kontak · telepon, footer "Pasokan terakhir" + "N× bulan ini"), kanan `.aside` panel detail berisi kontak/telepon/alamat dalam baris `.tile`, daftar produk yang dipasok bulan ini, dan riwayat nomor BM. Kartu yang sedang dibuka diberi `aria-current="true"`. Keadaan kosong memakai `[data-kosong-cari]`. Footer panel memuat tombol hapus (`form.form-hapus` + `csrf_field()`, hanya tampil bila pemasok belum punya pasokan) yang dikonfirmasi lewat `#dialog-hapus`, lalu "Ubah" dan "Catat Masuk"; server tetap memeriksa ulang riwayat sebelum menghapus.

**Halaman Tambah/Ubah Pemasok** — Halaman tersendiri (`pemasok_tambah.php`, `?id=` untuk mode ubah) dengan formulir `.card--soft` berisi nama, kontak, telepon, dan alamat (`.input--area`), serta tombol Batal + Simpan di footer `.push`.

**Halaman Pengguna** — Header h1 + tombol "Tambah Penjaga" → `.split`: kiri berisi navigasi tab `.chip` (Semua / Admin N / Penjaga N) dan kartu tabel berisi avatar+nama+`@username`, lencana peran (`.badge--dark` untuk Admin), sesi jaga, login terakhir (`waktu_login()`), sakelar aktif berupa formulir POST, serta aksi ubah dan atur ulang sandi; kanan `.aside` panel kontekstual yang dibuka lewat `?tambah=1`, `?ubah=<id>`, atau `?reset=<id>`. Baris akun nonaktif diberi kelas `.nonaktif`.

**Halaman Laporan Persediaan** — Header h1 + tombol "Cetak" (tautan `?semua=1` + `data-cetak`) dan "Unduh Laporan" (tautan ke `?unduh=csv`, mempertahankan filter aktif lewat `url_query()`) → formulir filter `[data-kirim-otomatis]` berisi periode (select), rentang kustom (dua input `date` + tombol ✓), jenis pergerakan, kategori, dan pencatat → empat kartu `.card--ringkas` dalam `.grid`: stok awal (soft), barang masuk (gradient, memuat jumlah transaksi dan nominal beli), barang keluar (gelap, *chip* terjual/rusak/kedaluwarsa/opname + nominal jual), dan stok akhir (soft) → kartu tabel riwayat mutasi dengan paginasi SQL 7 baris (`?hal=`) dan `nav_halaman()` di footer. Nilai filter selalu dipertahankan sebagai `selected`/`value` agar pencarian tidak ter-reset setelah submit.

**Katalog Belanja Publik** — Bagian header: logo toko + tombol gelap "Masuk Petugas" → tata letak `.split`: kartu *hero* gradasi berisi bilah pencarian dan kartu gelap berisi informasi jam operasional toko serta alamat fisik → baris navigasi filter kategori berupa *chip* (seluruh kategori selalu ditampilkan) → tata letak `.grid` kartu produk → navigasi paginasi → tidak memerlukan navigasi footer. Struktur kartu produk: kontainer `.card--soft`, foto produk (`.thumb`, tinggi 158px, `overflow: hidden`), label kategori `.small` abu-abu, judul nama produk `h3`, harga `.price` + `/satuan`, indikator sisa stok + lencana status ketersediaan. Gambar di `.thumb` diposisikan absolut `inset: 0`; CSS aktual memakai `object-fit: cover` (foto dipotong rapi), sedangkan pratinjau unggah `.drop img` dan modal perbesar `.modal--gambar img` memakai `object-fit: contain` agar foto terlihat utuh. Kelas `.out` (Habis) membuat foto dan judul produk menjadi abu-abu redup.

**Cek Harga & Stok (Penjaga)** — Header h1 + tombol gelap "Catat Barang Keluar" → formulir pencarian `GET` selebar konten (`.input--search.input--wide`) berisi ikon kaca pembesar, jumlah hasil `data-jumlah-hasil`, dan tautan hapus `✕` → baris `.chip` kategori dengan "Semua" sebagai bawaan → `.grid.grid--3` kartu produk (5 per halaman) → `nav_halaman()` di footer. Anatomi kartu: baris atas ikon `tag` dalam `.icon--soft` + lencana `.status`; nama `h3`; harga `.price--lg` + keterangan `harga jual`; ubin putih `.tile` berisi "Stok", angka sisa berwarna sesuai status, `/min N`, dan `<progress class="bar">`. Penyaringan kategori dan pencarian disimpan di URL (`?kategori=&q=&hal=`); area daftar `[data-paginasi-ajax]` ditukar tanpa reload, jumlah hasil `[data-ajax-refresh]` ikut diperbarui, dan pada tampilan mobile daftar digulir halus ke atas bila hasil baru berada di luar viewport. Tanpa JavaScript, pencarian/pagination tetap berfungsi lewat GET dan keadaan kosong `[data-kosong-cari]` tampil dari server.

---

## 5. Standar Penggunaan Ikon

Tersedia 28 berkas ikon SVG di dalam direktori `assets/component/`. Hindari menyematkan kode SVG mentah secara manual di berkas tampilan antarmuka:

```php
<?php echo ikon('box', 20); ?>
```

- Ukuran standar adalah 18px; 22px untuk menu bilah samping; 16px untuk baris tabel dan catatan kaki; 24–32px untuk area unggah foto atau penampung status kosong.
- Output fungsi otomatis menyertakan atribut `aria-hidden="true"` — pastikan setiap tombol yang hanya berupa ikon memiliki atribut pelengkap `aria-label` pada elemen pembungkusnya.
- Daftar nama ikon yang tersedia: `alert basket box calendar check chevron clipboard-check clock download file-text house image keluar lock log-out map-pin masuk pencil phone plus search tag trash truck upload user users x`.

---

## 6. Standar Penulisan dan Format Konten

- Bahasa antarmuka: Bahasa Indonesia, gunakan format kalimat biasa (*sentence case*) untuk teks penjelasan, dan huruf kapital di awal kata (*Title Case*) untuk label menu dan tombol (`Barang Masuk`, `Simpan Produk`).
- Format mata uang: Wajib melalui fungsi pembantu `rupiah()` → `Rp72.000` (tanpa spasi setelah "Rp", pemisah ribuan memakai titik). Dilarang mengetik nominal harga secara manual.
- Format satuan produk: Disimpan dengan huruf kapital di awal pada database (`Karung`, `Pcs`, `Kg`), dan ditampilkan dengan huruf kecil setelah angka kuantitas (`42 karung`, `/pcs`).
- Pilihan kata status stok bersifat baku: `Tersedia`, `Menipis`, `Habis`. Pilihan kata alasan mutasi keluar bersifat baku: `Terjual`, `Rusak`, `Kedaluwarsa`.
- Format nomor transaksi: Awalan `BM-####`, `BK-####`, `SO-####`; ditampilkan dengan warna abu-abu samar bersama keterangan waktu (contoh: `#BM-0424 · 19:12`).
- Format tanggal pada kolom input menggunakan `Y-m-d`; format tanggal tampilan di halaman antarmuka memakai gaya lokal `Senin, 13 Okt 2026` (fungsi pemformat belum diimplementasikan penuh). Input tanggal transaksi (masuk, keluar, opname) memakai `max` = hari ini — tanggal transaksi masa depan ditolak server, sedangkan input `kedaluwarsa[]` sengaja tanpa `max` karena tanggal kedaluwarsa boleh di masa depan.
- Format berkas unduhan laporan: CSV `text/csv; charset=UTF-8` diawali BOM `EF BB BF` agar Excel membaca huruf beraksen dan tanda baca dengan benar; kolom dipisah `fputcsv` (kutip otomatis untuk sel yang memuat koma), tanggal tetap `Y-m-d`, angka ditulis tanpa pemisah ribuan, dan nama berkas mengikuti pola `laporan-mutasi-<dari>-sd-<sampai>.csv`.
- Penanganan data kosong vs nol: Gunakan kalimat "Belum ada …" untuk daftar yang kosong, dan tulis `Stok 0 pcs` jika kuantitas barang bernilai nol.
- Teks catatan kaki menggunakan kelas utilitas `.muted .small` dipadukan dengan ikon pendukung (`alert` untuk peringatan penting, `lock` untuk kolom yang terkunci).

---

## 7. Acuan Aksesibilitas (Accessibility Baseline)

Konfigurasi baku saat ini: kontrol aksi utama minimal 48px, kotak centang minimal 18px, penambahan `aria-label` pada tombol berbasis ikon, `aria-expanded` pada menu navigasi seluler, `aria-current` pada menu aktif dan nomor halaman paginasi, penanda `role="alert"` pada pesan galat, seluruh kolom input dibungkus elemen `<label>`, penetapan atribut `lang="id"`, serta penerapan aturan CSP (*Content Security Policy*) di kedua kerangka header - `header_admin.php` memakai `img-src 'self' blob:` dan `header_public.php` memakai `img-src 'self'`, keduanya ditambah origin Supabase Storage otomatis dari env agar foto produk tampil.

Daftar perbaikan aksesibilitas untuk tahapan CSS berikutnya (*backlog*):

1. Rasio kontras teks putih di atas latar `--primary #8B7CF6` bernilai ≈ 3.0:1 → gelapkan warna utama untuk tombol yang memuat teks (target minimal rasio ≥ 4.5:1) atau alihkan menggunakan varian tombol gelap `--dark`.
2. Warna teks abu-abu `--muted #8E8E99` di atas latar putih memiliki rasio ≈ 3.2:1 → gelapkan menjadi sekitar `#6E6E7A` untuk teks bacaan yang penting, sisakan warna asli hanya untuk elemen dekoratif.
3. Belum ada visualisasi `:focus-visible` pada tombol `.btn`, *chip* kategori, maupun tautan menu `.menu a` — tambahkan garis luar fokus warna utama selebar 2px dengan jarak *offset*.
4. Tambahkan atribut `scope="col"` pada setiap sel judul tabel `<th>`; sediakan tautan loncat langsung (*skip link*) menuju tag `<main>`.
5. Belum ada visualisasi status nonaktif pada `.btn:disabled` maupun `.btn[aria-disabled="true"]` — tombol yang dinonaktifkan saat ini masih tampak seperti bisa diklik.
6. Stylesheet cetak sudah ada (`@media print` di `style.css`) — menyembunyikan sidebar, tombol filter, dan navigasi halaman, serta memaksa semua baris tabel tercetak. Kekurangan: belum ada kop/judul periode dan ringkasan rekap di atas tabel, dan lebar kolom tabel panjang belum dioptimasi untuk A4.
7. Belum ada penanganan preferensi gerak berkurang (*reduced-motion*) — tingkat risiko masih rendah karena aplikasi belum memuat animasi berat.

---

## 8. Inventarisasi Halaman

| Halaman | Berkas | Status Pengerjaan |
|---|---|---|
| Katalog Pembeli (Publik) | `index.php` | Telah dibangun — data dari PostgreSQL, pencarian/filter/pengurutan berfungsi, *infinite scroll* + tombol "Muat lebih banyak" sebagai fallback |
| Login Petugas | `auth/login.php` | Berfungsi — diproses `auth/proses_login.php`, sesi + `last_login` tersimpan |
| Dasbor Admin | `admin/index.php` | Empat kartu ringkasan, tren 7 hari, terlaris, aktivitas terbaru, panel perlu restok, dan panel peringatan batch kedaluwarsa aktif dari DB; diagram donat & indikator sesi jaga belum |
| Data Master Produk | `admin/produk.php` | Tabel + pencarian + filter + paginasi SQL 5 baris; ubah/hapus (POST + CSRF + konfirmasi); ekspor CSV tersedia |
| Tambah/Ubah Produk | `admin/produk_tambah.php` | Berfungsi penuh: simpan + ubah (`?edit=<id>`) + validasi, kode `PRD-###` otomatis, kategori dinamis dari DB, unggah/ganti JPG/PNG/WEBP ≤2 MB dengan smart resize, galat render ulang tanpa kehilangan isian |
| Kelola Kategori | `admin/kategori.php` | Daftar + jumlah produk dari DB, cari, paginasi SQL 5 baris; tambah/ubah/hapus tersimpan lewat POST + CSRF, hapus ditolak FK saat masih dipakai produk |
| Barang Masuk | `admin/barang_masuk.php` | Antarmuka lengkap + kalkulasi selisih stok via JS + paginasi 5 baris + draft; kolom tanggal kedaluwarsa per baris; POST menyimpan stok + `mutasi_stok` bernomor `BM-####` (dengan `tanggal_expired`/`sisa_batch`) dalam satu DB transaction. Ringkasan `N produk · N unit` belum dirender |
| Barang Keluar | `admin/barang_keluar.php` | Antarmuka lengkap + kalkulasi stok + pilihan alasan + paginasi 5 baris + draft; POST menyimpan `BK-####`, menolak jumlah melebihi stok, alasan disimpan huruf kecil, `sisa_batch` dipotong FEFO |
| Stock Opname | `admin/stock_opname.php` | Berfungsi: lembar hitung fisik (10 baris/halaman), filter/pencarian server-side, ringkasan status, penyesuaian `SO-####`, riwayat per nomor, indikator `N unit expired`; hanya selisih yang menulis mutasi dan selisih minus memotong batch FEFO |
| Pemasok | `admin/pemasok.php` | Berfungsi: grid kartu + cari, panel detail `?id=` (kontak, pasokan bulan ini, riwayat BM), hapus POST + CSRF yang ditolak bila ada riwayat pasokan |
| Tambah/Ubah Pemasok | `admin/pemasok_tambah.php` | Berfungsi: tambah baru dan ubah (`?id=<id>`) dengan validasi nama & nomor telepon |
| Laporan Persediaan | `admin/laporan.php` | Berfungsi: filter periode/jenis/kategori/pencatat, kartu rekap, riwayat mutasi paginasi SQL 7 baris, unduh CSV, cetak semua baris |
| Kelola Pengguna | `admin/pengguna.php` | Berfungsi: tab peran, tambah penjaga, ubah profil, atur ulang sandi, sakelar aktif (menolak menonaktifkan akun sendiri) |
| Cek Harga & Stok (Penjaga) | `admin/cek_harga.php` | Pencarian SQL + chip kategori + paginasi 5 baris + AJAX partial swap; kartu harga/stok/status, batang stok, tombol Catat Barang Keluar |

Sumber data saat ini: fungsi di `includes/query.php` — baca master (`ambil_produk()`, `ambil_produk_id()`, `ambil_kategori()`, `ambil_pemasok()`, `ambil_pemasok_id()`, `ambil_pengguna()`), paginasi (`ambil_halaman()`, `halaman_produk()`, `halaman_kategori()`, `pola_cari()`), dasbor (`ringkasan_harian()`, `nilai_persediaan()`, `produk_perlu_restok()`, `tren_mutasi()`, `produk_terlaris_bulan_ini()`, `ambil_pantauan_expired()`), baca riwayat (`ambil_produk_pasokan_bulan_ini()`, `ambil_riwayat_pasokan()`, `riwayat_opname()`, `mutasi_terakhir()`, `ambil_riwayat_mutasi()`), rekap laporan (`ambil_rekap_mutasi()`), serta tulis pemasok/pengguna (`tambah_pemasok()`, `ubah_pemasok()`, `hapus_pemasok()`, `tambah_pengguna()`, `ubah_pengguna()`, `ubah_password_pengguna()`, `toggle_status_pengguna()`, `username_sudah_dipakai()`) — di atas skema `sql/01_schema.sql` (5 tabel, kolom email, seluruh index); data contoh dimuat oleh `sql/03_seed_demo.sql`. Penulisan data (POST) sudah ada untuk produk, kategori, pemasok, pengguna, barang masuk/keluar, dan penyesuaian stock opname; panel samping halaman mutasi membaca transaksi hari ini dari `mutasi_stok`.

---

## 9. Keputusan Teknis dan Deviasi yang Diketahui

- **Paginasi server-side** — daftar/transaksi memakai 5 baris, katalog publik 8 kartu, stock opname 10 baris, riwayat laporan 7 baris. `ambil_halaman()` menghitung total, menjepit halaman, lalu `LIMIT/OFFSET`; `nav_halaman()` mencetak maksimal lima tombol. Angka ini selaras dengan PRD dan menjaga kartu lembut tetap ringkas. Ubah parameter `per` di pemanggilan `halaman_produk()`/`halaman_kategori()` bila ingin menyesuaikan.
- **Navigasi samping dan otorisasi mengikuti peran** — `$menu` di `header_admin.php` dipilih berdasarkan `peran_sekarang()`; 8 halaman khusus pemilik memanggil `wajib_peran('pemilik')` dari `includes/akses.php`, peran lain dipulangkan ke beranda masing-masing dengan *flash message*.
- **Kesalahan simpan transaksi hanya diumumkan lewat *flash* + pengalihan (PRG)** — nilai yang sudah diketik hilang dan harus diisi ulang; sengaja dipilih agar tidak ada dua jalur render formulir. Tambahkan penyimpanan *old input* di sesi bila pengguna mengeluh. **Pengecualian:** Stock Opname merender ulang formulir dengan isian POST dipertahankan saat validasi gagal, karena kehilangan puluhan angka hitung fisik jauh lebih mahal.
- **Stock Opname memakai `mutasi_stok` yang sudah ada, bukan tabel header/detail baru** — satu nomor `SO-####` untuk semua baris yang disesuaikan; riwayat dikelompokkan per `no_transaksi`. Hanya produk yang selisih yang ditulis, dengan `jumlah` bertanda (`+`/`-`) dan catatan wajib. Sesi yang seluruh stoknya sesuai tidak muncul di riwayat; tambahkan tabel header opname bila audit sesi hitung penuh dibutuhkan.
- **Filter kategori & pencarian Stock Opname berjalan server-side** (`?kategori=`, `?q=`, `?hal=`) agar konsisten dengan halaman lain dan tetap bisa dibagikan; isian yang sudah diketik di halaman lain disimpan `app.js` di `sessionStorage` dan dikirim sebagai input tersembunyi saat submit. Server tetap memvalidasi semua baris non-kosong yang dikirim.
- **Nomor transaksi memakai *sequence* PostgreSQL (`bm_seq`, `bk_seq`, `so_seq`)**, bukan `MAX(no_transaksi)+1` — bebas balapan antar-pengguna; konsekuensinya transaksi gagal dapat meninggalkan celah nomor, yang dapat diterima.
- **Skala batang stok Cek Harga = 3× `stok_minimum`** (30 bila minimum 0), bukan kapasitas gudang nyata yang belum ada di skema. Ganti bila tabel produk kelak menyimpan kapasitas maksimum.
- **Stok awal produk baru tidak membuat baris `mutasi_stok`** — riwayat mutasi dimulai dari transaksi berikutnya; koreksi tetap lewat Stock Opname. Tambahkan mutasi awal bila audit trail stok awal diminta.
- **Kode produk dihitung dari `MAX` angka kode yang ada lalu dikunci `pg_advisory_xact_lock`** selama transaksi insert — bukan sequence, agar tetap benar meski data lama berlompatan (`PRD-001`, `PRD-014`, …).
- **Mutasi stok, pemasok, dan pengguna memakai pola PRG dengan *flash*** — handler POST pada `admin/pemasok_tambah.php` dan `admin/pengguna.php` berjalan sebelum output apa pun, memanggil `csrf_verify()`, lalu `header('Location: …')` + `exit`. Validasi gagal mengembalikan URL yang sama dengan `url_query()` agar panel (tambah/ubah/reset) tetap terbuka. `pengguna.php` menolak menonaktifkan akun yang sedang dipakai dan menolak username yang sudah terpakai (`username_sudah_dipakai()` dengan `?::int IS NULL` untuk kasus tambah/ubah).
- **Foto disimpan dengan nama acak dan ekstensi hasil `getimagesize()`**, bukan nama berkas kiriman pengguna. Nama asli tidak pernah menyentuh disk sehingga tidak ada path traversal/eksekusi berkas.
- **Ubah produk memakai halaman yang sama (`produk_tambah.php?edit=<id>`)** agar validasi dan penanganan unggah tidak diduplikasi. Form tambah tidak lagi meminta stok awal (produk baru selalu `stok = 0`); form ubah tidak mengirim/mengubah `stok`, hanya `stok_minimum`. Koreksi stok tetap lewat Stock Opname. Ganti foto memakai nama acak baru, sedangkan berkas lama baru dihapus setelah `UPDATE` ter-commit; tanpa berkas baru, foto lama dipertahankan.
- **Hapus produk memakai POST + CSRF + konfirmasi `app.js`**, bukan tautan GET, dan `DELETE ... RETURNING foto` agar berkas foto ikut dibersihkan setelah baris hilang. FK `mutasi_stok.id_produk ON DELETE RESTRICT` membuat produk dengan riwayat mutasi tidak dapat dihapus; handler menangkap SQLSTATE `23503` dan menampilkan flash peringatan. Belum ada soft-delete/arsip — tambahkan kolom arsip bila produk lama harus bisa "dihapus" tanpa kehilangan riwayat.
- **Thumbnail katalog dikunci `position: absolute; inset: 0` di dalam `.thumb` (158px, `overflow: hidden`)** agar foto persegi/portrait tidak meluber menutupi nama dan harga. CSS aktual memakai `object-fit: cover` (sisi berlebih dipotong); pratinjau `.drop img` dan modal `.modal--gambar img` memakai `contain` agar foto utuh. Berkas yang hilang atau `foto` NULL diganti ikon lewat `is_file()`, dan `src` memakai `$base` agar tetap benar saat aplikasi dipasang di subfolder.
- **Logika evaluasi status stok berada terpusat di fungsi `helpers.php::status_stok()`**, bukan ditulis acak di CSS atau skrip SQL. Fungsi mengembalikan `[label, badgeClass, textClass]`; batas `stok < stok_minimum` (bukan `<=`) sudah sesuai PRD.
- **Pagination & pencarian daftar admin memakai server-side + AJAX partial swap** — kontainer `[data-paginasi-ajax]` ditukar dari respons `fetch` halaman penuh, formulir `[data-cari-server]` disinkronkan dari URL, `history.pushState`/`popstate` menjaga back-forward, dan `scrollIntoView({ behavior: 'smooth' })` hanya dipanggil bila kontainer berada di luar viewport. Server mengirim satu halaman `LIMIT/OFFSET`, bukan seluruh hasil sekaligus; katalog publik tetap server-side dengan *infinite scroll* `?potongan=1`.
- **Draft transaksi multi-item memakai `sessionStorage`** — kunci `draf:<id_user>:<jenis>`, dipulihkan setelah halaman dimuat/swap AJAX, produk dari halaman lain dikirim lewat input tersembunyi, dan dibersihkan lewat `body[data-draft-selesai]` setelah simpan sukses. Ini menggantikan kehilangan isian akibat PRG, tanpa menambah tabel draft di database.
- **Filter laporan diseragamkan lewat satu pembantu `query.php::saring_mutasi()`** — `ambil_rekap_mutasi()` dan `ambil_riwayat_mutasi()` berbagi potongan `WHERE` yang sama (jenis, kategori, pencatat) dan memakai *named parameter* karena PDO menolak campuran parameter bernama dengan posisional. Nilai filter lama yang tidak ada lagi di daftar master tetap ditampilkan `selected` agar kondisi pencarian tidak ter-reset diam-diam.
- **Tanggal laporan divalidasi `tanggal_laporan()` sebelum masuk query** — hanya `Y-m-d` ketat (`DateTime::createFromFormat('!Y-m-d')` + pembandingan hasil format) yang dipakai; selain itu jatuh ke bawaan (awal bulan s.d. hari ini). Pola yang sama kini dipakai formulir mutasi (`barang_masuk.php`, `barang_keluar.php`) dan lapisan kedua `catat_transaksi()`/`catat_opname()`, sehingga tanggal mustahil seperti `2026-02-30` atau `2026-13-45` ditolak sebelum query DB (audit `BM-05`). Sejak audit `BM-06`/`LAP-04`, tanggal transaksi yang melebihi `date('Y-m-d')` juga ditolak (`'Tanggal transaksi tidak boleh melebihi hari ini.'`) sebelum stok berubah, karena transaksi masa depan merusak neraca `stok awal + arus = stok akhir`; batas ini tidak berlaku untuk `tanggal_expired`.
- **`PDOException` disaring dari pesan validasi (audit `PRD-14`)** — handler admin dan `includes/mutasi.php` memakai `$e instanceof RuntimeException && !$e instanceof PDOException`; detail `SQLSTATE` hanya ditulis ke `error_log()`, pengguna menerima pesan umum "Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan." Batas `stok_minimum` `0`–`2.147.483.647` menjaga kolom `INTEGER` PostgreSQL dari overflow sebelum `INSERT`/`UPDATE`.
- **Halaman 404 memakai komponen yang sudah ada (audit `UMM-02`)** — `404.php` disusun dari `.shell`, `.card card--soft`, `.stack`, `.display`, dan `.btn` lewat `header_public.php` + `footer.php`, tanpa kelas/aturan CSS baru. Status `http_response_code(404)` dan header keamanan dikirim sebelum HTML; header dasar (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, CSP `frame-ancestors 'self'`) dipusatkan di `includes/session.php::mulai_sesi()`. Akses langsung ke `.md`, `.sql`, `includes/`, `tests/`, `sql/`, dan `.git/` diblokir `.htaccess` (Apache); padanan Nginx didokumentasikan di `README.md`, sedangkan Vercel memakai `vercel.json`.
- **Sesi PHP dan rate limit login disimpan di PostgreSQL (`app_sessions`, `login_attempts`)** — handler `SesiPostgres` didaftarkan sebelum `session_start()` dan memakai upsert/destroy/gc SQL, sehingga `session_regenerate_id(true)` dan logout menghapus baris lama. `login_limit.php` memakai upsert atomik dan kunci 15 menit. Ini menghilangkan ketergantungan filesystem instance untuk Vercel/Supabase; bila DB/tabel belum siap, session memakai handler bawaan PHP dan rate limit jatuh ke JSON temp. Tidak ada perubahan CSS/HTML—perilaku cookie “Ingat saya” dan header keamanan tetap sama.
- **Routing produksi Vercel memakai satu front controller `api/index.php`** — runtime `vercel-php@0.7.4` (PHP 8.3, komunitas) hanya dipasang ke `api/index.php` lewat `builds` (bukan `functions`, yang hanya berlaku untuk `api/` pada proyek tanpa framework), dengan `assets/**` memakai `@vercel/static` dan `config.excludeFiles` membuang `.git`, `.env*`, `tests/`, `sql/`, `docs/`, `*.md`, `.gitignore`, serta kredensial SMTP lokal dari bundle lambda. Satu fungsi ini menghormati batas **12 Serverless Functions** paket Hobby; `includes/` dan `vendor/` tetap ikut agar `require` saat runtime. `regions: ["sin1"]` menempatkan fungsi di Singapura agar dekat dengan Supabase `ap-southeast-1`. `/favicon.ico` dibalas **204** + `Cache-Control: public, max-age=86400` dan `/assets(/.*)?` yang tidak ditemukan dibalas **404** langsung di CDN (favicon sebelum `handle: filesystem`, aset 404 sesudahnya), sehingga permintaan tersebut tidak membangunkan PHP atau membuka koneksi database. `includes/db.php` memakai `PDO::ATTR_PERSISTENT => true` untuk memakai ulang koneksi selama kontainer warm; handler `app_sessions` melewati `INSERT`/`UPDATE` bila payload sama dan `last_activity` < 60 detik, serta tidak menulis baris kosong untuk pengunjung publik baru (pengosongan sesi lama tetap ditulis agar tidak hidup kembali). `api/index.php` memetakan path publik ke berkas fisik lewat whitelist (`/`, `/index.php`, `/404.php`, `auth|admin/<nama>.php`), menolak `..`, null byte, dan subfolder, lalu menyetel `SCRIPT_NAME`/`PHP_SELF`/`SCRIPT_FILENAME` ke path aslinya sebelum `require` (agar `$base` di `helpers.php` tetap benar); `require $targetFile` dijalankan di top-level `api/index.php` agar variabel halaman masuk scope global, dan `includes/koneksi.php` menetapkan `$GLOBALS['pdo']`/`$GLOBALS['dsn']` agar `global $pdo` di `query.php` tetap bekerja; path di luar whitelist dirender `404.php` status **404**. `routes` menjalankan padanan `.htaccess`: **403** untuk `api|sql|includes|tests|vendor|.git`, ekstensi sensitif, dan dotfile; rute halaman serta catch-all dipetakan ke `/api/index.php?_rute=/...`; `handle: filesystem` melayani aset statis. Trade-off: path asli dibawa sebagai query internal `_rute` yang dibuang dari `$_GET`/`$_REQUEST`, dan `route` tidak lagi memakai `status: 404` di `routes` karena status ditentukan front controller. Pola `src` harus valid sebagai RegExp JavaScript (tanpa inline flag `(?i)` seperti di `.htaccess`), sehingga pencocokan ekstensi bersifat case-sensitive. `headers` mengulang tiga header keamanan dari CDN sebagai lapisan kedua. Cookie `Secure` dideteksi `sesi_https()` dari `HTTPS=on` atau `x-forwarded-proto: https` (Vercel). Konsekuensi: dua sumber aturan (`.htaccess` + `vercel.json`) harus disinkronkan, `builds`/`routes` bersifat legacy, dan `npx vercel build` di Windows gagal karena bug path separator builder (server Linux aman); bila runtime komunitas berhenti, migrasi ke container PHP direkomendasikan. Pengujian: `tests/vercel_config_test.php`.
- **Stok awal laporan dihitung dari `stok_sesudah` baris mutasi terakhir tiap produk sebelum `$dari`** (`CROSS JOIN LATERAL … ORDER BY tanggal DESC, id_mutasi DESC LIMIT 1` per produk, memakai covering index `idx_mutasi_produk_tanggal`), bukan replay seluruh mutasi. Cepat untuk data bertahun-tahun, tetapi bergantung pada `stok_sesudah` yang konsisten; bila ada pembaruan stok manual di luar `mutasi_stok`, angkanya ikut melenceng. Stok akhir = stok awal + masuk − keluar + selisih opname, sehingga memenuhi RPT-5.
- **Nominal masuk/keluar pada rekap memakai `harga_beli`/`harga_jual` saat ini**, bukan harga pada saat transaksi — `mutasi_stok` tidak menyimpan harga. Angka ini hanya indikasi nilai, bukan pembukuan keuangan; tambahkan kolom `harga_satuan` di `mutasi_stok` bila nilai historis dibutuhkan.
- **Unduh laporan memakai `fputcsv()` ke `php://output` dengan BOM UTF-8**, bukan pustaka spreadsheet. BOM (`\xEF\xBB\xBF`) ditulis manual agar Excel mendeteksi UTF-8; nama sel dikutip otomatis oleh `fputcsv`. Handler berada setelah `wajib_peran('pemilik')` dan sebelum output HTML apa pun. Batas unduhan `100000` baris dipakai sebagai pengaman, sementara tampilan halaman memakai paginasi SQL 7 baris; mode cetak `?semua=1` memuat seluruh baris.
- **Tata letak cetak memakai `@media print` di `style.css`** — menyembunyikan `.sidebar`, baris tombol header, formulir filter `[data-kirim-otomatis]`, dan navigasi halaman. Tombol "Cetak" mengarah ke URL `?semua=1` lalu memanggil `window.print()` lewat `[data-cetak]`, sehingga server sudah mengirim semua baris tanpa bergantung pada trik CSS membuka baris tersembunyi; tanpa `window.open` atau berkas PDF server-side.
- **Kelas `.split.fill` otomatis bertumpuk ke bawah pada resolusi layar ≤ 1400px** — keputusan ini disengaja agar tabel mutasi barang masuk/keluar tetap luas dan mudah dibaca pada layar laptop beresolusi 1366px.
- **Tanpa pustaka komponen eksternal, tanpa proses kompilasi (*build step*).** Penambahan kode CSS harus diletakkan pada berkas `style.css` di bawah komentar bagian yang relevan; jangan memasukkan framework seperti Tailwind, Bootstrap, atau Sass.
- **JavaScript murni (Vanilla JS), berbasis delegasi event, tanpa framework.** Logika interaksi baru diletakkan pada berkas `app.js` memanfaatkan atribut kait `data-*` dan *optional chaining*; seluruh formulir halaman harus dipastikan tetap dapat berfungsi normal melalui metode POST/GET bawaan peramban meski JavaScript dimatikan.
