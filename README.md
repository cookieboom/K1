# Toko Sembako A1 — Inventory Management System

Web-based inventory system for **Toko Sembako A1**, a neighbourhood grocery in Malang. Replaces the paper stock book: records goods in, goods out, and stock opname corrections, keeps stock accurate, flags low stock, and publishes a public catalog so customers can check availability before visiting.

Inventory only. **No sales, payments, invoices, or financial reports** — those are explicit non-goals.

- Product scope: [`PRD.md`](PRD.md)
- UI/UX conventions and component reference: [`DESIGN.md`](DESIGN.md)

| | |
|---|---|
| Project type | PBL (Project Based Learning), Politeknik Negeri Malang, TI-2E |
| Partner | Toko Sembako A1 |
| Duration | 16 weeks |

**Team**

| Name | Role |
|---|---|
| Raja Moreno | Project Manager |
| Ahmad Sultan Zaky | Back-End Developer |
| Tegar Putra Pratama | Front-End Developer |
| Satria Rizky Ramadhan | UI/UX Designer |

Integrated courses: Manajemen Proyek, Desain dan Pemrograman Web, Basis Data Lanjut, Sistem Informasi Manajemen.

---

## Status

Front end is largely built against dummy data. Only the login handler queries PostgreSQL yet; every list and form page still renders hardcoded rows, and the login guard is still commented out on all admin pages.

| Area | State |
|---|---|
| Design system (`assets/css/style.css`) | ✅ Complete — tokens, layout, all components |
| Public catalog (`index.php`) | ✅ Working UI — search, category chips, availability sort, pagination (dummy data) |
| Login + auth flow | ✅ Verified end-to-end against PostgreSQL (`auth/proses_login.php`, `includes/session.php`) |
| Data Produk (`admin/produk.php`) | ⚠️ Table, search, filter, pagination work; edit/delete/export are dead links |
| Kategori (`admin/kategori.php`) | ⚠️ Table + side panel UI only; hardcoded list |
| Tambah Produk (`admin/produk_tambah.php`) | ⚠️ Form UI only; code hardcoded `PRD-072`, 5 of 8 categories |
| Barang Masuk / Keluar | ⚠️ Full UI, live stock math works in JS; no POST handler, no `BM-/BK-` numbering |
| Dashboard (`admin/index.php`) | ⚠️ Static numbers (120 / 86 / 248) |
| Stock Opname, Pemasok, Laporan, Pengguna | ⛔ Empty shells (title only) |
| Cek Harga (penjaga landing) | ❌ Not built |
| Product edit/delete, photo upload handler, export | ❌ Not built |
| Role-based menus / per-page authorization | ❌ Not built (sidebar identical for both roles) |

---

## Tech stack

- **PHP 8.1+** native — no framework, no Composer, no template engine
- **PostgreSQL 14+** via PDO (`pdo_pgsql`)
- **Vanilla CSS** (one stylesheet, custom properties) and **vanilla JS** (no build step, no npm)
- Plus Jakarta Sans via Google Fonts
- 27 inline-able SVG icons in `assets/component/`

## Requirements

| Need | Notes |
|---|---|
| PHP ≥ 8.1 | Extensions `pdo_pgsql`, `pgsql` enabled |
| PostgreSQL ≥ 14 | Local or remote, port 5432 by default |
| Browser | Works on Android phones and laptops; responsive down to 360px wide |
| Node / Composer | **Not required** |

## Folder structure

```
.
├── index.php                 Public catalog (no login)
├── PRD.md                    Product requirements
├── DESIGN.md                 Design system + UI conventions
├── admin/                    Protected pages (auth guard currently commented out)
│   ├── index.php             Dashboard
│   ├── produk.php            Product list
│   ├── produk_tambah.php     Add product form
│   ├── kategori.php          Category list + add/edit panel
│   ├── barang_masuk.php      Goods in
│   ├── barang_keluar.php     Goods out
│   ├── stock_opname.php      Placeholder
│   ├── pemasok.php           Placeholder
│   ├── laporan.php           Placeholder
│   └── pengguna.php          Placeholder
├── auth/
│   ├── login.php             Login form
│   ├── proses_login.php      Login handler (POST, CSRF, password_verify)
│   └── logout.php            Session + cookie teardown
├── includes/
│   ├── session.php           Session bootstrap (cookie flags, remember-me)
│   ├── header_admin.php      Admin shell: sidebar, user card, CSP
│   ├── header_public.php     Public shell: logo + "Masuk Petugas"
│   ├── footer.php            Closes shell, loads app.js
│   ├── auth.php              Login guard (include it at top of protected pages)
│   ├── csrf.php              Token helpers
│   ├── helpers.php           $base, e(), status_stok(), rupiah(), ikon()
│   ├── koneksi.php           PDO connection
│   ├── pagination.php        Page number buttons
│   └── data_produk.php       Dummy product rows (to be replaced by SQL)
├── assets/
│   ├── css/style.css         Entire design system
│   ├── js/app.js             Stepper, stock math, live filter, upload preview
│   └── component/*.svg       Icon set
├── sql/
│   ├── 01_schema.sql         5 tables
│   └── 02_seed.sql           Two starter accounts (needs pgcrypto)
└── docs/                     Proposal + UI/UX PDFs (reference only)
```

---

## Setup

1. **Create the database** (schema comment says `sembako_a1`; note the underscore):

   ```bash
   createdb sembako_a1
   psql -d sembako_a1 -f sql/01_schema.sql
   psql -d sembako_a1 -f sql/02_seed.sql
   ```

2. **Point the app at it** — edit `includes/koneksi.php`:

   ```php
   $host = "localhost";
   $port = "5432";
   $db   = "sembako_a1";
   $user = "...";
   $pass = "...";
   ```

   The working copy already points at `sembako_a1` with a local `postgres` account. Change the four values on any other machine; a failed connection renders the generic 500 "layanan sedang tidak tersedia" page instead of a stack trace.

3. **Serve it**

   ```bash
   php -S localhost:8000
   ```

   Open <http://localhost:8000> for the catalog, <http://localhost:8000/auth/login.php> for staff login. The app also works from a subfolder — `includes/helpers.php` computes `$base` from the script path.

4. **Seed accounts**

   | Username | Password | Role | Shift |
   |---|---|---|---|
   | `sri` | `sri12345` | pemilik (admin) | all sessions |
   | `ilham` | `ilham12345` | penjaga | malam |

   Hashes come from `crypt(..., gen_salt('bf'))`, which PHP's `password_verify()` accepts. Change both before any demo outside the team.

### Routes

| URL | Access | State |
|---|---|---|
| `index.php` | Public | Working |
| `auth/login.php` | Public | Working UI + real auth handler |
| `auth/logout.php` | Logged in | Working |
| `admin/index.php` | Admin | Static data |
| `admin/produk.php` | Admin | Working UI, dummy data |
| `admin/produk_tambah.php` | Admin | UI only |
| `admin/kategori.php` | Admin | UI only |
| `admin/barang_masuk.php` | Admin, Penjaga | UI + JS math |
| `admin/barang_keluar.php` | Admin, Penjaga | UI + JS math |
| `admin/stock_opname.php` | Admin | Empty |
| `admin/pemasok.php` | Admin | Empty |
| `admin/laporan.php` | Admin | Empty |
| `admin/pengguna.php` | Admin | Empty |

---

## Data model

`sql/01_schema.sql` defines five tables:

| Table | Purpose |
|---|---|
| `users` | Staff accounts: role `pemilik`/`penjaga`, shift `pagi`/`malam`, `is_aktif`, `last_login` |
| `kategori` | Product categories (name + optional description) |
| `pemasok` | Suppliers (contact name, phone, address) — data only, never logs in |
| `produk` | Product master: code, name, unit, purchase/selling price, `stok`, `stok_minimum`, photo filename |
| `mutasi_stok` | Append-only movement log: `jenis` (`masuk`/`keluar`/`opname`), reason, quantity, stock before/after, transaction number, timestamp |

Invariants the code must keep:

1. Stock status is **computed, never stored** — `helpers.php::status_stok()`: `Habis` at 0, `Menipis` when `stok < stok_minimum`, else `Tersedia`.
2. Stock is never negative; every change writes a `mutasi_stok` row with `stok_sebelum`/`stok_sesudah`, inside one DB transaction.
3. All lines of one submission share one number: `BM-####` (in), `BK-####` (out), `SO-####` (opname).
4. `id_pemasok` is filled for goods-in only. Historical rows survive user deactivation and category/supplier deletion is blocked while referenced.

Prices are references shown to staff and customers — no monetary transaction is stored.

## How auth works

- `includes/session.php::mulai_sesi(bool $ingat)` is the only place a session starts. It sets `HttpOnly`, `SameSite=Lax`, `secure` when HTTPS, and a 30-day cookie lifetime when "Ingat saya" is checked. There is no server-side remember-me token table.
- `auth/proses_login.php` — POST only → CSRF check → prepared select on `username` → `password_verify()` → generic "Username atau password salah." for both unknown user and bad password → separate message for `is_aktif = false` → `session_regenerate_id(true)` → stores `user_id`, `nama`, `peran`, `sesi_jaga` → updates `last_login` → redirects `pemilik` to `admin/index.php`, `penjaga` to `admin/barang_masuk.php`.
- Failures flash into `$_SESSION['flash']` and redirect back to the form (PRG, no repost on refresh).
- `includes/auth.php` redirects unauthenticated requests to the login page. Shift is **not** enforced; `sesi_jaga` is informational.
- CSRF tokens (`includes/csrf.php`) guard the login form and the delete/category forms.

---

## Known issues

| Issue | Where | Impact |
|---|---|---|
| `require_once auth.php` commented out | all 10 `admin/*.php` | Login exists but protects nothing — anyone can open admin pages |
| No role gating | `includes/header_admin.php` | Penjaga sees the full 8-item admin menu |
| DB not used anywhere | `includes/data_produk.php`, inline arrays | Every list is dummy data; forms never save |
| DB credentials committed in plaintext | `includes/koneksi.php` | Not a secret for a local PBL database, but must move to env/config before deploying |
| Penjaga has no real landing page | `auth/proses_login.php` | Redirects to Barang Masuk until Cek Harga exists (PRD AUTH-2) |
| Hardcoded `PRD-072`, 5 of 8 categories | `admin/produk_tambah.php` | Add-product form disagrees with the seeded category list |
| 5 rows per page in admin tables | `admin/produk.php`, `admin/kategori.php` | PRD design specifies 8 |
| No print stylesheet | — | PRD RPT-4 "Cetak" cannot be produced yet |
| Contrast below WCAG AA | `--primary #8B7CF6` (white text ≈3.0:1), `--muted #8E8E99` on white ≈3.2:1 | Readability; see `DESIGN.md` §7 |
| No rate limiting | `auth/proses_login.php` | Brute force possible; add before public exposure |
| No upload handler | `admin/produk_tambah.php` | Photo is previewed client-side only; `assets/img/produk/` does not exist yet |

## Next steps

Ordered; the first three unblock everything else.

1. **Database layer** — fix `koneksi.php`, add a query helper, replace `includes/data_produk.php` and the inline arrays in `index.php`, `admin/produk.php`, `admin/kategori.php`, `admin/barang_masuk.php`, `admin/barang_keluar.php` with real `SELECT`s.
2. **Authorization** — re-enable `includes/auth.php` on every admin page, add the `pemilik`-only check for Stock Opname/Laporan/Pengguna/Pemasok, and build the 3-item Penjaga menu (Cek Harga, Barang Masuk, Barang Keluar).
3. **Mutation POST** — save Barang Masuk / Barang Keluar: one DB transaction per submission, stock update + `mutasi_stok` insert per line, `BM-/BK-` sequence generation, "quantity ≤ stock" validation server-side.
4. **Cek Harga** — new `admin/cek_harga.php` (search, chips, price + stock + progress-to-minimum cards, shortcut to Barang Keluar), then change the Penjaga redirect.
5. **Stock Opname** — count sheet, difference + mandatory note, "Simpan Penyesuaian" writing `opname` movements, opname history.
6. **Laporan Persediaan** — filters, opening/in/out/closing summary, movement table, print + download (format TBD, see PRD open question 8).
7. **Master data** — Pemasok (card grid + history), Pengguna (tabs, add/edit, reset password, activate toggle), Dashboard widgets (restock list, donut, activity, 7-day chart).
8. **Product CRUD + upload + export** — wire edit/delete, `PRD-###` generation, photo upload validation (JPG/PNG ≤2MB → `assets/img/produk/`), Ekspor CSV.
9. **Polish** — empty and error states, mobile layouts for admin pages, focus-visible styles, contrast fixes, print CSS.

## Manual test checklist

Verified against the local `sembako_a1` database (PHP built-in server + curl):

- [x] `php -l` clean on all auth/session files
- [x] `mulai_sesi(true)` sets `lifetime=2592000`, `httponly=true`, `samesite=Lax`
- [x] Wrong password → "Username atau password salah.", returns to login
- [x] Unknown username → identical message (no user enumeration)
- [x] `sri` → `admin/index.php`; `ilham` → `admin/barang_masuk.php`
- [x] Deactivated account (`is_aktif = false`) → "Akun ini dinonaktifkan. Hubungi pemilik toko."
- [x] `last_login` written on successful login
- [x] "Ingat saya" → cookie `Max-Age=2592000`; unchecked → session cookie
- [x] Logout → session cleared, login form shown again
- [x] POST to `proses_login.php` without CSRF token → 403
- [ ] Admin page shows login redirect after `auth.php` is re-enabled (Next steps #2)
- [ ] Catalog search, chips, availability sort, pagination
- [ ] Barang Keluar: stepper cannot exceed current stock; remaining stock turns red at ≤0
