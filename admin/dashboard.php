<?php
$role_wajib = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

// === READ ===
// Statistik ringkas untuk kartu dashboard Admin
$stmt_owner = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM users WHERE role = 'owner'");
mysqli_stmt_execute($stmt_owner);
$total_owner = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_owner))['total'];
mysqli_stmt_close($stmt_owner);

$stmt_caretaker = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM users WHERE role = 'caretaker'");
mysqli_stmt_execute($stmt_caretaker);
$total_caretaker = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_caretaker))['total'];
mysqli_stmt_close($stmt_caretaker);

$stmt_aktif = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM bookings WHERE status IN ('confirmed', 'ongoing')");
mysqli_stmt_execute($stmt_aktif);
$total_booking_aktif = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_aktif))['total'];
mysqli_stmt_close($stmt_aktif);

$stmt_pendapatan = mysqli_prepare($koneksi, "SELECT COALESCE(SUM(total_price), 0) AS total FROM bookings WHERE status IN ('confirmed', 'ongoing', 'completed')");
mysqli_stmt_execute($stmt_pendapatan);
$total_pendapatan = (float)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_pendapatan))['total'];
mysqli_stmt_close($stmt_pendapatan);

// === READ ===
// Mengambil 5 transaksi booking terbaru beserta relasi owner, hewan, paket, dan caretaker
$sql_terbaru = "SELECT b.id, b.start_date, b.end_date, b.total_price, b.status,
                       u.name AS owner_name, p.name AS pet_name, pk.name AS package_name,
                       c.name AS caretaker_name
                FROM bookings b
                JOIN users u ON b.owner_id = u.id
                JOIN pets p ON b.pet_id = p.id
                JOIN packages pk ON b.package_id = pk.id
                LEFT JOIN users c ON b.caretaker_id = c.id
                ORDER BY b.created_at DESC, b.id DESC
                LIMIT 5";
$stmt_terbaru = mysqli_prepare($koneksi, $sql_terbaru);
mysqli_stmt_execute($stmt_terbaru);
$booking_terbaru = mysqli_fetch_all(mysqli_stmt_get_result($stmt_terbaru), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_terbaru);

$judul_halaman = 'Dashboard Admin';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h1 class="h3 fw-bold mb-1">Dashboard Admin</h1>
    <p class="text-muted mb-0">Ringkasan operasional penitipan dan perawatan hewan peliharaan PawLog.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= BASE_URL ?>admin/bookings.php" class="btn btn-primary">
      <i class="bi bi-calendar-check me-1"></i>Kelola Booking
    </a>
    <a href="<?= BASE_URL ?>admin/report.php" class="btn btn-outline-primary">
      <i class="bi bi-printer me-1"></i>Laporan Bulanan
    </a>
  </div>
</div>

<!-- Kartu Statistik -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-card-icon"><i class="bi bi-people"></i></div>
        <div>
          <div class="text-muted small">Total Owner</div>
          <div class="fs-4 fw-bold"><?= $total_owner ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-card-icon"><i class="bi bi-person-badge"></i></div>
        <div>
          <div class="text-muted small">Total Caretaker</div>
          <div class="fs-4 fw-bold"><?= $total_caretaker ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-card-icon"><i class="bi bi-activity"></i></div>
        <div>
          <div class="text-muted small">Booking Aktif</div>
          <div class="fs-4 fw-bold"><?= $total_booking_aktif ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-card-icon"><i class="bi bi-cash-stack"></i></div>
        <div>
          <div class="text-muted small">Total Pendapatan</div>
          <div class="fs-5 fw-bold"><?= rupiah($total_pendapatan) ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Tabel 5 Booking Terbaru -->
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center py-3">
    <span><i class="bi bi-clock-history me-2"></i>5 Booking Terbaru</span>
    <a href="<?= BASE_URL ?>admin/bookings.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
  </div>
  <div class="card-body p-0">
    <?php if (empty($booking_terbaru)): ?>
      <div class="p-4 text-center text-muted">Belum ada data booking.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>#</th>
              <th>Owner</th>
              <th>Hewan</th>
              <th>Paket</th>
              <th>Periode</th>
              <th>Caretaker</th>
              <th>Total</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($booking_terbaru as $row): ?>
              <tr>
                <td>#<?= (int)$row['id'] ?></td>
                <td class="fw-semibold"><?= e($row['owner_name']) ?></td>
                <td><?= e($row['pet_name']) ?></td>
                <td><?= e($row['package_name']) ?></td>
                <td class="small"><?= e($row['start_date']) ?> s/d <?= e($row['end_date']) ?></td>
                <td><?= $row['caretaker_name'] ? e($row['caretaker_name']) : '<span class="text-muted fst-italic">Belum ditugaskan</span>' ?></td>
                <td class="fw-semibold"><?= rupiah($row['total_price']) ?></td>
                <td><?= badge_status($row['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
