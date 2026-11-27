-- Data contoh untuk pengembangan. Aman dijalankan berulang.
-- psql -d sembako_a1 -f sql/03_seed_demo.sql
-- Selain master data, file ini membuat satu transaksi BM-SEED berisi 4 batch
-- kedaluwarsa contoh untuk 4 produk pertama (2 expired, 2 hampir expired).

INSERT INTO kategori (nama_kategori, deskripsi) VALUES
    ('Beras & Tepung',  'Beras, tepung terigu, tepung beras'),
    ('Minyak',          'Minyak goreng kemasan & curah'),
    ('Mi Instan',       'Mi goreng, mi kuah, bihun'),
    ('Minuman',         'Air mineral, teh kemasan, sirup'),
    ('Bumbu',           'Kecap, saus, garam, penyedap'),
    ('Telur & Susu',    'Telur ayam, susu kental, susu bubuk'),
    ('Gula & Kopi',     'Gula, kopi, teh celup'),
    ('Kebutuhan Rumah', 'Sabun, deterjen, korek, tisu')
ON CONFLICT (nama_kategori) DO NOTHING;

INSERT INTO produk (id_kategori, kode_produk, nama_produk, satuan, harga_beli, harga_jual, stok, stok_minimum)
SELECT k.id_kategori, v.kode, v.nama, v.satuan, v.beli, v.jual, v.stok, v.min
  FROM (VALUES
        ('PRD-001', 'Beras Cap Kita 5 kg',  'Beras & Tepung', 'Karung', 66000, 72000,  42, 10),
        ('PRD-014', 'Minyak Bimoli 2 L',    'Minyak',         'Pcs',    34500, 38000,   4, 12),
        ('PRD-022', 'Indomie Goreng',       'Mi Instan',      'Pcs',     2900,  3500, 120, 20),
        ('PRD-031', 'Gula Pasir 1 kg',      'Gula & Kopi',    'Pcs',    16000, 18000,   0, 10),
        ('PRD-047', 'Kecap Bango 520 ml',   'Bumbu',          'Pcs',    21000, 24000,   2,  6),
        ('PRD-052', 'Telur Ayam',           'Telur & Susu',   'Kg',     27000, 30000,   3,  8),
        ('PRD-063', 'Good Day Cappuccino',  'Gula & Kopi',    'Renceng', 15500, 18000,  26,  5),
        ('PRD-071', 'Aqua 600 ml',          'Minuman',        'Dus',    42000, 48000,  18,  5)
       ) AS v(kode, nama, kategori, satuan, beli, jual, stok, min)
  JOIN kategori k ON k.nama_kategori = v.kategori
ON CONFLICT (kode_produk) DO NOTHING;

INSERT INTO pemasok (nama_pemasok, nama_kontak, no_telp, alamat)
SELECT v.nama, v.kontak, v.telp, v.alamat
  FROM (VALUES
        ('UD Makmur Jaya',   'Pak Harto', '0341-555001', 'Jl. Raya Sulfat No. 12, Malang'),
        ('Agen Indofood',    'Bu Rina',   '0341-555002', 'Jl. Letjen S. Parman No. 45, Malang'),
        ('Distributor Aqua', 'Mas Dedi',  '0341-555003', 'Jl. Soekarno-Hatta No. 8, Malang')
       ) AS v(nama, kontak, telp, alamat)
 WHERE NOT EXISTS (SELECT 1 FROM pemasok p WHERE p.nama_pemasok = v.nama);

-- Contoh batch kedaluwarsa untuk 4 produk pertama menurut nama (sama dengan
-- urutan halaman 1 Stock Opname): posisi 1-2 sudah kedaluwarsa 3-4 hari lalu
-- (3 dan 2 unit), posisi 3-4 hampir kedaluwarsa 7-10 hari ke depan (4 dan 5
-- unit). Satu penanda no_transaksi 'BM-SEED' membuat blok ini hanya sekali
-- jalan, sekaligus menjaga stok produk tetap konsisten saat seed diulang.
DO $$
DECLARE
    v_user  INTEGER;
    v_sudah INTEGER;
BEGIN
    SELECT id_user INTO v_user FROM users WHERE role = 'pemilik' ORDER BY id_user LIMIT 1;
    IF v_user IS NULL THEN
        RETURN;
    END IF;

    SELECT count(*) INTO v_sudah FROM mutasi_stok WHERE no_transaksi = 'BM-SEED';
    IF v_sudah > 0 THEN
        RETURN;
    END IF;

    INSERT INTO mutasi_stok
        (id_produk, id_user, id_pemasok, no_transaksi, jenis, alasan, jumlah,
         stok_sebelum, stok_sesudah, tanggal, tanggal_expired, sisa_batch)
    SELECT t.id_produk, v_user, NULL, 'BM-SEED', 'masuk', NULL, t.unit,
           t.stok, t.stok + t.unit, NOW(), t.exp, t.unit
      FROM (
            SELECT p.id_produk, p.stok,
                   CASE p.posisi WHEN 1 THEN 3 WHEN 2 THEN 2
                                 WHEN 3 THEN 4 ELSE 5 END AS unit,
                   CASE p.posisi WHEN 1 THEN CURRENT_DATE - 3
                                 WHEN 2 THEN CURRENT_DATE - 4
                                 WHEN 3 THEN CURRENT_DATE + 7
                                 ELSE CURRENT_DATE + 10 END AS exp
              FROM (SELECT id_produk, stok,
                           ROW_NUMBER() OVER (ORDER BY nama_produk, id_produk) AS posisi
                      FROM produk) p
             WHERE p.posisi <= 4
           ) t;

    UPDATE produk p
       SET stok = p.stok + m.jumlah
      FROM mutasi_stok m
     WHERE m.no_transaksi = 'BM-SEED'
       AND m.id_produk = p.id_produk;
END
$$;
