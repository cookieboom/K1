-- Skema lengkap: 5 tabel, kolom email, seluruh index, dan sequence nomor transaksi.
-- createdb sembako_a1
-- psql -d sembako_a1 -f sql/01_schema.sql

CREATE TABLE IF NOT EXISTS users (
    id_user SERIAL PRIMARY KEY,
    nama VARCHAR(255) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    role VARCHAR(20) NOT NULL DEFAULT 'penjaga' CHECK (role IN ('pemilik', 'penjaga')),
    sesi_jaga VARCHAR(10) CHECK (sesi_jaga IN ('pagi', 'malam')),
    is_aktif BOOLEAN NOT NULL DEFAULT TRUE,
    last_login TIMESTAMP
);

-- Database lama: CREATE TABLE IF NOT EXISTS tidak menambah kolom baru.
ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(255);

CREATE TABLE IF NOT EXISTS kategori (
    id_kategori SERIAL PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE,
    deskripsi VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS pemasok (
    id_pemasok SERIAL PRIMARY KEY,
    nama_pemasok VARCHAR(255) NOT NULL,
    nama_kontak VARCHAR(255),
    no_telp VARCHAR(30),
    alamat VARCHAR(255)
);

-- ON DELETE RESTRICT: kategori yang masih dipakai produk tidak bisa dihapus.
CREATE TABLE IF NOT EXISTS produk (
    id_produk SERIAL PRIMARY KEY,
    id_kategori INTEGER NOT NULL REFERENCES kategori (id_kategori) ON DELETE RESTRICT,
    kode_produk VARCHAR(20) NOT NULL UNIQUE,
    nama_produk VARCHAR(255) NOT NULL,
    satuan VARCHAR(30) NOT NULL,
    harga_beli NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (harga_beli >= 0),
    harga_jual NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (harga_jual >= 0),
    stok INTEGER NOT NULL DEFAULT 0 CHECK (stok >= 0),
    stok_minimum INTEGER NOT NULL DEFAULT 0 CHECK (stok_minimum >= 0),
    foto VARCHAR(255),
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Riwayat barang masuk, keluar, dan koreksi stock opname.
-- Satu no_transaksi (mis. BM-0424) bisa berisi beberapa produk, jadi tidak UNIQUE.
-- id_pemasok hanya diisi untuk barang masuk.
CREATE TABLE IF NOT EXISTS mutasi_stok (
    id_mutasi SERIAL PRIMARY KEY,
    id_produk INTEGER NOT NULL REFERENCES produk (id_produk) ON DELETE RESTRICT,
    id_user INTEGER NOT NULL REFERENCES users (id_user) ON DELETE RESTRICT,
    id_pemasok INTEGER REFERENCES pemasok (id_pemasok) ON DELETE SET NULL,
    no_transaksi VARCHAR(20) NOT NULL,
    jenis VARCHAR(10) NOT NULL CHECK (jenis IN ('masuk', 'keluar', 'opname')),
    alasan VARCHAR(50),
    jumlah INTEGER NOT NULL,
    stok_sebelum INTEGER NOT NULL CHECK (stok_sebelum >= 0),
    stok_sesudah INTEGER NOT NULL CHECK (stok_sesudah >= 0),
    tanggal TIMESTAMP NOT NULL DEFAULT NOW(),
    keterangan VARCHAR(255),
    -- Batch FEFO: hanya baris 'masuk' yang punya tanggal kedaluwarsa dan
    -- sisa stok batch. NULL untuk 'keluar'/'opname' dan masuk tanpa tanggal.
    tanggal_expired DATE NULL,
    sisa_batch INTEGER NULL
);

-- Database lama: CREATE TABLE IF NOT EXISTS tidak menambah kolom baru.
ALTER TABLE mutasi_stok ADD COLUMN IF NOT EXISTS tanggal_expired DATE NULL;
ALTER TABLE mutasi_stok ADD COLUMN IF NOT EXISTS sisa_batch INTEGER NULL;

-- idx_produk_nama/idx_produk_kategori/idx_mutasi_user selalu kalah oleh Seq
-- Scan tabel kecil dan idx_mutasi_tanggal, jadi hanya menambah beban tulis.
-- DROP membuat database lama ikut bersih saat skema dijalankan ulang.
DROP INDEX IF EXISTS idx_mutasi_user;
DROP INDEX IF EXISTS idx_produk_nama;
DROP INDEX IF EXISTS idx_produk_kategori;

-- Filter riwayat mutasi: nomor nota, tanggal, pemasok, dan jenis+waktu.
CREATE INDEX IF NOT EXISTS idx_mutasi_no_transaksi ON mutasi_stok (no_transaksi);
CREATE INDEX IF NOT EXISTS idx_mutasi_tanggal ON mutasi_stok (tanggal);
CREATE INDEX IF NOT EXISTS idx_mutasi_pemasok ON mutasi_stok (id_pemasok);
CREATE INDEX IF NOT EXISTS idx_mutasi_jenis_tanggal ON mutasi_stok (jenis, tanggal);
-- Posisi stok per produk (stok awal/akhir laporan) memakai CROSS JOIN LATERAL
-- LIMIT 1. INCLUDE stok_sesudah + id_mutasi DESC sebagai pemecah seri tanggal
-- supaya PostgreSQL cukup Index-Only Scan, tanpa lompat ke heap.
DROP INDEX IF EXISTS idx_mutasi_produk_tanggal;
CREATE INDEX idx_mutasi_produk_tanggal
    ON mutasi_stok (id_produk, tanggal DESC, id_mutasi DESC)
    INCLUDE (stok_sesudah);
CREATE UNIQUE INDEX IF NOT EXISTS idx_users_email_unique ON users (LOWER(email)) WHERE email IS NOT NULL;
-- Baris lama yang sudah kembar (akibat balapan sebelum index ini ada) diberi
-- akhiran id supaya index unik bisa dipasang tanpa menghapus riwayat/stok.
-- LEFT() menjaga nama tetap muat di batas VARCHAR kolomnya.
UPDATE users u SET username = LEFT(u.username, 36) || '_dup' || u.id_user
 WHERE EXISTS (SELECT 1 FROM users q
                WHERE q.id_user < u.id_user
                  AND LOWER(q.username) = LOWER(u.username));
UPDATE produk p SET nama_produk = LEFT(p.nama_produk, 230) || ' (duplikat ' || p.id_produk || ')'
 WHERE EXISTS (SELECT 1 FROM produk q
                WHERE q.id_produk < p.id_produk
                  AND LOWER(TRIM(q.nama_produk)) = LOWER(TRIM(p.nama_produk)));
UPDATE kategori k SET nama_kategori = LEFT(k.nama_kategori, 80) || ' (duplikat ' || k.id_kategori || ')'
 WHERE EXISTS (SELECT 1 FROM kategori q
                WHERE q.id_kategori < k.id_kategori
                  AND LOWER(TRIM(q.nama_kategori)) = LOWER(TRIM(k.nama_kategori)));
UPDATE pemasok s SET nama_pemasok = LEFT(s.nama_pemasok, 230) || ' (duplikat ' || s.id_pemasok || ')'
 WHERE EXISTS (SELECT 1 FROM pemasok q
                WHERE q.id_pemasok < s.id_pemasok
                  AND LOWER(TRIM(q.nama_pemasok)) = LOWER(TRIM(s.nama_pemasok))
                  AND LOWER(TRIM(COALESCE(q.nama_kontak, ''))) = LOWER(TRIM(COALESCE(s.nama_kontak, '')))
                  AND LOWER(TRIM(COALESCE(q.no_telp, ''))) = LOWER(TRIM(COALESCE(s.no_telp, '')))
                  AND LOWER(TRIM(COALESCE(q.alamat, ''))) = LOWER(TRIM(COALESCE(s.alamat, ''))));
-- Username/ nama master unik tanpa peduli huruf besar/kecil; pengaman terakhir
-- bila dua permintaan lolos validasi aplikasi bersamaan (race condition).
CREATE UNIQUE INDEX IF NOT EXISTS idx_users_username_lower_unique ON users (LOWER(username));
CREATE UNIQUE INDEX IF NOT EXISTS idx_produk_nama_lower_unique ON produk (LOWER(TRIM(nama_produk)));
CREATE UNIQUE INDEX IF NOT EXISTS idx_kategori_nama_lower_unique ON kategori (LOWER(TRIM(nama_kategori)));
CREATE UNIQUE INDEX IF NOT EXISTS idx_pemasok_identik_unique ON pemasok (LOWER(TRIM(nama_pemasok)), LOWER(TRIM(COALESCE(nama_kontak, ''))), LOWER(TRIM(COALESCE(no_telp, ''))), LOWER(TRIM(COALESCE(alamat, ''))));
-- Batch aktif yang mendekati/melewati kedaluwarsa: parsial supaya hanya
-- baris masuk bertanggal dan bersisa yang masuk indeks.
CREATE INDEX IF NOT EXISTS idx_mutasi_expired_aktif
    ON mutasi_stok (id_produk, tanggal_expired ASC, id_mutasi ASC)
    WHERE jenis = 'masuk' AND tanggal_expired IS NOT NULL AND sisa_batch > 0;

-- Nomor transaksi berurutan: BM-0001 (barang masuk), BK-0001 (barang keluar),
-- SO-0001 (stock opname). Gagal transaksi tetap memajukan sequence; celah
-- nomor dapat diterima.
CREATE SEQUENCE IF NOT EXISTS bm_seq START 1;
CREATE SEQUENCE IF NOT EXISTS bk_seq START 1;
CREATE SEQUENCE IF NOT EXISTS so_seq START 1;

-- Penyimpanan sesi PHP dan rate limit login. Aman dijalankan ulang; siap
-- ditempel ke SQL Editor Supabase. Aplikasi mengakses lewat koneksi database
-- (bukan anon key), sehingga RLS tanpa policy tetap menutup akses PostgREST.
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
