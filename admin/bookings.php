<?php
$role_wajib = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

$status_valid = ['pending', 'confirmed', 'ongoing', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'update_booking') {
        $id           = (int)($_POST['id'] ?? 0);
        $status       = $_POST['status'] ?? '';
        $caretaker_in = trim($_POST['caretaker_id'] ?? '');
        $caretaker_id = ($caretaker_in === '') ? null : (int)$caretaker_in;

        if ($id <= 0 || !in_array($status, $status_valid, true)) {
            set_flash('danger', 'Data status booking tidak valid.');
            redirect('admin/bookings.php');
        }

        // === UPDATE ===
        // Memperbarui status booking dan menugaskan caretaker_id
        $stmt = mysqli_prepare($koneksi, 'UPDATE bookings SET status = ?, caretaker_id = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'sii', $status, $caretaker_id, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Booking #' . $id . ' berhasil diperbarui.');
        redirect('admin/bookings.php');
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        // === DELETE ===
        // Menghapus booking (daily_care_logs terkait otomatis ikut terhapus karena ON DELETE CASCADE)
        $stmt = mysqli_prepare($koneksi, 'DELETE FROM bookings WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Data booking #' . $id . ' berhasil dihapus.');
        redirect('admin/bookings.php');
    }
}

$filter_status = $_GET['status'] ?? '';
if ($filter_status !== '' && !in_array($filter_status, $status_valid, true)) {
    $filter_status = '';
}

// === READ ===
// Mengambil daftar caretaker untuk dropdown penugasan
$stmt_ct = mysqli_prepare($koneksi, "SELECT id, name FROM users WHERE role = 'caretaker' ORDER BY name ASC");
mysqli_stmt_execute($stmt_ct);
$daftar_caretaker = mysqli_fetch_all(mysqli_stmt_get_result($stmt_ct), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_ct);

// === READ ===
// Mengambil semua data booking dengan JOIN ke users (owner), pets, packages, dan caretaker
$sql_booking = "SELECT b.id, b.start_date, b.end_date, b.total_price, b.status, b.notes, b.caretaker_id,
                       u.name AS owner_name, u.phone AS owner_phone,
                       p.name AS pet_name, p.species AS pet_species,
                       pk.name AS package_name
                FROM bookings b
                JOIN users u ON b.owner_id = u.id
                JOIN pets p ON b.pet_id = p.id
                JOIN packages pk ON b.package_id = pk.id";

if ($filter_status !== '') {
    $sql_booking .= ' WHERE b.status = ? ORDER BY b.id DESC';
    $stmt_booking = mysqli_prepare($koneksi, $sql_booking);
    mysqli_stmt_bind_param($stmt_booking, 's', $filter_status);
} else {
    $sql_booking .= ' ORDER BY b.id DESC';
    $stmt_booking = mysqli_prepare($koneksi, $sql_booking);
}

mysqli_stmt_execute($stmt_booking);
$daftar_booking = mysqli_fetch_all(mysqli_stmt_get_result($stmt_booking), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_booking);

$judul_halaman = 'Kelola Booking';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
  <div>
    <h1 class="h3 fw-bold mb-1">Kelola Booking Penitipan</h1>
    <p class="text-muted mb-0">Verifikasi pengajuan penitipan, ubah status, dan tugaskan caretaker kepada hewan.</p>
  </div>
  <form method="GET" action="" class="d-flex align-items-center gap-2">
    <label for="filter_status" class="small fw-semibold text-nowrap mb-0">Filter Status:</label>
    <select name="status" id="filter_status" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">Semua Status</option>
      <?php foreach ($status_valid as $st): ?>
        <option value="<?= e($st) ?>" <?= $filter_status === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<div class="card">
  <div class="card-body p-0">
    <?php if (empty($daftar_booking)): ?>
      <div class="p-4 text-center text-muted">Tidak ada data booking yang sesuai filter.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>ID</th>
              <th>Owner</th>
              <th>Hewan</th>
              <th>Paket &amp; Periode</th>
              <th>Total</th>
              <th>Verifikasi &amp; Penugasan</th>
              <th class="text-end">Hapus</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftar_booking as $b): ?>
              <tr>
                <td class="fw-semibold">#<?= (int)$b['id'] ?></td>
                <td>
                  <div class="fw-semibold"><?= e($b['owner_name']) ?></div>
                  <div class="small text-muted"><?= e($b['owner_phone'] ?: '-') ?></div>
                </td>
                <td>
                  <div class="fw-semibold"><?= e($b['pet_name']) ?></div>
                  <div class="small text-muted"><?= e($b['pet_species']) ?></div>
                </td>
                <td>
                  <div class="fw-semibold"><?= e($b['package_name']) ?></div>
                  <div class="small text-muted"><?= e($b['start_date']) ?> s/d <?= e($b['end_date']) ?></div>
                  <?php if (!empty($b['notes'])): ?>
                    <div class="small text-muted fst-italic mt-1">"<?= e($b['notes']) ?>"</div>
                  <?php endif; ?>
                </td>
                <td class="fw-bold text-nowrap"><?= rupiah($b['total_price']) ?></td>
                <td>
                  <form method="POST" action="" class="d-flex flex-column flex-sm-row gap-2 align-items-sm-center">
                    <input type="hidden" name="aksi" value="update_booking">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">

                    <select name="status" class="form-select form-select-sm" style="min-width: 125px;">
                      <?php foreach ($status_valid as $st): ?>
                        <option value="<?= e($st) ?>" <?= $b['status'] === $st ? 'selected' : '' ?>>
                          <?= e(ucfirst($st)) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>

                    <select name="caretaker_id" class="form-select form-select-sm" style="min-width: 155px;">
                      <option value="">-- Pilih Caretaker --</option>
                      <?php foreach ($daftar_caretaker as $ct): ?>
                        <option value="<?= (int)$ct['id'] ?>" <?= (int)$b['caretaker_id'] === (int)$ct['id'] ? 'selected' : '' ?>>
                          <?= e($ct['name']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>

                    <button type="submit" class="btn btn-sm btn-primary text-nowrap">
                      <i class="bi bi-check2 me-1"></i>Simpan
                    </button>
                  </form>
                  <div class="mt-2"><?= badge_status($b['status']) ?></div>
                </td>
                <td class="text-end">
                  <form method="POST" action="" onsubmit="return confirm('Hapus booking #<?= (int)$b['id'] ?>? Seluruh log aktivitas terkait juga akan terhapus.');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
