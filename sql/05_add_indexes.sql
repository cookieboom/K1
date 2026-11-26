-- Index foreign key & filter untuk pagination/laporan.
-- psql -d sembako_a1 -f sql/05_add_indexes.sql

CREATE INDEX IF NOT EXISTS idx_produk_kategori ON produk (id_kategori);
CREATE INDEX IF NOT EXISTS idx_mutasi_user ON mutasi_stok (id_user);
CREATE INDEX IF NOT EXISTS idx_mutasi_pemasok ON mutasi_stok (id_pemasok);
CREATE INDEX IF NOT EXISTS idx_mutasi_jenis_tanggal ON mutasi_stok (jenis, tanggal);