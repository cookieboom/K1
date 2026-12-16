<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/query.php';
wajib_peran('pemilik');

const SESI_JAGA = ['pagi' => 'Pagi · 07.00–12.00', 'malam' => 'Malam · 19.00–21.00'];

// Kolom users.nama bertipe VARCHAR(255): tolak lebih awal agar tidak memicu
// SQLSTATE[22001] dan pesan galat basis data yang tidak ramah.
function nama_terlalu_panjang(string $nama): bool
{
    $panjang = function_exists('mb_strlen') ? mb_strlen($nama, 'UTF-8') : strlen($nama);
    return $panjang > 255;
}

// ---- Handler POST (pola PRG): sebelum output apa pun agar redirect aman ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? '';
    $balik = url_query(['tambah' => null, 'ubah' => null, 'reset' => null]);
    $id_post = (int) ($_POST['id_user'] ?? 0);

    try {
        if ($aksi === 'aktif') {
            if ($id_post === (int) $_SESSION['user_id']) {
                $_SESSION['flash'] = 'Anda tidak dapat menonaktifkan akun sendiri yang sedang digunakan.';
            } else {
                $u = array_column(ambil_pengguna(), null, 'id_user')[$id_post] ?? null;
                if ($u && toggle_status_pengguna($id_post, !filter_var($u['is_aktif'], FILTER_VALIDATE_BOOLEAN))) {
                    $aktif_lama = filter_var($u['is_aktif'], FILTER_VALIDATE_BOOLEAN);
                    $_SESSION['flash'] = 'Akun ' . $u['nama'] . ($aktif_lama ? ' dinonaktifkan.' : ' diaktifkan.');
                    $_SESSION['flash_ok'] = true;
                } else {
                    $_SESSION['flash'] = 'Pengguna tidak ditemukan.';
                }
            }
        } elseif ($aksi === 'tambah') {
            $nama = trim($_POST['nama'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $sesi = $_POST['sesi_jaga'] ?? '';
            $salah = [];
            if ($nama === '')
                $salah[] = 'Nama wajib diisi.';
            elseif (nama_terlalu_panjang($nama))
                $salah[] = 'Nama pengguna maksimal 255 karakter.';
            if (!preg_match('/^[A-Za-z0-9._]{3,50}$/', $username))
                $salah[] = 'Username 3–50 karakter: huruf, angka, titik, atau garis bawah.';
            if (strlen($password) < 8)
                $salah[] = 'Password minimal 8 karakter.';
            if (!isset(SESI_JAGA[$sesi]))
                $salah[] = 'Sesi jaga tidak valid.';
            if (!$salah && username_sudah_dipakai($username))
                $salah[] = 'Username @' . $username . ' sudah dipakai.';
            if ($salah) {
                $_SESSION['flash'] = implode(' ', $salah);
                $balik = url_query(['tambah' => 1, 'ubah' => null, 'reset' => null]);
            } else {
                tambah_pengguna($nama, $username, $password, 'penjaga', $sesi);
                $_SESSION['flash'] = 'Akun ' . $nama . ' (@' . $username . ') tersimpan.';
                $_SESSION['flash_ok'] = true;
            }
        } elseif ($aksi === 'ubah') {
            $target = array_column(ambil_pengguna(), null, 'id_user')[$id_post] ?? null;
            if (!$target) {
                $_SESSION['flash'] = 'Pengguna tidak ditemukan.';
            } else {
                $nama = trim($_POST['nama'] ?? '');
                $username = trim($_POST['username'] ?? '');
                $sesi = $target['role'] === 'penjaga' ? ($_POST['sesi_jaga'] ?? '') : null;
                $email = $target['role'] === 'pemilik' ? strtolower(trim($_POST['email'] ?? '')) : $target['email'];
                $salah = [];
                if ($nama === '')
                    $salah[] = 'Nama wajib diisi.';
                elseif (nama_terlalu_panjang($nama))
                    $salah[] = 'Nama pengguna maksimal 255 karakter.';
                if (!preg_match('/^[A-Za-z0-9._]{3,50}$/', $username))
                    $salah[] = 'Username 3–50 karakter: huruf, angka, titik, atau garis bawah.';
                if ($target['role'] === 'penjaga' && !isset(SESI_JAGA[$sesi]))
                    $salah[] = 'Sesi jaga tidak valid.';
                if ($target['role'] === 'pemilik' && !filter_var($email, FILTER_VALIDATE_EMAIL))
                    $salah[] = 'Masukkan alamat email yang valid.';
                if (!$salah && username_sudah_dipakai($username, $id_post))
                    $salah[] = 'Username @' . $username . ' sudah dipakai.';
                if ($salah) {
                    $_SESSION['flash'] = implode(' ', $salah);
                    $balik = url_query(['ubah' => $id_post, 'tambah' => null, 'reset' => null]);
                } else {
                    ubah_pengguna($id_post, $nama, $username, $target['role'] === 'penjaga' ? $sesi : null, $email);
                    $_SESSION['flash'] = 'Profil ' . $nama . ' diperbarui.';
                    $_SESSION['flash_ok'] = true;
                }
            }
        } elseif ($aksi === 'reset') {
            $password = $_POST['password'] ?? '';
            if (strlen($password) < 8) {
                $_SESSION['flash'] = 'Password minimal 8 karakter.';
                $balik = url_query(['reset' => $id_post, 'tambah' => null, 'ubah' => null]);
            } else {
                if (!ubah_password_pengguna($id_post, $password)) {
                    $_SESSION['flash'] = 'Pengguna tidak ditemukan.';
                } else {
                    $_SESSION['flash'] = 'Password berhasil diubah.';
                    $_SESSION['flash_ok'] = true;
                }
            }
        }
    } catch (PDOException $e) {
        // 23505: pelanggaran unik username/email yang lolos validasi awal
        // (mis. dua permintaan tambah bersamaan).
        if ($e->getCode() !== '23505') {
            error_log('Gagal menyimpan pengguna: ' . $e->getMessage());
        }
        if ($e->getCode() === '23505' && in_array($aksi, ['tambah', 'ubah'], true)
            && username_sudah_dipakai(trim((string) ($_POST['username'] ?? '')), $aksi === 'ubah' ? $id_post : null)) {
            $_SESSION['flash'] = 'Username @' . trim((string) ($_POST['username'] ?? '')) . ' sudah dipakai.';
        } else {
            $_SESSION['flash'] = $e->getCode() === '23505' ? 'Username atau email sudah dipakai pengguna lain.' : 'Terjadi kesalahan basis data. Coba lagi.';
        }
        if ($aksi === 'ubah' || $aksi === 'reset') {
            $balik = url_query([$aksi => $id_post, 'tambah' => null, $aksi === 'ubah' ? 'reset' : 'ubah' => null]);
        } elseif ($aksi === 'tambah') {
            $balik = url_query(['tambah' => 1, 'ubah' => null, 'reset' => null]);
        }
    }
    header('Location: ' . $balik);
    exit;
}

$id_login = (int) $_SESSION['user_id'];
$ingatkan_password = !empty($_SESSION['wajib_ganti_password']);
unset($_SESSION['wajib_ganti_password']);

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
    <a class="btn btn--primary"
        href="<?php echo e(url_query(['tambah' => 1, 'ubah' => null, 'reset' => null])); ?>#panel"><?php echo ikon('plus'); ?>Tambah
        Penjaga</a>
</header>

<div class="split fill">
    <section class="stack">
        <nav class="row" aria-label="Peran">
            <?php foreach ($tab as $kunci => $label): ?>
                <a class="chip<?php echo $kunci === $peran ? ' active' : ''; ?>"
                    href="<?php echo e(url_query(['peran' => $kunci])); ?>" <?php echo $kunci === $peran ? ' aria-current="page"' : ''; ?>><?php echo $label . ' (' . $jumlah[$kunci] . ')'; ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="card card--soft stack fill">
            <div class="scroll">
                <table class="table table--kartu">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Peran</th>
                            <th>Sesi jaga</th>
                            <th>Login terakhir</th>
                            <th>Aktif</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$daftar): ?>
                            <tr>
                                <td colspan="6" class="muted text-center">Belum ada pengguna.</td>
                            </tr>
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
                                <td data-label="Peran">
                                    <?php if ($u['role'] === 'pemilik'): ?>
                                        <span class="badge badge--dark">Admin</span>
                                    <?php else: ?>
                                        <span class="badge">Penjaga</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Sesi jaga"><?php echo $u['sesi_jaga'] ? e(ucfirst($u['sesi_jaga'])) : 'Semua sesi'; ?></td>
                                <td data-label="Login terakhir" class="muted small"><?php echo waktu_login($u['last_login']); ?></td>
                                <td data-label="Aktif">
                                    <form action="" method="post">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="aksi" value="aktif">
                                        <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                        <button class="switch" type="submit"
                                            aria-pressed="<?php echo $aktif ? 'true' : 'false'; ?>"
                                            aria-label="<?php echo ($aktif ? 'Nonaktifkan ' : 'Aktifkan ') . e($u['nama']); ?>"
                                            <?php echo (int) $u['id_user'] === $id_login ? ' disabled' : ''; ?>></button>
                                    </form>
                                </td>
                                <td data-label="Aksi">
                                    <div class="row">
                                        <a class="btn btn--icon"
                                            href="<?php echo e(url_query(['ubah' => $u['id_user'], 'reset' => null, 'tambah' => null])); ?>#panel"
                                            aria-label="Ubah <?php echo e($u['nama']); ?>"><?php echo ikon('pencil', 16); ?></a>
                                        <a class="btn btn--icon"
                                            href="<?php echo e(url_query(['reset' => $u['id_user'], 'ubah' => null, 'tambah' => null])); ?>#panel"
                                            aria-label="Reset password <?php echo e($u['nama']); ?>"><?php echo ikon('lock', 16); ?></a>
                                    </div>
                                </td>
                                </tr>
                            <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="row muted small push"><?php echo ikon('lock', 14); ?>Ikon gembok untuk reset password. Akun
                nonaktif tidak bisa login, tetapi riwayat catatannya tetap tersimpan.</p>
        </div>
    </section>

    <?php if ($mode): ?>
        <form class="card card--soft stack aside" id="panel" action="" method="post">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="aksi" value="<?php echo $mode; ?>">
            <?php if ($target): ?><input type="hidden" name="id_user"
                    value="<?php echo (int) $target['id_user']; ?>"><?php endif; ?>

            <header class="row between">
                <div>
                    <h3><?php echo ['tambah' => 'Tambah Penjaga Toko', 'ubah' => 'Ubah Profil', 'reset' => 'Reset Password'][$mode]; ?>
                    </h3>
                    <p class="muted small">
                        <?php echo $mode === 'tambah' ? 'Akun baru langsung bisa dipakai login.' : e($target['nama']) . ' · @' . e($target['username']); ?>
                    </p>
                </div>
                <a class="btn btn--icon"
                    href="<?php echo e(url_query(['tambah' => null, 'ubah' => null, 'reset' => null])); ?>"
                    aria-label="Tutup"><?php echo ikon('x'); ?></a>
            </header>

            <div class="cols">
                <?php if ($mode !== 'reset'): ?>
                    <label>Nama lengkap
                        <span class="input"><?php echo ikon('user'); ?><input type="text" name="nama"
                                value="<?php echo e($target['nama'] ?? ''); ?>" placeholder="Contoh: Dewi Lestari"
                                maxlength="255" required></span>
                    </label>
                    <label>Username
                        <span class="input"><input type="text" name="username"
                                value="<?php echo e($target['username'] ?? ''); ?>" pattern="[A-Za-z0-9._]{3,50}"
                                title="3–50 karakter: huruf, angka, titik, atau garis bawah" autocomplete="off" required></span>
                    </label>
                <?php endif; ?>
                <?php if ($mode !== 'ubah'): ?>
                    <label><?php echo $mode === 'reset' ? 'Password baru' : 'Password'; ?>
                        <span class="input"><?php echo ikon('lock'); ?><input type="password" name="password" minlength="8"
                                autocomplete="new-password" required></span>
                        <span class="muted small">Minimal 8 karakter.</span>
                    </label>
                <?php endif; ?>
                <?php if ($mode !== 'reset' && ($target['role'] ?? 'penjaga') === 'penjaga'): ?>
                    <label>Sesi jaga
                        <span class="input"><?php echo ikon('clock'); ?>
                            <select name="sesi_jaga" required>
                                <?php foreach (SESI_JAGA as $kunci => $label): ?>
                                    <option value="<?php echo $kunci; ?>" <?php echo ($target['sesi_jaga'] ?? '') === $kunci ? ' selected' : ''; ?>><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </span>
                    </label>
                <?php endif; ?>
                <?php if ($mode === 'ubah' && $target['role'] === 'pemilik'): ?>
                    <label>Email
                        <span class="input"><input type="email" name="email"
                                value="<?php echo e($target['email'] ?? ''); ?>" maxlength="255"
                                autocomplete="email" required></span>
                    </label>
                <?php endif; ?>
            </div>

            <footer class="row push">
                <a class="btn fill"
                    href="<?php echo e(url_query(['tambah' => null, 'ubah' => null, 'reset' => null])); ?>">Batal</a>
                <button class="btn btn--primary fill"
                    type="submit"><?php echo ikon('check'); ?><?php echo $mode === 'tambah' ? 'Simpan Akun' : 'Simpan'; ?></button>
            </footer>
        </form>
    <?php endif; ?>
</div>
<?php if ($ingatkan_password): ?>
    <dialog class="card modal" id="dialog-ganti-password" aria-labelledby="dialog-ganti-password-judul">
        <form class="stack" method="dialog">
            <span class="modal__ikon modal__ikon--primary"><?php echo ikon('lock', 24); ?></span>
            <h2 id="dialog-ganti-password-judul">Segera ganti password Anda</h2>
            <p class="muted">Anda masuk lewat kode verifikasi lupa password. Ganti password sekarang lewat form di samping.</p>
            <div class="row"><button class="btn btn--primary" autofocus>Mengerti</button></div>
        </form>
    </dialog>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>