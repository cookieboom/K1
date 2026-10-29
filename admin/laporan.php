<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/laporan_functions.php';

wajib_peran('pemilik');

$page_title = 'Laporan Penjualan';

// Default filter: Tanggal 1 bulan ini s/d Hari ini
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date   = $_GET['end_date']   ?? date('Y-m-d');

$ringkasan  = get_ringkasan_laporan($pdo, $start_date, $end_date);
$laporan    = get_detail_laporan($pdo, $start_date, $end_date);
$grafikData = get_grafik_pendapatan($pdo, $start_date, $end_date);

// Format data untuk ChartJS
$chartLabels = array_column($grafikData, 'tanggal');
$chartValues = array_column($grafikData, 'total');

include __DIR__ . '/../includes/header_admin.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Laporan Penjualan</h1>
    
    <!-- Filter Periode Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Dari Tanggal</label>
                    <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($start_date) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($end_date) ?>">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> Filter</button>
                    <a href="export_laporan.php?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn btn-success w-100"><i class="fas fa-file-excel me-1"></i> Export CSV</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Ringkasan Stat (KPIs) -->
    <div class="row mb-4">
        <div class="col-xl-4 col-md-6">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-uppercase">Total Pendapatan</div>
                    <div class="h3 mb-0 font-weight-bold">Rp <?= number_format($ringkasan['total_pendapatan'], 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card bg-success text-white mb-4">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-uppercase">Total Transaksi</div>
                    <div class="h3 mb-0 font-weight-bold"><?= number_format($ringkasan['total_transaksi']) ?> Transaksi</div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card bg-info text-white mb-4">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-uppercase">Total Barang Terjual</div>
                    <div class="h3 mb-0 font-weight-bold"><?= number_format($ringkasan['total_item_terjual']) ?> Item</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Tren Penjualan -->
    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-chart-area me-1"></i> Grafik Pendapatan Harian</div>
        <div class="card-body">
            <canvas id="salesChart" width="100%" height="30"></canvas>
        </div>
    </div>

    <!-- Tabel Data Laporan -->
    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-table me-1"></i> Detail Penjualan</div>
        <div class="card-body">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Nota</th>
                        <th>Tanggal Transaksi</th>
                        <th>Kasir</th>
                        <th>Total Item</th>
                        <th>Total Harga</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($laporan)): ?>
                        <tr><td colspan="6" class="text-center">Tidak ada transaksi pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($laporan as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($row['no_nota'] ?? ('#TRX-' . $row['id'])) ?></td>
                                <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                                <td><?= htmlspecialchars($row['nama_kasir'] ?? 'Kasir') ?></td>
                                <td><?= number_format($row['total_item']) ?></td>
                                <td>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Script Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Pendapatan (Rp)',
            data: <?= json_encode($chartValues) ?>,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13, 110, 253, 0.1)',
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>