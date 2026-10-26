# DESIGN.md — Toko Sembako A1

Design system + UI conventions for the existing codebase. Source of truth for visual work; product scope lives in `PRD.md`.

- **Implementation:** `assets/css/style.css` (single stylesheet, no framework), `assets/js/app.js`, `assets/component/*.svg`
- **Status:** documented from working code, not from mockups. Where code and `docs/Bukti_UI_UX_revisi4.pdf` disagree, **code wins** until the design is revised.

---

## 1. Visual identity

Minimal, soft, rounded. One screen = one white "sheet" floating on a lavender canvas. Purple = primary action, near-black = secondary/destructive-adjacent action.

**Logo** — ring only, no image file:

```html
<span class="logo"></span>
```

`34×34`, `8px` border in `--primary`, transparent center. On gradient/dark surfaces the border turns white (`.card--gradient .logo`).

### Colors

| Token | Hex | Use |
|---|---|---|
| `--bg` | `#E4E2EF` | Page canvas behind the shell |
| `--surface` | `#FFFFFF` | Shell, table rows, inputs inside soft cards |
| `--soft` | `#F5F5F8` | Cards, chips, inactive tabs, input fill |
| `--soft-hover` | `#EBEBF0` | Hover for soft surfaces |
| `--text` | `#17171C` | Body text |
| `--muted` | `#8E8E99` | Secondary text, table headers, units |
| `--dark` | `#1D1D23` | Secondary button, dark info card, active chip, dark icon tile |
| `--dark-hover` | `#34343D` | Hover for dark |
| `--primary` | `#8B7CF6` | Primary button, active nav, focus ring, icons |
| `--primary-hover` | `#6F5EF0` | Hover for primary |
| `--gradient` | `135deg #A99CFA → #6B59EE` | Hero cards (login, catalog) |
| lavender tint | `#EEEBFE` | Soft icon tile, stepper accents |
| avatar tint | `#DCD6FD` | Avatar background |

Status (computed by `status_stok()` in `includes/helpers.php`, never stored):

| Status | Text | Background | Class |
|---|---|---|---|
| Tersedia | `#1E8A4C` | `#E5F6EC` | `.status_available` |
| Menipis (0 < stok < min) | `#C27400` | `#FFF2DE` | `.status_low` |
| Habis (stok = 0) | `#D0383B` | `#FDE9E9` | `.status_out` |

Danger text helper: `.text-danger`; warning `.text-warning`; primary `.text-primary`.

### Typography

`--font: 'Plus Jakarta Sans', sans-serif` (Google Fonts, weights 400/500/600/700).

| Element | Size / weight | Notes |
|---|---|---|
| `.display` | 40px / 600 | Hero headline, big numbers. 30px at ≤640px |
| `h1` | 30px / 600 | Page title, `letter-spacing: -0.01em` |
| `h3`, `h4` | 15px / 600 | Card titles, row titles |
| body | 14px / 400, line-height 1.5 | |
| `label` | 13px / 600 | Field labels |
| `.small` | 12px | Captions, metadata, counts |
| `.price` | 22px / 600 | Selling price on cards |
| `.muted` | — | Color only: `#8E8E99` |

### Radius & spacing

`32` shell · `28` card · `24` soft card, chips, tabs, menu item · `20` stepper, chip pill · `18` thumb · `16` tile, table row ends · `14` input, alert · `50%` icon, avatar, logo.

Page padding `20px` (`8px` ≤640px); shell padding `28px 32px` (`20px 16px` ≤640px); card padding `32px` (`24px` inside soft cards); stack gap `16px`; row gap `10px`; grid gap `18px`; sidebar section gap `40px`.

---

## 2. Layout

```
body (--bg, 20px padding)
└─ .shell (white sheet, radius 32, min-height calc(100vh - 40px))
   ├─ header / nav rows
   └─ .split (row, gap 20)  →  main + .aside (340px fixed)
```

- `.shell` is used by **every** page. Never style `body` with content.
- `.split` puts children side by side, each `flex: 1`; `.aside` child is fixed `340px`.
- `.stack` = vertical flex, gap 16. `.row` = horizontal flex, centered, gap 10. Modifiers: `.between`, `.start`, `.center` (grid place-items), `.fill` (flex 1), `.push` (margin-top auto), `.push-left` (margin-left auto), `.scroll` (overflow-x auto for tables), `.narrow` (max-width 400, centered forms).
- `.cols` = auto-fit grid min 180px; `.cols--2` = fixed 2 columns.
- `.grid` = catalog/product grid: 4 columns desktop.

### Admin page skeleton

```php
<?php
// require_once __DIR__ . '/../includes/auth.php';   // re-enable before release
$page_title = 'Produk';
include __DIR__ . '/../includes/header_admin.php';
?>
    <header class="row between">
        <h1>Data Produk</h1>
        <div class="row">…actions…</div>
    </header>

    <section class="card card--soft stack fill">…content…</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
```

`$page_title` does double duty: browser title suffix and active sidebar item. Sidebar menu lives in `includes/header_admin.php`; current page gets `.active` + chevron + `aria-current="page"`.

Current menu (8): Dashboard, Produk, Barang Masuk, Barang Keluar, Stock Opname, Pemasok, Laporan, Pengguna — user card pinned to bottom with initials avatar, name, role, logout icon.

### Breakpoints

| Width | Behavior |
|---|---|
| ≤1400 | `.split.fill` stacks (main form above aside) so tables keep room |
| ≤1100 | sidebar becomes top bar + hamburger (`#nav-toggle-btn`, `.nav-open`), `.split` stacks, grid 2 columns |
| ≤640 | body padding 8, shell padding 20/16, card padding 24, `.display` 30, grid and `.cols--2` single column |

Mobile rule: everything must remain usable at 360px wide with tap targets ≥44px. Primary buttons are 48px tall by default — keep that.

---

## 3. Components

### Buttons

```html
<a class="btn" href="…">Batal</a>
<button class="btn btn--primary" type="submit">Simpan</button>
<button class="btn btn--dark" type="submit">Simpan</button>
<a class="btn btn--icon" href="…" aria-label="Edit">…ikon…</a>
```

| Class | Look | Meaning |
|---|---|---|
| `.btn` | white/soft fill + 1px dark outline | neutral: Batal, Ekspor, secondary |
| `.btn--primary` | solid `--primary`, white text | main action: Simpan, Tambah, Cari |
| `.btn--dark` | solid `--dark`, white text | alternate main action (Barang Keluar, Masuk Petugas) |
| `.btn--icon` | 40px circle, no border | edit/delete/close/stepper buttons |

Rules: height 48 (icon 40, stepper 32), radius 24, weight 600, `gap: 8px` before icons, never two primaries side by side, destructive action uses plain `.btn` with `.text-danger` intent + `confirm()` — no red solid button exists yet.

### Inputs

```html
<label>Nama produk
    <span class="input"><input type="text" name="nama" required></span>
</label>

<label class="input"><?php echo ikon('search'); ?><input type="search" name="q"></label>
```

`.input` is the box (48px, `--soft`, radius 14, icon slot left). Inputs inside `.card--soft` get white fill automatically. Focus = 2px primary outline via `:focus-within`. `.input--area` for textareas, `.input--search` for the 56px pill search with inline button.

Read-only fields (`Dicatat oleh`) use `readonly` + lock icon + "otomatis" caption. Never `disabled` for values that must submit.

### Chips, tabs, badges

- `.chip` — filter pills; `.chip.active` = dark pill, white text; `.chip--glass` = translucent pill for gradient/dark cards.
- `.tabs` — segmented control container holding two `.chip`s (Barang Masuk / Barang Keluar), active one dark.
- `.status` + `status_*` — stock badge with auto dot via `::before`. Text always exactly `Tersedia`, `Menipis`, `Habis`.
- `<select class="status text-primary">` is the existing hack for the "Alasan" dropdown in Barang Keluar. Prefer a real `.select` style when it is added.

### Cards

| Class | Use |
|---|---|
| `.card` | 32px padding, radius 28, no background of its own |
| `.card--soft` | `--soft` fill, padding 14 (24 inside `main`) — default content card |
| `.card--dark` | near-black card, white text — info panel (jam buka) |
| `.card--gradient` | purple gradient hero, white text — login panel, catalog hero |

Structure: `.card--soft stack` for vertical content; sub-blocks use `.tile` (white, radius 16, padding 12/14) for list rows inside a soft card.

### Table as card rows

```html
<section class="card card--soft stack fill">
    <div class="scroll">
        <table class="table">…</table>
    </div>
    <footer class="row between push">…count + pagination…</footer>
</section>
```

Rows are separate white cards (`border-spacing: 0 8px`), first/last cell rounded. Header cells are muted 12px, not bold. All cells `white-space: nowrap` → always wrap table in `.scroll`.

### Stepper (quantity)

```html
<div class="row stepper">
    <button class="btn btn--icon" type="button" data-step="-">–</button>
    <input type="number" name="jumlah[]" min="1" max="STOK">
    <button class="btn btn--icon btn--primary" type="button" data-step="+">+</button>
</div>
```

Handled by `app.js`: `data-step` bumps the sibling input and re-fires `input`. Row must carry `data-stok` so live recalculation works.

### Dropzone (photo)

```html
<label class="tile drop center">
    <img alt="" hidden data-preview>
    <span class="text-primary" data-ikon-unggah>…ikon upload…</span>
    <span data-info-file>Klik untuk memilih foto…</span>
    <input type="file" name="foto" accept="image/jpeg,image/png">
</label>
```

Dashed lavender border, min-height 300. JS rejects >2MB, previews via `URL.createObjectURL`, swaps icon for preview.

### Pagination

```php
<?php include __DIR__ . '/../includes/pagination.php'; ?>
```

Renders `.btn--icon` numbers, current one `.btn--primary` + `aria-current="page"`. Requires `$totalPages`, `$page`. Hidden when one page. Always pair with a "Menampilkan X–Y dari N" line.

### Alert, divider, avatar

- `.alert` — inline error only (red on pink). Use `role="alert"`. Success flash has no style yet.
- `.divider` — centered label with rules, used as "atau" between login and catalog link.
- `.avatar` — 44px circle with initials, `#DCD6FD` background.

### Empty state

No component yet. Existing pattern: a soft card with muted centered text + link back. Standardize as:

```html
<p class="card card--soft muted text-center">Tidak ada … <a href="…">Lihat semua</a></p>
```

---

## 4. Page patterns

**List page** — header (h1 + primary action) → toolbar (search form + category chips) → soft card containing `.scroll` table → footer with count + pagination. Search submits with `GET` to the same page; live filtering via `#search-input` is a progressive enhancement only.

**Form page** — header with breadcrumb (`Produk › Tambah Produk`) + close icon → `<form class="split fill">` with soft card on the left (sections: info, harga, stok) and `.aside` on the right (photo) → footer row pinned with `.push` holding the warning note, Batal, Simpan.

**Mutation page (masuk/keluar)** — header with `.tabs` toggle → soft card with `.cols` header fields (tanggal, pemasok/sesi, dicatat oleh) → summary count `N produk · N unit` in `[data-ringkasan]` → search → mutation table → footer note + Batal + Simpan → aside "sesi ini" list of `.tile` rows.

**Dashboard** — h1 + "Catat Barang Masuk" → `.split` of metric cards (today in / today out) → full-width metric card. Metric card = `.card--soft`, title `h3`, then dark icon tile + `.display` number + `.small` unit.

**Catalog (public)** — header: logo + "Masuk Petugas" dark button → `.split`: gradient hero with search, dark card with opening hours + address → `.chip` category nav (all 8 always visible) → `.grid` of product cards → pagination → no footer nav. Product card: `.card--soft`, thumbnail (`.thumb`), category `.small` muted, name `h3`, `.price` + `/satuan`, stock line + status badge. `.out` (Habis) grays the thumbnail and title.

---

## 5. Icons

27 SVG files in `assets/component/`. Never inline an SVG by hand:

```php
<?php echo ikon('box', 20); ?>
```

- Default size 18; 22 in sidebar menu; 16 in tables/footnotes; 24–32 in empty/upload slots.
- Output is `aria-hidden="true"` — every icon-only control needs `aria-label` on the parent.
- Available: `alert basket box calendar check chevron clipboard-check clock download file-text house image keluar lock log-out map-pin masuk pencil plus search tag trash truck upload user users x`.

---

## 6. Content and formatting rules

- UI language: Indonesian, sentence case for sentences, Title Case for menu labels and buttons (`Barang Masuk`, `Simpan Produk`).
- Currency: always `rupiah()` → `Rp72.000` (no space, dot thousands). Never write prices by hand.
- Units: stored capitalized (`Karung`, `Pcs`, `Kg`), shown lowercase after a value (`42 karung`, `/pcs`).
- Status words are fixed: `Tersedia`, `Menipis`, `Habis`. Reasons fixed: `Terjual`, `Rusak`, `Kedaluwarsa`.
- Transaction numbers: `BM-####`, `BK-####`, `SO-####`; shown muted with time (`#BM-0424 · 19:12`).
- Dates in inputs use `Y-m-d`; display dates in body copy as `Senin, 13 Okt 2026` (formatter not implemented yet).
- Empty vs zero: say "Belum ada …" for empty lists, `Stok 0 pcs` for zero stock.
- Notes use `.muted .small` with an icon (`alert` for warnings, `lock` for locked fields).

---

## 7. Accessibility baseline

Current defaults: 48px primary controls, 18px checkboxes, `aria-label` on icon buttons, `aria-expanded` on hamburger, `aria-current` on active nav/pagination, `role="alert"` on error, `<label>` wraps every input, `lang="id"`, CSP set in both headers.

Gaps to close when CSS is next touched (backlog, not current behavior):

1. White on `--primary #8B7CF6` ≈ 3.0:1 → darken primary for text-bearing buttons (target ≥4.5:1) or use `--dark` for text buttons.
2. `--muted #8E8E99` on white ≈ 3.2:1 → darken to ~`#6E6E7A` for real text, keep original for decorative only.
3. No `:focus-visible` on `.btn`, `.chip`, `.menu a` — add 2px primary outline with offset.
4. Add `scope="col"` to `.table th`; add a skip link to `main`.
5. No `.btn:disabled` / `.btn[aria-disabled="true"]` style — disabled state currently looks clickable.
6. No print stylesheet for "Cetak" (PRD RPT-4).
7. No reduced-motion handling (nothing animates yet, so low risk).

---

## 8. Screen inventory

| Screen | File | State |
|---|---|---|
| Katalog Pembeli (public) | `index.php` | Built — dummy data, search/filter/sort/pagination work |
| Login | `auth/login.php` | UI only — `auth/proses_login.php` empty, session never set |
| Dashboard | `admin/index.php` | Static placeholders (120 / 86 / 248); no restock list, charts, activity |
| Data Produk | `admin/produk.php` | Table + search + filter + pagination; edit/delete/ekspor are `#` |
| Tambah Produk | `admin/produk_tambah.php` | UI only; `PRD-072` hardcoded, 5 of 8 categories, no upload handler |
| Kategori | `admin/kategori.php` | UI only; hardcoded list, panel edits nothing |
| Barang Masuk | `admin/barang_masuk.php` | UI + live stock math; no POST, no BM numbering |
| Barang Keluar | `admin/barang_keluar.php` | UI + live stock math + reason select; no POST |
| Stock Opname | `admin/stock_opname.php` | Empty shell |
| Pemasok | `admin/pemasok.php` | Empty shell |
| Laporan | `admin/laporan.php` | Empty shell |
| Pengguna | `admin/pengguna.php` | Empty shell |
| Cek Harga (penjaga) | — | Not built |
| Edit Produk / Edit Pemasok / Riwayat Opname | — | Not built |

Data source today: `includes/data_produk.php` (8 dummy rows) and inline arrays per page. Schema exists in `sql/01_schema.sql` but nothing queries it.

---

## 9. Known deviations and decisions

- **Paginate 5 per page** in admin tables vs 8 in PRD — code keeps 5 to fit the soft card; align with PRD when the real list is wired.
- **Role-agnostic sidebar** — PRD requires a 3-item nav for Penjaga (Cek Harga, Barang Masuk, Barang Keluar). `$menu` in `header_admin.php` needs a role check, not a second header file.
- **Auth commented out** in every admin page (`// require_once …/auth.php`). Re-enable before any demo; `auth.php` already redirects correctly using `$base`.
- **Status logic lives in `helpers.php::status_stok()`**, not in CSS or SQL. Keep it that way; it returns `[label, badgeClass, textClass]` and the `stok < min` boundary matches PRD.
- **`.split.fill` collapses at ≤1400px** — deliberate, keeps mutation tables usable on 1366px laptops.
- **No component library, no build step.** Add CSS to `style.css` under the matching section comment; do not introduce Tailwind/Bootstrap/Sass.
- **JS is vanilla, delegated, no framework.** New behavior goes in `app.js` with `data-*` hooks and optional chaining; pages must still work without JS (form GETs/POSTs).
