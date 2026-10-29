<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/user_functions.php';

wajib_peran('pemilik');

$page_title = 'Pengguna';
$users = get_all_users($pdo);

include __DIR__ . '/../includes/header_admin.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Kelola Pengguna</h1>

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fas fa-users me-1"></i> Daftar Pengguna System</div>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="fas fa-user-plus me-1"></i> Tambah Pengguna
            </button>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Peran (Role)</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="6" class="text-center">Belum ada data pengguna.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><code><?= htmlspecialchars($row['username']) ?></code></td>
                                <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $row['peran'] === 'pemilik' ? 'danger' : 'success' ?>">
                                        <?= ucfirst($row['peran']) ?>
                                    </span>
                                </td>
                                <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <!-- Edit Profile -->
                                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id'] ?>">
                                        Edit
                                    </button>
                                    <!-- Ganti Password -->
                                    <button class="btn btn-info btn-sm text-white" data-bs-toggle="modal" data-bs-target="#modalPass<?= $row['id'] ?>">
                                        Password
                                    </button>
                                    <!-- Hapus (Sembunyikan jika akun diri sendiri) -->
                                    <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                        <a href="proses_pengguna.php?action=hapus&id=<?= $row['id'] ?>" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?')">
                                            Hapus
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Modal Edit Pengguna -->
                            <div class="modal fade" id="modalEdit<?= $row['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form action="proses_pengguna.php" method="POST" class="modal-content">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Pengguna</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Username</label>
                                                <input type="text" class="form-control" value="<?= htmlspecialchars($row['username']) ?>" disabled>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Nama Lengkap *</label>
                                                <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($row['nama_lengkap']) ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Peran (Role) *</label>
                                                <select name="peran" class="form-select" required>
                                                    <option value="kasir" <?= $row['peran'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                                                    <option value="pemilik" <?= $row['peran'] === 'pemilik' ? 'selected' : '' ?>>Pemilik</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-warning">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Modal Ganti Password -->
                            <div class="modal fade" id="modalPass<?= $row['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form action="proses_pengguna.php" method="POST" class="modal-content">
                                        <input type="hidden" name="action" value="ganti_password">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Ubah Password - <?= htmlspecialchars($row['username']) ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Password Baru *</label>
                                                <input type="password" name="new_password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-info text-white">Ubah Password</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Pengguna -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form action="proses_pengguna.php" method="POST" class="modal-content">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Pengguna Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" class="form-control" placeholder="Contoh: kasir1" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" class="form-control" placeholder="Contoh: Budi Santoso" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Peran (Role) *</label>
                    <select name="peran" class="form-select" required>
                        <option value="kasir">Kasir</option>
                        <option value="pemilik">Pemilik</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>