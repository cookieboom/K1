            <section class="card card--soft stack fill" data-potongan>
                <div class="row between">
                    <h3>Riwayat Pergerakan Stok</h3>
                    <p class="muted small"><?php echo $angka($rekap['total_transaksi']); ?> catatan</p>
                </div>

                <div class="scroll">
                <table class="table table--kartu">
                    <thead>
                        <tr><th>Waktu</th><th>No. Transaksi</th><th>Produk</th><th>Jenis</th><th>Keterangan</th><th>Jumlah</th><th>Pencatat</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$riwayat): ?>
                            <tr data-baris-kosong>
                                <td colspan="7" class="muted text-center">Tidak ada pergerakan stok pada filter ini. Coba ubah rentang tanggal, jenis pergerakan, kategori, atau pencatat.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($riwayat as $r): ?>
                            <?php [$label, $ikon, $warna] = $label_jenis[$r['jenis']] ?? [$r['jenis'], 'file-text', 'badge--abu']; ?>
                            <?php $jumlah = $r['jenis'] === 'keluar' ? -(int) $r['jumlah'] : (int) $r['jumlah']; ?>
                            <?php $ket = trim(($r['keterangan'] ?? '') . (in_array($r['alasan'], ['stock opname', null], true) ? '' : ($r['keterangan'] ? ' · ' : '') . ($r['alasan'] === 'terjual' ? 'Terjual' : ucfirst((string) $r['alasan'])))); ?>
                            <tr>
                                <td data-label="Waktu" class="muted"><?php echo date('j', strtotime($r['tanggal'])) . ' ' . $bulan[date('n', strtotime($r['tanggal'])) - 1] . ' · ' . $r['jam']; ?></td>
                                <td data-label="No. Transaksi"><strong><?php echo e($r['no_transaksi']); ?></strong></td>
                                <td>
                                    <h4><?php echo e($r['nama_produk']); ?></h4>
                                    <p class="muted small"><?php echo e($r['kode_produk'] . ' · ' . $r['nama_kategori'] . ' · stok ' . (int) $r['stok_sebelum'] . '→' . (int) $r['stok_setelah']); ?></p>
                                </td>
                                <td data-label="Jenis"><span class="badge <?php echo $warna; ?>"><?php echo ikon($ikon, 14) . $label; ?></span></td>
                                <td data-label="Keterangan"><?php echo e($ket); ?></td>
                                <td data-label="Jumlah" class="<?php echo $jumlah > 0 ? 'text-primary' : ''; ?>"><strong><?php echo ($jumlah > 0 ? '+' : '') . $jumlah . ' ' . e($r['satuan']); ?></strong></td>
                                <td data-label="Pencatat"><?php echo e($r['nama']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

                <footer class="row between push">
                    <p class="muted small"><?php echo $riwayat ? 'Menampilkan ' . $angka(($hal - 1) * $per_hal + 1) . '–' . $angka(($hal - 1) * $per_hal + count($riwayat)) . ' dari ' . $angka($rekap['total_transaksi']) . ' catatan' : '0 catatan'; ?></p>
                    <?php if ($total_hal > 1): ?>
                        <nav class="row" aria-label="Halaman">
                            <?php foreach ($nomor_hal as $i => $n): ?>
                                <?php if ($i && $n - $nomor_hal[$i - 1] > 1): ?><span class="muted" aria-hidden="true">…</span><?php endif; ?>
                                <a class="btn btn--icon<?php echo $n === $hal ? ' btn--primary' : ''; ?>" href="<?php echo e(url_query(['hal' => $n, 'unduh' => null, 'potongan' => null])); ?>"<?php echo $n === $hal ? ' aria-current="page"' : ''; ?>><?php echo $n; ?></a>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>

                </footer>
            </section>
