<?php
/**
 * Konfigurasi Koneksi Database & Fungsi Helper PawLog
 * Menggunakan PHP Native Prosedural + MySQLi
 */

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ganti BASE_URL jika proyek diakses melalui virtual host lain (misal: http://pawlog.test/)
define('BASE_URL', 'http://localhost/pawlog/');
define('ROOT_PATH', dirname(__DIR__) . '/');

// Konfigurasi koneksi MySQL Laragon / XAMPP
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_petsitting';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
    mysqli_set_charset($koneksi, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Koneksi database gagal. Pastikan MySQL aktif dan database <strong>db_petsitting</strong> sudah di-import dari <code>database.sql</code>.');
}

/**
 * Sanitasi output HTML untuk mencegah XSS
 */
function e($teks)
{
    return htmlspecialchars((string)($teks ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect ke path relatif terhadap BASE_URL
 */
function redirect($path)
{
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit;
}

/**
 * Simpan flash message ke session
 */
function set_flash($tipe, $pesan)
{
    $_SESSION['flash'] = [
        'tipe'  => $tipe,
        'pesan' => $pesan,
    ];
}

/**
 * Tampilkan flash message sebagai Bootstrap Alert lalu hapus dari session
 */
function tampil_flash()
{
    if (!empty($_SESSION['flash'])) {
        $tipe  = e($_SESSION['flash']['tipe']);
        $pesan = e($_SESSION['flash']['pesan']);
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . $tipe . ' alert-dismissible fade show shadow-sm" role="alert">';
        echo $pesan;
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>';
        echo '</div>';
    }
}

/**
 * Format angka ke mata uang Rupiah
 */
function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/**
 * Upload foto ke folder uploads/pets atau uploads/logs
 * Validasi ekstensi (jpg, jpeg, png, webp) dan ukuran maksimal 2MB
 */
function upload_foto($file, $folder)
{
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'pesan' => 'Terjadi kesalahan saat mengunggah foto (kode: ' . $file['error'] . ').'];
    }

    $max_size = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] > $max_size) {
        return ['ok' => false, 'pesan' => 'Ukuran foto terlalu besar. Maksimal 2 MB.'];
    }

    $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ekstensi, $ekstensi_valid, true)) {
        return ['ok' => false, 'pesan' => 'Format foto tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.'];
    }

    // Validasi bahwa file benar-benar gambar
    if (@getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'pesan' => 'File yang diunggah bukan file gambar yang valid.'];
    }

    $folder_bersih = ($folder === 'logs') ? 'logs' : 'pets';
    $dir_tujuan    = ROOT_PATH . 'uploads/' . $folder_bersih . '/';
    if (!is_dir($dir_tujuan)) {
        mkdir($dir_tujuan, 0755, true);
    }

    $nama_baru  = $folder_bersih . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ekstensi;
    $path_penuh = $dir_tujuan . $nama_baru;

    if (!move_uploaded_file($file['tmp_name'], $path_penuh)) {
        return ['ok' => false, 'pesan' => 'Gagal menyimpan file foto ke server.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . $folder_bersih . '/' . $nama_baru];
}

/**
 * Hapus file foto lama dari disk jika ada
 */
function hapus_foto($path_relatif)
{
    if (!empty($path_relatif)) {
        $path_penuh = ROOT_PATH . ltrim($path_relatif, '/');
        if (is_file($path_penuh)) {
            @unlink($path_penuh);
        }
    }
}

/**
 * Render badge status booking dengan warna semantik yang jelas
 */
function badge_status($status)
{
    $peta = [
        'pending'   => ['Menunggu Konfirmasi', 'bg-warning text-dark'],
        'confirmed' => ['Terkonfirmasi', 'bg-success-soft text-success-dark'],
        'ongoing'   => ['Sedang Dirawat', 'bg-info-soft text-dark'],
        'completed' => ['Selesai', 'bg-success text-white'],
        'cancelled' => ['Dibatalkan', 'bg-secondary text-white'],
    ];

    $item = $peta[$status] ?? [ucfirst((string)$status), 'bg-secondary text-white'];
    return '<span class="badge rounded-pill px-3 py-2 ' . $item[1] . '">' . e($item[0]) . '</span>';
}

/**
 * Ambil label Bahasa Indonesia dan ikon Bootstrap Icons untuk jenis aktivitas
 */
function label_aktivitas($type)
{
    $peta = [
        'feeding'      => ['Pemberian Makan', 'bi-cup-straw'],
        'walking'      => ['Jalan & Olahraga', 'bi-signpost-split'],
        'medication'   => ['Pemberian Obat', 'bi-capsule'],
        'grooming'     => ['Grooming / Kebersihan', 'bi-stars'],
        'health_check' => ['Cek Kesehatan', 'bi-heart-pulse'],
        'other'        => ['Aktivitas Lainnya', 'bi-journal-text'],
    ];

    return $peta[$type] ?? ['Aktivitas Lainnya', 'bi-journal-text'];
}
