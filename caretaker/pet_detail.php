<?php
$role_wajib = 'caretaker';
require_once __DIR__ . '/../includes/auth_check.php';

$caretaker_id = (int)$_SESSION['user_id'];
$booking_id   = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if ($booking_id <= 0) {
    set_flash('warning', 'Pilih hewan dari daftar tugas terlebih dahulu.');
    redirect('caretaker/dashboard.php');
}

// === READ ===
// Ambil detail hewan, owner, paket, dan booking milik tugas caretaker yang login
$sql_detail = "SELECT b.id AS booking_id, b.start_date, b.end_date, b.status, b.notes AS booking_notes,
                      p.id AS pet_id, p.name AS pet_name, p.species, p.breed, p.age_months, p.weight_kg,
                      p.allergy_notes, p.medical_notes, p.photo_url,
                      pk.name AS package_name,
                      u.name AS owner_name, u.phone AS owner_phone
               FROM bookings b
               JOIN pets p ON b.pet_id = p.id
               JOIN packages pk ON b.package_id = pk.id
               JOIN users u ON b.owner_id = u.id
               WHERE b.id = ? AND b.caretaker_id = ?
               LIMIT 1";
$stmt = mysqli_prepare($koneksi, $sql_detail);
mysqli_stmt_bind_param($stmt, 'ii', $booking_id, $caretaker_id);
mysqli_stmt_execute($stmt);
$detail = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$detail) {
    set_flash('danger', 'Detail hewan tidak ditemukan atau booking tersebut bukan tugas Anda.');
    redirect('caretaker/dashboard.php');
}

// === READ ===
// Ambil seluruh instruksi perawatan (care_instructions) untuk hewan terkait
$stmt_ins = mysqli_prepare($koneksi, 'SELECT * FROM care_instructions WHERE pet_id = ? ORDER BY updated_at DESC');
$pet_id   = (int)$detail['pet_id'];
mysqli_stmt_bind_param($stmt_ins, 'i', $pet_id);
mysqli_stmt_execute($stmt_ins);
$daftar_instruksi = mysqli_fetch_all(mysqli_stmt_get_result($stmt_ins), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_ins);

$judul_halaman = 'Detail Hewan — ' . $detail['pet_name'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <a href="<?= BASE_URL ?>caretaker/dashboard.php" class="text-decoration-none small">
      <i class="bi bi-arrow-left me-1"></i>Kembali ke Tugas Saya
    </a>
    <h1 class="h3 fw-bold mt-1 mb-0">Detail Hewan &amp; Instruksi Perawatan</h1>
  </div>
  <a href="<?= BASE_URL ?>caretaker/care_logs.php?booking_id=<?= (int)$detail['booking_id'] ?>" class="btn btn-primary">
    <i class="bi bi-journal-plus me-1"></i>Catat Log Aktivitas
  </a>
</div>

<!-- Peringatan Alergi Sangat Mencolok -->
<?php if (!empty($detail['allergy_notes'])): ?>
  <div class="alert alert-danger border-2 border-danger shadow-sm d-flex align-items-start gap-3 p-4 mb-4" role="alert">
    <i class="bi bi-exclamation-triangle-fill fs-2 flex-shrink-0"></i>
    <div>
      <h5 class="alert-heading fw-bold mb-1">PERINGATAN ALERGI HEWAN</h5>
      <p class="mb-0 fs-6"><?= nl2br(e($detail['allergy_notes'])) ?></p>
    </div>
  </div>
<?php else: ?>
  <div class="alert alert-info mb-4">
    <i class="bi bi-info-circle me-1"></i>Tidak ada catatan alergi khusus yang dilaporkan untuk hewan ini.
  </div>
<?php endif; ?>

<!-- Catatan Medis -->
<?php if (!empty($detail['medical_notes'])): ?>
  <div class="alert alert-warning border-warning d-flex align-items-start gap-3 mb-4" role="alert">
    <i class="bi bi-heart-pulse-fill fs-4 flex-shrink-0"></i>
    <div>
      <div class="fw-bold">Catatan Medis &amp; Kondisi Khusus</div>
      <div><?= nl2br(e($detail['medical_notes'])) ?></div>
    </div>
  </div>
<?php endif; ?>

<div class="row g-4">
  <!-- Profil Hewan & Info Booking -->
  <div class="col-lg-5">
    <div class="card overflow-hidden">
      <?php if (!empty($detail['photo_url'])): ?>
        <img src="<?= BASE_URL . e($detail['photo_url']) ?>" alt="<?= e($detail['pet_name']) ?>" class="pet-card-img" style="height: 240px;">
      <?php else: ?>
        <div class="pet-card-placeholder" style="height: 200px;">
          <i class="bi bi-image"></i>
        </div>
      <?php endif; ?>

      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div>
            <h2 class="h4 fw-bold mb-0"><?= e($detail['pet_name']) ?></h2>
            <div class="text-muted"><?= e($detail['species']) ?><?= $detail['breed'] ? ' &bull; ' . e($detail['breed']) : '' ?></div>
          </div>
          <?= badge_status($detail['status']) ?>
        </div>

        <ul class="list-group list-group-flush small">
          <li class="list-group-item px-0 d-flex justify-content-between">
            <span class="text-muted">Usia / Berat</span>
            <span class="fw-semibold"><?= (int)$detail['age_months'] ?> bulan &bull; <?= e($detail['weight_kg']) ?> kg</span>
          </li>
          <li class="list-group-item px-0 d-flex justify-content-between">
            <span class="text-muted">Paket Penitipan</span>
            <span class="fw-semibold"><?= e($detail['package_name']) ?></span>
          </li>
          <li class="list-group-item px-0 d-flex justify-content-between">
            <span class="text-muted">Periode</span>
            <span class="fw-semibold"><?= e($detail['start_date']) ?> s/d <?= e($detail['end_date']) ?></span>
          </li>
          <li class="list-group-item px-0 d-flex justify-content-between">
            <span class="text-muted">Pemilik (Owner)</span>
            <span class="fw-semibold"><?= e($detail['owner_name']) ?></span>
          </li>
          <li class="list-group-item px-0 d-flex justify-content-between">
            <span class="text-muted">Kontak Owner</span>
            <span class="fw-semibold"><?= e($detail['owner_phone'] ?: '-') ?></span>
          </li>
        </ul>

        <?php if (!empty($detail['booking_notes'])): ?>
          <div class="mt-3 p-3 rounded small" style="background-color: var(--color-bg-light);">
            <div class="fw-bold mb-1">Catatan Tambahan Booking:</div>
            <div><?= nl2br(e($detail['booking_notes'])) ?></div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Daftar Instruksi Perawatan -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header py-3">
        <i class="bi bi-clipboard2-check me-2"></i>Daftar Instruksi Perawatan (<?= count($daftar_instruksi) ?>)
      </div>
      <div class="card-body">
        <?php if (empty($daftar_instruksi)): ?>
          <p class="text-muted text-center mb-0 py-3">Owner belum menambahkan instruksi perawatan khusus untuk hewan ini.</p>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($daftar_instruksi as $idx => $ins): ?>
              <div class="p-3 rounded border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge bg-primary">Instruksi #<?= $idx + 1 ?></span>
                  <span class="small text-muted">Update: <?= e($ins['updated_at']) ?></span>
                </div>
                <div class="row g-2 small">
                  <div class="col-sm-6">
                    <div class="text-muted">Jadwal Makan</div>
                    <div class="fw-semibold"><?= e($ins['feeding_schedule']) ?></div>
                  </div>
                  <div class="col-sm-6">
                    <div class="text-muted">Takaran Porsi</div>
                    <div class="fw-semibold"><?= e($ins['food_portion']) ?></div>
                  </div>
                  <div class="col-12 mt-2">
                    <div class="text-muted">Catatan Obat / Suplemen</div>
                    <div><?= $ins['medication_notes'] ? e($ins['medication_notes']) : '<span class="text-muted">-</span>' ?></div>
                  </div>
                  <div class="col-12 mt-2">
                    <div class="text-muted">Catatan Khusus</div>
                    <div><?= $ins['special_notes'] ? e($ins['special_notes']) : '<span class="text-muted">-</span>' ?></div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
