-- Data contoh untuk pengembangan. Aman dijalankan berulang.
-- psql -d sembako_a1 -f sql/03_seed_demo.sql
-- Tidak membuat baris mutasi_stok; riwayat dibuat oleh form Barang Masuk/Keluar.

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
