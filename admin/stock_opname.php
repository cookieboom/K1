<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('pemilik');
$page_title = 'Stock Opname';
include __DIR__ . '/../includes/header_admin.php';
?>
<?php include __DIR__ . '/../includes/footer.php'; ?>