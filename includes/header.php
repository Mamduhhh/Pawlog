<?php
require_once __DIR__ . '/../config/koneksi.php';

$judul_halaman = $judul_halaman ?? 'Beranda';
$judul_proyek  = 'PawLog — Rancang Bangun Sistem Pemantauan Perawatan Hewan Peliharaan Berbasis Web Menggunakan Log Aktivitas Terstruktur';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($judul_halaman) ?> | <?= e($judul_proyek) ?></title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>assets/css/style.css?v=<?= filemtime(ROOT_PATH . 'assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/navbar.php'; ?>
<main class="container py-4">
  <?php tampil_flash(); ?>
