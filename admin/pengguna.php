<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/query.php';
wajib_peran('pemilik');

const SESI_JAGA = ['pagi' => 'Pagi · 07.00–12.00', 'malam' => 'Malam · 19.00–21.00'];

$id_login = (int) $_SESSION['user_id'];

// "Hari ini 07:02", "Kemarin 19:01", atau "12 Sep 2026".
function waktu_login($waktu)
{
    if (!$waktu) return 'Belum pernah';
    $t = strtotime($waktu);
    if (date('Y-m-d', $t) === date('Y-m-d')) return 'Hari ini ' . date('H:i', $t);
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) return 'Kemarin ' . date('H:i', $t);
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $t) . ' ' . $bulan[date('n', $t) - 1] . ' ' . date('Y', $t);
}

$page_title = 'Pengguna';
include __DIR__ . '/../includes/header_admin.php';

$pengguna = ambil_pengguna();
$tab = ['' => 'Semua', 'pemilik' => 'Admin', 'penjaga' => 'Penjaga'];
$peran = isset($tab[get_teks('peran')]) ? get_teks('peran') : '';
$jumlah = array_count_values(array_column($pengguna, 'role')) + ['pemilik' => 0, 'penjaga' => 0, '' => count($pengguna)];
$daftar = array_filter($pengguna, fn($u) => $peran === '' || $u['role'] === $peran);

// Panel kanan: ?tambah=1, ?ubah=id atau ?reset=id; tanpa itu panel ditutup.
$target = array_column($pengguna, null, 'id_user')[(int) (get_teks('ubah') ?: get_teks('reset'))] ?? null;
$mode = $target ? (get_teks('reset') !== '' ? 'reset' : 'ubah') : (get_teks('tambah') !== '' ? 'tambah' : null);
?>
            <header class="row between">
                <h1>Pengguna</h1>
                <a class="btn btn--primary" href="<?php echo e(url_query(['tambah' => 1, 'ubah' => null, 'reset' => null])); ?>"><?php echo ikon('plus'); ?>Tambah Penjaga</a>
            </header>

            <div class="split fill">
                <section class="stack">
                    <nav class="row" aria-label="Peran">
                        <?php foreach ($tab as $kunci => $label): ?>
                            <a class="chip<?php echo $kunci === $peran ? ' active' : ''; ?>" href="<?php echo e(url_query(['peran' => $kunci])); ?>"<?php echo $kunci === $peran ? ' aria-current="page"' : ''; ?>><?php echo $label . ' (' . $jumlah[$kunci] . ')'; ?></a>
                        <?php endforeach; ?>
                    </nav>

                    <div class="card card--soft stack fill">
                        <div class="scroll">
                        <table class="table">
                            <thead>
                                <tr><th>Nama</th><th>Peran</th><th>Sesi jaga</th><th>Login terakhir</th><th>Aktif</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php if (!$daftar): ?>
                                    <tr><td colspan="6" class="muted text-center">Belum ada pengguna.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($daftar as $u): ?>
                                    <?php $aktif = filter_var($u['is_aktif'], FILTER_VALIDATE_BOOLEAN); ?>
                                    <tr<?php echo $aktif ? '' : ' class="nonaktif"'; ?>>
                                        <td>
                                            <div class="row">
                                                <span class="avatar center"><?php echo e(inisial($u['nama'])); ?></span>
                                                <div>
                                                    <h4><?php echo e($u['nama']); ?></h4>
                                                    <p class="muted small">@<?php echo e($u['username']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($u['role'] === 'pemilik'): ?>
                                                <span class="badge badge--dark">Admin</span>
                                            <?php else: ?>
                                                <span class="badge">Penjaga</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $u['sesi_jaga'] ? e(ucfirst($u['sesi_jaga'])) : 'Semua sesi'; ?></td>
                                        <td class="muted small"><?php echo waktu_login($u['last_login']); ?></td>
                                        <td>
                                            <form action="" method="post">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="aksi" value="aktif">
                                                <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                                <button class="switch" type="submit" aria-pressed="<?php echo $aktif ? 'true' : 'false'; ?>" aria-label="<?php echo ($aktif ? 'Nonaktifkan ' : 'Aktifkan ') . e($u['nama']); ?>"<?php echo (int) $u['id_user'] === $id_login ? ' disabled' : ''; ?>></button>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="row">
                                                <a class="btn btn--icon" href="<?php echo e(url_query(['ubah' => $u['id_user'], 'reset' => null, 'tambah' => null])); ?>" aria-label="Ubah <?php echo e($u['nama']); ?>"><?php echo ikon('pencil', 16); ?></a>
                                                <a class="btn btn--icon" href="<?php echo e(url_query(['reset' => $u['id_user'], 'ubah' => null, 'tambah' => null])); ?>" aria-label="Reset password <?php echo e($u['nama']); ?>"><?php echo ikon('lock', 16); ?></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>

                        <p class="row muted small push"><?php echo ikon('lock', 14); ?>Ikon gembok untuk reset password. Akun nonaktif tidak bisa login, tetapi riwayat catatannya tetap tersimpan.</p>
                    </div>
                </section>

                <?php if ($mode): ?>
                <form class="card card--soft stack aside" action="" method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="aksi" value="<?php echo $mode; ?>">
                    <?php if ($target): ?><input type="hidden" name="id_user" value="<?php echo (int) $target['id_user']; ?>"><?php endif; ?>

                    <header class="row between">
                        <div>
                            <h3><?php echo ['tambah' => 'Tambah Penjaga Toko', 'ubah' => 'Ubah Profil', 'reset' => 'Reset Password'][$mode]; ?></h3>
                            <p class="muted small"><?php echo $mode === 'tambah' ? 'Akun baru langsung bisa dipakai login.' : e($target['nama']) . ' · @' . e($target['username']); ?></p>
                        </div>
                        <a class="btn btn--icon" href="<?php echo e(url_query(['tambah' => null, 'ubah' => null, 'reset' => null])); ?>" aria-label="Tutup"><?php echo ikon('x'); ?></a>
                    </header>

                    <div class="cols">
                        <?php if ($mode !== 'reset'): ?>
                            <label>Nama lengkap
                                <span class="input"><?php echo ikon('user'); ?><input type="text" name="nama" value="<?php echo e($target['nama'] ?? ''); ?>" placeholder="Contoh: Dewi Lestari" maxlength="255" required></span>
                            </label>
                            <label>Username
                                <span class="input"><input type="text" name="username" value="<?php echo e($target['username'] ?? ''); ?>" pattern="[A-Za-z0-9._]{3,50}" title="3–50 karakter: huruf, angka, titik, atau garis bawah" autocomplete="off" required></span>
                            </label>
                        <?php endif; ?>
                        <?php if ($mode !== 'ubah'): ?>
                            <label><?php echo $mode === 'reset' ? 'Password baru' : 'Password'; ?>
                                <span class="input"><?php echo ikon('lock'); ?><input type="password" name="password" minlength="8" autocomplete="new-password" required></span>
                                <span class="muted small">Minimal 8 karakter.</span>
                            </label>
                        <?php endif; ?>
                        <?php if ($mode !== 'reset' && ($target['role'] ?? 'penjaga') === 'penjaga'): ?>
                            <label>Sesi jaga
                                <span class="input"><?php echo ikon('clock'); ?>
                                    <select name="sesi_jaga" required>
                                        <?php foreach (SESI_JAGA as $kunci => $label): ?>
                                            <option value="<?php echo $kunci; ?>"<?php echo ($target['sesi_jaga'] ?? '') === $kunci ? ' selected' : ''; ?>><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </span>
                            </label>
                        <?php endif; ?>
                    </div>

                    <footer class="row push">
                        <a class="btn fill" href="<?php echo e(url_query(['tambah' => null, 'ubah' => null, 'reset' => null])); ?>">Batal</a>
                        <button class="btn btn--primary fill" type="submit"><?php echo ikon('check'); ?><?php echo $mode === 'tambah' ? 'Simpan Akun' : 'Simpan'; ?></button>
                    </footer>
                </form>
                <?php endif; ?>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
