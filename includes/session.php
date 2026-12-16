<?php
// Satu pintu untuk memulai session: flag cookie + opsi "Ingat saya".
// Harus dipanggil sebelum output apa pun (session_set_cookie_params wajib
// dijalankan sebelum session_start).
require_once __DIR__ . '/db.php';

// HTTPS bisa datang langsung (Apache) atau lewat proxy Vercel yang menulis
// x-forwarded-proto. Cookie "secure" harus aktif di keduanya agar PHPSESSID
// tidak pernah terkirim lewat HTTP biasa.
function sesi_https(): bool
{
    $https = $_SERVER['HTTPS'] ?? '';
    if ($https !== '' && strtolower((string) $https) !== 'off') {
        return true;
    }
    $proto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    return $proto === 'https';
}

// Handler sesi PostgreSQL untuk arsitektur serverless (Vercel/Supabase).
// Data sesi tidak lagi bergantung pada filesystem instance.
final class SesiPostgres implements SessionHandlerInterface
{
    private PDO $pdo;
    private int $maxLifetime = 1440;
    // Cache baris yang baru dibaca/ditulis agar write() bisa melewati upsert
    // yang tidak mengubah data (payload sama dan last_activity < 60 detik).
    private string $payloadAwal = '';
    private int $aktivitasAwal = 0;
    private bool $adaBaris = false;
    private string $idTerakhir = '';

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function reset_untuk(string $id): void
    {
        if ($id !== $this->idTerakhir) {
            $this->idTerakhir = $id;
            $this->payloadAwal = '';
            $this->aktivitasAwal = 0;
            $this->adaBaris = false;
        }
    }

    public function open(string $path, string $name): bool
    {
        $this->maxLifetime = max(1, (int) ini_get('session.gc_maxlifetime'));
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $this->reset_untuk($id);
        try {
            $stmt = $this->pdo->prepare(
                'SELECT payload, last_activity FROM app_sessions WHERE session_id = :id AND last_activity >= :batas'
            );
            $stmt->execute([':id' => $id, ':batas' => time() - $this->maxLifetime]);
            $baris = $stmt->fetch();
            if (!is_array($baris)) {
                $this->payloadAwal = '';
                $this->aktivitasAwal = 0;
                $this->adaBaris = false;
                return '';
            }
            $this->payloadAwal = (string) $baris['payload'];
            $this->aktivitasAwal = (int) $baris['last_activity'];
            $this->adaBaris = true;
            return $this->payloadAwal;
        } catch (PDOException $e) {
            error_log('Gagal membaca sesi PostgreSQL: ' . $e->getMessage());
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        $this->reset_untuk($id);
        $sekarang = time();

        // Pengunjung publik tanpa cookie/baris sesi tidak perlu membuat baris
        // kosong: payload "" tidak menyimpan apa pun.
        if (!$this->adaBaris && $data === '') {
            return true;
        }
        // Payload tidak berubah dan belum 60 detik: cukup sentuh pada request
        // berikutnya, jangan tulis ulang app_sessions di setiap request.
        if ($this->adaBaris && $data === $this->payloadAwal && $sekarang - $this->aktivitasAwal < 60) {
            return true;
        }

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO app_sessions (session_id, payload, last_activity)
                 VALUES (:id, :data, :now)
                 ON CONFLICT (session_id) DO UPDATE
                 SET payload = EXCLUDED.payload, last_activity = EXCLUDED.last_activity'
            );
            $ok = $stmt->execute([':id' => $id, ':data' => $data, ':now' => $sekarang]);
            if ($ok) {
                $this->payloadAwal = $data;
                $this->aktivitasAwal = $sekarang;
                $this->adaBaris = true;
            }
            return $ok;
        } catch (PDOException $e) {
            error_log('Gagal menyimpan sesi PostgreSQL: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM app_sessions WHERE session_id = :id');
            $stmt->execute([':id' => $id]);
            if ($id === $this->idTerakhir) {
                $this->payloadAwal = '';
                $this->aktivitasAwal = 0;
                $this->adaBaris = false;
            }
            return true;
        } catch (PDOException $e) {
            error_log('Gagal menghapus sesi PostgreSQL: ' . $e->getMessage());
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM app_sessions WHERE last_activity < :batas');
            $stmt->execute([':batas' => time() - max(1, $max_lifetime)]);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log('Gagal membersihkan sesi PostgreSQL: ' . $e->getMessage());
            return false;
        }
    }
}

// Daftarkan handler hanya bila DB + tabel siap. Tanpa itu, session_start()
// tetap memakai handler bawaan PHP sehingga halaman seperti 404.php dan
// login.php tidak mati saat migrasi/basis data belum tersedia.
function sesi_handler_pasang(): void
{
    static $sudah = false;
    if ($sudah) {
        return;
    }
    $sudah = true;

    $pdo = $GLOBALS['pdo'] ?? null;
    if (!$pdo instanceof PDO) {
        $pdo = db_pdo(true);
    }
    if (!$pdo instanceof PDO) {
        return;
    }

    try {
        $pdo->query('SELECT 1 FROM app_sessions LIMIT 1');
    } catch (PDOException $e) {
        error_log('Tabel app_sessions belum siap; sesi memakai penyimpanan bawaan PHP: ' . $e->getMessage());
        return;
    }

    session_set_save_handler(new SesiPostgres($pdo), true);
}

// Token idempotensi form transaksi: sekali pakai per form. Set token aktif
// disimpan di sesi (bukan satu token) agar beberapa tab tidak saling
// membatalkan. POST mengonsumsi token sebelum diproses, sehingga klik ganda
// pada koneksi lambat tidak mencatat transaksi dua kali.
function form_token_buat(string $formKey): string
{
    $token = bin2hex(random_bytes(16));
    $daftar = $_SESSION['form_token'][$formKey] ?? [];
    $daftar[$token] = time();
    // ponytail: simpan 20 token terakhir; naikkan bila tab paralel butuh lebih.
    $_SESSION['form_token'][$formKey] = array_slice($daftar, -20, null, true);
    return $token;
}

function form_token_konsumsi(string $formKey, $token): bool
{
    if (!is_string($token) || $token === '') {
        return false;
    }
    $daftar = $_SESSION['form_token'][$formKey] ?? [];
    if (!isset($daftar[$token])) {
        return false;
    }
    unset($daftar[$token]);
    $_SESSION['form_token'][$formKey] = $daftar;
    return true;
}

function mulai_sesi(bool $ingat = false): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Header keamanan standar untuk semua respons PHP. Dikirim di sini karena
    // mulai_sesi() dipanggil paling awal oleh halaman publik, admin, auth, dan
    // 404.php. Halaman yang mengirim CSP sendiri menggantikan header ini
    // (PHP header() menimpa nama yang sama), jadi keduanya juga memuat
    // frame-ancestors 'self'.
    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: frame-ancestors 'self';");
    }

    $durasi_ingat = 60 * 60 * 24 * 30;
    $opsi = [
        'lifetime' => $ingat ? $durasi_ingat : 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => sesi_https(),
    ];

    // Hanya opsi eksplisit "Ingat saya" yang membuat cookie persisten.
    // Keberadaan cookie sesi tidak boleh dipakai sebagai petunjuk: halaman
    // login juga membuat cookie sementara (lifetime 0) untuk token CSRF,
    // sehingga menebaknya di sini membuat cookie 30 hari tanpa centang.
    session_set_cookie_params($opsi);

    // Flag sesi baru terbaca setelah session_start, sedangkan gc_maxlifetime
    // tidak bisa diubah setelahnya. Naikkan retensi server bila sesi mungkin
    // "Ingat saya" agar data tidak dibersihkan lebih cepat dari cookie-nya;
    // cookie tetap sesi biasa selama flag tidak diset.
    if ($ingat || isset($_COOKIE[session_name()])) {
        ini_set('session.gc_maxlifetime', (string) $durasi_ingat);
    }

    sesi_handler_pasang();
    session_start();

    if ($ingat) {
        $_SESSION['_ingat_saya'] = true;
    }

    // Sliding expiration: sesi "Ingat saya" yang sudah berjalan menerbitkan
    // ulang cookie 30 hari pada setiap request.
    if (!empty($_SESSION['_ingat_saya'])) {
        setcookie(session_name(), session_id(), [
            'expires' => time() + $durasi_ingat,
            'path' => $opsi['path'],
            'httponly' => $opsi['httponly'],
            'samesite' => $opsi['samesite'],
            'secure' => $opsi['secure'],
        ]);
    }
}