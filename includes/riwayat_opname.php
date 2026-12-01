            <section class="card card--soft stack" data-potongan>
                <div class="row between">
                    <div>
                        <h3>Riwayat Opname</h3>
                        <p class="muted small">Penyesuaian stok terakhir, dikelompokkan per nomor SO.</p>
                    </div>
                </div>

                <div class="scroll">
                    <table class="table table--kartu">
                        <thead>
                            <tr><th>No. transaksi</th><th>Tanggal</th><th>Petugas</th><th>Item disesuaikan</th><th>Total selisih</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!$riwayat['baris']): ?>
                                <tr data-baris-kosong>
                                    <td colspan="5" class="muted text-center">Belum ada penyesuaian stock opname.</td>
                                </tr>
                            <?php endif; ?>
                            <?php $rincian = rincian_opname(array_column($riwayat['baris'], 'no_transaksi')); ?>
                            <?php foreach ($riwayat['baris'] as $i => $r): ?>
                                <?php $total = (int) $r['total_selisih']; ?>
                                <tr class="opname-ringkas">
                                    <td>
                                        <button class="row opname-buka" type="button" aria-expanded="false" aria-controls="rincian-so-<?php echo $i; ?>">
                                            <span class="opname-panah center"><?php echo ikon('chevron', 16); ?></span>
                                            <strong><?php echo e($r['no_transaksi']); ?></strong>
                                        </button>
                                    </td>
                                    <td data-label="Tanggal"><?php echo date('d/m/Y H:i', strtotime($r['tanggal'])); ?></td>
                                    <td data-label="Petugas"><?php echo e($r['nama']); ?></td>
                                    <td data-label="Item disesuaikan"><?php echo (int) $r['jml_item']; ?> produk</td>
                                    <td data-label="Total selisih" class="<?php echo $total > 0 ? 'text-primary' : ($total < 0 ? 'text-danger' : ''); ?>"><strong><?php echo $total > 0 ? '+' : ''; ?><?php echo $total; ?></strong></td>
                                </tr>
                                <tr class="opname-rincian" id="rincian-so-<?php echo $i; ?>" hidden>
                                    <td colspan="5">
                                        <div class="stack">
                                            <?php foreach ($rincian[$r['no_transaksi']] ?? [] as $d): ?>
                                                <?php $beda = (int) $d['jumlah']; ?>
                                                <div class="tile row">
                                                    <div class="fill">
                                                        <h4><?php echo e($d['nama_produk']); ?></h4>
                                                        <p class="muted small"><?php echo e($d['kode_produk']); ?> · stok <?php echo (int) $d['stok_sebelum'] . ' → ' . (int) $d['stok_sesudah'] . ' ' . e(strtolower($d['satuan'])); ?></p>
                                                    </div>
                                                    <p class="fill small"><?php echo $d['keterangan'] !== null && $d['keterangan'] !== '' ? e($d['keterangan']) : '<span class="muted">Tanpa keterangan</span>'; ?></p>
                                                    <strong class="<?php echo $beda > 0 ? 'text-primary' : 'text-danger'; ?>"><?php echo ($beda > 0 ? '+' : '') . $beda; ?></strong>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <footer class="row between push"><?php echo nav_halaman($riwayat, 'opname', 'rhal'); ?></footer>
            </section>
