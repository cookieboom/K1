<?php foreach ($daftarProduk as $p): ?>
    <?php [$status, $badge] = status_stok($p['stok'], $p['stok_minimum']); ?>
    <?php $satuan = strtolower($p['satuan']); ?>
    <?php $ada_foto = $p['foto'] && is_file(__DIR__ . '/../assets/img/produk/' . $p['foto']); ?>
    <article class="card card--soft stack<?php echo $status === 'Habis' ? ' out' : ''; ?>">
        <?php if ($ada_foto): ?>
            <button type="button" class="thumb center" data-perbesar aria-label="Perbesar foto <?php echo e($p['nama_produk']); ?>">
                <img src="<?php echo $base; ?>assets/img/produk/<?php echo e($p['foto']); ?>" alt="<?php echo e($p['nama_produk']); ?>" loading="lazy">
            </button>
        <?php else: ?>
            <div class="thumb center"><?php echo ikon('image', 32); ?></div>
        <?php endif; ?>
        <div>
            <p class="muted small"><?php echo e($p['nama_kategori']); ?></p>
            <h3><?php echo e($p['nama_produk']); ?></h3>
        </div>
        <p><span class="price"><?php echo rupiah($p['harga_jual']); ?></span> <span class="muted small">/ <?php echo e($satuan); ?></span></p>
        <div class="row between">
            <p class="small">Stok <strong><?php echo $p['stok']; ?></strong> <?php echo e($satuan); ?></p>
            <span class="status <?php echo $badge; ?>"><?php echo $status; ?></span>
        </div>
    </article>
<?php endforeach; ?>
