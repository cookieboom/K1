<?php $masuk = $jenis === 'masuk'; ?>
<aside class="card card--soft stack aside" data-potongan>
    <h3><?php echo $masuk ? 'Masuk' : 'Keluar'; ?> Hari Ini</h3>
    <div class="stack">
    <?php foreach ($hari_ini['baris'] as $m): ?>
        <div class="tile row">
            <span class="icon icon--dark center"><?php echo ikon($masuk ? 'truck' : 'keluar', 16); ?></span>
            <div>
                <h4><?php echo e($m['nama_produk']); ?></h4>
                <p class="muted small">#<?php echo e($m['no_transaksi']); ?> · <?php echo date('H:i', strtotime($m['tanggal'])); ?><?php echo $m['nama_pemasok'] ? ' · ' . e($m['nama_pemasok']) : ''; ?></p>
            </div>
            <strong class="<?php echo $masuk ? 'text-primary ' : ''; ?>small push-left"><?php echo ($masuk ? '+' : '-') . (int) $m['jumlah']; ?> <?php echo e(strtolower($m['satuan'])); ?></strong>
        </div>
    <?php endforeach; ?>
    </div>
    <?php if ($hari_ini['total']): ?>
        <footer class="row between push"><?php echo nav_halaman($hari_ini, 'catatan', 'phal'); ?></footer>
    <?php else: ?>
        <p class="muted small"><?php echo $masuk ? 'Belum ada penerimaan hari ini.' : 'Belum ada barang keluar hari ini.'; ?></p>
    <?php endif; ?>
</aside>
