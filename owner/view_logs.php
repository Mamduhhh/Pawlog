<?php
$role_wajib = 'owner';
require_once __DIR__ . '/../includes/auth_check.php';

$owner_id = (int)$_SESSION['user_id'];

// === READ ===
// Ambil daftar booking milik owner untuk dropdown pemilihan timeline
$sql_bookings = "SELECT b.id, b.start_date, b.end_date, b.status,
                        p.name AS pet_name, p.species AS pet_species,
                        pk.name AS package_name,
                        c.name AS caretaker_name
                 FROM bookings b
                 JOIN pets p ON b.pet_id = p.id
                 JOIN packages pk ON b.package_id = pk.id
                 LEFT JOIN users c ON b.caretaker_id = c.id
                 WHERE b.owner_id = ?
                 ORDER BY b.id DESC";
$stmt_bk = mysqli_prepare($koneksi, $sql_bookings);
mysqli_stmt_bind_param($stmt_bk, 'i', $owner_id);
mysqli_stmt_execute($stmt_bk);
$daftar_booking = mysqli_fetch_all(mysqli_stmt_get_result($stmt_bk), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_bk);

$booking_terpilih = null;
$requested_id     = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

foreach ($daftar_booking as $bk) {
    if ($requested_id > 0 && (int)$bk['id'] === $requested_id) {
        $booking_terpilih = $bk;
        break;
    }
}
if (!$booking_terpilih && !empty($daftar_booking)) {
    // Prioritaskan booking yang berstatus ongoing/confirmed atau paling baru
    $booking_terpilih = $daftar_booking[0];
    foreach ($daftar_booking as $bk) {
        if ($bk['status'] === 'ongoing') {
            $booking_terpilih = $bk;
            break;
        }
    }
}

$daftar_log = [];
if ($booking_terpilih) {
    // === READ ===
    // Ambil timeline log perawatan terbaru-ke-terlama untuk booking terpilih milik owner
    $sql_logs = "SELECT l.*, c.name AS caretaker_name
                 FROM daily_care_logs l
                 JOIN bookings b ON l.booking_id = b.id
                 JOIN users c ON l.caretaker_id = c.id
                 WHERE l.booking_id = ? AND b.owner_id = ?
                 ORDER BY l.log_date DESC, l.log_time DESC, l.id DESC";
    $stmt_logs = mysqli_prepare($koneksi, $sql_logs);
    $bk_id = (int)$booking_terpilih['id'];
    mysqli_stmt_bind_param($stmt_logs, 'ii', $bk_id, $owner_id);
    mysqli_stmt_execute($stmt_logs);
    $daftar_log = mysqli_fetch_all(mysqli_stmt_get_result($stmt_logs), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt_logs);
}

$judul_halaman = 'Pantau Log Aktivitas Harian';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
  <div>
    <h1 class="h3 fw-bold mb-1">Pantau Log Aktivitas Perawatan</h1>
    <p class="text-muted mb-0">Timeline kronologis aktivitas harian hewan peliharaan Anda selama masa penitipan.</p>
  </div>
  <?php if (!empty($daftar_booking)): ?>
    <form method="GET" action="" class="d-flex align-items-center gap-2">
      <label for="booking_id" class="small fw-semibold text-nowrap mb-0">Pilih Booking:</label>
      <select name="booking_id" id="booking_id" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php foreach ($daftar_booking as $bk): ?>
          <option value="<?= (int)$bk['id'] ?>" <?= $booking_terpilih && (int)$booking_terpilih['id'] === (int)$bk['id'] ? 'selected' : '' ?>>
            #<?= (int)$bk['id'] ?> &mdash; <?= e($bk['pet_name']) ?> (<?= e($bk['start_date']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  <?php endif; ?>
</div>

<?php if (!$booking_terpilih): ?>
  <div class="card p-5 text-center text-muted">
    <i class="bi bi-calendar-x display-4 mb-2"></i>
    <p class="mb-2">Anda belum memiliki data booking penitipan.</p>
    <div>
      <a href="<?= BASE_URL ?>owner/bookings.php" class="btn btn-primary">Ajukan Booking Sekarang</a>
    </div>
  </div>
<?php else: ?>
  <!-- Ringkasan Booking Terpilih -->
  <div class="card mb-4">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
      <div>
        <div class="small text-muted">Booking #<?= (int)$booking_terpilih['id'] ?> &bull; <?= e($booking_terpilih['package_name']) ?></div>
        <h2 class="h5 fw-bold mb-1"><?= e($booking_terpilih['pet_name']) ?> (<?= e($booking_terpilih['pet_species']) ?>)</h2>
        <div class="small text-muted">
          Periode: <strong><?= e($booking_terpilih['start_date']) ?></strong> s/d <strong><?= e($booking_terpilih['end_date']) ?></strong>
          &bull; Caretaker: <strong><?= e($booking_terpilih['caretaker_name'] ?: 'Belum ditugaskan') ?></strong>
        </div>
      </div>
      <div>
        <?= badge_status($booking_terpilih['status']) ?>
      </div>
    </div>
  </div>

  <!-- Timeline Log Harian -->
  <?php if (empty($daftar_log)): ?>
    <div class="card p-5 text-center text-muted">
      <i class="bi bi-journal-text display-4 mb-2"></i>
      <p class="mb-0">Belum ada log aktivitas yang dicatat oleh caretaker untuk booking ini.</p>
    </div>
  <?php else: ?>
    <div class="timeline">
      <?php foreach ($daftar_log as $log): ?>
        <?php [$label_akt, $ikon_akt] = label_aktivitas($log['activity_type']); ?>
        <div class="timeline-item">
          <div class="timeline-dot">
            <i class="bi <?= e($ikon_akt) ?>"></i>
          </div>
          <div class="card">
            <div class="card-body">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                  <span class="badge bg-primary me-2"><?= e($label_akt) ?></span>
                  <span class="small text-muted">
                    <i class="bi bi-person-badge me-1"></i><?= e($log['caretaker_name']) ?>
                  </span>
                </div>
                <span class="small fw-semibold text-muted">
                  <i class="bi bi-calendar3 me-1"></i><?= e($log['log_date']) ?>
                  <i class="bi bi-clock ms-2 me-1"></i><?= e(substr($log['log_time'], 0, 5)) ?> WIB
                </span>
              </div>
              <p class="mb-0"><?= nl2br(e($log['description'])) ?></p>

              <?php if (!empty($log['photo_url'])): ?>
                <div class="mt-3">
                  <a href="<?= BASE_URL . e($log['photo_url']) ?>" target="_blank" title="Lihat ukuran penuh">
                    <img src="<?= BASE_URL . e($log['photo_url']) ?>" alt="Bukti aktivitas <?= e($label_akt) ?>" class="log-photo">
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
