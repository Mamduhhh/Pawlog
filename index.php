<?php
require_once __DIR__ . '/config/koneksi.php';

// === READ ===
// Mengambil daftar paket penitipan untuk katalog di landing page
$stmt_paket = mysqli_prepare($koneksi, 'SELECT id, name, description, price_per_day FROM packages ORDER BY price_per_day ASC');
mysqli_stmt_execute($stmt_paket);
$hasil_paket = mysqli_stmt_get_result($stmt_paket);
$daftar_paket = mysqli_fetch_all($hasil_paket, MYSQLI_ASSOC);
mysqli_stmt_close($stmt_paket);

$judul_halaman = 'Beranda';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-pawlog p-4 p-md-5 mb-5 shadow-sm">
  <div class="row align-items-center g-4">
    <div class="col-lg-8">
      <span class="badge bg-light text-dark mb-3 px-3 py-2 fw-semibold">
        <i class="bi bi-shield-check me-1"></i> Sistem Manajemen Penitipan &amp; Perawatan Hewan
      </span>
      <h1 class="display-6 fw-bold mb-3">
        Rancang Bangun Sistem Pemantauan Perawatan Hewan Peliharaan Berbasis Web Menggunakan Log Aktivitas Terstruktur
      </h1>
      <p class="lead mb-4 text-white-50">
        Pantau kondisi makan, jalan pagi/sore, pemberian obat, dan dokumentasi foto hewan kesayangan Anda secara transparan, rapi, dan terstruktur setiap hari bersama <strong>PawLog</strong>.
      </p>
      <div class="d-flex flex-wrap gap-2">
        <?php if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])): ?>
          <a href="<?= BASE_URL . e($_SESSION['role']) ?>/dashboard.php" class="btn btn-light btn-lg fw-semibold px-4">
            <i class="bi bi-speedometer2 me-2"></i>Masuk ke Dashboard
          </a>
        <?php else: ?>
          <a href="<?= BASE_URL ?>register.php" class="btn btn-light btn-lg fw-semibold px-4">
            <i class="bi bi-person-plus me-2"></i>Daftar Sebagai Owner
          </a>
          <a href="<?= BASE_URL ?>login.php" class="btn btn-outline-light btn-lg px-4">
            <i class="bi bi-box-arrow-in-right me-2"></i>Login
          </a>
        <?php endif; ?>
        <a href="#katalog-paket" class="btn btn-outline-light btn-lg px-4">
          <i class="bi bi-box-seam me-2"></i>Lihat Paket
        </a>
      </div>
    </div>
    <div class="col-lg-4 text-center d-none d-lg-block">
      <div class="p-4 rounded-4" style="background-color: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.18);">
        <i class="bi bi-clipboard2-heart display-1 text-white mb-3 d-block"></i>
        <h5 class="fw-semibold mb-1">Log Terstruktur Real-Time</h5>
        <p class="small text-white-50 mb-0">Setiap aktivitas perawatan tercatat dengan tanggal, jam, jenis kegiatan, dan foto bukti.</p>
      </div>
    </div>
  </div>
</section>

<!-- Fitur Unggulan -->
<section class="mb-5">
  <div class="text-center mb-4">
    <h2 class="h3 fw-bold">Mengapa Memilih PawLog?</h2>
    <p class="text-muted mb-0">Tiga pilar utama untuk menjamin keamanan dan kenyamanan hewan peliharaan Anda.</p>
  </div>
  <div class="row g-4">
    <div class="col-md-4">
      <div class="card h-100 p-3">
        <div class="card-body">
          <div class="stat-card-icon mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i>
          </div>
          <h5 class="fw-bold">Profil &amp; Peringatan Alergi</h5>
          <p class="text-muted small mb-0">
            Catatan alergi makanan, riwayat medis, serta instruksi takaran makan dan obat ditampilkan menonjol bagi caretaker.
          </p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card h-100 p-3">
        <div class="card-body">
          <div class="stat-card-icon mb-3">
            <i class="bi bi-clock-history"></i>
          </div>
          <h5 class="fw-bold">Log Aktivitas Terstruktur</h5>
          <p class="text-muted small mb-0">
            Timeline kronologis mencatat aktivitas makan, jalan, pengobatan, grooming, dan cek kesehatan lengkap dengan foto bukti.
          </p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card h-100 p-3">
        <div class="card-body">
          <div class="stat-card-icon mb-3">
            <i class="bi bi-calendar2-check"></i>
          </div>
          <h5 class="fw-bold">Booking &amp; Laporan Transparan</h5>
          <p class="text-muted small mb-0">
            Pemilik hewan dapat mengajukan penitipan dengan kalkulasi biaya otomatis dan memantau status perawatan hingga selesai.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Katalog Paket Penitipan -->
<section id="katalog-paket" class="mb-4">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
      <h2 class="h3 fw-bold mb-1">Katalog Paket Penitipan</h2>
      <p class="text-muted mb-0">Pilih layanan perawatan terbaik sesuai kebutuhan hewan kesayangan Anda.</p>
    </div>
    <?php if (empty($_SESSION['user_id'])): ?>
      <a href="<?= BASE_URL ?>login.php" class="btn btn-primary">
        <i class="bi bi-calendar-plus me-1"></i>Login untuk Booking
      </a>
    <?php elseif (($_SESSION['role'] ?? '') === 'owner'): ?>
      <a href="<?= BASE_URL ?>owner/bookings.php" class="btn btn-primary">
        <i class="bi bi-calendar-plus me-1"></i>Ajukan Booking Sekarang
      </a>
    <?php endif; ?>
  </div>

  <?php if (empty($daftar_paket)): ?>
    <div class="alert alert-info">Belum ada paket penitipan yang tersedia saat ini.</div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($daftar_paket as $paket): ?>
        <div class="col-md-4">
          <div class="card h-100 d-flex flex-column">
            <div class="card-body d-flex flex-column p-4">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <h5 class="fw-bold mb-0"><?= e($paket['name']) ?></h5>
                <span class="badge bg-info-soft">Per Hari</span>
              </div>
              <div class="fs-4 fw-bold text-primary mb-3">
                <?= rupiah($paket['price_per_day']) ?>
                <span class="fs-6 fw-normal text-muted">/ hari</span>
              </div>
              <p class="text-muted small flex-grow-1 mb-4">
                <?= nl2br(e($paket['description'])) ?>
              </p>
              <?php if (($_SESSION['role'] ?? '') === 'owner'): ?>
                <a href="<?= BASE_URL ?>owner/bookings.php?package_id=<?= (int)$paket['id'] ?>" class="btn btn-primary w-100">
                  <i class="bi bi-check2-circle me-1"></i>Pilih Paket Ini
                </a>
              <?php else: ?>
                <a href="<?= BASE_URL ?>login.php" class="btn btn-outline-primary w-100">
                  <i class="bi bi-box-arrow-in-right me-1"></i>Pesan Paket
                </a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
