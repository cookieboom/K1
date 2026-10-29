<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/koneksi.php'; // ASUMSI: menyediakan $pdo (PDO PostgreSQL), sesuaikan
wajib_peran('pemilik');

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

$pesan = '';
$error = '';

// ---------- PROSES SIMPAN ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Token CSRF tidak valid.');
    }

    $catatan = trim($_POST['catatan'] ?? '');
    $fisik   = $_POST['stok_fisik'] ?? [];
    $ket     = $_POST['keterangan'] ?? [];

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO stock_opname (user_id, catatan) VALUES (:u, :c) RETURNING id"
        );
        $stmt->execute([
            ':u' => $_SESSION['user_id'] ?? null, // ASUMSI: key session id user
            ':c' => $catatan,
        ]);
        $opname_id = $stmt->fetchColumn();

        $cek   = $pdo->prepare("SELECT stok FROM produk WHERE id = :id FOR UPDATE");
        $ins   = $pdo->prepare(
            "INSERT INTO stock_opname_detail
             (opname_id, produk_id, stok_sistem, stok_fisik, selisih, keterangan)
             VALUES (:o, :p, :s, :f, :d, :k)"
        );
        $upd   = $pdo->prepare("UPDATE produk SET stok = :f WHERE id = :id");

        $jumlah = 0;
        foreach ($fisik as $produk_id => $nilai) {
            if ($nilai === '' || $nilai === null) continue; // kosong = tidak dihitung
            if (!ctype_digit((string)$nilai)) {
                throw new Exception("Stok fisik harus berupa angka bulat >= 0.");
            }
            $produk_id = (int)$produk_id;
            $f = (int)$nilai;

            $cek->execute([':id' => $produk_id]);
            $s = $cek->fetchColumn();
            if ($s === false) continue;
            $s = (int)$s;

            $ins->execute([
                ':o' => $opname_id, ':p' => $produk_id,
                ':s' => $s, ':f' => $f, ':d' => $f - $s,
                ':k' => mb_substr(trim($ket[$produk_id] ?? ''), 0, 255),
            ]);
            $upd->execute([':f' => $f, ':id' => $produk_id]);
            $jumlah++;
        }

        if ($jumlah === 0) {
            throw new Exception("Isi minimal satu stok fisik.");
        }

        $pdo->commit();
        $_SESSION['flash'] = "Stock opname tersimpan ($jumlah produk disesuaikan).";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}

if (!empty($_SESSION['flash'])) {
    $pesan = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

// ---------- AMBIL DATA ----------
$produk = $pdo->query("SELECT id_produk, nama_produk, stok FROM produk ORDER BY nama")->fetchAll(PDO::FETCH_ASSOC);

$riwayat = $pdo->query(
    "SELECT o.id, o.tanggal, o.catatan,
            COUNT(d.id) AS jml_item,
            COALESCE(SUM(d.selisih), 0) AS total_selisih
     FROM stock_opname o
     LEFT JOIN stock_opname_detail d ON d.opname_id = o.id
     GROUP BY o.id ORDER BY o.tanggal DESC LIMIT 10"
)->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Stock Opname';
include __DIR__ . '/../includes/header_admin.php';
?>

<h2>Stock Opname</h2>

<?php if ($pesan): ?>
    <p style="color:green"><?= htmlspecialchars($pesan) ?></p>
<?php endif; ?>
<?php if ($error): ?>
    <p style="color:red"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="post">
    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">

    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <th>Produk</th>
            <th>Stok Sistem</th>
            <th>Stok Fisik</th>
            <th>Selisih</th>
            <th>Keterangan</th>
        </tr>
        <?php foreach ($produk as $p): ?>
        <tr>
            <td><?= htmlspecialchars($p['nama']) ?></td>
            <td class="sistem"><?= (int)$p['stok'] ?></td>
            <td>
                <input type="number" min="0" class="fisik"
                       name="stok_fisik[<?= (int)$p['id'] ?>]">
            </td>
            <td class="selisih">-</td>
            <td>
                <input type="text" maxlength="255"
                       name="keterangan[<?= (int)$p['id'] ?>]">
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <p>
        <label>Catatan:<br>
            <textarea name="catatan" rows="2" cols="50"></textarea>
        </label>
    </p>
    <button type="submit" onclick="return confirm('Stok sistem akan diubah sesuai stok fisik. Lanjut?')">
        Simpan Opname
    </button>
</form>

<h3>Riwayat Terakhir</h3>
<table border="1" cellpadding="6" cellspacing="0">
    <tr><th>#</th><th>Tanggal</th><th>Jumlah Item</th><th>Total Selisih</th><th>Catatan</th></tr>
    <?php foreach ($riwayat as $r): ?>
    <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= htmlspecialchars($r['tanggal']) ?></td>
        <td><?= (int)$r['jml_item'] ?></td>
        <td><?= (int)$r['total_selisih'] ?></td>
        <td><?= htmlspecialchars($r['catatan'] ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<script>
// hitung selisih langsung saat mengetik
document.querySelectorAll('tr').forEach(function (tr) {
    var input = tr.querySelector('.fisik');
    if (!input) return;
    input.addEventListener('input', function () {
        var sistem = parseInt(tr.querySelector('.sistem').textContent, 10);
        var cell = tr.querySelector('.selisih');
        if (input.value === '') { cell.textContent = '-'; return; }
        var d = parseInt(input.value, 10) - sistem;
        cell.textContent = (d > 0 ? '+' : '') + d;
        cell.style.color = d === 0 ? '' : (d > 0 ? 'green' : 'red');
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>