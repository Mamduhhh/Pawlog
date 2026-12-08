<?php
$role_wajib = 'caretaker';
require_once __DIR__ . '/../includes/auth_check.php';

$caretaker_id = (int)$_SESSION['user_id'];

// === READ ===
// Mengambil daftar hewan dari booking yang ditugaskan ke caretaker (status confirmed atau ongoing)
$sql_tugas = "SELECT b.id AS booking_id, b.start_date, b.end_date, b.status, b.notes,
                     p.id AS pet_id, p.name AS pet_name, p.species, p.breed, p.allergy_notes, p.photo_url,
                     pk.name AS package_name,
                     u.name AS owner_name, u.phone AS owner_phone
              FROM bookings b
              JOIN pets p ON b.pet_id = p.id
              JOIN packages pk ON b.package_id = pk.id
              JOIN users u ON b.owner_id = u.id
              WHERE b.caretaker_id = ?
                AND b.status IN ('confirmed', 'ongoing')
              ORDER BY FIELD(b.status, 'ongoing', 'confirmed'), b.start_date ASC";
$stmt = mysqli_prepare($koneksi, $sql_tugas);
mysqli_stmt_bind_param($stmt, 'i', $caretaker_id);
mysqli_stmt_execute($stmt);
$daftar_tugas = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$judul_halaman = 'Dashboard Caretaker';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h1 class="h3 fw-bold mb-1">Tugas Perawatan Saya</h1>
    <p class="text-muted mb-0">Daftar hewan peliharaan yang sedang atau akan Anda rawat (status <em>confirmed</em> / <em>ongoing</em>).</p>
  </div>
  <a href="<?= BASE_URL ?>caretaker/care_logs.php" class="btn btn-primary">
    <i class="bi bi-journal-plus me-1"></i>Kelola Log Perawatan
  </a>
</div>

<?php if (empty($daftar_tugas)): ?>
  <div class="card p-5 text-center text-muted">
    <i class="bi bi-inbox display-4 mb-2"></i>
    <p class="mb-0">Saat ini belum ada hewan dengan status <em>confirmed</em> atau <em>ongoing</em> yang ditugaskan kepada Anda.</p>
  </div>
<?php else: ?>
  <div class="row g-4">
    <?php foreach ($daftar_tugas as $t): ?>
      <div class="col-md-6 col-lg-4">
        <div class="card h-100 d-flex flex-column">
          <?php if (!empty($t['photo_url'])): ?>
            <img src="<?= BASE_URL . e($t['photo_url']) ?>" alt="<?= e($t['pet_name']) ?>" class="pet-card-img">
          <?php else: ?>
            <div class="pet-card-placeholder">
              <i class="bi bi-image"></i>
            </div>
          <?php endif; ?>

          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <div>
                <h5 class="fw-bold mb-0"><?= e($t['pet_name']) ?></h5>
                <div class="small text-muted"><?= e($t['species']) ?><?= $t['breed'] ? ' &bull; ' . e($t['breed']) : '' ?></div>
              </div>
              <?= badge_status($t['status']) ?>
            </div>

            <?php if (!empty($t['allergy_notes'])): ?>
              <div class="alert alert-danger py-2 px-3 small mb-2">
                <strong><i class="bi bi-exclamation-octagon-fill me-1"></i>Peringatan Alergi:</strong>
                <?= e($t['allergy_notes']) ?>
              </div>
            <?php endif; ?>

            <div class="small text-muted mb-3">
              <div><i class="bi bi-box-seam me-1"></i>Paket: <strong><?= e($t['package_name']) ?></strong></div>
              <div><i class="bi bi-calendar-range me-1"></i><?= e($t['start_date']) ?> s/d <?= e($t['end_date']) ?></div>
              <div><i class="bi bi-person me-1"></i>Owner: <?= e($t['owner_name']) ?> (<?= e($t['owner_phone'] ?: '-') ?>)</div>
            </div>

            <div class="mt-auto d-flex gap-2 pt-2 border-top">
              <a href="<?= BASE_URL ?>caretaker/pet_detail.php?booking_id=<?= (int)$t['booking_id'] ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
                <i class="bi bi-clipboard2-pulse me-1"></i>Detail &amp; Instruksi
              </a>
              <a href="<?= BASE_URL ?>caretaker/care_logs.php?booking_id=<?= (int)$t['booking_id'] ?>" class="btn btn-sm btn-primary flex-grow-1">
                <i class="bi bi-plus-circle me-1"></i>Tulis Log
              </a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
