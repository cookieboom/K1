# Product Requirements Document (PRD)

## Sistem Informasi Manajemen Inventaris — Toko Sembako A1

| | |
|---|---|
| **Version** | 1.0 (draft) |
| **Project type** | PBL (Project Based Learning), Politeknik Negeri Malang, Class TI-2E |
| **Partner / client** | Toko Sembako A1 (contact: Ilham) |
| **Duration** | 16 weeks |
| **Sources** | `Bukti_Proposal_Kelompok1_revisi8.pdf`, `Bukti_UI_UX_revisi4.pdf` |

**Team**

| Name | Role |
|---|---|
| Raja Moreno | Project Manager |
| Ahmad Sultan Zaky | Back-End Developer |
| Tegar Putra Pratama | Front-End Developer |
| Satria Rizky Ramadhan | UI/UX Designer |

---

## 1. Overview

A responsive, web-based inventory system that replaces the paper stock book at Toko Sembako A1. It records every stock movement (goods in, goods out, stock adjustment), keeps current stock accurate, stores selling prices as a reference for shop staff, warns when stock is low, and exposes a public catalog so customers can check availability before visiting.

**This is an inventory-only product.** It does not handle sales, payments, invoices, or finances.

## 2. Problem Statement

Findings from the owner interview (16 Sep 2026):

| # | Problem | Impact |
|---|---|---|
| 1 | Stock is recorded in a paper book; outgoing goods are rarely logged | Book stock constantly differs from shelf stock (esp. rice, cooking oil, sugar) |
| 2 | Notebooks get torn, wet, or replaced | Stock history cannot be traced |
| 3 | Staff memorize selling prices | Wrong prices quoted, especially after supplier price increases |
| 4 | No low-stock indicator | Restocking is late; items are discovered empty when a customer asks |
| 5 | Supplier notes are kept haphazardly | No per-supplier supply history |
| 6 | Damaged/expired goods are discarded or returned without records | Losses are invisible |
| 7 | Customers ask about availability via WhatsApp or in person | Wasted trips when item is out of stock |

Constraints from the owner: payment stays cash; the shop has Android phones and laptops with internet; the shop opens 07.00–12.00 and 19.00–21.00 WIB.

## 3. Goals and Non-Goals

### 3.1 Goals

1. Record goods in and out digitally so stock updates automatically.
2. Store product data with purchase price and selling price.
3. Warn the owner when stock reaches the minimum threshold.
4. Keep a permanent, filterable history of all stock movements.
5. Let customers view availability through a public web page.

### 3.2 Non-Goals (explicitly out of scope)

- Sales/cashier transactions, payment processing, invoices, receipts
- Income/expense tracking and financial reports
- Online ordering or purchasing by customers
- Store operating-hours configuration (hours are static display text)
- Multi-store support (single store only)

## 4. Users and Roles

| Role | Auth | Responsibilities |
|---|---|---|
| **Admin / Owner** (e.g. Bu Sri) | Login | Manage all master data (products, categories, suppliers, users); set prices and minimum stock; record goods in/out; perform stock opname; view dashboard and reports |
| **Shop Keeper / Penjaga** (e.g. Mas Ilham, Dewi) | Login | Record goods in and out during their shift; look up price and stock while serving customers |
| **Customer / Pembeli** | None (public) | Browse the catalog: photo, price, unit, stock, availability status. Cannot purchase |

Supplier is a data entity only, not a system user.

## 5. Functional Requirements

Priority: **P0** = must have, **P1** = should have.

### 5.1 Authentication and Access Control

| ID | Requirement | Priority |
|---|---|---|
| AUTH-1 | Login with username and password; "Ingat saya" (remember me) option | P0 |
| AUTH-2 | Redirect to role-appropriate home after login (Admin → Dashboard, Penjaga → Cek Harga) | P0 |
| AUTH-3 | Menus and routes restricted by role; unauthenticated users cannot reach management pages | P0 |
| AUTH-4 | Deactivated accounts cannot log in, but their historical records remain | P0 |
| AUTH-5 | Login page links to the public catalog ("Lihat katalog barang") | P0 |
| AUTH-6 | Passwords stored hashed (never plaintext); minimum 8 characters | P0 |

### 5.2 Dashboard (Admin)

| ID | Requirement | Priority |
|---|---|---|
| DASH-1 | Greeting by time of day and shortcut button "Catat Barang Masuk" | P1 |
| DASH-2 | Summary cards: total product types, goods out today (units) | P0 |
| DASH-3 | "Perlu Restock" list: products below minimum, with status badge (Menipis/Habis) and `stock / min` | P0 |
| DASH-4 | "Kondisi Stok" donut: share of safe stock vs needs-restock (e.g. 194 of 248 = 78%) | P1 |
| DASH-5 | "Aktivitas Terbaru": latest movements for today with product, type/reason, time, quantity; link to full history | P0 |
| DASH-6 | "Masuk vs Keluar" bar chart for the last 7 days with totals | P1 |
| DASH-7 | "Terlaris Minggu Ini": top-selling product this week with stock, selling price, 7-day outflow, minimum stock | P1 |
| DASH-8 | Shift progress indicator showing the current session (Pagi 07.00–12.00 / Malam 19.00–21.00) | P1 |

### 5.3 Product Management (Admin)

| ID | Requirement | Priority |
|---|---|---|
| PRD-1 | Table with columns: product (name + code), category, unit, purchase price, selling price, stock, status, actions (edit/delete) | P0 |
| PRD-2 | Search by name or code; category filter chips; pagination (8 per page in design) | P0 |
| PRD-3 | Add product: name, auto-generated code (`PRD-###`), category, unit, purchase price, selling price, initial stock, minimum stock, photo | P0 |
| PRD-4 | Product code and initial stock are immutable after saving; stock corrections go through Stock Opname | P0 |
| PRD-5 | Photo upload: JPG/PNG, max 2 MB, 1:1 ratio recommended; only the filename is stored in DB, file stored in a server folder | P0 |
| PRD-6 | Edit and delete products | P0 |
| PRD-7 | Export product data ("Ekspor") | P1 |
| PRD-8 | Shortcut to "Kelola Kategori" | P1 |

### 5.4 Category Management (Admin)

| ID | Requirement | Priority |
|---|---|---|
| CAT-1 | List categories with description and product count; search | P0 |
| CAT-2 | Add / edit / delete category (name, optional description) | P0 |
| CAT-3 | A category still used by products cannot be deleted | P0 |

Seed categories from design: Beras & Tepung, Minyak, Mi Instan, Minuman, Bumbu, Telur & Susu, Gula & Kopi, Kebutuhan Rumah.

### 5.5 Supplier Management (Admin)

| ID | Requirement | Priority |
|---|---|---|
| SUP-1 | Card grid of suppliers: name, contact person, phone, categories supplied, last supply date, supplies this month; search | P0 |
| SUP-2 | Detail panel: contact, phone, address, products supplied this month, supply history (BM numbers, date, product count, total units) | P0 |
| SUP-3 | Add / edit supplier (name, contact name, phone, address) | P0 |
| SUP-4 | Suppliers with incoming-goods history cannot be deleted | P0 |
| SUP-5 | "Catat Masuk" shortcut from supplier detail | P1 |

### 5.6 Goods In — Barang Masuk (Admin, Penjaga)

| ID | Requirement | Priority |
|---|---|---|
| IN-1 | One transaction = one supplier + many products, sharing one number `BM-####` | P0 |
| IN-2 | Header fields: date, supplier (dropdown), recorded-by (auto, locked) | P0 |
| IN-3 | Product search to add lines; each line shows current stock, quantity input (± stepper), resulting new stock with delta | P0 |
| IN-4 | Summary line: number of products and total units | P1 |
| IN-5 | On save, stock increases and a `masuk` movement is written per line with stock-before/after | P0 |
| IN-6 | Side panel "Masuk sesi ini" listing receipts recorded in the current session | P1 |
| IN-7 | Reminder text: verify items physically before saving; errors are corrected by the owner via Stock Opname | P1 |

### 5.7 Goods Out — Barang Keluar (Admin, Penjaga)

| ID | Requirement | Priority |
|---|---|---|
| OUT-1 | One transaction = many products, sharing one number `BK-####` | P0 |
| OUT-2 | Header fields: date, session (Pagi/Malam, auto), recorded-by (auto, locked) | P0 |
| OUT-3 | Each line: current stock, quantity, **reason** (Terjual / Rusak / Kedaluwarsa), remaining stock with minimum shown | P0 |
| OUT-4 | Quantity cannot exceed current stock; stock can never go below zero | P0 |
| OUT-5 | On save, stock decreases and a `keluar` movement is written with the reason | P0 |
| OUT-6 | Side panel "Keluar hari ini / sesi ini" listing recent outgoing records | P1 |
| OUT-7 | Notice: the system only reduces stock; totals and payment are not recorded | P0 |
| OUT-8 | Toggle between Barang Masuk and Barang Keluar pages from the page header | P1 |

### 5.8 Stock Opname (Admin)

| ID | Requirement | Priority |
|---|---|---|
| SO-1 | Choose opname date and category to count; officer shown | P0 |
| SO-2 | Table per product: system stock, physical stock input, difference (±), note, status (Sesuai / Selisih / Belum) | P0 |
| SO-3 | Progress counter (e.g. 12 / 18 counted) and summary cards: matching, with difference, not yet counted | P1 |
| SO-4 | Note field required/encouraged when a difference exists | P0 |
| SO-5 | "Simpan Penyesuaian" updates system stock and records a `penyesuaian` movement with number `SO-####` | P0 |
| SO-6 | Opname history ("Riwayat Opname") | P0 |

### 5.9 Price and Stock Check — Cek Harga (Penjaga)

| ID | Requirement | Priority |
|---|---|---|
| CHK-1 | Penjaga's landing page; live search with result count and clear button | P0 |
| CHK-2 | Category filter chips | P0 |
| CHK-3 | Product cards: name, selling price (prominent), stock vs minimum with progress bar, status badge | P0 |
| CHK-4 | Quick button to "Catat Barang Keluar" | P1 |
| CHK-5 | Penjaga nav limited to: Cek Harga, Barang Masuk, Barang Keluar | P0 |

### 5.10 Inventory Report and History (Admin)

| ID | Requirement | Priority |
|---|---|---|
| RPT-1 | Filters: period, movement type, category, recorder | P0 |
| RPT-2 | Summary cards: opening stock, goods in (with receipt count), goods out (breakdown: sold / damaged / expired), closing stock | P0 |
| RPT-3 | Movement history table: time, transaction no., product, type, note (reason or supplier), quantity, recorder; pagination | P0 |
| RPT-4 | Print ("Cetak") and download ("Unduh Laporan") | P0 |
| RPT-5 | Integrity: opening + in − out ± adjustments = closing | P0 |

### 5.11 User Management (Admin)

| ID | Requirement | Priority |
|---|---|---|
| USR-1 | List users with name, username, role, shift (Pagi / Malam / Semua sesi), last login, active toggle; tabs Semua / Admin / Penjaga with counts | P0 |
| USR-2 | Add shopkeeper: full name, username, password (min 8), shift; account usable immediately | P0 |
| USR-3 | Edit user, reset password (lock icon), activate/deactivate | P0 |
| USR-4 | Deactivated accounts keep their recorded history | P0 |

### 5.12 Public Catalog — Katalog Pembeli (Customer)

| ID | Requirement | Priority |
|---|---|---|
| CATL-1 | Public page, no login; hero "Cek stok dulu, baru ke toko." with search | P0 |
| CATL-2 | Opening hours (Pagi 07.00–12.00, Malam 19.00–21.00) and store address | P0 |
| CATL-3 | Category filter chips and sort ("Tersedia dulu") | P0 |
| CATL-4 | Product cards: photo (placeholder if none), category, name, selling price per unit, stock with unit, status badge | P0 |
| CATL-5 | "Masuk Petugas" button to the login page | P0 |
| CATL-6 | Note that purchases are still made in person at the store | P0 |

## 6. Business Rules

1. **Stock status** is computed, never stored:
   - `Habis` when stock = 0
   - `Menipis` when 0 < stock < minimum stock *(confirm boundary, see Open Questions)*
   - `Tersedia` otherwise
2. Stock must never be negative.
3. Every stock change creates a `MUTASI_STOK` row with stock-before and stock-after; history is append-only.
4. Transaction numbering: `BM-` goods in, `BK-` goods out, `SO-` opname. All lines of one submission share the same number.
5. `id_pemasok` is only filled for goods-in movements.
6. Movement reasons: `terjual`, `rusak`, `kedaluwarsa`, `stock opname`.
7. Products have no monetary transaction value stored; prices are references only.
8. Categories in use and suppliers with history cannot be deleted.
9. Product code and initial stock are locked after creation.
10. Deactivating a user never deletes their movement history.

## 7. Data Model

Five entities (see ERD in proposal, Gambar 6.1).

| Entity | Key attributes |
|---|---|
| `USER` | id_user (PK), nama, username, password, role (enum), sesi_jaga (enum), is_aktif (bool), last_login |
| `KATEGORI` | id_kategori (PK), nama_kategori, deskripsi |
| `PEMASOK` | id_pemasok (PK), nama_pemasok, nama_kontak, no_telp, alamat |
| `PRODUK` | id_produk (PK), id_kategori (FK), kode_produk, nama_produk, satuan, harga_beli, harga_jual, stok, stok_minimum, foto, created_at |
| `MUTASI_STOK` | id_mutasi (PK), id_produk (FK), id_user (FK), id_pemasok (FK, nullable), no_transaksi, jenis (masuk/keluar/penyesuaian), alasan, jumlah, stok_sebelum, stok_sesudah, tanggal, keterangan |

Relationships: KATEGORI 1—N PRODUK; USER 1—N MUTASI_STOK; PEMASOK 1—N MUTASI_STOK; PRODUK 1—N MUTASI_STOK.

Implementation notes:
- Wrap stock update + movement insert in a single DB transaction.
- Store only the photo filename; keep image files in a server upload folder.
- Index `produk.kode_produk`, `produk.nama_produk`, `mutasi_stok.no_transaksi`, `mutasi_stok.tanggal`.

## 8. Non-Functional Requirements

| Area | Requirement |
|---|---|
| **Platform** | Web app, responsive; must work on Android phone browsers and laptops |
| **Tech stack** | PHP Native, PostgreSQL, HTML/CSS front-end |
| **Security** | Hashed passwords, session-based auth, server-side role checks on every protected route, prepared statements (SQL injection), output escaping (XSS), upload validation (type, size) |
| **Performance** | Search and list pages respond quickly with ~250+ products; paginate tables |
| **Reliability** | Data persisted in DB (no loss like paper); consistent stock via DB transactions |
| **Usability** | Plain-language Indonesian labels; large touch targets for phone use; consistent sidebar/header across admin pages |
| **Availability** | Accessible any time, including the midday closure |
| **Localization** | Indonesian UI; currency format `Rp72.000`; dates like "Senin, 13 Okt 2026" |

## 9. UI/UX Direction

Final design is in `Bukti_UI_UX_revisi4.pdf` (supersedes the early wireframes in the proposal).

- **Visual style:** purple accent (`#8B7CF6`-range) with near-black secondary buttons, soft grey cards with large rounded corners, "Sembako A1" circle logo.
- **Status colors:** green = Tersedia, amber = Menipis, red = Habis.
- **Admin layout:** left sidebar (Dashboard, Produk, Barang Masuk, Barang Keluar, Stock Opname, Pemasok, Laporan, Pengguna), user card with logout at the bottom.
- **Penjaga layout:** reduced sidebar (Cek Harga, Barang Masuk, Barang Keluar).
- **Public layout:** no sidebar; top bar with "Masuk Petugas".

**Screens (all designed):**

1. Login
2. Admin Dashboard
3. Data Produk
4. Tambah Produk
5. Kategori (list + add panel)
6. Catat Barang Masuk (admin and penjaga variants)
7. Catat Barang Keluar (admin and penjaga variants)
8. Stock Opname
9. Pemasok (list + detail panel)
10. Tambah Pemasok
11. Laporan Persediaan
12. Pengguna (list + add panel)
13. Cek Harga & Stok (penjaga)
14. Katalog Pembeli (public)

**Screens still to design:** Edit Product, Edit Supplier/Category, Opname History, empty and error states, mobile layouts for admin pages.

## 10. Success Criteria

1. All products registered with category, unit, prices, stock, and photo.
2. Every goods-in/out record updates stock immediately with no manual calculation.
3. System stock matches physical count during the trial period.
4. Low and empty items are flagged automatically.
5. Shop keepers find a product's price and stock quickly via search.
6. Stock history is traceable at any time.
7. All features pass functional testing and are validated by the partner.

## 11. Timeline and Milestones

| Weeks | Activities | Milestone |
|---|---|---|
| 1–4 | Partner interview, proposal writing and finalization | CP-1 Proposal |
| 5–8 | UI/UX and database design, front-end/back-end integration | CP-2 Milestone 1 |
| 9–12 | Website demo and early testing with partner | CP-3 Milestone 2 |
| 13–16 | Fixes, UI polish, systematic functional testing | CP-4 Final / Expo |

**Work split (proposal Table 7.1):** Project management (Raja); database/ERD/migrations (Tegar); UI wireframes and HTML/CSS (Satria); system logic (Tegar, Zaky): CRUD, goods in/out, reports.

**Integrated courses:** Manajemen Proyek, Desain dan Pemrograman Web, Basis Data Lanjut, Sistem Informasi Manajemen.

## 12. Assumptions and Risks

**Assumptions**
- Owner and staff are willing to log every in/out movement in the system.
- Devices with a browser and internet are available.
- Initial product list and stock can be taken from the book or a physical count.

**Risks**

| Risk | Likelihood | Mitigation |
|---|---|---|
| Staff skip recording outgoing goods (the original root cause) | High | Fast, stepper-based goods-out form; Cek Harga page links directly to it; regular Stock Opname |
| Wrong initial stock data | Medium | Do a physical count before go-live; use Stock Opname to correct |
| Slow/unstable internet at the shop | Medium | Lightweight pages; no heavy assets; consider clear error messages on failed saves |
| Scope creep into cashier/finance | Medium | Non-goals documented; reject at review |
| 16-week limit with 4 members | Medium | P0/P1 prioritization; ship P0 first |

## 13. Open Questions and Document Inconsistencies

Please resolve these before development:

1. **"Menipis" boundary:** is it `stock < minimum` or `stock <= minimum`? Examples in the design (Telur 3 / min 8, Kecap 2 / min 6) don't settle it.
2. **Who may run Stock Opname?** Proposal says Admin only, but the Stock Opname screen has a generic "Petugas" field. Assumed Admin only.
3. **Dashboard scope:** the proposal wireframe (Gambar 6.3) shows only three cards (Transaksi, Produk, Petugas) and menus "Data Transaksi / Petugas". The final UI/UX differs substantially. This PRD follows the final UI/UX; the proposal wireframes should be updated or marked as superseded.
4. **Mismatched figure captions in the proposal:** Gambar 6.4 ("Pencatatan Barang Masuk dan Keluar") actually shows the Add Product form, and Gambar 6.5 ("Katalog Pembeli") actually shows the admin Data Produk table. Fix captions or swap in the correct final screens.
5. **Branding:** early wireframes say "Toko Sembako Online"; final design says "Sembako A1". Confirm final name.
6. **Names:** the proposal lists Ilham as the owner/contact, but the UI/UX uses Bu Sri as owner and Mas Ilham as shop keeper. Confirm sample data and the real roles.
7. **Dashboard widget "Terlaris Minggu Ini":** how is "best seller" computed (by outflow units with reason = terjual)? Assumed yes.
8. **Report export formats:** PDF, Excel/CSV, or both for "Unduh Laporan" and "Ekspor"?
9. **Unit conversions:** the same product can be bought per carton and sold per piece (e.g. Aqua per "dus" vs pcs). Confirm that one unit per product is enough.
10. **Store address and phone** shown in the catalog are placeholders ("Jl. Contoh Raya No. 1").
11. **Photo fallback:** catalog currently shows an image placeholder; confirm acceptable when no photo is uploaded.
12. **Shift enforcement:** should a penjaga assigned to the morning shift be blocked from logging in during the evening, or is the shift informational only?
