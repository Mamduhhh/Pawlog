<?php
$role_wajib = 'owner';
require_once __DIR__ . '/../includes/auth_check.php';

$owner_id = (int)$_SESSION['user_id'];

// === READ ===
// Hitung jumlah hewan peliharaan milik owner
$stmt_pet = mysqli_prepare($koneksi, 'SELECT COUNT(*) AS total FROM pets WHERE owner_id = ?');
mysqli_stmt_bind_param($stmt_pet, 'i', $owner_id);
mysqli_stmt_execute($stmt_pet);
$total_hewan = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_pet))['total'];
mysqli_stmt_close($stmt_pet);

// Hitung booking aktif (pending, confirmed, ongoing) milik owner
$stmt_aktif = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM bookings WHERE owner_id = ? AND status IN ('pending', 'confirmed', 'ongoing')");
mysqli_stmt_bind_param($stmt_aktif, 'i', $owner_id);
mysqli_stmt_execute($stmt_aktif);
$total_booking_aktif = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_aktif))['total'];
mysqli_stmt_close($stmt_aktif);

// Hitung total seluruh booking milik owner
$stmt_all = mysqli_prepare($koneksi, 'SELECT COUNT(*) AS total FROM bookings WHERE owner_id = ?');
mysqli_stmt_bind_param($stmt_all, 'i', $owner_id);
mysqli_stmt_execute($stmt_all);
$total_booking = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_all))['total'];
mysqli_stmt_close($stmt_all);

// === READ ===
// Ambil 5 log perawatan terbaru untuk hewan-hewan milik owner
$sql_logs = "SELECT l.id, l.booking_id, l.log_date, l.log_time, l.activity_type, l.description,
                    p.name AS pet_name, c.name AS caretaker_name
             FROM daily_care_logs l
             JOIN bookings b ON l.booking_id = b.id
             JOIN pets p ON b.pet_id = p.id
             JOIN users c ON l.caretaker_id = c.id
             WHERE b.owner_id = ?
             ORDER BY l.log_date DESC, l.log_time DESC, l.id DESC
             LIMIT 5";
$stmt_logs = mysqli_prepare($koneksi, $sql_logs);
mysqli_stmt_bind_param($stmt_logs, 'i', $owner_id);
mysqli_stmt_execute($stmt_logs);
$log_terbaru = mysqli_fetch_all(mysqli_stmt_get_result($stmt_logs), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_logs);

$judul_halaman = 'Dashboard Owner';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h1 class="h3 fw-bold mb-1">Halo, <?= e($_SESSION['name']) ?>!</h1>
    <p class="text-muted mb-0">Kelola profil hewan peliharaan, instruksi perawatan, dan pantau aktivitas harian mereka.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= BASE_URL ?>owner/pets.php" class="btn btn-outline-primary">
      <i class="bi bi-heart me-1"></i>Kelola Hewan
    </a>
    <a href="<?= BASE_URL ?>owner/bookings.php" class="btn btn-primary">
      <i class="bi bi-calendar2-plus me-1"></i>Ajukan Booking
    </a>
  </div>
</div>

<!-- Kartu Ringkasan -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-card-icon"><i class="bi bi-heart-fill"></i></div>
        <div>
          <div class="text-muted small">Hewan Terdaftar</div>
          <div class="fs-4 fw-bold"><?= $total_hewan ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-card-icon"><i class="bi bi-clock-history"></i></div>
        <div>
          <div class="text-muted small">Booking Aktif / Menunggu</div>
          <div class="fs-4 fw-bold"><?= $total_booking_aktif ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-card-icon"><i class="bi bi-journal-check"></i></div>
        <div>
          <div class="text-muted small">Total Riwayat Booking</div>
          <div class="fs-4 fw-bold"><?= $total_booking ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Pintasan Log Perawatan Terbaru -->
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center py-3">
    <span><i class="bi bi-activity me-2"></i>Log Perawatan Terbaru</span>
    <a href="<?= BASE_URL ?>owner/view_logs.php" class="btn btn-sm btn-outline-primary">Lihat Timeline Lengkap</a>
  </div>
  <div class="card-body">
    <?php if (empty($log_terbaru)): ?>
      <p class="text-muted text-center mb-0 py-3">
        Belum ada catatan log aktivitas untuk hewan Anda. Log akan muncul setelah caretaker mencatat aktivitas perawatan.
      </p>
    <?php else: ?>
      <div class="list-group list-group-flush">
        <?php foreach ($log_terbaru as $log): ?>
          <?php [$label_akt, $ikon_akt] = label_aktivitas($log['activity_type']); ?>
          <div class="list-group-item px-0 py-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
              <div class="fw-semibold">
                <i class="bi <?= e($ikon_akt) ?> text-primary me-1"></i>
                <?= e($log['pet_name']) ?> &mdash; <?= e($label_akt) ?>
              </div>
              <span class="small text-muted">
                <?= e($log['log_date']) ?> &bull; <?= e(substr($log['log_time'], 0, 5)) ?> WIB
              </span>
            </div>
            <p class="small text-muted mb-2"><?= e($log['description']) ?></p>
            <div class="d-flex justify-content-between align-items-center small">
              <span class="text-muted"><i class="bi bi-person-badge me-1"></i>Caretaker: <?= e($log['caretaker_name']) ?></span>
              <a href="<?= BASE_URL ?>owner/view_logs.php?booking_id=<?= (int)$log['booking_id'] ?>" class="text-decoration-none fw-semibold">
                Detail Log <i class="bi bi-arrow-right"></i>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
