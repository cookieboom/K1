<?php if ($totalPages > 1): ?>
    <nav class="row" aria-label="Halaman">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a class="btn btn--icon<?php echo $i === $page ? ' btn--primary' : ''; ?>" href="<?php echo e(url_query(['page' => $i])); ?>"<?php echo $i === $page ? ' aria-current="page"' : ''; ?>><?php echo $i; ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
